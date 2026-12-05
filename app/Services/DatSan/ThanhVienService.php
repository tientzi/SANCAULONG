<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\ThanhVienKhongHopLeException;
use App\Models\DangKyThanhVien;
use App\Models\GoiThanhVien;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\ThanhToan;
use App\Services\Kho\CaThuNganService;
use App\Services\NhatKyService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Gói thành viên theo cơ sở (đã chốt 2026-12-02).
 *
 *   Đăng ký (khách tự đăng ký hoặc nhân viên đăng ký hộ) -> CHO_THANH_TOAN
 *   Nhân viên xác nhận đã thu ĐỦ phí                    -> HOAT_DONG (ghi thanh_toan)
 *   Hết den_ngay                                         -> HET_HAN (lệnh chạy định kỳ)
 *   Hủy khi còn chờ thanh toán                           -> DA_HUY
 *
 * Thời hạn: tối thiểu 1 tháng. Gói tính từ ngày kích hoạt; nếu khách còn gói ở cùng cơ sở
 * thì gói mới nối tiếp ngay sau ngày hết hạn của gói cũ.
 */
class ThanhVienService
{
    public function dangKy(NguoiDung $khach, GoiThanhVien $goi, int $soThang, ?NguoiDung $nhanVien = null): DangKyThanhVien
    {
        if (! $khach->isCustomer() || in_array($khach->trang_thai, ['LOCKED', 'DELETED'], true)) {
            throw new ThanhVienKhongHopLeException('Chỉ tài khoản khách hàng đang hoạt động mới đăng ký thành viên được.');
        }

        if ($soThang < GoiThanhVien::SO_THANG_TOI_THIEU || $soThang > GoiThanhVien::SO_THANG_TOI_DA) {
            throw new ThanhVienKhongHopLeException('Thời hạn gói từ '.GoiThanhVien::SO_THANG_TOI_THIEU.' đến '.GoiThanhVien::SO_THANG_TOI_DA.' tháng.');
        }

        $goi->loadMissing('coSo');
        if (! $goi->dang_hoat_dong || ! $goi->coSo?->dang_hoat_dong) {
            throw new ThanhVienKhongHopLeException('Gói thành viên này hiện không mở đăng ký.');
        }

        if ($nhanVien && ! $nhanVien->coQuyenTrenCoSo($goi->coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền đăng ký gói của cơ sở này.');
        }

        $dangCho = DangKyThanhVien::where('ma_khach_hang', $khach->ma_nguoi_dung)
            ->where('ma_goi', $goi->ma_goi)
            ->where('trang_thai', 'CHO_THANH_TOAN')
            ->exists();
        if ($dangCho) {
            throw new ThanhVienKhongHopLeException('Bạn đang có một đăng ký gói này chờ thanh toán. Hãy thanh toán hoặc hủy đăng ký đó trước.');
        }

        // Ngày tạm tính; ngày thật được chốt lúc kích hoạt (xacNhanThanhToan).
        $tuNgay = now()->startOfDay();

        return DangKyThanhVien::create([
            'ma_khach_hang' => $khach->ma_nguoi_dung,
            'ma_goi' => $goi->ma_goi,
            'tu_ngay' => $tuNgay->toDateString(),
            'den_ngay' => $this->ngayKetThuc($tuNgay, $soThang)->toDateString(),
            'muc_phi_da_chot' => round((float) $goi->phi_hang_thang * $soThang, 2),
            'trang_thai' => 'CHO_THANH_TOAN',
        ]);
    }

    /**
     * Nhân viên xác nhận đã thu đủ phí => kích hoạt gói.
     */
    public function xacNhanThanhToan(DangKyThanhVien $dangKy, NguoiDung $nguoi, string $phuongThuc, ?string $maGiaoDich = null): DangKyThanhVien
    {
        if (! in_array($phuongThuc, [XacNhanThanhToanService::TIEN_MAT, XacNhanThanhToanService::CHUYEN_KHOAN], true)) {
            throw new ThanhVienKhongHopLeException('Phương thức thanh toán không hợp lệ.');
        }

        $coSo = $dangKy->goiThanhVien?->coSo;
        if (! $coSo || ! $nguoi->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền xác nhận gói của cơ sở này.');
        }

        return DB::transaction(function () use ($dangKy, $nguoi, $coSo, $phuongThuc, $maGiaoDich) {
            /** @var DangKyThanhVien $dangKy */
            $dangKy = DangKyThanhVien::query()->whereKey($dangKy->getKey())->lockForUpdate()->firstOrFail();

            if ($dangKy->trang_thai !== 'CHO_THANH_TOAN') {
                throw new ThanhVienKhongHopLeException('Đăng ký này không ở trạng thái chờ thanh toán.');
            }

            $soThang = $dangKy->soThang();
            $tuNgay = $this->ngayBatDau($dangKy);

            if ((float) $dangKy->muc_phi_da_chot > 0) {
                $ca = app(CaThuNganService::class)->caChoGiaoDich($nguoi, (int) $coSo->ma_co_so, $phuongThuc);
                ThanhToan::create([
                    'ma_dang_ky_thanh_vien' => $dangKy->ma_dang_ky,
                    'phuong_thuc' => $phuongThuc,
                    'so_tien' => $dangKy->muc_phi_da_chot,
                    'trang_thai' => 'DA_THANH_TOAN',
                    'ma_giao_dich' => $maGiaoDich,
                    'noi_dung_chuyen_khoan' => $phuongThuc === XacNhanThanhToanService::CHUYEN_KHOAN ? self::noiDungChuyenKhoan($dangKy) : null,
                    'ma_nguoi_xac_nhan' => $nguoi->ma_nguoi_dung,
                    'ma_ca' => $ca?->ma_ca,
                    'thoi_gian_thanh_toan' => now(),
                ]);
            }

            $dangKy->update([
                'tu_ngay' => $tuNgay->toDateString(),
                'den_ngay' => $this->ngayKetThuc($tuNgay, $soThang)->toDateString(),
                'trang_thai' => 'HOAT_DONG',
            ]);

            $tenPt = $phuongThuc === XacNhanThanhToanService::TIEN_MAT ? 'tiền mặt' : 'chuyển khoản';
            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::THANH_VIEN_XAC_NHAN,
                doiTuongLoai: 'dang_ky_thanh_vien',
                doiTuongId: (int) $dangKy->ma_dang_ky,
                moTa: sprintf('Xác nhận thu phí thành viên %s đ (%s) cho đăng ký #%d.', number_format((float) $dangKy->muc_phi_da_chot, 0, ',', '.'), $tenPt, $dangKy->ma_dang_ky),
                nguoiThucHien: $nguoi,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuCu: ['trang_thai' => 'CHO_THANH_TOAN'],
                duLieuMoi: ['trang_thai' => 'HOAT_DONG', 'tu_ngay' => $dangKy->tu_ngay?->toDateString(), 'den_ngay' => $dangKy->den_ngay?->toDateString(), 'phuong_thuc' => $phuongThuc],
            );

            return $dangKy->fresh();
        });
    }

    /** Hủy đăng ký đang chờ thanh toán (khách chủ đăng ký, hoặc nhân viên của cơ sở). */
    public function huy(DangKyThanhVien $dangKy, NguoiDung $nguoi): DangKyThanhVien
    {
        $laChu = (int) $dangKy->ma_khach_hang === (int) $nguoi->ma_nguoi_dung;
        $coSo = $dangKy->goiThanhVien?->coSo;
        if (! $laChu && ! ($coSo && $nguoi->coQuyenTrenCoSo($coSo))) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền hủy đăng ký này.');
        }

        return DB::transaction(function () use ($dangKy) {
            $dangKy = DangKyThanhVien::query()->whereKey($dangKy->getKey())->lockForUpdate()->firstOrFail();

            if ($dangKy->trang_thai !== 'CHO_THANH_TOAN') {
                throw new ThanhVienKhongHopLeException('Chỉ hủy được đăng ký đang chờ thanh toán.');
            }

            $dangKy->update(['trang_thai' => 'DA_HUY']);

            return $dangKy;
        });
    }

    /** Gói đang hiệu lực của khách tại một cơ sở (để tính giá THANH_VIEN), null nếu không có. */
    public function goiHieuLuc(NguoiDung $khach, int $maCoSo, string $tuNgay, string $denNgay): ?DangKyThanhVien
    {
        return DangKyThanhVien::query()
            ->with('goiThanhVien')
            ->where('ma_khach_hang', $khach->ma_nguoi_dung)
            ->where('trang_thai', 'HOAT_DONG')
            ->whereDate('tu_ngay', '<=', $tuNgay)
            ->whereDate('den_ngay', '>=', $denNgay)
            ->whereHas('goiThanhVien', fn ($q) => $q->where('ma_co_so', $maCoSo))
            ->first();
    }

    /** Chuyển gói đã quá den_ngay sang HET_HAN (chạy định kỳ). */
    public function chuyenHetHan(): int
    {
        return DangKyThanhVien::where('trang_thai', 'HOAT_DONG')
            ->whereDate('den_ngay', '<', now()->toDateString())
            ->update(['trang_thai' => 'HET_HAN']);
    }

    public static function noiDungChuyenKhoan(DangKyThanhVien $dangKy): string
    {
        return 'THANHVIEN '.$dangKy->ma_dang_ky;
    }

    /** Hôm nay, hoặc ngay sau ngày hết hạn của gói cùng cơ sở mà khách đang còn. */
    private function ngayBatDau(DangKyThanhVien $dangKy): Carbon
    {
        $maCoSo = $dangKy->goiThanhVien->ma_co_so;

        $hetHanMuonNhat = DangKyThanhVien::query()
            ->where('ma_khach_hang', $dangKy->ma_khach_hang)
            ->where('trang_thai', 'HOAT_DONG')
            ->whereDate('den_ngay', '>=', now()->toDateString())
            ->whereHas('goiThanhVien', fn ($q) => $q->where('ma_co_so', $maCoSo))
            ->max('den_ngay');

        return $hetHanMuonNhat
            ? Carbon::parse($hetHanMuonNhat)->addDay()->startOfDay()
            : now()->startOfDay();
    }

    /** Ngày cuối cùng còn hiệu lực: thêm N tháng rồi lùi 1 ngày (vd 05/01 + 1 tháng => 04/02). */
    private function ngayKetThuc(Carbon $tuNgay, int $soThang): Carbon
    {
        return $tuNgay->copy()->addMonthsNoOverflow($soThang)->subDay();
    }
}

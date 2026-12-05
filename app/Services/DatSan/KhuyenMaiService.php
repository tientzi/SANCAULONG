<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\KhuyenMaiKhongHopLeException;
use App\Models\DonDatSan;
use App\Models\KhuyenMai;
use Illuminate\Support\Facades\DB;

/**
 * Áp mã khuyến mãi cho một đơn đặt sân.
 *
 * PHẢI gọi bên trong transaction đặt sân: hàm khóa dòng khuyen_mai (lockForUpdate)
 * và tăng so_luong_da_dung, để 2 đơn cùng lúc không dùng quá số lượt.
 */
class KhuyenMaiService
{
    /** Đơn ở các trạng thái này KHÔNG còn chiếm lượt dùng khuyến mãi. */
    public const TRANG_THAI_TRA_LUOT = ['DA_HUY', 'HET_HAN'];

    /**
     * Tính lại so_luong_da_dung = số đơn đang dùng mã mà chưa bị hủy / hết hạn.
     * Dùng sau khi hủy đơn hoặc sau khi cron chuyển đơn sang HET_HAN, để trả lượt cho mã.
     * Tự mở transaction và khóa dòng khuyen_mai (cùng khóa mà luồng đặt sân dùng).
     */
    public function dongBoLuotDung(int $maKhuyenMai): void
    {
        DB::transaction(function () use ($maKhuyenMai) {
            $khuyenMai = KhuyenMai::query()->whereKey($maKhuyenMai)->lockForUpdate()->first();

            if (! $khuyenMai) {
                return;
            }

            $dangDung = DonDatSan::query()
                ->where('ma_khuyen_mai', $maKhuyenMai)
                ->whereNotIn('trang_thai', self::TRANG_THAI_TRA_LUOT)
                ->count();

            if ($khuyenMai->so_luong_da_dung !== $dangDung) {
                $khuyenMai->forceFill(['so_luong_da_dung' => $dangDung])->save();
            }
        });
    }

    /**
     * Tìm mã dùng được cho cơ sở của đơn, kiểm tra điều kiện, giữ 1 lượt dùng.
     *
     * Quy tắc tìm mã: chỉ mã chung (ma_co_so NULL) hoặc mã riêng của đúng cơ sở;
     * nếu có cả 2 cùng tên thì ưu tiên mã của cơ sở.
     *
     * @return array{khuyenMai: KhuyenMai, tienGiam: float}
     *
     * @throws KhuyenMaiKhongHopLeException
     */
    public function apDung(string $maCode, int $maCoSo, string $loaiKhach, float $tienSan, ?int $maKhachHang = null, float $tienDichVu = 0.0): array
    {
        $ketQua = $this->xemTruoc($maCode, $maCoSo, $loaiKhach, $tienSan, $maKhachHang, $tienDichVu);
        $this->giuLuot($ketQua['khuyenMai']);

        return $ketQua;
    }

    /** Giữ 1 lượt dùng cho mã đã được xemTruoc() khóa dòng (gọi trong cùng transaction). */
    public function giuLuot(KhuyenMai $khuyenMai): void
    {
        $khuyenMai->increment('so_luong_da_dung');
    }

    /**
     * Như apDung() nhưng CHƯA giữ lượt: dùng khi cần so mức giảm của mã với cách giảm khác
     * (vd giảm thành viên của lịch cố định) rồi mới quyết định có dùng mã hay không.
     * Vẫn khóa dòng khuyen_mai nên phải gọi trong transaction.
     *
     * @return array{khuyenMai: KhuyenMai, tienGiam: float}
     *
     * @throws KhuyenMaiKhongHopLeException
     */
    public function xemTruoc(string $maCode, int $maCoSo, string $loaiKhach, float $tienSan, ?int $maKhachHang = null, float $tienDichVu = 0.0): array
    {
        $maCode = strtoupper(preg_replace('/\s+/', '', $maCode));

        $khuyenMai = KhuyenMai::query()
            ->where('ma_code', $maCode)
            ->apDungChoCoSo($maCoSo)
            ->orderByRaw('ma_co_so IS NULL') // mã của cơ sở (FALSE = 0) đứng trước mã chung
            ->lockForUpdate()
            ->first();

        if (! $khuyenMai) {
            throw new KhuyenMaiKhongHopLeException("Mã khuyến mãi '{$maCode}' không tồn tại hoặc không áp dụng cho cơ sở này.");
        }

        if ($khuyenMai->ma_khach_hang !== null && (int) $khuyenMai->ma_khach_hang !== (int) $maKhachHang) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$maCode}' là voucher cá nhân của tài khoản khác.");
        }

        $laGiamDichVu = ($khuyenMai->pham_vi_ap_dung ?? KhuyenMai::PHAM_VI_SAN) === KhuyenMai::PHAM_VI_DICH_VU;
        if ($laGiamDichVu && $tienDichVu <= 0) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$maCode}' là voucher giảm giá dịch vụ — vui lòng chọn ít nhất 1 dịch vụ đi kèm để áp dụng.");
        }

        $coSoTinhGiam = $laGiamDichVu ? $tienDichVu : $tienSan;
        $this->kiemTraDieuKien($khuyenMai, $loaiKhach, $laGiamDichVu ? ($tienSan + $tienDichVu) : $tienSan);

        $tienGiam = $this->tinhTienGiam($khuyenMai, $coSoTinhGiam);
        // Đảm bảo thỏa ràng buộc DB ck_don_dat_tien_logic: tien_giam <= tien_san
        $tienGiam = min($tienGiam, $tienSan);

        return ['khuyenMai' => $khuyenMai, 'tienGiam' => $tienGiam];
    }

    /**
     * @throws KhuyenMaiKhongHopLeException
     */
    private function kiemTraDieuKien(KhuyenMai $khuyenMai, string $loaiKhach, float $tienSan): void
    {
        $now = now();

        if (! $khuyenMai->dang_hoat_dong) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' đang tạm ngừng.");
        }

        if ($now->lt($khuyenMai->tu_luc) || $now->gt($khuyenMai->den_luc)) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' chưa đến hoặc đã hết thời gian áp dụng.");
        }

        if ($khuyenMai->so_luong_toi_da !== null && $khuyenMai->so_luong_da_dung >= $khuyenMai->so_luong_toi_da) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' đã hết lượt sử dụng.");
        }

        if ($khuyenMai->ap_dung_cho !== KhuyenMai::AP_DUNG_TAT_CA && $khuyenMai->ap_dung_cho !== $loaiKhach) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' không áp dụng cho loại khách của bạn.");
        }

        if ($tienSan < (float) $khuyenMai->don_hang_toi_thieu) {
            $toiThieu = number_format((float) $khuyenMai->don_hang_toi_thieu, 0, ',', '.');
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' chỉ áp dụng cho đơn từ {$toiThieu} đ.");
        }
    }

    /**
     * Phần trăm: làm tròn đến đồng, không vượt giam_toi_da (nếu có).
     * Số tiền cố định: không vượt tiền sân.
     */
    private function tinhTienGiam(KhuyenMai $khuyenMai, float $tienSan): float
    {
        if ($khuyenMai->loai_giam === KhuyenMai::LOAI_PHAN_TRAM) {
            $tienGiam = round($tienSan * (float) $khuyenMai->gia_tri_giam / 100);

            if ($khuyenMai->giam_toi_da !== null) {
                $tienGiam = min($tienGiam, (float) $khuyenMai->giam_toi_da);
            }
        } else {
            $tienGiam = (float) $khuyenMai->gia_tri_giam;
        }

        return min($tienGiam, $tienSan);
    }
}

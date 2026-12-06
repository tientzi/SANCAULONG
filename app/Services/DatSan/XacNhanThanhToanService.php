<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\ThanhToanKhongHopLeException;
use App\Models\ChiTietDatSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\ThanhToan;
use App\Services\ThongBaoService;
use Illuminate\Support\Facades\DB;

/**
 * Xác nhận thanh toán (tiền mặt hoặc chuyển khoản) cho đơn đặt sân.
 * Ghi nhận từng lần thu tiền, kiểm tra mức cọc tối thiểu và chuyển đơn từ giữ chỗ sang đã xác nhận.
 */
class XacNhanThanhToanService
{
    public const TIEN_MAT = 'TIEN_MAT';

    public const CHUYEN_KHOAN = 'CHUYEN_KHOAN';

    /** Tỷ lệ cọc tối thiểu bắt buộc ở lần thanh toán đầu tiên (50%). */
    public const TY_LE_COC_TOI_THIEU = 0.5;

    /** Tính số tiền cọc tối thiểu của đơn (50% tiền sân, cộng tiền dịch vụ nếu chọn gộp với cọc). */
    public static function tienCocToiThieu(DonDatSan $don): float
    {
        // Tính 50% tiền sân sau giảm (nếu dùng voucher giảm dịch vụ thì cọc sân vẫn tính trên tiền sân gốc)
        $giamDichVu = $don->laGiamDichVu();
        $tienSanTinhCoc = $don->tienSanPhaiTra();
        $cocSan = (float) ceil($tienSanTinhCoc * self::TY_LE_COC_TOI_THIEU);

        if ($don->kieu_thanh_toan_dich_vu === DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC) {
            $dichVuSauGiam = $giamDichVu ? max((float) $don->tien_dich_vu - (float) $don->tien_giam, 0) : (float) $don->tien_dich_vu;
            $cocSan = round($cocSan + $dichVuSauGiam, 2);
        }

        return (float) min($cocSan, round((float) $don->tong_thanh_toan, 2));
    }

    /**
     * Ghi nhận khoản thanh toán thực thu, chốt đơn nếu đang giữ chỗ và thông báo khách hàng.
     *
     * @return ThanhToan|null null khi đơn 0 đồng được xác nhận không cần thu tiền
     *
     * @throws ThanhToanKhongHopLeException
     * @throws KhongCoQuyenDatSanException
     */
    public function xacNhan(DonDatSan $don, NguoiDung $nguoiXacNhan, float $soTien, string $phuongThuc, ?string $maGiaoDich = null): ?ThanhToan
    {
        $this->kiemTraPhuongThucVaQuyen($don, $nguoiXacNhan, $phuongThuc);
        $soTien = round($soTien, 2);

        $thanhToan = DB::transaction(function () use ($don, $nguoiXacNhan, $soTien, $phuongThuc, $maGiaoDich) {
            // Khóa đơn và kiểm tra trạng thái, hạn giữ chỗ
            /** @var DonDatSan $don */
            $don = DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();

            if ($don->laDonDaHuyHoacHetHan()) {
                throw new ThanhToanKhongHopLeException("Đơn {$don->ma_don_code} đã hủy hoặc hết hạn, không thể ghi nhận thanh toán.");
            }

            if ($don->daQuaHanGiuCho()) {
                throw new ThanhToanKhongHopLeException("Đơn {$don->ma_don_code} đã quá thời gian giữ chỗ. Hãy tạo đơn mới cho khách.");
            }

            // Kiểm tra số tiền thu nằm trong giới hạn còn nợ và đạt mức cọc tối thiểu
            $daTra = $don->soTienDaTra();
            $conLai = $don->soTienConLai();

            if ($conLai <= 0 && $don->trang_thai !== 'GIU_CHO') {
                throw new ThanhToanKhongHopLeException("Đơn {$don->ma_don_code} đã được thanh toán đủ.");
            }

            if ($soTien < 0 || ($soTien == 0 && $conLai > 0)) {
                throw new ThanhToanKhongHopLeException('Số tiền nhận phải lớn hơn 0.');
            }

            if ($soTien > $conLai) {
                throw new ThanhToanKhongHopLeException(sprintf(
                    'Số tiền nhận (%s đ) vượt quá số còn phải thu (%s đ).',
                    $this->dinhDangTien($soTien),
                    $this->dinhDangTien($conLai),
                ));
            }

            $cocToiThieu = self::tienCocToiThieu($don);
            if ($daTra + $soTien < $cocToiThieu) {
                $thongBao = $don->kieu_thanh_toan_dich_vu === DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC && (float) $don->tien_dich_vu > 0
                    ? sprintf('Tiền cọc tối thiểu (50%% tiền sân + toàn bộ dịch vụ) là %s đ.', $this->dinhDangTien($cocToiThieu))
                    : sprintf('Tiền cọc tối thiểu là %d%% tiền sân (%s đ).', (int) (self::TY_LE_COC_TOI_THIEU * 100), $this->dinhDangTien($cocToiThieu));

                throw new ThanhToanKhongHopLeException($thongBao);
            }

            // Lưu giao dịch thanh toán và chuyển trạng thái đơn từ GIU_CHO sang DA_XAC_NHAN
            $thanhToan = $soTien > 0 ? $this->taoThanhToan($don, $nguoiXacNhan, $soTien, $phuongThuc, $maGiaoDich) : null;

            if ($don->trang_thai === 'GIU_CHO') {
                $don->update(['trang_thai' => 'DA_XAC_NHAN']);
                ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)
                    ->where('trang_thai', 'GIU_CHO')
                    ->update(['trang_thai' => 'DA_DAT']);
            }

            return $thanhToan;
        });

        // Đồng bộ trạng thái lịch cố định ngay khi đơn tháng được thanh toán
        if ($don->ma_lich_co_dinh && $don->lichCoDinh) {
            app(LichCoDinhService::class)->dongBoTrangThai($don->lichCoDinh);
        }

        // Gửi thông báo xác nhận thanh toán cho khách hàng
        $donMoi = $don->fresh('khachHang');
        app(ThongBaoService::class)->gui(
            nguoiNhan: $donMoi?->khachHang,
            tieuDe: 'Xác nhận thanh toán đơn '.$don->ma_don_code,
            noiDung: sprintf('Sân đã ghi nhận %s đ cho đơn %s. Còn lại: %s đ.', $this->dinhDangTien($soTien), $don->ma_don_code, $this->dinhDangTien($donMoi ? $donMoi->soTienConLai() : 0)),
            loai: 'DON_XAC_NHAN',
            lienKet: route('don-cua-toi.show', $don, false),
        );

        return $thanhToan;
    }

    /** Tạo nội dung chuyển khoản chuẩn theo mã đơn để đối soát. */
    public static function noiDungChuyenKhoan(DonDatSan $don): string
    {
        return 'THANHTOAN '.$don->ma_don_code;
    }

    private function kiemTraPhuongThucVaQuyen(DonDatSan $don, NguoiDung $nguoi, string $phuongThuc): void
    {
        if (! in_array($phuongThuc, [self::TIEN_MAT, self::CHUYEN_KHOAN], true)) {
            throw new ThanhToanKhongHopLeException('Phương thức thanh toán không hợp lệ.');
        }

        $coSo = $don->coSo();
        if (! $coSo || ! $nguoi->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền ghi nhận tiền cho đơn của cơ sở này.');
        }
    }

    private function taoThanhToan(DonDatSan $don, NguoiDung $nguoi, float $soTien, string $phuongThuc, ?string $maGiaoDich): ThanhToan
    {
        return ThanhToan::create([
            'ma_don_dat' => $don->ma_don_dat,
            'phuong_thuc' => $phuongThuc,
            'so_tien' => $soTien,
            'trang_thai' => 'DA_THANH_TOAN',
            'ma_giao_dich' => $maGiaoDich,
            'noi_dung_chuyen_khoan' => $phuongThuc === self::CHUYEN_KHOAN ? self::noiDungChuyenKhoan($don) : null,
            'ma_nguoi_xac_nhan' => $nguoi->ma_nguoi_dung,
            'thoi_gian_thanh_toan' => now(),
        ]);
    }

    private function dinhDangTien(float $soTien): string
    {
        return number_format($soTien, 0, ',', '.');
    }
}

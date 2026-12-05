<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\HoanTienKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\DonDatSan;
use App\Models\HoanTien;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Services\Kho\CaThuNganService;
use App\Services\NhatKyService;
use App\Services\ThongBaoService;
use Illuminate\Support\Facades\DB;

/**
 * Ghi nhận việc sân đã trả lại tiền cho khách (đơn HỦY hoặc HẾT HẠN).
 *
 * Chính sách đã chốt: đơn hủy / hết hạn thì toàn bộ tiền khách đã trả (kể cả tiền cọc,
 * kể cả tiền chuyển sau khi đơn hết hạn) được chuyển khoản lại cho khách.
 * Có thể hoàn nhiều lần; tổng không vượt số tiền phải hoàn.
 */
class HoanTienService
{
    /**
     * @throws HoanTienKhongHopLeException
     * @throws KhongCoQuyenDatSanException
     */
    public function hoan(
        DonDatSan $don,
        NguoiDung $nguoiThucHien,
        float $soTien,
        string $phuongThuc,
        ?string $maGiaoDich = null,
        ?string $taiKhoanNhan = null,
        ?string $ghiChu = null,
    ): HoanTien {
        if (! in_array($phuongThuc, [XacNhanThanhToanService::TIEN_MAT, XacNhanThanhToanService::CHUYEN_KHOAN], true)) {
            throw new HoanTienKhongHopLeException('Phương thức hoàn tiền không hợp lệ.');
        }

        $coSo = $don->coSo();
        if (! $coSo || ! $nguoiThucHien->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền hoàn tiền cho đơn của cơ sở này.');
        }

        $soTien = round($soTien, 2);

        $hoanTien = DB::transaction(function () use ($don, $nguoiThucHien, $soTien, $phuongThuc, $maGiaoDich, $taiKhoanNhan, $ghiChu) {
            /** @var DonDatSan $don */
            $don = DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();

            if (! $don->laDonPhaiHoanTien() && ! $don->coTienTraDu()) {
                throw new HoanTienKhongHopLeException("Đơn {$don->ma_don_code} không có khoản tiền cần hoàn.");
            }

            $phaiHoan = $don->soTienPhaiHoan();

            if ($phaiHoan <= 0) {
                throw new HoanTienKhongHopLeException("Đơn {$don->ma_don_code} không còn tiền phải hoàn.");
            }

            if ($soTien <= 0 || $soTien > $phaiHoan) {
                throw new HoanTienKhongHopLeException(sprintf(
                    'Số tiền hoàn phải lớn hơn 0 và không vượt quá %s đ.',
                    number_format($phaiHoan, 0, ',', '.'),
                ));
            }

            $maCoSo = $don->coSo()?->ma_co_so;
            $ca = $maCoSo ? app(CaThuNganService::class)->caChoGiaoDich($nguoiThucHien, (int) $maCoSo, $phuongThuc) : null;

            $hoanTien = HoanTien::create([
                'ma_don_dat' => $don->ma_don_dat,
                'so_tien' => $soTien,
                'phuong_thuc' => $phuongThuc,
                'ma_giao_dich' => $maGiaoDich,
                'tai_khoan_nhan' => $taiKhoanNhan,
                'ghi_chu' => $ghiChu,
                'ma_nguoi_thuc_hien' => $nguoiThucHien->ma_nguoi_dung,
                'ma_ca' => $ca?->ma_ca,
                'thoi_gian_hoan' => now(),
            ]);

            $tenPt = $phuongThuc === XacNhanThanhToanService::TIEN_MAT ? 'tiền mặt' : 'chuyển khoản';
            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::DON_HOAN_TIEN,
                doiTuongLoai: 'don_dat_san',
                doiTuongId: (int) $don->ma_don_dat,
                moTa: sprintf('Hoàn %s đ (%s) cho khách của đơn %s.', number_format($soTien, 0, ',', '.'), $tenPt, $don->ma_don_code),
                nguoiThucHien: $nguoiThucHien,
                maCoSo: $don->coSo()?->ma_co_so,
                duLieuMoi: ['ma_hoan_tien' => $hoanTien->ma_hoan_tien, 'so_tien' => $soTien, 'phuong_thuc' => $phuongThuc, 'tai_khoan_nhan' => $taiKhoanNhan],
            );

            return $hoanTien;
        });

        app(ThongBaoService::class)->gui(
            nguoiNhan: $don->fresh('khachHang')?->khachHang,
            tieuDe: 'Đã hoàn tiền cho đơn '.$don->ma_don_code,
            noiDung: sprintf('Sân đã hoàn lại %s đ cho đơn %s.', number_format($soTien, 0, ',', '.'), $don->ma_don_code),
            loai: 'DON_HOAN_TIEN',
            lienKet: route('don-cua-toi.show', $don, false),
        );

        return $hoanTien;
    }
}

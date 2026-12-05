<?php

namespace App\Services\DatSan;

use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\HoSoChuSan;

/**
 * Tạo ảnh mã VietQR (qua dịch vụ img.vietqr.io) để khách quét bằng app ngân hàng:
 * tự điền số tài khoản của chủ sân, số tiền và nội dung chuyển khoản.
 *
 * Chỉ tạo link ảnh, KHÔNG tự xác nhận tiền đã về: nhân viên vẫn phải bấm xác nhận
 * sau khi kiểm tra tài khoản.
 */
class VietQrService
{
    /**
     * Mã QR cho tiền sân của một đơn: nội dung "THANHTOAN <mã đơn>".
     *
     * @return array{url: string, nganHang: string, soTaiKhoan: string, tenTaiKhoan: string, noiDung: string, soTien: float}|null
     */
    public function thongTinChuyenKhoan(DonDatSan $don, float $soTien): ?array
    {
        return $this->taoChoCoSo($don->coSo(), $soTien, XacNhanThanhToanService::noiDungChuyenKhoan($don));
    }

    /**
     * Tài khoản nhận tiền là tài khoản ngân hàng của chủ cơ sở (ho_so_chu_san).
     *
     * @return array{url: string, nganHang: string, soTaiKhoan: string, tenTaiKhoan: string, noiDung: string, soTien: float}|null
     */
    public function taoChoCoSo(?CoSoSan $coSo, float $soTien, string $noiDung): ?array
    {
        $chuSan = $coSo?->chuSan;
        $hoSo = $chuSan ? HoSoChuSan::find($chuSan->ma_nguoi_dung) : null;

        if (! $hoSo || ! $hoSo->so_tai_khoan_ngan_hang || ! $hoSo->ten_ngan_hang || $soTien <= 0) {
            return null;
        }

        $nganHang = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $hoSo->ten_ngan_hang));
        $soTaiKhoan = preg_replace('/\s+/', '', $hoSo->so_tai_khoan_ngan_hang);

        $url = sprintf('https://img.vietqr.io/image/%s-%s-compact2.png?%s', rawurlencode($nganHang), rawurlencode($soTaiKhoan), http_build_query([
            'amount' => (int) round($soTien),
            'addInfo' => $noiDung,
            'accountName' => (string) $hoSo->ten_tai_khoan_ngan_hang,
        ]));

        return [
            'url' => $url,
            'nganHang' => $hoSo->ten_ngan_hang,
            'soTaiKhoan' => $soTaiKhoan,
            'tenTaiKhoan' => (string) $hoSo->ten_tai_khoan_ngan_hang,
            'noiDung' => $noiDung,
            'soTien' => $soTien,
        ];
    }
}

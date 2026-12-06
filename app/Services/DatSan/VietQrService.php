<?php

namespace App\Services\DatSan;

use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\HoSoChuSan;

/**
 * Tạo đường dẫn ảnh mã VietQR theo thông tin tài khoản ngân hàng của chủ sân
 * để khách quét chuyển khoản với sẵn số tiền và nội dung đối soát.
 */
class VietQrService
{
    /**
     * Tạo thông tin và ảnh mã VietQR chuyển khoản cho một đơn đặt sân.
     *
     * @return array{url: string, nganHang: string, soTaiKhoan: string, tenTaiKhoan: string, noiDung: string, soTien: float}|null
     */
    public function thongTinChuyenKhoan(DonDatSan $don, float $soTien): ?array
    {
        return $this->taoChoCoSo($don->coSo(), $soTien, XacNhanThanhToanService::noiDungChuyenKhoan($don));
    }

    /**
     * Dựng URL ảnh VietQR theo tài khoản ngân hàng chủ cơ sở (trả null nếu chưa cấu hình).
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

<?php

namespace App\Services\DatSan;

use App\Models\DonDatSan;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\URL;

/**
 * Sinh mã QR check-in nhận sân có chữ ký số cho từng đơn đặt sân.
 * Ảnh QR được sinh dưới dạng data URI SVG (hoạt động nội bộ, không phụ thuộc dịch vụ ngoài).
 */
class QrCheckInService
{
    /** Tạo URL có chữ ký số để nhân viên quét check-in. */
    public function urlCheckIn(DonDatSan $don): string
    {
        return URL::signedRoute('quan-tri.check-in.quet', ['don' => $don->ma_don_dat]);
    }

    /** Sinh mã QR dạng data:image/svg+xml;base64,... để nhúng thẳng vào thẻ <img>. */
    public function taoAnhQrDataUri(DonDatSan $don): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'scale' => 6,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($this->urlCheckIn($don));
    }
}

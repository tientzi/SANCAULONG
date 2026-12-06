<?php

namespace App\Services\DatSan;

/**
 * Đối tượng truyền dữ liệu (DTO) biểu diễn một khung giờ đặt trên một sân trong một ngày.
 * Giờ sử dụng định dạng HH:MM hoặc HH:MM:SS theo bước 30 phút.
 */
final class KhungGioDat
{
    public function __construct(
        public readonly int $maSan,
        public readonly string $ngay,
        public readonly string $gioBatDau,
        public readonly string $gioKetThuc,
    ) {}
}

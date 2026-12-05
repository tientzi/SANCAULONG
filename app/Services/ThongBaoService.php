<?php

namespace App\Services;

use App\Models\NguoiDung;
use App\Notifications\ThongBaoHeThongNotification;
use Illuminate\Support\Facades\Cache;

/**
 * Gửi thông báo trong app cho một hoặc nhiều người dùng.
 */
class ThongBaoService
{
    public static function cacheKey(int $maNguoiDung): string
    {
        return 'chuong_thong_bao_'.$maNguoiDung;
    }

    public static function xoaCache(int $maNguoiDung): void
    {
        Cache::forget(self::cacheKey($maNguoiDung));
    }

    public function gui(
        ?NguoiDung $nguoiNhan,
        string $tieuDe,
        string $noiDung,
        string $loai = 'HE_THONG',
        ?string $lienKet = null,
    ): void {
        if (! $nguoiNhan || in_array($nguoiNhan->trang_thai, ['LOCKED', 'DELETED'], true)) {
            return;
        }

        $nguoiNhan->notify(new ThongBaoHeThongNotification($tieuDe, $noiDung, $loai, $lienKet));
        self::xoaCache((int) $nguoiNhan->ma_nguoi_dung);
    }

    /** @param iterable<NguoiDung> $nguoiNhans */
    public function guiChoNhieu(
        iterable $nguoiNhans,
        string $tieuDe,
        string $noiDung,
        string $loai = 'HE_THONG',
        ?string $lienKet = null,
    ): void {
        foreach ($nguoiNhans as $nguoiNhan) {
            $this->gui($nguoiNhan, $tieuDe, $noiDung, $loai, $lienKet);
        }
    }
}

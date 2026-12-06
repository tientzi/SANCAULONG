<?php

namespace App\Services;

use App\Models\NguoiDung;
use App\Notifications\ThongBaoHeThongNotification;
use Illuminate\Support\Facades\Cache;

/**
 * Quản lý việc gửi thông báo trong hệ thống và làm mới cache chuông thông báo.
 */
class ThongBaoService
{
    /** Tạo khóa cache lưu trạng thái thông báo của người dùng. */
    public static function cacheKey(int $maNguoiDung): string
    {
        return 'chuong_tb_v2_'.$maNguoiDung;
    }

    /** Xóa cache chuông thông báo khi có thay đổi mới. */
    public static function xoaCache(int $maNguoiDung): void
    {
        Cache::forget(self::cacheKey($maNguoiDung));
    }

    /** Gửi thông báo cho một người dùng nếu tài khoản đang hoạt động. */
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

    /**
     * Gửi cùng một thông báo tới danh sách người nhận.
     *
     * @param  iterable<NguoiDung>  $nguoiNhans
     */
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

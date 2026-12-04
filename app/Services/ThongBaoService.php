<?php

namespace App\Services;

use App\Models\NguoiDung;
use App\Notifications\ThongBaoHeThongNotification;

/**
 * Gửi thông báo trong app cho một hoặc nhiều người dùng.
 */
class ThongBaoService
{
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

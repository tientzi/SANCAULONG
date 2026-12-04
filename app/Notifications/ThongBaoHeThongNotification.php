<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Thông báo trong ứng dụng (lưu vào bảng notifications chuẩn Laravel).
 */
class ThongBaoHeThongNotification extends Notification
{
    public function __construct(
        public readonly string $tieuDe,
        public readonly string $noiDung,
        public readonly string $loai = 'HE_THONG',
        public readonly ?string $lienKet = null,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{loai: string, tieu_de: string, noi_dung: string, lien_ket: ?string} */
    public function toDatabase(object $notifiable): array
    {
        return [
            'loai' => $this->loai,
            'tieu_de' => $this->tieuDe,
            'noi_dung' => $this->noiDung,
            'lien_ket' => $this->lienKet,
        ];
    }
}

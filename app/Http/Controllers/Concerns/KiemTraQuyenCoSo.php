<?php

namespace App\Http\Controllers\Concerns;

use App\Models\CoSoSan;
use App\Models\NguoiDung;

/**
 * Trait dùng chung để kiểm tra quyền thao tác của quản trị viên trên một cơ sở sân.
 */
trait KiemTraQuyenCoSo
{
    /**
     * Chặn chủ cơ sở (OWNER) thao tác trên cơ sở không thuộc quyền quản lý của mình.
     */
    protected function kiemTraQuyenCoSo(NguoiDung $user, CoSoSan $coSo): void
    {
        if ($user->isOwner() && ! $user->coQuyenTrenCoSo($coSo)) {
            abort(403, 'Bạn không có quyền quản lý cơ sở này.');
        }
    }
}

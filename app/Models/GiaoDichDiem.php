<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiaoDichDiem extends Model
{
    protected $table = 'giao_dich_diem';

    protected $primaryKey = 'ma_giao_dich_diem';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_khach_hang',
        'loai',
        'so_diem',
        'so_du_sau',
        'tham_chieu_loai',
        'tham_chieu_id',
        'mo_ta',
    ];

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }
}

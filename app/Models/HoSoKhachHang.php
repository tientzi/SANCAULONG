<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng ho_so_khach_hang - lưu thông tin bổ sung, điểm thưởng và hạng của khách hàng.
 */
class HoSoKhachHang extends Model
{
    protected $table = 'ho_so_khach_hang';
    protected $primaryKey = 'ma_nguoi_dung';
    public $incrementing = false;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_nguoi_dung',
        'ngay_sinh',
        'gioi_tinh',
        'ghi_chu',
        'diem_kha_dung',
        'diem_tich_luy',
        'ma_hang',
    ];

    protected function casts(): array
    {
        return [
            'ngay_sinh' => 'date',
            'ngay_tao' => 'datetime',
            'diem_kha_dung' => 'integer',
            'diem_tich_luy' => 'integer',
        ];
    }

    // Quan hệ bảng

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }

    public function hang(): BelongsTo
    {
        return $this->belongsTo(HangKhachHang::class, 'ma_hang', 'ma_hang');
    }
}

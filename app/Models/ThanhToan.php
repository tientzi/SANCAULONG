<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng thanh_toan - ghi nhận các lần thu tiền cho đơn đặt sân hoặc lịch cố định.
 */
class ThanhToan extends Model
{
    protected $table = 'thanh_toan';
    protected $primaryKey = 'ma_thanh_toan';
    public $incrementing = true;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_don_dat',
        'ma_lich_co_dinh',
        'phuong_thuc',
        'so_tien',
        'trang_thai',
        'ma_giao_dich',
        'noi_dung_chuyen_khoan',
        'ma_nguoi_xac_nhan',
        'thoi_gian_thanh_toan',
    ];

    protected function casts(): array
    {
        return [
            'so_tien' => 'decimal:2',
            'thoi_gian_thanh_toan' => 'datetime',
            'ngay_tao' => 'datetime',
        ];
    }

    // Quan hệ bảng

    public function donDatSan(): BelongsTo
    {
        return $this->belongsTo(DonDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function lichDatCoDinh(): BelongsTo
    {
        return $this->belongsTo(LichDatCoDinh::class, 'ma_lich_co_dinh', 'ma_lich_co_dinh');
    }

    public function nguoiXacNhan(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_xac_nhan', 'ma_nguoi_dung');
    }
}

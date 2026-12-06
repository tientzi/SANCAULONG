<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng chi_tiet_gia_dat_san - lưu chi tiết tính tiền sân theo từng đoạn giá.
 */
class ChiTietGiaDatSan extends Model
{
    protected $table = 'chi_tiet_gia_dat_san';
    protected $primaryKey = 'ma_chi_tiet_gia';
    public $incrementing = true;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_chi_tiet',
        'ma_gia',
        'loai_ngay_ap_dung',
        'loai_khach_ap_dung',
        'gio_bat_dau',
        'gio_ket_thuc',
        'so_phut',
        'gia_moi_gio',
        'thanh_tien',
    ];

    protected function casts(): array
    {
        return [
            'so_phut' => 'integer',
            'gia_moi_gio' => 'decimal:2',
            'thanh_tien' => 'decimal:2',
            'ngay_tao' => 'datetime',
        ];
    }

    // Quan hệ bảng

    public function chiTietDatSan(): BelongsTo
    {
        return $this->belongsTo(ChiTietDatSan::class, 'ma_chi_tiet', 'ma_chi_tiet');
    }

    public function bangGiaSan(): BelongsTo
    {
        return $this->belongsTo(BangGiaSan::class, 'ma_gia', 'ma_gia');
    }
}

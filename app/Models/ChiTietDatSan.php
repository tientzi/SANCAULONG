<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng chi_tiet_dat_san - lưu từng khung giờ đặt sân trong một đơn đặt sân.
 */
class ChiTietDatSan extends Model
{
    protected $table = 'chi_tiet_dat_san';
    protected $primaryKey = 'ma_chi_tiet';
    public $incrementing = true;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_don_dat',
        'ma_san',
        'ngay_choi',
        'gio_bat_dau',
        'gio_ket_thuc',
        'tien_san',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'ngay_choi' => 'date',
            'tien_san' => 'decimal:2',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    // Quan hệ bảng

    public function donDatSan(): BelongsTo
    {
        return $this->belongsTo(DonDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'ma_san', 'ma_san');
    }

    public function chiTietGiaDatSans(): HasMany
    {
        return $this->hasMany(ChiTietGiaDatSan::class, 'ma_chi_tiet', 'ma_chi_tiet');
    }
}

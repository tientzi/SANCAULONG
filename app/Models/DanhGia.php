<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DanhGia extends Model
{
    protected $table = 'danh_gia';

    protected $primaryKey = 'ma_danh_gia';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_don_dat',
        'ma_khach_hang',
        'ma_co_so',
        'so_sao',
        'nhan_xet',
        'hinh_anhs',
        'phan_hoi',
        'ma_nguoi_phan_hoi',
        'phan_hoi_luc',
        'bi_an',
    ];

    protected function casts(): array
    {
        return [
            'hinh_anhs' => 'array',
            'phan_hoi_luc' => 'datetime',
            'bi_an' => 'boolean',
            'ngay_tao' => 'datetime',
        ];
    }

    public function donDatSan(): BelongsTo
    {
        return $this->belongsTo(DonDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function nguoiPhanHoi(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_phan_hoi', 'ma_nguoi_dung');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_danh_gia';
    }
}

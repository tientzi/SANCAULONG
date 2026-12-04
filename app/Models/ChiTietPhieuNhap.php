<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChiTietPhieuNhap extends Model
{
    protected $table = 'chi_tiet_phieu_nhap';

    protected $primaryKey = 'ma_ct_nhap';

    public $timestamps = false;

    protected $fillable = [
        'ma_phieu_nhap',
        'ma_san_pham',
        'so_luong',
        'don_gia_nhap',
        'thanh_tien',
        'gia_von_sau_nhap',
    ];

    protected function casts(): array
    {
        return [
            'don_gia_nhap' => 'decimal:2',
            'thanh_tien' => 'decimal:2',
            'gia_von_sau_nhap' => 'decimal:2',
        ];
    }

    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'ma_san_pham', 'ma_san_pham');
    }
}

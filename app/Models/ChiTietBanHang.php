<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChiTietBanHang extends Model
{
    protected $table = 'chi_tiet_ban_hang';

    protected $primaryKey = 'ma_ct_ban';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_don_ban',
        'ma_san_pham',
        'ten_san_pham',
        'don_vi',
        'so_luong',
        'don_gia_ban',
        'gia_von_luc_ban',
        'thanh_tien',
        'da_go',
    ];

    protected function casts(): array
    {
        return [
            'don_gia_ban' => 'decimal:2',
            'gia_von_luc_ban' => 'decimal:2',
            'thanh_tien' => 'decimal:2',
            'da_go' => 'boolean',
        ];
    }

    public function donBanHang(): BelongsTo
    {
        return $this->belongsTo(DonBanHang::class, 'ma_don_ban', 'ma_don_ban');
    }

    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'ma_san_pham', 'ma_san_pham');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_ct_ban';
    }
}

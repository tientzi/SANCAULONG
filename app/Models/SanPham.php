<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SanPham extends Model
{
    protected $table = 'san_pham';

    protected $primaryKey = 'ma_san_pham';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_co_so',
        'sku',
        'ten_san_pham',
        'don_vi',
        'gia_ban',
        'gia_von',
        'ton_kho',
        'ton_toi_thieu',
        'mo_ta',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'gia_ban' => 'decimal:2',
            'gia_von' => 'decimal:2',
            'ton_kho' => 'integer',
            'ton_toi_thieu' => 'integer',
            'dang_hoat_dong' => 'boolean',
        ];
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function sapHetHang(): bool
    {
        return (int) $this->ton_kho <= (int) $this->ton_toi_thieu;
    }

    public function getRouteKeyName(): string
    {
        return 'ma_san_pham';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng dich_vu - quản lý dịch vụ đi kèm sân theo từng cơ sở (thuê vợt, cầu, đèn...).
 */
class DichVu extends Model
{
    public const CACH_TINH_THEO_LAN = 'THEO_LAN';

    public const CACH_TINH_THEO_GIO = 'THEO_GIO';

    protected $table = 'dich_vu';

    protected $primaryKey = 'ma_dich_vu';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_co_so',
        'ten_dich_vu',
        'don_vi',
        'don_gia',
        'cach_tinh',
        'mo_ta',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'don_gia' => 'decimal:2',
            'dang_hoat_dong' => 'boolean',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    // Quan hệ bảng

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_dich_vu';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NhaCungCap extends Model
{
    protected $table = 'nha_cung_cap';

    protected $primaryKey = 'ma_ncc';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_co_so',
        'ten_ncc',
        'so_dien_thoai',
        'email',
        'dia_chi',
        'ghi_chu',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return ['dang_hoat_dong' => 'boolean'];
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_ncc';
    }
}

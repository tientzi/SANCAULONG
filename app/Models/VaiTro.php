<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng vai_tro - danh mục vai trò người dùng trong hệ thống (ADMIN, OWNER, STAFF, CASHIER, CUSTOMER).
 */
class VaiTro extends Model
{
    public const ADMIN = 'ADMIN';
    public const OWNER = 'OWNER';
    public const STAFF = 'STAFF';
    public const CASHIER = 'CASHIER';
    public const CUSTOMER = 'CUSTOMER';

    protected $table = 'vai_tro';
    protected $primaryKey = 'ma_vai_tro';
    public $incrementing = true;
    protected $keyType = 'int';

    // Bảng chỉ có cột ngay_tao, không có cột cập nhật.
    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_code',
        'ten_vai_tro',
        'mo_ta',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'dang_hoat_dong' => 'boolean',
            'ngay_tao' => 'datetime',
        ];
    }

    // Quan hệ bảng

    public function nguoiDungs(): HasMany
    {
        return $this->hasMany(NguoiDung::class, 'ma_vai_tro', 'ma_vai_tro');
    }

    public function quyens(): BelongsToMany
    {
        return $this->belongsToMany(Quyen::class, 'vai_tro_quyen', 'ma_vai_tro', 'ma_quyen');
    }
}

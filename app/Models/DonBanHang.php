<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DonBanHang extends Model
{
    public const LOAI_BAN_LE = 'BAN_LE';

    public const LOAI_GOP_DON_SAN = 'GOP_DON_SAN';

    protected $table = 'don_ban_hang';

    protected $primaryKey = 'ma_don_ban';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_don_code',
        'ma_co_so',
        'ma_khach_hang',
        'ma_don_dat',
        'ma_nhan_vien',
        'ma_ca',
        'loai_ban',
        'tong_tien',
        'trang_thai',
        'ghi_chu',
    ];

    protected function casts(): array
    {
        return [
            'tong_tien' => 'decimal:2',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    public function donDatSan(): BelongsTo
    {
        return $this->belongsTo(DonDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function nhanVien(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nhan_vien', 'ma_nguoi_dung');
    }

    public function chiTiets(): HasMany
    {
        return $this->hasMany(ChiTietBanHang::class, 'ma_don_ban', 'ma_don_ban');
    }

    public function thanhToans(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_don_ban', 'ma_don_ban');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_don_ban';
    }
}

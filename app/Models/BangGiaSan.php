<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng bang_gia_san - giá theo giờ của từng sân / loại ngày / loại khách.
 * Trigger trong DB chặn các khoảng giá chồng lấn.
 */
class BangGiaSan extends Model
{
    protected $table = 'bang_gia_san';
    protected $primaryKey = 'ma_gia';
    public $incrementing = true;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_san',
        'loai_ngay',
        'loai_khach',
        'gio_bat_dau',
        'gio_ket_thuc',
        'gia_moi_gio',
        'tu_ngay',
        'den_ngay',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'gia_moi_gio' => 'decimal:2',
            'tu_ngay' => 'date',
            'den_ngay' => 'date',
            'dang_hoat_dong' => 'boolean',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    public const LOAI_NGAY_THUONG = 'NGAY_THUONG';
    public const LOAI_NGAY_CUOI_TUAN = 'CUOI_TUAN';
    public const LOAI_NGAY_LE = 'NGAY_LE';

    public const LOAI_KHACH_VANG_LAI = 'VANG_LAI';
    public const LOAI_KHACH_CO_DINH = 'CO_DINH';

    public const DANH_SACH_LOAI_NGAY = [
        self::LOAI_NGAY_THUONG => 'Ngày thường',
        self::LOAI_NGAY_CUOI_TUAN => 'Cuối tuần',
        self::LOAI_NGAY_LE => 'Ngày lễ',
    ];

    public const DANH_SACH_LOAI_KHACH = [
        self::LOAI_KHACH_VANG_LAI => 'Vãng lai',
        self::LOAI_KHACH_CO_DINH => 'Cố định',
    ];

    public function getGioBatDauHienThiAttribute(): string
    {
        return $this->gio_bat_dau ? substr((string) $this->gio_bat_dau, 0, 5) : '';
    }

    public function getGioKetThucHienThiAttribute(): string
    {
        return $this->gio_ket_thuc ? substr((string) $this->gio_ket_thuc, 0, 5) : '';
    }

    public function getTenLoaiNgayAttribute(): string
    {
        return self::DANH_SACH_LOAI_NGAY[$this->loai_ngay] ?? $this->loai_ngay;
    }

    public function getTenLoaiKhachAttribute(): string
    {
        return self::DANH_SACH_LOAI_KHACH[$this->loai_khach] ?? $this->loai_khach;
    }

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'ma_san', 'ma_san');
    }

    public function chiTietGiaDatSans(): HasMany
    {
        return $this->hasMany(ChiTietGiaDatSan::class, 'ma_gia', 'ma_gia');
    }
}

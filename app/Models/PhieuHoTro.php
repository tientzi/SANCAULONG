<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PhieuHoTro extends Model
{
    protected $table = 'phieu_ho_tro';

    protected $primaryKey = 'ma_phieu';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_phieu_code',
        'ma_khach_hang',
        'ma_co_so',
        'ma_don_dat',
        'tieu_de',
        'trang_thai',
        'ma_nhan_vien_phu_trach',
    ];

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function donDatSan(): BelongsTo
    {
        return $this->belongsTo(DonDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function nhanVienPhuTrach(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nhan_vien_phu_trach', 'ma_nguoi_dung');
    }

    public function tinNhans(): HasMany
    {
        return $this->hasMany(TinNhanHoTro::class, 'ma_phieu', 'ma_phieu');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_phieu';
    }
}

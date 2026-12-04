<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PhieuNhap extends Model
{
    protected $table = 'phieu_nhap';

    protected $primaryKey = 'ma_phieu_nhap';

    public $timestamps = false;

    protected $fillable = [
        'ma_phieu_code',
        'ma_co_so',
        'ma_ncc',
        'ma_nguoi_nhap',
        'ma_ca',
        'phuong_thuc_thanh_toan',
        'tong_tien',
        'ghi_chu',
        'ngay_nhap',
    ];

    protected function casts(): array
    {
        return [
            'tong_tien' => 'decimal:2',
            'ngay_nhap' => 'datetime',
        ];
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function nhaCungCap(): BelongsTo
    {
        return $this->belongsTo(NhaCungCap::class, 'ma_ncc', 'ma_ncc');
    }

    public function nguoiNhap(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_nhap', 'ma_nguoi_dung');
    }

    public function chiTiets(): HasMany
    {
        return $this->hasMany(ChiTietPhieuNhap::class, 'ma_phieu_nhap', 'ma_phieu_nhap');
    }
}

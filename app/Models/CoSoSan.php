<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng co_so_san - quản lý thông tin các cơ sở sân cầu lông.
 */
class CoSoSan extends Model
{
    protected $table = 'co_so_san';

    protected $primaryKey = 'ma_co_so';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    public function getRouteKeyName(): string
    {
        return 'ma_co_so';
    }

    protected $fillable = [
        'ma_chu_san',
        'ma_co_so_code',
        'ten_co_so',
        'dia_chi',
        'phuong_xa',
        'tinh_thanh',
        'so_dien_thoai',
        'gio_mo_cua',
        'gio_dong_cua',
        'phan_tram_giam_co_dinh',
        'mo_ta',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'dang_hoat_dong' => 'boolean',
            'phan_tram_giam_co_dinh' => 'decimal:2',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    // Hàm hỗ trợ nghiệp vụ

    /** Lấy phần trăm giảm giá áp dụng cho lịch cố định (0–100, mặc định 10%). */
    public function phanTramGiamCoDinh(): float
    {
        return max(0.0, min(100.0, (float) ($this->phan_tram_giam_co_dinh ?? 10)));
    }

    /** Quy đổi phần trăm giảm lịch cố định sang tỷ lệ thập phân. */
    public function tyLeGiamCoDinh(): float
    {
        return round($this->phanTramGiamCoDinh() / 100, 4);
    }

    /** Định dạng chuỗi phần trăm giảm lịch cố định để hiển thị gọn. */
    public function nhanPhanTramGiamCoDinh(): string
    {
        return rtrim(rtrim(number_format($this->phanTramGiamCoDinh(), 2, '.', ''), '0'), '.');
    }

    // Quan hệ bảng

    public function chuSan(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_chu_san', 'ma_nguoi_dung');
    }

    /** Khuyến mãi riêng của cơ sở này. */
    public function khuyenMai(): HasMany
    {
        return $this->hasMany(KhuyenMai::class, 'ma_co_so', 'ma_co_so');
    }

    /** Nhân viên được gắn làm việc tại cơ sở này. */
    public function nhanVien(): HasMany
    {
        return $this->hasMany(NguoiDung::class, 'ma_co_so', 'ma_co_so');
    }

    public function sans(): HasMany
    {
        return $this->hasMany(San::class, 'ma_co_so', 'ma_co_so');
    }
}

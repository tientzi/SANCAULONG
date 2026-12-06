<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng lich_dat_co_dinh - quản lý lịch đặt sân cố định hàng tuần theo chu kỳ tháng.
 */
class LichDatCoDinh extends Model
{
    protected $table = 'lich_dat_co_dinh';

    protected $primaryKey = 'ma_lich_co_dinh';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    public const TEN_THU = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];

    public function getRouteKeyName(): string
    {
        return 'ma_lich_co_dinh';
    }

    protected $fillable = [
        'ma_khach_hang',
        'ma_san',
        'cac_thu',
        'gio_bat_dau',
        'gio_ket_thuc',
        'tu_ngay',
        'den_ngay',
        'phi_co_dinh_da_chot',
        'trang_thai',
        'ghi_chu',
    ];

    protected function casts(): array
    {
        return [
            'tu_ngay' => 'date',
            'den_ngay' => 'date',
            'phi_co_dinh_da_chot' => 'decimal:2',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    // Hàm hỗ trợ nghiệp vụ

    /** Chuyển chuỗi cac_thu thành mảng số thứ trong tuần (1..7). */
    public function danhSachThu(): array
    {
        return array_map('intval', array_filter(explode(',', (string) $this->cac_thu)));
    }

    /** Tạo chuỗi hiển thị các thứ trong tuần (ví dụ: T2, T4, T6). */
    public function moTaThu(): string
    {
        return implode(', ', array_map(fn (int $t) => self::TEN_THU[$t] ?? $t, $this->danhSachThu()));
    }

    // Quan hệ bảng

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'ma_san', 'ma_san');
    }

    /** Các đơn tháng của lịch (mỗi tháng một đơn). */
    public function donThangs(): HasMany
    {
        return $this->hasMany(DonDatSan::class, 'ma_lich_co_dinh', 'ma_lich_co_dinh');
    }

    public function thanhToans(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_lich_co_dinh', 'ma_lich_co_dinh');
    }
}

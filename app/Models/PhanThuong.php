<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng phan_thuong - quản lý danh mục phần thưởng đổi từ điểm tích lũy thành viên.
 */
class PhanThuong extends Model
{
    public const PHAM_VI_SAN = 'SAN';

    public const PHAM_VI_DICH_VU = 'DICH_VU';

    protected $table = 'phan_thuong';

    protected $primaryKey = 'ma_phan_thuong';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_co_so',
        'ten_phan_thuong',
        'pham_vi_ap_dung',
        'so_diem_can',
        'loai_giam',
        'gia_tri_giam',
        'giam_toi_da',
        'don_hang_toi_thieu',
        'so_ngay_hieu_luc',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'gia_tri_giam' => 'decimal:2',
            'giam_toi_da' => 'decimal:2',
            'don_hang_toi_thieu' => 'decimal:2',
            'dang_hoat_dong' => 'boolean',
        ];
    }

    // Quan hệ bảng

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_phan_thuong';
    }
}

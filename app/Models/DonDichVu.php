<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng don_dich_vu: dịch vụ gắn vào đơn (lúc đặt hoặc phát sinh khi khách đang chơi).
 * Lưu snapshot tên, đơn vị, đơn giá tại thời điểm thêm.
 */
class DonDichVu extends Model
{
    public const THOI_DIEM_LUC_DAT = 'LUC_DAT';

    public const THOI_DIEM_PHAT_SINH = 'PHAT_SINH';

    protected $table = 'don_dich_vu';

    protected $primaryKey = 'ma_don_dich_vu';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_don_dat',
        'ma_dich_vu',
        'ten_dich_vu',
        'don_vi',
        'don_gia',
        'so_luong',
        'thanh_tien',
        'thoi_diem_them',
        'ma_nguoi_them',
        'ghi_chu',
    ];

    protected function casts(): array
    {
        return [
            'don_gia' => 'decimal:2',
            'so_luong' => 'decimal:2',
            'thanh_tien' => 'decimal:2',
            'ngay_tao' => 'datetime',
        ];
    }

    public function donDatSan(): BelongsTo
    {
        return $this->belongsTo(DonDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function dichVu(): BelongsTo
    {
        return $this->belongsTo(DichVu::class, 'ma_dich_vu', 'ma_dich_vu');
    }

    public function nguoiThem(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_them', 'ma_nguoi_dung');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_don_dich_vu';
    }
}

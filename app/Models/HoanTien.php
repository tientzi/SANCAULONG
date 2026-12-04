<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng hoan_tien - mỗi lần sân trả lại tiền cho khách của một đơn đã HỦY hoặc HẾT HẠN.
 * Tiền phải hoàn của đơn = tổng thanh_toan DA_THANH_TOAN - tổng hoan_tien.
 */
class HoanTien extends Model
{
    protected $table = 'hoan_tien';

    protected $primaryKey = 'ma_hoan_tien';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_don_dat',
        'so_tien',
        'phuong_thuc',
        'ma_giao_dich',
        'tai_khoan_nhan',
        'ghi_chu',
        'ma_nguoi_thuc_hien',
        'ma_ca',
        'thoi_gian_hoan',
    ];

    protected function casts(): array
    {
        return [
            'so_tien' => 'decimal:2',
            'thoi_gian_hoan' => 'datetime',
            'ngay_tao' => 'datetime',
        ];
    }

    public function donDatSan(): BelongsTo
    {
        return $this->belongsTo(DonDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_thuc_hien', 'ma_nguoi_dung');
    }
}

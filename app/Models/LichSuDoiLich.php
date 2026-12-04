<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng lich_su_doi_lich: ghi nhận mỗi lần đổi sân / đổi giờ của một chi tiết đặt sân.
 */
class LichSuDoiLich extends Model
{
    protected $table = 'lich_su_doi_lich';

    protected $primaryKey = 'ma_lich_su';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_don_dat',
        'ma_chi_tiet',
        'ma_san_cu',
        'ngay_cu',
        'gio_bat_dau_cu',
        'gio_ket_thuc_cu',
        'tien_san_cu',
        'ma_san_moi',
        'ngay_moi',
        'gio_bat_dau_moi',
        'gio_ket_thuc_moi',
        'tien_san_moi',
        'chenh_lech',
        'ly_do',
        'ma_nguoi_thuc_hien',
    ];

    protected function casts(): array
    {
        return [
            'ngay_cu' => 'date',
            'ngay_moi' => 'date',
            'tien_san_cu' => 'decimal:2',
            'tien_san_moi' => 'decimal:2',
            'chenh_lech' => 'decimal:2',
            'ngay_tao' => 'datetime',
        ];
    }

    public function donDatSan(): BelongsTo
    {
        return $this->belongsTo(DonDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function chiTietDatSan(): BelongsTo
    {
        return $this->belongsTo(ChiTietDatSan::class, 'ma_chi_tiet', 'ma_chi_tiet');
    }

    public function sanCu(): BelongsTo
    {
        return $this->belongsTo(San::class, 'ma_san_cu', 'ma_san');
    }

    public function sanMoi(): BelongsTo
    {
        return $this->belongsTo(San::class, 'ma_san_moi', 'ma_san');
    }

    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_thuc_hien', 'ma_nguoi_dung');
    }
}

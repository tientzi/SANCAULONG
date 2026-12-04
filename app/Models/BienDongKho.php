<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BienDongKho extends Model
{
    protected $table = 'bien_dong_kho';

    protected $primaryKey = 'ma_bien_dong';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_co_so',
        'ma_san_pham',
        'loai',
        'so_luong_thay_doi',
        'ton_truoc',
        'ton_sau',
        'tham_chieu_loai',
        'tham_chieu_id',
        'ghi_chu',
        'ma_nguoi_thuc_hien',
    ];

    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'ma_san_pham', 'ma_san_pham');
    }

    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_thuc_hien', 'ma_nguoi_dung');
    }
}

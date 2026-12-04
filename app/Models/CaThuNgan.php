<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaThuNgan extends Model
{
    public const DANG_MO = 'DANG_MO';

    public const DA_DONG = 'DA_DONG';

    protected $table = 'ca_thu_ngan';

    protected $primaryKey = 'ma_ca';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_co_so',
        'ma_nhan_vien',
        'mo_luc',
        'dong_luc',
        'tien_dau_ca',
        'tien_ky_vong',
        'tien_thuc_te',
        'chenh_lech',
        'ly_do_chenh_lech',
        'ghi_chu',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'mo_luc' => 'datetime',
            'dong_luc' => 'datetime',
            'tien_dau_ca' => 'decimal:2',
            'tien_ky_vong' => 'decimal:2',
            'tien_thuc_te' => 'decimal:2',
            'chenh_lech' => 'decimal:2',
            'ngay_tao' => 'datetime',
        ];
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function nhanVien(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nhan_vien', 'ma_nguoi_dung');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_ca';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TinNhanHoTro extends Model
{
    protected $table = 'tin_nhan_ho_tro';

    protected $primaryKey = 'ma_tin_nhan';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_phieu',
        'ma_nguoi_gui',
        'noi_dung',
        'la_nhan_vien',
    ];

    protected function casts(): array
    {
        return ['la_nhan_vien' => 'boolean', 'ngay_tao' => 'datetime'];
    }

    public function phieu(): BelongsTo
    {
        return $this->belongsTo(PhieuHoTro::class, 'ma_phieu', 'ma_phieu');
    }

    public function nguoiGui(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_gui', 'ma_nguoi_dung');
    }
}

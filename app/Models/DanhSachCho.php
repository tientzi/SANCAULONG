<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DanhSachCho extends Model
{
    protected $table = 'danh_sach_cho';

    protected $primaryKey = 'ma_cho';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_khach_hang',
        'ma_co_so',
        'ma_san',
        'ngay_choi',
        'gio_bat_dau',
        'gio_ket_thuc',
        'trang_thai',
        'da_bao_luc',
        'ghi_chu',
    ];

    protected function casts(): array
    {
        return [
            'ngay_choi' => 'date',
            'da_bao_luc' => 'datetime',
            'ngay_tao' => 'datetime',
        ];
    }

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'ma_san', 'ma_san');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_cho';
    }
}

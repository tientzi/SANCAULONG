<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng lich_san_ngay - bảng khóa giao dịch theo cặp (ma_san, ngay) để chống trùng lịch đặt sân.
 */
class LichSanNgay extends Model
{
    protected $table = 'lich_san_ngay';
    protected $primaryKey = 'ma_san';
    public $incrementing = false;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_san',
        'ngay',
    ];

    protected function casts(): array
    {
        return [
            'ngay' => 'date:Y-m-d',
            'ngay_tao' => 'datetime',
        ];
    }

    // Hàm hỗ trợ nghiệp vụ

    /** Đảm bảo câu lệnh UPDATE/DELETE lọc đúng theo khóa kép (ma_san, ngay). */
    protected function setKeysForSaveQuery($query): Builder
    {
        return $query
            ->where('ma_san', $this->getRawOriginal('ma_san') ?? $this->getAttribute('ma_san'))
            ->where('ngay', $this->getRawOriginal('ngay') ?? $this->getAttributes()['ngay']);
    }

    // Quan hệ bảng

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'ma_san', 'ma_san');
    }
}

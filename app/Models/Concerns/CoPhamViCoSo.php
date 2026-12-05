<?php

namespace App\Models\Concerns;

use App\Models\CoSoSan;
use App\Models\NguoiDung;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dùng cho bảng có cột ma_co_so (NULL = áp dụng chung cho mọi cơ sở, chỉ ADMIN sửa;
 * có giá trị = riêng cơ sở đó). Hiện dùng cho khuyen_mai.
 */
trait CoPhamViCoSo
{
    /** Cơ sở sở hữu dòng này; NULL = dùng chung. */
    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    /** Dòng dùng chung cho mọi cơ sở (chỉ ADMIN được sửa). */
    public function laToanHeThong(): bool
    {
        return $this->ma_co_so === null;
    }

    /**
     * Scope: các dòng dùng được cho một cơ sở = dòng chung (ma_co_so IS NULL)
     * hoặc dòng riêng của đúng cơ sở đó.
     */
    public function scopeApDungChoCoSo(Builder $query, int $maCoSo): Builder
    {
        return $query->where(function ($q) use ($maCoSo) {
            $q->whereNull('ma_co_so')->orWhere('ma_co_so', $maCoSo);
        });
    }

    /**
     * Scope: các dòng mà một người dùng được XEM trong khu quản trị.
     * - ADMIN: tất cả.
     * - OWNER: dòng chung + của các cơ sở mình sở hữu.
     * - STAFF: dòng chung + của cơ sở mình được gắn.
     * - Vai trò khác: không thấy gì.
     */
    public function scopeHienThiCho(Builder $query, NguoiDung $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isOwner()) {
            return $query->where(function ($q) use ($user) {
                $q->whereNull('ma_co_so')
                    ->orWhereIn('ma_co_so', CoSoSan::query()
                        ->where('ma_chu_san', $user->ma_nguoi_dung)
                        ->select('ma_co_so'));
            });
        }

        if ($user->isStaff()) {
            return $query->where(function ($q) use ($user) {
                $q->whereNull('ma_co_so');
                if ($user->ma_co_so !== null) {
                    $q->orWhere('ma_co_so', $user->ma_co_so);
                }
            });
        }

        return $query->whereRaw('1 = 0');
    }

    /** Tên phạm vi để hiển thị: "Toàn hệ thống" hoặc tên cơ sở. */
    public function getTenPhamViAttribute(): string
    {
        return $this->ma_co_so === null ? 'Toàn hệ thống' : ($this->coSo->ten_co_so ?? 'Cơ sở #'.$this->ma_co_so);
    }
}

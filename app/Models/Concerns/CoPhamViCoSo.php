<?php

namespace App\Models\Concerns;

use App\Models\CoSoSan;
use App\Models\NguoiDung;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trait phạm vi cơ sở cho các bảng có cột ma_co_so (NULL = toàn hệ thống, có giá trị = riêng cơ sở).
 */
trait CoPhamViCoSo
{
    // Quan hệ bảng

    /** Cơ sở sở hữu bản ghi (NULL nếu áp dụng toàn hệ thống). */
    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    // Hàm hỗ trợ nghiệp vụ

    /** Kiểm tra bản ghi có áp dụng chung toàn hệ thống hay không. */
    public function laToanHeThong(): bool
    {
        return $this->ma_co_so === null;
    }

    /** Lọc các bản ghi áp dụng được cho một cơ sở (gồm bản ghi chung và bản ghi riêng). */
    public function scopeApDungChoCoSo(Builder $query, int $maCoSo): Builder
    {
        return $query->where(function ($q) use ($maCoSo) {
            $q->whereNull('ma_co_so')->orWhere('ma_co_so', $maCoSo);
        });
    }

    /** Lọc các bản ghi hiển thị theo quyền của người dùng trong khu quản trị. */
    public function scopeHienThiCho(Builder $query, NguoiDung $user): Builder
    {
        // Quản trị viên xem toàn bộ dữ liệu
        if ($user->isAdmin()) {
            return $query;
        }

        // Chủ sân xem bản ghi chung và bản ghi thuộc các cơ sở mình sở hữu
        if ($user->isOwner()) {
            return $query->where(function ($q) use ($user) {
                $q->whereNull('ma_co_so')
                    ->orWhereIn('ma_co_so', CoSoSan::query()
                        ->where('ma_chu_san', $user->ma_nguoi_dung)
                        ->select('ma_co_so'));
            });
        }

        // Nhân viên xem bản ghi chung và bản ghi thuộc cơ sở được gắn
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

    /** Trả về tên phạm vi hiển thị (Toàn hệ thống hoặc tên cơ sở). */
    public function getTenPhamViAttribute(): string
    {
        return $this->ma_co_so === null ? 'Toàn hệ thống' : ($this->coSo->ten_co_so ?? 'Cơ sở #'.$this->ma_co_so);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HangKhachHang extends Model
{
    protected $table = 'hang_khach_hang';

    protected $primaryKey = 'ma_hang';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = ['ma_code', 'ten_hang', 'diem_toi_thieu', 'mo_ta'];
}

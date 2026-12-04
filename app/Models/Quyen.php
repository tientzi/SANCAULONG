<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Quyen extends Model
{
    protected $table = 'quyen';

    protected $primaryKey = 'ma_quyen';

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = ['ma_code', 'nhom', 'ten_quyen', 'mo_ta'];

    public function vaiTros(): BelongsToMany
    {
        return $this->belongsToMany(VaiTro::class, 'vai_tro_quyen', 'ma_quyen', 'ma_vai_tro');
    }
}

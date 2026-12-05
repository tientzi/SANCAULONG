<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng nhat_ky_kiem_toan: lưu dấu vết các thao tác quan trọng (tiền, lịch, bảng giá, nhân sự...).
 */
class NhatKyKiemToan extends Model
{
    public const DON_XAC_NHAN_THANH_TOAN = 'DON_XAC_NHAN_THANH_TOAN';

    public const DON_GHI_NHAN_TIEN_SAU_HUY = 'DON_GHI_NHAN_TIEN_SAU_HUY';

    public const DON_HUY = 'DON_HUY';

    public const DON_HOAN_TIEN = 'DON_HOAN_TIEN';

    public const DON_NHAN_SAN = 'DON_NHAN_SAN';

    public const DON_HOAN_THANH = 'DON_HOAN_THANH';

    public const DON_DOI_LICH = 'DON_DOI_LICH';

    public const DICH_VU_THEM = 'DICH_VU_THEM';

    public const DICH_VU_SUA = 'DICH_VU_SUA';

    public const DICH_VU_DOI_TRANG_THAI = 'DICH_VU_DOI_TRANG_THAI';

    public const DON_THEM_DICH_VU = 'DON_THEM_DICH_VU';

    public const DON_GO_DICH_VU = 'DON_GO_DICH_VU';

    public const KHO_NHAP = 'KHO_NHAP';

    public const KHO_DIEU_CHINH = 'KHO_DIEU_CHINH';

    public const POS_BAN_LE = 'POS_BAN_LE';

    public const POS_GOP_SAN = 'POS_GOP_SAN';

    public const POS_GO_HANG = 'POS_GO_HANG';

    public const POS_DOI_HANG = 'POS_DOI_HANG';

    public const CA_MO = 'CA_MO';

    public const CA_CHOT = 'CA_CHOT';

    public const PHAN_QUYEN_CAP_NHAT = 'PHAN_QUYEN_CAP_NHAT';

    public const SAO_LUU_TAO = 'SAO_LUU_TAO';

    public const SAO_LUU_KHOI_PHUC = 'SAO_LUU_KHOI_PHUC';

    public const SAO_LUU_XOA = 'SAO_LUU_XOA';

    public const SAN_KHOA = 'SAN_KHOA';

    public const SAN_MO_KHOA = 'SAN_MO_KHOA';

    public const BANG_GIA_THEM = 'BANG_GIA_THEM';

    public const BANG_GIA_SUA = 'BANG_GIA_SUA';

    public const BANG_GIA_DOI_TRANG_THAI = 'BANG_GIA_DOI_TRANG_THAI';

    public const NHAN_VIEN_THEM = 'NHAN_VIEN_THEM';

    public const NHAN_VIEN_SUA = 'NHAN_VIEN_SUA';

    public const NHAN_VIEN_DOI_TRANG_THAI = 'NHAN_VIEN_DOI_TRANG_THAI';

    public const NHAN_VIEN_DAT_LAI_MAT_KHAU = 'NHAN_VIEN_DAT_LAI_MAT_KHAU';

    public const KHACH_HANG_SUA = 'KHACH_HANG_SUA';

    public const KHACH_HANG_DOI_TRANG_THAI = 'KHACH_HANG_DOI_TRANG_THAI';

    public const KHACH_HANG_DIEU_CHINH_DIEM = 'KHACH_HANG_DIEU_CHINH_DIEM';

    protected $table = 'nhat_ky_kiem_toan';

    protected $primaryKey = 'ma_nhat_ky';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = null;

    protected $fillable = [
        'ma_nguoi_thuc_hien',
        'ma_co_so',
        'hanh_dong',
        'doi_tuong_loai',
        'doi_tuong_id',
        'mo_ta',
        'du_lieu_cu',
        'du_lieu_moi',
        'dia_chi_ip',
    ];

    protected function casts(): array
    {
        return [
            'du_lieu_cu' => 'array',
            'du_lieu_moi' => 'array',
            'ngay_tao' => 'datetime',
        ];
    }

    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_thuc_hien', 'ma_nguoi_dung');
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\CoPhamViCoSo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng khuyen_mai.
 */
class KhuyenMai extends Model
{
    use CoPhamViCoSo;

    public const LOAI_PHAN_TRAM = 'PHAN_TRAM';

    public const LOAI_SO_TIEN = 'SO_TIEN';

    public const AP_DUNG_TAT_CA = 'TAT_CA';

    public const AP_DUNG_VANG_LAI = 'VANG_LAI';

    public const AP_DUNG_THANH_VIEN = 'THANH_VIEN';

    public const AP_DUNG_CO_DINH = 'CO_DINH';

    public const PHAM_VI_SAN = 'SAN';

    public const PHAM_VI_DICH_VU = 'DICH_VU';

    protected $table = 'khuyen_mai';

    protected $primaryKey = 'ma_khuyen_mai';

    public $incrementing = true;

    protected $keyType = 'int';

    // Bảng không có cột ngay_tao / ngay_cap_nhat.
    public $timestamps = false;

    const CREATED_AT = null;

    const UPDATED_AT = null;

    /**
     * Khóa dùng để binding route.
     */
    public function getRouteKeyName(): string
    {
        return 'ma_khuyen_mai';
    }

    protected $fillable = [
        'ma_code',
        'ma_co_so',
        'ma_khach_hang',
        'ten_khuyen_mai',
        'pham_vi_ap_dung',
        'loai_giam',
        'gia_tri_giam',
        'giam_toi_da',
        'don_hang_toi_thieu',
        'ap_dung_cho',
        'tu_luc',
        'den_luc',
        'so_luong_toi_da',
        'so_luong_da_dung',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'gia_tri_giam' => 'decimal:2',
            'giam_toi_da' => 'decimal:2',
            'don_hang_toi_thieu' => 'decimal:2',
            'tu_luc' => 'datetime',
            'den_luc' => 'datetime',
            'so_luong_toi_da' => 'integer',
            'so_luong_da_dung' => 'integer',
            'dang_hoat_dong' => 'boolean',
        ];
    }

    /**
     * Mã code này có bị trùng không, nếu đặt trong phạm vi $maCoSo?
     * - $maCoSo = NULL (toàn hệ thống): trùng nếu BẤT KỲ khuyến mãi nào đã dùng mã đó.
     * - $maCoSo có giá trị: trùng nếu cùng cơ sở đã có mã đó, hoặc mã toàn hệ thống trùng tên.
     * (Hai cơ sở khác nhau được dùng cùng tên mã.)
     * $khoa = true: khóa các dòng trùng (dùng trong transaction để chống 2 người tạo cùng lúc).
     */
    public static function maBiTrung(string $maCode, ?int $maCoSo, ?int $boQuaMaKhuyenMai = null, bool $khoa = false): bool
    {
        $query = static::query()->where('ma_code', $maCode);

        if ($boQuaMaKhuyenMai !== null) {
            $query->where('ma_khuyen_mai', '<>', $boQuaMaKhuyenMai);
        }

        if ($maCoSo !== null) {
            $query->where(function ($q) use ($maCoSo) {
                $q->whereNull('ma_co_so')->orWhere('ma_co_so', $maCoSo);
            });
        }

        if ($khoa) {
            $query->lockForUpdate();
        }

        return $query->exists();
    }

    public function donDatSans(): HasMany
    {
        return $this->hasMany(DonDatSan::class, 'ma_khuyen_mai', 'ma_khuyen_mai');
    }

    /**
     * Mô tả ngắn mức giảm giá (VD: "10%" hoặc "50.000 đ").
     */
    public function getMoTaGiamGiaAttribute(): string
    {
        if ($this->loai_giam === self::LOAI_PHAN_TRAM) {
            $phanTram = rtrim(rtrim((string) $this->gia_tri_giam, '0'), '.');

            return $phanTram.'%';
        }

        return number_format((float) $this->gia_tri_giam, 0, ',', '.').' đ';
    }

    /**
     * Xác định nhãn trạng thái và màu sắc trực quan:
     * - Tạm ngừng: dang_hoat_dong = false
     * - Đã hết hạn: den_luc < now
     * - Chưa bắt đầu: tu_luc > now
     * - Đã hết lượt: so_luong_toi_da != null && so_luong_da_dung >= so_luong_toi_da
     * - Đang diễn ra: thật sự sử dụng được
     */
    public function getNhanTrangThaiAttribute(): array
    {
        $now = now();

        if (! $this->dang_hoat_dong) {
            return [
                'nhan' => 'Tạm ngừng',
                'class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'dot' => 'bg-rose-500',
                'co_the_dung' => false,
            ];
        }

        if ($this->den_luc && $now->gt($this->den_luc)) {
            return [
                'nhan' => 'Đã hết hạn',
                'class' => 'bg-gray-100 text-gray-700 border-gray-300',
                'dot' => 'bg-gray-500',
                'co_the_dung' => false,
            ];
        }

        if ($this->tu_luc && $now->lt($this->tu_luc)) {
            return [
                'nhan' => 'Chưa bắt đầu',
                'class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'dot' => 'bg-amber-500',
                'co_the_dung' => false,
            ];
        }

        if ($this->so_luong_toi_da !== null && $this->so_luong_da_dung >= $this->so_luong_toi_da) {
            return [
                'nhan' => 'Đã hết lượt',
                'class' => 'bg-orange-50 text-orange-700 border-orange-200',
                'dot' => 'bg-orange-500',
                'co_the_dung' => false,
            ];
        }

        return [
            'nhan' => 'Đang diễn ra',
            'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'dot' => 'bg-emerald-500',
            'co_the_dung' => true,
        ];
    }

    /**
     * Diễn giải quy tắc khuyến mãi bằng chữ tự nhiên.
     */
    public function getDienGiaiQuyTacAttribute(): string
    {
        $parts = [];

        // 1. Mức giảm
        if ($this->loai_giam === self::LOAI_PHAN_TRAM) {
            $phanTram = rtrim(rtrim((string) $this->gia_tri_giam, '0'), '.');
            $text = "Giảm {$phanTram}%";
            if ($this->giam_toi_da !== null && (float) $this->giam_toi_da > 0) {
                $text .= ' (tối đa '.number_format((float) $this->giam_toi_da, 0, ',', '.').' đ)';
            }
            $parts[] = $text;
        } else {
            $parts[] = 'Giảm '.number_format((float) $this->gia_tri_giam, 0, ',', '.').' đ';
        }

        // 2. Đơn tối thiểu
        if ((float) $this->don_hang_toi_thieu > 0) {
            $parts[] = 'cho đơn từ '.number_format((float) $this->don_hang_toi_thieu, 0, ',', '.').' đ';
        } else {
            $parts[] = 'không giới hạn giá trị đơn tối thiểu';
        }

        // 3. Đối tượng áp dụng
        $doiTuongMap = [
            self::AP_DUNG_TAT_CA => 'áp dụng cho mọi loại khách',
            self::AP_DUNG_VANG_LAI => 'chỉ áp dụng cho khách vãng lai',
            self::AP_DUNG_THANH_VIEN => 'chỉ áp dụng cho khách hàng thành viên',
            self::AP_DUNG_CO_DINH => 'chỉ áp dụng cho khách đặt lịch cố định',
        ];
        $parts[] = $doiTuongMap[$this->ap_dung_cho] ?? 'áp dụng cho mọi loại khách';

        // 4. Số lượng
        if ($this->so_luong_toi_da !== null) {
            $parts[] = "tổng cộng {$this->so_luong_toi_da} lượt (đã dùng {$this->so_luong_da_dung})";
        } else {
            $parts[] = "không giới hạn số lượt sử dụng (đã dùng {$this->so_luong_da_dung})";
        }

        return implode(', ', $parts).'.';
    }
}

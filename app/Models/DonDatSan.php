<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Bảng don_dat_san - một đơn có thể gồm nhiều chi tiết (nhiều sân / khung giờ).
 * Huỷ đơn phải gọi sp_huy_don_dat_san, không tự cập nhật trạng thái bằng PHP.
 */
class DonDatSan extends Model
{
    /** Chỉ thanh toán / cọc tiền sân trước, tiền dịch vụ tính sau. */
    public const KIEU_TT_DICH_VU_TINH_SAU = 'TINH_SAU';

    /** Thanh toán toàn bộ tiền dịch vụ kèm lúc cọc sân. */
    public const KIEU_TT_DICH_VU_GOM_VOI_COC = 'GOM_VOI_COC';

    protected $table = 'don_dat_san';

    protected $primaryKey = 'ma_don_dat';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_don_code',
        'ma_khach_hang',
        'ma_nhan_vien_tao',
        'ma_khuyen_mai',
        'ma_lich_co_dinh',
        'ky_lich_co_dinh',
        'loai_khach_ap_dung',
        'tien_san',
        'tien_giam',
        'tien_dich_vu',
        'tien_hang',
        'kieu_thanh_toan_dich_vu',
        'tong_thanh_toan',
        'tien_giu_lai',
        'thoi_gian_giu_lai',
        'trang_thai',
        'thoi_gian_het_han_giu_cho',
        'ghi_chu',
        'ly_do_huy',
    ];

    protected function casts(): array
    {
        return [
            'tien_san' => 'decimal:2',
            'tien_giam' => 'decimal:2',
            'tien_dich_vu' => 'decimal:2',
            'tien_hang' => 'decimal:2',
            'tong_thanh_toan' => 'decimal:2',
            'tien_giu_lai' => 'decimal:2',
            'thoi_gian_giu_lai' => 'datetime',
            'thoi_gian_het_han_giu_cho' => 'datetime',
            'ky_lich_co_dinh' => 'date',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    public function nhanVienTao(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nhan_vien_tao', 'ma_nguoi_dung');
    }

    public function khuyenMai(): BelongsTo
    {
        return $this->belongsTo(KhuyenMai::class, 'ma_khuyen_mai', 'ma_khuyen_mai');
    }

    public function chiTietDatSans(): HasMany
    {
        return $this->hasMany(ChiTietDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    /** Lịch cố định sinh ra đơn này (NULL = đơn thường). */
    public function lichCoDinh(): BelongsTo
    {
        return $this->belongsTo(LichDatCoDinh::class, 'ma_lich_co_dinh', 'ma_lich_co_dinh');
    }

    public function thanhToans(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function lichSuDoiLichs(): HasMany
    {
        return $this->hasMany(LichSuDoiLich::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function donDichVus(): HasMany
    {
        return $this->hasMany(DonDichVu::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function donBanHangs(): HasMany
    {
        return $this->hasMany(DonBanHang::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function danhGia(): HasOne
    {
        return $this->hasOne(DanhGia::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_don_dat';
    }

    /** Tiền sân sau khi trừ khuyến mãi (khuyến mãi chỉ áp lên tiền sân, không âm). */
    public function tienSanSauGiam(): float
    {
        return round(max((float) $this->tien_san - (float) $this->tien_giam, 0), 2);
    }

    /** Tiền sân khách phải trả (voucher giảm dịch vụ không trừ vào tiền sân). */
    public function tienSanPhaiTra(): float
    {
        return $this->laGiamDichVu() ? round((float) $this->tien_san, 2) : $this->tienSanSauGiam();
    }

    /** Đơn đang dùng voucher giảm giá DỊCH VỤ (tien_giam là phần giảm trên tiền dịch vụ, không phải tiền sân). */
    public function laGiamDichVu(): bool
    {
        if (! $this->ma_khuyen_mai) {
            return false;
        }

        return ($this->khuyenMai?->pham_vi_ap_dung ?? KhuyenMai::PHAM_VI_SAN) === KhuyenMai::PHAM_VI_DICH_VU;
    }

    /** Tính tổng cần thanh toán khớp ràng buộc DB: MAX(tien_san - tien_giam, 0) + tien_dich_vu + tien_hang. */
    public function tinhTongThanhToan(): float
    {
        return round($this->tienSanSauGiam() + (float) $this->tien_dich_vu + (float) $this->tien_hang, 2);
    }

    /** Cập nhật lại tong_thanh_toan từ các thành phần tiền hiện tại. */
    public function dongBoTongThanhToan(): void
    {
        $this->update(['tong_thanh_toan' => $this->tinhTongThanhToan()]);
    }

    /**
     * Tổng tiền ĐÃ THỰC NHẬN cho đơn (cọc + các lần trả sau), chỉ tính thanh toán DA_THANH_TOAN.
     * Không trừ tiền đã hoàn (xem soTienDaHoan / soTienPhaiHoan).
     */
    public function soTienDaTra(): float
    {
        if ($this->relationLoaded('thanhToans')) {
            return round((float) $this->thanhToans->where('trang_thai', 'DA_THANH_TOAN')->sum('so_tien'), 2);
        }

        return round((float) $this->thanhToans()->where('trang_thai', 'DA_THANH_TOAN')->sum('so_tien'), 2);
    }

    /** Số tiền còn phải thu (không âm, đã trừ phần thực nhận ròng = đã trả - đã hoàn). */
    public function soTienConLai(): float
    {
        $daTraRong = max($this->soTienDaTra() - $this->soTienDaHoan(), 0);

        return round(max((float) $this->tong_thanh_toan - $daTraRong, 0), 2);
    }

    public function hoanTiens(): HasMany
    {
        return $this->hasMany(HoanTien::class, 'ma_don_dat', 'ma_don_dat');
    }

    /** Đơn đã hủy / hết hạn: mọi tiền khách đã trả phải được hoàn lại. */
    public function laDonPhaiHoanTien(): bool
    {
        return in_array($this->trang_thai, ['DA_HUY', 'HET_HAN'], true);
    }

    /** Đơn còn hiệu lực nhưng khách đã trả vượt tổng tiền (vd sau khi đổi sang giờ rẻ hơn). */
    public function coTienTraDu(): bool
    {
        return ! $this->laDonPhaiHoanTien()
            && round($this->soTienDaTra() - (float) $this->tong_thanh_toan - $this->soTienDaHoan(), 2) > 0;
    }

    public function soTienDaHoan(): float
    {
        if ($this->relationLoaded('hoanTiens')) {
            return round((float) $this->hoanTiens->sum('so_tien'), 2);
        }

        return round((float) $this->hoanTiens()->sum('so_tien'), 2);
    }

    /**
     * Số tiền sân còn nợ khách:
     *   - đơn hủy / hết hạn: đã thu - tiền cọc sân giữ lại (khách hủy sau khi cọc / không đến) - đã hoàn;
     *   - đơn còn hiệu lực: phần trả dư - đã hoàn.
     */
    public function soTienPhaiHoan(): float
    {
        if ($this->laDonPhaiHoanTien()) {
            return round(max($this->soTienDaTra() - (float) $this->tien_giu_lai - $this->soTienDaHoan(), 0), 2);
        }

        return round(max($this->soTienDaTra() - (float) $this->tong_thanh_toan - $this->soTienDaHoan(), 0), 2);
    }

    /** Cơ sở của đơn (một đơn chỉ gồm sân của 1 cơ sở - DatSanService đảm bảo). */
    public function coSo(): ?CoSoSan
    {
        if ($this->relationLoaded('chiTietDatSans')) {
            $ctDau = $this->chiTietDatSans->first();
            if ($ctDau && $ctDau->relationLoaded('san') && $ctDau->san && $ctDau->san->relationLoaded('coSo')) {
                return $ctDau->san->coSo;
            }
        }

        return $this->chiTietDatSans()->with('san.coSo')->first()?->san?->coSo;
    }

    /** Thời điểm bắt đầu chơi sớm nhất trong đơn. */
    public function gioBatDauSomNhat(): ?Carbon
    {
        $chiTiet = $this->chiTietDatSans()->orderBy('ngay_choi')->orderBy('gio_bat_dau')->first();

        return $chiTiet ? Carbon::parse($chiTiet->ngay_choi->toDateString().' '.$chiTiet->gio_bat_dau) : null;
    }

    /** Đơn GIU_CHO đã quá hạn giữ chỗ (kể cả khi cron chưa kịp chuyển sang HET_HAN). */
    public function daQuaHanGiuCho(): bool
    {
        return $this->trang_thai === 'GIU_CHO'
            && $this->thoi_gian_het_han_giu_cho !== null
            && $this->thoi_gian_het_han_giu_cho->lte(now());
    }

    /** Thời điểm kết thúc muộn nhất của tất cả các khung giờ trong đơn. */
    public function gioKetThucMuonNhat(): ?Carbon
    {
        $chiTiets = $this->relationLoaded('chiTietDatSans')
            ? $this->chiTietDatSans
            : $this->chiTietDatSans()->get();

        $muonNhat = null;
        foreach ($chiTiets as $ct) {
            if (in_array($ct->trang_thai, ['DA_HUY', 'HET_HAN'], true)) {
                continue;
            }
            $ketThuc = Carbon::parse($ct->ngay_choi->toDateString().' '.$ct->gio_ket_thuc);
            if ($muonNhat === null || $ketThuc->gt($muonNhat)) {
                $muonNhat = $ketThuc;
            }
        }

        return $muonNhat;
    }

    /** Tất cả các khung giờ chơi trong đơn đều đã trôi qua thời điểm kết thúc. */
    public function daQuaGioChoi(): bool
    {
        $ketThuc = $this->gioKetThucMuonNhat();

        return $ketThuc !== null && $ketThuc->lte(now());
    }

    /** Mã QR Check-in chỉ còn hiệu lực khi đơn đang chờ nhận sân (DA_XAC_NHAN) và chưa qua giờ chơi. */
    public function qrCheckInConHieuLuc(): bool
    {
        return $this->trang_thai === 'DA_XAC_NHAN' && ! $this->daQuaGioChoi();
    }

    /**
     * Tóm tắt gọn cho đơn lịch cố định (chỉ gồm ngày bắt đầu, ngày kết thúc, khung giờ, sân và số buổi).
     *
     * @return array{ten_san: string, ten_co_so: string, gio_bat_dau: string, gio_ket_thuc: string, tu_ngay: Carbon, den_ngay: Carbon, so_buoi: int}|null
     */
    public function tomTatLichCoDinh(): ?array
    {
        if (! $this->ma_lich_co_dinh) {
            return null;
        }

        $chiTiets = ($this->relationLoaded('chiTietDatSans')
            ? $this->chiTietDatSans
            : $this->chiTietDatSans()->with('san.coSo')->get())
            ->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']])
            ->values();

        if ($chiTiets->isEmpty()) {
            return null;
        }

        $dau = $chiTiets->first();
        $cuoi = $chiTiets->last();

        return [
            'ten_san' => (string) ($dau->san?->ten_san ?? 'Sân'),
            'ten_co_so' => (string) ($dau->san?->coSo?->ten_co_so ?? ''),
            'gio_bat_dau' => substr((string) $dau->gio_bat_dau, 0, 5),
            'gio_ket_thuc' => substr((string) $dau->gio_ket_thuc, 0, 5),
            'tu_ngay' => $dau->ngay_choi,
            'den_ngay' => $cuoi->ngay_choi,
            'so_buoi' => $chiTiets->count(),
        ];
    }
}

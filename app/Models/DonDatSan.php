<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Bảng don_dat_san - quản lý đơn đặt sân, tiền sân, dịch vụ và trạng thái thanh toán.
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
            'tong_thanh_toan' => 'decimal:2',
            'tien_giu_lai' => 'decimal:2',
            'thoi_gian_giu_lai' => 'datetime',
            'thoi_gian_het_han_giu_cho' => 'datetime',
            'ky_lich_co_dinh' => 'date',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    // Quan hệ bảng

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

    public function donDichVus(): HasMany
    {
        return $this->hasMany(DonDichVu::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_don_dat';
    }

    // Hàm hỗ trợ nghiệp vụ

    /** Tính tiền sân sau khi trừ khuyến mãi (không âm). */
    public function tienSanSauGiam(): float
    {
        return round(max((float) $this->tien_san - (float) $this->tien_giam, 0), 2);
    }

    /** Tính tiền sân khách phải trả (không trừ voucher dành cho dịch vụ). */
    public function tienSanPhaiTra(): float
    {
        return $this->laGiamDichVu() ? round((float) $this->tien_san, 2) : $this->tienSanSauGiam();
    }

    /** Kiểm tra đơn có đang áp dụng voucher giảm giá dịch vụ hay không. */
    public function laGiamDichVu(): bool
    {
        if (! $this->ma_khuyen_mai) {
            return false;
        }

        return ($this->khuyenMai?->pham_vi_ap_dung ?? KhuyenMai::PHAM_VI_SAN) === KhuyenMai::PHAM_VI_DICH_VU;
    }

    /** Tính tổng tiền cần thanh toán của đơn (tiền sân sau giảm + tiền dịch vụ). */
    public function tinhTongThanhToan(): float
    {
        return round($this->tienSanSauGiam() + (float) $this->tien_dich_vu, 2);
    }

    /** Đồng bộ lại cột tong_thanh_toan theo các thành phần tiền hiện tại. */
    public function dongBoTongThanhToan(): void
    {
        $this->update(['tong_thanh_toan' => $this->tinhTongThanhToan()]);
    }

    /** Tính tổng số tiền đã thanh toán thành công của đơn. */
    public function soTienDaTra(): float
    {
        if ($this->relationLoaded('thanhToans')) {
            return round((float) $this->thanhToans->where('trang_thai', 'DA_THANH_TOAN')->sum('so_tien'), 2);
        }

        return round((float) $this->thanhToans()->where('trang_thai', 'DA_THANH_TOAN')->sum('so_tien'), 2);
    }

    /** Tính số tiền còn lại phải thu của đơn. */
    public function soTienConLai(): float
    {
        return round(max((float) $this->tong_thanh_toan - $this->soTienDaTra(), 0), 2);
    }

    /** Kiểm tra đơn đã bị hủy hoặc hết hạn giữ chỗ hay chưa. */
    public function laDonDaHuyHoacHetHan(): bool
    {
        return in_array($this->trang_thai, ['DA_HUY', 'HET_HAN'], true);
    }

    /** Lấy cơ sở sân tương ứng với đơn đặt. */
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

    /** Lấy thời điểm bắt đầu chơi sớm nhất trong đơn. */
    public function gioBatDauSomNhat(): ?Carbon
    {
        $chiTiet = $this->chiTietDatSans()->orderBy('ngay_choi')->orderBy('gio_bat_dau')->first();

        return $chiTiet ? Carbon::parse($chiTiet->ngay_choi->toDateString().' '.$chiTiet->gio_bat_dau) : null;
    }

    /** Kiểm tra đơn giữ chỗ đã quá thời hạn thanh toán hay chưa. */
    public function daQuaHanGiuCho(): bool
    {
        return $this->trang_thai === 'GIU_CHO'
            && $this->thoi_gian_het_han_giu_cho !== null
            && $this->thoi_gian_het_han_giu_cho->lte(now());
    }

    /** Lấy thời điểm kết thúc chơi muộn nhất trong các khung giờ còn hiệu lực. */
    public function gioKetThucMuonNhat(): ?Carbon
    {
        $chiTiets = $this->relationLoaded('chiTietDatSans')
            ? $this->chiTietDatSans
            : $this->chiTietDatSans()->get();

        // Tìm mốc kết thúc lớn nhất trong các chi tiết chưa hủy/hết hạn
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

    /** Kiểm tra toàn bộ khung giờ chơi trong đơn đã kết thúc hay chưa. */
    public function daQuaGioChoi(): bool
    {
        $ketThuc = $this->gioKetThucMuonNhat();

        return $ketThuc !== null && $ketThuc->lte(now());
    }

    /**
     * Trả về thông tin tóm tắt (sân, khung giờ, khoảng ngày, số buổi) cho đơn lịch cố định.
     *
     * @return array{ten_san: string, ten_co_so: string, gio_bat_dau: string, gio_ket_thuc: string, tu_ngay: Carbon, den_ngay: Carbon, so_buoi: int}|null
     */
    public function tomTatLichCoDinh(): ?array
    {
        if (! $this->ma_lich_co_dinh) {
            return null;
        }

        // Lấy và sắp xếp danh sách buổi chơi theo ngày và giờ tăng dần
        $chiTiets = ($this->relationLoaded('chiTietDatSans')
            ? $this->chiTietDatSans
            : $this->chiTietDatSans()->with('san.coSo')->get())
            ->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']])
            ->values();

        if ($chiTiets->isEmpty()) {
            return null;
        }

        // Tổng hợp thông tin buổi đầu, buổi cuối và tổng số buổi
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

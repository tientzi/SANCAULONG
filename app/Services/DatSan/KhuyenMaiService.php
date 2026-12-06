<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\KhuyenMaiKhongHopLeException;
use App\Models\DonDatSan;
use App\Models\KhuyenMai;
use Illuminate\Support\Facades\DB;

/**
 * Kiểm tra điều kiện, tính mức giảm và quản lý lượt sử dụng mã khuyến mãi cho đơn đặt sân.
 * Khóa dòng khuyến mãi trong transaction để ngăn vượt số lượt tối đa khi đặt đồng thời.
 */
class KhuyenMaiService
{
    /** Các trạng thái đơn không còn chiếm lượt sử dụng mã khuyến mãi. */
    public const TRANG_THAI_TRA_LUOT = ['DA_HUY', 'HET_HAN'];

    /** Đồng bộ lại số lượt đã dùng của mã khuyến mãi dựa trên các đơn còn hiệu lực. */
    public function dongBoLuotDung(int $maKhuyenMai): void
    {
        DB::transaction(function () use ($maKhuyenMai) {
            $khuyenMai = KhuyenMai::query()->whereKey($maKhuyenMai)->lockForUpdate()->first();

            if (! $khuyenMai) {
                return;
            }

            $dangDung = DonDatSan::query()
                ->where('ma_khuyen_mai', $maKhuyenMai)
                ->whereNotIn('trang_thai', self::TRANG_THAI_TRA_LUOT)
                ->count();

            if ($khuyenMai->so_luong_da_dung !== $dangDung) {
                $khuyenMai->forceFill(['so_luong_da_dung' => $dangDung])->save();
            }
        });
    }

    /**
     * Kiểm tra điều kiện mã khuyến mãi, tính số tiền giảm và giữ 1 lượt sử dụng.
     *
     * @return array{khuyenMai: KhuyenMai, tienGiam: float}
     *
     * @throws KhuyenMaiKhongHopLeException
     */
    public function apDung(string $maCode, int $maCoSo, string $loaiKhach, float $tienSan, ?int $maKhachHang = null, float $tienDichVu = 0.0): array
    {
        $ketQua = $this->xemTruoc($maCode, $maCoSo, $loaiKhach, $tienSan, $maKhachHang, $tienDichVu);
        $this->giuLuot($ketQua['khuyenMai']);

        return $ketQua;
    }

    /** Tăng 1 lượt sử dụng cho mã khuyến mãi đã được khóa trong transaction. */
    public function giuLuot(KhuyenMai $khuyenMai): void
    {
        $khuyenMai->increment('so_luong_da_dung');
    }

    /**
     * Khóa và kiểm tra mã khuyến mãi, tính mức giảm dự kiến mà chưa tăng lượt dùng.
     *
     * @return array{khuyenMai: KhuyenMai, tienGiam: float}
     *
     * @throws KhuyenMaiKhongHopLeException
     */
    public function xemTruoc(string $maCode, int $maCoSo, string $loaiKhach, float $tienSan, ?int $maKhachHang = null, float $tienDichVu = 0.0): array
    {
        // Tìm và khóa mã khuyến mãi (ưu tiên mã riêng của cơ sở trước mã chung)
        $maCode = strtoupper(preg_replace('/\s+/', '', $maCode));

        $khuyenMai = KhuyenMai::query()
            ->where('ma_code', $maCode)
            ->apDungChoCoSo($maCoSo)
            ->orderByRaw('ma_co_so IS NULL')
            ->lockForUpdate()
            ->first();

        if (! $khuyenMai) {
            throw new KhuyenMaiKhongHopLeException("Mã khuyến mãi '{$maCode}' không tồn tại hoặc không áp dụng cho cơ sở này.");
        }

        // Kiểm tra chủ sở hữu voucher cá nhân, phạm vi áp dụng và điều kiện đơn hàng
        if ($khuyenMai->ma_khach_hang !== null && (int) $khuyenMai->ma_khach_hang !== (int) $maKhachHang) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$maCode}' là voucher cá nhân của tài khoản khác.");
        }

        $laGiamDichVu = ($khuyenMai->pham_vi_ap_dung ?? KhuyenMai::PHAM_VI_SAN) === KhuyenMai::PHAM_VI_DICH_VU;
        if ($laGiamDichVu && $tienDichVu <= 0) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$maCode}' là voucher giảm giá dịch vụ — vui lòng chọn ít nhất 1 dịch vụ đi kèm để áp dụng.");
        }

        $coSoTinhGiam = $laGiamDichVu ? $tienDichVu : $tienSan;
        $this->kiemTraDieuKien($khuyenMai, $loaiKhach, $laGiamDichVu ? ($tienSan + $tienDichVu) : $tienSan);

        // Tính tiền giảm và giới hạn không vượt quá tiền sân
        $tienGiam = $this->tinhTienGiam($khuyenMai, $coSoTinhGiam);
        $tienGiam = min($tienGiam, $tienSan);

        return ['khuyenMai' => $khuyenMai, 'tienGiam' => $tienGiam];
    }

    /**
     * Kiểm tra trạng thái hoạt động, thời hạn, số lượt, đối tượng và giá trị đơn tối thiểu.
     *
     * @throws KhuyenMaiKhongHopLeException
     */
    private function kiemTraDieuKien(KhuyenMai $khuyenMai, string $loaiKhach, float $tienSan): void
    {
        $now = now();

        if (! $khuyenMai->dang_hoat_dong) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' đang tạm ngừng.");
        }

        if ($now->lt($khuyenMai->tu_luc) || $now->gt($khuyenMai->den_luc)) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' chưa đến hoặc đã hết thời gian áp dụng.");
        }

        if ($khuyenMai->so_luong_toi_da !== null && $khuyenMai->so_luong_da_dung >= $khuyenMai->so_luong_toi_da) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' đã hết lượt sử dụng.");
        }

        if ($khuyenMai->ap_dung_cho !== KhuyenMai::AP_DUNG_TAT_CA && $khuyenMai->ap_dung_cho !== $loaiKhach) {
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' không áp dụng cho loại khách của bạn.");
        }

        if ($tienSan < (float) $khuyenMai->don_hang_toi_thieu) {
            $toiThieu = number_format((float) $khuyenMai->don_hang_toi_thieu, 0, ',', '.');
            throw new KhuyenMaiKhongHopLeException("Mã '{$khuyenMai->ma_code}' chỉ áp dụng cho đơn từ {$toiThieu} đ.");
        }
    }

    /** Tính số tiền giảm theo loại phần trăm (có mức trần) hoặc số tiền cố định. */
    public function tinhTienGiam(KhuyenMai $khuyenMai, float $tienSan): float
    {
        if ($khuyenMai->loai_giam === KhuyenMai::LOAI_PHAN_TRAM) {
            $tienGiam = round($tienSan * (float) $khuyenMai->gia_tri_giam / 100);

            if ($khuyenMai->giam_toi_da !== null) {
                $tienGiam = min($tienGiam, (float) $khuyenMai->giam_toi_da);
            }
        } else {
            $tienGiam = (float) $khuyenMai->gia_tri_giam;
        }

        return min($tienGiam, $tienSan);
    }
}

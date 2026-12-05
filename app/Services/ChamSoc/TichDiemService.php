<?php

namespace App\Services\ChamSoc;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Models\DonBanHang;
use App\Models\DonDatSan;
use App\Models\GiaoDichDiem;
use App\Models\HangKhachHang;
use App\Models\HoSoKhachHang;
use App\Models\KhuyenMai;
use App\Models\NguoiDung;
use App\Models\PhanThuong;
use App\Services\ThongBaoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tích điểm & Đổi thưởng (Loyalty):
 *   - Quy đổi mặc định: 1 điểm / 10.000đ thực thanh toán (đơn đặt sân HOAN_THANH hoặc POS lẻ).
 *   - Tự động xét thăng hạng theo tổng điểm tích lũy (diem_tich_luy).
 *   - Dùng điểm khả dụng (diem_kha_dung) đổi mã khuyến mãi riêng (chỉ khách đó dùng, 1 lượt).
 */
class TichDiemService
{
    public const TIEN_MOI_DIEM = 10000;

    public function hoSoKhach(NguoiDung $khach): HoSoKhachHang
    {
        $hangMacDinh = HangKhachHang::orderBy('diem_toi_thieu')->first();

        return HoSoKhachHang::firstOrCreate(
            ['ma_nguoi_dung' => $khach->ma_nguoi_dung],
            [
                'diem_kha_dung' => 0,
                'diem_tich_luy' => 0,
                'ma_hang' => $hangMacDinh?->ma_hang,
            ],
        );
    }

    /** Tích điểm khi đơn đặt sân chuyển sang HOAN_THANH (chống cộng trùng). */
    public function tichDiemTuDonSan(DonDatSan $don): int
    {
        $don->loadMissing('khachHang');
        if (! $don->khachHang || ! $don->khachHang->isCustomer()) {
            return 0;
        }

        $daTraRong = max($don->soTienDaTra() - $don->soTienDaHoan(), 0);
        $soDiem = (int) floor($daTraRong / self::TIEN_MOI_DIEM);
        if ($soDiem <= 0) {
            return 0;
        }

        return $this->congDiem(
            khach: $don->khachHang,
            soDiem: $soDiem,
            loai: 'TICH_DON_SAN',
            thamChieuLoai: 'don_dat_san',
            thamChieuId: (int) $don->ma_don_dat,
            moTa: sprintf('Tích %d điểm từ đơn đặt sân %s (%s đ).', $soDiem, $don->ma_don_code, number_format($daTraRong, 0, ',', '.')),
        );
    }

    /** Tích điểm khi mua POS bán lẻ (nếu có gắn tài khoản khách hàng). */
    public function tichDiemTuPos(DonBanHang $donBan): int
    {
        $donBan->loadMissing('khachHang');
        if (! $donBan->khachHang || ! $donBan->khachHang->isCustomer()) {
            return 0;
        }

        $soDiem = (int) floor((float) $donBan->tong_tien / self::TIEN_MOI_DIEM);
        if ($soDiem <= 0) {
            return 0;
        }

        return $this->congDiem(
            khach: $donBan->khachHang,
            soDiem: $soDiem,
            loai: 'TICH_POS',
            thamChieuLoai: 'don_ban_hang',
            thamChieuId: (int) $donBan->ma_don_ban,
            moTa: sprintf('Tích %d điểm từ đơn POS %s (%s đ).', $soDiem, $donBan->ma_don_code, number_format((float) $donBan->tong_tien, 0, ',', '.')),
        );
    }

    /** Đổi điểm khả dụng lấy mã voucher giảm giá riêng (1 lượt, chỉ khách đó dùng được). */
    public function doiThuong(NguoiDung $khach, PhanThuong $phanThuong): KhuyenMai
    {
        if (! $khach->isCustomer()) {
            throw new DuLieuDatSanKhongHopLeException('Chỉ khách hàng mới được đổi thưởng.');
        }

        if (! $phanThuong->dang_hoat_dong) {
            throw new DuLieuDatSanKhongHopLeException('Phần thưởng này hiện đã tạm ngừng.');
        }

        $this->hoSoKhach($khach);

        $voucher = DB::transaction(function () use ($khach, $phanThuong) {
            /** @var HoSoKhachHang $hoSo */
            $hoSo = HoSoKhachHang::whereKey($khach->ma_nguoi_dung)->lockForUpdate()->firstOrFail();

            if ((int) $hoSo->diem_kha_dung < (int) $phanThuong->so_diem_can) {
                throw new DuLieuDatSanKhongHopLeException(sprintf(
                    'Bạn chỉ có %d điểm khả dụng, cần %d điểm để đổi phần thưởng này.',
                    $hoSo->diem_kha_dung,
                    $phanThuong->so_diem_can,
                ));
            }

            $soDuSau = (int) $hoSo->diem_kha_dung - (int) $phanThuong->so_diem_can;
            $hoSo->update(['diem_kha_dung' => $soDuSau]);

            $maCode = 'VCH'.now()->format('ymd').strtoupper(Str::random(5));
            $voucher = KhuyenMai::create([
                'ma_code' => $maCode,
                'ma_co_so' => $phanThuong->ma_co_so,
                'ma_khach_hang' => $khach->ma_nguoi_dung,
                'ten_khuyen_mai' => 'Đổi điểm: '.$phanThuong->ten_phan_thuong,
                'pham_vi_ap_dung' => $phanThuong->pham_vi_ap_dung ?: KhuyenMai::PHAM_VI_SAN,
                'loai_giam' => $phanThuong->loai_giam,
                'gia_tri_giam' => $phanThuong->gia_tri_giam,
                'giam_toi_da' => $phanThuong->giam_toi_da,
                'don_hang_toi_thieu' => $phanThuong->don_hang_toi_thieu,
                'ap_dung_cho' => KhuyenMai::AP_DUNG_TAT_CA,
                'tu_luc' => now(),
                'den_luc' => now()->addDays((int) $phanThuong->so_ngay_hieu_luc),
                'so_luong_toi_da' => 1,
                'so_luong_da_dung' => 0,
                'dang_hoat_dong' => true,
            ]);

            GiaoDichDiem::create([
                'ma_khach_hang' => $khach->ma_nguoi_dung,
                'loai' => 'DOI_THUONG',
                'so_diem' => -((int) $phanThuong->so_diem_can),
                'so_du_sau' => $soDuSau,
                'tham_chieu_loai' => 'khuyen_mai',
                'tham_chieu_id' => $voucher->ma_khuyen_mai,
                'mo_ta' => sprintf('Đổi %d điểm lấy mã %s (%s).', $phanThuong->so_diem_can, $maCode, $phanThuong->ten_phan_thuong),
            ]);

            return $voucher;
        });

        app(ThongBaoService::class)->gui(
            nguoiNhan: $khach,
            tieuDe: 'Đổi thưởng thành công: '.$voucher->ma_code,
            noiDung: sprintf('Bạn đã đổi thành công "%s". Nhập mã %s khi đặt sân trước ngày %s.', $phanThuong->ten_phan_thuong, $voucher->ma_code, $voucher->den_luc->format('d/m/Y')),
            loai: 'DOI_THUONG',
            lienKet: route('tich-diem.index', [], false),
        );

        return $voucher;
    }

    private function congDiem(NguoiDung $khach, int $soDiem, string $loai, string $thamChieuLoai, int $thamChieuId, string $moTa): int
    {
        $this->hoSoKhach($khach);

        $ketQua = DB::transaction(function () use ($khach, $soDiem, $loai, $thamChieuLoai, $thamChieuId, $moTa) {
            $daCong = GiaoDichDiem::query()
                ->where('ma_khach_hang', $khach->ma_nguoi_dung)
                ->where('loai', $loai)
                ->where('tham_chieu_loai', $thamChieuLoai)
                ->where('tham_chieu_id', $thamChieuId)
                ->exists();

            if ($daCong) {
                return ['daCong' => false, 'hangMoi' => null];
            }

            /** @var HoSoKhachHang $hoSo */
            $hoSo = HoSoKhachHang::whereKey($khach->ma_nguoi_dung)->lockForUpdate()->firstOrFail();
            $khaDungMoi = (int) $hoSo->diem_kha_dung + $soDiem;
            $tichLuyMoi = (int) $hoSo->diem_tich_luy + $soDiem;

            $hangPhuHop = HangKhachHang::query()
                ->where('diem_toi_thieu', '<=', $tichLuyMoi)
                ->orderByDesc('diem_toi_thieu')
                ->first();

            $thangHang = $hangPhuHop && (int) $hoSo->ma_hang !== (int) $hangPhuHop->ma_hang;

            $hoSo->update([
                'diem_kha_dung' => $khaDungMoi,
                'diem_tich_luy' => $tichLuyMoi,
                'ma_hang' => $hangPhuHop?->ma_hang ?? $hoSo->ma_hang,
            ]);

            GiaoDichDiem::create([
                'ma_khach_hang' => $khach->ma_nguoi_dung,
                'loai' => $loai,
                'so_diem' => $soDiem,
                'so_du_sau' => $khaDungMoi,
                'tham_chieu_loai' => $thamChieuLoai,
                'tham_chieu_id' => $thamChieuId,
                'mo_ta' => $moTa,
            ]);

            return ['daCong' => true, 'hangMoi' => $thangHang ? $hangPhuHop : null];
        });

        if (! $ketQua['daCong']) {
            return 0;
        }

        $noiDung = $moTa;
        if ($ketQua['hangMoi']) {
            $noiDung .= ' Chúc mừng bạn đã thăng hạng lên '.$ketQua['hangMoi']->ten_hang.'!';
        }

        app(ThongBaoService::class)->gui(
            nguoiNhan: $khach,
            tieuDe: "Bạn nhận được +{$soDiem} điểm thưởng",
            noiDung: $noiDung,
            loai: 'TICH_DIEM',
            lienKet: route('tich-diem.index', [], false),
        );

        return $soDiem;
    }
}

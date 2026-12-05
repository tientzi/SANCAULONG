<?php

namespace Database\Seeders;

use App\Models\ChiTietDatSan;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\GiaoDichDiem;
use App\Models\HangKhachHang;
use App\Models\HoSoKhachHang;
use App\Models\LichDatCoDinh;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\ThanhToan;
use App\Models\VaiTro;
use App\Services\ChamSoc\TichDiemService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Tạo dữ liệu mẫu cho 4 hạng thành viên (Đồng, Bạc, Vàng, Kim Cương):
 * mỗi hạng 1 khách hàng kèm các đơn đặt sân đã hoàn thành trong quá khứ (07/2026 - 11/2026),
 * đầy đủ chi tiết giá, thanh toán và giao dịch tích điểm thông qua TichDiemService.
 *
 * Chạy an toàn nhiều lần (idempotent):
 *   php artisan db:seed --class=HangThanhVienMauSeeder
 */
class HangThanhVienMauSeeder extends Seeder
{
    public function run(): void
    {
        $vtCustomer = VaiTro::where('ma_code', VaiTro::CUSTOMER)->firstOrFail();
        $hangDong = HangKhachHang::where('ma_code', 'DONG')->first()
            ?? HangKhachHang::orderBy('diem_toi_thieu')->first();

        $coSo = CoSoSan::where('ma_co_so_code', 'CS-STAR')->first()
            ?? CoSoSan::where('dang_hoat_dong', true)->orderBy('ma_co_so')->firstOrFail();

        $dsSan = San::where('ma_co_so', $coSo->ma_co_so)
            ->where('trang_thai', San::TRANG_THAI_HOAT_DONG)
            ->orderBy('so_san')
            ->get()
            ->values();

        if ($dsSan->isEmpty()) {
            $this->command?->error('Cơ sở chưa có sân đang hoạt động để tạo dữ liệu mẫu.');

            return;
        }

        $sanTheoThuTu = fn (int $idx): San => $dsSan[$idx % $dsSan->count()];
        $nguoiXacNhan = NguoiDung::whereHas('vaiTro', fn ($q) => $q->whereIn('ma_code', [VaiTro::STAFF, VaiTro::OWNER, VaiTro::ADMIN]))
            ->orderBy('ma_nguoi_dung')
            ->first();

        $tichDiemService = app(TichDiemService::class);
        $matKhauHash = Hash::make('123456');

        // =====================================================================
        // 1. THÀNH VIÊN ĐỒNG (DONG: >= 0 điểm) — 3 đơn lẻ, 440.000đ -> 44 điểm
        // =====================================================================
        $khachDong = $this->taoHoacLayKhach(
            email: 'dong.khang@caulong.vn',
            hoTen: 'Nguyễn Minh Khang',
            sdt: '0905100001',
            ngaySinh: '1999-04-12',
            gioiTinh: 'NAM',
            ghiChu: 'Khách hàng mẫu hạng Thành viên Đồng',
            maVaiTro: $vtCustomer->ma_vai_tro,
            maHangMacDinh: $hangDong?->ma_hang,
            matKhauHash: $matKhauHash,
        );

        $san1 = $sanTheoThuTu(0);
        foreach ([
            ['DSMAU_DONG_01', '2026-11-10', '18:00:00', '20:00:00'],
            ['DSMAU_DONG_02', '2026-11-18', '19:00:00', '21:00:00'],
            ['DSMAU_DONG_03', '2026-11-28', '08:00:00', '10:00:00'],
        ] as [$maDon, $ngay, $gioBd, $gioKt]) {
            $this->taoDonLeHoanThanh(
                maDonCode: $maDon,
                khach: $khachDong,
                san: $san1,
                ngayChoi: $ngay,
                gioBd: $gioBd,
                gioKt: $gioKt,
                nguoiXacNhanId: $nguoiXacNhan?->ma_nguoi_dung,
                tichDiemService: $tichDiemService,
            );
        }

        // =====================================================================
        // 2. THÀNH VIÊN BẠC (BAC: >= 100 điểm) — 5 đơn lẻ, 1.200.000đ -> 120 điểm
        // =====================================================================
        $khachBac = $this->taoHoacLayKhach(
            email: 'bac.nguyen@caulong.vn',
            hoTen: 'Lê Thảo Nguyên',
            sdt: '0905100002',
            ngaySinh: '1997-08-22',
            gioiTinh: 'NU',
            ghiChu: 'Khách hàng mẫu hạng Thành viên Bạc',
            maVaiTro: $vtCustomer->ma_vai_tro,
            maHangMacDinh: $hangDong?->ma_hang,
            matKhauHash: $matKhauHash,
        );

        $san4 = $sanTheoThuTu(3);
        foreach ([
            ['DSMAU_BAC_01', '2026-10-12', '17:00:00', '20:00:00'],
            ['DSMAU_BAC_02', '2026-10-22', '17:00:00', '20:00:00'],
            ['DSMAU_BAC_03', '2026-11-03', '17:00:00', '20:00:00'],
            ['DSMAU_BAC_04', '2026-11-15', '17:00:00', '20:00:00'],
            ['DSMAU_BAC_05', '2026-11-26', '17:00:00', '20:00:00'],
        ] as [$maDon, $ngay, $gioBd, $gioKt]) {
            $this->taoDonLeHoanThanh(
                maDonCode: $maDon,
                khach: $khachBac,
                san: $san4,
                ngayChoi: $ngay,
                gioBd: $gioBd,
                gioKt: $gioKt,
                nguoiXacNhanId: $nguoiXacNhan?->ma_nguoi_dung,
                tichDiemService: $tichDiemService,
            );
        }

        // =====================================================================
        // 3. THÀNH VIÊN VÀNG (VANG: >= 500 điểm)
        //    3 đơn lịch cố định tháng 09, 10, 11/2026 (12 buổi/tháng, Sân 2, 18:00-20:00, giảm 10%)
        //    1.728.000đ x 3 = 5.184.000đ -> 172 x 3 = 516 điểm
        // =====================================================================
        $khachVang = $this->taoHoacLayKhach(
            email: 'vang.bao@caulong.vn',
            hoTen: 'Phạm Quốc Bảo',
            sdt: '0905100003',
            ngaySinh: '1993-02-19',
            gioiTinh: 'NAM',
            ghiChu: 'Khách hàng mẫu hạng Thành viên Vàng',
            maVaiTro: $vtCustomer->ma_vai_tro,
            maHangMacDinh: $hangDong?->ma_hang,
            matKhauHash: $matKhauHash,
        );

        $san2 = $sanTheoThuTu(1);
        $lichVang = $this->taoHoacLayLichCoDinh(
            khach: $khachVang,
            san: $san2,
            cacThu: '1,3,5',
            gioBd: '18:00:00',
            gioKt: '20:00:00',
            tuNgay: '2026-09-01',
            denNgay: '2026-11-30',
            phiChot: 1728000,
            ghiChu: 'Lịch cố định mẫu hạng Vàng (T2, T4, T6 — giảm 10%)',
        );

        foreach ([
            ['DSMAU_VANG_01', '2026-09-01', [1, 3, 5], 12],
            ['DSMAU_VANG_02', '2026-10-01', [1, 3, 5], 12],
            ['DSMAU_VANG_03', '2026-11-01', [1, 3, 5], 12],
        ] as [$maDon, $kyThang, $cacThuSo, $soBuoi]) {
            $this->taoDonCoDinhHoanThanh(
                maDonCode: $maDon,
                khach: $khachVang,
                lich: $lichVang,
                san: $san2,
                kyThang: $kyThang,
                cacThuSo: $cacThuSo,
                soBuoiToiDa: $soBuoi,
                gioBd: '18:00:00',
                gioKt: '20:00:00',
                tyLeGiam: 0.10,
                nguoiXacNhanId: $nguoiXacNhan?->ma_nguoi_dung,
                tichDiemService: $tichDiemService,
            );
        }

        // =====================================================================
        // 4. THÀNH VIÊN KIM CƯƠNG (KIM_CUONG: >= 1.500 điểm)
        //    5 đơn lịch cố định tháng 07..11/2026 (15 buổi/tháng, Sân 3, 17:00-20:00, giảm 10%)
        //    3.240.000đ x 5 = 16.200.000đ -> 324 x 5 = 1.620 điểm
        // =====================================================================
        $khachKimCuong = $this->taoHoacLayKhach(
            email: 'kimcuong.nam@caulong.vn',
            hoTen: 'Trần Hoàng Nam',
            sdt: '0905100004',
            ngaySinh: '1990-11-05',
            gioiTinh: 'NAM',
            ghiChu: 'Khách hàng mẫu hạng Thành viên Kim Cương',
            maVaiTro: $vtCustomer->ma_vai_tro,
            maHangMacDinh: $hangDong?->ma_hang,
            matKhauHash: $matKhauHash,
        );

        $san3 = $sanTheoThuTu(2);
        $lichKimCuong = $this->taoHoacLayLichCoDinh(
            khach: $khachKimCuong,
            san: $san3,
            cacThu: '1,2,3,4,5',
            gioBd: '17:00:00',
            gioKt: '20:00:00',
            tuNgay: '2026-07-01',
            denNgay: '2026-11-30',
            phiChot: 3240000,
            ghiChu: 'Lịch cố định mẫu hạng Kim Cương (T2–T6 — giảm 10%)',
        );

        foreach ([
            ['DSMAU_KC_01', '2026-07-01', [1, 2, 3, 4, 5], 15],
            ['DSMAU_KC_02', '2026-08-01', [1, 2, 3, 4, 5], 15],
            ['DSMAU_KC_03', '2026-09-01', [1, 2, 3, 4, 5], 15],
            ['DSMAU_KC_04', '2026-10-01', [1, 2, 3, 4, 5], 15],
            ['DSMAU_KC_05', '2026-11-01', [1, 2, 3, 4, 5], 15],
        ] as [$maDon, $kyThang, $cacThuSo, $soBuoi]) {
            $this->taoDonCoDinhHoanThanh(
                maDonCode: $maDon,
                khach: $khachKimCuong,
                lich: $lichKimCuong,
                san: $san3,
                kyThang: $kyThang,
                cacThuSo: $cacThuSo,
                soBuoiToiDa: $soBuoi,
                gioBd: '17:00:00',
                gioKt: '20:00:00',
                tyLeGiam: 0.10,
                nguoiXacNhanId: $nguoiXacNhan?->ma_nguoi_dung,
                tichDiemService: $tichDiemService,
            );
        }

        $this->command?->info('Đã nạp dữ liệu mẫu 4 hạng thành viên (Đồng, Bạc, Vàng, Kim Cương) thành công!');
    }

    private function taoHoacLayKhach(
        string $email,
        string $hoTen,
        string $sdt,
        string $ngaySinh,
        string $gioiTinh,
        string $ghiChu,
        int $maVaiTro,
        ?int $maHangMacDinh,
        string $matKhauHash,
    ): NguoiDung {
        $khach = NguoiDung::updateOrCreate(
            ['email' => $email],
            [
                'ma_vai_tro' => $maVaiTro,
                'ho_ten' => $hoTen,
                'so_dien_thoai' => $sdt,
                'mat_khau_hash' => $matKhauHash,
                'trang_thai' => 'ACTIVE',
                'da_xac_thuc_dien_thoai' => true,
            ]
        );

        HoSoKhachHang::firstOrCreate(
            ['ma_nguoi_dung' => $khach->ma_nguoi_dung],
            [
                'ma_hang' => $maHangMacDinh,
                'diem_kha_dung' => 0,
                'diem_tich_luy' => 0,
                'ngay_sinh' => $ngaySinh,
                'gioi_tinh' => $gioiTinh,
                'ghi_chu' => $ghiChu,
            ]
        );

        return $khach;
    }

    private function taoHoacLayLichCoDinh(
        NguoiDung $khach,
        San $san,
        string $cacThu,
        string $gioBd,
        string $gioKt,
        string $tuNgay,
        string $denNgay,
        float $phiChot,
        string $ghiChu,
    ): LichDatCoDinh {
        return LichDatCoDinh::firstOrCreate(
            [
                'ma_khach_hang' => $khach->ma_nguoi_dung,
                'ma_san' => $san->ma_san,
                'tu_ngay' => $tuNgay,
                'den_ngay' => $denNgay,
            ],
            [
                'cac_thu' => $cacThu,
                'gio_bat_dau' => $gioBd,
                'gio_ket_thuc' => $gioKt,
                'phi_co_dinh_da_chot' => $phiChot,
                'trang_thai' => 'HET_HAN',
                'ghi_chu' => $ghiChu,
            ]
        );
    }

    private function taoDonLeHoanThanh(
        string $maDonCode,
        NguoiDung $khach,
        San $san,
        string $ngayChoi,
        string $gioBd,
        string $gioKt,
        ?int $nguoiXacNhanId,
        TichDiemService $tichDiemService,
    ): void {
        if (DonDatSan::where('ma_don_code', $maDonCode)->exists()) {
            return;
        }

        $thoiDiemTao = Carbon::parse($ngayChoi.' '.$gioBd)->subHours(3);
        $thoiDiemHoanThanh = Carbon::parse($ngayChoi.' '.$gioKt);

        $don = DB::transaction(function () use ($maDonCode, $khach, $san, $ngayChoi, $gioBd, $gioKt, $nguoiXacNhanId, $thoiDiemTao, $thoiDiemHoanThanh) {
            $don = DonDatSan::create([
                'ma_don_code' => $maDonCode,
                'ma_khach_hang' => $khach->ma_nguoi_dung,
                'loai_khach_ap_dung' => 'VANG_LAI',
                'tien_san' => 0,
                'tien_giam' => 0,
                'tien_dich_vu' => 0,
                'tien_hang' => 0,
                'tong_thanh_toan' => 0,
                'trang_thai' => 'HOAN_THANH',
                'thoi_gian_het_han_giu_cho' => $thoiDiemTao->copy()->addMinutes(15),
                'ghi_chu' => 'Đơn đặt sân mẫu đã hoàn thành',
            ]);

            $ct = ChiTietDatSan::create([
                'ma_don_dat' => $don->ma_don_dat,
                'ma_san' => $san->ma_san,
                'ngay_choi' => $ngayChoi,
                'gio_bat_dau' => $gioBd,
                'gio_ket_thuc' => $gioKt,
                'tien_san' => 0,
                'trang_thai' => 'HOAN_THANH',
            ]);

            DB::statement('CALL sp_tinh_gia_chi_tiet_dat_san(?)', [$ct->ma_chi_tiet]);

            $tienSan = (float) DB::table('chi_tiet_dat_san')
                ->where('ma_don_dat', $don->ma_don_dat)
                ->sum('tien_san');

            DB::table('don_dat_san')
                ->where('ma_don_dat', $don->ma_don_dat)
                ->update([
                    'tien_san' => $tienSan,
                    'tong_thanh_toan' => $tienSan,
                    'ngay_tao' => $thoiDiemTao,
                    'ngay_cap_nhat' => $thoiDiemHoanThanh,
                ]);

            DB::table('chi_tiet_dat_san')
                ->where('ma_chi_tiet', $ct->ma_chi_tiet)
                ->update([
                    'ngay_tao' => $thoiDiemTao,
                    'ngay_cap_nhat' => $thoiDiemHoanThanh,
                ]);

            ThanhToan::create([
                'ma_don_dat' => $don->ma_don_dat,
                'phuong_thuc' => 'CHUYEN_KHOAN',
                'so_tien' => $tienSan,
                'trang_thai' => 'DA_THANH_TOAN',
                'ma_giao_dich' => 'CK'.$maDonCode,
                'noi_dung_chuyen_khoan' => 'Thanh toan don '.$maDonCode,
                'ma_nguoi_xac_nhan' => $nguoiXacNhanId,
                'thoi_gian_thanh_toan' => $thoiDiemTao->copy()->addMinutes(5),
                'ngay_tao' => $thoiDiemTao->copy()->addMinutes(5),
            ]);

            return $don->fresh();
        });

        $tichDiemService->tichDiemTuDonSan($don);

        GiaoDichDiem::where('tham_chieu_loai', 'don_dat_san')
            ->where('tham_chieu_id', $don->ma_don_dat)
            ->update(['ngay_tao' => $thoiDiemHoanThanh]);
    }

    /**
     * @param  array<int, int>  $cacThuSo  1 = T2 ... 7 = CN
     */
    private function taoDonCoDinhHoanThanh(
        string $maDonCode,
        NguoiDung $khach,
        LichDatCoDinh $lich,
        San $san,
        string $kyThang,
        array $cacThuSo,
        int $soBuoiToiDa,
        string $gioBd,
        string $gioKt,
        float $tyLeGiam,
        ?int $nguoiXacNhanId,
        TichDiemService $tichDiemService,
    ): void {
        if (DonDatSan::where('ma_don_code', $maDonCode)->exists()) {
            return;
        }

        $ky = Carbon::parse($kyThang)->startOfMonth();
        $cuoiThang = $ky->copy()->endOfMonth();
        $ngays = [];
        for ($d = $ky->copy(); $d->lte($cuoiThang) && count($ngays) < $soBuoiToiDa; $d->addDay()) {
            if (in_array($d->dayOfWeekIso, $cacThuSo, true)) {
                $ngays[] = $d->toDateString();
            }
        }

        if ($ngays === []) {
            return;
        }

        $thoiDiemTao = Carbon::parse($ngays[0].' 09:00:00')->subDay();
        $thoiDiemHoanThanh = Carbon::parse(end($ngays).' '.$gioKt);

        $don = DB::transaction(function () use ($maDonCode, $khach, $lich, $san, $ky, $ngays, $gioBd, $gioKt, $tyLeGiam, $nguoiXacNhanId, $thoiDiemTao, $thoiDiemHoanThanh) {
            $don = DonDatSan::create([
                'ma_don_code' => $maDonCode,
                'ma_khach_hang' => $khach->ma_nguoi_dung,
                'ma_lich_co_dinh' => $lich->ma_lich_co_dinh,
                'ky_lich_co_dinh' => $ky->toDateString(),
                'loai_khach_ap_dung' => 'CO_DINH',
                'tien_san' => 0,
                'tien_giam' => 0,
                'tien_dich_vu' => 0,
                'tien_hang' => 0,
                'tong_thanh_toan' => 0,
                'trang_thai' => 'HOAN_THANH',
                'thoi_gian_het_han_giu_cho' => $thoiDiemTao->copy()->addMinutes(15),
                'ghi_chu' => 'Lịch cố định tháng '.$ky->format('m/Y').' (giảm '.((int) round($tyLeGiam * 100)).'%)',
            ]);

            foreach ($ngays as $ngay) {
                $ct = ChiTietDatSan::create([
                    'ma_don_dat' => $don->ma_don_dat,
                    'ma_san' => $san->ma_san,
                    'ngay_choi' => $ngay,
                    'gio_bat_dau' => $gioBd,
                    'gio_ket_thuc' => $gioKt,
                    'tien_san' => 0,
                    'trang_thai' => 'HOAN_THANH',
                ]);

                DB::statement('CALL sp_tinh_gia_chi_tiet_dat_san(?)', [$ct->ma_chi_tiet]);

                DB::table('chi_tiet_dat_san')
                    ->where('ma_chi_tiet', $ct->ma_chi_tiet)
                    ->update([
                        'ngay_tao' => $thoiDiemTao,
                        'ngay_cap_nhat' => Carbon::parse($ngay.' '.$gioKt),
                    ]);
            }

            $tienSan = (float) DB::table('chi_tiet_dat_san')
                ->where('ma_don_dat', $don->ma_don_dat)
                ->sum('tien_san');
            $tienGiam = round($tienSan * $tyLeGiam, 2);
            $tongThanhToan = round(max($tienSan - $tienGiam, 0), 2);

            DB::table('don_dat_san')
                ->where('ma_don_dat', $don->ma_don_dat)
                ->update([
                    'tien_san' => $tienSan,
                    'tien_giam' => $tienGiam,
                    'tong_thanh_toan' => $tongThanhToan,
                    'ngay_tao' => $thoiDiemTao,
                    'ngay_cap_nhat' => $thoiDiemHoanThanh,
                ]);

            ThanhToan::create([
                'ma_don_dat' => $don->ma_don_dat,
                'phuong_thuc' => 'CHUYEN_KHOAN',
                'so_tien' => $tongThanhToan,
                'trang_thai' => 'DA_THANH_TOAN',
                'ma_giao_dich' => 'CK'.$maDonCode,
                'noi_dung_chuyen_khoan' => 'Thanh toan lich co dinh '.$maDonCode,
                'ma_nguoi_xac_nhan' => $nguoiXacNhanId,
                'thoi_gian_thanh_toan' => $thoiDiemTao->copy()->addMinutes(10),
                'ngay_tao' => $thoiDiemTao->copy()->addMinutes(10),
            ]);

            return $don->fresh();
        });

        $tichDiemService->tichDiemTuDonSan($don);

        GiaoDichDiem::where('tham_chieu_loai', 'don_dat_san')
            ->where('tham_chieu_id', $don->ma_don_dat)
            ->update(['ngay_tao' => $thoiDiemHoanThanh]);
    }
}

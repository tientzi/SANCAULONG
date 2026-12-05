<?php

namespace Tests\Feature\DatSan;

use App\Exceptions\DatSan\BangGiaKhongPhuException;
use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\KhuyenMaiKhongHopLeException;
use App\Exceptions\DatSan\SanBiKhoaException;
use App\Exceptions\DatSan\SanDaBiDatException;
use App\Exceptions\DatSan\SanKhongSanSangException;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\KhuyenMai;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Nghiệp vụ tạo đơn giữ chỗ (một tiến trình). Test đồng thời nằm ở DatSanDongThoiTest.
 */
class DatSanServiceTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private DatSanService $service;

    private NguoiDung $chuSan;

    private NguoiDung $khach;

    private CoSoSan $coSo;

    private San $san1;

    private San $san2;

    /** Một ngày thứ Tư trong 2-9 ngày tới (ngày thường, trong giới hạn 30 ngày). */
    private string $ngay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(DatSanService::class);
        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->coSo = $this->taoCoSo($this->chuSan);
        $this->san1 = $this->taoSan($this->coSo);
        $this->san2 = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san1);
        $this->taoBangGiaDayDu($this->san2);

        $this->ngay = now()->addDays(2)->next(Carbon::WEDNESDAY)->toDateString();
    }

    private function khung(San $san, string $batDau, string $ketThuc, ?string $ngay = null): KhungGioDat
    {
        return new KhungGioDat($san->ma_san, $ngay ?? $this->ngay, $batDau, $ketThuc);
    }

    private function dat(array $khungGios, ?string $maKm = null, ?NguoiDung $khach = null, ?NguoiDung $nhanVien = null, string $kieu = DatSanService::GIU_CHO_15_PHUT): DonDatSan
    {
        return $this->service->taoDonGiuCho($khach ?? $this->khach, $khungGios, $maKm, $nhanVien, $kieu);
    }

    private function datPhaiLoi(string $exception, array $khungGios, ?string $maKm = null, ?NguoiDung $khach = null, ?NguoiDung $nhanVien = null, string $kieu = DatSanService::GIU_CHO_15_PHUT): void
    {
        $soDonTruoc = DonDatSan::count();

        try {
            $this->dat($khungGios, $maKm, $khach, $nhanVien, $kieu);
            $this->fail("Phải ném {$exception}");
        } catch (\Throwable $e) {
            $this->assertInstanceOf($exception, $e, $e->getMessage());
        }

        $this->assertSame($soDonTruoc, DonDatSan::count(), 'Lỗi thì không được tạo đơn nào (rollback).');
    }

    // ----------------------------- ĐẶT HỢP LỆ -----------------------------

    public function test_dat_hop_le_tao_don_giu_cho_va_tinh_gia_qua_moc_cao_diem(): void
    {
        $this->travelTo(now()->startOfMinute());

        $don = $this->dat([$this->khung($this->san1, '15:30', '17:00')]);

        // 15:30-16:00 giá 60.000/h = 30.000 ; 16:00-17:00 giá 100.000/h = 100.000
        $this->assertSame('130000.00', $don->tien_san);
        $this->assertSame('0.00', $don->tien_giam);
        $this->assertSame('130000.00', $don->tong_thanh_toan);
        $this->assertSame('GIU_CHO', $don->trang_thai);
        $this->assertSame('VANG_LAI', $don->loai_khach_ap_dung);
        $this->assertTrue($don->fresh()->thoi_gian_het_han_giu_cho->equalTo(now()->addMinutes(15)));
        $this->assertStringStartsWith('DS', $don->ma_don_code);

        $this->assertCount(1, $don->chiTietDatSans);
        $chiTiet = $don->chiTietDatSans->first();
        $this->assertSame('GIU_CHO', $chiTiet->trang_thai);
        $this->assertSame(2, DB::table('chi_tiet_gia_dat_san')->where('ma_chi_tiet', $chiTiet->ma_chi_tiet)->count());
        $this->assertTrue(DB::table('lich_san_ngay')->where('ma_san', $this->san1->ma_san)->whereDate('ngay', $this->ngay)->exists());
    }

    public function test_cac_o_lien_ke_cung_san_duoc_gop_thanh_mot_chi_tiet(): void
    {
        $don = $this->dat([
            $this->khung($this->san1, '17:30', '18:00'),
            $this->khung($this->san1, '17:00', '17:30'),
            $this->khung($this->san1, '17:00', '17:30'), // trùng lặp trong cùng yêu cầu
        ]);

        $this->assertCount(1, $don->chiTietDatSans);
        $this->assertSame('17:00:00', $don->chiTietDatSans->first()->gio_bat_dau);
        $this->assertSame('18:00:00', $don->chiTietDatSans->first()->gio_ket_thuc);
        $this->assertSame('100000.00', $don->tien_san);
    }

    public function test_mot_don_nhieu_san(): void
    {
        $don = $this->dat([
            $this->khung($this->san2, '06:00', '07:00'),
            $this->khung($this->san1, '06:00', '07:00'),
        ]);

        $this->assertCount(2, $don->chiTietDatSans);
        $this->assertSame('120000.00', $don->tien_san);
    }

    public function test_dat_lien_ke_voi_don_khac_thi_duoc(): void
    {
        $this->dat([$this->khung($this->san1, '15:30', '17:00')]);
        $don = $this->dat([$this->khung($this->san1, '17:00', '18:00')]);

        $this->assertSame('GIU_CHO', $don->trang_thai);
    }

    public function test_cung_gio_khac_san_thi_duoc(): void
    {
        $this->dat([$this->khung($this->san1, '18:00', '19:00')]);
        $don = $this->dat([$this->khung($this->san2, '18:00', '19:00')]);

        $this->assertSame('GIU_CHO', $don->trang_thai);
    }

    // ----------------------------- TRÙNG GIỜ -----------------------------

    public function test_trung_mot_phan_bi_chan(): void
    {
        $this->dat([$this->khung($this->san1, '16:00', '17:00')]);

        $this->datPhaiLoi(SanDaBiDatException::class, [$this->khung($this->san1, '16:30', '17:30')]);
        $this->datPhaiLoi(SanDaBiDatException::class, [$this->khung($this->san1, '15:00', '18:00')]);
    }

    public function test_mot_o_trung_thi_ca_don_nhieu_san_bi_huy(): void
    {
        $this->dat([$this->khung($this->san2, '18:00', '19:00')]);

        $this->datPhaiLoi(SanDaBiDatException::class, [
            $this->khung($this->san1, '18:00', '19:00'),
            $this->khung($this->san2, '18:30', '19:30'),
        ]);

        $this->assertSame(0, DB::table('chi_tiet_dat_san')->where('ma_san', $this->san1->ma_san)->count(), 'Không được giữ lại phần sân 1.');
    }

    public function test_don_da_dat_va_dang_nhan_san_chan(): void
    {
        foreach (['DA_DAT', 'DA_NHAN_SAN'] as $i => $trangThai) {
            $gio = sprintf('%02d:00:00', 8 + $i * 2);
            $gioKt = sprintf('%02d:00:00', 9 + $i * 2);
            $this->taoLuotDat($this->san1, $this->ngay, $trangThai, $gio, $gioKt);

            $this->datPhaiLoi(SanDaBiDatException::class, [$this->khung($this->san1, substr($gio, 0, 5), substr($gioKt, 0, 5))]);
        }
    }

    public function test_don_da_huy_het_han_hoan_thanh_khong_chan(): void
    {
        foreach (['DA_HUY', 'HET_HAN', 'HOAN_THANH'] as $trangThai) {
            $this->taoLuotDat($this->san1, $this->ngay, $trangThai, '08:00:00', '09:00:00');
        }

        $don = $this->dat([$this->khung($this->san1, '08:00', '09:00')]);

        $this->assertSame('GIU_CHO', $don->trang_thai);
    }

    public function test_giu_cho_qua_han_chua_duoc_don_thi_khong_chan(): void
    {
        $cu = $this->dat([$this->khung($this->san1, '08:00', '09:00')]);
        $cu->update(['thoi_gian_het_han_giu_cho' => now()->subMinute()]);

        $don = $this->dat([$this->khung($this->san1, '08:00', '09:00')]);

        $this->assertSame('GIU_CHO', $don->trang_thai);
    }

    public function test_giu_cho_con_han_thi_chan(): void
    {
        $this->dat([$this->khung($this->san1, '08:00', '09:00')]);

        $this->datPhaiLoi(SanDaBiDatException::class, [$this->khung($this->san1, '08:00', '09:00')]);
    }

    // ----------------------------- LỊCH KHÓA -----------------------------

    public function test_lich_khoa_ca_ngay_chan(): void
    {
        DB::table('lich_khoa_san')->insert(['ma_san' => $this->san1->ma_san, 'ngay' => $this->ngay, 'ly_do' => 'Thay thảm']);

        $this->datPhaiLoi(SanBiKhoaException::class, [$this->khung($this->san1, '08:00', '09:00')]);
        $this->assertSame('GIU_CHO', $this->dat([$this->khung($this->san2, '08:00', '09:00')])->trang_thai);
    }

    public function test_lich_khoa_theo_gio_chi_chan_khoang_chong(): void
    {
        DB::table('lich_khoa_san')->insert([
            'ma_san' => $this->san1->ma_san, 'ngay' => $this->ngay,
            'gio_bat_dau' => '08:00:00', 'gio_ket_thuc' => '12:00:00', 'ly_do' => 'Bảo trì đèn',
        ]);

        $this->datPhaiLoi(SanBiKhoaException::class, [$this->khung($this->san1, '11:30', '12:30')]);
        $this->assertSame('GIU_CHO', $this->dat([$this->khung($this->san1, '12:00', '13:00')])->trang_thai);
    }

    // ----------------------------- SÂN / CƠ SỞ / GIỜ -----------------------------

    public function test_co_so_tat_hoac_san_khong_hoat_dong_bi_chan(): void
    {
        $this->san2->update(['trang_thai' => 'TAM_KHOA']);
        $this->datPhaiLoi(SanKhongSanSangException::class, [$this->khung($this->san2, '08:00', '09:00')]);

        $this->coSo->update(['dang_hoat_dong' => false]);
        $this->datPhaiLoi(SanKhongSanSangException::class, [$this->khung($this->san1, '08:00', '09:00')]);
    }

    public function test_ngoai_gio_mo_cua_bi_chan(): void
    {
        $this->datPhaiLoi(SanKhongSanSangException::class, [$this->khung($this->san1, '21:30', '22:30')]);
        $this->datPhaiLoi(SanKhongSanSangException::class, [$this->khung($this->san1, '04:30', '05:30')]);
    }

    public function test_ngay_qua_khu_qua_30_ngay_va_gio_da_qua_bi_chan(): void
    {
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, '08:00', '09:00', now()->subDay()->toDateString())]);
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, '08:00', '09:00', now()->addDays(31)->toDateString())]);

        $this->travelTo(now()->setTime(19, 10));
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, '19:00', '20:00', now()->toDateString())]);
        $this->assertSame('GIU_CHO', $this->dat([$this->khung($this->san1, '19:30', '20:30', now()->toDateString())])->trang_thai);
    }

    public function test_du_lieu_gio_sai_bi_chan(): void
    {
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, []);
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, '10:15', '11:00')]);
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, '11:00', '11:00')]);
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, 'abc', '11:00')]);
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, '10:00', '11:00', '2026-02-30')]);
    }

    public function test_hai_san_khac_co_so_trong_mot_don_bi_chan(): void
    {
        $sanKhac = $this->taoSan($this->taoCoSo($this->chuSan));
        $this->taoBangGiaDayDu($sanKhac);

        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [
            $this->khung($this->san1, '08:00', '09:00'),
            $this->khung($sanKhac, '08:00', '09:00'),
        ]);
    }

    public function test_bang_gia_khong_phu_thi_khong_tao_don(): void
    {
        $sanChuaCoGia = $this->taoSan($this->coSo);

        $this->datPhaiLoi(BangGiaKhongPhuException::class, [$this->khung($sanChuaCoGia, '08:00', '09:00')]);
        $this->assertSame(0, DB::table('chi_tiet_dat_san')->where('ma_san', $sanChuaCoGia->ma_san)->count());
    }

    public function test_nguoi_dat_khong_phai_khach_hang_bi_chan(): void
    {
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, '08:00', '09:00')], null, $this->chuSan);

        $khachBiKhoa = $this->taoNguoiDung(VaiTro::CUSTOMER, ['trang_thai' => 'LOCKED']);
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, '08:00', '09:00')], null, $khachBiKhoa);
    }

    // ----------------------------- THÀNH VIÊN -----------------------------

    private function taoGoiHoatDong(CoSoSan $coSo): void
    {
        DB::table('dang_ky_thanh_vien')->insert([
            'ma_khach_hang' => $this->khach->ma_nguoi_dung,
            'ma_goi' => $this->taoGoiThanhVien($coSo)->ma_goi,
            'tu_ngay' => now()->toDateString(),
            'den_ngay' => now()->addMonth()->toDateString(),
            'muc_phi_da_chot' => 500000,
            'trang_thai' => 'HOAT_DONG',
        ]);
    }

    public function test_khach_co_goi_thanh_vien_con_han_duoc_gia_thanh_vien(): void
    {
        $this->taoGoiHoatDong($this->coSo);

        $don = $this->dat([$this->khung($this->san1, '08:00', '09:00')]);

        $this->assertSame('THANH_VIEN', $don->loai_khach_ap_dung);
        $this->assertSame('50000.00', $don->tien_san); // 60.000 - 10.000
    }

    public function test_goi_cua_co_so_khac_khong_duoc_gia_thanh_vien(): void
    {
        $this->taoGoiHoatDong($this->taoCoSo($this->chuSan));

        $don = $this->dat([$this->khung($this->san1, '08:00', '09:00')]);

        $this->assertSame('VANG_LAI', $don->loai_khach_ap_dung);
        $this->assertSame('60000.00', $don->tien_san);
    }

    public function test_thanh_vien_dat_sat_gio_duoi_8_tieng_thi_tinh_gia_vang_lai(): void
    {
        $this->taoGoiHoatDong($this->coSo);
        $this->travelTo(Carbon::parse($this->ngay.' 00:30'));

        // 08:00 cách 7 tiếng 30 phút => vãng lai; 09:00 cách 8 tiếng 30 phút => thành viên
        $this->assertSame('VANG_LAI', $this->dat([$this->khung($this->san1, '08:00', '08:30')])->loai_khach_ap_dung);
        $this->assertSame('THANH_VIEN', $this->dat([$this->khung($this->san1, '09:00', '09:30')])->loai_khach_ap_dung);
    }

    // ----------------------------- KHUYẾN MÃI -----------------------------

    public function test_khuyen_mai_phan_tram_co_tran_va_tang_luot_dung(): void
    {
        $km = $this->taoKhuyenMai($this->coSo, ['gia_tri_giam' => 50, 'giam_toi_da' => 30000]);

        $don = $this->dat([$this->khung($this->san1, '16:00', '17:00')], strtolower($km->ma_code)); // 100.000

        $this->assertSame('30000.00', $don->tien_giam); // 50% = 50.000 nhưng trần 30.000
        $this->assertSame('70000.00', $don->tong_thanh_toan);
        $this->assertSame($km->ma_khuyen_mai, $don->ma_khuyen_mai);
        $this->assertSame(1, $km->fresh()->so_luong_da_dung);
    }

    public function test_khuyen_mai_so_tien_lon_hon_tien_san_thi_tong_bang_0(): void
    {
        $km = $this->taoKhuyenMai(null, ['loai_giam' => 'SO_TIEN', 'gia_tri_giam' => 500000, 'giam_toi_da' => null]);

        $don = $this->dat([$this->khung($this->san1, '08:00', '09:00')], $km->ma_code);

        $this->assertSame('60000.00', $don->tien_giam);
        $this->assertSame('0.00', $don->tong_thanh_toan);
    }

    public function test_ma_cua_co_so_khac_coi_nhu_khong_ton_tai(): void
    {
        $km = $this->taoKhuyenMai($this->taoCoSo($this->taoNguoiDung(VaiTro::OWNER)));

        $this->datPhaiLoi(KhuyenMaiKhongHopLeException::class, [$this->khung($this->san1, '08:00', '09:00')], $km->ma_code);
    }

    public function test_khuyen_mai_khong_du_dieu_kien_thi_khong_tao_don_va_khong_tru_luot(): void
    {
        $khungGio = [$this->khung($this->san1, '08:00', '09:00')]; // 60.000, khách vãng lai

        $cacMa = [
            $this->taoKhuyenMai($this->coSo, ['dang_hoat_dong' => false]),
            $this->taoKhuyenMai($this->coSo, ['tu_luc' => now()->addDay(), 'den_luc' => now()->addMonth()]),
            $this->taoKhuyenMai($this->coSo, ['so_luong_toi_da' => 1, 'so_luong_da_dung' => 1]),
            $this->taoKhuyenMai($this->coSo, ['don_hang_toi_thieu' => 100000]),
            $this->taoKhuyenMai($this->coSo, ['ap_dung_cho' => 'THANH_VIEN']),
        ];

        foreach ($cacMa as $km) {
            $daDung = $km->fresh()->so_luong_da_dung;
            $this->datPhaiLoi(KhuyenMaiKhongHopLeException::class, $khungGio, $km->ma_code);
            $this->assertSame($daDung, $km->fresh()->so_luong_da_dung);
        }

        $this->datPhaiLoi(KhuyenMaiKhongHopLeException::class, $khungGio, 'KHONGTONTAI');

        // Khung giờ vẫn trống sau các lần lỗi
        $this->assertSame('GIU_CHO', $this->dat($khungGio)->trang_thai);
    }

    public function test_ma_trung_ten_uu_tien_ma_cua_co_so(): void
    {
        // Ứng dụng đã chặn tạo trùng tên; dựng thẳng trong DB để kiểm tra lớp phòng thủ.
        $chung = $this->taoKhuyenMai(null, ['ma_code' => 'TRUNGTEN', 'gia_tri_giam' => 10]);
        $rieng = KhuyenMai::create(array_merge($chung->only([
            'ten_khuyen_mai', 'loai_giam', 'giam_toi_da', 'don_hang_toi_thieu', 'ap_dung_cho', 'tu_luc', 'den_luc', 'dang_hoat_dong',
        ]), ['ma_code' => 'TRUNGTEN', 'ma_co_so' => $this->coSo->ma_co_so, 'gia_tri_giam' => 20]));

        $don = $this->dat([$this->khung($this->san1, '16:00', '17:00')], 'TRUNGTEN');

        $this->assertSame($rieng->ma_khuyen_mai, $don->ma_khuyen_mai);
        $this->assertSame('20000.00', $don->tien_giam);
    }

    // ----------------------------- ĐẶT TẠI QUẦY -----------------------------

    public function test_nhan_vien_dat_truoc_tra_sau_giu_den_gio_choi(): void
    {
        $staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);

        $don = $this->dat([
            $this->khung($this->san1, '18:00', '19:00'),
            $this->khung($this->san2, '17:00', '18:00'),
        ], null, null, $staff, DatSanService::GIU_CHO_DEN_GIO_CHOI);

        $this->assertSame($staff->ma_nguoi_dung, $don->ma_nhan_vien_tao);
        $this->assertSame($this->ngay.' 17:15:00', $don->fresh()->thoi_gian_het_han_giu_cho->format('Y-m-d H:i:s'), 'Giữ đến giờ chơi + 15 phút ân hạn.');
    }

    public function test_nhan_vien_dat_khach_dang_o_quay_giu_15_phut(): void
    {
        $this->travelTo(now()->startOfMinute());
        $staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);

        $don = $this->dat([$this->khung($this->san1, '18:00', '19:00')], null, null, $staff);

        $this->assertTrue($don->fresh()->thoi_gian_het_han_giu_cho->equalTo(now()->addMinutes(15)));
    }

    public function test_khach_tu_dat_khong_duoc_giu_den_gio_choi(): void
    {
        $this->datPhaiLoi(DuLieuDatSanKhongHopLeException::class, [$this->khung($this->san1, '18:00', '19:00')], null, null, null, DatSanService::GIU_CHO_DEN_GIO_CHOI);
    }

    public function test_nhan_vien_co_so_khac_khong_duoc_dat(): void
    {
        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->taoCoSo($this->chuSan)->ma_co_so]);
        $staffChuaGan = $this->taoNguoiDung(VaiTro::STAFF);
        $chuKhac = $this->taoNguoiDung(VaiTro::OWNER);

        foreach ([$staffKhac, $staffChuaGan, $chuKhac] as $nguoi) {
            $this->datPhaiLoi(KhongCoQuyenDatSanException::class, [$this->khung($this->san1, '18:00', '19:00')], null, null, $nguoi);
        }

        // Chủ sân của cơ sở thì được
        $this->assertSame('GIU_CHO', $this->dat([$this->khung($this->san1, '18:00', '19:00')], null, null, $this->chuSan)->trang_thai);
    }
}

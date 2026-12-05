<?php

namespace Tests\Feature\DatSan;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\LichDatCoDinh;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\LichCoDinhService;
use App\Services\DatSan\ThanhVienService;
use App\Services\DatSan\XacNhanThanhToanService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Lịch cố định hàng tuần, đóng tiền theo tháng (phương án C).
 *
 * Không dùng DatabaseTransactions vì hết hạn / hủy đơn gọi procedure tự COMMIT.
 * Mốc thời gian PHP cố định: Thứ Tư 03/03/2027 09:00. Lịch mẫu: T2, T4, T6 18:00-20:00,
 * tháng 3/2027 từ ngày 03 có 13 buổi; giá CO_DINH 80.000 đ/giờ => 160.000 đ/buổi.
 */
class LichCoDinhTest extends TestCase
{
    use TaoDuLieuTest;

    private LichCoDinhService $service;

    private NguoiDung $chuSan;

    private NguoiDung $staff;

    private NguoiDung $khach;

    private CoSoSan $coSo;

    private San $san;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2027-03-03 09:00'));
        $this->service = app(LichCoDinhService::class);
        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->chuSan);
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->moCa($this->staff, $this->coSo);
        $this->moCa($this->chuSan, $this->coSo);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        $this->donDepDuLieuDaTao();

        parent::tearDown();
    }

    /** @return array{lich: LichDatCoDinh, don: DonDatSan, boQua: array<int, string>} */
    private function taoLich(?string $maKm = null, string $kieu = DatSanService::GIU_CHO_DEN_GIO_CHOI): array
    {
        return $this->service->tao($this->khach, $this->san, [1, 3, 5], '18:00', '20:00', '2027-03-03', $this->staff, $kieu, $maKm);
    }

    private function dongTien(DonDatSan $don): void
    {
        app(XacNhanThanhToanService::class)->xacNhan($don->fresh(), $this->staff, (float) $don->fresh()->tong_thanh_toan, XacNhanThanhToanService::TIEN_MAT);
    }

    private function phaiLoi(string $exception, callable $hanhDong): void
    {
        try {
            $hanhDong();
            $this->fail("Phải ném {$exception}");
        } catch (\Throwable $e) {
            $this->assertInstanceOf($exception, $e, $e->getMessage());
        }
    }

    public function test_tao_lich_sinh_don_thang_dau_dung_cac_buoi_va_gia_co_dinh(): void
    {
        $kq = $this->taoLich();
        $lich = $kq['lich'];
        $don = $kq['don'];

        $this->assertSame('CHO_THANH_TOAN', $lich->trang_thai);
        $this->assertSame('1,3,5', $lich->cac_thu);
        $this->assertSame('2027-03-31', $lich->den_ngay->toDateString());

        $this->assertSame('CO_DINH', $don->loai_khach_ap_dung);
        $this->assertSame('2027-03-01', $don->ky_lich_co_dinh->toDateString());
        $this->assertSame('2027-03-03 18:15:00', $don->thoi_gian_het_han_giu_cho->format('Y-m-d H:i:s'), 'Giữ đến buổi chơi đầu tiên + 15 phút ân hạn.');

        $ngays = $don->chiTietDatSans->map(fn ($ct) => $ct->ngay_choi->format('d'))->sort()->values()->all();
        $this->assertSame(['03', '05', '08', '10', '12', '15', '17', '19', '22', '24', '26', '29', '31'], $ngays);
        $this->assertSame('2080000.00', $don->tien_san); // 13 buổi x 160.000
        $this->assertSame([], $kq['boQua']);
    }

    public function test_buoi_trung_nguoi_dat_hoac_san_bao_tri_duoc_bo_qua_khong_tinh_tien(): void
    {
        app(DatSanService::class)->taoDonGiuCho($this->taoNguoiDung(VaiTro::CUSTOMER), [new KhungGioDat($this->san->ma_san, '2027-03-10', '18:00', '19:00')]);
        DB::table('lich_khoa_san')->insert(['ma_san' => $this->san->ma_san, 'ngay' => '2027-03-12', 'ly_do' => 'Thay thảm']);

        $kq = $this->taoLich();

        $this->assertCount(11, $kq['don']->chiTietDatSans);
        $this->assertSame('1760000.00', $kq['don']->tien_san);
        $this->assertSame(['10/03/2027 (đã có người đặt)', '12/03/2027 (sân bảo trì)'], $kq['boQua']);
    }

    public function test_thanh_vien_giam_10_phan_tram_ma_khuyen_mai_lon_hon_thi_dung_ma_khong_cong_don(): void
    {
        $tv = app(ThanhVienService::class);
        $tv->xacNhanThanhToan($tv->dangKy($this->khach, $this->taoGoiThanhVien($this->coSo), 1), $this->staff, XacNhanThanhToanService::TIEN_MAT);

        $kmNho = $this->taoKhuyenMai($this->coSo, ['gia_tri_giam' => 5, 'giam_toi_da' => null, 'tu_luc' => now()->subDay(), 'den_luc' => now()->addMonth()]);
        $kq = $this->taoLich($kmNho->ma_code);
        $this->assertSame('208000.00', $kq['don']->tien_giam, 'Thành viên 10% > mã 5% => dùng giảm thành viên.');
        $this->assertNull($kq['don']->ma_khuyen_mai);
        $this->assertSame(0, (int) $kmNho->fresh()->so_luong_da_dung, 'Không dùng mã thì không trừ lượt.');

        app(HuyDonService::class)->huy($kq['don'], $this->staff, 'Tạo lại');
        $kmLon = $this->taoKhuyenMai($this->coSo, ['gia_tri_giam' => 20, 'giam_toi_da' => null, 'ap_dung_cho' => 'CO_DINH', 'tu_luc' => now()->subDay(), 'den_luc' => now()->addMonth()]);
        $kq2 = $this->service->tao($this->khach, $this->san, [1, 3, 5], '18:00', '20:00', '2027-03-03', $this->staff, DatSanService::GIU_CHO_DEN_GIO_CHOI, $kmLon->ma_code);
        $this->assertSame('416000.00', $kq2['don']->tien_giam, 'Mã 20% > thành viên 10% => dùng mã.');
        $this->assertSame($kmLon->ma_khuyen_mai, $kq2['don']->ma_khuyen_mai);
    }

    public function test_dong_tien_thi_hoat_dong_va_tu_gia_han_thang_sau_dung_7_ngay_truoc_khong_trung(): void
    {
        $kq = $this->taoLich();
        $this->dongTien($kq['don']);
        $lich = $kq['lich']->fresh();
        $this->assertSame('HOAT_DONG', $lich->trang_thai);

        $this->travelTo(Carbon::parse('2027-03-24 23:00'));
        $this->service->chayDinhKy();
        $this->assertSame(1, $lich->donThangs()->count(), 'Chưa tới 7 ngày trước hết tháng.');

        $this->travelTo(Carbon::parse('2027-03-25 08:00'));
        $this->service->chayDinhKy();
        $this->service->chayDinhKy();

        $donThang4 = $lich->donThangs()->whereDate('ky_lich_co_dinh', '2027-04-01')->get();
        $this->assertCount(1, $donThang4, 'Chạy nhiều lần không tạo trùng.');
        $this->assertSame('GIU_CHO', $donThang4[0]->trang_thai);
        $this->assertSame('2027-04-01 00:00:00', $donThang4[0]->thoi_gian_het_han_giu_cho->format('Y-m-d H:i:s'), 'Hạn đóng tiền = hết ngày cuối tháng 3.');
        $this->assertSame(13, $donThang4[0]->chiTietDatSans()->count()); // T2, T4, T6 tháng 4/2027

        $this->dongTien($donThang4[0]);
        $this->assertSame('2027-04-30', $lich->fresh()->den_ngay->toDateString());
    }

    public function test_khong_dong_tien_thang_sau_thi_tra_san_va_lich_het(): void
    {
        $kq = $this->taoLich();
        $this->dongTien($kq['don']);
        $this->travelTo(Carbon::parse('2027-03-26 08:00'));
        $this->service->chayDinhKy();
        $donThang4 = $kq['lich']->donThangs()->whereDate('ky_lich_co_dinh', '2027-04-01')->firstOrFail();

        // Hết hạn đóng tiền (procedure so với NOW() của MySQL)
        DonDatSan::whereKey($donThang4->ma_don_dat)->update(['thoi_gian_het_han_giu_cho' => DB::raw('NOW() - INTERVAL 1 MINUTE')]);
        $this->travelTo(Carbon::parse('2027-04-01 08:00'));
        $this->artisan('dat-san:giai-phong-giu-cho')->assertSuccessful();

        $this->assertSame('HET_HAN', $donThang4->fresh()->trang_thai);
        $this->assertSame('HET_HAN', $kq['lich']->fresh()->trang_thai);
        $this->assertSame('DA_XAC_NHAN', $kq['don']->fresh()->trang_thai, 'Tháng 3 đã đóng tiền giữ nguyên.');

        // Buổi tháng 4 đã trống cho người khác
        $nguoiKhac = app(DatSanService::class)->taoDonGiuCho($this->taoNguoiDung(VaiTro::CUSTOMER), [new KhungGioDat($this->san->ma_san, '2027-04-05', '18:00', '20:00')]);
        $this->assertSame('GIU_CHO', $nguoiKhac->trang_thai);
    }

    public function test_dung_lich_huy_thang_dang_cho_giu_thang_da_dong(): void
    {
        $kq = $this->taoLich();
        $this->dongTien($kq['don']);
        $this->travelTo(Carbon::parse('2027-03-26 08:00'));
        $this->service->chayDinhKy();
        $donThang4 = $kq['lich']->donThangs()->whereDate('ky_lich_co_dinh', '2027-04-01')->firstOrFail();

        $this->service->dung($kq['lich']->fresh(), $this->staff, 'Khách chuyển nhà');

        $this->assertSame('DA_HUY', $kq['lich']->fresh()->trang_thai);
        $this->assertSame('DA_HUY', $donThang4->fresh()->trang_thai);
        $this->assertSame('DA_XAC_NHAN', $kq['don']->fresh()->trang_thai);
    }

    public function test_kiem_tra_du_lieu_va_quyen(): void
    {
        $this->phaiLoi(DuLieuDatSanKhongHopLeException::class, fn () => $this->service->tao($this->khach, $this->san, [], '18:00', '20:00', '2027-03-03', $this->staff));
        $this->phaiLoi(DuLieuDatSanKhongHopLeException::class, fn () => $this->service->tao($this->khach, $this->san, [1], '18:00', '20:00', '2027-03-01', $this->staff));

        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->taoCoSo($this->chuSan)->ma_co_so]);
        $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => $this->service->tao($this->khach, $this->san, [1], '18:00', '20:00', '2027-03-03', $staffKhac));

        $this->assertSame(0, LichDatCoDinh::where('ma_khach_hang', $this->khach->ma_nguoi_dung)->count(), 'Lỗi thì không để lại lịch rỗng.');
    }

    public function test_trang_quan_tri_lich_co_dinh(): void
    {
        $this->actingAs($this->staff)->post(route('quan-tri.lich-co-dinh.store'), [
            'so_dien_thoai' => '0944555666', 'ho_ten' => 'Nhóm Thứ 3-5', 'ma_san' => $this->san->ma_san,
            'cac_thu' => [2, 4], 'gio_bat_dau' => '19:00', 'gio_ket_thuc' => '21:00', 'tu_ngay' => '2027-03-03',
            'kieu_giu_cho' => DatSanService::GIU_CHO_DEN_GIO_CHOI,
        ])->assertRedirect()->assertSessionHas('thanh_cong');

        $lich = LichDatCoDinh::whereHas('khachHang', fn ($q) => $q->where('so_dien_thoai', '0944555666'))->firstOrFail();
        $this->assertSame('2,4', $lich->cac_thu);

        $this->actingAs($this->staff)->get(route('quan-tri.lich-co-dinh.index'))->assertOk()->assertSee('Nhóm Thứ 3-5')->assertSee('T3, T5');
        $this->actingAs($this->khach)->get(route('quan-tri.lich-co-dinh.index'))->assertForbidden();

        $don = $lich->donThangs()->firstOrFail();
        $this->actingAs($this->staff)->get(route('quan-tri.don-dat-san.show', $don))->assertOk()->assertSee('Lịch cố định:');
    }
}

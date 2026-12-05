<?php

namespace Tests\Feature\DatSan;

use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\LichKhoaKhongHopLeException;
use App\Exceptions\DatSan\SanBiKhoaException;
use App\Exceptions\DatSan\TrangThaiDonKhongHopLeException;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\LichKhoaSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\LichKhoaSanService;
use App\Services\DatSan\TrangThaiDonService;
use App\Services\DatSan\XacNhanThanhToanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Giai đoạn 3: lịch khóa sân, nhận sân / hoàn thành, đặt sân tại quầy.
 */
class VanHanhTaiSanTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private NguoiDung $chuSan;

    private NguoiDung $staff;

    private NguoiDung $khach;

    private CoSoSan $coSo;

    private San $san;

    private string $ngay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->chuSan);
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->moCa($this->staff, $this->coSo);
        $this->moCa($this->chuSan, $this->coSo);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo, ['ten_san' => 'San van hanh']);
        $this->taoBangGiaDayDu($this->san);
        $this->ngay = now()->addDays(2)->next(Carbon::WEDNESDAY)->toDateString();
    }

    private function datDon(string $tu = '16:00', string $den = '17:00', ?NguoiDung $khach = null): DonDatSan
    {
        return app(DatSanService::class)->taoDonGiuCho($khach ?? $this->khach, [new KhungGioDat($this->san->ma_san, $this->ngay, $tu, $den)]);
    }

    private function phaiLoi(string $exception, callable $hanhDong, ?string $chua = null): void
    {
        try {
            $hanhDong();
            $this->fail("Phải ném {$exception}");
        } catch (\Throwable $e) {
            $this->assertInstanceOf($exception, $e, $e->getMessage());
            if ($chua !== null) {
                $this->assertStringContainsString($chua, $e->getMessage());
            }
        }
    }

    // ============================= LỊCH KHÓA SÂN =============================

    public function test_khoa_ca_ngay_thi_khong_dat_duoc_va_khong_khoa_chong(): void
    {
        $service = app(LichKhoaSanService::class);

        $service->khoa($this->san, $this->chuSan, $this->ngay, null, null, 'Thay thảm');

        $this->phaiLoi(SanBiKhoaException::class, fn () => $this->datDon('08:00', '09:00'));
        $this->phaiLoi(LichKhoaKhongHopLeException::class, fn () => $service->khoa($this->san, $this->chuSan, $this->ngay, '10:00', '11:00', 'Trùng'));
    }

    public function test_khoa_theo_gio_chi_chan_khoang_do(): void
    {
        app(LichKhoaSanService::class)->khoa($this->san, $this->chuSan, $this->ngay, '08:00', '12:00', 'Bảo trì đèn');

        $this->phaiLoi(SanBiKhoaException::class, fn () => $this->datDon('11:30', '12:30'));
        $this->assertSame('GIU_CHO', $this->datDon('12:00', '13:00')->trang_thai);
    }

    public function test_khong_khoa_duoc_khoang_da_co_khach_dat_va_liet_ke_don(): void
    {
        $don = $this->datDon('16:00', '17:00');

        $this->phaiLoi(
            LichKhoaKhongHopLeException::class,
            fn () => app(LichKhoaSanService::class)->khoa($this->san, $this->chuSan, $this->ngay, '15:00', '18:00', 'Sự kiện'),
            $don->ma_don_code,
        );
        $this->phaiLoi(LichKhoaKhongHopLeException::class, fn () => app(LichKhoaSanService::class)->khoa($this->san, $this->chuSan, $this->ngay, null, null, 'Cả ngày'));

        // Khoảng không chồng với khách thì khóa được
        app(LichKhoaSanService::class)->khoa($this->san, $this->chuSan, $this->ngay, '17:00', '18:00', 'Sự kiện');
        $this->assertSame(1, LichKhoaSan::where('ma_san', $this->san->ma_san)->count());
    }

    public function test_giu_cho_qua_han_khong_can_tro_viec_khoa(): void
    {
        $don = $this->datDon('16:00', '17:00');
        $don->update(['thoi_gian_het_han_giu_cho' => now()->subMinute()]);

        app(LichKhoaSanService::class)->khoa($this->san, $this->chuSan, $this->ngay, null, null, 'Bảo trì');
        $this->assertSame(1, LichKhoaSan::where('ma_san', $this->san->ma_san)->count());
    }

    public function test_quyen_khoa_va_mo_khoa(): void
    {
        $service = app(LichKhoaSanService::class);
        $chuKhac = $this->taoNguoiDung(VaiTro::OWNER);

        $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => $service->khoa($this->san, $chuKhac, $this->ngay, null, null, 'x'));
        $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => $service->khoa($this->san, $this->staff, $this->ngay, null, null, 'x'));

        $khoa = $service->khoa($this->san, $this->chuSan, $this->ngay, null, null, 'Bảo trì');
        $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => $service->xoa($khoa, $chuKhac));
        $service->xoa($khoa, $this->chuSan);
        $this->assertNull(LichKhoaSan::find($khoa->ma_lich_khoa));

        // Lịch khóa đã qua giữ lại làm lịch sử
        $daQua = LichKhoaSan::create(['ma_san' => $this->san->ma_san, 'ngay' => now()->subDay()->toDateString(), 'ly_do' => 'Cũ']);
        $this->phaiLoi(LichKhoaKhongHopLeException::class, fn () => $service->xoa($daQua, $this->chuSan));
    }

    public function test_trang_lich_khoa_san(): void
    {
        $this->actingAs($this->chuSan)
            ->post(route('quan-tri.lich-khoa-san.store'), ['ma_san' => $this->san->ma_san, 'ngay' => $this->ngay, 'gio_bat_dau' => '08:00', 'gio_ket_thuc' => '10:00', 'ly_do' => 'Sơn vạch'])
            ->assertRedirect(route('quan-tri.lich-khoa-san.index'))
            ->assertSessionHas('thanh_cong');

        $this->actingAs($this->staff)->get(route('quan-tri.lich-khoa-san.index'))->assertOk()->assertSee('Sơn vạch')->assertDontSee('Khóa sân</button>', false);
        $this->actingAs($this->staff)->post(route('quan-tri.lich-khoa-san.store'), ['ma_san' => $this->san->ma_san, 'ngay' => $this->ngay, 'ly_do' => 'x'])->assertForbidden();

        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->taoCoSo($this->chuSan)->ma_co_so]);
        $this->actingAs($staffKhac)->get(route('quan-tri.lich-khoa-san.index'))->assertOk()->assertDontSee('Sơn vạch');

        $this->actingAs($this->chuSan)
            ->post(route('quan-tri.lich-khoa-san.store'), ['ma_san' => $this->san->ma_san, 'ngay' => $this->ngay, 'gio_bat_dau' => '10:00', 'gio_ket_thuc' => '09:00', 'ly_do' => 'Sai giờ'])
            ->assertSessionHasErrors('gio_ket_thuc');
    }

    // ============================= NHẬN SÂN / HOÀN THÀNH =============================

    public function test_nhan_san_va_hoan_thanh_dung_quy_trinh(): void
    {
        $service = app(TrangThaiDonService::class);
        $don = $this->datDon('16:00', '17:00'); // 100.000

        $this->phaiLoi(TrangThaiDonKhongHopLeException::class, fn () => $service->nhanSan($don, $this->staff), 'cọc');

        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff, 50000, XacNhanThanhToanService::TIEN_MAT);

        $this->phaiLoi(TrangThaiDonKhongHopLeException::class, fn () => $service->nhanSan($don, $this->staff), 'ngày chơi');

        $this->travelTo(Carbon::parse($this->ngay.' 15:55'));
        $this->phaiLoi(TrangThaiDonKhongHopLeException::class, fn () => $service->hoanThanh($don, $this->staff));
        $this->assertSame('DA_NHAN_SAN', $service->nhanSan($don, $this->staff)->trang_thai);
        $this->assertSame(['DA_NHAN_SAN'], $don->chiTietDatSans()->pluck('trang_thai')->unique()->values()->all());

        $this->phaiLoi(TrangThaiDonKhongHopLeException::class, fn () => $service->hoanThanh($don, $this->staff), '50.000');

        app(XacNhanThanhToanService::class)->xacNhan($don->fresh(), $this->staff, 50000, XacNhanThanhToanService::TIEN_MAT);
        $this->assertSame('HOAN_THANH', $service->hoanThanh($don, $this->staff)->trang_thai);
        $this->assertSame(['HOAN_THANH'], $don->chiTietDatSans()->pluck('trang_thai')->unique()->values()->all());
    }

    public function test_nhan_vien_co_so_khac_khong_doi_trang_thai_duoc(): void
    {
        $don = $this->datDon();
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT);
        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->taoCoSo($this->chuSan)->ma_co_so]);

        $this->travelTo(Carbon::parse($this->ngay.' 15:55'));
        $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => app(TrangThaiDonService::class)->nhanSan($don, $staffKhac));
        $this->assertSame('DA_XAC_NHAN', $don->fresh()->trang_thai);
    }

    public function test_nhan_san_hoan_thanh_qua_trang(): void
    {
        $don = $this->datDon();
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT);
        $this->travelTo(Carbon::parse($this->ngay.' 15:55'));

        $this->actingAs($this->staff)->get(route('quan-tri.don-dat-san.show', $don))->assertOk()->assertSee('Khách đã nhận sân');
        $this->actingAs($this->staff)->post(route('quan-tri.don-dat-san.nhan-san', $don))->assertSessionHas('thanh_cong');
        $this->actingAs($this->staff)->post(route('quan-tri.don-dat-san.hoan-thanh', $don))->assertSessionHas('thanh_cong');

        $this->assertSame('HOAN_THANH', $don->fresh()->trang_thai);
    }

    // ============================= ĐẶT TẠI QUẦY =============================

    private function duLieuQuay(array $them = []): array
    {
        return array_merge([
            'ma_co_so' => $this->coSo->ma_co_so,
            'ngay' => $this->ngay,
            'o' => [$this->san->ma_san.'|18:00', $this->san->ma_san.'|18:30'],
            'so_dien_thoai' => '0977123456',
            'ho_ten' => 'Khách Gọi Điện',
            'kieu_giu_cho' => DatSanService::GIU_CHO_DEN_GIO_CHOI,
        ], $them);
    }

    public function test_dat_tai_quay_cho_khach_moi_tao_tai_khoan_chua_kich_hoat(): void
    {
        $this->actingAs($this->staff)->get(route('quan-tri.dat-san-quay.index', ['ngay' => $this->ngay]))->assertOk()->assertSee('San van hanh');

        $res = $this->actingAs($this->staff)->post(route('quan-tri.dat-san-quay.store'), $this->duLieuQuay());

        $khach = NguoiDung::where('so_dien_thoai', '0977123456')->firstOrFail();
        $don = DonDatSan::where('ma_khach_hang', $khach->ma_nguoi_dung)->firstOrFail();
        $res->assertRedirect(route('quan-tri.don-dat-san.show', $don));

        $this->assertTrue($khach->isCustomer());
        $this->assertSame('CHUA_KICH_HOAT', $khach->trang_thai);
        $this->assertSame($this->staff->ma_nguoi_dung, $khach->ma_nguoi_tao);
        $this->assertSame($this->staff->ma_nguoi_dung, $don->ma_nhan_vien_tao);
        $this->assertSame($this->ngay.' 18:15:00', $don->thoi_gian_het_han_giu_cho->format('Y-m-d H:i:s'), 'Khách đặt trước: giữ đến giờ chơi + 15 phút ân hạn.');
        $this->assertSame('18:00:00', $don->chiTietDatSans->first()->gio_bat_dau);
        $this->assertSame('19:00:00', $don->chiTietDatSans->first()->gio_ket_thuc);

        // Khách đăng ký sau bằng đúng số điện thoại => CHỜ nhân viên xác nhận, chưa đăng nhập được
        $this->post(route('dang-xuat'));
        $this->post(route('dang-ky.xu-ly'), [
            'ho_ten' => 'Khách Gọi Điện', 'so_dien_thoai' => '0977123456', 'email' => 'goidien@test.local',
            'mat_khau' => 'MatKhau123', 'mat_khau_confirmation' => 'MatKhau123',
        ])->assertRedirect(route('dang-nhap'));
        $this->assertGuest();
        $this->assertSame('CHUA_KICH_HOAT', $khach->fresh()->trang_thai);

        // Nhân viên gọi xác nhận => kích hoạt, khách đăng nhập thấy đơn cũ
        $this->actingAs($this->staff)->post(route('quan-tri.xac-nhan-tai-khoan.xac-nhan', $khach))->assertSessionHas('thanh_cong');
        $this->assertSame('ACTIVE', $khach->fresh()->trang_thai);
        $this->actingAs($khach->fresh())->get(route('don-cua-toi.index'))->assertOk()->assertSee($don->ma_don_code);
    }

    public function test_dat_tai_quay_dung_lai_khach_cu_va_giu_15_phut(): void
    {
        $this->travelTo(now()->startOfMinute());

        $this->actingAs($this->staff)->post(route('quan-tri.dat-san-quay.store'), $this->duLieuQuay([
            'so_dien_thoai' => $this->khach->so_dien_thoai,
            'ho_ten' => '',
            'kieu_giu_cho' => DatSanService::GIU_CHO_15_PHUT,
        ]))->assertSessionHas('thanh_cong');

        $don = DonDatSan::where('ma_khach_hang', $this->khach->ma_nguoi_dung)->firstOrFail();
        $this->assertTrue($don->thoi_gian_het_han_giu_cho->equalTo(now()->addMinutes(15)));
        $this->assertSame(1, NguoiDung::where('so_dien_thoai', $this->khach->so_dien_thoai)->count());
    }

    public function test_dat_tai_quay_bao_loi_dung(): void
    {
        // SĐT của nhân viên không dùng để đặt
        $this->actingAs($this->staff)->post(route('quan-tri.dat-san-quay.store'), $this->duLieuQuay(['so_dien_thoai' => $this->staff->so_dien_thoai]))
            ->assertSessionHas('loi', fn ($loi) => str_contains($loi, 'nhân viên'));

        // Khách mới thiếu tên / SĐT sai
        $this->actingAs($this->staff)->post(route('quan-tri.dat-san-quay.store'), $this->duLieuQuay(['so_dien_thoai' => '0911222333', 'ho_ten' => '']))
            ->assertSessionHas('loi', fn ($loi) => str_contains($loi, 'họ tên'));
        $this->actingAs($this->staff)->post(route('quan-tri.dat-san-quay.store'), $this->duLieuQuay(['so_dien_thoai' => '12345']))
            ->assertSessionHas('loi');

        // Nhân viên cơ sở khác không đặt hộ được
        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->taoCoSo($this->chuSan)->ma_co_so]);
        $this->actingAs($staffKhac)->post(route('quan-tri.dat-san-quay.store'), $this->duLieuQuay())
            ->assertSessionHas('loi', fn ($loi) => str_contains($loi, 'quyền'));

        // Khách hàng không vào được trang quầy
        $this->actingAs($this->khach)->get(route('quan-tri.dat-san-quay.index'))->assertForbidden();

        $this->assertSame(0, DB::table('chi_tiet_dat_san')->where('ma_san', $this->san->ma_san)->count());
    }

    public function test_nhan_vien_chua_gan_co_so_thay_thong_bao(): void
    {
        $this->actingAs($this->taoNguoiDung(VaiTro::STAFF))->get(route('quan-tri.dat-san-quay.index'))
            ->assertOk()
            ->assertSee('chưa được gắn với cơ sở nào');
    }
}

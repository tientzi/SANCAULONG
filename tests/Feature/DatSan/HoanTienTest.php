<?php

namespace Tests\Feature\DatSan;

use App\Exceptions\DatSan\HoanTienKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\ThanhToanKhongHopLeException;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\HoanTienService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\DoanhThuService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Chính sách đã chốt: đơn HỦY / HẾT HẠN thì hoàn lại toàn bộ tiền khách đã trả,
 * kể cả tiền khách chuyển sau khi đơn đã hết hạn. Tiền của các đơn này không tính doanh thu.
 *
 * Không dùng DatabaseTransactions vì hủy đơn / giải phóng giữ chỗ gọi procedure tự COMMIT.
 */
class HoanTienTest extends TestCase
{
    use TaoDuLieuTest;

    private XacNhanThanhToanService $xacNhan;

    private HoanTienService $hoanTien;

    private NguoiDung $staff;

    private NguoiDung $khach;

    private CoSoSan $coSo;

    private San $san;

    private string $ngay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->xacNhan = app(XacNhanThanhToanService::class);
        $this->hoanTien = app(HoanTienService::class);

        $this->coSo = $this->taoCoSo($this->taoNguoiDung(VaiTro::OWNER));
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->moCa($this->staff, $this->coSo);
        $this->moCa(NguoiDung::find($this->coSo->ma_chu_san), $this->coSo);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san);
        $this->ngay = now()->addDays(2)->next(Carbon::WEDNESDAY)->toDateString();
    }

    protected function tearDown(): void
    {
        $this->donDepDuLieuDaTao();

        parent::tearDown();
    }

    private function datDon(string $tu = '16:00', string $den = '17:00'): DonDatSan
    {
        return app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san->ma_san, $this->ngay, $tu, $den)]);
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

    private function doanhThu(): float
    {
        return app(DoanhThuService::class)->tongDaThu(now()->subYear(), now()->addYear(), $this->coSo->ma_co_so);
    }

    public function test_huy_don_da_coc_roi_hoan_tung_phan_den_het(): void
    {
        $don = $this->datDon(); // 100.000
        $this->xacNhan->xacNhan($don, $this->staff, 60000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-COC');
        $this->assertSame(60000.0, $this->doanhThu());

        app(HuyDonService::class)->huy($don, $this->staff, 'Khách báo bận');
        $don->refresh();

        $this->assertSame(0.0, $this->doanhThu(), 'Đơn hủy không tính doanh thu.');
        $this->assertSame(60000.0, $don->soTienPhaiHoan());
        $this->assertSame(60000.0, app(DoanhThuService::class)->tongPhaiHoan($this->coSo->ma_co_so));

        $this->phaiLoi(HoanTienKhongHopLeException::class, fn () => $this->hoanTien->hoan($don, $this->staff, 70000, XacNhanThanhToanService::CHUYEN_KHOAN));
        $this->phaiLoi(HoanTienKhongHopLeException::class, fn () => $this->hoanTien->hoan($don, $this->staff, 0, XacNhanThanhToanService::CHUYEN_KHOAN));

        $this->hoanTien->hoan($don, $this->staff, 40000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-HOAN-1', 'VCB 0123 NGUYEN VAN A');
        $this->assertSame(20000.0, $don->soTienPhaiHoan());

        $this->hoanTien->hoan($don, $this->staff, 20000, XacNhanThanhToanService::TIEN_MAT);
        $this->assertSame(0.0, $don->soTienPhaiHoan());
        $this->assertSame(60000.0, $don->soTienDaTra(), 'Dòng tiền cọc vẫn được lưu.');
        $this->assertSame(0.0, app(DoanhThuService::class)->tongPhaiHoan($this->coSo->ma_co_so));

        $this->phaiLoi(HoanTienKhongHopLeException::class, fn () => $this->hoanTien->hoan($don, $this->staff, 1000, XacNhanThanhToanService::CHUYEN_KHOAN));

        $this->assertDatabaseHas('hoan_tien', ['ma_don_dat' => $don->ma_don_dat, 'so_tien' => 40000, 'ma_giao_dich' => 'FT-HOAN-1', 'tai_khoan_nhan' => 'VCB 0123 NGUYEN VAN A', 'ma_nguoi_thuc_hien' => $this->staff->ma_nguoi_dung]);
    }

    public function test_khong_hoan_tien_cho_don_con_hieu_luc(): void
    {
        $don = $this->datDon();
        $this->xacNhan->xacNhan($don, $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT);

        $this->phaiLoi(HoanTienKhongHopLeException::class, fn () => $this->hoanTien->hoan($don, $this->staff, 1000, XacNhanThanhToanService::CHUYEN_KHOAN));
        $this->assertSame(100000.0, $this->doanhThu());
    }

    public function test_khach_chuyen_khoan_sau_khi_don_het_han_duoc_ghi_nhan_de_hoan(): void
    {
        $don = $this->datDon();
        DonDatSan::whereKey($don->ma_don_dat)->update(['thoi_gian_het_han_giu_cho' => DB::raw('NOW() - INTERVAL 1 MINUTE')]);

        // Cron chưa chạy: không ghi nhận vào đơn (đơn sắp bị chuyển HET_HAN)
        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->ghiNhanTienSauKhiHuy($don, $this->staff, 100000, XacNhanThanhToanService::CHUYEN_KHOAN));

        $this->artisan('dat-san:giai-phong-giu-cho')->assertSuccessful();
        $this->assertSame('HET_HAN', $don->fresh()->trang_thai);

        // Không xác nhận thanh toán bình thường được, nhưng ghi nhận "tiền về muộn" được
        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->xacNhan($don, $this->staff, 100000, XacNhanThanhToanService::CHUYEN_KHOAN));
        $this->xacNhan->ghiNhanTienSauKhiHuy($don, $this->staff, 100000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-MUON');

        $don->refresh();
        $this->assertSame('HET_HAN', $don->trang_thai, 'Đơn không được khôi phục.');
        $this->assertSame(100000.0, $don->soTienPhaiHoan());
        $this->assertSame(0.0, $this->doanhThu(), 'Tiền về muộn không tính doanh thu.');

        $this->hoanTien->hoan($don, $this->staff, 100000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-TRA-LAI');
        $this->assertSame(0.0, $don->soTienPhaiHoan());
    }

    public function test_ghi_nhan_tien_sau_huy_chi_cho_don_da_huy_hoac_het_han(): void
    {
        $don = $this->datDon();

        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->ghiNhanTienSauKhiHuy($don, $this->staff, 50000, XacNhanThanhToanService::CHUYEN_KHOAN));
        $this->assertSame(0, DB::table('thanh_toan')->where('ma_don_dat', $don->ma_don_dat)->count());
    }

    public function test_chi_nguoi_cua_co_so_duoc_hoan_tien(): void
    {
        $don = $this->datDon();
        $this->xacNhan->xacNhan($don, $this->staff, 50000, XacNhanThanhToanService::TIEN_MAT);
        app(HuyDonService::class)->huy($don, $this->staff, 'Hủy');

        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->taoCoSo($this->taoNguoiDung(VaiTro::OWNER))->ma_co_so]);
        foreach ([$staffKhac, $this->khach] as $nguoi) {
            $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => $this->hoanTien->hoan($don, $nguoi, 50000, XacNhanThanhToanService::CHUYEN_KHOAN));
        }

        $this->assertSame(50000.0, $don->fresh()->soTienPhaiHoan());
    }

    public function test_trang_quan_tri_hoan_tien_va_loc_cho_hoan(): void
    {
        $don = $this->datDon();
        $this->xacNhan->xacNhan($don, $this->staff, 50000, XacNhanThanhToanService::TIEN_MAT);
        app(HuyDonService::class)->huy($don, $this->staff, 'Hủy');

        $this->actingAs($this->staff)->get(route('quan-tri.don-dat-san.index', ['trang_thai' => 'CHO_HOAN']))
            ->assertOk()
            ->assertSee($don->ma_don_code)
            ->assertSee('Chờ hoàn 50.000 đ');

        $this->actingAs($this->staff)
            ->post(route('quan-tri.don-dat-san.hoan-tien', $don), ['so_tien' => '50.000', 'phuong_thuc' => 'CHUYEN_KHOAN', 'ma_giao_dich' => 'FT9', 'tai_khoan_nhan' => 'MB 999'])
            ->assertRedirect(route('quan-tri.don-dat-san.show', $don))
            ->assertSessionHas('thanh_cong');

        $this->assertSame(0.0, $don->fresh()->soTienPhaiHoan());
        $this->actingAs($this->staff)->get(route('quan-tri.don-dat-san.index', ['trang_thai' => 'CHO_HOAN']))->assertDontSee($don->ma_don_code);
        $this->actingAs($this->staff)->get(route('quan-tri.don-dat-san.show', $don))->assertOk()->assertSee('Lịch sử hoàn tiền')->assertSee('MB 999');
    }

    public function test_khach_thay_so_tien_se_duoc_hoan(): void
    {
        $don = $this->datDon();
        $this->xacNhan->xacNhan($don, $this->staff, 50000, XacNhanThanhToanService::TIEN_MAT);
        app(HuyDonService::class)->huy($don, $this->khach, 'Đổi lịch');

        $this->actingAs($this->khach)->get(route('don-cua-toi.show', $don))
            ->assertOk()
            ->assertSee('Sân còn phải hoàn cho bạn')
            ->assertSee('50.000 đ');
    }
}

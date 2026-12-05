<?php

namespace Tests\Feature\DatSan;

use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\ThanhVienKhongHopLeException;
use App\Models\CoSoSan;
use App\Models\DangKyThanhVien;
use App\Models\GoiThanhVien;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\ThanhVienService;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\DoanhThuService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Gói thành viên theo cơ sở: đăng ký -> thu đủ phí -> kích hoạt; giá thành viên đúng cơ sở, đặt trước ≥ 8 giờ.
 */
class ThanhVienTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private ThanhVienService $service;

    private NguoiDung $chuSan;

    private NguoiDung $staff;

    private NguoiDung $khach;

    private CoSoSan $coSo;

    private San $san;

    private GoiThanhVien $goi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ThanhVienService::class);
        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->chuSan);
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->moCa($this->staff, $this->coSo);
        $this->moCa($this->chuSan, $this->coSo);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san);
        $this->goi = $this->taoGoiThanhVien($this->coSo, ['ten_goi' => 'Goi test A']);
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

    public function test_dang_ky_roi_thu_du_phi_thi_kich_hoat_va_ghi_phi_thanh_vien(): void
    {
        $this->travelTo(Carbon::parse('2027-01-05 10:00'));

        $dk = $this->service->dangKy($this->khach, $this->goi, 3);
        $this->assertSame('CHO_THANH_TOAN', $dk->trang_thai);
        $this->assertSame('1500000.00', $dk->fresh()->muc_phi_da_chot);
        $this->assertNull($this->service->goiHieuLuc($this->khach, $this->coSo->ma_co_so, '2027-01-06', '2027-01-06'), 'Chưa thu phí thì chưa có hiệu lực.');

        $this->travelTo(Carbon::parse('2027-01-07 09:00'));
        $dk = $this->service->xacNhanThanhToan($dk, $this->staff, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-TV');

        $this->assertSame('HOAT_DONG', $dk->trang_thai);
        $this->assertSame('2027-01-07', $dk->tu_ngay->toDateString(), 'Tính từ ngày kích hoạt.');
        $this->assertSame('2027-04-06', $dk->den_ngay->toDateString());
        $this->assertDatabaseHas('thanh_toan', ['ma_dang_ky_thanh_vien' => $dk->ma_dang_ky, 'so_tien' => 1500000, 'noi_dung_chuyen_khoan' => 'THANHVIEN '.$dk->ma_dang_ky]);

        $s = app(DoanhThuService::class);
        $this->assertSame(1500000.0, $s->tongPhiThanhVien(now()->startOfDay(), now()->endOfDay(), $this->coSo->ma_co_so));
        $this->assertSame(0.0, $s->tongDaThu(now()->startOfDay(), now()->endOfDay(), $this->coSo->ma_co_so), 'Phí thành viên tách khỏi doanh thu đặt sân.');

        $this->phaiLoi(ThanhVienKhongHopLeException::class, fn () => $this->service->xacNhanThanhToan($dk, $this->staff, XacNhanThanhToanService::TIEN_MAT));
    }

    public function test_gia_han_noi_tiep_goi_cu_cung_co_so(): void
    {
        $this->travelTo(Carbon::parse('2027-01-05 10:00'));
        $this->service->xacNhanThanhToan($this->service->dangKy($this->khach, $this->goi, 1), $this->staff, XacNhanThanhToanService::TIEN_MAT);

        $moi = $this->service->xacNhanThanhToan($this->service->dangKy($this->khach, $this->goi, 1), $this->staff, XacNhanThanhToanService::TIEN_MAT);

        $this->assertSame('2027-02-05', $moi->tu_ngay->toDateString());
        $this->assertSame('2027-03-04', $moi->den_ngay->toDateString());
    }

    public function test_quy_tac_dang_ky_va_quyen(): void
    {
        $this->phaiLoi(ThanhVienKhongHopLeException::class, fn () => $this->service->dangKy($this->khach, $this->goi, 0));
        $this->phaiLoi(ThanhVienKhongHopLeException::class, fn () => $this->service->dangKy($this->khach, $this->goi, 13));
        $this->phaiLoi(ThanhVienKhongHopLeException::class, fn () => $this->service->dangKy($this->staff, $this->goi, 1));

        $this->goi->update(['dang_hoat_dong' => false]);
        $this->phaiLoi(ThanhVienKhongHopLeException::class, fn () => $this->service->dangKy($this->khach, $this->goi, 1));
        $this->goi->update(['dang_hoat_dong' => true]);

        $dk = $this->service->dangKy($this->khach, $this->goi, 1);
        $this->phaiLoi(ThanhVienKhongHopLeException::class, fn () => $this->service->dangKy($this->khach, $this->goi, 1));

        // Nhân viên cơ sở khác / khách không xác nhận phí được
        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->taoCoSo($this->chuSan)->ma_co_so]);
        $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => $this->service->xacNhanThanhToan($dk, $staffKhac, XacNhanThanhToanService::TIEN_MAT));
        $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => $this->service->xacNhanThanhToan($dk, $this->khach, XacNhanThanhToanService::TIEN_MAT));

        // Hủy đăng ký chờ: khách chủ đăng ký được, người khác không
        $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => $this->service->huy($dk, $this->taoNguoiDung(VaiTro::CUSTOMER)));
        $this->assertSame('DA_HUY', $this->service->huy($dk, $this->khach)->trang_thai);
        $this->phaiLoi(ThanhVienKhongHopLeException::class, fn () => $this->service->huy($dk->fresh(), $this->khach));
    }

    public function test_het_han_qua_lenh_dinh_ky(): void
    {
        $dk = $this->service->xacNhanThanhToan($this->service->dangKy($this->khach, $this->goi, 1), $this->staff, XacNhanThanhToanService::TIEN_MAT);
        DangKyThanhVien::whereKey($dk->ma_dang_ky)->update(['tu_ngay' => now()->subMonth()->toDateString(), 'den_ngay' => now()->subDay()->toDateString()]);

        $this->artisan('dat-san:giai-phong-giu-cho')->assertSuccessful();

        $this->assertSame('HET_HAN', $dk->fresh()->trang_thai);
    }

    public function test_thanh_vien_duoc_gia_thanh_vien_khi_dat_tai_dung_co_so(): void
    {
        $this->service->xacNhanThanhToan($this->service->dangKy($this->khach, $this->goi, 1), $this->staff, XacNhanThanhToanService::TIEN_MAT);
        $ngay = now()->addDays(2)->next(Carbon::WEDNESDAY)->toDateString();

        $don = app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san->ma_san, $ngay, '08:00', '09:00')]);

        $this->assertSame('THANH_VIEN', $don->loai_khach_ap_dung);
        $this->assertSame('50000.00', $don->tien_san);
    }

    public function test_trang_khach_va_trang_quan_tri(): void
    {
        DB::table('ho_so_chu_san')->insert(['ma_nguoi_dung' => $this->chuSan->ma_nguoi_dung, 'ten_tai_khoan_ngan_hang' => 'CHU SAN', 'so_tai_khoan_ngan_hang' => '999888', 'ten_ngan_hang' => 'MBBank']);

        $this->get(route('thanh-vien.index'))->assertOk()->assertSee('Goi test A')->assertSee('Đăng nhập để đăng ký');

        $this->actingAs($this->khach)->post(route('thanh-vien.store'), ['ma_goi' => $this->goi->ma_goi, 'so_thang' => 1])
            ->assertRedirect(route('thanh-vien.index'))->assertSessionHas('thanh_cong');
        $dk = DangKyThanhVien::where('ma_khach_hang', $this->khach->ma_nguoi_dung)->firstOrFail();

        $this->actingAs($this->khach)->get(route('thanh-vien.index'))
            ->assertOk()->assertSee('Chờ thanh toán')->assertSee('img.vietqr.io/image/mbbank-999888', false)->assertSee('THANHVIEN '.$dk->ma_dang_ky);

        $this->actingAs($this->staff)->get(route('quan-tri.dang-ky-thanh-vien.index'))->assertOk()->assertSee($this->khach->so_dien_thoai);
        $this->actingAs($this->staff)->post(route('quan-tri.dang-ky-thanh-vien.xac-nhan', $dk), ['phuong_thuc' => 'TIEN_MAT'])->assertSessionHas('thanh_cong');
        $this->assertSame('HOAT_DONG', $dk->fresh()->trang_thai);

        $this->actingAs($this->khach)->get(route('tai-khoan.show'))->assertOk();

        // Nhân viên đăng ký hộ khách mới tại quầy
        $this->actingAs($this->staff)->post(route('quan-tri.dang-ky-thanh-vien.store'), ['so_dien_thoai' => '0955000111', 'ho_ten' => 'Khách Mới', 'ma_goi' => $this->goi->ma_goi, 'so_thang' => 3])
            ->assertSessionHas('thanh_cong');
        $this->assertSame(1, DangKyThanhVien::whereHas('khachHang', fn ($q) => $q->where('so_dien_thoai', '0955000111'))->count());
    }

    public function test_quan_ly_goi_theo_co_so(): void
    {
        $chuKhac = $this->taoNguoiDung(VaiTro::OWNER);
        $coSoKhac = $this->taoCoSo($chuKhac);

        $duLieu = ['ma_co_so' => $this->coSo->ma_co_so, 'ma_code' => 'tv nam', 'ten_goi' => 'Gói năm', 'phi_hang_thang' => '400.000', 'so_gio_dat_truoc_toi_thieu' => 8];
        $this->actingAs($this->chuSan)->post(route('quan-tri.goi-thanh-vien.store'), $duLieu)->assertSessionHas('thanh_cong');
        $this->assertDatabaseHas('goi_thanh_vien', ['ma_co_so' => $this->coSo->ma_co_so, 'ma_code' => 'TVNAM', 'phi_hang_thang' => 400000]);

        // Trùng mã trong cùng cơ sở bị chặn; cơ sở khác dùng cùng mã được
        $this->actingAs($this->chuSan)->post(route('quan-tri.goi-thanh-vien.store'), $duLieu)->assertSessionHasErrors('ma_code');
        $this->actingAs($chuKhac)->post(route('quan-tri.goi-thanh-vien.store'), ['ma_co_so' => $coSoKhac->ma_co_so] + $duLieu)->assertSessionHas('thanh_cong');

        // Chủ sân không tạo / sửa gói cho cơ sở người khác; nhân viên chỉ xem
        $this->actingAs($chuKhac)->post(route('quan-tri.goi-thanh-vien.store'), ['ma_co_so' => $this->coSo->ma_co_so, 'ma_code' => 'X'] + $duLieu)->assertSessionHasErrors('ma_co_so');
        $this->actingAs($chuKhac)->get(route('quan-tri.goi-thanh-vien.edit', $this->goi))->assertForbidden();
        $this->actingAs($this->staff)->get(route('quan-tri.goi-thanh-vien.index'))->assertOk()->assertSee('Goi test A');
        $this->actingAs($this->staff)->post(route('quan-tri.goi-thanh-vien.doi-trang-thai', $this->goi))->assertForbidden();

        $this->actingAs($this->chuSan)->post(route('quan-tri.goi-thanh-vien.doi-trang-thai', $this->goi))->assertSessionHas('thanh_cong');
        $this->assertFalse($this->goi->fresh()->dang_hoat_dong);
    }
}

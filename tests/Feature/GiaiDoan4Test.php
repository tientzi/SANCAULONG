<?php

namespace Tests\Feature;

use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\DoanhThuService;
use App\Services\Kho\CaThuNganService;
use Carbon\Carbon;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Giai đoạn 4 (phần không cần quyết định nghiệp vụ): báo cáo doanh thu, trang tài khoản, go-live.
 */
class GiaiDoan4Test extends TestCase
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
        $this->coSo = $this->taoCoSo($this->chuSan, ['ten_co_so' => 'Co so bao cao A']); // mở 05:00-22:00
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->moCa($this->staff, $this->coSo);
        $this->moCa($this->chuSan, $this->coSo);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san);
        $this->ngay = now()->addDays(2)->next(Carbon::WEDNESDAY)->toDateString();
    }

    private function datVaThu(string $tu, string $den, float $soTien, string $phuongThuc, ?San $san = null, ?NguoiDung $nguoiThu = null): DonDatSan
    {
        $san ??= $this->san;
        $nguoiThu ??= $this->staff;
        $coSoCuaSan = $san->coSo;
        if ($phuongThuc === 'TIEN_MAT' && ! app(CaThuNganService::class)->caDangMo($nguoiThu, (int) $coSoCuaSan->ma_co_so)) {
            $this->moCa($nguoiThu, $coSoCuaSan);
        }
        $don = app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($san->ma_san, $this->ngay, $tu, $den)]);
        app(XacNhanThanhToanService::class)->xacNhan($don, $nguoiThu ?? $this->staff, $soTien, $phuongThuc);

        return $don->fresh();
    }

    // ============================= DOANH THU / BÁO CÁO =============================

    public function test_thong_ke_doanh_thu_va_lap_day(): void
    {
        $this->datVaThu('16:00', '17:00', 100000, XacNhanThanhToanService::TIEN_MAT);       // đủ
        $this->datVaThu('17:00', '18:00', 50000, XacNhanThanhToanService::CHUYEN_KHOAN);    // cọc 50%
        app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san->ma_san, $this->ngay, '08:00', '09:00')]); // giữ chỗ chưa trả

        $s = app(DoanhThuService::class);
        $homNay = now();

        $this->assertSame(150000.0, $s->tongDaThu($homNay->copy()->startOfDay(), $homNay->copy()->endOfDay(), $this->coSo->ma_co_so));
        $this->assertSame(['TIEN_MAT' => 100000.0, 'CHUYEN_KHOAN' => 50000.0], $s->doanhThuTheoPhuongThuc($homNay->copy()->startOfDay(), $homNay->copy()->endOfDay(), [$this->coSo->ma_co_so]));
        $this->assertSame([$homNay->toDateString() => 150000.0], $s->doanhThuTheoNgay($homNay->copy()->startOfDay(), $homNay->copy()->endOfDay(), $this->coSo->ma_co_so));

        $ngayChoi = Carbon::parse($this->ngay);
        $this->assertSame(['DA_XAC_NHAN' => 2, 'GIU_CHO' => 1], collect($s->soDonTheoTrangThai($ngayChoi->copy()->startOfDay(), $ngayChoi->copy()->endOfDay(), $this->coSo->ma_co_so))->sortKeys()->all());

        // 1 sân x 17 giờ mở cửa; 2 giờ đã xác nhận (giữ chỗ chưa trả không tính)
        $lapDay = $s->tyLeLapDay($ngayChoi->copy()->startOfDay(), $ngayChoi->copy()->endOfDay(), $this->coSo->ma_co_so);
        $this->assertSame(round(2 / 17 * 100, 1), $lapDay['tong']);
        $this->assertSame(100.0, $lapDay['theoGio'][16]);
        $this->assertSame(100.0, $lapDay['theoGio'][17]);
        $this->assertSame(0.0, $lapDay['theoGio'][8]);
        $this->assertArrayNotHasKey(4, $lapDay['theoGio'], 'Giờ chưa mở cửa không có trong bảng.');
    }

    public function test_tien_da_hoan_trong_ky(): void
    {
        $don = $this->datVaThu('16:00', '17:00', 100000, XacNhanThanhToanService::TIEN_MAT);
        $don->update(['trang_thai' => 'DA_HUY']); // dựng thẳng, không gọi procedure (procedure tự commit)
        DB::table('hoan_tien')->insert(['ma_don_dat' => $don->ma_don_dat, 'so_tien' => 30000, 'phuong_thuc' => 'CHUYEN_KHOAN', 'thoi_gian_hoan' => now()]);

        $s = app(DoanhThuService::class);
        $this->assertSame(0.0, $s->tongDaThu(now()->startOfDay(), now()->endOfDay(), $this->coSo->ma_co_so));
        $this->assertSame(30000.0, $s->tongDaHoan(now()->startOfDay(), now()->endOfDay(), $this->coSo->ma_co_so));
        $this->assertSame(70000.0, $s->tongPhaiHoan($this->coSo->ma_co_so));
    }

    public function test_trang_bao_cao_chi_cho_admin_va_chu_san_cua_minh(): void
    {
        $this->datVaThu('16:00', '17:00', 100000, XacNhanThanhToanService::TIEN_MAT);

        // Doanh thu của chủ sân khác
        $chuKhac = $this->taoNguoiDung(VaiTro::OWNER);
        $coSoKhac = $this->taoCoSo($chuKhac, ['ten_co_so' => 'Co so bao cao B']);
        $sanKhac = $this->taoSan($coSoKhac);
        $this->taoBangGiaDayDu($sanKhac);
        $this->datVaThu('08:00', '09:00', 60000, XacNhanThanhToanService::TIEN_MAT, $sanKhac, $chuKhac);

        $this->actingAs($this->chuSan)->get(route('quan-tri.bao-cao-doanh-thu.index'))
            ->assertOk()
            ->assertSee('100.000 đ')
            ->assertDontSee('Co so bao cao B');

        // Chủ sân cố xem cơ sở của người khác => quay về phạm vi của mình
        $this->actingAs($this->chuSan)->get(route('quan-tri.bao-cao-doanh-thu.index', ['ma_co_so' => $coSoKhac->ma_co_so]))
            ->assertOk()
            ->assertDontSee('60.000 đ');

        $this->actingAs($this->taoNguoiDung(VaiTro::ADMIN))->get(route('quan-tri.bao-cao-doanh-thu.index', ['ma_co_so' => $coSoKhac->ma_co_so]))
            ->assertOk()
            ->assertSee('60.000 đ');

        $this->actingAs($this->staff)->get(route('quan-tri.bao-cao-doanh-thu.index'))->assertForbidden();
        $this->actingAs($this->khach)->get(route('quan-tri.bao-cao-doanh-thu.index'))->assertForbidden();
        $this->actingAs($this->chuSan)->get(route('quan-tri.bao-cao-doanh-thu.index', ['tu_ngay' => '2026-12-10', 'den_ngay' => '2026-12-01']))
            ->assertSessionHasErrors('den_ngay');
    }

    // ============================= TÀI KHOẢN =============================

    public function test_khach_xem_va_sua_thong_tin_khong_doi_duoc_sdt(): void
    {
        $this->datVaThu('16:00', '17:00', 50000, XacNhanThanhToanService::TIEN_MAT);
        $sdtCu = $this->khach->so_dien_thoai;

        $this->actingAs($this->khach)->get(route('tai-khoan.show'))->assertOk()->assertSee($sdtCu)->assertSee('Lượt chơi sắp tới');

        $this->actingAs($this->khach)->put(route('tai-khoan.thong-tin'), [
            'ho_ten' => 'Tên Mới', 'email' => 'MoiNe@Test.Local', 'ngay_sinh' => '2000-05-06', 'gioi_tinh' => 'NU', 'so_dien_thoai' => '0999999999',
        ])->assertRedirect(route('tai-khoan.show'))->assertSessionHas('thanh_cong');

        $khach = $this->khach->fresh()->load('hoSoKhachHang');
        $this->assertSame('Tên Mới', $khach->ho_ten);
        $this->assertSame('moine@test.local', $khach->email);
        $this->assertSame($sdtCu, $khach->so_dien_thoai);
        $this->assertSame('2000-05-06', $khach->hoSoKhachHang->ngay_sinh->toDateString());
        $this->assertSame('NU', $khach->hoSoKhachHang->gioi_tinh);
    }

    public function test_email_trung_bi_tu_choi_va_khach_chua_dang_nhap_bi_chuyen_huong(): void
    {
        $this->actingAs($this->khach)->put(route('tai-khoan.thong-tin'), ['ho_ten' => 'X', 'email' => $this->staff->email])
            ->assertSessionHasErrors('email');

        $this->app['auth']->forgetGuards();
        $this->get(route('tai-khoan.show'))->assertRedirect(route('dang-nhap'));
    }

    public function test_doi_mat_khau(): void
    {
        $this->actingAs($this->khach)->put(route('tai-khoan.mat-khau'), ['mat_khau_hien_tai' => 'sai', 'mat_khau' => 'MatKhauMoi99', 'mat_khau_confirmation' => 'MatKhauMoi99'])
            ->assertSessionHasErrors('mat_khau_hien_tai');
        $this->actingAs($this->khach)->put(route('tai-khoan.mat-khau'), ['mat_khau_hien_tai' => 'MatKhauTest123', 'mat_khau' => 'ngan', 'mat_khau_confirmation' => 'ngan'])
            ->assertSessionHasErrors('mat_khau');

        $this->actingAs($this->khach)->put(route('tai-khoan.mat-khau'), ['mat_khau_hien_tai' => 'MatKhauTest123', 'mat_khau' => 'MatKhauMoi99', 'mat_khau_confirmation' => 'MatKhauMoi99'])
            ->assertSessionHas('thanh_cong');

        $this->assertTrue(Hash::check('MatKhauMoi99', $this->khach->fresh()->mat_khau_hash));
    }

    // ============================= GO-LIVE =============================

    public function test_lenh_doi_mat_khau_mau(): void
    {
        $dungMau = $this->taoNguoiDung(VaiTro::ADMIN, ['mat_khau_hash' => '123456']);

        $this->artisan('tai-khoan:doi-mat-khau-mau', ['--thu' => true])
            ->expectsOutputToContain('chế độ thử')
            ->assertSuccessful();
        $this->assertTrue(Hash::check('123456', $dungMau->fresh()->mat_khau_hash), 'Chế độ thử không đổi gì.');

        $this->artisan('tai-khoan:doi-mat-khau-mau')
            ->expectsConfirmation('Đổi mật khẩu 1 tài khoản? Mật khẩu mới chỉ hiện MỘT lần.', 'yes')
            ->assertSuccessful();

        $this->assertFalse(Hash::check('123456', $dungMau->fresh()->mat_khau_hash));
        $this->assertTrue(Hash::check('MatKhauTest123', $this->khach->fresh()->mat_khau_hash), 'Tài khoản không dùng mật khẩu mẫu giữ nguyên.');
    }

    public function test_seeder_du_lieu_mau_khong_chay_tren_production(): void
    {
        $this->app['env'] = 'production';
        $soNguoiDung = NguoiDung::count();

        // Gọi thẳng run(): lệnh db:seed trên production sẽ hỏi xác nhận trước khi chạy tới seeder.
        app(SampleDataSeeder::class)->run();

        $this->assertSame($soNguoiDung, NguoiDung::count());
    }
}

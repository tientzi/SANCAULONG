<?php

namespace Tests\Feature;

use App\Exceptions\DatSan\ThanhToanKhongHopLeException;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\HoanTienService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\LichKhoaSanService;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\ThongBaoService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Kiểm thử Giai đoạn 0 (Nền tảng dùng chung):
 *   0.1 Cấu trúc tiền đơn đặt sân & quy tắc cọc dịch vụ
 *   0.2 Nhật ký kiểm toán (NhatKyService + các luồng tiền/khóa sân/bảng giá)
 *   0.3 Thông báo trong app (chuông + trang danh sách + đánh dấu đã đọc)
 *   0.4 Quản lý nhân viên cơ bản (ADMIN / OWNER)
 *
 * Không dùng DatabaseTransactions vì có test gọi sp_huy_don_dat_san tự COMMIT; dọn dữ liệu trong tearDown.
 */
class GiaiDoan0NenTangTest extends TestCase
{
    use TaoDuLieuTest;

    private NguoiDung $admin;

    private NguoiDung $owner1;

    private NguoiDung $owner2;

    private NguoiDung $staff1;

    private NguoiDung $khach;

    private CoSoSan $coSo1;

    private CoSoSan $coSo2;

    private San $san1;

    private string $ngay;

    /** @var array<int, int> */
    private array $nguoiDungThem = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $this->owner1 = $this->taoNguoiDung(VaiTro::OWNER);
        $this->owner2 = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo1 = $this->taoCoSo($this->owner1);
        $this->coSo2 = $this->taoCoSo($this->owner2);
        $this->staff1 = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo1->ma_co_so]);
        $this->moCa($this->staff1, $this->coSo1);
        $this->moCa($this->owner1, $this->coSo1);
        $this->moCa($this->owner2, $this->coSo2);
        $this->moCa($this->admin, $this->coSo1);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san1 = $this->taoSan($this->coSo1);
        $this->taoBangGiaDayDu($this->san1);
        $this->ngay = now()->addDays(2)->next(Carbon::WEDNESDAY)->toDateString();
    }

    protected function tearDown(): void
    {
        if ($this->nguoiDungThem !== []) {
            DB::table('nhat_ky_kiem_toan')->whereIn('ma_nguoi_thuc_hien', $this->nguoiDungThem)->orWhereIn('doi_tuong_id', $this->nguoiDungThem)->delete();
            DB::table('notifications')->whereIn('notifiable_id', $this->nguoiDungThem)->delete();
            DB::table('nguoi_dung')->whereIn('ma_nguoi_dung', $this->nguoiDungThem)->delete();
            $this->nguoiDungThem = [];
        }

        $this->donDepDuLieuDaTao();

        parent::tearDown();
    }

    private function taoDonMau(string $tu = '16:00', string $den = '17:00'): DonDatSan
    {
        return app(DatSanService::class)->taoDonGiuCho(
            $this->khach,
            [new KhungGioDat($this->san1->ma_san, $this->ngay, $tu, $den)],
        );
    }

    // =====================================================================
    // 0.1 Cấu trúc tiền đơn & quy tắc cọc
    // =====================================================================

    public function test_cau_truc_tien_don_va_coc_khi_dich_vu_tinh_sau(): void
    {
        $don = $this->taoDonMau(); // 100.000 tiền sân
        $don->update([
            'tien_dich_vu' => 40000,
            'tien_hang' => 25000,
            'kieu_thanh_toan_dich_vu' => DonDatSan::KIEU_TT_DICH_VU_TINH_SAU,
            'tong_thanh_toan' => 165000,
        ]);

        $this->assertSame(100000.0, $don->tienSanSauGiam());
        $this->assertSame(165000.0, $don->tinhTongThanhToan());
        // Chế độ TINH_SAU: cọc tối thiểu chỉ 50% tiền sân = 50.000
        $this->assertSame(50000.0, XacNhanThanhToanService::tienCocToiThieu($don));

        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff1, 50000, XacNhanThanhToanService::TIEN_MAT);
        $don->refresh();

        $this->assertSame('DA_XAC_NHAN', $don->trang_thai);
        $this->assertSame(115000.0, $don->soTienConLai());
    }

    public function test_coc_toi_thieu_khi_chon_thanh_toan_dich_vu_gom_voi_coc(): void
    {
        $don = $this->taoDonMau('17:00', '18:00'); // 100.000 tiền sân
        $don->update([
            'tien_dich_vu' => 40000,
            'kieu_thanh_toan_dich_vu' => DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC,
            'tong_thanh_toan' => 140000,
        ]);

        // Chế độ GOM_VOI_COC: 50% tiền sân (50k) + 100% dịch vụ (40k) = 90.000
        $this->assertSame(90000.0, XacNhanThanhToanService::tienCocToiThieu($don));

        $xacNhan = app(XacNhanThanhToanService::class);

        try {
            $xacNhan->xacNhan($don, $this->staff1, 50000, XacNhanThanhToanService::TIEN_MAT);
            $this->fail('Phải chặn khi chỉ đóng 50.000 ở chế độ gộp dịch vụ.');
        } catch (ThanhToanKhongHopLeException $e) {
            $this->assertStringContainsString('90.000', $e->getMessage());
        }

        $xacNhan->xacNhan($don, $this->staff1, 90000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-DV-01');
        $don->refresh();

        $this->assertSame('DA_XAC_NHAN', $don->trang_thai);
        $this->assertSame(50000.0, $don->soTienConLai());
    }

    // =====================================================================
    // 0.2 Lõi Nhật ký kiểm toán
    // =====================================================================

    public function test_nhat_ky_kiem_toan_ghi_nhan_thanh_toan_huy_hoan_va_khoa_san(): void
    {
        $don = $this->taoDonMau();
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff1, 60000, XacNhanThanhToanService::TIEN_MAT);
        app(HuyDonService::class)->huy($don, $this->staff1, 'Khách đổi kế hoạch');
        app(HoanTienService::class)->hoan($don->fresh(), $this->staff1, 60000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-HT-01', 'VCB 0123456');

        $this->assertTrue(NhatKyKiemToan::where('hanh_dong', NhatKyKiemToan::DON_XAC_NHAN_THANH_TOAN)->where('doi_tuong_id', $don->ma_don_dat)->exists());
        $this->assertTrue(NhatKyKiemToan::where('hanh_dong', NhatKyKiemToan::DON_HUY)->where('doi_tuong_id', $don->ma_don_dat)->exists());
        $this->assertTrue(NhatKyKiemToan::where('hanh_dong', NhatKyKiemToan::DON_HOAN_TIEN)->where('doi_tuong_id', $don->ma_don_dat)->exists());

        // Khóa và mở khóa sân cũng phải ghi nhật ký
        $khoaService = app(LichKhoaSanService::class);
        $ngayKhoa = now()->addDays(10)->toDateString();
        $lichKhoa = $khoaService->khoa($this->san1, $this->owner1, $ngayKhoa, '10:00', '12:00', 'Thay đèn LED');
        $maKhoa = $lichKhoa->ma_lich_khoa;
        $khoaService->xoa($lichKhoa, $this->owner1);

        $this->assertTrue(NhatKyKiemToan::where('hanh_dong', NhatKyKiemToan::SAN_KHOA)->where('doi_tuong_id', $maKhoa)->exists());
        $this->assertTrue(NhatKyKiemToan::where('hanh_dong', NhatKyKiemToan::SAN_MO_KHOA)->where('doi_tuong_id', $maKhoa)->exists());
    }

    public function test_nhat_ky_kiem_toan_ghi_nhan_khi_sua_bang_gia(): void
    {
        $bangGia = $this->san1->bangGiaSans()->firstOrFail();

        $this->actingAs($this->owner1)
            ->put(route('quan-tri.bang-gia.update', [$this->coSo1, $this->san1, $bangGia]), [
                'loai_ngay' => $bangGia->loai_ngay,
                'loai_khach' => $bangGia->loai_khach,
                'gio_bat_dau' => substr($bangGia->gio_bat_dau, 0, 5),
                'gio_ket_thuc' => substr($bangGia->gio_ket_thuc, 0, 5),
                'gia_moi_gio' => 85000,
                'dang_hoat_dong' => 1,
            ])
            ->assertRedirect(route('quan-tri.bang-gia.index', [$this->coSo1, $this->san1]));

        $this->assertTrue(
            NhatKyKiemToan::where('hanh_dong', NhatKyKiemToan::BANG_GIA_SUA)
                ->where('doi_tuong_id', $bangGia->ma_gia)
                ->where('ma_nguoi_thuc_hien', $this->owner1->ma_nguoi_dung)
                ->exists()
        );
    }

    // =====================================================================
    // 0.3 Thông báo trong app & Chuông thông báo
    // =====================================================================

    public function test_khach_nhan_thong_bao_khi_xac_nhan_thanh_toan_va_doc_duoc_qua_trang(): void
    {
        $don = $this->taoDonMau();
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff1, 100000, XacNhanThanhToanService::TIEN_MAT);

        $this->assertSame(1, $this->khach->unreadNotifications()->count());
        $tb = $this->khach->unreadNotifications()->firstOrFail();

        // Xem trang có chuông thông báo 2 lần liên tiếp với file cache (kiểm chứng cả cache miss & cache hit)
        config()->set('cache.default', 'file');
        $this->actingAs($this->khach)->get(route('dat-san.index'))->assertOk()->assertSee($don->ma_don_code);
        $this->actingAs($this->khach)->get(route('dat-san.index'))->assertOk()->assertSee($don->ma_don_code);

        // Xem trang thông báo
        $this->actingAs($this->khach)
            ->get(route('thong-bao.index'))
            ->assertOk()
            ->assertSee($don->ma_don_code);

        // Bấm mở thông báo -> đánh dấu đã đọc + chuyển đúng trang chi tiết đơn
        $this->actingAs($this->khach)
            ->post(route('thong-bao.da-doc', $tb->id), ['mo' => 1])
            ->assertRedirect(route('don-cua-toi.show', $don, false));

        $this->assertSame(0, $this->khach->fresh()->unreadNotifications()->count());
    }

    public function test_khong_the_doc_thong_bao_cua_nguoi_khac_va_doc_tat_ca(): void
    {
        app(ThongBaoService::class)->gui($this->khach, 'Thông báo 1', 'Nội dung 1');
        app(ThongBaoService::class)->gui($this->khach, 'Thông báo 2', 'Nội dung 2');
        $tb = $this->khach->unreadNotifications()->firstOrFail();

        // Người khác cố đánh dấu thông báo của khách => 404
        $this->actingAs($this->staff1)
            ->post(route('thong-bao.da-doc', $tb->id))
            ->assertNotFound();

        // Khách đánh dấu đọc tất cả
        $this->actingAs($this->khach)
            ->post(route('thong-bao.doc-tat-ca'))
            ->assertRedirect();

        $this->assertSame(0, $this->khach->fresh()->unreadNotifications()->count());
    }

    // =====================================================================
    // 0.4 Quản lý nhân viên cơ bản
    // =====================================================================

    public function test_owner_tao_sua_khoa_va_dat_lai_mat_khau_nhan_vien_co_so_minh(): void
    {
        $sdt = sprintf('0988%06d', random_int(100000, 999999));

        // 1. Tạo nhân viên
        $this->actingAs($this->owner1)
            ->post(route('quan-tri.nhan-vien.store'), [
                'ho_ten' => 'Nhân Viên Mới Test',
                'so_dien_thoai' => $sdt,
                'email' => "nv{$sdt}@test.local",
                'ma_co_so' => $this->coSo1->ma_co_so,
                'mat_khau' => 'MatKhauBanDau1',
                'mat_khau_confirmation' => 'MatKhauBanDau1',
            ])
            ->assertRedirect(route('quan-tri.nhan-vien.index'));

        $nv = NguoiDung::where('so_dien_thoai', $sdt)->firstOrFail();
        $this->nguoiDungThem[] = $nv->ma_nguoi_dung;

        $this->assertTrue($nv->isStaff());
        $this->assertSame($this->coSo1->ma_co_so, $nv->ma_co_so);
        $this->assertSame('ACTIVE', $nv->trang_thai);

        // 2. Sửa thông tin
        $this->actingAs($this->owner1)
            ->put(route('quan-tri.nhan-vien.update', $nv), [
                'ho_ten' => 'Nhân Viên Đã Sửa',
                'so_dien_thoai' => $sdt,
                'email' => "nv{$sdt}@test.local",
                'ma_co_so' => $this->coSo1->ma_co_so,
            ])
            ->assertRedirect(route('quan-tri.nhan-vien.index'));

        $this->assertSame('Nhân Viên Đã Sửa', $nv->fresh()->ho_ten);

        // 3. Khóa tài khoản -> không đăng nhập được
        $this->actingAs($this->owner1)
            ->post(route('quan-tri.nhan-vien.doi-trang-thai', $nv))
            ->assertRedirect();
        $this->assertSame('LOCKED', $nv->fresh()->trang_thai);

        // 4. Mở khóa + đặt lại mật khẩu
        $this->actingAs($this->owner1)
            ->post(route('quan-tri.nhan-vien.doi-trang-thai', $nv))
            ->assertRedirect();
        $this->assertSame('ACTIVE', $nv->fresh()->trang_thai);

        $this->actingAs($this->owner1)
            ->post(route('quan-tri.nhan-vien.dat-lai-mat-khau', $nv), [
                'mat_khau_moi' => 'MatKhauMoi2026',
                'mat_khau_moi_confirmation' => 'MatKhauMoi2026',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('MatKhauMoi2026', $nv->fresh()->mat_khau_hash));

        // 5. Đảm bảo đã ghi nhật ký đủ 4 loại thao tác và không lộ mật khẩu gốc
        $nhatKys = NhatKyKiemToan::where('doi_tuong_id', $nv->ma_nguoi_dung)->get();
        $this->assertTrue($nhatKys->contains('hanh_dong', NhatKyKiemToan::NHAN_VIEN_THEM));
        $this->assertTrue($nhatKys->contains('hanh_dong', NhatKyKiemToan::NHAN_VIEN_SUA));
        $this->assertTrue($nhatKys->contains('hanh_dong', NhatKyKiemToan::NHAN_VIEN_DOI_TRANG_THAI));
        $this->assertTrue($nhatKys->contains('hanh_dong', NhatKyKiemToan::NHAN_VIEN_DAT_LAI_MAT_KHAU));
        $this->assertStringNotContainsString('MatKhauMoi2026', $nhatKys->toJson());
    }

    public function test_phan_quyen_quan_ly_nhan_vien(): void
    {
        // STAFF không được vào quản lý nhân viên
        $this->actingAs($this->staff1)
            ->get(route('quan-tri.nhan-vien.index'))
            ->assertForbidden();

        // OWNER 2 không được sửa / khóa nhân viên của OWNER 1
        $this->actingAs($this->owner2)
            ->get(route('quan-tri.nhan-vien.edit', $this->staff1))
            ->assertForbidden();

        $this->actingAs($this->owner2)
            ->post(route('quan-tri.nhan-vien.doi-trang-thai', $this->staff1))
            ->assertForbidden();

        // OWNER 2 không được tạo nhân viên cho cơ sở của OWNER 1
        $sdt = sprintf('0977%06d', random_int(100000, 999999));
        $this->actingAs($this->owner2)
            ->post(route('quan-tri.nhan-vien.store'), [
                'ho_ten' => 'Nhân Viên Trái Quyền',
                'so_dien_thoai' => $sdt,
                'ma_co_so' => $this->coSo1->ma_co_so,
                'mat_khau' => 'MatKhau1234',
                'mat_khau_confirmation' => 'MatKhau1234',
            ])
            ->assertForbidden();

        // ADMIN xem và sửa được nhân viên của mọi cơ sở
        $this->actingAs($this->admin)
            ->get(route('quan-tri.nhan-vien.edit', $this->staff1))
            ->assertOk();
    }
}

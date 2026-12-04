<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\Quyen;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use App\Services\NhatKyService;
use App\Services\SaoLuuService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Kiểm thử Giai đoạn 4 (Quản trị Hệ thống & Kiểm soát):
 *   10a. Ma trận phân quyền động (RBAC) — cập nhật có hiệu lực ngay, chỉ ADMIN được sửa.
 *   10b. Nhân sự đa chi nhánh (`nhan_vien_co_so`) & Vai trò Thu ngân (`CASHIER`).
 *   10c. Giao diện xem Nhật ký kiểm toán (Audit Log) phân phạm vi ADMIN / OWNER.
 *   10d. Sao lưu CSDL mã hóa AES-256 (chỉ ADMIN), giải mã kiểm chứng, chặn khôi phục thiếu xác nhận, xóa file.
 */
class GiaiDoan4HeThongTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    /** @var array<int, string> */
    private array $fileSaoLuuTam = [];

    protected function tearDown(): void
    {
        $thuMuc = storage_path('app/backups');
        foreach ($this->fileSaoLuuTam as $tenFile) {
            $duongDan = $thuMuc.DIRECTORY_SEPARATOR.$tenFile;
            if (is_file($duongDan)) {
                @unlink($duongDan);
            }
        }
        $this->fileSaoLuuTam = [];

        parent::tearDown();
    }

    public function test_ma_tran_phan_quyen_dong_co_hieu_luc_ngay_va_chi_admin_duoc_sua(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $coSo->ma_co_so]);
        $cashier = $this->taoNguoiDung(VaiTro::CASHIER, ['ma_co_so' => $coSo->ma_co_so]);

        // Chỉ ADMIN mới vào được trang ma trận phân quyền
        $this->actingAs($owner)->get(route('quan-tri.phan-quyen.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('quan-tri.phan-quyen.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('quan-tri.phan-quyen.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('quan-tri.phan-quyen.index'))->assertOk();

        // Mặc định CASHIER có quyền pos.ban_hang -> vào /quan-tri/pos được (200)
        $this->actingAs($cashier)->get(route('quan-tri.pos.index'))->assertOk();

        // ADMIN bỏ quyền pos.ban_hang khỏi CASHIER (giữ nguyên quyền của OWNER & STAFF)
        $vtOwner = VaiTro::with('quyens')->where('ma_code', VaiTro::OWNER)->firstOrFail();
        $vtStaff = VaiTro::with('quyens')->where('ma_code', VaiTro::STAFF)->firstOrFail();
        $vtCashier = VaiTro::with('quyens')->where('ma_code', VaiTro::CASHIER)->firstOrFail();
        $maQuyenPos = (int) Quyen::where('ma_code', 'pos.ban_hang')->value('ma_quyen');

        $quyenCashierConLai = $vtCashier->quyens
            ->pluck('ma_quyen')
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === $maQuyenPos)
            ->values()
            ->all();

        $this->actingAs($admin)->post(route('quan-tri.phan-quyen.cap-nhat'), [
            'quyen' => [
                $vtOwner->ma_vai_tro => $vtOwner->quyens->pluck('ma_quyen')->all(),
                $vtStaff->ma_vai_tro => $vtStaff->quyens->pluck('ma_quyen')->all(),
                $vtCashier->ma_vai_tro => $quyenCashierConLai,
            ],
        ])->assertRedirect(route('quan-tri.phan-quyen.index'));

        // Có hiệu lực ngay lập tức: CASHIER bị chặn 403 khi vào POS
        $this->actingAs($cashier->fresh())->get(route('quan-tri.pos.index'))->assertForbidden();

        // Cấp lại quyền pos.ban_hang cho CASHIER -> vào lại được ngay
        $this->actingAs($admin)->post(route('quan-tri.phan-quyen.cap-nhat'), [
            'quyen' => [
                $vtOwner->ma_vai_tro => $vtOwner->quyens->pluck('ma_quyen')->all(),
                $vtStaff->ma_vai_tro => $vtStaff->quyens->pluck('ma_quyen')->all(),
                $vtCashier->ma_vai_tro => array_merge($quyenCashierConLai, [$maQuyenPos]),
            ],
        ])->assertRedirect(route('quan-tri.phan-quyen.index'));

        $this->actingAs($cashier->fresh())->get(route('quan-tri.pos.index'))->assertOk();
        $this->assertTrue(
            NhatKyKiemToan::where('hanh_dong', NhatKyKiemToan::PHAN_QUYEN_CAP_NHAT)
                ->where('ma_nguoi_thuc_hien', $admin->ma_nguoi_dung)
                ->exists()
        );
    }

    public function test_nhan_su_da_chi_nhanh_va_vai_tro_thu_ngan_cashier(): void
    {
        $owner1 = $this->taoNguoiDung(VaiTro::OWNER);
        $owner2 = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo1 = $this->taoCoSo($owner1, ['ten_co_so' => 'Chi nhánh A']);
        $coSo2 = $this->taoCoSo($owner1, ['ten_co_so' => 'Chi nhánh B']);
        $coSoKhac = $this->taoCoSo($owner2, ['ten_co_so' => 'Chi nhánh đối thủ']);

        $san1 = $this->taoSan($coSo1);
        $san2 = $this->taoSan($coSo2);
        $sanKhac = $this->taoSan($coSoKhac);
        $this->taoBangGiaDayDu($san1);
        $this->taoBangGiaDayDu($san2);
        $this->taoBangGiaDayDu($sanKhac);

        $sdtThuNgan = '0988'.random_int(100000, 999999);
        $this->actingAs($owner1)->post(route('quan-tri.nhan-vien.store'), [
            'ho_ten' => 'Thu ngân Liên Chi Nhánh',
            'so_dien_thoai' => $sdtThuNgan,
            'email' => "thungan_{$sdtThuNgan}@test.local",
            'vai_tro_code' => VaiTro::CASHIER,
            'ma_co_sos' => [$coSo1->ma_co_so, $coSo2->ma_co_so],
            'mat_khau' => 'MatKhauMoi123',
            'mat_khau_confirmation' => 'MatKhauMoi123',
        ])->assertRedirect(route('quan-tri.nhan-vien.index'));

        /** @var NguoiDung $thuNgan */
        $thuNgan = NguoiDung::where('so_dien_thoai', $sdtThuNgan)->firstOrFail();
        $this->assertTrue($thuNgan->isCashier());
        $this->assertTrue($thuNgan->coQuyenTrenCoSo($coSo1));
        $this->assertTrue($thuNgan->coQuyenTrenCoSo($coSo2));
        $this->assertFalse($thuNgan->coQuyenTrenCoSo($coSoKhac));

        // Tạo đơn ở cả 3 cơ sở để kiểm chứng phạm vi nhìn thấy của Thu ngân đa chi nhánh
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $ngay = now()->addDays(4)->next(Carbon::THURSDAY)->toDateString();
        $datSan = app(DatSanService::class);
        $don1 = $datSan->taoDonGiuCho($khach, [new KhungGioDat($san1->ma_san, $ngay, '16:00', '17:00')]);
        $don2 = $datSan->taoDonGiuCho($khach, [new KhungGioDat($san2->ma_san, $ngay, '17:00', '18:00')]);
        $donKhac = $datSan->taoDonGiuCho($khach, [new KhungGioDat($sanKhac->ma_san, $ngay, '18:00', '19:00')]);

        // Thu ngân truy cập được POS, Ca tiền mặt, Đơn đặt sân (thấy cả 2 chi nhánh, không thấy chi nhánh đối thủ)
        $this->actingAs($thuNgan)->get(route('quan-tri.pos.index'))->assertOk();
        $this->actingAs($thuNgan)->get(route('quan-tri.ca-thu-ngan.index'))->assertOk();
        $this->actingAs($thuNgan)->get(route('quan-tri.don-dat-san.index'))
            ->assertOk()
            ->assertSee($don1->ma_don_code)
            ->assertSee($don2->ma_don_code)
            ->assertDontSee($donKhac->ma_don_code);

        // Thu ngân bị chặn khỏi Báo cáo doanh thu, Quản lý nhân viên, Nhật ký & Sao lưu
        $this->actingAs($thuNgan)->get(route('quan-tri.bao-cao-doanh-thu.index'))->assertForbidden();
        $this->actingAs($thuNgan)->get(route('quan-tri.nhan-vien.index'))->assertForbidden();
        $this->actingAs($thuNgan)->get(route('quan-tri.nhat-ky.index'))->assertForbidden();
        $this->actingAs($thuNgan)->get(route('quan-tri.sao-luu.index'))->assertForbidden();
    }

    public function test_xem_nhat_ky_kiem_toan_phan_pham_vi_admin_va_owner(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $owner1 = $this->taoNguoiDung(VaiTro::OWNER);
        $owner2 = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo1 = $this->taoCoSo($owner1);
        $coSo2 = $this->taoCoSo($owner2);
        $staff1 = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $coSo1->ma_co_so]);

        $token1 = 'AUDIT_CS1_'.$this->duyNhat();
        $token2 = 'AUDIT_CS2_'.$this->duyNhat();

        $nhatKy = app(NhatKyService::class);
        $nhatKy->ghi('TEST_ACTION', 'don_dat_san', 1, "Sự kiện nội bộ {$token1}", $owner1, (int) $coSo1->ma_co_so);
        $nhatKy->ghi('TEST_ACTION', 'don_dat_san', 2, "Sự kiện nội bộ {$token2}", $owner2, (int) $coSo2->ma_co_so);

        // ADMIN xem được cả 2 cơ sở
        $this->actingAs($admin)->get(route('quan-tri.nhat-ky.index'))
            ->assertOk()
            ->assertSee($token1)
            ->assertSee($token2);

        // OWNER 1 chỉ xem được nhật ký cơ sở mình
        $this->actingAs($owner1)->get(route('quan-tri.nhat-ky.index'))
            ->assertOk()
            ->assertSee($token1)
            ->assertDontSee($token2);

        // STAFF không có quyền nhat_ky.xem -> 403
        $this->actingAs($staff1)->get(route('quan-tri.nhat-ky.index'))->assertForbidden();
    }

    public function test_sao_luu_csdl_ma_hoa_aes256_va_khoa_an_toan_khoi_phuc(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $coSo->ma_co_so]);

        // Chỉ ADMIN mới vào được sao lưu CSDL
        $this->actingAs($owner)->get(route('quan-tri.sao-luu.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('quan-tri.sao-luu.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('quan-tri.sao-luu.index'))->assertOk();

        // Tạo bản sao lưu mã hóa AES-256
        $service = app(SaoLuuService::class);
        $ketQua = $service->taoBanSaoLuu($admin, 'test_gd4');
        $tenFile = $ketQua['ten_file'];
        $this->fileSaoLuuTam[] = $tenFile;

        $this->assertFileExists($ketQua['duong_dan']);
        $this->assertStringEndsWith('.sql.gz.enc', $tenFile);

        // Nội dung file lưu trên ổ cứng đã mã hóa (không lộ SQL rõ)
        $noiDungMaHoa = file_get_contents($ketQua['duong_dan']);
        $this->assertIsString($noiDungMaHoa);
        $this->assertStringNotContainsString('CREATE TABLE', $noiDungMaHoa);
        $this->assertStringNotContainsString('don_dat_san', $noiDungMaHoa);

        // Giải mã kiểm chứng phục hồi đúng SQL chứa schema bảng
        $sqlGiaiMa = $service->giaiMaSql($tenFile);
        $this->assertStringContainsString('don_dat_san', $sqlGiaiMa);

        // Tải về thành công cho ADMIN
        $this->actingAs($admin)->get(route('quan-tri.sao-luu.tai-ve', $tenFile))->assertOk();

        // Lớp bảo vệ khôi phục: sai mật khẩu admin bị chặn
        $this->actingAs($admin)->post(route('quan-tri.sao-luu.khoi-phuc', $tenFile), [
            'mat_khau_admin' => 'SaiMatKhau999',
            'chuoi_xac_nhan' => 'KHOI PHUC',
        ])->assertRedirect()->assertSessionHas('loi');

        // Lớp bảo vệ khôi phục: đúng mật khẩu nhưng sai chuỗi xác nhận bị chặn
        $this->actingAs($admin)->post(route('quan-tri.sao-luu.khoi-phuc', $tenFile), [
            'mat_khau_admin' => 'MatKhauTest123',
            'chuoi_xac_nhan' => 'DONG Y',
        ])->assertRedirect()->assertSessionHas('loi');

        // Xóa tệp sao lưu qua controller
        $this->actingAs($admin)->delete(route('quan-tri.sao-luu.xoa', $tenFile))
            ->assertRedirect()
            ->assertSessionHas('thanh_cong');
        $this->assertFileDoesNotExist($ketQua['duong_dan']);
    }
}

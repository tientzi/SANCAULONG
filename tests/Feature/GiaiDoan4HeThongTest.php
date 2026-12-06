<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\Quyen;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Kiểm thử Ma trận phân quyền động (RBAC) & Nhân sự đa chi nhánh.
 */
class GiaiDoan4HeThongTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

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

        // Mặc định CASHIER có quyền don.xem -> vào /quan-tri/don-dat-san được (200)
        $this->actingAs($cashier)->get(route('quan-tri.don-dat-san.index'))->assertOk();

        // ADMIN bỏ quyền don.xem khỏi CASHIER (giữ nguyên quyền của OWNER & STAFF)
        $vtOwner = VaiTro::with('quyens')->where('ma_code', VaiTro::OWNER)->firstOrFail();
        $vtStaff = VaiTro::with('quyens')->where('ma_code', VaiTro::STAFF)->firstOrFail();
        $vtCashier = VaiTro::with('quyens')->where('ma_code', VaiTro::CASHIER)->firstOrFail();
        $maQuyenDonXem = (int) Quyen::where('ma_code', 'don.xem')->value('ma_quyen');

        $quyenCashierConLai = $vtCashier->quyens
            ->pluck('ma_quyen')
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === $maQuyenDonXem)
            ->values()
            ->all();

        $this->actingAs($admin)->post(route('quan-tri.phan-quyen.cap-nhat'), [
            'quyen' => [
                $vtOwner->ma_vai_tro => $vtOwner->quyens->pluck('ma_quyen')->all(),
                $vtStaff->ma_vai_tro => $vtStaff->quyens->pluck('ma_quyen')->all(),
                $vtCashier->ma_vai_tro => $quyenCashierConLai,
            ],
        ])->assertRedirect(route('quan-tri.phan-quyen.index'));

        // Có hiệu lực ngay lập tức: CASHIER bị chặn 403 khi vào Đơn đặt sân
        $this->actingAs($cashier->fresh())->get(route('quan-tri.don-dat-san.index'))->assertForbidden();

        // Cấp lại quyền don.xem cho CASHIER -> vào lại được ngay
        $this->actingAs($admin)->post(route('quan-tri.phan-quyen.cap-nhat'), [
            'quyen' => [
                $vtOwner->ma_vai_tro => $vtOwner->quyens->pluck('ma_quyen')->all(),
                $vtStaff->ma_vai_tro => $vtStaff->quyens->pluck('ma_quyen')->all(),
                $vtCashier->ma_vai_tro => array_merge($quyenCashierConLai, [$maQuyenDonXem]),
            ],
        ])->assertRedirect(route('quan-tri.phan-quyen.index'));

        $this->actingAs($cashier->fresh())->get(route('quan-tri.don-dat-san.index'))->assertOk();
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

        // Thu ngân truy cập được Đơn đặt sân (thấy cả 2 chi nhánh, không thấy chi nhánh đối thủ)
        $this->actingAs($thuNgan)->get(route('quan-tri.don-dat-san.index'))
            ->assertOk()
            ->assertSee($don1->ma_don_code)
            ->assertSee($don2->ma_don_code)
            ->assertDontSee($donKhac->ma_don_code);

        // Thu ngân bị chặn khỏi Báo cáo doanh thu & Quản lý nhân viên
        $this->actingAs($thuNgan)->get(route('quan-tri.bao-cao-doanh-thu.index'))->assertForbidden();
        $this->actingAs($thuNgan)->get(route('quan-tri.nhan-vien.index'))->assertForbidden();
    }
}

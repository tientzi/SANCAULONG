<?php

namespace Tests\Feature\DatSan;

use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use Carbon\Carbon;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Hủy đơn qua trang web. Không dùng DatabaseTransactions vì sp_huy_don_dat_san tự COMMIT.
 */
class HuyDonQuaTrangTest extends TestCase
{
    use TaoDuLieuTest;

    private NguoiDung $staff;

    private NguoiDung $khach;

    private CoSoSan $coSo;

    private San $san;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coSo = $this->taoCoSo($this->taoNguoiDung(VaiTro::OWNER));
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->moCa($this->staff, $this->coSo);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san);
    }

    protected function tearDown(): void
    {
        $this->donDepDuLieuDaTao();

        parent::tearDown();
    }

    private function datDon(): DonDatSan
    {
        $ngay = now()->addDays(2)->next(Carbon::WEDNESDAY)->toDateString();

        return app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san->ma_san, $ngay, '16:00', '17:00')]);
    }

    public function test_khach_tu_huy_don_qua_trang(): void
    {
        $don = $this->datDon();

        $this->actingAs($this->khach)
            ->post(route('don-cua-toi.huy', $don), ['ly_do_huy' => 'Đổi lịch'])
            ->assertRedirect(route('don-cua-toi.show', $don))
            ->assertSessionHas('thanh_cong');

        $this->assertSame('DA_HUY', $don->fresh()->trang_thai);
    }

    public function test_nhan_vien_huy_don_da_coc_tien_coc_van_hien_va_thanh_tien_phai_hoan(): void
    {
        $don = $this->datDon();
        $this->actingAs($this->staff)->post(route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don), ['so_tien' => '50000', 'phuong_thuc' => 'TIEN_MAT']);

        $this->actingAs($this->staff)
            ->post(route('quan-tri.don-dat-san.huy', $don), ['ly_do_huy' => 'Khách báo bận'])
            ->assertSessionHas('thanh_cong');

        $this->assertSame('DA_HUY', $don->fresh()->trang_thai);
        $this->assertSame(50000.0, $don->fresh()->soTienDaTra());
        $this->assertSame(50000.0, $don->fresh()->soTienPhaiHoan());

        $this->actingAs($this->staff)->get(route('quan-tri.don-dat-san.show', $don))
            ->assertOk()
            ->assertSee('50.000 đ')
            ->assertSee('Hoàn tiền cho khách')
            ->assertSee('Khách báo bận');
    }

    public function test_huy_khong_co_ly_do_bi_tu_choi(): void
    {
        $don = $this->datDon();

        $this->actingAs($this->khach)->post(route('don-cua-toi.huy', $don), ['ly_do_huy' => ''])->assertSessionHasErrors('ly_do_huy');
        $this->assertSame('GIU_CHO', $don->fresh()->trang_thai);
    }
}

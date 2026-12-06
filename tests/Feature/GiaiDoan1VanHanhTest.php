<?php

namespace Tests\Feature;

use App\Exceptions\DatSan\ThanhToanKhongHopLeException;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\DichVuDonService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\TrangThaiDonService;
use App\Services\DatSan\XacNhanThanhToanService;
use Carbon\Carbon;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Kiểm thử dịch vụ đi kèm sân: CRUD, chọn lúc đặt với 2 chế độ cọc, không áp giảm giá sân, thêm phát sinh lúc đang chơi.
 */
class GiaiDoan1VanHanhTest extends TestCase
{
    use TaoDuLieuTest;

    private NguoiDung $owner1;

    private NguoiDung $staff1;

    private NguoiDung $khach;

    private CoSoSan $coSo1;

    private San $san1;

    private string $ngayThuTu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner1 = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo1 = $this->taoCoSo($this->owner1);
        $this->staff1 = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo1->ma_co_so]);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        $this->san1 = $this->taoSan($this->coSo1);
        $this->taoBangGiaDayDu($this->san1);

        $this->ngayThuTu = now()->addDays(3)->next(Carbon::WEDNESDAY)->toDateString();
    }

    protected function tearDown(): void
    {
        $this->donDepDuLieuDaTao();

        parent::tearDown();
    }

    public function test_crud_dich_vu_va_dat_san_kem_dich_vu_hai_che_do_coc_va_phat_sinh(): void
    {
        // STAFF không được tạo dịch vụ
        $this->actingAs($this->staff1)
            ->post(route('quan-tri.dich-vu.store'), [
                'ma_co_so' => $this->coSo1->ma_co_so,
                'ten_dich_vu' => 'Thuê vợt',
                'don_vi' => 'cây',
                'don_gia' => 30000,
                'cach_tinh' => DichVu::CACH_TINH_THEO_LAN,
            ])
            ->assertForbidden();

        // OWNER tạo dịch vụ
        $this->actingAs($this->owner1)
            ->post(route('quan-tri.dich-vu.store'), [
                'ma_co_so' => $this->coSo1->ma_co_so,
                'ten_dich_vu' => 'Thuê vợt cầu lông',
                'don_vi' => 'cây',
                'don_gia' => 30000,
                'cach_tinh' => DichVu::CACH_TINH_THEO_LAN,
            ])
            ->assertRedirect(route('quan-tri.dich-vu.index'));

        $dv = DichVu::where('ma_co_so', $this->coSo1->ma_co_so)->firstOrFail();

        // Khuyến mãi giảm 10% CHỈ áp lên tiền sân (100k -> giảm 10k = 90k), KHÔNG giảm trên 60k dịch vụ
        $km = $this->taoKhuyenMai($this->coSo1, ['loai_giam' => 'PHAN_TRAM', 'gia_tri_giam' => 10, 'giam_toi_da' => 50000]);

        // Đặt đơn với chế độ GOM_VOI_COC: 2 cây vợt = 60.000đ
        $don = app(DatSanService::class)->taoDonGiuCho(
            $this->khach,
            [new KhungGioDat($this->san1->ma_san, $this->ngayThuTu, '16:00', '17:00')],
            $km->ma_code,
            null,
            DatSanService::GIU_CHO_15_PHUT,
            null,
            [$dv->ma_dich_vu => 2],
            DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC,
        );

        $this->assertSame(100000.0, (float) $don->tien_san);
        $this->assertSame(10000.0, (float) $don->tien_giam);
        $this->assertSame(60000.0, (float) $don->tien_dich_vu);
        $this->assertSame(150000.0, (float) $don->tong_thanh_toan);
        // Cọc tối thiểu = 50% của 90k sân (45k) + 100% dịch vụ (60k) = 105.000đ
        $this->assertSame(105000.0, XacNhanThanhToanService::tienCocToiThieu($don));

        $xacNhan = app(XacNhanThanhToanService::class);
        try {
            $xacNhan->xacNhan($don, $this->staff1, 45000, XacNhanThanhToanService::TIEN_MAT);
            $this->fail('Chế độ GOM_VOI_COC phải yêu cầu đóng ít nhất 105.000đ.');
        } catch (ThanhToanKhongHopLeException) {
            $this->assertTrue(true);
        }

        $xacNhan->xacNhan($don, $this->staff1, 105000, XacNhanThanhToanService::TIEN_MAT);

        // Chuyển sang ngày chơi -> nhận sân -> thêm dịch vụ phát sinh khi đang chơi (DA_NHAN_SAN)
        Carbon::setTestNow(Carbon::parse($this->ngayThuTu.' 15:50:00'));
        try {
            app(TrangThaiDonService::class)->nhanSan($don->fresh(), $this->staff1);
            $dongPhatSinh = app(DichVuDonService::class)->themPhatSinh($don->fresh(), $dv, 1, $this->staff1, 'Khách mượn thêm');

            $don->refresh();
            $this->assertSame('DA_NHAN_SAN', $don->trang_thai);
            $this->assertSame(90000.0, (float) $don->tien_dich_vu);
            $this->assertSame(180000.0, (float) $don->tong_thanh_toan);
            $this->assertSame(75000.0, $don->soTienConLai());

            // Gỡ dịch vụ phát sinh -> tổng giảm lại 150.000đ
            app(DichVuDonService::class)->goDichVu($don, $dongPhatSinh, $this->staff1);
            $this->assertSame(150000.0, (float) $don->fresh()->tong_thanh_toan);
        } finally {
            Carbon::setTestNow();
        }
    }
}

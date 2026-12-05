<?php

namespace Tests\Feature;

use App\Exceptions\DatSan\DoiLichKhongHopLeException;
use App\Exceptions\DatSan\SanDaBiDatException;
use App\Exceptions\DatSan\ThanhToanKhongHopLeException;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Models\LichSuDoiLich;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\DichVuDonService;
use App\Services\DatSan\DoiLichService;
use App\Services\DatSan\HoanTienService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\QrCheckInService;
use App\Services\DatSan\TrangThaiDonService;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\DoanhThuService;
use Carbon\Carbon;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Kiểm thử Giai đoạn 1:
 *   1. Đổi sân / Đổi giờ (Reschedule) — xem trước, đổi nhiều lần, giữ/bỏ KM, hoàn tiền dư, quy tắc 4 giờ & cùng cơ sở.
 *   2. Dịch vụ đi kèm sân — CRUD, chọn lúc đặt với 2 chế độ cọc, không áp giảm giá sân, thêm phát sinh lúc đang chơi.
 *   3. QR Check-in tại quầy & Xuất Hóa đơn PDF / Báo cáo PDF, XLSX, CSV.
 */
class GiaiDoan1VanHanhTest extends TestCase
{
    use TaoDuLieuTest;

    private NguoiDung $owner1;

    private NguoiDung $owner2;

    private NguoiDung $staff1;

    private NguoiDung $staff2;

    private NguoiDung $khach;

    private NguoiDung $khachKhac;

    private CoSoSan $coSo1;

    private CoSoSan $coSo2;

    private San $san1;

    private San $san2;

    private San $sanCoSo2;

    private string $ngayThuTu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner1 = $this->taoNguoiDung(VaiTro::OWNER);
        $this->owner2 = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo1 = $this->taoCoSo($this->owner1);
        $this->coSo2 = $this->taoCoSo($this->owner2);
        $this->staff1 = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo1->ma_co_so]);
        $this->staff2 = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo2->ma_co_so]);
        $this->moCa($this->staff1, $this->coSo1);
        $this->moCa($this->owner1, $this->coSo1);
        $this->moCa($this->staff2, $this->coSo2);
        $this->moCa($this->owner2, $this->coSo2);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->khachKhac = $this->taoNguoiDung(VaiTro::CUSTOMER);

        $this->san1 = $this->taoSan($this->coSo1);
        $this->san2 = $this->taoSan($this->coSo1);
        $this->sanCoSo2 = $this->taoSan($this->coSo2);
        $this->taoBangGiaDayDu($this->san1); // 05:00-16:00 = 60k, 16:00-22:00 = 100k
        $this->taoBangGiaDayDu($this->san2);
        $this->taoBangGiaDayDu($this->sanCoSo2);

        $this->ngayThuTu = now()->addDays(3)->next(Carbon::WEDNESDAY)->toDateString();
    }

    protected function tearDown(): void
    {
        $this->donDepDuLieuDaTao();

        parent::tearDown();
    }

    // =====================================================================
    // Mục 1: Đổi sân / Đổi giờ (Reschedule)
    // =====================================================================

    public function test_doi_lich_nhieu_lan_tinh_lai_gia_va_hoan_tien_du(): void
    {
        // Đặt 16:00-17:00 = 100.000đ, thanh toán đủ 100.000đ
        $don = app(DatSanService::class)->taoDonGiuCho(
            $this->khach,
            [new KhungGioDat($this->san1->ma_san, $this->ngayThuTu, '16:00', '17:00')],
        );
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff1, 100000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-100K');
        $ct = $don->chiTietDatSans->first();

        $doiLich = app(DoiLichService::class);

        // Lần 1: xem trước & đổi sang giờ thường 10:00-11:00 ở Sân 2 = 60.000đ (rẻ hơn 40.000đ)
        $xemTruoc = $doiLich->xemTruoc($don->fresh(), $ct, $this->san2->ma_san, $this->ngayThuTu, '10:00', '11:00', $this->khach);
        $this->assertSame(60000.0, $xemTruoc['tongMoi']);
        $this->assertSame(-40000.0, $xemTruoc['chenhLechTong']);
        $this->assertSame(40000.0, $xemTruoc['tienTraDuMoi']);

        $doiLich->doiLich($don->fresh(), $ct, $this->san2->ma_san, $this->ngayThuTu, '10:00', '11:00', $this->khach, 'Đổi sang buổi sáng');
        $don->refresh();

        $this->assertSame(60000.0, (float) $don->tong_thanh_toan);
        $this->assertTrue($don->coTienTraDu());
        $this->assertSame(40000.0, $don->soTienPhaiHoan());

        // Hoàn phần tiền trả dư 40.000đ trên đơn đang hoạt động
        app(HoanTienService::class)->hoan($don, $this->staff1, 40000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-HOAN-40K', 'VCB KHACH');
        $don->refresh();
        $this->assertSame(0.0, $don->soTienPhaiHoan());
        $this->assertSame(60000.0, app(DoanhThuService::class)->tongDaThu(now()->subDay(), now()->addDay(), $this->coSo1->ma_co_so));

        // Lần 2 (không giới hạn số lần): đổi sang 17:00-18:00 = 100.000đ -> khách còn phải trả thêm 40.000đ
        $doiLich->doiLich($don, $ct->fresh(), $this->san1->ma_san, $this->ngayThuTu, '17:00', '18:00', $this->khach);
        $don->refresh();

        $this->assertSame(100000.0, (float) $don->tong_thanh_toan);
        $this->assertSame(40000.0, $don->soTienConLai());
        $this->assertSame(2, LichSuDoiLich::where('ma_don_dat', $don->ma_don_dat)->count());
        $this->assertSame(2, NhatKyKiemToan::where('hanh_dong', NhatKyKiemToan::DON_DOI_LICH)->where('doi_tuong_id', $don->ma_don_dat)->count());
    }

    public function test_doi_lich_go_ma_khuyen_mai_neu_khong_con_du_dieu_kien(): void
    {
        $km = $this->taoKhuyenMai($this->coSo1, [
            'loai_giam' => 'SO_TIEN',
            'gia_tri_giam' => 20000,
            'don_hang_toi_thieu' => 100000,
            'so_luong_toi_da' => 5,
        ]);

        // Đặt 16:00-17:00 = 100.000đ -> dùng được mã giảm 20.000đ
        $don = app(DatSanService::class)->taoDonGiuCho(
            $this->khach,
            [new KhungGioDat($this->san1->ma_san, $this->ngayThuTu, '16:00', '17:00')],
            $km->ma_code,
        );
        $this->assertSame(1, $km->fresh()->so_luong_da_dung);

        // Đổi sang 10:00-11:00 = 60.000đ (< 100.000đ tối thiểu) -> gỡ mã & trả lượt
        $ketQua = app(DoiLichService::class)->doiLich($don, $don->chiTietDatSans->first(), $this->san1->ma_san, $this->ngayThuTu, '10:00', '11:00', $this->khach);
        $this->assertTrue($ketQua['boKhuyenMai']);
        $this->assertNull($don->fresh()->ma_khuyen_mai);
        $this->assertSame(0.0, (float) $don->fresh()->tien_giam);
        $this->assertSame(60000.0, (float) $don->fresh()->tong_thanh_toan);
        $this->assertSame(0, $km->fresh()->so_luong_da_dung);
    }

    public function test_doi_lich_chan_khac_co_so_trung_gio_va_duoi_4_tieng(): void
    {
        // Đơn khác đang giữ 14:00-15:00 trên sân 2
        app(DatSanService::class)->taoDonGiuCho($this->khachKhac, [new KhungGioDat($this->san2->ma_san, $this->ngayThuTu, '14:00', '15:00')]);

        $don = app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san1->ma_san, $this->ngayThuTu, '16:00', '17:00')]);
        $ct = $don->chiTietDatSans->first();
        $doiLich = app(DoiLichService::class);

        // 1. Khác cơ sở -> chặn
        try {
            $doiLich->doiLich($don, $ct, $this->sanCoSo2->ma_san, $this->ngayThuTu, '16:00', '17:00', $this->khach);
            $this->fail('Phải chặn khi đổi sang sân khác cơ sở.');
        } catch (DoiLichKhongHopLeException $e) {
            $this->assertStringContainsString('cùng một cơ sở', $e->getMessage());
        }

        // 2. Trùng giờ -> chặn
        try {
            $doiLich->doiLich($don, $ct, $this->san2->ma_san, $this->ngayThuTu, '14:00', '15:00', $this->khach);
            $this->fail('Phải chặn khi trùng giờ.');
        } catch (SanDaBiDatException) {
            $this->assertTrue(true);
        }

        // 3. Đơn đã thanh toán còn dưới 4 tiếng -> khách không tự đổi được, nhân viên vẫn đổi được
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff1, 50000, XacNhanThanhToanService::TIEN_MAT);
        Carbon::setTestNow(Carbon::parse($this->ngayThuTu.' 13:30:00')); // còn 2.5 tiếng (< 4 tiếng)

        try {
            try {
                $doiLich->doiLich($don->fresh(), $ct->fresh(), $this->san2->ma_san, $this->ngayThuTu, '18:00', '19:00', $this->khach);
                $this->fail('Khách không được tự đổi đơn đã trả tiền khi còn < 4 tiếng.');
            } catch (DoiLichKhongHopLeException $e) {
                $this->assertStringContainsString('4 tiếng', $e->getMessage());
            }

            // Nhân viên vẫn đổi được cho khách
            $doiLich->doiLich($don->fresh(), $ct->fresh(), $this->san2->ma_san, $this->ngayThuTu, '18:00', '19:00', $this->staff1);
            $this->assertSame($this->san2->ma_san, $ct->fresh()->ma_san);
        } finally {
            Carbon::setTestNow();
        }
    }

    // =====================================================================
    // Mục 2: Dịch vụ đi kèm sân
    // =====================================================================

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
        $this->assertSame(10000.0, (float) $don->tien_giam); // 10% của 100k sân (không giảm 60k DV)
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

    // =====================================================================
    // Mục 3: QR Check-in & Xuất Hóa đơn PDF / Báo cáo PDF, XLSX, CSV
    // =====================================================================

    public function test_qr_check_in_ky_so_va_nhan_san_tai_quay(): void
    {
        $don = app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san1->ma_san, $this->ngayThuTu, '16:00', '17:00')]);
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff1, 100000, XacNhanThanhToanService::TIEN_MAT);

        $qrService = app(QrCheckInService::class);
        $dataUri = $qrService->taoAnhQrDataUri($don);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $dataUri);

        // Trang khách hiển thị QR Check-in
        $this->actingAs($this->khach)
            ->get(route('don-cua-toi.show', $don))
            ->assertOk()
            ->assertSee('Mã QR Check-in nhận sân');

        // Link QR hợp lệ mở màn hình check-in cho staff cơ sở 1
        $signedUrl = $qrService->urlCheckIn($don);
        $this->actingAs($this->staff1)
            ->get($signedUrl)
            ->assertOk()
            ->assertSee($don->ma_don_code);

        // Link bị giả mạo chữ ký -> 403
        $this->actingAs($this->staff1)
            ->get(route('quan-tri.check-in.quet', ['don' => $don->ma_don_dat, 'signature' => 'invalid']))
            ->assertForbidden();

        // Staff cơ sở khác -> 403
        $this->actingAs($this->staff2)
            ->get($signedUrl)
            ->assertForbidden();

        // Check-in vào đúng ngày chơi -> DA_NHAN_SAN
        Carbon::setTestNow(Carbon::parse($this->ngayThuTu.' 15:55:00'));
        try {
            $this->actingAs($this->staff1)
                ->post(route('quan-tri.check-in.xac-nhan', $don))
                ->assertRedirect(route('quan-tri.don-dat-san.show', $don));

            $this->assertSame('DA_NHAN_SAN', $don->fresh()->trang_thai);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_xuat_hoa_don_pdf_va_xuat_bao_cao_pdf_xlsx_csv(): void
    {
        $don = app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san1->ma_san, $this->ngayThuTu, '16:00', '17:00')]);
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff1, 100000, XacNhanThanhToanService::TIEN_MAT);

        // Khách tải hóa đơn PDF của mình
        $resKhach = $this->actingAs($this->khach)->get(route('don-cua-toi.hoa-don-pdf', $don));
        $resKhach->assertOk();
        $this->assertSame('application/pdf', $resKhach->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $resKhach->getContent());

        // Khách khác không tải được -> 404
        $this->actingAs($this->khachKhac)->get(route('don-cua-toi.hoa-don-pdf', $don))->assertNotFound();

        // Quản trị tải hóa đơn PDF
        $resQt = $this->actingAs($this->staff1)->get(route('quan-tri.don-dat-san.hoa-don-pdf', $don));
        $resQt->assertOk();
        $this->assertStringStartsWith('%PDF-', $resQt->getContent());

        // Xuất báo cáo doanh thu: PDF, XLSX, CSV cho OWNER; STAFF bị chặn 403
        $params = ['tu_ngay' => now()->subDay()->toDateString(), 'den_ngay' => now()->addDay()->toDateString(), 'ma_co_so' => $this->coSo1->ma_co_so];

        $this->actingAs($this->staff1)->get(route('quan-tri.bao-cao-doanh-thu.xuat', ['dinhDang' => 'pdf'] + $params))->assertForbidden();

        $pdf = $this->actingAs($this->owner1)->get(route('quan-tri.bao-cao-doanh-thu.xuat', ['dinhDang' => 'pdf'] + $params));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $xlsx = $this->actingAs($this->owner1)->get(route('quan-tri.bao-cao-doanh-thu.xuat', ['dinhDang' => 'xlsx'] + $params));
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $xlsx->headers->get('Content-Type'));
        $this->assertSame('PK', substr($xlsx->getContent(), 0, 2)); // chữ ký file ZIP/XLSX chuẩn

        $csv = $this->actingAs($this->owner1)->get(route('quan-tri.bao-cao-doanh-thu.xuat', ['dinhDang' => 'csv'] + $params));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv->getContent()); // UTF-8 BOM
        $this->assertStringContainsString('100000', $csv->getContent());
    }
}

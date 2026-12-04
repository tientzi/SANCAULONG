<?php

namespace Tests\Feature;

use App\Exceptions\DatSan\KhuyenMaiKhongHopLeException;
use App\Models\CoSoSan;
use App\Models\DanhGia;
use App\Models\NguoiDung;
use App\Models\PhanThuong;
use App\Models\San;
use App\Models\SanPham;
use App\Models\VaiTro;
use App\Services\ChamSoc\DanhGiaVaHoTroService;
use App\Services\ChamSoc\DanhSachChoService;
use App\Services\ChamSoc\NhacLichService;
use App\Services\ChamSoc\TichDiemService;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\TrangThaiDonService;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\Kho\PosService;
use Carbon\Carbon;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Kiểm thử Giai đoạn 3:
 *   7. Danh sách chờ (Waitlist) & Thông báo nhắc lịch (trước 30 phút + nhắc chốt hóa đơn khi hết giờ).
 *   8. Tích điểm (đơn sân HOAN_THANH + POS lẻ), tự thăng hạng, đổi voucher cá nhân & chống người khác dùng ké.
 *   9. Đánh giá sân (sau HOAN_THANH + phản hồi) & Phiếu hỗ trợ khách hàng.
 */
class GiaiDoan3ChamSocTest extends TestCase
{
    use TaoDuLieuTest;

    private NguoiDung $owner;

    private NguoiDung $staff;

    private NguoiDung $khach1;

    private NguoiDung $khach2;

    private CoSoSan $coSo;

    private San $san;

    private string $ngay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->owner);
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->khach1 = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->khach2 = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san);
        $this->ngay = now()->addDays(3)->next(Carbon::WEDNESDAY)->toDateString();
    }

    protected function tearDown(): void
    {
        $this->donDepDuLieuDaTao();

        parent::tearDown();
    }

    public function test_danh_sach_cho_gui_thong_bao_khi_san_trong_va_nhac_lich_30_phut_va_chot_don(): void
    {
        // Khách 1 đặt 16:00-17:00 -> sân bận
        $don = app(DatSanService::class)->taoDonGiuCho($this->khach1, [new KhungGioDat($this->san->ma_san, $this->ngay, '16:00', '17:00')]);
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT);

        // Khách 2 đăng ký danh sách chờ đúng khung giờ đó
        $waitlist = app(DanhSachChoService::class);
        $cho = $waitlist->dangKy($this->khach2, $this->coSo, $this->san, $this->ngay, '16:00', '17:00');

        // Chưa trống => không báo
        $kq1 = $waitlist->kiemTraVaThongBao();
        $this->assertSame(0, $kq1['daBao']);
        $this->assertSame('DANG_CHO', $cho->fresh()->trang_thai);

        // Khách 1 hủy đơn => sân trống => báo ngay cho Khách 2 (chỉ báo, không tự đặt)
        app(HuyDonService::class)->huy($don->fresh(), $this->khach1, 'Bận việc');
        $kq2 = $waitlist->kiemTraVaThongBao();
        $this->assertSame(1, $kq2['daBao']);
        $this->assertSame('DA_BAO', $cho->fresh()->trang_thai);
        $this->assertSame(1, $this->khach2->unreadNotifications()->count());

        // Test nhắc lịch trước 30 phút & nhắc chốt hóa đơn khi hết giờ
        $don2 = app(DatSanService::class)->taoDonGiuCho($this->khach2, [new KhungGioDat($this->san->ma_san, $this->ngay, '18:00', '19:00')]);
        app(XacNhanThanhToanService::class)->xacNhan($don2, $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT);
        $this->khach2->unreadNotifications()->update(['read_at' => now()]);

        Carbon::setTestNow(Carbon::parse($this->ngay.' 17:40:00')); // còn 20 phút trước giờ chơi
        try {
            $nhac1 = app(NhacLichService::class)->chayDinhKy();
            $this->assertSame(1, $nhac1['nhacTruocGio']);
            $this->assertSame(1, $this->khach2->fresh()->unreadNotifications()->count());

            // Check-in rồi đến 19:05 (hết giờ chơi) => nhắc nhân viên chốt hóa đơn
            app(TrangThaiDonService::class)->nhanSan($don2->fresh(), $this->staff);
            Carbon::setTestNow(Carbon::parse($this->ngay.' 19:05:00'));

            $nhac2 = app(NhacLichService::class)->chayDinhKy();
            $this->assertSame(1, $nhac2['nhacChot']);
            $this->assertGreaterThanOrEqual(1, $this->staff->fresh()->unreadNotifications()->count());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_tich_diem_tu_don_san_va_pos_thang_hang_va_doi_voucher_ca_nhan(): void
    {
        // Đặt 16:00-22:00 (6 tiếng x 100k = 600k) -> hoàn thành -> tích 60 điểm
        $don = app(DatSanService::class)->taoDonGiuCho($this->khach1, [new KhungGioDat($this->san->ma_san, $this->ngay, '16:00', '22:00')]);
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff, 600000, XacNhanThanhToanService::TIEN_MAT);

        Carbon::setTestNow(Carbon::parse($this->ngay.' 16:00:00'));
        try {
            app(TrangThaiDonService::class)->nhanSan($don->fresh(), $this->staff);
            app(TrangThaiDonService::class)->hoanThanh($don->fresh(), $this->staff);
        } finally {
            Carbon::setTestNow();
        }

        // Mua thêm POS lẻ 500k (2 ống cầu 250k) -> +50 điểm => tổng 110 điểm => tự thăng hạng Bạc (BAC >= 100)!
        $sp = SanPham::create([
            'ma_co_so' => $this->coSo->ma_co_so,
            'sku' => 'LOY-'.$this->duyNhat(),
            'ten_san_pham' => 'Ống cầu VIP',
            'don_vi' => 'ống',
            'gia_ban' => 250000,
            'gia_von' => 200000,
            'ton_kho' => 5,
            'dang_hoat_dong' => true,
        ]);
        app(PosService::class)->banLe($this->coSo, [$sp->ma_san_pham => 2], 'TIEN_MAT', $this->staff, $this->khach1);

        $hoSo = app(TichDiemService::class)->hoSoKhach($this->khach1)->fresh('hang');
        $this->assertSame(110, $hoSo->diem_kha_dung);
        $this->assertSame(110, $hoSo->diem_tich_luy);
        $this->assertSame('BAC', $hoSo->hang?->ma_code);

        // Đổi 50 điểm lấy voucher 25.000đ -> còn 60 điểm khả dụng (tích lũy vẫn 110)
        $pt = PhanThuong::where('so_diem_can', 50)->firstOrFail();
        $voucher = app(TichDiemService::class)->doiThuong($this->khach1, $pt);
        $this->assertSame(60, $hoSo->fresh()->diem_kha_dung);
        $this->assertSame(110, $hoSo->fresh()->diem_tich_luy);

        // Khách khác cố dùng ké voucher cá nhân => chặn
        $ngaySau = Carbon::parse($this->ngay)->addDay()->toDateString();
        try {
            app(DatSanService::class)->taoDonGiuCho($this->khach2, [new KhungGioDat($this->san->ma_san, $ngaySau, '16:00', '17:00')], $voucher->ma_code);
            $this->fail('Không cho khách khác dùng voucher cá nhân.');
        } catch (KhuyenMaiKhongHopLeException) {
            $this->assertTrue(true);
        }

        // Chính chủ Khách 1 dùng được voucher giảm 25.000đ
        $donMoi = app(DatSanService::class)->taoDonGiuCho($this->khach1, [new KhungGioDat($this->san->ma_san, $ngaySau, '16:00', '17:00')], $voucher->ma_code);
        $this->assertSame(25000.0, (float) $donMoi->tien_giam);
        $this->assertSame(75000.0, (float) $donMoi->tong_thanh_toan);
    }

    public function test_danh_gia_san_va_phieu_ho_tro_khach_hang(): void
    {
        // Hoàn thành đơn -> gửi đánh giá 5 sao -> nhân viên phản hồi
        $don = app(DatSanService::class)->taoDonGiuCho($this->khach1, [new KhungGioDat($this->san->ma_san, $this->ngay, '16:00', '17:00')]);
        app(XacNhanThanhToanService::class)->xacNhan($don, $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT);

        Carbon::setTestNow(Carbon::parse($this->ngay.' 16:00:00'));
        try {
            app(TrangThaiDonService::class)->nhanSan($don->fresh(), $this->staff);
            app(TrangThaiDonService::class)->hoanThanh($don->fresh(), $this->staff);
        } finally {
            Carbon::setTestNow();
        }

        $service = app(DanhGiaVaHoTroService::class);
        $dg = $service->taoDanhGia($don->fresh(), $this->khach1, 5, 'Sân rất đẹp và thoáng!');
        $this->assertSame(5, $dg->so_sao);

        $service->phanHoiDanhGia($dg, $this->staff, 'Cảm ơn quý khách đã ủng hộ!');
        $this->assertSame('Cảm ơn quý khách đã ủng hộ!', $dg->fresh()->phan_hoi);
        $this->assertSame(1, DanhGia::where('ma_don_dat', $don->ma_don_dat)->count());

        // Tạo phiếu hỗ trợ gắn mã đơn -> nhân viên trả lời & đổi trạng thái DA_GIAI_QUYET
        $phieu = $service->taoPhieuHoTro($this->khach1, 'Quên vợt tại sân', 'Mình để quên 1 cây vợt ở sân 1.', $don->fresh());
        $this->assertSame('MOI', $phieu->trang_thai);

        $service->traLoiPhieu($phieu, $this->staff, 'Quầy lễ tân đã giữ giúp bạn, mời bạn ghé nhận.', 'DA_GIAI_QUYET');
        $phieu->refresh();
        $this->assertSame('DA_GIAI_QUYET', $phieu->trang_thai);
        $this->assertSame(2, $phieu->tinNhans()->count());
    }
}

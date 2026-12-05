<?php

namespace Tests\Feature\DatSan;

use App\Exceptions\DatSan\HuyDonKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\ThanhToanKhongHopLeException;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\DoanhThuService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Thanh toán (cả tiền cọc), hủy đơn, hết hạn giữ chỗ và doanh thu.
 *
 * Không dùng DatabaseTransactions vì sp_huy_don_dat_san / sp_giai_phong_giu_cho_het_han
 * tự COMMIT (bẫy #1) => dữ liệu được dọn bằng donDepDuLieuDaTao() trong tearDown.
 */
class ThanhToanHuyDonDoanhThuTest extends TestCase
{
    use TaoDuLieuTest;

    private DatSanService $datSan;

    private XacNhanThanhToanService $xacNhan;

    private HuyDonService $huyDon;

    private DoanhThuService $doanhThu;

    private NguoiDung $chuSan;

    private NguoiDung $staff;

    private NguoiDung $khach;

    private CoSoSan $coSo;

    private San $san;

    private string $ngay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->datSan = app(DatSanService::class);
        $this->xacNhan = app(XacNhanThanhToanService::class);
        $this->huyDon = app(HuyDonService::class);
        $this->doanhThu = app(DoanhThuService::class);

        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->chuSan);
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->moCa($this->staff, $this->coSo);
        $this->moCa($this->chuSan, $this->coSo);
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

    /** Đặt 16:00-17:00 (100.000 đ) trừ khi chỉ định giờ khác. */
    private function datDon(string $tu = '16:00', string $den = '17:00', ?string $maKm = null): DonDatSan
    {
        return $this->datSan->taoDonGiuCho($this->khach, [new KhungGioDat($this->san->ma_san, $this->ngay, $tu, $den)], $maKm);
    }

    private function doanhThuCoSo(): float
    {
        return $this->doanhThu->tongDaThu(now()->subYear(), now()->addYear(), $this->coSo->ma_co_so);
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

    // ----------------------------- XÁC NHẬN THANH TOÁN -----------------------------

    public function test_tra_du_tien_chuyen_don_sang_da_xac_nhan_va_tinh_doanh_thu(): void
    {
        $don = $this->datDon();

        $tt = $this->xacNhan->xacNhan($don, $this->staff, 100000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT123');

        $don->refresh();
        $this->assertSame('DA_XAC_NHAN', $don->trang_thai);
        $this->assertSame(['DA_DAT'], $don->chiTietDatSans()->pluck('trang_thai')->unique()->values()->all());
        $this->assertSame('THANHTOAN '.$don->ma_don_code, $tt->noi_dung_chuyen_khoan);
        $this->assertSame($this->staff->ma_nguoi_dung, $tt->ma_nguoi_xac_nhan);
        $this->assertSame(0.0, $don->soTienConLai());
        $this->assertSame(100000.0, $this->doanhThuCoSo());
    }

    public function test_dat_coc_roi_tra_not_phan_con_lai(): void
    {
        $don = $this->datDon();

        // Cọc dưới 50% (100.000 đ => tối thiểu 50.000 đ) bị từ chối, đơn vẫn đang giữ chỗ
        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->xacNhan($don, $this->staff, 49999, XacNhanThanhToanService::TIEN_MAT));
        $this->assertSame('GIU_CHO', $don->fresh()->trang_thai);

        $this->xacNhan->xacNhan($don, $this->staff, 50000, XacNhanThanhToanService::TIEN_MAT);
        $this->assertSame('DA_XAC_NHAN', $don->fresh()->trang_thai, 'Có cọc là chốt đơn.');
        $this->assertSame(50000.0, $don->fresh()->soTienConLai());
        $this->assertSame(50000.0, $this->doanhThuCoSo(), 'Doanh thu chỉ gồm tiền đã nhận.');

        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->xacNhan($don, $this->staff, 80000, XacNhanThanhToanService::TIEN_MAT));

        // Đã đủ cọc thì các lần trả sau nhận bao nhiêu cũng được (không vượt số còn lại)
        $this->xacNhan->xacNhan($don, $this->chuSan, 20000, XacNhanThanhToanService::TIEN_MAT);
        $this->xacNhan->xacNhan($don, $this->chuSan, 30000, XacNhanThanhToanService::TIEN_MAT);
        $this->assertSame(0.0, $don->fresh()->soTienConLai());
        $this->assertSame(100000.0, $this->doanhThuCoSo());
        $this->assertSame(3, DB::table('thanh_toan')->where('ma_don_dat', $don->ma_don_dat)->count());

        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->xacNhan($don, $this->staff, 1000, XacNhanThanhToanService::TIEN_MAT));
    }

    public function test_so_tien_khong_hop_le_bi_tu_choi(): void
    {
        $don = $this->datDon();

        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->xacNhan($don, $this->staff, 0, XacNhanThanhToanService::TIEN_MAT));
        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->xacNhan($don, $this->staff, -5000, XacNhanThanhToanService::TIEN_MAT));
        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->xacNhan($don, $this->staff, 1000, 'THE_TIN_DUNG'));

        $this->assertSame('GIU_CHO', $don->fresh()->trang_thai);
        $this->assertSame(0, DB::table('thanh_toan')->where('ma_don_dat', $don->ma_don_dat)->count());
    }

    public function test_don_qua_han_giu_cho_khong_ghi_nhan_thanh_toan_va_khong_co_doanh_thu(): void
    {
        $don = $this->datDon();
        $don->update(['thoi_gian_het_han_giu_cho' => now()->subMinute()]); // cron chưa kịp chạy

        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->xacNhan($don, $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT));

        $this->assertSame(0, DB::table('thanh_toan')->where('ma_don_dat', $don->ma_don_dat)->count());
        $this->assertSame(0.0, $this->doanhThuCoSo());
    }

    public function test_don_giam_100_phan_tram_xac_nhan_khong_can_thu_tien(): void
    {
        $km = $this->taoKhuyenMai($this->coSo, ['loai_giam' => 'PHAN_TRAM', 'gia_tri_giam' => 100, 'giam_toi_da' => null]);
        $don = $this->datDon('16:00', '17:00', $km->ma_code);

        $this->assertNull($this->xacNhan->xacNhan($don, $this->staff, 0, XacNhanThanhToanService::TIEN_MAT));
        $this->assertSame('DA_XAC_NHAN', $don->fresh()->trang_thai);
        $this->assertSame(0.0, $this->doanhThuCoSo());
    }

    public function test_chi_nguoi_cua_co_so_moi_duoc_xac_nhan(): void
    {
        $don = $this->datDon();
        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->taoCoSo($this->chuSan)->ma_co_so]);

        foreach ([$staffKhac, $this->khach, $this->taoNguoiDung(VaiTro::OWNER)] as $nguoi) {
            $this->phaiLoi(KhongCoQuyenDatSanException::class, fn () => $this->xacNhan->xacNhan($don, $nguoi, 100000, XacNhanThanhToanService::TIEN_MAT));
        }

        $this->assertSame('GIU_CHO', $don->fresh()->trang_thai);
    }

    // ----------------------------- HẾT HẠN (CRON) -----------------------------

    public function test_cron_cho_het_han_don_chua_tra_tien_tra_luot_khuyen_mai_va_khong_tinh_doanh_thu(): void
    {
        $km = $this->taoKhuyenMai($this->coSo, ['so_luong_toi_da' => 5]);
        $donChuaTra = $this->datDon('08:00', '09:00', $km->ma_code);
        $donDaCoc = $this->datDon('10:00', '11:00');
        $this->xacNhan->xacNhan($donDaCoc, $this->staff, 30000, XacNhanThanhToanService::TIEN_MAT); // 50% của 60.000
        $this->assertSame(1, $km->fresh()->so_luong_da_dung);

        // Cả 2 đều có giờ hết hạn đã qua
        DonDatSan::whereKey([$donChuaTra->ma_don_dat, $donDaCoc->ma_don_dat])
            ->update(['thoi_gian_het_han_giu_cho' => DB::raw('NOW() - INTERVAL 1 MINUTE')]);

        $this->artisan('dat-san:giai-phong-giu-cho')->assertSuccessful();

        $this->assertSame('HET_HAN', $donChuaTra->fresh()->trang_thai);
        $this->assertSame(['HET_HAN'], $donChuaTra->chiTietDatSans()->pluck('trang_thai')->unique()->values()->all());
        $this->assertSame(0, $km->fresh()->so_luong_da_dung, 'Đơn hết hạn phải trả lại lượt khuyến mãi.');

        $this->assertSame('DA_XAC_NHAN', $donDaCoc->fresh()->trang_thai, 'Đơn đã có cọc không bị cho hết hạn.');
        $this->assertSame(30000.0, $this->doanhThuCoSo(), 'Chỉ có tiền cọc thực nhận, đơn hết hạn không góp doanh thu.');

        // Khung giờ của đơn hết hạn đã trống lại
        $this->assertSame('GIU_CHO', $this->datDon('08:00', '09:00')->trang_thai);
    }

    // ----------------------------- HỦY ĐƠN -----------------------------

    public function test_huy_don_da_dat_coc_luu_tien_coc_thanh_tien_phai_hoan_va_tra_luot_khuyen_mai(): void
    {
        $km = $this->taoKhuyenMai($this->coSo); // giảm 10% => tổng 90.000, cọc tối thiểu 45.000
        $don = $this->datDon('16:00', '17:00', $km->ma_code);
        $coc = $this->xacNhan->xacNhan($don, $this->staff, 45000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT999');
        $this->assertSame(45000.0, $this->doanhThuCoSo());

        $this->huyDon->huy($don, $this->khach, 'Bận việc đột xuất');

        $don->refresh();
        $this->assertSame('DA_HUY', $don->trang_thai);
        $this->assertSame('Bận việc đột xuất', $don->ly_do_huy);
        $this->assertSame(['DA_HUY'], $don->chiTietDatSans()->pluck('trang_thai')->unique()->values()->all());

        $this->assertDatabaseHas('thanh_toan', [
            'ma_thanh_toan' => $coc->ma_thanh_toan,
            'so_tien' => 45000,
            'trang_thai' => 'DA_THANH_TOAN',
            'ma_giao_dich' => 'FT999',
        ]);
        $this->assertSame(45000.0, $don->soTienDaTra(), 'Dòng tiền cọc vẫn được lưu.');
        $this->assertSame(45000.0, (float) $don->tien_giu_lai, 'Khách tự hủy sau khi đã cọc: sân giữ lại tiền cọc.');
        $this->assertSame(0.0, $don->soTienPhaiHoan(), 'Tiền cọc bị giữ không phải hoàn.');
        $this->assertSame(45000.0, $this->doanhThuCoSo(), 'Tiền cọc giữ lại được tính doanh thu.');
        $this->assertSame(0.0, $this->doanhThu->tongPhaiHoan($this->coSo->ma_co_so));
        $this->assertSame(0, $km->fresh()->so_luong_da_dung);

        // Không ghi nhận thêm tiền cho đơn đã hủy
        $this->phaiLoi(ThanhToanKhongHopLeException::class, fn () => $this->xacNhan->xacNhan($don, $this->staff, 1000, XacNhanThanhToanService::TIEN_MAT));
    }

    public function test_khach_tu_huy_dung_dieu_kien(): void
    {
        $don = $this->datDon('08:00', '09:00');

        $this->phaiLoi(HuyDonKhongHopLeException::class, fn () => $this->huyDon->huy($don, $this->khach, '   '));
        $this->phaiLoi(HuyDonKhongHopLeException::class, fn () => $this->huyDon->huy($don, $this->taoNguoiDung(VaiTro::CUSTOMER), 'Không phải đơn của tôi'));

        // Còn 10 phút nữa là tới giờ chơi => quá hạn được tự hủy
        $this->travelTo(Carbon::parse($this->ngay.' 07:50'));
        $this->phaiLoi(HuyDonKhongHopLeException::class, fn () => $this->huyDon->huy($don, $this->khach, 'Kẹt xe'));
        $this->travelBack();

        $this->assertSame('GIU_CHO', $don->fresh()->trang_thai);
        $this->assertSame('DA_HUY', $this->huyDon->huy($don, $this->khach, 'Đổi lịch')->trang_thai);

        $this->phaiLoi(HuyDonKhongHopLeException::class, fn () => $this->huyDon->huy($don->fresh(), $this->khach, 'Hủy lần 2'));
    }

    public function test_khong_ai_huy_duoc_don_da_nhan_san(): void
    {
        $don = $this->datDon();
        $this->xacNhan->xacNhan($don, $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT);
        DonDatSan::whereKey($don->ma_don_dat)->update(['trang_thai' => 'DA_NHAN_SAN']);

        $this->phaiLoi(HuyDonKhongHopLeException::class, fn () => $this->huyDon->huy($don->fresh(), $this->khach, 'Muốn hủy'));
        $this->phaiLoi(HuyDonKhongHopLeException::class, fn () => $this->huyDon->huy($don->fresh(), $this->staff, 'Sân hỏng đèn'));

        $this->assertSame('DA_NHAN_SAN', $don->fresh()->trang_thai);
        $this->assertSame(100000.0, $don->fresh()->soTienDaTra());
        $this->assertSame(0.0, $don->fresh()->soTienPhaiHoan());
    }

    // ----------------------------- DOANH THU -----------------------------

    public function test_doanh_thu_loc_theo_co_so_va_thoi_gian(): void
    {
        $coSoKhac = $this->taoCoSo($this->chuSan);
        $sanKhac = $this->taoSan($coSoKhac);
        $this->taoBangGiaDayDu($sanKhac);
        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $coSoKhac->ma_co_so]);
        $this->moCa($staffKhac, $coSoKhac);

        $this->xacNhan->xacNhan($this->datDon(), $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT);
        $donKhac = $this->datSan->taoDonGiuCho($this->khach, [new KhungGioDat($sanKhac->ma_san, $this->ngay, '08:00', '09:00')]);
        $this->xacNhan->xacNhan($donKhac, $staffKhac, 60000, XacNhanThanhToanService::TIEN_MAT);

        $this->assertSame(100000.0, $this->doanhThuCoSo());
        $this->assertSame(60000.0, $this->doanhThu->tongDaThu(now()->subDay(), now()->addDay(), $coSoKhac->ma_co_so));
        $this->assertSame(0.0, $this->doanhThu->tongDaThu(now()->addDay(), now()->addDays(2), $this->coSo->ma_co_so));
    }
}

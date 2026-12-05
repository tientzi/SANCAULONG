<?php

namespace Tests\Feature\DatSan;

use App\Exceptions\DatSan\ChuaMoCaException;
use App\Exceptions\DatSan\HuyDonKhongHopLeException;
use App\Exceptions\DatSan\SanDaBiDatException;
use App\Exceptions\DatSan\TrangThaiDonKhongHopLeException;
use App\Models\ChiTietDatSan;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\DonBanHang;
use App\Models\DonDatSan;
use App\Models\GiaoDichDiem;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\SanPham;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\DichVuDonService;
use App\Services\DatSan\GiaiPhongGiuChoService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\TrangThaiDonService;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\DoanhThuService;
use App\Services\Kho\PosService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Hồi quy cho các lỗi nghiệp vụ đã sửa (2026-12-06):
 *   1. Đơn nhiều buổi: nhận sân / kết thúc theo từng buổi, không nhả các buổi sau.
 *   2. Không hủy được đơn đang chơi.
 *   3. Voucher giảm dịch vụ được tính lại khi gỡ dịch vụ; cọc tính trên tiền sân gốc.
 *   4. Hàng POS gộp vào đơn hủy / hết hạn được trả kho; đơn hoàn thành thì chốt đơn bán.
 *   5. Thu tiền mặt bắt buộc có ca đang mở.
 * Và các quy định mới: nhận sân sớm tối đa 60 phút, ân hạn 15 phút cho đơn giữ đến giờ chơi,
 * khách hủy sau khi cọc / khách không đến thì sân giữ lại tiền cọc.
 * Không dùng DatabaseTransactions vì sp_huy_don_dat_san / sp_giai_phong_giu_cho_het_han tự COMMIT.
 */
class SuaLoiNghiepVuTest extends TestCase
{
    use TaoDuLieuTest;

    private NguoiDung $chuSan;

    private NguoiDung $staff;

    private NguoiDung $khach;

    private NguoiDung $khach2;

    private CoSoSan $coSo;

    private San $san;

    private string $ngay1;

    private string $ngay2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ngay1 = now()->addDays(3)->next(Carbon::WEDNESDAY)->toDateString();
        $this->ngay2 = Carbon::parse($this->ngay1)->addWeek()->toDateString();
        $this->travelTo(Carbon::parse($this->ngay1.' 08:00'));

        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->chuSan);
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->moCa($this->staff, $this->coSo);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->khach2 = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san); // ngày thường: 60.000 (05-16h), 100.000 (16-22h)
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        $this->donDepDuLieuDaTao();

        parent::tearDown();
    }

    /** @param  array<int, array{0: string, 1: string, 2: string}>  $khung  [ngày, giờ bắt đầu, giờ kết thúc] */
    private function dat(array $khung, ?NguoiDung $khach = null, string $kieuGiuCho = DatSanService::GIU_CHO_15_PHUT): DonDatSan
    {
        return app(DatSanService::class)->taoDonGiuCho(
            $khach ?? $this->khach,
            array_map(fn ($k) => new KhungGioDat($this->san->ma_san, $k[0], $k[1], $k[2]), $khung),
            nhanVien: $this->staff,
            kieuGiuCho: $kieuGiuCho,
        )->fresh();
    }

    private function thu(DonDatSan $don, float $soTien, string $pt = XacNhanThanhToanService::CHUYEN_KHOAN): void
    {
        app(XacNhanThanhToanService::class)->xacNhan($don->fresh(), $this->staff, $soTien, $pt);
    }

    private function luc(string $ngay, string $gio): void
    {
        $this->travelTo(Carbon::parse($ngay.' '.$gio));
    }

    private function trangThaiBuoi(DonDatSan $don): array
    {
        return ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->orderBy('ngay_choi')->pluck('trang_thai')->all();
    }

    private function phaiLoi(string $exception, callable $hanhDong, ?string $chua = null): void
    {
        try {
            $hanhDong();
        } catch (\Throwable $e) {
            $this->assertInstanceOf($exception, $e, $e->getMessage());
            if ($chua !== null) {
                $this->assertStringContainsString($chua, $e->getMessage());
            }

            return;
        }

        $this->fail("Phải ném {$exception}.");
    }

    // ------------------------------------------------------------ 1. Đơn nhiều buổi

    public function test_don_nhieu_buoi_nhan_san_va_ket_thuc_theo_tung_buoi_khong_nha_buoi_sau(): void
    {
        $don = $this->dat([[$this->ngay1, '18:00', '19:00'], [$this->ngay2, '18:00', '19:00']]);
        $this->thu($don, 200000);
        $trangThai = app(TrangThaiDonService::class);

        $this->luc($this->ngay1, '17:05');
        $trangThai->nhanSan($don->fresh(), $this->staff);
        $this->assertSame(['DA_NHAN_SAN', 'DA_DAT'], $this->trangThaiBuoi($don), 'Chỉ buổi hôm nay được nhận sân.');

        $this->luc($this->ngay1, '19:00');
        $sau = $trangThai->hoanThanh($don->fresh(), $this->staff);
        $this->assertSame('DA_XAC_NHAN', $sau->trang_thai, 'Còn buổi sau => đơn quay về chờ check-in.');
        $this->assertSame(['HOAN_THANH', 'DA_DAT'], $this->trangThaiBuoi($don));
        $this->assertTrue($sau->qrCheckInConHieuLuc(), 'QR dùng lại được cho buổi sau.');
        $this->assertFalse(GiaoDichDiem::where('tham_chieu_loai', 'don_dat_san')->where('tham_chieu_id', $don->ma_don_dat)->exists(), 'Chưa tích điểm khi đơn chưa xong.');

        $this->phaiLoi(SanDaBiDatException::class, fn () => $this->dat([[$this->ngay2, '18:00', '19:00']], $this->khach2));

        $this->luc($this->ngay2, '17:30');
        $trangThai->nhanSan($don->fresh(), $this->staff);
        $this->luc($this->ngay2, '19:00');
        $this->assertSame('HOAN_THANH', $trangThai->hoanThanh($don->fresh(), $this->staff)->trang_thai);
        $this->assertSame(['HOAN_THANH', 'HOAN_THANH'], $this->trangThaiBuoi($don));
        $this->assertTrue(GiaoDichDiem::where('tham_chieu_loai', 'don_dat_san')->where('tham_chieu_id', $don->ma_don_dat)->exists());
    }

    public function test_nhan_san_som_toi_da_60_phut_truoc_gio_choi(): void
    {
        $don = $this->dat([[$this->ngay1, '18:00', '19:00']]);
        $this->thu($don, 100000);

        $this->luc($this->ngay1, '16:59');
        $this->phaiLoi(TrangThaiDonKhongHopLeException::class, fn () => app(TrangThaiDonService::class)->nhanSan($don->fresh(), $this->staff), '60 phút');

        $this->luc($this->ngay1, '17:00');
        $this->assertSame('DA_NHAN_SAN', app(TrangThaiDonService::class)->nhanSan($don->fresh(), $this->staff)->trang_thai);
    }

    // ------------------------------------------------------------ 2. Hủy đơn đang chơi

    public function test_khong_huy_duoc_don_dang_choi(): void
    {
        $don = $this->dat([[$this->ngay1, '18:00', '19:00']]);
        $this->thu($don, 100000);
        $this->luc($this->ngay1, '18:05');
        app(TrangThaiDonService::class)->nhanSan($don->fresh(), $this->staff);

        $this->phaiLoi(HuyDonKhongHopLeException::class, fn () => app(HuyDonService::class)->huy($don->fresh(), $this->staff, 'Hủy khi đang chơi'));
        $this->assertSame(['DA_NHAN_SAN'], $this->trangThaiBuoi($don));
    }

    // ------------------------------------------------------------ 3. Voucher giảm dịch vụ

    public function test_go_dich_vu_thi_bo_voucher_giam_dich_vu_va_coc_tinh_tren_tien_san_goc(): void
    {
        $dv = DichVu::create([
            'ma_co_so' => $this->coSo->ma_co_so, 'ten_dich_vu' => 'Đèn', 'don_vi' => 'giờ',
            'don_gia' => 30000, 'cach_tinh' => DichVu::CACH_TINH_THEO_GIO, 'dang_hoat_dong' => true,
        ]);
        $km = $this->taoKhuyenMai($this->coSo, ['pham_vi_ap_dung' => 'DICH_VU', 'loai_giam' => 'SO_TIEN', 'gia_tri_giam' => 20000, 'giam_toi_da' => null]);

        $don = app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san->ma_san, $this->ngay1, '09:00', '10:00')], $km->ma_code, dichVus: [$dv->ma_dich_vu => 1])->fresh();
        $this->assertEquals(70000, (float) $don->tong_thanh_toan); // 60k sân + 30k DV - 20k
        $this->assertEquals(30000, XacNhanThanhToanService::tienCocToiThieu($don), 'Cọc = 50% tiền sân gốc, voucher DV không làm giảm cọc.');
        $this->assertEquals(60000, $don->tienSanPhaiTra());
        $this->assertSame(1, $km->fresh()->so_luong_da_dung);

        app(DichVuDonService::class)->goDichVu($don, $don->donDichVus()->first(), $this->staff);
        $don->refresh();
        $this->assertEquals(0, (float) $don->tien_giam);
        $this->assertNull($don->ma_khuyen_mai, 'Gỡ hết dịch vụ => bỏ voucher khỏi đơn.');
        $this->assertEquals(60000, (float) $don->tong_thanh_toan);
        $this->assertSame(0, $km->fresh()->so_luong_da_dung, 'Trả lượt voucher cho khách dùng lại.');
    }

    // ------------------------------------------------------------ 4. Hàng POS gộp

    private function taoSanPham(int $ton = 10): SanPham
    {
        return SanPham::create([
            'ma_co_so' => $this->coSo->ma_co_so, 'sku' => 'NUOC-'.$this->duyNhat(), 'ten_san_pham' => 'Nước',
            'don_vi' => 'chai', 'gia_ban' => 10000, 'gia_von' => 5000, 'ton_kho' => $ton, 'ton_toi_thieu' => 0, 'dang_hoat_dong' => true,
        ]);
    }

    public function test_hang_pos_gop_vao_don_bi_huy_hoac_het_han_duoc_tra_kho(): void
    {
        $sp = $this->taoSanPham();
        $pos = app(PosService::class);

        $donHuy = $this->dat([[$this->ngay1, '18:00', '19:00']]);
        $donBanHuy = $pos->gopVaoDonSan($donHuy, [$sp->ma_san_pham => 3], $this->staff);
        $this->assertSame(7, $sp->fresh()->ton_kho);
        app(HuyDonService::class)->huy($donHuy->fresh(), $this->staff, 'Khách đổi ý');
        $this->assertSame(10, $sp->fresh()->ton_kho, 'Hủy đơn => trả kho.');
        $this->assertSame('DA_HUY', $donBanHuy->fresh()->trang_thai);

        $donHetHan = $this->dat([[$this->ngay1, '20:00', '21:00']]);
        $donBanHetHan = $pos->gopVaoDonSan($donHetHan, [$sp->ma_san_pham => 2], $this->staff);
        // Thủ tục SQL so với NOW() thật của MySQL (không theo thời gian giả lập của test).
        DonDatSan::whereKey($donHetHan->ma_don_dat)->update(['thoi_gian_het_han_giu_cho' => DB::raw('NOW() - INTERVAL 1 MINUTE')]);
        app(GiaiPhongGiuChoService::class)->giaiPhongNeuCan(true);
        $this->assertSame('HET_HAN', $donHetHan->fresh()->trang_thai);
        $this->assertSame(10, $sp->fresh()->ton_kho, 'Hết hạn giữ chỗ => trả kho.');
        $this->assertSame('DA_HUY', $donBanHetHan->fresh()->trang_thai);
    }

    public function test_hang_pos_gop_duoc_chot_khi_don_hoan_thanh(): void
    {
        $sp = $this->taoSanPham();
        $don = $this->dat([[$this->ngay1, '18:00', '19:00']]);
        $this->thu($don, 100000);
        $donBan = app(PosService::class)->gopVaoDonSan($don->fresh(), [$sp->ma_san_pham => 2], $this->staff);
        $this->thu($don, 20000);

        $this->luc($this->ngay1, '18:00');
        app(TrangThaiDonService::class)->nhanSan($don->fresh(), $this->staff);
        app(TrangThaiDonService::class)->hoanThanh($don->fresh(), $this->staff);

        $this->assertSame('DA_THANH_TOAN', $donBan->fresh()->trang_thai);
        $this->assertSame(DonBanHang::LOAI_GOP_DON_SAN, $donBan->fresh()->loai_ban);
        $this->assertSame(8, $sp->fresh()->ton_kho);
    }

    // ------------------------------------------------------------ 5. Ca tiền mặt

    public function test_thu_tien_mat_bat_buoc_mo_ca(): void
    {
        $staffChuaMoCa = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $don = $this->dat([[$this->ngay1, '18:00', '19:00']]);

        $this->phaiLoi(ChuaMoCaException::class, fn () => app(XacNhanThanhToanService::class)->xacNhan($don->fresh(), $staffChuaMoCa, 50000, XacNhanThanhToanService::TIEN_MAT), 'mở ca');
        $this->assertSame('GIU_CHO', $don->fresh()->trang_thai, 'Không ghi nhận tiền khi bị chặn.');

        app(XacNhanThanhToanService::class)->xacNhan($don->fresh(), $staffChuaMoCa, 50000, XacNhanThanhToanService::CHUYEN_KHOAN);
        $this->assertSame('DA_XAC_NHAN', $don->fresh()->trang_thai, 'Chuyển khoản không cần ca.');

        $this->phaiLoi(ChuaMoCaException::class, fn () => app(PosService::class)->banLe($this->coSo, [$this->taoSanPham()->ma_san_pham => 1], XacNhanThanhToanService::TIEN_MAT, $staffChuaMoCa));
    }

    // ------------------------------------------------------------ Quy định tiền cọc & khách không đến

    public function test_nhan_vien_huy_khi_khach_chu_dong_huy_thi_giu_coc(): void
    {
        $don = $this->dat([[$this->ngay1, '18:00', '19:00']]);
        $this->thu($don, 80000); // cọc tối thiểu 50.000

        $this->actingAs($this->staff)
            ->post(route('quan-tri.don-dat-san.huy', $don), ['ly_do_huy' => 'Khách gọi báo hủy', 'giu_coc' => '1'])
            ->assertSessionHas('thanh_cong');

        $don->refresh();
        $this->assertSame('DA_HUY', $don->trang_thai);
        $this->assertEquals(50000, (float) $don->tien_giu_lai);
        $this->assertSame(30000.0, $don->soTienPhaiHoan(), 'Chỉ hoàn phần vượt cọc.');
        $this->assertSame(30000.0, app(DoanhThuService::class)->tongPhaiHoan($this->coSo->ma_co_so));
        $this->assertSame(50000.0, app(DoanhThuService::class)->tongDaThu(now()->subDay(), now()->addDay(), $this->coSo->ma_co_so));
    }

    public function test_khach_khong_den_giu_coc_va_chi_cho_phep_sau_gio_bat_dau(): void
    {
        $don = $this->dat([[$this->ngay1, '18:00', '19:00']]);
        $this->thu($don, 100000);
        $huy = app(HuyDonService::class);

        $this->luc($this->ngay1, '17:50');
        $this->phaiLoi(HuyDonKhongHopLeException::class, fn () => $huy->khachKhongDen($don->fresh(), $this->staff), 'giờ bắt đầu');

        $this->luc($this->ngay1, '18:10');
        $this->actingAs($this->staff)
            ->post(route('quan-tri.don-dat-san.khach-khong-den', $don))
            ->assertSessionHas('thanh_cong');

        $don->refresh();
        $this->assertSame('DA_HUY', $don->trang_thai);
        $this->assertSame('Khách không đến', $don->ly_do_huy);
        $this->assertEquals(50000, (float) $don->tien_giu_lai);
        $this->assertSame(50000.0, $don->soTienPhaiHoan());
    }

    public function test_khach_khong_den_buoi_cuoi_cua_don_nhieu_buoi_thi_chot_hoan_thanh(): void
    {
        $don = $this->dat([[$this->ngay1, '18:00', '19:00'], [$this->ngay2, '18:00', '19:00']]);
        $this->thu($don, 200000);
        $this->luc($this->ngay1, '18:00');
        app(TrangThaiDonService::class)->nhanSan($don->fresh(), $this->staff);
        $this->luc($this->ngay1, '19:00');
        app(TrangThaiDonService::class)->hoanThanh($don->fresh(), $this->staff);

        $this->luc($this->ngay2, '18:20');
        $sau = app(HuyDonService::class)->khachKhongDen($don->fresh(), $this->staff);
        $this->assertSame('HOAN_THANH', $sau->trang_thai);
        $this->assertSame(['HOAN_THANH', 'HOAN_THANH'], $this->trangThaiBuoi($don));
        $this->assertSame(0.0, $sau->soTienPhaiHoan());
    }

    public function test_don_giu_den_gio_choi_duoc_an_han_15_phut(): void
    {
        $don = $this->dat([[$this->ngay1, '18:00', '19:00']], kieuGiuCho: DatSanService::GIU_CHO_DEN_GIO_CHOI);
        $this->assertSame($this->ngay1.' 18:15:00', $don->thoi_gian_het_han_giu_cho->format('Y-m-d H:i:s'));

        $this->luc($this->ngay1, '18:10');
        $this->thu($don, 100000);
        $this->assertSame('DA_XAC_NHAN', $don->fresh()->trang_thai, 'Khách đến trễ 10 phút vẫn thu tiền được.');
    }
}

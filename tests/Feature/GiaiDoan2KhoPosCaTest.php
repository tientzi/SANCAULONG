<?php

namespace Tests\Feature;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Models\CaThuNgan;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\NhaCungCap;
use App\Models\San;
use App\Models\SanPham;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\HoanTienService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\ThanhVienService;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\Kho\CaThuNganService;
use App\Services\Kho\KhoService;
use App\Services\Kho\PosService;
use Carbon\Carbon;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Kiểm thử Giai đoạn 2:
 *   4. Sản phẩm, Kho & Nhà cung cấp (nhập kho giá vốn bình quân gia quyền, điều chỉnh tồn không âm).
 *   5. Bán hàng POS lẻ, gộp đơn sân, gỡ hàng hoàn tồn, đổi hàng ngang/cao giá.
 *   6. Quản lý Ca tiền mặt (công thức loại trừ chuyển khoản, chốt ca bắt buộc lý do khi lệch).
 */
class GiaiDoan2KhoPosCaTest extends TestCase
{
    use TaoDuLieuTest;

    private NguoiDung $owner;

    private NguoiDung $staff;

    private NguoiDung $khach;

    private CoSoSan $coSo;

    private San $san;

    private SanPham $nuoc;

    private SanPham $cau;

    private NhaCungCap $ncc;

    private string $ngay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->owner);
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san);
        $this->ngay = now()->addDays(3)->next(Carbon::WEDNESDAY)->toDateString();

        $this->ncc = NhaCungCap::create([
            'ma_co_so' => $this->coSo->ma_co_so,
            'ten_ncc' => 'Đại lý Cầu Lông Test',
            'dang_hoat_dong' => true,
        ]);

        $this->nuoc = SanPham::create([
            'ma_co_so' => $this->coSo->ma_co_so,
            'sku' => 'NUOC-'.$this->duyNhat(),
            'ten_san_pham' => 'Nước suối 500ml',
            'don_vi' => 'chai',
            'gia_ban' => 15000,
            'gia_von' => 0,
            'ton_kho' => 0,
            'ton_toi_thieu' => 5,
            'dang_hoat_dong' => true,
        ]);

        $this->cau = SanPham::create([
            'ma_co_so' => $this->coSo->ma_co_so,
            'sku' => 'CAU-'.$this->duyNhat(),
            'ten_san_pham' => 'Ống cầu Thành Công',
            'don_vi' => 'ống',
            'gia_ban' => 250000,
            'gia_von' => 200000,
            'ton_kho' => 10,
            'ton_toi_thieu' => 3,
            'dang_hoat_dong' => true,
        ]);
    }

    protected function tearDown(): void
    {
        $this->donDepDuLieuDaTao();

        parent::tearDown();
    }

    public function test_nhap_kho_tinh_gia_von_binh_quan_gia_quyen_va_dieu_chinh_khong_am(): void
    {
        $kho = app(KhoService::class);

        // Nhập đợt 1: 10 chai giá 6.000đ -> tồn 10, giá vốn 6.000đ
        $kho->nhapKho($this->coSo, $this->ncc, [['ma_san_pham' => $this->nuoc->ma_san_pham, 'so_luong' => 10, 'don_gia_nhap' => 6000]], 'CHUYEN_KHOAN', $this->staff);
        $this->nuoc->refresh();
        $this->assertSame(10, $this->nuoc->ton_kho);
        $this->assertSame(6000.0, (float) $this->nuoc->gia_von);

        // Nhập đợt 2: 20 chai giá 9.000đ -> tồn 30, giá vốn = (10*6000 + 20*9000)/30 = 8.000đ
        $kho->nhapKho($this->coSo, $this->ncc, [['ma_san_pham' => $this->nuoc->ma_san_pham, 'so_luong' => 20, 'don_gia_nhap' => 9000]], 'CHUYEN_KHOAN', $this->staff);
        $this->nuoc->refresh();
        $this->assertSame(30, $this->nuoc->ton_kho);
        $this->assertSame(8000.0, (float) $this->nuoc->gia_von);

        // Điều chỉnh giảm 5 chai có ghi chú -> tồn 25
        $kho->dieuChinhTon($this->nuoc, -5, 'Kiểm kê hỏng nắp', $this->staff);
        $this->assertSame(25, $this->nuoc->fresh()->ton_kho);

        // Không cho phép tồn kho âm
        try {
            $kho->dieuChinhTon($this->nuoc->fresh(), -30, 'Giảm quá tồn', $this->staff);
            $this->fail('Phải chặn tồn kho âm.');
        } catch (DuLieuDatSanKhongHopLeException) {
            $this->assertSame(25, $this->nuoc->fresh()->ton_kho);
        }
    }

    public function test_pos_gop_don_san_go_hang_va_doi_hang_ngang_cao_gia(): void
    {
        $this->moCa($this->staff, $this->coSo);
        $kho = app(KhoService::class);
        $pos = app(PosService::class);
        $kho->nhapKho($this->coSo, $this->ncc, [['ma_san_pham' => $this->nuoc->ma_san_pham, 'so_luong' => 20, 'don_gia_nhap' => 7000]], 'CHUYEN_KHOAN', $this->staff);

        // 1. Gộp 4 chai nước (60.000đ) vào đơn sân 100.000đ -> tổng 160.000đ, tồn nước còn 16
        $donSan = app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san->ma_san, $this->ngay, '16:00', '17:00')]);
        app(XacNhanThanhToanService::class)->xacNhan($donSan, $this->staff, 50000, XacNhanThanhToanService::TIEN_MAT);

        $donGop = $pos->gopVaoDonSan($donSan->fresh(), [$this->nuoc->ma_san_pham => 4], $this->staff);
        $donSan->refresh();
        $this->assertSame(60000.0, (float) $donSan->tien_hang);
        $this->assertSame(160000.0, (float) $donSan->tong_thanh_toan);
        $this->assertSame(110000.0, $donSan->soTienConLai());
        $this->assertSame(16, $this->nuoc->fresh()->ton_kho);

        // Gỡ hàng ra -> tiền hàng về 0, tồn nước quay lại 20
        $pos->goHangKhoiDonSan($donSan, $donGop->chiTiets->first(), $this->staff);
        $donSan->refresh();
        $this->assertSame(0.0, (float) $donSan->tien_hang);
        $this->assertSame(100000.0, (float) $donSan->tong_thanh_toan);
        $this->assertSame(20, $this->nuoc->fresh()->ton_kho);

        // 2. Bán lẻ 2 chai nước = 30.000đ -> đổi lên 1 ống cầu 250.000đ -> chỉ thu chênh lệch 220.000đ
        $donLe = $pos->banLe($this->coSo, [$this->nuoc->ma_san_pham => 2], 'TIEN_MAT', $this->staff);
        $this->assertSame(18, $this->nuoc->fresh()->ton_kho);

        $ketQuaDoi = $pos->doiHangBanLe($donLe, $donLe->chiTiets->first(), $this->cau, 1, 'TIEN_MAT', $this->staff);
        $this->assertSame(220000.0, $ketQuaDoi['chenhLech']);
        $this->assertSame(20, $this->nuoc->fresh()->ton_kho); // nước đã trả về kho
        $this->assertSame(9, $this->cau->fresh()->ton_kho);   // cầu đã trừ 1 ống

        // Không cho đổi xuống hàng rẻ hơn (250k -> 15k)
        $ctMoi = $ketQuaDoi['donBan']->chiTiets->where('da_go', false)->first();
        try {
            $pos->doiHangBanLe($ketQuaDoi['donBan'], $ctMoi, $this->nuoc, 1, 'TIEN_MAT', $this->staff);
            $this->fail('Phải chặn đổi hàng giá thấp hơn.');
        } catch (DuLieuDatSanKhongHopLeException) {
            $this->assertTrue(true);
        }
    }

    public function test_ca_tien_mat_tinh_dung_cong_thuc_va_bat_buoc_ly_do_khi_chenh_lech(): void
    {
        $caService = app(CaThuNganService::class);
        $kho = app(KhoService::class);
        $pos = app(PosService::class);

        // Mở ca đầu ca 500.000đ
        $ca = $caService->moCa($this->coSo, $this->staff, 500000, 'Ca sáng');

        // 1. Nhập hàng TM: 10 chai nước * 5.000 = -50.000đ TM
        $kho->nhapKho($this->coSo, $this->ncc, [['ma_san_pham' => $this->nuoc->ma_san_pham, 'so_luong' => 10, 'don_gia_nhap' => 5000]], 'TIEN_MAT', $this->staff);

        // 2. Thu TM đặt sân: +100.000đ; Thu CK đặt sân: 100.000đ (KHÔNG tính vào tiền mặt!)
        $don1 = app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san->ma_san, $this->ngay, '16:00', '17:00')]);
        app(XacNhanThanhToanService::class)->xacNhan($don1, $this->staff, 100000, XacNhanThanhToanService::TIEN_MAT);

        $don2 = app(DatSanService::class)->taoDonGiuCho($this->khach, [new KhungGioDat($this->san->ma_san, $this->ngay, '17:00', '18:00')]);
        app(XacNhanThanhToanService::class)->xacNhan($don2, $this->staff, 100000, XacNhanThanhToanService::CHUYEN_KHOAN, 'FT-CK-CA');

        // 3. Bán lẻ POS TM: +30.000đ (2 chai nước)
        $pos->banLe($this->coSo, [$this->nuoc->ma_san_pham => 2], 'TIEN_MAT', $this->staff);

        // 4. Thu phí gói thành viên TM: +200.000đ
        $goi = $this->taoGoiThanhVien($this->coSo, ['phi_hang_thang' => 200000]);
        $tvService = app(ThanhVienService::class);
        $dk = $tvService->dangKy($this->khach, $goi, 1, $this->staff);
        $tvService->xacNhanThanhToan($dk, $this->staff, XacNhanThanhToanService::TIEN_MAT);

        // 5. Hủy đơn 1 và hoàn tiền mặt: -40.000đ TM
        app(HuyDonService::class)->huy($don1->fresh(), $this->staff, 'Khách hủy test ca');
        app(HoanTienService::class)->hoan($don1->fresh(), $this->staff, 40000, XacNhanThanhToanService::TIEN_MAT);

        // Kỳ vọng = 500.000 + 100.000 (sân) + (30.000 POS + 200.000 TV) - 40.000 (hoàn) - 50.000 (nhập) = 740.000đ
        $chiTiet = $caService->tinhChiTietCa($ca);
        $this->assertSame(500000.0, $chiTiet['tien_dau_ca']);
        $this->assertSame(100000.0, $chiTiet['thu_tm_dat_san']);
        $this->assertSame(230000.0, $chiTiet['thu_tm_pos_va_tv']);
        $this->assertSame(40000.0, $chiTiet['hoan_tm']);
        $this->assertSame(50000.0, $chiTiet['nhap_hang_tm']);
        $this->assertSame(740000.0, $chiTiet['tien_ky_vong']);
        $this->assertSame(100000.0, $chiTiet['thu_ck_tham_khao']);

        // Chốt ca bị thiếu 10.000đ mà KHÔNG nhập lý do => chặn
        try {
            $caService->chotCa($ca, $this->staff, 730000, '');
            $this->fail('Phải bắt buộc nhập lý do khi có chênh lệch.');
        } catch (DuLieuDatSanKhongHopLeException) {
            $this->assertSame(CaThuNgan::DANG_MO, $ca->fresh()->trang_thai);
        }

        // Chốt ca có lý do => thành công
        $caDaChot = $caService->chotCa($ca, $this->staff, 730000, 'Thối nhầm 10k');
        $this->assertSame(CaThuNgan::DA_DONG, $caDaChot->trang_thai);
        $this->assertSame(-10000.0, (float) $caDaChot->chenh_lech);
    }
}

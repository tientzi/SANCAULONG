<?php

namespace Tests\Feature;

use App\Models\DanhGia;
use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Models\HoSoChuSan;
use App\Models\NhaCungCap;
use App\Models\PhanThuong;
use App\Models\Quyen;
use App\Models\SanPham;
use App\Models\VaiTro;
use App\Services\ChamSoc\TichDiemService;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DoanhThuService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Kiểm thử các bổ sung & tối ưu UX:
 *   1. Chọn & chuyển đổi 2 Option thanh toán (Sân + Dịch vụ vs Chỉ tiền sân, dịch vụ tới nơi trả) với mã QR khớp số tiền.
 *   2. Bán lẻ POS tích điểm qua SĐT khách + thống kê Doanh thu POS trong báo cáo doanh thu.
 *   3. Kho: sửa sản phẩm, sửa nhà cung cấp, lập phiếu nhập nhiều dòng hàng.
 *   4. Quản trị Loyalty (thêm/sửa phần thưởng) & hiển thị đánh giá công khai trên trang đặt sân.
 *   5. Phân quyền động RBAC cho nhóm quyền mới gắn (vd kho.nhap vs kho.xem) + Thanh tab quản trị & bấm cả dòng đơn.
 */
class BoSungVaToiUuUxTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    public function test_hai_option_thanh_toan_san_va_dich_vu_cap_nhat_qr_chinh_xac(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        HoSoChuSan::create([
            'ma_nguoi_dung' => $owner->ma_nguoi_dung,
            'ten_ngan_hang' => 'VCB',
            'so_tai_khoan_ngan_hang' => '0123456789',
            'ten_tai_khoan_ngan_hang' => 'SAN CAU LONG TEST',
        ]);
        $coSo = $this->taoCoSo($owner);
        $san = $this->taoSan($coSo);
        $this->taoBangGiaDayDu($san);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        $dv = DichVu::create([
            'ma_co_so' => $coSo->ma_co_so,
            'ten_dich_vu' => 'Thuê vợt thi đấu',
            'don_vi' => 'cây',
            'cach_tinh' => DichVu::CACH_TINH_THEO_LAN,
            'don_gia' => 30000,
            'dang_hoat_dong' => true,
        ]);

        $ngay = now()->addDays(3)->next(Carbon::WEDNESDAY)->toDateString();

        // Tạo đơn 100.000đ tiền sân + 30.000đ dịch vụ, mặc định chọn Option 2 (TINH_SAU)
        $don = app(DatSanService::class)->taoDonGiuCho(
            $khach,
            [new KhungGioDat($san->ma_san, $ngay, '16:00', '17:00')],
            null,
            null,
            DatSanService::GIU_CHO_15_PHUT,
            null,
            [$dv->ma_dich_vu => 1],
            DonDatSan::KIEU_TT_DICH_VU_TINH_SAU,
        );

        // Option 2: QR chính chỉ thu 100.000 đ (tiền sân), dịch vụ 30.000 đ trả tại sân
        $this->actingAs($khach)->get(route('don-cua-toi.show', $don))
            ->assertOk()
            ->assertSee('Option 2')
            ->assertSee('amount=100000', false)
            ->assertSee('amount=50000', false);

        // Chuyển sang Option 1 (toàn bộ sân + dịch vụ): QR chính = 130.000 đ, cọc tối thiểu = 80.000 đ
        $this->actingAs($khach)->post(route('don-cua-toi.kieu-thanh-toan-dich-vu', $don), [
            'kieu_thanh_toan_dich_vu' => DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC,
        ])->assertRedirect(route('don-cua-toi.show', $don));

        $this->assertSame(DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC, $don->fresh()->kieu_thanh_toan_dich_vu);

        $this->actingAs($khach)->get(route('don-cua-toi.show', $don))
            ->assertOk()
            ->assertSee('Option 1')
            ->assertSee('amount=130000', false)
            ->assertSee('amount=80000', false);
    }

    public function test_pos_ban_le_tich_diem_qua_sdt_va_hien_doanh_thu_pos_trong_bao_cao(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $coSo->ma_co_so]);
        $this->moCa($staff, $coSo);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        $sp = SanPham::create([
            'ma_co_so' => $coSo->ma_co_so,
            'sku' => 'POS-'.$this->duyNhat(),
            'ten_san_pham' => 'Ống cầu Yonex',
            'don_vi' => 'ống',
            'gia_ban' => 100000,
            'gia_von' => 80000,
            'ton_kho' => 10,
            'dang_hoat_dong' => true,
        ]);

        // Bán lẻ 2 ống (200.000đ) nhập SĐT khách để tích 20 điểm
        $this->actingAs($staff)->post(route('quan-tri.pos.ban-le'), [
            'ma_co_so' => $coSo->ma_co_so,
            'san_pham' => [$sp->ma_san_pham => 2],
            'phuong_thuc' => 'TIEN_MAT',
            'so_dien_thoai_khach' => $khach->so_dien_thoai,
        ])->assertRedirect();

        $hoSo = app(TichDiemService::class)->hoSoKhach($khach)->fresh();
        $this->assertSame(20, $hoSo->diem_kha_dung);

        $doanhThuPos = app(DoanhThuService::class)->tongDoanhThuPos(now()->startOfDay(), now()->endOfDay(), $coSo->ma_co_so);
        $this->assertSame(200000.0, $doanhThuPos);

        $this->actingAs($owner)->get(route('quan-tri.bao-cao-doanh-thu.index', ['ma_co_so' => $coSo->ma_co_so]))
            ->assertOk()
            ->assertSee('Bán lẻ POS')
            ->assertSee('200.000 đ');
    }

    public function test_kho_sua_san_pham_ncc_va_nhap_nhieu_dong_hang_trong_mot_phieu(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);

        $sp1 = SanPham::create([
            'ma_co_so' => $coSo->ma_co_so,
            'sku' => 'SP1-'.$this->duyNhat(),
            'ten_san_pham' => 'Nước suối A',
            'don_vi' => 'chai',
            'gia_ban' => 10000,
            'gia_von' => 0,
            'ton_kho' => 0,
            'dang_hoat_dong' => true,
        ]);
        $sp2 = SanPham::create([
            'ma_co_so' => $coSo->ma_co_so,
            'sku' => 'SP2-'.$this->duyNhat(),
            'ten_san_pham' => 'Khăn lạnh B',
            'don_vi' => 'cái',
            'gia_ban' => 5000,
            'gia_von' => 0,
            'ton_kho' => 0,
            'dang_hoat_dong' => true,
        ]);
        $ncc = NhaCungCap::create([
            'ma_co_so' => $coSo->ma_co_so,
            'ten_ncc' => 'Đại lý cũ',
            'dang_hoat_dong' => true,
        ]);

        // Sửa sản phẩm & nhà cung cấp
        $this->actingAs($owner)->put(route('quan-tri.kho.san-pham.cap-nhat', $sp1), [
            'ten_san_pham' => 'Nước suối Aquafina',
            'don_vi' => 'chai',
            'gia_ban' => 12000,
            'ton_toi_thieu' => 10,
            'dang_hoat_dong' => 1,
        ])->assertRedirect();

        $this->actingAs($owner)->put(route('quan-tri.kho.ncc.cap-nhat', $ncc), [
            'ten_ncc' => 'Đại lý Nước Thủ Đức',
            'so_dien_thoai' => '0909111222',
            'dang_hoat_dong' => 1,
        ])->assertRedirect();

        $this->assertSame('Nước suối Aquafina', $sp1->fresh()->ten_san_pham);
        $this->assertSame(12000.0, (float) $sp1->fresh()->gia_ban);
        $this->assertSame('Đại lý Nước Thủ Đức', $ncc->fresh()->ten_ncc);

        // Lập 1 phiếu nhập gồm 2 mặt hàng
        $this->actingAs($owner)->post(route('quan-tri.kho.nhap'), [
            'ma_co_so' => $coSo->ma_co_so,
            'ma_ncc' => $ncc->ma_ncc,
            'phuong_thuc_thanh_toan' => 'CHUYEN_KHOAN',
            'dong_nhap' => [
                ['ma_san_pham' => $sp1->ma_san_pham, 'so_luong' => 20, 'don_gia_nhap' => 6000],
                ['ma_san_pham' => $sp2->ma_san_pham, 'so_luong' => 30, 'don_gia_nhap' => 2000],
            ],
        ])->assertRedirect();

        $this->assertSame(20, $sp1->fresh()->ton_kho);
        $this->assertSame(6000.0, (float) $sp1->fresh()->gia_von);
        $this->assertSame(30, $sp2->fresh()->ton_kho);
        $this->assertSame(2000.0, (float) $sp2->fresh()->gia_von);
    }

    public function test_quan_tri_loyalty_danh_gia_cong_khai_rbac_dong_va_ux_tab_bam_dong(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $san = $this->taoSan($coSo);
        $this->taoBangGiaDayDu($san);
        $staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $coSo->ma_co_so]);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        // 1. Owner tạo và sửa phần thưởng Loyalty
        $this->actingAs($owner)->post(route('quan-tri.loyalty.phan-thuong.luu'), [
            'ma_co_so' => $coSo->ma_co_so,
            'ten_phan_thuong' => 'Voucher 40k Test',
            'so_diem_can' => 80,
            'loai_giam' => 'SO_TIEN',
            'gia_tri_giam' => 40000,
            'so_ngay_hieu_luc' => 30,
        ])->assertRedirect();

        $pt = PhanThuong::where('ten_phan_thuong', 'Voucher 40k Test')->firstOrFail();
        $this->actingAs($owner)->put(route('quan-tri.loyalty.phan-thuong.cap-nhat', $pt), [
            'ten_phan_thuong' => 'Voucher 45k Updated',
            'so_diem_can' => 90,
            'gia_tri_giam' => 45000,
            'so_ngay_hieu_luc' => 45,
            'dang_hoat_dong' => 1,
        ])->assertRedirect();
        $this->assertSame('Voucher 45k Updated', $pt->fresh()->ten_phan_thuong);

        // 2. Đánh giá công khai hiện trên trang đặt sân
        $ngay = now()->addDays(4)->next(Carbon::THURSDAY)->toDateString();
        $don = app(DatSanService::class)->taoDonGiuCho($khach, [new KhungGioDat($san->ma_san, $ngay, '16:00', '17:00')]);
        DanhGia::create([
            'ma_don_dat' => $don->ma_don_dat,
            'ma_co_so' => $coSo->ma_co_so,
            'ma_khach_hang' => $khach->ma_nguoi_dung,
            'so_sao' => 5,
            'nhan_xet' => 'Mặt thảm cực êm và đèn rất sáng!',
            'bi_an' => false,
        ]);

        $this->get(route('dat-san.index', ['ma_co_so' => $coSo->ma_co_so]))
            ->assertOk()
            ->assertSee('Mặt thảm cực êm và đèn rất sáng!')
            ->assertSee('5.0/5');

        // 3. Giao diện gộp danh mục + thanh tab + click cả dòng ở Đơn đặt sân
        $this->actingAs($owner)->get(route('quan-tri.don-dat-san.index'))
            ->assertOk()
            ->assertSee('Đặt sân &amp; Vận hành', false)
            ->assertSee('role="tablist"', false)
            ->assertSee('data-row-href=', false)
            ->assertSee('Chi tiết / Xử lý');

        // 4. Kiểm chứng phân quyền động cho nhóm quyền mới gắn (bỏ kho.nhap khỏi STAFF -> chặn POST kho, vẫn cho GET kho)
        $vtOwner = VaiTro::with('quyens')->where('ma_code', VaiTro::OWNER)->firstOrFail();
        $vtStaff = VaiTro::with('quyens')->where('ma_code', VaiTro::STAFF)->firstOrFail();
        $vtCashier = VaiTro::with('quyens')->where('ma_code', VaiTro::CASHIER)->firstOrFail();
        $maQuyenKhoNhap = (int) Quyen::where('ma_code', 'kho.nhap')->value('ma_quyen');

        $this->actingAs($admin)->post(route('quan-tri.phan-quyen.cap-nhat'), [
            'quyen' => [
                $vtOwner->ma_vai_tro => $vtOwner->quyens->pluck('ma_quyen')->all(),
                $vtStaff->ma_vai_tro => $vtStaff->quyens->pluck('ma_quyen')->reject(fn ($id) => (int) $id === $maQuyenKhoNhap)->values()->all(),
                $vtCashier->ma_vai_tro => $vtCashier->quyens->pluck('ma_quyen')->all(),
            ],
        ])->assertRedirect();

        $this->actingAs($staff->fresh())->get(route('quan-tri.kho.index'))->assertOk();
        $this->actingAs($staff->fresh())->post(route('quan-tri.kho.ncc.luu'), [
            'ma_co_so' => $coSo->ma_co_so,
            'ten_ncc' => 'Không được phép',
        ])->assertForbidden();
    }
}

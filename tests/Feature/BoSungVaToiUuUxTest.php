<?php

namespace Tests\Feature;

use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Models\HoSoChuSan;
use App\Models\PhanThuong;
use App\Models\Quyen;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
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

        // 2. Chức năng đánh giá sân đã gỡ: trang đặt sân không còn khối đánh giá và route đánh giá trả 404
        $ngay = now()->addDays(4)->next(Carbon::THURSDAY)->toDateString();
        app(DatSanService::class)->taoDonGiuCho($khach, [new KhungGioDat($san->ma_san, $ngay, '16:00', '17:00')]);

        $this->get(route('dat-san.index', ['ma_co_so' => $coSo->ma_co_so]))
            ->assertOk()
            ->assertDontSee('Đánh giá từ người chơi');
        $this->actingAs($owner)->get('/quan-tri/danh-gia')->assertNotFound();

        // 3. Giao diện gộp danh mục + thanh tab + click cả dòng ở Đơn đặt sân
        $this->actingAs($owner)->get(route('quan-tri.don-dat-san.index'))
            ->assertOk()
            ->assertSee('Đặt sân &amp; Vận hành', false)
            ->assertSee('role="tablist"', false)
            ->assertSee('data-row-href=', false)
            ->assertSee('Chi tiết / Xử lý');

        // 4. Kiểm chứng phân quyền động (bỏ don.dat_quay khỏi STAFF -> chặn GET đặt tại quầy, vẫn cho GET đơn)
        $vtOwner = VaiTro::with('quyens')->where('ma_code', VaiTro::OWNER)->firstOrFail();
        $vtStaff = VaiTro::with('quyens')->where('ma_code', VaiTro::STAFF)->firstOrFail();
        $vtCashier = VaiTro::with('quyens')->where('ma_code', VaiTro::CASHIER)->firstOrFail();
        $maQuyenDatQuay = (int) Quyen::where('ma_code', 'don.dat_quay')->value('ma_quyen');

        $this->actingAs($admin)->post(route('quan-tri.phan-quyen.cap-nhat'), [
            'quyen' => [
                $vtOwner->ma_vai_tro => $vtOwner->quyens->pluck('ma_quyen')->all(),
                $vtStaff->ma_vai_tro => $vtStaff->quyens->pluck('ma_quyen')->reject(fn ($id) => (int) $id === $maQuyenDatQuay)->values()->all(),
                $vtCashier->ma_vai_tro => $vtCashier->quyens->pluck('ma_quyen')->all(),
            ],
        ])->assertRedirect();

        $this->actingAs($staff->fresh())->get(route('quan-tri.don-dat-san.index'))->assertOk();
        $this->actingAs($staff->fresh())->get(route('quan-tri.dat-san-quay.index'))->assertForbidden();
    }
}

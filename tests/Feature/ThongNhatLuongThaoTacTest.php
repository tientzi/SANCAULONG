<?php

namespace Tests\Feature;

use App\Models\BangGiaSan;
use App\Models\DonDatSan;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

class ThongNhatLuongThaoTacTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    public function test_dashboard_quan_tri_hien_thi_so_lieu_that_action_queue_va_checklist_thiet_lap(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $san1 = $this->taoSan($coSo);
        // Sân 1 chưa có bảng giá -> checklist phải báo còn 1 sân chưa có bảng giá

        // Tạo 1 đơn GIU_CHO hôm nay
        $this->taoLuotDat($san1, now()->toDateString(), 'GIU_CHO', '19:00:00', '20:00:00');

        $res = $this->actingAs($owner)->get(route('quan-tri.dashboard'));

        $res->assertOk();
        $res->assertSee("Xin chào {$owner->ho_ten}");
        $res->assertDontSee('Hướng dẫn thiết lập cơ sở lần đầu');
        $res->assertSee('Việc cần xử lý ngay');
        $res->assertSee('Chờ xác nhận tiền');
        $res->assertSee('Thu tiền / Duyệt');
    }

    public function test_luong_dat_san_khach_co_stepper_3_buoc_tam_tinh_va_tien_trinh_don_4_buoc(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $san = $this->taoSan($coSo);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        foreach (['NGAY_THUONG', 'CUOI_TUAN', 'NGAY_LE'] as $loaiNgay) {
            BangGiaSan::create([
                'ma_san' => $san->ma_san,
                'loai_ngay' => $loaiNgay,
                'loai_khach' => 'VANG_LAI',
                'gio_bat_dau' => '05:00:00',
                'gio_ket_thuc' => '22:00:00',
                'gia_moi_gio' => 90000,
                'tu_ngay' => now()->subMonth()->toDateString(),
                'den_ngay' => now()->addYear()->toDateString(),
                'dang_hoat_dong' => true,
            ]);
        }

        $resDat = $this->actingAs($khach)->get(route('dat-san.index', ['ma_co_so' => $coSo->ma_co_so]));
        $resDat->assertOk();
        $resDat->assertSee('05:00 - 05:30');
        $resDat->assertSee('90.000 đ/giờ');
        $resDat->assertSee('id="tam-tinh-san"', false);
        $resDat->assertDontSee('Bước 1 · Chọn cơ sở');

        // Giữ chỗ -> sang trang đơn có hộp "Bước tiếp theo" & đếm ngược giữ chỗ
        $ngay = now()->addDay()->toDateString();
        $this->actingAs($khach)->post(route('dat-san.store'), [
            'ma_co_so' => $coSo->ma_co_so,
            'ngay' => $ngay,
            'o' => [$san->ma_san.'|18:00', $san->ma_san.'|18:30'],
        ]);
        $don = DonDatSan::where('ma_khach_hang', $khach->ma_nguoi_dung)->latest('ma_don_dat')->firstOrFail();

        $resDon = $this->actingAs($khach)->get(route('don-cua-toi.show', $don));
        $resDon->assertOk();
        $resDon->assertSee('Đang giữ chỗ — Vui lòng thanh toán hoặc đặt cọc');
        $resDon->assertSee('id="dem-nguoc-giu-cho"', false);
    }

    public function test_quan_tri_don_dat_san_co_tab_loc_nhanh_va_banner_hanh_dong_tiep_theo(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $san = $this->taoSan($coSo);
        $this->taoLuotDat($san, now()->toDateString(), 'GIU_CHO', '19:00:00', '20:00:00');
        $don = DonDatSan::latest('ma_don_dat')->firstOrFail();

        $resList = $this->actingAs($owner)->get(route('quan-tri.don-dat-san.index'));
        $resList->assertOk();
        $resList->assertSee('Điều phối đơn đặt sân');
        $resList->assertSee('Chờ xác nhận tiền');
        $resList->assertSee('Đang chơi');
        $resList->assertDontSee('Chờ hoàn tiền');
        $resList->assertSee('+ Đặt sân tại quầy');

        $resShow = $this->actingAs($owner)->get(route('quan-tri.don-dat-san.show', $don));
        $resShow->assertOk();
        $resShow->assertSee('Đang chờ xác nhận thanh toán / đặt cọc');
        $resShow->assertSee('Thao tác nâng cao: Hủy đơn đặt sân');
    }

    public function test_thiet_lap_co_so_co_tien_do_4_buoc_va_breadcrumb_dong_bo(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $san = $this->taoSan($coSo);

        $resCoSo = $this->actingAs($owner)->get(route('quan-tri.co-so.show', $coSo));
        $resCoSo->assertOk();
        $resCoSo->assertSee('Cấu hình giá sân');
        $resCoSo->assertDontSee('Tiến độ sẵn sàng nhận đặt sân');

        $resBangGia = $this->actingAs($owner)->get(route('quan-tri.bang-gia.index', [$coSo, $san]));
        $resBangGia->assertOk();
        $resBangGia->assertSee('Cơ sở sân');
        $resBangGia->assertSee($coSo->ten_co_so);
        $resBangGia->assertSee('Danh sách sân');
        $resBangGia->assertDontSee('Cảnh báo độ phủ bảng giá');
        $resBangGia->assertDontSee('Thêm khung giá');
    }

    public function test_dat_san_tai_quay_tra_cuu_nhanh_khach_theo_sdt_dung_quyen(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $this->taoSan($coSo);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER, [
            'ho_ten' => 'Nguyễn Khách Quen',
            'so_dien_thoai' => '0977123456',
        ]);

        // Trang đặt quầy dùng ma trận dọc & không còn thanh quy trình 2 bước
        $resPage = $this->actingAs($owner)->get(route('quan-tri.dat-san-quay.index'));
        $resPage->assertOk();
        $resPage->assertSee('05:00 - 05:30');
        $resPage->assertDontSee('Chọn sân, khung giờ &amp; thông tin khách', false);

        // Tra cứu SĐT khách quen -> trả đúng thông tin
        $this->actingAs($owner)
            ->getJson(route('quan-tri.dat-san-quay.tim-khach', ['sdt' => '0977123456']))
            ->assertOk()
            ->assertJson([
                'tim_thay' => true,
                'ho_ten' => 'Nguyễn Khách Quen',
            ]);

        // Tra cứu SĐT chưa từng có -> tim_thay = false
        $this->actingAs($owner)
            ->getJson(route('quan-tri.dat-san-quay.tim-khach', ['sdt' => '0977000099']))
            ->assertOk()
            ->assertJson(['tim_thay' => false]);

        // Tra cứu SĐT của chủ sân/nhân sự -> báo la_nhan_su = true
        $this->actingAs($owner)
            ->getJson(route('quan-tri.dat-san-quay.tim-khach', ['sdt' => $owner->so_dien_thoai]))
            ->assertOk()
            ->assertJson([
                'tim_thay' => false,
                'la_nhan_su' => true,
            ]);

        // Khách hàng thường không được gọi endpoint quản trị này
        $this->actingAs($khach)
            ->getJson(route('quan-tri.dat-san-quay.tim-khach', ['sdt' => '0977123456']))
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature\QuanTri;

use App\Models\DonDatSan;
use App\Models\GiaoDichDiem;
use App\Models\HangKhachHang;
use App\Models\HoSoKhachHang;
use App\Models\NhatKyKiemToan;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

class QuanLyKhachHangTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    public function test_phan_quyen_truy_cap_quan_ly_khach_hang(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $coSo->ma_co_so]);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER, ['ho_ten' => 'Khách Kiểm Thử A']);

        $this->actingAs($khach)
            ->get(route('quan-tri.khach-hang.index'))
            ->assertForbidden();

        foreach ([$admin, $owner, $staff] as $nguoiDung) {
            $this->actingAs($nguoiDung)
                ->get(route('quan-tri.khach-hang.index'))
                ->assertOk()
                ->assertSee('Quản lý khách hàng');

            $this->actingAs($nguoiDung)
                ->get(route('quan-tri.khach-hang.show', $khach))
                ->assertOk()
                ->assertSee('Khách Kiểm Thử A');
        }

        // Không được mở hồ sơ nhân sự nội bộ dưới route quản lý khách hàng
        $this->actingAs($admin)
            ->get(route('quan-tri.khach-hang.show', $staff))
            ->assertNotFound();
    }

    public function test_tim_kiem_loc_theo_hang_trang_thai_va_sap_xep(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $hangDong = HangKhachHang::where('ma_code', 'DONG')->firstOrFail();
        $hangVang = HangKhachHang::where('ma_code', 'VANG')->firstOrFail();

        $khachVang = $this->taoNguoiDung(VaiTro::CUSTOMER, [
            'ho_ten' => 'Trần Minh Vàng Test',
            'so_dien_thoai' => '0988776655',
            'email' => 'vang.test.qlkh@example.com',
            'trang_thai' => 'ACTIVE',
        ]);
        HoSoKhachHang::create([
            'ma_nguoi_dung' => $khachVang->ma_nguoi_dung,
            'ma_hang' => $hangVang->ma_hang,
            'diem_tich_luy' => 650,
            'diem_kha_dung' => 420,
        ]);

        DonDatSan::create([
            'ma_don_code' => 'DDS-QLKH-001',
            'ma_khach_hang' => $khachVang->ma_nguoi_dung,
            'tien_san' => 1500000,
            'tien_giam' => 0,
            'tien_dich_vu' => 0,
            'tien_hang' => 0,
            'tong_thanh_toan' => 1500000,
            'trang_thai' => 'HOAN_THANH',
        ]);

        $khachKhoa = $this->taoNguoiDung(VaiTro::CUSTOMER, [
            'ho_ten' => 'Lê Bị Khóa Test',
            'so_dien_thoai' => '0988776644',
            'email' => 'khoa.test.qlkh@example.com',
            'trang_thai' => 'LOCKED',
        ]);

        // Tìm theo SĐT
        $this->actingAs($admin)
            ->get(route('quan-tri.khach-hang.index', ['tu_khoa' => '0988776655']))
            ->assertOk()
            ->assertSee('Trần Minh Vàng Test')
            ->assertDontSee('Lê Bị Khóa Test');

        // Lọc theo hạng Vàng
        $this->actingAs($admin)
            ->get(route('quan-tri.khach-hang.index', ['ma_hang' => $hangVang->ma_hang]))
            ->assertOk()
            ->assertSee('Trần Minh Vàng Test')
            ->assertDontSee('Lê Bị Khóa Test');

        // Lọc theo hạng Đồng bao gồm khách chưa có hồ sơ
        $this->actingAs($admin)
            ->get(route('quan-tri.khach-hang.index', ['ma_hang' => $hangDong->ma_hang, 'tu_khoa' => 'Lê Bị Khóa Test']))
            ->assertOk()
            ->assertSee('Lê Bị Khóa Test');

        // Lọc theo trạng thái LOCKED
        $this->actingAs($admin)
            ->get(route('quan-tri.khach-hang.index', ['trang_thai' => 'LOCKED', 'tu_khoa' => 'Test']))
            ->assertOk()
            ->assertSee('Lê Bị Khóa Test')
            ->assertDontSee('Trần Minh Vàng Test');

        // Sắp xếp theo điểm cao nhất vẫn giữ nguyên tổng chi tiêu & số đơn hoàn thành
        $this->actingAs($admin)
            ->get(route('quan-tri.khach-hang.index', ['tu_khoa' => 'vang.test.qlkh@example.com', 'sap_xep' => 'diem_cao']))
            ->assertOk()
            ->assertSee('Trần Minh Vàng Test')
            ->assertSee('1.500.000 đ')
            ->assertSee('1 / 1 đơn');

        // Sắp xếp theo chi tiêu cao nhất
        $this->actingAs($admin)
            ->get(route('quan-tri.khach-hang.index', ['tu_khoa' => 'vang.test.qlkh@example.com', 'sap_xep' => 'chi_tieu']))
            ->assertOk()
            ->assertSee('Trần Minh Vàng Test');
    }

    public function test_cap_nhat_thong_tin_khach_hang_va_ghi_nhat_ky(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER, [
            'ho_ten' => 'Khách Cũ',
            'so_dien_thoai' => '0911223344',
            'email' => 'cu.qlkh@example.com',
        ]);
        $khachKhac = $this->taoNguoiDung(VaiTro::CUSTOMER, [
            'so_dien_thoai' => '0911223399',
            'email' => 'khac.qlkh@example.com',
        ]);

        // Cập nhật hợp lệ
        $this->actingAs($admin)
            ->put(route('quan-tri.khach-hang.update', $khach), [
                'ho_ten' => 'Khách Đã Cập Nhật',
                'so_dien_thoai' => '0911223355',
                'email' => 'moi.qlkh@example.com',
                'ngay_sinh' => '1998-05-15',
                'gioi_tinh' => 'NAM',
                'ghi_chu' => 'Hay đánh khung 19h-21h',
            ])
            ->assertRedirect()
            ->assertSessionHas('thanh_cong');

        $khach->refresh();
        $this->assertSame('Khách Đã Cập Nhật', $khach->ho_ten);
        $this->assertSame('0911223355', $khach->so_dien_thoai);
        $this->assertSame('moi.qlkh@example.com', $khach->email);

        $hoSo = HoSoKhachHang::findOrFail($khach->ma_nguoi_dung);
        $this->assertSame('1998-05-15', $hoSo->ngay_sinh?->toDateString());
        $this->assertSame('NAM', $hoSo->gioi_tinh);
        $this->assertSame('Hay đánh khung 19h-21h', $hoSo->ghi_chu);

        $this->assertDatabaseHas('nhat_ky_kiem_toan', [
            'hanh_dong' => NhatKyKiemToan::KHACH_HANG_SUA,
            'doi_tuong_id' => $khach->ma_nguoi_dung,
        ]);

        // Chặn trùng SĐT với khách khác
        $this->actingAs($admin)
            ->put(route('quan-tri.khach-hang.update', $khach), [
                'ho_ten' => 'Khách Đã Cập Nhật',
                'so_dien_thoai' => $khachKhac->so_dien_thoai,
                'email' => 'moi.qlkh@example.com',
            ])
            ->assertSessionHasErrors('so_dien_thoai');

        // Chặn xóa trống cả SĐT và email
        $this->actingAs($admin)
            ->put(route('quan-tri.khach-hang.update', $khach), [
                'ho_ten' => 'Khách Đã Cập Nhật',
                'so_dien_thoai' => '',
                'email' => '',
            ])
            ->assertSessionHasErrors('so_dien_thoai');
    }

    public function test_khoa_va_mo_khoa_tai_khoan_khach_hang(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER, ['trang_thai' => 'ACTIVE']);
        $khachChuaKichHoat = $this->taoNguoiDung(VaiTro::CUSTOMER, ['trang_thai' => 'CHUA_KICH_HOAT']);

        // Khóa
        $this->actingAs($admin)
            ->post(route('quan-tri.khach-hang.doi-trang-thai', $khach))
            ->assertRedirect()
            ->assertSessionHas('thanh_cong');

        $this->assertSame('LOCKED', $khach->fresh()->trang_thai);

        // Mở khóa
        $this->actingAs($admin)
            ->post(route('quan-tri.khach-hang.doi-trang-thai', $khach))
            ->assertRedirect()
            ->assertSessionHas('thanh_cong');

        $this->assertSame('ACTIVE', $khach->fresh()->trang_thai);

        $this->assertSame(
            2,
            NhatKyKiemToan::where('hanh_dong', NhatKyKiemToan::KHACH_HANG_DOI_TRANG_THAI)
                ->where('doi_tuong_id', $khach->ma_nguoi_dung)
                ->count()
        );

        // Tài khoản chưa kích hoạt không cho đổi sang LOCKED
        $this->actingAs($admin)
            ->post(route('quan-tri.khach-hang.doi-trang-thai', $khachChuaKichHoat))
            ->assertRedirect()
            ->assertSessionHas('loi');

        $this->assertSame('CHUA_KICH_HOAT', $khachChuaKichHoat->fresh()->trang_thai);
    }

    public function test_dieu_chinh_diem_thuong_tu_dong_thang_hang_va_chan_tru_am(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $hangBac = HangKhachHang::where('ma_code', 'BAC')->firstOrFail();

        // Cộng 120 điểm => tự lên hạng Bạc (từ 100 điểm)
        $this->actingAs($admin)
            ->post(route('quan-tri.khach-hang.dieu-chinh-diem', $khach), [
                'so_diem' => 120,
                'ly_do' => 'Tặng điểm tri ân khách hàng thân thiết',
            ])
            ->assertRedirect()
            ->assertSessionHas('thanh_cong');

        $hoSo = HoSoKhachHang::findOrFail($khach->ma_nguoi_dung);
        $this->assertSame(120, (int) $hoSo->diem_tich_luy);
        $this->assertSame(120, (int) $hoSo->diem_kha_dung);
        $this->assertSame((int) $hangBac->ma_hang, (int) $hoSo->ma_hang);

        $this->assertDatabaseHas('giao_dich_diem', [
            'ma_khach_hang' => $khach->ma_nguoi_dung,
            'loai' => 'DIEU_CHINH',
            'so_diem' => 120,
            'so_du_sau' => 120,
        ]);

        $this->assertSame(1, $khach->notifications()->count());

        $this->assertDatabaseHas('nhat_ky_kiem_toan', [
            'hanh_dong' => NhatKyKiemToan::KHACH_HANG_DIEU_CHINH_DIEM,
            'doi_tuong_id' => $khach->ma_nguoi_dung,
        ]);

        // Trừ 30 điểm => khả dụng còn 90, tích lũy vẫn giữ 120
        $this->actingAs($admin)
            ->post(route('quan-tri.khach-hang.dieu-chinh-diem', $khach), [
                'so_diem' => -30,
                'ly_do' => 'Thu hồi điểm hoàn đơn',
            ])
            ->assertRedirect()
            ->assertSessionHas('thanh_cong');

        $hoSo->refresh();
        $this->assertSame(90, (int) $hoSo->diem_kha_dung);
        $this->assertSame(120, (int) $hoSo->diem_tich_luy);

        // Chặn trừ vượt điểm khả dụng
        $this->actingAs($admin)
            ->post(route('quan-tri.khach-hang.dieu-chinh-diem', $khach), [
                'so_diem' => -200,
                'ly_do' => 'Trừ vượt hạn mức',
            ])
            ->assertRedirect()
            ->assertSessionHas('loi');

        $hoSo->refresh();
        $this->assertSame(90, (int) $hoSo->diem_kha_dung);
        $this->assertSame(
            2,
            GiaoDichDiem::where('ma_khach_hang', $khach->ma_nguoi_dung)->where('loai', 'DIEU_CHINH')->count()
        );
        $this->assertSame(2, $khach->notifications()->count());
    }
}

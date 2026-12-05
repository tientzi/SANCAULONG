<?php

namespace Tests\Feature\Auth;

use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

class DangKyTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private function duLieu(string $matKhau): array
    {
        return [
            'ho_ten' => 'Khách Test',
            'so_dien_thoai' => '0988'.random_int(100000, 999999),
            'email' => 'dangky'.uniqid().'@test.local',
            'mat_khau' => $matKhau,
            'mat_khau_confirmation' => $matKhau,
        ];
    }

    public function test_mat_khau_duoi_8_ky_tu_bi_tu_choi(): void
    {
        $du = $this->duLieu('1234567');

        $this->post(route('dang-ky.xu-ly'), $du)->assertSessionHasErrors('mat_khau');
        $this->assertDatabaseMissing('nguoi_dung', ['email' => $du['email']]);
    }

    public function test_mat_khau_du_8_ky_tu_dang_ky_thanh_cong_va_la_khach_hang(): void
    {
        $du = $this->duLieu('12345678');

        $this->post(route('dang-ky.xu-ly'), $du)->assertRedirect(route('trang-chu'));

        $nguoiDung = NguoiDung::where('email', $du['email'])->firstOrFail();
        $this->assertTrue($nguoiDung->isCustomer());
        $this->assertAuthenticatedAs($nguoiDung);
    }

    public function test_dang_ky_trung_sdt_tao_tai_quay_kich_hoat_va_dang_nhap_ngay(): void
    {
        $khachTaiQuay = $this->taoNguoiDung(VaiTro::CUSTOMER, [
            'so_dien_thoai' => '0966111222',
            'email' => null,
            'mat_khau_hash' => null,
            'trang_thai' => 'CHUA_KICH_HOAT',
        ]);

        $this->post(route('dang-ky.xu-ly'), [
            'ho_ten' => 'Khách Kích Hoạt Ngay',
            'so_dien_thoai' => '0966111222',
            'email' => 'kichhoatngay@test.local',
            'mat_khau' => 'MatKhau123',
            'mat_khau_confirmation' => 'MatKhau123',
        ])->assertRedirect(route('trang-chu'));

        $khachTaiQuay->refresh();
        $this->assertSame('ACTIVE', $khachTaiQuay->trang_thai);
        $this->assertSame('kichhoatngay@test.local', $khachTaiQuay->email);
        $this->assertAuthenticatedAs($khachTaiQuay);
    }
}

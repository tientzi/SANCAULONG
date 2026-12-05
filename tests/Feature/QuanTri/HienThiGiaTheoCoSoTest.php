<?php

namespace Tests\Feature\QuanTri;

use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DongGiaCoSoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

class HienThiGiaTheoCoSoTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    public function test_co_so_index_hien_thi_gia_rieng_tung_co_so_va_giu_co_so_sau_khi_luu(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo1 = $this->taoCoSo($owner, ['ten_co_so' => 'Cơ sở Giá A', 'phan_tram_giam_co_dinh' => 10]);
        $coSo2 = $this->taoCoSo($owner, ['ten_co_so' => 'Cơ sở Giá B', 'phan_tram_giam_co_dinh' => 15]);
        $this->taoSan($coSo1);
        $this->taoSan($coSo2);

        $dongGia = app(DongGiaCoSoService::class);
        $dongGia->apDungDongGia($coSo1, '16:00', 55000, 80000);
        $dongGia->apDungDongGia($coSo2, '17:00', 70000, 110000);

        // Khi chọn "Tất cả cơ sở", hiển thị khoảng giá min-max và từng cơ sở trong bảng
        $this->actingAs($owner)
            ->get(route('quan-tri.co-so.index'))
            ->assertOk()
            ->assertSee('55.000 – 70.000 đ/giờ')
            ->assertSee('80.000 – 110.000 đ/giờ')
            ->assertSee('10% – 15%')
            ->assertSee('55.000đ')
            ->assertSee('70.000đ');

        // Cập nhật giá riêng cơ sở 2 => sau redirect giữ nguyên cơ sở 2 và hiện đúng giá mới
        $this->actingAs($owner)
            ->from(route('quan-tri.co-so.index'))
            ->followingRedirects()
            ->post(route('quan-tri.co-so.dong-gia-chung'), [
                'ma_co_so' => $coSo2->ma_co_so,
                'gio_bat_dau_cao_diem' => '17:00',
                'gia_gio_thuong' => 75000,
                'gia_gio_cao_diem' => 115000,
                'phan_tram_giam_co_dinh' => 12,
            ])
            ->assertOk()
            ->assertSee('75.000 đ/giờ')
            ->assertSee('115.000 đ/giờ')
            ->assertSee('value="75000"', false)
            ->assertSee('value="115000"', false);
    }

    public function test_lich_co_dinh_hien_thi_phan_tram_giam_theo_co_so_va_giu_co_so_sau_khi_luu(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo1 = $this->taoCoSo($owner, ['ten_co_so' => 'Cơ sở Cố Định 1', 'phan_tram_giam_co_dinh' => 10]);
        $coSo2 = $this->taoCoSo($owner, ['ten_co_so' => 'Cơ sở Cố Định 2', 'phan_tram_giam_co_dinh' => 15]);
        $this->taoSan($coSo1);
        $this->taoSan($coSo2);

        $this->actingAs($owner)
            ->get(route('quan-tri.lich-co-dinh.index'))
            ->assertOk()
            ->assertSee('10% – 15%');

        $this->actingAs($owner)
            ->from(route('quan-tri.lich-co-dinh.index'))
            ->followingRedirects()
            ->post(route('quan-tri.lich-co-dinh.cau-hinh-giam'), [
                'ma_co_so' => $coSo2->ma_co_so,
                'phan_tram_giam_co_dinh' => 20,
            ])
            ->assertOk()
            ->assertSee('id="lcd_badge_giam" class="text-purple-700">20%</strong>', false)
            ->assertSee('value="20"', false);
    }

    public function test_co_so_mo_den_24_gio_dem_dong_bo_bang_gia_va_dat_san_duoc_den_24_00(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $coSo = $this->taoCoSo($owner, [
            'ten_co_so' => 'Sân Đêm 24h',
            'gio_mo_cua' => '05:00:00',
            'gio_dong_cua' => '22:00:00',
        ]);
        $san = $this->taoSan($coSo);
        app(DongGiaCoSoService::class)->apDungDongGia($coSo, '16:00', 59000, 80000);

        $this->actingAs($owner)
            ->put(route('quan-tri.co-so.update', $coSo), [
                'ma_co_so_code' => $coSo->ma_co_so_code,
                'ten_co_so' => $coSo->ten_co_so,
                'dia_chi' => $coSo->dia_chi,
                'phuong_xa' => $coSo->phuong_xa,
                'tinh_thanh' => $coSo->tinh_thanh,
                'so_dien_thoai' => $coSo->so_dien_thoai,
                'gio_mo_cua' => '05:00',
                'gio_dong_cua' => '24:00',
                'dang_hoat_dong' => '1',
            ])
            ->assertRedirect(route('quan-tri.co-so.index'));

        $coSo->refresh();
        $this->assertSame('24:00:00', $coSo->gio_dong_cua);

        $ngay = now()->addDays(2)->toDateString();
        $this->actingAs($khach)
            ->get(route('dat-san.index', ['ma_co_so' => $coSo->ma_co_so, 'ngay' => $ngay]))
            ->assertOk()
            ->assertSee('23:30 - 24:00')
            ->assertSee('16:00–24:00')
            ->assertDontSee('Đánh giá từ người chơi');

        // Đặt khung 23:00 - 24:00 thành công và tính đúng giá cao điểm 80.000đ
        $don = app(DatSanService::class)->taoDonGiuCho(
            $khach,
            [new KhungGioDat($san->ma_san, $ngay, '23:00', '24:00')],
        );
        $this->assertSame(80000.0, (float) $don->tien_san);
    }
}

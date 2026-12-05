<?php

namespace Tests\Feature\QuanTri;

use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Ma trận phân quyền khu vực /quan-tri theo vai trò.
 * (Chuyển từ smoke test thủ công ở mục 3.1 của báo cáo.)
 */
class PhanQuyenQuanTriTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private NguoiDung $chuSan;
    private CoSoSan $coSo;
    private San $san;

    protected function setUp(): void
    {
        parent::setUp();

        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->chuSan);
        $this->san = $this->taoSan($this->coSo);
    }

    /** @return array<string, string> tên trang => URL */
    private function cacTrang(): array
    {
        $c = $this->coSo->ma_co_so;
        $s = $this->san->ma_san;

        return [
            'dashboard' => '/quan-tri',
            'co-so index' => '/quan-tri/co-so',
            'co-so show' => "/quan-tri/co-so/{$c}",
            'san index' => "/quan-tri/co-so/{$c}/san",
            'san show' => "/quan-tri/co-so/{$c}/san/{$s}",
            'bang-gia index' => "/quan-tri/co-so/{$c}/san/{$s}/bang-gia",
            'khuyen-mai index' => '/quan-tri/khuyen-mai',
            // các trang thêm mới (STAFF bị chặn)
            'co-so create' => '/quan-tri/co-so/them-moi',
            'san create' => "/quan-tri/co-so/{$c}/san/them-moi",
            'bang-gia create' => "/quan-tri/co-so/{$c}/san/{$s}/bang-gia/them-moi",
            'khuyen-mai create' => '/quan-tri/khuyen-mai/them-moi',
        ];
    }

    private function trangThem(): array
    {
        return ['co-so create', 'san create', 'bang-gia create', 'khuyen-mai create'];
    }

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        foreach ($this->cacTrang() as $ten => $url) {
            $this->get($url)->assertRedirect(route('dang-nhap'), "Trang {$ten}");
        }
    }

    public function test_khach_hang_bi_chan_403_o_moi_trang_quan_tri(): void
    {
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        foreach ($this->cacTrang() as $ten => $url) {
            $this->actingAs($khach)->get($url)->assertForbidden("Trang {$ten}");
        }
    }

    public function test_nhan_vien_xem_duoc_nhung_khong_vao_duoc_trang_them_moi(): void
    {
        $staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);

        foreach ($this->cacTrang() as $ten => $url) {
            $res = $this->actingAs($staff)->get($url);
            in_array($ten, $this->trangThem(), true)
                ? $res->assertForbidden("Trang {$ten}")
                : $res->assertOk("Trang {$ten}");
        }
    }

    public function test_admin_vao_duoc_moi_trang(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);

        foreach ($this->cacTrang() as $ten => $url) {
            $this->actingAs($admin)->get($url)->assertOk("Trang {$ten}");
        }
    }

    public function test_chu_san_vao_duoc_moi_trang_cua_co_so_cua_minh(): void
    {
        foreach ($this->cacTrang() as $ten => $url) {
            $this->actingAs($this->chuSan)->get($url)->assertOk("Trang {$ten}");
        }
    }

    public function test_chu_san_khac_khong_truy_cap_duoc_co_so_cua_nguoi_khac(): void
    {
        $chuKhac = $this->taoNguoiDung(VaiTro::OWNER);
        $c = $this->coSo->ma_co_so;
        $s = $this->san->ma_san;

        foreach ([
            "/quan-tri/co-so/{$c}",
            "/quan-tri/co-so/{$c}/chinh-sua",
            "/quan-tri/co-so/{$c}/san",
            "/quan-tri/co-so/{$c}/san/{$s}",
            "/quan-tri/co-so/{$c}/san/{$s}/chinh-sua",
            "/quan-tri/co-so/{$c}/san/{$s}/bang-gia",
            "/quan-tri/co-so/{$c}/san/{$s}/bang-gia/them-moi",
        ] as $url) {
            $this->actingAs($chuKhac)->get($url)->assertForbidden($url);
        }

        // Danh sách cơ sở của chủ khác không được lộ cơ sở của người khác.
        $this->actingAs($chuKhac)->get('/quan-tri/co-so')
            ->assertOk()
            ->assertDontSee($this->coSo->ten_co_so);
    }

    public function test_route_ngay_dac_biet_da_go_tra_ve_404(): void
    {
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);

        $this->actingAs($admin)->get('/quan-tri/ngay-dac-biet')->assertNotFound();
        $this->actingAs($admin)->get('/quan-tri/ngay-dac-biet/them-moi')->assertNotFound();
    }

    public function test_helper_coQuyenTrenCoSo_theo_tung_vai_tro(): void
    {
        $coSoKhac = $this->taoCoSo($this->taoNguoiDung(VaiTro::OWNER));
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $staffChuaGan = $this->taoNguoiDung(VaiTro::STAFF);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        $this->assertTrue($admin->coQuyenTrenCoSo($this->coSo));
        $this->assertTrue($admin->coQuyenTrenCoSo($coSoKhac));

        $this->assertTrue($this->chuSan->coQuyenTrenCoSo($this->coSo));
        $this->assertFalse($this->chuSan->coQuyenTrenCoSo($coSoKhac));

        $this->assertTrue($staff->coQuyenTrenCoSo($this->coSo));
        $this->assertFalse($staff->coQuyenTrenCoSo($coSoKhac));
        $this->assertFalse($staffChuaGan->coQuyenTrenCoSo($this->coSo));

        $this->assertFalse($khach->coQuyenTrenCoSo($this->coSo));

        // Quan hệ
        $this->assertTrue($staff->coSo->is($this->coSo));
        $this->assertTrue($this->coSo->nhanVien->contains($staff));
    }
}

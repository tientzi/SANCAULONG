<?php

namespace Tests\Feature;

use App\Models\BangGiaSan;
use App\Models\ChiTietDatSan;
use App\Models\DanhSachCho;
use App\Models\DonDatSan;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

class ToiUuDatSanVaUxTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private function taoDuLieuCoBan(): array
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $san1 = $this->taoSan($coSo);
        $san2 = $this->taoSan($coSo);

        foreach ([$san1, $san2] as $san) {
            foreach (['NGAY_THUONG', 'CUOI_TUAN', 'NGAY_LE'] as $loaiNgay) {
                BangGiaSan::create([
                    'ma_san' => $san->ma_san,
                    'loai_ngay' => $loaiNgay,
                    'loai_khach' => 'VANG_LAI',
                    'gio_bat_dau' => '05:00:00',
                    'gio_ket_thuc' => '22:00:00',
                    'gia_moi_gio' => 100000,
                    'tu_ngay' => now()->subMonth()->toDateString(),
                    'den_ngay' => now()->addYear()->toDateString(),
                    'dang_hoat_dong' => true,
                ]);
            }
        }

        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $admin = $this->taoNguoiDung(VaiTro::ADMIN);

        return compact('coSo', 'san1', 'san2', 'khach', 'admin', 'owner');
    }

    public function test_trang_dat_san_dung_calendar_thanh_chon_nhanh_toast_va_modal(): void
    {
        $duLieu = $this->taoDuLieuCoBan();

        $res = $this->actingAs($duLieu['khach'])->get(route('dat-san.index', [
            'ma_co_so' => $duLieu['coSo']->ma_co_so,
        ]));

        $res->assertOk();
        $res->assertSee('type="date"', false);
        $res->assertDontSee('<select id="ngay"', false);
        $res->assertSee('id="chon_nhanh_tu"', false);
        $res->assertSee('id="chon_nhanh_den"', false);
        $res->assertSee('+ Thêm khung giờ');
        $res->assertSee('id="toast-container"', false);
        $res->assertSee('id="global-confirm-modal"', false);
    }

    public function test_trang_dat_san_quay_dung_calendar_va_rang_buoc_sdt(): void
    {
        $duLieu = $this->taoDuLieuCoBan();

        $res = $this->actingAs($duLieu['admin'])->get(route('quan-tri.dat-san-quay.index', [
            'ma_co_so' => $duLieu['coSo']->ma_co_so,
        ]));

        $res->assertOk();
        $res->assertSee('type="date"', false);
        $res->assertDontSee('<select id="ngay"', false);
        $res->assertSee('pattern="0[0-9]{9,10}"', false);
        $res->assertSee('id="toast-container"', false);
        $res->assertSee('id="global-confirm-modal"', false);
    }

    public function test_khach_co_the_dat_nhieu_khung_gio_trong_mot_ngay(): void
    {
        $duLieu = $this->taoDuLieuCoBan();
        $ngay = now()->addDay()->toDateString();

        // Chọn 2 khung giờ tách rời trên cùng Sân 1 (14:00-15:00 và 18:00-19:00) + 1 khung trên Sân 2 (19:00-20:00)
        $res = $this->actingAs($duLieu['khach'])->post(route('dat-san.store'), [
            'ma_co_so' => $duLieu['coSo']->ma_co_so,
            'ngay' => $ngay,
            'o' => [
                $duLieu['san1']->ma_san.'|14:00',
                $duLieu['san1']->ma_san.'|14:30',
                $duLieu['san1']->ma_san.'|18:00',
                $duLieu['san1']->ma_san.'|18:30',
                $duLieu['san2']->ma_san.'|19:00',
                $duLieu['san2']->ma_san.'|19:30',
            ],
        ]);

        $don = DonDatSan::where('ma_khach_hang', $duLieu['khach']->ma_nguoi_dung)
            ->latest('ma_don_dat')
            ->first();
        $this->assertNotNull($don);
        $res->assertRedirect(route('don-cua-toi.show', $don));

        $chiTiets = ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)
            ->orderBy('ma_san')
            ->orderBy('gio_bat_dau')
            ->get();

        $this->assertCount(3, $chiTiets);
        $this->assertSame('14:00:00', $chiTiets[0]->gio_bat_dau);
        $this->assertSame('15:00:00', $chiTiets[0]->gio_ket_thuc);
        $this->assertSame('18:00:00', $chiTiets[1]->gio_bat_dau);
        $this->assertSame('19:00:00', $chiTiets[1]->gio_ket_thuc);
        $this->assertSame('19:00:00', $chiTiets[2]->gio_bat_dau);
        $this->assertSame('20:00:00', $chiTiets[2]->gio_ket_thuc);

        // Trang chi tiết đơn sử dụng popup modal xác nhận hủy có gắn lý do hủy
        $showRes = $this->actingAs($duLieu['khach'])->get(route('don-cua-toi.show', $don));
        $showRes->assertOk();
        $showRes->assertSee('data-confirm-reason-field="ly_do_huy"', false);
        $showRes->assertDontSee('return confirm(', false);
    }

    public function test_danh_sach_cho_dung_dropdown_gio_va_popup_huy_cho(): void
    {
        $duLieu = $this->taoDuLieuCoBan();
        $ngay = now()->addDay()->toDateString();

        DanhSachCho::create([
            'ma_khach_hang' => $duLieu['khach']->ma_nguoi_dung,
            'ma_co_so' => $duLieu['coSo']->ma_co_so,
            'ma_san' => $duLieu['san1']->ma_san,
            'ngay_choi' => $ngay,
            'gio_bat_dau' => '18:00:00',
            'gio_ket_thuc' => '19:00:00',
            'trang_thai' => 'DANG_CHO',
        ]);

        $res = $this->actingAs($duLieu['khach'])->get(route('danh-sach-cho.index'));

        $res->assertOk();
        $res->assertSee('<select id="cho_gio_bat_dau" name="gio_bat_dau"', false);
        $res->assertSee('<select id="cho_gio_ket_thuc" name="gio_ket_thuc"', false);
        $res->assertDontSee('<input type="text" name="gio_bat_dau"', false);
        $res->assertSee('data-confirm-title="Xác nhận hủy chờ sân"', false);
    }

    public function test_khong_con_hop_thoai_confirm_mac_dinh_trong_blade_views(): void
    {
        $viewRoot = resource_path('views');
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewRoot));
        $conConfirm = [];

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $content = file_get_contents($file->getPathname());
                if (str_contains($content, 'return confirm(')) {
                    $conConfirm[] = $file->getPathname();
                }
            }
        }

        $this->assertSame([], $conConfirm, 'Vẫn còn dùng onsubmit="return confirm(...)" ở: '.implode(', ', $conConfirm));
    }
}

<?php

namespace Tests\Feature;

use App\Mail\DatLaiMatKhauMail;
use App\Models\BangGiaSan;
use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Models\HoSoKhachHang;
use App\Models\PhanThuong;
use App\Models\VaiTro;
use App\Services\ChamSoc\TichDiemService;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\TrangThaiDonService;
use App\Services\DatSan\XacNhanThanhToanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

class NangCapDot2Test extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private function taoSanGiaChuan60_80(): array
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $this->moCa($owner, $coSo);
        $san = $this->taoSan($coSo);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        foreach (['NGAY_THUONG', 'CUOI_TUAN'] as $loaiNgay) {
            foreach (['VANG_LAI', 'CO_DINH'] as $loaiKhach) {
                BangGiaSan::create([
                    'ma_san' => $san->ma_san,
                    'loai_ngay' => $loaiNgay,
                    'loai_khach' => $loaiKhach,
                    'gio_bat_dau' => '05:00:00',
                    'gio_ket_thuc' => '16:00:00',
                    'gia_moi_gio' => 60000,
                    'dang_hoat_dong' => true,
                ]);
                BangGiaSan::create([
                    'ma_san' => $san->ma_san,
                    'loai_ngay' => $loaiNgay,
                    'loai_khach' => $loaiKhach,
                    'gio_bat_dau' => '16:00:00',
                    'gio_ket_thuc' => '22:00:00',
                    'gia_moi_gio' => 80000,
                    'dang_hoat_dong' => true,
                ]);
            }
        }

        return compact('owner', 'coSo', 'san', 'khach');
    }

    public function test_tinh_tien_xuyen_gio_thuong_cao_diem_va_ngay_le_cong_20_phan_tram(): void
    {
        $d = $this->taoSanGiaChuan60_80();
        $ngayThuong = now()->addDays(3)->next(Carbon::WEDNESDAY)->toDateString();

        // Đặt 15:00 - 17:00 (1h giờ thường 60k + 1h cao điểm 80k = 140.000đ)
        $donThuong = app(DatSanService::class)->taoDonGiuCho($d['khach'], [
            new KhungGioDat($d['san']->ma_san, $ngayThuong, '15:00', '17:00'),
        ]);
        $this->assertEquals(140000.0, (float) $donThuong->tien_san);

        // Ngày lễ khác: tự động nhân +20% (1h * 72k + 1h * 96k = 168.000đ)
        $ngayLe = Carbon::parse($ngayThuong)->addDay()->toDateString();
        $this->taoNgayDacBiet($d['coSo'], $ngayLe, ['ten_ngay' => 'Lễ Test', 'ap_dung_gia_ngay_le' => true]);

        $donLe = app(DatSanService::class)->taoDonGiuCho($d['khach'], [
            new KhungGioDat($d['san']->ma_san, $ngayLe, '15:00', '17:00'),
        ]);
        $this->assertEquals(168000.0, (float) $donLe->tien_san);

        // Trang đặt sân ngày lễ hiển thị giá niêm yết +20% (72.000 đ/giờ & 96.000 đ/giờ)
        $resLe = $this->actingAs($d['khach'])->get(route('dat-san.index', [
            'ma_co_so' => $d['coSo']->ma_co_so,
            'ngay' => $ngayLe,
        ]));
        $resLe->assertOk();
        $resLe->assertSee('Ngày lễ (+20%)');
        $resLe->assertSee('72.000 đ/giờ');
        $resLe->assertSee('96.000 đ/giờ');
    }

    public function test_het_han_giu_cho_tu_dong_tra_san_va_an_nut_huy(): void
    {
        $d = $this->taoSanGiaChuan60_80();
        $ngay = now()->addDay()->toDateString();

        $don = app(DatSanService::class)->taoDonGiuCho($d['khach'], [
            new KhungGioDat($d['san']->ma_san, $ngay, '18:00', '19:00'),
        ]);
        // Đẩy hạn giữ chỗ về quá khứ
        DB::table('don_dat_san')
            ->where('ma_don_dat', $don->ma_don_dat)
            ->update(['thoi_gian_het_han_giu_cho' => now()->subMinutes(5)]);

        // Mở trang chi tiết đơn quản trị -> tự chuyển HET_HAN & ẩn form Hủy đơn
        $res = $this->actingAs($d['owner'])->get(route('quan-tri.don-dat-san.show', $don));
        $res->assertOk();
        $res->assertDontSee('Thao tác nâng cao: Hủy đơn đặt sân');
        $this->assertSame('HET_HAN', $don->fresh()->trang_thai);
    }

    public function test_qr_checkin_bi_huy_khi_da_checkin_hoac_qua_gio_va_bao_khach(): void
    {
        $d = $this->taoSanGiaChuan60_80();
        $homNay = now()->toDateString();

        Carbon::setTestNow(Carbon::parse($homNay.' 10:00:00'));
        try {
            $don = app(DatSanService::class)->taoDonGiuCho($d['khach'], [
                new KhungGioDat($d['san']->ma_san, $homNay, '14:00', '15:00'),
            ]);
            app(XacNhanThanhToanService::class)->xacNhan($don, $d['owner'], 60000, XacNhanThanhToanService::TIEN_MAT);

            // Đơn khác 11:00-12:00, sẽ qua giờ chơi mà chưa check-in
            $donQuaGio = app(DatSanService::class)->taoDonGiuCho($d['khach'], [
                new KhungGioDat($d['san']->ma_san, $homNay, '11:00', '12:00'),
            ]);
            app(XacNhanThanhToanService::class)->xacNhan($donQuaGio, $d['owner'], 60000, XacNhanThanhToanService::TIEN_MAT);

            // Chưa chơi & chưa check-in -> còn mã QR Check-in
            $this->actingAs($d['khach'])
                ->get(route('don-cua-toi.show', $don))
                ->assertOk()
                ->assertSee('Mã QR Check-in nhận sân');

            // Sớm hơn 60 phút trước giờ chơi -> chưa được nhận sân
            try {
                app(TrangThaiDonService::class)->nhanSan($don->fresh(), $d['owner']);
                $this->fail('Phải chặn nhận sân sớm hơn 60 phút.');
            } catch (\App\Exceptions\DatSan\TrangThaiDonKhongHopLeException $e) {
                $this->assertStringContainsString('60 phút', $e->getMessage());
            }

            // Admin duyệt check-in (13:30, trong vòng 60 phút) -> báo khách & hủy mã QR
            Carbon::setTestNow(Carbon::parse($homNay.' 13:30:00'));
            app(TrangThaiDonService::class)->nhanSan($don->fresh(), $d['owner']);
            $this->assertTrue($d['khach']->notifications()->where('data', 'like', '%DON_NHAN_SAN%')->exists());

            $this->actingAs($d['khach'])
                ->get(route('don-cua-toi.show', $don))
                ->assertOk()
                ->assertDontSee('alt="QR Check-in', false)
                ->assertSee('Mã QR Check-in đã được sử dụng');

            // Đơn 11:00-12:00 đã qua giờ chơi mà chưa check-in -> tự hủy QR
            $this->actingAs($d['khach'])
                ->get(route('don-cua-toi.show', $donQuaGio))
                ->assertOk()
                ->assertDontSee('alt="QR Check-in', false)
                ->assertSee('Mã QR Check-in đã hết hiệu lực');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_khach_tu_dang_ky_lich_co_dinh_giam_10_phan_tram_dong_gia_le_va_khoa_ma_tran(): void
    {
        $d = $this->taoSanGiaChuan60_80();
        $tuNgay = now()->addDay()->toDateString();
        // Gắn 1 ngày lễ ngay trong 7 ngày tới -> lịch cố định vẫn đồng giá ngày thường!
        $this->taoNgayDacBiet($d['coSo'], Carbon::parse($tuNgay)->addDays(2)->toDateString(), [
            'ten_ngay' => 'Lễ trong gói cố định',
            'ap_dung_gia_ngay_le' => true,
        ]);

        // Đăng ký cố định 7 ngày liên tục 05:00-07:00 (2h/ngày * 60k = 120k/ngày * 7 = 840k; giảm 10% = 84k -> còn 756k)
        $res = $this->actingAs($d['khach'])->post(route('lich-co-dinh.store'), [
            'ma_san' => $d['san']->ma_san,
            'tu_ngay' => $tuNgay,
            'so_ngay' => 7,
            'cac_thu' => [1, 2, 3, 4, 5, 6, 7],
            'gio_bat_dau' => '05:00',
            'gio_ket_thuc' => '07:00',
        ]);

        $don = DonDatSan::where('ma_khach_hang', $d['khach']->ma_nguoi_dung)->latest('ma_don_dat')->firstOrFail();
        $res->assertRedirect(route('don-cua-toi.show', $don));

        $this->assertEquals(840000.0, (float) $don->tien_san);
        $this->assertEquals(84000.0, (float) $don->tien_giam);
        $this->assertEquals(756000.0, (float) $don->tong_thanh_toan);

        // Kiểm tra ma trận đặt sân khóa đúng các khung giờ lịch cố định này
        $resMatrix = $this->actingAs($d['khach'])->get(route('dat-san.index', [
            'ma_co_so' => $d['coSo']->ma_co_so,
            'ngay' => $tuNgay,
        ]));
        $resMatrix->assertOk();
        $resMatrix->assertSee('Lịch cố định');
        $resMatrix->assertDontSee('>Thành viên<', false);
    }

    public function test_voucher_doi_diem_giam_gia_dich_vu_va_giam_gia_san(): void
    {
        $d = $this->taoSanGiaChuan60_80();
        $dv = DichVu::create([
            'ma_co_so' => $d['coSo']->ma_co_so,
            'ten_dich_vu' => 'Thuê đèn chiếu sáng tăng cường',
            'don_vi' => 'giờ',
            'don_gia' => 30000,
            'cach_tinh' => DichVu::CACH_TINH_THEO_GIO,
            'dang_hoat_dong' => true,
        ]);

        // Tạo điểm & đổi voucher giảm 20.000đ dịch vụ
        HoSoKhachHang::updateOrCreate(
            ['ma_nguoi_dung' => $d['khach']->ma_nguoi_dung],
            ['diem_kha_dung' => 100, 'diem_tich_luy' => 100]
        );
        $ptDv = PhanThuong::create([
            'ma_co_so' => $d['coSo']->ma_co_so,
            'ten_phan_thuong' => 'Voucher giảm 20.000đ dịch vụ',
            'pham_vi_ap_dung' => PhanThuong::PHAM_VI_DICH_VU,
            'so_diem_can' => 20,
            'loai_giam' => 'SO_TIEN',
            'gia_tri_giam' => 20000,
            'don_hang_toi_thieu' => 0,
            'so_ngay_hieu_luc' => 30,
            'dang_hoat_dong' => true,
        ]);

        $voucherDv = app(TichDiemService::class)->doiThuong($d['khach'], $ptDv);
        $this->assertSame('DICH_VU', $voucherDv->pham_vi_ap_dung);

        // Áp mã giảm giá dịch vụ khi đơn có chọn dịch vụ (60k sân + 30k dịch vụ - 20k voucher = 70k)
        $ngay = now()->addDay()->toDateString();
        $don = app(DatSanService::class)->taoDonGiuCho(
            khachHang: $d['khach'],
            khungGios: [new KhungGioDat($d['san']->ma_san, $ngay, '08:00', '09:00')],
            maCodeKhuyenMai: $voucherDv->ma_code,
            dichVus: [$dv->ma_dich_vu => 1],
        );
        $this->assertEquals(20000.0, (float) $don->tien_giam);
        $this->assertEquals(70000.0, (float) $don->tong_thanh_toan);
    }

    public function test_quen_mat_khau_gui_mail_va_dat_lai_mat_khau_thanh_cong(): void
    {
        Mail::fake();
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER, ['email' => 'quenmk.test@example.com']);

        $this->get(route('dang-nhap'))
            ->assertOk()
            ->assertSee('Quên mật khẩu?');

        $this->post(route('quen-mat-khau.gui'), ['email' => 'quenmk.test@example.com'])
            ->assertSessionHas('thanh_cong');

        $tokenThuDuoc = null;
        Mail::assertSent(DatLaiMatKhauMail::class, function (DatLaiMatKhauMail $mail) use (&$tokenThuDuoc) {
            if (preg_match('#/dat-lai-mat-khau/([^?]+)#', $mail->lienKetDatLai, $m)) {
                $tokenThuDuoc = $m[1];
            }

            return $mail->hasTo('quenmk.test@example.com');
        });
        $this->assertNotNull($tokenThuDuoc);

        // Đặt lại mật khẩu mới bằng token từ mail
        $this->post(route('dat-lai-mat-khau.xu-ly'), [
            'token' => $tokenThuDuoc,
            'email' => 'quenmk.test@example.com',
            'mat_khau' => 'MatKhauMoi2026!',
            'mat_khau_confirmation' => 'MatKhauMoi2026!',
        ])->assertRedirect(route('dang-nhap'))
            ->assertSessionHas('thanh_cong');

        $this->assertTrue(Hash::check('MatKhauMoi2026!', $khach->fresh()->mat_khau_hash));
    }

    public function test_cau_hinh_gia_chung_tren_trang_co_so_ap_dung_1_lan_cho_toan_bo(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo1 = $this->taoCoSo($owner);
        $coSo2 = $this->taoCoSo($owner);
        $san1 = $this->taoSan($coSo1, ['so_san' => 1]);
        $san2 = $this->taoSan($coSo2, ['so_san' => 1]);

        $this->actingAs($owner)
            ->get(route('quan-tri.co-so.index'))
            ->assertOk()
            ->assertSee('Cấu hình giá sân')
            ->assertSee('Tất cả cơ sở');

        // Set 1 phát cho toàn bộ cơ sở (ma_co_so rỗng)
        $this->actingAs($owner)->post(route('quan-tri.co-so.dong-gia-chung'), [
            'ma_co_so' => '',
            'gio_bat_dau_cao_diem' => '16:30',
            'gia_gio_thuong' => 70000,
            'gia_gio_cao_diem' => 95000,
        ])->assertRedirect()->assertSessionHas('thanh_cong');

        foreach ([$san1, $san2] as $s) {
            $gias = BangGiaSan::where('ma_san', $s->ma_san)
                ->where('loai_ngay', 'NGAY_THUONG')
                ->where('loai_khach', 'VANG_LAI')
                ->where('dang_hoat_dong', true)
                ->orderBy('gio_bat_dau')
                ->get();
            $this->assertCount(2, $gias);
            $this->assertEquals(70000.0, (float) $gias[0]->gia_moi_gio);
            $this->assertEquals(95000.0, (float) $gias[1]->gia_moi_gio);
            $this->assertSame('16:30:00', $gias[1]->gio_bat_dau);
        }
    }

    public function test_admin_cau_hinh_dong_gia_2_khung_ap_dung_tat_ca_san_va_ma_tran_gon(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $this->moCa($owner, $coSo);
        $san1 = $this->taoSan($coSo, ['so_san' => 1, 'ten_san' => 'Sân 1']);
        $san2 = $this->taoSan($coSo, ['so_san' => 2, 'ten_san' => 'Sân 2']);
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        // Khách không được phép sửa đồng giá
        $this->actingAs($khach)->post(route('quan-tri.co-so.dong-gia', $coSo), [
            'gio_bat_dau_cao_diem' => '17:00',
            'gia_gio_thuong' => 65000,
            'gia_gio_cao_diem' => 85000,
        ])->assertForbidden();

        // Owner cập nhật đồng giá 2 mức (65k giờ thường, 85k từ 17:00) cho toàn cơ sở
        $this->actingAs($owner)->post(route('quan-tri.co-so.dong-gia', $coSo), [
            'gio_bat_dau_cao_diem' => '17:00',
            'gia_gio_thuong' => 65000,
            'gia_gio_cao_diem' => 85000,
        ])->assertRedirect()->assertSessionHas('thanh_cong');

        // Cả 2 sân đều có đúng 2 khung giá đang hoạt động cho VANG_LAI NGAY_THUONG
        foreach ([$san1, $san2] as $s) {
            $gias = BangGiaSan::where('ma_san', $s->ma_san)
                ->where('loai_ngay', 'NGAY_THUONG')
                ->where('loai_khach', 'VANG_LAI')
                ->where('dang_hoat_dong', true)
                ->orderBy('gio_bat_dau')
                ->get();
            $this->assertCount(2, $gias);
            $this->assertEquals(65000.0, (float) $gias[0]->gia_moi_gio);
            $this->assertEquals(85000.0, (float) $gias[1]->gia_moi_gio);
            $this->assertSame('17:00:00', $gias[1]->gio_bat_dau);
        }

        // Ma trận đặt sân hiển thị đúng 2 mức giá niêm yết, cột chỉ ghi "Khung giờ" và không ghi giá trong ô
        $res = $this->actingAs($khach)->get(route('dat-san.index', ['ma_co_so' => $coSo->ma_co_so]));
        $res->assertOk();
        $res->assertSee('65.000 đ/giờ');
        $res->assertSee('85.000 đ/giờ');
        $res->assertSee('Khung giờ');
        $res->assertDontSee('Khung giờ &amp; Giá', false);
        $res->assertDontSee('65k/g');
        $res->assertDontSee('>33k<', false);
    }

    public function test_don_lich_co_dinh_hien_thi_gon_ngay_bat_dau_den_ngay_ket_thuc(): void
    {
        $d = $this->taoSanGiaChuan60_80();
        $tuNgay = now()->addDay()->startOfDay();
        $denNgay = $tuNgay->copy()->addDays(6);

        $this->actingAs($d['khach'])->post(route('lich-co-dinh.store'), [
            'ma_san' => $d['san']->ma_san,
            'tu_ngay' => $tuNgay->toDateString(),
            'so_ngay' => 7,
            'cac_thu' => [1, 2, 3, 4, 5, 6, 7],
            'gio_bat_dau' => '05:00',
            'gio_ket_thuc' => '07:00',
        ]);

        $khoangNgay = $tuNgay->format('d/m/Y').' – '.$denNgay->format('d/m/Y');

        // Danh sách đơn Quản trị chỉ hiện 1 dòng ngày bắt đầu – ngày kết thúc thay vì 7 dòng rời rạc
        $resQt = $this->actingAs($d['owner'])->get(route('quan-tri.don-dat-san.index'));
        $resQt->assertOk();
        $resQt->assertSee('Lịch cố định');
        $resQt->assertSee($khoangNgay);
        $resQt->assertSee('(7 buổi)');

        // Danh sách đơn Khách hàng cũng hiển thị gọn khoảng ngày
        $resKh = $this->actingAs($d['khach'])->get(route('don-cua-toi.index'));
        $resKh->assertOk();
        $resKh->assertSee('Lịch cố định');
        $resKh->assertSee($khoangNgay);
    }

    public function test_trang_chu_basic_hien_du_lieu_that_va_lien_ket_tuong_tac(): void
    {
        $d = $this->taoSanGiaChuan60_80();
        DichVu::create([
            'ma_co_so' => $d['coSo']->ma_co_so,
            'ten_dich_vu' => 'Quấn cán vợt tại sân Test',
            'don_vi' => 'lượt',
            'don_gia' => 25000,
            'cach_tinh' => DichVu::CACH_TINH_THEO_LAN,
            'dang_hoat_dong' => true,
        ]);

        $res = $this->get(route('trang-chu'));
        $res->assertOk();
        $res->assertSee('Danh sách sân');
        $res->assertSee($d['san']->ten_san);
        $res->assertSee('60k – 80k/giờ');
        $res->assertSee('Xem lịch &amp; Đặt sân', false);
        $res->assertSee(route('dat-san.index'), false);
        $res->assertSee(route('lich-co-dinh.index'), false);
        $res->assertDontSee('Bảng giá niêm yết');
        $res->assertDontSee('Ưu đãi thành viên');
    }

    public function test_admin_cau_hinh_phan_tram_giam_lich_co_dinh_tuy_chinh(): void
    {
        $d = $this->taoSanGiaChuan60_80();

        // Admin đổi % giảm lịch cố định của cơ sở thành 25% (thay vì mặc định 10%)
        $this->actingAs($d['owner'])->post(route('quan-tri.lich-co-dinh.cau-hinh-giam'), [
            'ma_co_so' => $d['coSo']->ma_co_so,
            'phan_tram_giam_co_dinh' => 25,
        ])->assertRedirect()->assertSessionHas('thanh_cong');

        $this->assertEquals(25.0, $d['coSo']->fresh()->phanTramGiamCoDinh());

        // Trang đăng ký lịch cố định của khách hiển thị đúng 25%
        $this->actingAs($d['khach'])
            ->get(route('lich-co-dinh.index'))
            ->assertOk()
            ->assertSee('25');

        // Khách đăng ký 7 ngày 05:00-07:00 (7 * 120k = 840k; giảm 25% = 210k -> còn 630k)
        $tuNgay = now()->addDay()->toDateString();
        $this->actingAs($d['khach'])->post(route('lich-co-dinh.store'), [
            'ma_san' => $d['san']->ma_san,
            'tu_ngay' => $tuNgay,
            'so_ngay' => 7,
            'cac_thu' => [1, 2, 3, 4, 5, 6, 7],
            'gio_bat_dau' => '05:00',
            'gio_ket_thuc' => '07:00',
        ]);

        $don = DonDatSan::where('ma_khach_hang', $d['khach']->ma_nguoi_dung)->latest('ma_don_dat')->firstOrFail();
        $this->assertEquals(840000.0, (float) $don->tien_san);
        $this->assertEquals(210000.0, (float) $don->tien_giam);
        $this->assertEquals(630000.0, (float) $don->tong_thanh_toan);
    }

    public function test_go_goi_thanh_vien_va_gop_menu_qr_khuyen_mai_tich_diem_dashboard(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $this->taoCoSo($owner);

        // Các route gói thành viên & đăng ký thành viên đã bị gỡ hoàn toàn (404)
        $this->get('/thanh-vien')->assertNotFound();
        $this->actingAs($owner)->get('/quan-tri/goi-thanh-vien')->assertNotFound();
        $this->actingAs($owner)->get('/quan-tri/dang-ky-thanh-vien')->assertNotFound();

        // Dashboard không còn khối lối tắt vận hành nhanh thừa
        $this->actingAs($owner)->get(route('quan-tri.dashboard'))
            ->assertOk()
            ->assertDontSee('+ Đặt sân tại quầy')
            ->assertDontSee('QR Check-in');

        // Đơn đặt sân giữ nút Quét QR và bỏ tab riêng QR Check-in
        $this->actingAs($owner)->get(route('quan-tri.don-dat-san.index'))
            ->assertOk()
            ->assertSee('Quét QR')
            ->assertDontSee('>QR Check-in<', false);

        // Khuyến mãi & Tích điểm gộp thành 1 mục với 3 tab Mã khuyến mãi / Phần thưởng / Hạng khách
        $this->actingAs($owner)->get(route('quan-tri.khuyen-mai.index'))
            ->assertOk()
            ->assertSee('Khuyến mãi &amp; Tích điểm', false)
            ->assertSee('Mã khuyến mãi')
            ->assertSee('Phần thưởng')
            ->assertSee('Hạng khách');

        $this->actingAs($owner)->get(route('quan-tri.loyalty.index', ['tab' => 'hang']))
            ->assertOk()
            ->assertSee('Hạng khách hàng');
    }
}

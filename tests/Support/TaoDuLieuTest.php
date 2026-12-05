<?php

namespace Tests\Support;

use App\Models\CaThuNgan;
use App\Models\CoSoSan;
use App\Models\GoiThanhVien;
use App\Models\KhuyenMai;
use App\Models\NgayDacBiet;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use Illuminate\Support\Facades\DB;

/**
 * Helper tạo dữ liệu nhỏ cho test.
 * Thường dùng cùng trait DatabaseTransactions nên mọi thứ tự rollback sau mỗi test.
 *
 * Test nào gọi procedure tự COMMIT (sp_huy_don_dat_san, sp_giai_phong_giu_cho_het_han) hoặc
 * chạy nhiều tiến trình thì không dùng được DatabaseTransactions: gọi donDepDuLieuDaTao()
 * trong tearDown để xóa mọi thứ helper đã tạo.
 */
trait TaoDuLieuTest
{
    private int $demDuLieu = 0;

    /** @var array<string, array<int, int>> tên bảng => các khóa chính đã tạo */
    private array $daTao = [];

    private function ghiNho(string $bang, int $ma): void
    {
        $this->daTao[$bang][] = $ma;
    }

    /** Xóa mọi dữ liệu helper đã tạo, theo thứ tự an toàn với khóa ngoại. */
    protected function donDepDuLieuDaTao(): void
    {
        $nguoiDungs = $this->daTao['nguoi_dung'] ?? [];
        $coSos = $this->daTao['co_so_san'] ?? [];
        $sans = $this->daTao['san'] ?? [];

        $donIds = DB::table('don_dat_san')->whereIn('ma_khach_hang', $nguoiDungs)
            ->orWhereIn('ma_don_dat', DB::table('chi_tiet_dat_san')->whereIn('ma_san', $sans)->select('ma_don_dat'))
            ->pluck('ma_don_dat');
        DB::table('don_dat_san')->whereIn('ma_don_dat', $donIds)->delete(); // xóa lây chi tiết, chi tiết giá, thanh toán
        DB::table('dang_ky_thanh_vien')->whereIn('ma_khach_hang', $nguoiDungs)->delete(); // xóa lây thanh toán phí
        DB::table('dang_ky_thanh_vien')->whereIn('ma_goi', $this->daTao['goi_thanh_vien'] ?? [])->delete();
        DB::table('goi_thanh_vien')->whereIn('ma_goi', $this->daTao['goi_thanh_vien'] ?? [])->delete();
        DB::table('khuyen_mai')->whereIn('ma_khuyen_mai', $this->daTao['khuyen_mai'] ?? [])->delete();
        DB::table('ngay_dac_biet')->whereIn('ma_ngay_dac_biet', $this->daTao['ngay_dac_biet'] ?? [])->delete();
        DB::table('lich_dat_co_dinh')->whereIn('ma_khach_hang', $nguoiDungs)->orWhereIn('ma_san', $sans)->delete();
        DB::table('bang_gia_san')->whereIn('ma_san', $sans)->delete();
        DB::table('bien_dong_kho')->whereIn('ma_co_so', $coSos)->delete();
        DB::table('don_ban_hang')->whereIn('ma_co_so', $coSos)->delete();
        DB::table('phieu_nhap')->whereIn('ma_co_so', $coSos)->delete();
        DB::table('san_pham')->whereIn('ma_co_so', $coSos)->delete();
        DB::table('nha_cung_cap')->whereIn('ma_co_so', $coSos)->delete();
        DB::table('ca_thu_ngan')->whereIn('ma_co_so', $coSos)->delete();
        DB::table('dich_vu')->whereIn('ma_co_so', $coSos)->delete();
        DB::table('san')->whereIn('ma_san', $sans)->delete(); // xóa lây lich_san_ngay, lich_khoa_san
        DB::table('nguoi_dung')->whereIn('ma_nguoi_dung', $nguoiDungs)->update(['ma_co_so' => null]);
        DB::table('co_so_san')->whereIn('ma_co_so', $coSos)->delete();
        DB::table('ho_so_khach_hang')->whereIn('ma_nguoi_dung', $nguoiDungs)->delete();
        DB::table('khuyen_mai')->whereIn('ma_khach_hang', $nguoiDungs)->delete();
        DB::table('danh_sach_cho')->whereIn('ma_khach_hang', $nguoiDungs)->delete();
        DB::table('giao_dich_diem')->whereIn('ma_khach_hang', $nguoiDungs)->delete();
        DB::table('danh_gia')->whereIn('ma_khach_hang', $nguoiDungs)->delete();
        DB::table('phieu_ho_tro')->whereIn('ma_khach_hang', $nguoiDungs)->delete();
        DB::table('nhat_ky_kiem_toan')->whereIn('ma_nguoi_thuc_hien', $nguoiDungs)->orWhereIn('ma_co_so', $coSos)->delete();
        DB::table('notifications')->whereIn('notifiable_id', $nguoiDungs)->delete();
        DB::table('nguoi_dung')->whereIn('ma_nguoi_dung', $nguoiDungs)->delete();

        $this->daTao = [];
    }

    protected function duyNhat(): string
    {
        return (string) (++$this->demDuLieu).substr(uniqid(), -6);
    }

    protected function taoNguoiDung(string $maVaiTro, array $them = []): NguoiDung
    {
        $n = $this->duyNhat();

        $nguoiDung = new NguoiDung;
        $nguoiDung->forceFill(array_merge([
            'ma_vai_tro' => VaiTro::where('ma_code', $maVaiTro)->value('ma_vai_tro'),
            'ho_ten' => "Test {$maVaiTro} {$n}",
            'so_dien_thoai' => sprintf('09%02d%06d', $this->demDuLieu % 100, random_int(0, 999999)), // số thật: 10 chữ số
            'email' => strtolower($maVaiTro)."{$n}@test.local",
            'mat_khau_hash' => 'MatKhauTest123',
            'trang_thai' => 'ACTIVE',
        ], $them))->save();
        $this->ghiNho('nguoi_dung', $nguoiDung->ma_nguoi_dung);

        return $nguoiDung;
    }

    protected function taoCoSo(NguoiDung $chuSan, array $them = []): CoSoSan
    {
        $n = $this->duyNhat();

        return tap(CoSoSan::create(array_merge([
            'ma_chu_san' => $chuSan->ma_nguoi_dung,
            'ma_co_so_code' => "CS-T{$n}",
            'ten_co_so' => "Cơ sở test {$n}",
            'dia_chi' => '1 Đường Test',
            'tinh_thanh' => 'TP. Hồ Chí Minh',
            'gio_mo_cua' => '05:00:00',
            'gio_dong_cua' => '22:00:00',
            'dang_hoat_dong' => true,
        ], $them)), fn (CoSoSan $c) => $this->ghiNho('co_so_san', $c->ma_co_so));
    }

    protected function taoSan(CoSoSan $coSo, array $them = []): San
    {
        $soSan = ((int) $coSo->sans()->max('so_san')) + 1;

        return tap(San::create(array_merge([
            'ma_co_so' => $coSo->ma_co_so,
            'ma_san_code' => "S{$soSan}-".$this->duyNhat(),
            'ten_san' => "Sân {$soSan}",
            'so_san' => $soSan,
            'loai_san' => 'TRONG_NHA',
            'trang_thai' => 'HOAT_DONG',
        ], $them)), fn (San $san) => $this->ghiNho('san', $san->ma_san));
    }

    /**
     * Tạo 1 đơn + 1 chi tiết đặt sân (chèn thẳng vào DB, không qua service đặt sân).
     * Trả về mã chi tiết.
     */
    protected function taoLuotDat(San $san, string $ngay, string $trangThai = 'DA_DAT', string $gioBatDau = '18:00:00', string $gioKetThuc = '19:00:00'): int
    {
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        $maDon = DB::table('don_dat_san')->insertGetId([
            'ma_don_code' => 'T'.$this->duyNhat(),
            'ma_khach_hang' => $khach->ma_nguoi_dung,
            'trang_thai' => $trangThai === 'DA_DAT' ? 'DA_XAC_NHAN' : $trangThai,
            'thoi_gian_het_han_giu_cho' => now()->addMinutes(15),
        ]);

        return DB::table('chi_tiet_dat_san')->insertGetId([
            'ma_don_dat' => $maDon,
            'ma_san' => $san->ma_san,
            'ngay_choi' => $ngay,
            'gio_bat_dau' => $gioBatDau,
            'gio_ket_thuc' => $gioKetThuc,
            'trang_thai' => $trangThai,
        ]);
    }

    /**
     * Mở ca tiền mặt cho nhân viên tại cơ sở (thu / chi tiền mặt bắt buộc phải có ca đang mở).
     * Ca được dọn cùng cơ sở trong donDepDuLieuDaTao().
     */
    protected function moCa(NguoiDung $nhanVien, CoSoSan $coSo, float $tienDauCa = 0): CaThuNgan
    {
        return CaThuNgan::create([
            'ma_co_so' => $coSo->ma_co_so,
            'ma_nhan_vien' => $nhanVien->ma_nguoi_dung,
            'mo_luc' => now(),
            'tien_dau_ca' => $tienDauCa,
            'trang_thai' => CaThuNgan::DANG_MO,
        ]);
    }

    /** Tạo khuyến mãi; $coSo = null nghĩa là khuyến mãi toàn hệ thống. */
    protected function taoKhuyenMai(?CoSoSan $coSo = null, array $them = []): KhuyenMai
    {
        return tap(KhuyenMai::create(array_merge([
            'ma_code' => 'KM'.strtoupper($this->duyNhat()),
            'ma_co_so' => $coSo?->ma_co_so,
            'ten_khuyen_mai' => 'Khuyến mãi test',
            'loai_giam' => 'PHAN_TRAM',
            'gia_tri_giam' => 10,
            'giam_toi_da' => 50000,
            'don_hang_toi_thieu' => 0,
            'ap_dung_cho' => 'TAT_CA',
            'tu_luc' => now()->subDay(),
            'den_luc' => now()->addMonth(),
            'dang_hoat_dong' => true,
        ], $them)), fn (KhuyenMai $km) => $this->ghiNho('khuyen_mai', $km->ma_khuyen_mai));
    }

    /** Tạo ngày đặc biệt; $coSo = null nghĩa là ngày chung cho mọi cơ sở. */
    protected function taoNgayDacBiet(?CoSoSan $coSo = null, ?string $ngay = null, array $them = []): NgayDacBiet
    {
        return tap(NgayDacBiet::create(array_merge([
            'ma_co_so' => $coSo?->ma_co_so,
            'ngay' => $ngay ?? now()->addDays(1000 + (++$this->demDuLieu))->toDateString(), // bộ đếm: mỗi lần gọi một ngày khác, không ngẫu nhiên
            'ten_ngay' => 'Ngày test',
            'loai_ngay' => 'NGAY_LE',
            'ap_dung_gia_ngay_le' => true,
            'dang_hoat_dong' => true,
        ], $them)), fn (NgayDacBiet $n) => $this->ghiNho('ngay_dac_biet', $n->ma_ngay_dac_biet));
    }

    /**
     * Bảng giá phủ 05:00-22:00 cho mọi loại ngày, khách VANG_LAI, THANH_VIEN và CO_DINH.
     * Mỗi loại ngày có 2 khung: 05:00-16:00 (giá thấp) và 16:00-22:00 (giá cao điểm).
     *
     * @param  array<string, array{0: int, 1: int}>  $gia  loai_ngay => [giá thấp, giá cao điểm] cho VANG_LAI
     */
    protected function taoBangGiaDayDu(San $san, array $gia = [], int $giamThanhVien = 10000): void
    {
        $gia = array_merge([
            'NGAY_THUONG' => [60000, 100000],
            'CUOI_TUAN' => [70000, 110000],
            'NGAY_LE' => [150000, 150000],
        ], $gia);

        foreach ($gia as $loaiNgay => [$thap, $cao]) {
            // CO_DINH (lịch cố định) rẻ hơn vãng lai 20.000 đ/giờ
            foreach (['VANG_LAI' => 0, 'THANH_VIEN' => $giamThanhVien, 'CO_DINH' => 20000] as $loaiKhach => $giam) {
                foreach ([['05:00:00', '16:00:00', $thap], ['16:00:00', '22:00:00', $cao]] as [$tu, $den, $gia1]) {
                    DB::table('bang_gia_san')->insert([
                        'ma_san' => $san->ma_san,
                        'loai_ngay' => $loaiNgay,
                        'loai_khach' => $loaiKhach,
                        'gio_bat_dau' => $tu,
                        'gio_ket_thuc' => $den,
                        'gia_moi_gio' => $gia1 - $giam,
                        'dang_hoat_dong' => 1,
                    ]);
                }
            }
        }
    }

    /** Tạo gói thành viên của một cơ sở (mặc định 500.000 đ/tháng, đặt trước 8 giờ). */
    protected function taoGoiThanhVien(CoSoSan $coSo, array $them = []): GoiThanhVien
    {
        return tap(GoiThanhVien::create(array_merge([
            'ma_co_so' => $coSo->ma_co_so,
            'ma_code' => 'GOI'.strtoupper($this->duyNhat()),
            'ten_goi' => 'Gói test',
            'phi_hang_thang' => 500000,
            'so_gio_dat_truoc_toi_thieu' => 8,
            'dang_hoat_dong' => true,
        ], $them)), fn (GoiThanhVien $g) => $this->ghiNho('goi_thanh_vien', $g->ma_goi));
    }
}

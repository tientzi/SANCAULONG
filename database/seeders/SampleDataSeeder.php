<?php

namespace Database\Seeders;

use App\Models\BangGiaSan;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\GoiThanhVien;
use App\Models\HoSoChuSan;
use App\Models\HoSoKhachHang;
use App\Models\KhuyenMai;
use App\Models\NgayDacBiet;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SampleDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * An toàn: không truncate, dùng firstOrCreate / updateOrCreate.
     */
    public function run(): void
    {
        // Dữ liệu mẫu chỉ dành cho máy dev / demo, không bao giờ chạy trên server thật.
        if (app()->isProduction()) {
            $this->command?->error('Không chạy dữ liệu mẫu trên môi trường production.');

            return;
        }

        // 1. Đảm bảo vai trò tồn tại
        $vtAdmin = VaiTro::firstOrCreate(
            ['ma_code' => VaiTro::ADMIN],
            ['ten_vai_tro' => 'Quản trị viên', 'mo_ta' => 'Quản trị hệ thống', 'dang_hoat_dong' => true]
        );
        $vtOwner = VaiTro::firstOrCreate(
            ['ma_code' => VaiTro::OWNER],
            ['ten_vai_tro' => 'Chủ sân', 'mo_ta' => 'Chủ cơ sở sân cầu lông', 'dang_hoat_dong' => true]
        );
        $vtStaff = VaiTro::firstOrCreate(
            ['ma_code' => VaiTro::STAFF],
            ['ten_vai_tro' => 'Nhân viên', 'mo_ta' => 'Nhân viên tại sân', 'dang_hoat_dong' => true]
        );
        $vtCustomer = VaiTro::firstOrCreate(
            ['ma_code' => VaiTro::CUSTOMER],
            ['ten_vai_tro' => 'Khách hàng', 'mo_ta' => 'Khách đặt sân', 'dang_hoat_dong' => true]
        );

        // Mật khẩu chung cho tài khoản mẫu: lấy từ SAMPLE_PASSWORD trong .env,
        // không có thì sinh ngẫu nhiên và in ra (không còn ghi cứng "123456").
        $matKhauMau = env('SAMPLE_PASSWORD') ?: Str::password(12, symbols: false);
        if (! env('SAMPLE_PASSWORD')) {
            $this->command?->warn("Mật khẩu các tài khoản mẫu: {$matKhauMau}");
        }
        $matKhauHash = Hash::make($matKhauMau);

        // 2. Người dùng: 1 ADMIN, 1 OWNER, 1 STAFF, 3 CUSTOMER
        // 2.1 ADMIN
        $admin = NguoiDung::updateOrCreate(
            ['email' => 'admin@caulong.vn'],
            [
                'ma_vai_tro' => $vtAdmin->ma_vai_tro,
                'ho_ten' => 'Quản Trị Viên Hệ Thống',
                'so_dien_thoai' => '0901000001',
                'mat_khau_hash' => $matKhauHash,
                'trang_thai' => 'ACTIVE',
                'da_xac_thuc_dien_thoai' => true,
            ]
        );

        // 2.2 OWNER (kèm ho_so_chu_san)
        $owner = NguoiDung::updateOrCreate(
            ['email' => 'owner@caulong.vn'],
            [
                'ma_vai_tro' => $vtOwner->ma_vai_tro,
                'ho_ten' => 'Chủ Sân Nguyễn Văn Phát',
                'so_dien_thoai' => '0902000002',
                'mat_khau_hash' => $matKhauHash,
                'trang_thai' => 'ACTIVE',
                'da_xac_thuc_dien_thoai' => true,
            ]
        );

        HoSoChuSan::updateOrCreate(
            ['ma_nguoi_dung' => $owner->ma_nguoi_dung],
            [
                'so_cccd' => '079090000001',
                'ma_so_thue' => '8492019283',
                'ten_tai_khoan_ngan_hang' => 'NGUYEN VAN PHAT',
                'so_tai_khoan_ngan_hang' => '1029384756',
                'ten_ngan_hang' => 'Vietcombank',
                'ghi_chu' => 'Chủ cơ sở Sân Cầu Lông Ngôi Sao',
            ]
        );

        // 2.3 STAFF
        $staff = NguoiDung::updateOrCreate(
            ['email' => 'staff@caulong.vn'],
            [
                'ma_vai_tro' => $vtStaff->ma_vai_tro,
                'ho_ten' => 'Nhân Viên Lê Văn Trực',
                'so_dien_thoai' => '0903000003',
                'mat_khau_hash' => $matKhauHash,
                'trang_thai' => 'ACTIVE',
                'da_xac_thuc_dien_thoai' => true,
                'ma_nguoi_tao' => $owner->ma_nguoi_dung,
            ]
        );

        // 2.4 3 CUSTOMER (kèm ho_so_khach_hang)
        $customersData = [
            [
                'email' => 'mai.tran@gmail.com',
                'ho_ten' => 'Trần Thị Mai',
                'so_dien_thoai' => '0904000001',
                'ngay_sinh' => '1998-05-15',
                'gioi_tinh' => 'NU',
                'ghi_chu' => 'Khách hàng thường xuyên cuối tuần',
            ],
            [
                'email' => 'tuan.hoang@gmail.com',
                'ho_ten' => 'Hoàng Minh Tuấn',
                'so_dien_thoai' => '0904000002',
                'ngay_sinh' => '1995-10-20',
                'gioi_tinh' => 'NAM',
                'ghi_chu' => 'Hội viên đăng ký gói tháng',
            ],
            [
                'email' => 'tung.dang@gmail.com',
                'ho_ten' => 'Đặng Thanh Tùng',
                'so_dien_thoai' => '0904000003',
                'ngay_sinh' => '2001-03-12',
                'gioi_tinh' => 'NAM',
                'ghi_chu' => 'Khách chơi cố định buổi tối',
            ],
        ];

        foreach ($customersData as $cData) {
            $customer = NguoiDung::updateOrCreate(
                ['email' => $cData['email']],
                [
                    'ma_vai_tro' => $vtCustomer->ma_vai_tro,
                    'ho_ten' => $cData['ho_ten'],
                    'so_dien_thoai' => $cData['so_dien_thoai'],
                    'mat_khau_hash' => $matKhauHash,
                    'trang_thai' => 'ACTIVE',
                    'da_xac_thuc_dien_thoai' => true,
                ]
            );

            HoSoKhachHang::updateOrCreate(
                ['ma_nguoi_dung' => $customer->ma_nguoi_dung],
                [
                    'ngay_sinh' => $cData['ngay_sinh'],
                    'gioi_tinh' => $cData['gioi_tinh'],
                    'ghi_chu' => $cData['ghi_chu'],
                ]
            );
        }

        // 3. Cơ sở sân & 4 Sân
        $coSo = CoSoSan::updateOrCreate(
            ['ma_co_so_code' => 'CS-STAR'],
            [
                'ma_chu_san' => $owner->ma_nguoi_dung,
                'ten_co_so' => 'Sân Cầu Lông Ngôi Sao',
                'dia_chi' => '123 Đường Số 7, Phường An Phú, TP. Thủ Đức',
                'phuong_xa' => 'Phường An Phú',
                'tinh_thanh' => 'TP. Hồ Chí Minh',
                'so_dien_thoai' => '02838999999',
                'gio_mo_cua' => '05:00:00',
                'gio_dong_cua' => '22:00:00',
                'mo_ta' => 'Cơ sở hiện đại 4 sân tiêu chuẩn, đèn chống chói, bãi đỗ xe rộng rãi.',
                'dang_hoat_dong' => true,
            ]
        );

        // Gói thành viên của cơ sở (mỗi cơ sở có gói riêng; đặt trước tối thiểu 8 giờ)
        GoiThanhVien::updateOrCreate(
            ['ma_co_so' => $coSo->ma_co_so, 'ma_code' => 'MEMBER_MONTHLY'],
            [
                'ten_goi' => 'Thành viên tháng',
                'phi_hang_thang' => 500000,
                'so_gio_dat_truoc_toi_thieu' => 8,
                'cho_phep_dat_co_dinh' => true,
                'mo_ta' => 'Được áp dụng bảng giá THANH_VIEN khi đặt sân trước giờ chơi ít nhất 8 tiếng.',
                'dang_hoat_dong' => true,
            ]
        );

        // Gắn nhân viên vào cơ sở (cột nguoi_dung.ma_co_so)
        $staff->forceFill(['ma_co_so' => $coSo->ma_co_so])->save();

        $sansData = [
            ['ma_san_code' => 'SAN-01', 'ten_san' => 'Sân 1', 'so_san' => 1, 'loai_mat_san' => 'Thảm PVC tiêu chuẩn', 'loai_san' => 'TRONG_NHA'],
            ['ma_san_code' => 'SAN-02', 'ten_san' => 'Sân 2', 'so_san' => 2, 'loai_mat_san' => 'Thảm PVC tiêu chuẩn', 'loai_san' => 'TRONG_NHA'],
            ['ma_san_code' => 'SAN-03', 'ten_san' => 'Sân 3', 'so_san' => 3, 'loai_mat_san' => 'Thảm PVC cao cấp',   'loai_san' => 'TRONG_NHA'],
            ['ma_san_code' => 'SAN-04', 'ten_san' => 'Sân 4', 'so_san' => 4, 'loai_mat_san' => 'Sơn Acrylic ngoài trời', 'loai_san' => 'NGOAI_TROI'],
        ];

        $createdSans = [];
        foreach ($sansData as $sData) {
            $createdSans[] = San::updateOrCreate(
                ['ma_co_so' => $coSo->ma_co_so, 'ma_san_code' => $sData['ma_san_code']],
                [
                    'ten_san' => $sData['ten_san'],
                    'so_san' => $sData['so_san'],
                    'loai_mat_san' => $sData['loai_mat_san'],
                    'loai_san' => $sData['loai_san'],
                    'trang_thai' => 'HOAT_DONG',
                    'mo_ta' => 'Sân chất lượng cao, lưới đạt chuẩn quốc tế',
                ]
            );
        }

        // 4. Bảng giá sân cho cả 4 sân:
        // Đủ 3 loại ngày: NGAY_THUONG, CUOI_TUAN, NGAY_LE
        // Đủ 3 loại khách: VANG_LAI, THANH_VIEN, CO_DINH (giá CO_DINH = THANH_VIEN)
        // 2 khung giờ phủ kín từ 05:00:00 -> 22:00:00
        // Khóa updateOrCreate gồm: ma_san + loai_ngay + loai_khach + gio_bat_dau
        $giaConfig = [
            'NGAY_THUONG' => [
                'VANG_LAI' => ['05:00:00_16:00:00' => 60000, '16:00:00_22:00:00' => 90000],
                'THANH_VIEN' => ['05:00:00_16:00:00' => 50000, '16:00:00_22:00:00' => 75000],
                'CO_DINH' => ['05:00:00_16:00:00' => 50000, '16:00:00_22:00:00' => 75000],
            ],
            'CUOI_TUAN' => [
                'VANG_LAI' => ['05:00:00_16:00:00' => 80000, '16:00:00_22:00:00' => 110000],
                'THANH_VIEN' => ['05:00:00_16:00:00' => 70000, '16:00:00_22:00:00' => 95000],
                'CO_DINH' => ['05:00:00_16:00:00' => 70000, '16:00:00_22:00:00' => 95000],
            ],
            'NGAY_LE' => [
                'VANG_LAI' => ['05:00:00_16:00:00' => 100000, '16:00:00_22:00:00' => 130000],
                'THANH_VIEN' => ['05:00:00_16:00:00' => 85000,  '16:00:00_22:00:00' => 110000],
                'CO_DINH' => ['05:00:00_16:00:00' => 85000,  '16:00:00_22:00:00' => 110000],
            ],
        ];

        foreach ($createdSans as $san) {
            foreach ($giaConfig as $loaiNgay => $loaiKhachMap) {
                foreach ($loaiKhachMap as $loaiKhach => $khungGioMap) {
                    foreach ($khungGioMap as $khung => $giaMoiGio) {
                        [$gioBatDau, $gioKetThuc] = explode('_', $khung);

                        BangGiaSan::updateOrCreate(
                            [
                                'ma_san' => $san->ma_san,
                                'loai_ngay' => $loaiNgay,
                                'loai_khach' => $loaiKhach,
                                'gio_bat_dau' => $gioBatDau,
                            ],
                            [
                                'gio_ket_thuc' => $gioKetThuc,
                                'gia_moi_gio' => $giaMoiGio,
                                'tu_ngay' => null,
                                'den_ngay' => null,
                                'dang_hoat_dong' => true,
                            ]
                        );
                    }
                }
            }
        }

        // 5. Thêm các ngày đặc biệt (ngay_dac_biet)
        // 1 ngày có sẵn trong SQL (2026-09-02) + 6 ngày mới = 7 ngày đặc biệt
        $ngayDacBietData = [
            [
                'ngay' => '2026-09-02',
                'ten_ngay' => 'Quốc khánh',
                'loai_ngay' => 'NGAY_LE',
                'ap_dung_gia_ngay_le' => true,
                'ghi_chu' => 'Áp dụng bảng giá ngày lễ',
            ],
            [
                'ngay' => '2027-01-01',
                'ten_ngay' => 'Tết Dương lịch 2027',
                'loai_ngay' => 'NGAY_LE',
                'ap_dung_gia_ngay_le' => true,
                'ghi_chu' => 'Nghỉ Tết Dương lịch 2027',
            ],
            [
                'ngay' => '2027-02-05',
                'ten_ngay' => '29 Tết Đinh Mùi 2027 (Đêm giao thừa)',
                'loai_ngay' => 'NGAY_LE',
                'ap_dung_gia_ngay_le' => true,
                'ghi_chu' => 'Nghỉ Tết Nguyên Đán 2027',
            ],
            [
                'ngay' => '2027-02-06',
                'ten_ngay' => 'Mùng 1 Tết Nguyên Đán 2027',
                'loai_ngay' => 'NGAY_LE',
                'ap_dung_gia_ngay_le' => true,
                'ghi_chu' => 'Nghỉ Tết Nguyên Đán 2027',
            ],
            [
                'ngay' => '2027-02-07',
                'ten_ngay' => 'Mùng 2 Tết Nguyên Đán 2027',
                'loai_ngay' => 'NGAY_LE',
                'ap_dung_gia_ngay_le' => true,
                'ghi_chu' => 'Nghỉ Tết Nguyên Đán 2027',
            ],
            [
                'ngay' => '2027-02-08',
                'ten_ngay' => 'Mùng 3 Tết Nguyên Đán 2027',
                'loai_ngay' => 'NGAY_LE',
                'ap_dung_gia_ngay_le' => true,
                'ghi_chu' => 'Nghỉ Tết Nguyên Đán 2027',
            ],
            [
                'ngay' => '2027-02-09',
                'ten_ngay' => 'Mùng 4 Tết Nguyên Đán 2027',
                'loai_ngay' => 'NGAY_LE',
                'ap_dung_gia_ngay_le' => true,
                'ghi_chu' => 'Nghỉ Tết Nguyên Đán 2027',
            ],
        ];

        foreach ($ngayDacBietData as $ndb) {
            NgayDacBiet::updateOrCreate(
                ['ngay' => $ndb['ngay'], 'ma_co_so' => null], // ngày chung cho mọi cơ sở
                [
                    'ten_ngay' => $ndb['ten_ngay'],
                    'loai_ngay' => $ndb['loai_ngay'],
                    'ap_dung_gia_ngay_le' => $ndb['ap_dung_gia_ngay_le'],
                    'ghi_chu' => $ndb['ghi_chu'],
                    'dang_hoat_dong' => true,
                ]
            );
        }

        // 6. Khuyến mãi CHAOMUNG2026 kéo dài đến 2027-12-31
        KhuyenMai::updateOrCreate(
            ['ma_code' => 'CHAOMUNG2026'],
            [
                'ten_khuyen_mai' => 'Khuyến mãi thành viên mới chào mừng 2026-2027',
                'loai_giam' => 'PHAN_TRAM',
                'gia_tri_giam' => 10.00,
                'giam_toi_da' => 50000.00,
                'don_hang_toi_thieu' => 100000.00,
                'ap_dung_cho' => 'TAT_CA',
                'tu_luc' => '2026-01-01 00:00:00',
                'den_luc' => '2027-12-31 23:59:59',
                'so_luong_toi_da' => 100,
                'so_luong_da_dung' => 0,
                'dang_hoat_dong' => true,
            ]
        );

        // 7. Dịch vụ đi kèm sân mẫu cho cơ sở
        $dichVuMau = [
            ['ten_dich_vu' => 'Thuê vợt cầu lông', 'don_vi' => 'cây', 'don_gia' => 30000, 'cach_tinh' => DichVu::CACH_TINH_THEO_LAN, 'mo_ta' => 'Vợt cầu lông tiêu chuẩn cho thuê theo buổi'],
            ['ten_dich_vu' => 'Thuê đèn chiếu sáng tăng cường', 'don_vi' => 'giờ', 'don_gia' => 20000, 'cach_tinh' => DichVu::CACH_TINH_THEO_GIO, 'mo_ta' => 'Bật thêm đèn phụ cho sân buổi tối'],
            ['ten_dich_vu' => 'Quấn cán vợt tại sân', 'don_vi' => 'lượt', 'don_gia' => 25000, 'cach_tinh' => DichVu::CACH_TINH_THEO_LAN, 'mo_ta' => 'Thay quấn cán chống trượt tại quầy'],
        ];

        foreach ($dichVuMau as $dv) {
            DichVu::updateOrCreate(
                ['ma_co_so' => $coSo->ma_co_so, 'ten_dich_vu' => $dv['ten_dich_vu']],
                $dv + ['dang_hoat_dong' => true]
            );
        }
    }
}

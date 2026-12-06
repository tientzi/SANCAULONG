<?php

use App\Http\Controllers\Auth\DangKyController;
use App\Http\Controllers\Auth\DangNhapController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\QuenMatKhauController;
use App\Http\Controllers\KhachHang\ChamSocController as KhachChamSocController;
use App\Http\Controllers\KhachHang\DatSanController as KhachDatSanController;
use App\Http\Controllers\KhachHang\DonCuaToiController;
use App\Http\Controllers\KhachHang\LichCoDinhController as KhachLichCoDinhController;
use App\Http\Controllers\QuanTri\BaoCaoDoanhThuController;
use App\Http\Controllers\QuanTri\ChamSocController as QuanTriChamSocController;
use App\Http\Controllers\QuanTri\CoSoSanController;
use App\Http\Controllers\QuanTri\DashboardController;
use App\Http\Controllers\QuanTri\DatSanQuayController;
use App\Http\Controllers\QuanTri\DichVuController;
use App\Http\Controllers\QuanTri\DonDatSanController;
use App\Http\Controllers\QuanTri\KhachHangController;
use App\Http\Controllers\QuanTri\KhuyenMaiController;
use App\Http\Controllers\QuanTri\LichCoDinhController;
use App\Http\Controllers\QuanTri\LichKhoaSanController;
use App\Http\Controllers\QuanTri\NhanVienController;
use App\Http\Controllers\QuanTri\PhanQuyenController;
use App\Http\Controllers\QuanTri\SanController;
use App\Http\Controllers\TaiKhoanController;
use App\Http\Controllers\ThongBaoController;
use App\Http\Controllers\TrangChuController;
use Illuminate\Support\Facades\Route;

// Trang chủ
Route::get('/', [TrangChuController::class, 'index'])->name('trang-chu');

// Xác thực tài khoản
Route::get('/dang-nhap', [DangNhapController::class, 'hienForm'])
    ->middleware('guest')
    ->name('dang-nhap');

Route::post('/dang-nhap', [DangNhapController::class, 'xuLy'])
    ->middleware('throttle:5,1')
    ->name('dang-nhap.xu-ly');

Route::post('/dang-nhap/google', [GoogleAuthController::class, 'xuLy'])
    ->middleware(['guest', 'throttle:10,1'])
    ->name('dang-nhap.google');

Route::get('/dang-ky', [DangKyController::class, 'hienForm'])
    ->middleware('guest')
    ->name('dang-ky');

Route::post('/dang-ky', [DangKyController::class, 'xuLy'])
    ->middleware('throttle:5,1')
    ->name('dang-ky.xu-ly');

Route::post('/dang-xuat', [DangNhapController::class, 'dangXuat'])
    ->middleware('auth')
    ->name('dang-xuat');

// Quên mật khẩu & Đặt lại mật khẩu qua Email
Route::middleware('guest')->group(function () {
    Route::get('/quen-mat-khau', [QuenMatKhauController::class, 'hienFormQuen'])->name('quen-mat-khau');
    Route::post('/quen-mat-khau', [QuenMatKhauController::class, 'guiLienKet'])->middleware('throttle:5,1')->name('quen-mat-khau.gui');
    Route::get('/dat-lai-mat-khau/{token}', [QuenMatKhauController::class, 'hienFormDatLai'])->name('dat-lai-mat-khau');
    Route::post('/dat-lai-mat-khau', [QuenMatKhauController::class, 'xuLyDatLai'])->middleware('throttle:10,1')->name('dat-lai-mat-khau.xu-ly');
});

// Khu vực Quản trị
Route::middleware(['auth'])->prefix('quan-tri')->name('quan-tri.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('vai_tro:ADMIN,OWNER,STAFF,CASHIER')
        ->name('dashboard');

    // Quản lý cơ sở sân
    Route::prefix('co-so')->name('co-so.')->group(function () {
        Route::middleware('quyen:co_so.quan_ly')->group(function () {
            Route::get('/them-moi', [CoSoSanController::class, 'create'])->name('create');
            Route::post('/', [CoSoSanController::class, 'store'])->name('store');
            Route::get('/{coSo}/chinh-sua', [CoSoSanController::class, 'edit'])->whereNumber('coSo')->name('edit');
            Route::put('/{coSo}', [CoSoSanController::class, 'update'])->whereNumber('coSo')->name('update');
            Route::delete('/{coSo}', [CoSoSanController::class, 'destroy'])->whereNumber('coSo')->name('destroy');
        });

        Route::middleware('quyen:bang_gia.quan_ly')->group(function () {
            Route::post('/dong-gia-chung', [CoSoSanController::class, 'capNhatDongGiaChung'])->name('dong-gia-chung');
            Route::post('/{coSo}/dong-gia', [CoSoSanController::class, 'capNhatDongGia'])->whereNumber('coSo')->name('dong-gia');
        });

        Route::middleware('quyen:co_so.quan_ly,don.van_hanh')->group(function () {
            Route::get('/', [CoSoSanController::class, 'index'])->name('index');
            Route::get('/{coSo}', [CoSoSanController::class, 'show'])->whereNumber('coSo')->name('show');
        });
    });

    // Quản lý sân lồng theo cơ sở
    Route::prefix('co-so/{coSo}/san')->name('san.')->whereNumber('coSo')->group(function () {
        Route::middleware('quyen:co_so.quan_ly')->group(function () {
            Route::get('/them-moi', [SanController::class, 'create'])->name('create');
            Route::post('/', [SanController::class, 'store'])->name('store');
            Route::get('/{san}/chinh-sua', [SanController::class, 'edit'])->whereNumber('san')->name('edit');
            Route::put('/{san}', [SanController::class, 'update'])->whereNumber('san')->name('update');
            Route::delete('/{san}', [SanController::class, 'destroy'])->whereNumber('san')->name('destroy');
        });

        Route::middleware('quyen:co_so.quan_ly,don.van_hanh')->group(function () {
            Route::get('/', [SanController::class, 'index'])->name('index');
            Route::get('/{san}', [SanController::class, 'show'])->whereNumber('san')->name('show');
        });
    });

    // Quản lý khuyến mãi
    Route::prefix('khuyen-mai')->name('khuyen-mai.')->group(function () {
        Route::middleware('quyen:bang_gia.quan_ly')->group(function () {
            Route::get('/them-moi', [KhuyenMaiController::class, 'create'])->name('create');
            Route::post('/', [KhuyenMaiController::class, 'store'])->name('store');
            Route::get('/{khuyenMai}/chinh-sua', [KhuyenMaiController::class, 'edit'])->whereNumber('khuyenMai')->name('edit');
            Route::put('/{khuyenMai}', [KhuyenMaiController::class, 'update'])->whereNumber('khuyenMai')->name('update');
            Route::delete('/{khuyenMai}', [KhuyenMaiController::class, 'destroy'])->whereNumber('khuyenMai')->name('destroy');
        });

        Route::middleware('quyen:bang_gia.quan_ly,don.van_hanh,cham_soc.xu_ly')->group(function () {
            Route::get('/', [KhuyenMaiController::class, 'index'])->name('index');
            Route::get('/{khuyenMai}', [KhuyenMaiController::class, 'show'])->whereNumber('khuyenMai')->name('show');
        });
    });

    // Đơn đặt sân: phân quyền động theo từng nhóm hành động
    Route::prefix('don-dat-san')->name('don-dat-san.')->group(function () {
        Route::middleware('quyen:don.xem')->group(function () {
            Route::get('/', [DonDatSanController::class, 'index'])->name('index');
            Route::get('/{don}', [DonDatSanController::class, 'show'])->whereNumber('don')->name('show');
        });
        Route::middleware('quyen:don.van_hanh')->group(function () {
            Route::post('/{don}/dich-vu', [DonDatSanController::class, 'themDichVu'])->whereNumber('don')->name('dich-vu.them');
            Route::delete('/{don}/dich-vu/{donDichVu}', [DonDatSanController::class, 'goDichVu'])->whereNumber(['don', 'donDichVu'])->name('dich-vu.go');
            Route::post('/{don}/nhan-san', [DonDatSanController::class, 'nhanSan'])->whereNumber('don')->name('nhan-san');
            Route::post('/{don}/hoan-thanh', [DonDatSanController::class, 'hoanThanh'])->whereNumber('don')->name('hoan-thanh');
        });
        Route::middleware('quyen:don.thanh_toan')->group(function () {
            Route::post('/{don}/xac-nhan-thanh-toan', [DonDatSanController::class, 'xacNhanThanhToan'])->whereNumber('don')->name('xac-nhan-thanh-toan');
        });
        Route::post('/{don}/huy', [DonDatSanController::class, 'huy'])->whereNumber('don')->middleware('quyen:don.huy')->name('huy');
        Route::post('/{don}/khach-khong-den', [DonDatSanController::class, 'khachKhongDen'])->whereNumber('don')->middleware('quyen:don.huy')->name('khach-khong-den');
    });

    // Dịch vụ đi kèm sân theo cơ sở
    Route::prefix('dich-vu')->name('dich-vu.')->group(function () {
        Route::get('/', [DichVuController::class, 'index'])->middleware('quyen:dich_vu.quan_ly,don.van_hanh')->name('index');
        Route::middleware('quyen:dich_vu.quan_ly')->group(function () {
            Route::post('/', [DichVuController::class, 'store'])->name('store');
            Route::get('/{dichVu}/chinh-sua', [DichVuController::class, 'edit'])->whereNumber('dichVu')->name('edit');
            Route::put('/{dichVu}', [DichVuController::class, 'update'])->whereNumber('dichVu')->name('update');
            Route::post('/{dichVu}/doi-trang-thai', [DichVuController::class, 'doiTrangThai'])->whereNumber('dichVu')->name('doi-trang-thai');
        });
    });

    // Báo cáo doanh thu
    Route::middleware('quyen:bao_cao.xem')->prefix('bao-cao-doanh-thu')->name('bao-cao-doanh-thu.')->group(function () {
        Route::get('/', [BaoCaoDoanhThuController::class, 'index'])->name('index');
    });

    // Đặt sân tại quầy
    Route::prefix('dat-san-quay')->name('dat-san-quay.')->middleware('quyen:don.dat_quay')->group(function () {
        Route::get('/', [DatSanQuayController::class, 'index'])->name('index');
        Route::get('/tim-khach', [DatSanQuayController::class, 'timKhach'])->name('tim-khach');
        Route::post('/', [DatSanQuayController::class, 'store'])->name('store');
    });

    // Lịch cố định hàng tuần, đóng tiền theo tháng
    Route::prefix('lich-co-dinh')->name('lich-co-dinh.')->group(function () {
        Route::post('/cau-hinh-giam', [LichCoDinhController::class, 'capNhatGiamGia'])
            ->middleware('quyen:bang_gia.quan_ly')
            ->name('cau-hinh-giam');

        Route::middleware('quyen:don.dat_quay')->group(function () {
            Route::get('/', [LichCoDinhController::class, 'index'])->name('index');
            Route::post('/', [LichCoDinhController::class, 'store'])->name('store');
            Route::post('/{lichCoDinh}/dung', [LichCoDinhController::class, 'dung'])->whereNumber('lichCoDinh')->name('dung');
        });
    });

    // Lịch khóa sân
    Route::prefix('lich-khoa-san')->name('lich-khoa-san.')->group(function () {
        Route::get('/', [LichKhoaSanController::class, 'index'])->middleware('quyen:khoa_san.quan_ly,don.van_hanh')->name('index');
        Route::middleware('quyen:khoa_san.quan_ly')->group(function () {
            Route::post('/', [LichKhoaSanController::class, 'store'])->name('store');
            Route::delete('/{lichKhoa}', [LichKhoaSanController::class, 'destroy'])->whereNumber('lichKhoa')->name('destroy');
        });
    });

    // Ma trận phân quyền động
    Route::prefix('phan-quyen')->name('phan-quyen.')->middleware('quyen:phan_quyen.quan_ly')->group(function () {
        Route::get('/', [PhanQuyenController::class, 'index'])->name('index');
        Route::post('/', [PhanQuyenController::class, 'capNhat'])->name('cap-nhat');
    });

    // Quản lý khách hàng (Chăm sóc khách hàng)
    Route::prefix('khach-hang')->name('khach-hang.')->middleware('quyen:cham_soc.xu_ly')->group(function () {
        Route::get('/', [KhachHangController::class, 'index'])->name('index');
        Route::get('/{khachHang}', [KhachHangController::class, 'show'])->whereNumber('khachHang')->name('show');
        Route::put('/{khachHang}', [KhachHangController::class, 'update'])->whereNumber('khachHang')->name('update');
        Route::post('/{khachHang}/doi-trang-thai', [KhachHangController::class, 'doiTrangThai'])->whereNumber('khachHang')->name('doi-trang-thai');
        Route::post('/{khachHang}/dieu-chinh-diem', [KhachHangController::class, 'dieuChinhDiem'])->whereNumber('khachHang')->name('dieu-chinh-diem');
    });

    // Hạng/Phần thưởng Loyalty
    Route::prefix('loyalty')->name('loyalty.')->group(function () {
        Route::get('/', [QuanTriChamSocController::class, 'loyalty'])->middleware('quyen:cham_soc.xu_ly,bang_gia.quan_ly')->name('index');
        Route::middleware('quyen:bang_gia.quan_ly')->group(function () {
            Route::post('/phan-thuong', [QuanTriChamSocController::class, 'luuPhanThuong'])->name('phan-thuong.luu');
            Route::put('/phan-thuong/{phanThuong}', [QuanTriChamSocController::class, 'capNhatPhanThuong'])->whereNumber('phanThuong')->name('phan-thuong.cap-nhat');
            Route::put('/hang/{hang}', [QuanTriChamSocController::class, 'capNhatHang'])->whereNumber('hang')->name('hang.cap-nhat');
        });
    });

    // Quản lý nhân viên
    Route::prefix('nhan-vien')->name('nhan-vien.')->middleware('quyen:nhan_vien.quan_ly')->group(function () {
        Route::get('/', [NhanVienController::class, 'index'])->name('index');
        Route::get('/them-moi', [NhanVienController::class, 'create'])->name('create');
        Route::post('/', [NhanVienController::class, 'store'])->name('store');
        Route::get('/{nhanVien}/chinh-sua', [NhanVienController::class, 'edit'])->whereNumber('nhanVien')->name('edit');
        Route::put('/{nhanVien}', [NhanVienController::class, 'update'])->whereNumber('nhanVien')->name('update');
        Route::post('/{nhanVien}/doi-trang-thai', [NhanVienController::class, 'doiTrangThai'])->whereNumber('nhanVien')->name('doi-trang-thai');
        Route::post('/{nhanVien}/dat-lai-mat-khau', [NhanVienController::class, 'datLaiMatKhau'])->whereNumber('nhanVien')->name('dat-lai-mat-khau');
    });
});

// Đặt sân cho khách: ai cũng xem được lưới giờ, phải đăng nhập tài khoản khách hàng mới đặt được
Route::get('/dat-san', [KhachDatSanController::class, 'index'])->name('dat-san.index');
Route::post('/dat-san', [KhachDatSanController::class, 'store'])
    ->middleware(['auth', 'vai_tro:CUSTOMER', 'throttle:20,1'])
    ->name('dat-san.store');

// Tài khoản cá nhân (mọi người dùng đã đăng nhập)
Route::middleware('auth')->prefix('tai-khoan')->name('tai-khoan.')->group(function () {
    Route::get('/', [TaiKhoanController::class, 'show'])->name('show');
    Route::put('/thong-tin', [TaiKhoanController::class, 'capNhatThongTin'])->name('thong-tin');
    Route::put('/mat-khau', [TaiKhoanController::class, 'doiMatKhau'])->middleware('throttle:5,1')->name('mat-khau');
});

// Thông báo trong app (mọi người dùng đã đăng nhập)
Route::middleware('auth')->prefix('thong-bao')->name('thong-bao.')->group(function () {
    Route::get('/', [ThongBaoController::class, 'index'])->name('index');
    Route::post('/doc-tat-ca', [ThongBaoController::class, 'docTatCa'])->name('doc-tat-ca');
    Route::post('/{id}/da-doc', [ThongBaoController::class, 'daDoc'])->name('da-doc');
});

// Lịch cố định cho khách (đồng giá ngày thường cả lễ + giảm 10% tổng hóa đơn)
Route::get('/lich-co-dinh', [KhachLichCoDinhController::class, 'index'])->name('lich-co-dinh.index');
Route::post('/lich-co-dinh', [KhachLichCoDinhController::class, 'store'])
    ->middleware(['auth', 'vai_tro:CUSTOMER', 'throttle:10,1'])
    ->name('lich-co-dinh.store');

// Đơn của tôi (khách hàng)
Route::middleware(['auth', 'vai_tro:CUSTOMER'])->prefix('don-cua-toi')->name('don-cua-toi.')->group(function () {
    Route::get('/', [DonCuaToiController::class, 'index'])->name('index');
    Route::get('/{don}', [DonCuaToiController::class, 'show'])->whereNumber('don')->name('show');
    Route::post('/{don}/kieu-thanh-toan-dich-vu', [DonCuaToiController::class, 'capNhatKieuThanhToanDichVu'])->whereNumber('don')->name('kieu-thanh-toan-dich-vu');
    Route::post('/{don}/huy', [DonCuaToiController::class, 'huy'])->whereNumber('don')->name('huy');
});

// Tích điểm & Đổi thưởng (khách hàng)
Route::middleware(['auth', 'vai_tro:CUSTOMER'])->group(function () {
    Route::get('/tich-diem', [KhachChamSocController::class, 'tichDiem'])->name('tich-diem.index');
    Route::post('/tich-diem/{phanThuong}/doi', [KhachChamSocController::class, 'doiThuong'])->whereNumber('phanThuong')->name('tich-diem.doi-thuong');
});

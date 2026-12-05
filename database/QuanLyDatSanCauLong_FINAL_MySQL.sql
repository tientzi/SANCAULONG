-- =====================================================================
-- QUẢN LÝ SÂN CẦU LÔNG - DATABASE FINAL
-- MySQL 8.0+ / InnoDB / utf8mb4
--
-- Phiên bản cuối cùng - BOOKING linh hoạt:
--   - KHÔNG dùng khung giờ cố định.
--   - Khách có thể đặt 13:00 -> 15:30, 17:30 -> 19:00, ...
--   - Giờ bắt đầu/kết thúc phải làm tròn theo bước 30 phút.
--   - Giá tính theo GIÁ / GIỜ và được tách thành nhiều đoạn nếu booking
--     đi qua nhiều mức giá (giờ thường -> cao điểm, ngày thường -> ngày lễ...).
--   - Chống double-booking bằng:
--       lich_san_ngay + TRANSACTION + SELECT ... FOR UPDATE
--       + kiểm tra overlap khoảng thời gian.
--
-- Phạm vi:
--   - Hệ thống quản lý sân của chính chủ sân, KHÔNG phải marketplace.
--   - 1 tài khoản chỉ có 1 vai trò.
--   - Khách vãng lai / thành viên / khách đặt cố định.
--   - Một đơn có thể gồm nhiều sân / nhiều khoảng thời gian.
--   - Có GIU_CHO và thời gian hết hạn giữ chỗ.
--   - Thanh toán mô phỏng: TIEN_MAT / CHUYEN_KHOAN.
--   - Không có hoa hồng, đối soát marketplace, yêu thích, khiếu nại.
--
-- ACID:
--   A - Atomicity   : đặt nhiều sân phải COMMIT toàn bộ hoặc ROLLBACK toàn bộ.
--   C - Consistency : PK, FK, UNIQUE, CHECK, trigger, snapshot giá.
--   I - Isolation   : khóa dòng lich_san_ngay bằng SELECT ... FOR UPDATE.
--   D - Durability  : ENGINE=InnoDB.
-- =====================================================================

DROP DATABASE IF EXISTS quan_ly_san_cau_long;
CREATE DATABASE quan_ly_san_cau_long
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE quan_ly_san_cau_long;
SET NAMES utf8mb4;

-- =====================================================================
-- 01. VAI TRÒ
-- =====================================================================
CREATE TABLE vai_tro (
    ma_vai_tro INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_code VARCHAR(30) NOT NULL UNIQUE,
    ten_vai_tro VARCHAR(100) NOT NULL,
    mo_ta VARCHAR(500) NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
-- 02. NGƯỜI DÙNG
-- Khách tại quầy chỉ cần họ tên + SĐT.
-- Email/mật khẩu có thể NULL đến khi khách kích hoạt tài khoản.
-- =====================================================================
CREATE TABLE nguoi_dung (
    ma_nguoi_dung BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_vai_tro INT UNSIGNED NOT NULL,

    ho_ten VARCHAR(150) NOT NULL,
    so_dien_thoai VARCHAR(20) NULL,
    email VARCHAR(255) NULL,
    google_uid VARCHAR(128) NULL,
    mat_khau_hash VARCHAR(255) NULL,
    anh_dai_dien VARCHAR(1000) NULL,

    trang_thai ENUM('CHUA_KICH_HOAT','ACTIVE','LOCKED','DELETED')
        NOT NULL DEFAULT 'CHUA_KICH_HOAT',

    da_xac_thuc_dien_thoai BOOLEAN NOT NULL DEFAULT FALSE,
    lan_dang_nhap_cuoi DATETIME NULL,

    ma_nguoi_tao BIGINT UNSIGNED NULL,

    -- Chi nhánh mà nhân viên (STAFF) làm việc. NULL = không gắn cơ sở nào.
    -- FK tới co_so_san được thêm bằng ALTER TABLE ở cuối bảng co_so_san (vì co_so_san tạo sau).
    ma_co_so BIGINT UNSIGNED NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_nguoi_dung_sdt UNIQUE (so_dien_thoai),
    CONSTRAINT uq_nguoi_dung_email UNIQUE (email),
    CONSTRAINT uq_nguoi_dung_google_uid UNIQUE (google_uid),

    CONSTRAINT fk_nguoi_dung_vai_tro
        FOREIGN KEY (ma_vai_tro)
        REFERENCES vai_tro(ma_vai_tro),

    CONSTRAINT fk_nguoi_dung_nguoi_tao
        FOREIGN KEY (ma_nguoi_tao)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE SET NULL,

    INDEX idx_nguoi_dung_co_so (ma_co_so)
) ENGINE=InnoDB;

-- =====================================================================
-- 03. HỒ SƠ CHỦ SÂN
-- =====================================================================
CREATE TABLE ho_so_chu_san (
    ma_nguoi_dung BIGINT UNSIGNED PRIMARY KEY,

    so_cccd VARCHAR(20) NULL,
    ma_so_thue VARCHAR(50) NULL,

    ten_tai_khoan_ngan_hang VARCHAR(150) NULL,
    so_tai_khoan_ngan_hang VARCHAR(100) NULL,
    ten_ngan_hang VARCHAR(150) NULL,

    ghi_chu VARCHAR(500) NULL,

    CONSTRAINT uq_ho_so_chu_san_cccd UNIQUE (so_cccd),

    CONSTRAINT fk_ho_so_chu_san_user
        FOREIGN KEY (ma_nguoi_dung)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 04. HỒ SƠ KHÁCH HÀNG
-- Loại khách không lưu cố định ở đây vì có thể thay đổi theo thời gian.
-- =====================================================================
CREATE TABLE ho_so_khach_hang (
    ma_nguoi_dung BIGINT UNSIGNED PRIMARY KEY,

    ngay_sinh DATE NULL,
    gioi_tinh ENUM('NAM','NU','KHAC') NULL,
    ghi_chu VARCHAR(1000) NULL,
    diem_kha_dung INT UNSIGNED NOT NULL DEFAULT 0,
    diem_tich_luy INT UNSIGNED NOT NULL DEFAULT 0,
    ma_hang BIGINT UNSIGNED NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_ho_so_khach_hang_user
        FOREIGN KEY (ma_nguoi_dung)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 05. CƠ SỞ SÂN
-- =====================================================================
CREATE TABLE co_so_san (
    ma_co_so BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_chu_san BIGINT UNSIGNED NOT NULL,

    ma_co_so_code VARCHAR(30) NOT NULL UNIQUE,
    ten_co_so VARCHAR(255) NOT NULL,

    dia_chi VARCHAR(500) NOT NULL,
    phuong_xa VARCHAR(150) NULL,
    tinh_thanh VARCHAR(150) NOT NULL,

    so_dien_thoai VARCHAR(20) NULL,
    gio_mo_cua TIME NOT NULL,
    gio_dong_cua TIME NOT NULL,
    phan_tram_giam_co_dinh DECIMAL(5,2) NOT NULL DEFAULT 10.00,

    mo_ta TEXT NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_co_so_chu_san
        FOREIGN KEY (ma_chu_san)
        REFERENCES nguoi_dung(ma_nguoi_dung),

    CONSTRAINT ck_co_so_gio
        CHECK (gio_dong_cua > gio_mo_cua)
) ENGINE=InnoDB;

-- Gắn nhân viên với cơ sở (vòng phụ thuộc nguoi_dung <-> co_so_san nên thêm FK ở đây).
ALTER TABLE nguoi_dung
    ADD CONSTRAINT fk_nguoi_dung_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so)
        ON DELETE SET NULL;

-- =====================================================================
-- 06. SÂN
-- =====================================================================
CREATE TABLE san (
    ma_san BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_co_so BIGINT UNSIGNED NOT NULL,

    ma_san_code VARCHAR(30) NOT NULL,
    ten_san VARCHAR(100) NOT NULL,
    so_san INT UNSIGNED NOT NULL,

    loai_mat_san VARCHAR(100) NULL,
    loai_san ENUM('TRONG_NHA','NGOAI_TROI') NOT NULL DEFAULT 'TRONG_NHA',

    trang_thai ENUM('HOAT_DONG','TAM_KHOA','NGUNG_HOAT_DONG')
        NOT NULL DEFAULT 'HOAT_DONG',

    mo_ta VARCHAR(1000) NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_san_co_so_code UNIQUE (ma_co_so, ma_san_code),
    CONSTRAINT uq_san_co_so_so UNIQUE (ma_co_so, so_san),

    CONSTRAINT fk_san_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so)
) ENGINE=InnoDB;

-- =====================================================================
-- 07. NGÀY ĐẶC BIỆT
-- Dùng để xác định ngày nào áp dụng bảng giá NGAY_LE.
-- Có thể mở rộng thêm các ngày đặc biệt trong tương lai.
-- =====================================================================
CREATE TABLE ngay_dac_biet (
    ma_ngay_dac_biet BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- NULL = ngày chung cho mọi cơ sở (chỉ ADMIN sửa); có giá trị = riêng cơ sở đó.
    -- Cơ sở có dòng riêng cho cùng 1 ngày thì dòng riêng được ưu tiên hơn dòng chung
    -- (vd cơ sở muốn không áp giá lễ ngày đó: tạo dòng riêng ap_dung_gia_ngay_le = FALSE).
    -- Cố ý không ON DELETE SET NULL: tránh ngày riêng biến thành ngày chung.
    ma_co_so BIGINT UNSIGNED NULL,

    ngay DATE NOT NULL,
    ten_ngay VARCHAR(255) NOT NULL,
    loai_ngay ENUM('NGAY_LE','NGAY_DAC_BIET') NOT NULL DEFAULT 'NGAY_LE',
    ap_dung_gia_ngay_le BOOLEAN NOT NULL DEFAULT TRUE,
    ghi_chu VARCHAR(500) NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- NULL không bị UNIQUE chặn trùng => ứng dụng phải kiểm tra thêm cho ngày chung
    -- (xem patch 2026-11-22_ngay_dac_biet_ma_co_so.sql).
    CONSTRAINT uq_ngay_dac_biet_co_so_ngay UNIQUE (ma_co_so, ngay),

    CONSTRAINT fk_ngay_dac_biet_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so),

    INDEX idx_ngay_dac_biet_ngay (ngay)
) ENGINE=InnoDB;

-- =====================================================================
-- 08. BẢNG GIÁ SÂN
--
-- Giá được định nghĩa theo:
--   Sân + loại ngày + loại khách + khoảng giờ + thời gian hiệu lực.
--
-- Ví dụ:
--   Sân 1 / NGAY_THUONG / VANG_LAI / 05:00-16:00 = 60.000đ/giờ
--   Sân 1 / NGAY_THUONG / VANG_LAI / 16:00-22:00 = 100.000đ/giờ
--
-- Booking 15:00-17:30 sẽ được tách:
--   15:00-16:00 x 60k
--   16:00-17:30 x 100k
-- =====================================================================
CREATE TABLE bang_gia_san (
    ma_gia BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_san BIGINT UNSIGNED NOT NULL,

    loai_ngay ENUM('NGAY_THUONG','CUOI_TUAN','NGAY_LE') NOT NULL,
    loai_khach ENUM('VANG_LAI','THANH_VIEN','CO_DINH') NOT NULL,

    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,

    gia_moi_gio DECIMAL(12,2) NOT NULL,

    tu_ngay DATE NULL,
    den_ngay DATE NULL,

    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_bang_gia_san
        FOREIGN KEY (ma_san)
        REFERENCES san(ma_san),

    CONSTRAINT ck_bang_gia_gio
        CHECK (gio_ket_thuc > gio_bat_dau),

    CONSTRAINT ck_bang_gia_lam_tron
        CHECK (
            MOD(MINUTE(gio_bat_dau), 30) = 0
            AND SECOND(gio_bat_dau) = 0
            AND MOD(MINUTE(gio_ket_thuc), 30) = 0
            AND SECOND(gio_ket_thuc) = 0
        ),

    CONSTRAINT ck_bang_gia_tien
        CHECK (gia_moi_gio >= 0),

    CONSTRAINT ck_bang_gia_ngay
        CHECK (
            den_ngay IS NULL
            OR tu_ngay IS NULL
            OR den_ngay >= tu_ngay
        ),

    INDEX idx_bang_gia_tra_cuu (
        ma_san,
        loai_ngay,
        loai_khach,
        gio_bat_dau,
        gio_ket_thuc,
        dang_hoat_dong
    )
) ENGINE=InnoDB;

-- =====================================================================
-- 09. LỊCH SÂN THEO NGÀY - BẢNG KHÓA GIAO DỊCH
--
-- Không phải dữ liệu booking chính.
-- Mỗi sân + ngày chỉ có 1 dòng để các transaction cùng khóa vào.
--
-- Khi đặt sân:
--   INSERT ... ON DUPLICATE KEY UPDATE
--   SELECT ... FOR UPDATE
-- rồi mới kiểm tra overlap và insert booking.
-- =====================================================================
CREATE TABLE lich_san_ngay (
    ma_san BIGINT UNSIGNED NOT NULL,
    ngay DATE NOT NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (ma_san, ngay),

    CONSTRAINT fk_lich_san_ngay_san
        FOREIGN KEY (ma_san)
        REFERENCES san(ma_san)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 10. LỊCH KHÓA SÂN
--
-- Dùng khi bảo trì, đóng sân đột xuất, sự kiện...
--
-- Nếu gio_bat_dau và gio_ket_thuc cùng NULL => khóa cả ngày.
-- Nếu có giờ => khóa đúng khoảng giờ.
-- =====================================================================
CREATE TABLE lich_khoa_san (
    ma_lich_khoa BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_san BIGINT UNSIGNED NOT NULL,
    ngay DATE NOT NULL,

    gio_bat_dau TIME NULL,
    gio_ket_thuc TIME NULL,

    ly_do VARCHAR(500) NOT NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_lich_khoa_san
        FOREIGN KEY (ma_san)
        REFERENCES san(ma_san)
        ON DELETE CASCADE,

    CONSTRAINT ck_lich_khoa_gio_null
        CHECK (
            (gio_bat_dau IS NULL AND gio_ket_thuc IS NULL)
            OR
            (gio_bat_dau IS NOT NULL AND gio_ket_thuc IS NOT NULL)
        ),

    CONSTRAINT ck_lich_khoa_gio
        CHECK (
            gio_bat_dau IS NULL
            OR gio_ket_thuc > gio_bat_dau
        ),

    CONSTRAINT ck_lich_khoa_lam_tron
        CHECK (
            gio_bat_dau IS NULL
            OR (
                MOD(MINUTE(gio_bat_dau), 30) = 0
                AND SECOND(gio_bat_dau) = 0
                AND MOD(MINUTE(gio_ket_thuc), 30) = 0
                AND SECOND(gio_ket_thuc) = 0
            )
        ),

    INDEX idx_lich_khoa_tra_cuu (ma_san, ngay, gio_bat_dau, gio_ket_thuc)
) ENGINE=InnoDB;

-- =====================================================================
-- 11. GÓI THÀNH VIÊN
--
-- Thành viên được nhận diện qua đăng ký đang HOAT_DONG.
-- Giá ưu đãi được lấy từ bang_gia_san với loai_khach = THANH_VIEN.
-- Không lưu thêm % giảm ở đây để tránh giảm giá hai lần.
-- =====================================================================
CREATE TABLE goi_thanh_vien (
    ma_goi BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- Mỗi cơ sở có gói riêng; giá thành viên chỉ áp ở đúng cơ sở này.
    ma_co_so BIGINT UNSIGNED NOT NULL,

    ma_code VARCHAR(30) NOT NULL,
    ten_goi VARCHAR(150) NOT NULL,

    phi_hang_thang DECIMAL(12,2) NOT NULL,

    -- Chỉ được giá THANH_VIEN khi đặt trước giờ chơi ít nhất N giờ (đã chốt: 8).
    so_gio_dat_truoc_toi_thieu INT UNSIGNED NOT NULL DEFAULT 8,
    cho_phep_dat_co_dinh BOOLEAN NOT NULL DEFAULT TRUE,

    mo_ta VARCHAR(1000) NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT ck_goi_phi
        CHECK (phi_hang_thang >= 0),

    CONSTRAINT uq_goi_thanh_vien_co_so_code UNIQUE (ma_co_so, ma_code),

    CONSTRAINT fk_goi_thanh_vien_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so)
) ENGINE=InnoDB;

-- =====================================================================
-- 12. ĐĂNG KÝ THÀNH VIÊN
-- muc_phi_da_chot là snapshot phí thành viên tại thời điểm mua.
-- =====================================================================
CREATE TABLE dang_ky_thanh_vien (
    ma_dang_ky BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_khach_hang BIGINT UNSIGNED NOT NULL,
    ma_goi BIGINT UNSIGNED NOT NULL,

    tu_ngay DATE NOT NULL,
    den_ngay DATE NOT NULL,

    muc_phi_da_chot DECIMAL(12,2) NOT NULL,

    trang_thai ENUM('CHO_THANH_TOAN','HOAT_DONG','HET_HAN','DA_HUY')
        NOT NULL DEFAULT 'CHO_THANH_TOAN',

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_dang_ky_khach
        FOREIGN KEY (ma_khach_hang)
        REFERENCES nguoi_dung(ma_nguoi_dung),

    CONSTRAINT fk_dang_ky_goi
        FOREIGN KEY (ma_goi)
        REFERENCES goi_thanh_vien(ma_goi),

    CONSTRAINT ck_dang_ky_ngay
        CHECK (den_ngay >= tu_ngay),

    CONSTRAINT ck_dang_ky_phi
        CHECK (muc_phi_da_chot >= 0),

    INDEX idx_dang_ky_khach_thoi_gian
        (ma_khach_hang, tu_ngay, den_ngay, trang_thai)
) ENGINE=InnoDB;

-- =====================================================================
-- 13. LỊCH ĐẶT CỐ ĐỊNH
--
-- Ví dụ:
--   Khách A - Sân 2 - Thứ 3 - 18:30 -> 20:30
--   từ 01/09 đến 30/09.
--
-- Khi lịch cố định được kích hoạt, ứng dụng nên sinh booking cụ thể
-- theo từng ngày để cùng đi qua cơ chế chống trùng của chi_tiet_dat_san.
-- =====================================================================
CREATE TABLE lich_dat_co_dinh (
    ma_lich_co_dinh BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_khach_hang BIGINT UNSIGNED NOT NULL,
    ma_dang_ky_thanh_vien BIGINT UNSIGNED NULL,

    ma_san BIGINT UNSIGNED NOT NULL,

    -- Các thứ trong tuần, quy ước 1=Thứ Hai ... 7=Chủ Nhật (vd '1,3,5' = Thứ Hai, Tư, Sáu).
    -- Đóng tiền theo tháng: mỗi tháng là một don_dat_san (don_dat_san.ma_lich_co_dinh, ky_lich_co_dinh).
    -- den_ngay = ngày cuối của tháng đã đóng tiền / đang giữ gần nhất.
    cac_thu SET('1','2','3','4','5','6','7') NOT NULL,

    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,

    tu_ngay DATE NOT NULL,
    den_ngay DATE NOT NULL,

    phi_co_dinh_da_chot DECIMAL(12,2) NOT NULL DEFAULT 0,

    trang_thai ENUM(
        'CHO_THANH_TOAN',
        'HOAT_DONG',
        'TAM_DUNG',
        'HET_HAN',
        'DA_HUY'
    ) NOT NULL DEFAULT 'CHO_THANH_TOAN',

    ghi_chu VARCHAR(1000) NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_lich_co_dinh_khach
        FOREIGN KEY (ma_khach_hang)
        REFERENCES nguoi_dung(ma_nguoi_dung),

    CONSTRAINT fk_lich_co_dinh_dang_ky
        FOREIGN KEY (ma_dang_ky_thanh_vien)
        REFERENCES dang_ky_thanh_vien(ma_dang_ky)
        ON DELETE SET NULL,

    CONSTRAINT fk_lich_co_dinh_san
        FOREIGN KEY (ma_san)
        REFERENCES san(ma_san),

    CONSTRAINT ck_lich_co_dinh_gio
        CHECK (gio_ket_thuc > gio_bat_dau),

    CONSTRAINT ck_lich_co_dinh_lam_tron
        CHECK (
            MOD(MINUTE(gio_bat_dau), 30) = 0
            AND SECOND(gio_bat_dau) = 0
            AND MOD(MINUTE(gio_ket_thuc), 30) = 0
            AND SECOND(gio_ket_thuc) = 0
        ),

    CONSTRAINT ck_lich_co_dinh_ngay
        CHECK (den_ngay >= tu_ngay),

    CONSTRAINT ck_lich_co_dinh_phi
        CHECK (phi_co_dinh_da_chot >= 0),

    INDEX idx_lich_co_dinh_tra_cuu (ma_san, trang_thai, tu_ngay, den_ngay)
) ENGINE=InnoDB;

-- =====================================================================
-- 14. KHUYẾN MÃI
-- =====================================================================
CREATE TABLE khuyen_mai (
    ma_khuyen_mai BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_code VARCHAR(50) NOT NULL,

    -- NULL = khuyến mãi toàn hệ thống (chỉ ADMIN sửa); có giá trị = riêng cơ sở đó.
    -- Cố ý không ON DELETE SET NULL: tránh khuyến mãi riêng biến thành toàn hệ thống.
    ma_co_so BIGINT UNSIGNED NULL,
    ma_khach_hang BIGINT UNSIGNED NULL,

    ten_khuyen_mai VARCHAR(150) NOT NULL,

    loai_giam ENUM('PHAN_TRAM','SO_TIEN') NOT NULL,
    gia_tri_giam DECIMAL(12,2) NOT NULL,

    giam_toi_da DECIMAL(12,2) NULL,
    don_hang_toi_thieu DECIMAL(12,2) NOT NULL DEFAULT 0,

    ap_dung_cho ENUM('TAT_CA','VANG_LAI','THANH_VIEN','CO_DINH')
        NOT NULL DEFAULT 'TAT_CA',

    tu_luc DATETIME NOT NULL,
    den_luc DATETIME NOT NULL,

    so_luong_toi_da INT UNSIGNED NULL,
    so_luong_da_dung INT UNSIGNED NOT NULL DEFAULT 0,

    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,

    -- Hai cơ sở được dùng cùng tên mã. NULL (toàn hệ thống) không bị UNIQUE chặn trùng
    -- => ứng dụng phải kiểm tra thêm (xem patch 2026-11-22_khuyen_mai_ma_co_so.sql).
    CONSTRAINT uq_khuyen_mai_co_so_code UNIQUE (ma_co_so, ma_code),

    CONSTRAINT fk_khuyen_mai_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so),

    CONSTRAINT ck_khuyen_mai_gia_tri
        CHECK (
            (loai_giam = 'PHAN_TRAM' AND gia_tri_giam BETWEEN 0 AND 100)
            OR
            (loai_giam = 'SO_TIEN' AND gia_tri_giam >= 0)
        ),

    CONSTRAINT ck_khuyen_mai_giam_max
        CHECK (giam_toi_da IS NULL OR giam_toi_da >= 0),

    CONSTRAINT ck_khuyen_mai_don_min
        CHECK (don_hang_toi_thieu >= 0),

    CONSTRAINT ck_khuyen_mai_thoi_gian
        CHECK (den_luc > tu_luc),

    CONSTRAINT ck_khuyen_mai_so_luong
        CHECK (
            so_luong_toi_da IS NULL
            OR so_luong_da_dung <= so_luong_toi_da
        ),

    INDEX idx_khuyen_mai_ma_code (ma_code)
) ENGINE=InnoDB;

-- =====================================================================
-- 15. ĐƠN ĐẶT SÂN
--
-- Một đơn có thể có nhiều chi tiết đặt sân.
-- loai_khach_ap_dung là SNAPSHOT tại lúc tính giá.
-- =====================================================================
CREATE TABLE don_dat_san (
    ma_don_dat BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_don_code VARCHAR(40) NOT NULL UNIQUE,

    ma_khach_hang BIGINT UNSIGNED NOT NULL,
    ma_nhan_vien_tao BIGINT UNSIGNED NULL,
    ma_khuyen_mai BIGINT UNSIGNED NULL,

    -- Đơn của một tháng trong lịch cố định (NULL = đơn thường). ky_lich_co_dinh = ngày 1 của tháng.
    ma_lich_co_dinh BIGINT UNSIGNED NULL,
    ky_lich_co_dinh DATE NULL,

    loai_khach_ap_dung ENUM('VANG_LAI','THANH_VIEN','CO_DINH')
        NOT NULL DEFAULT 'VANG_LAI',

    tien_san DECIMAL(12,2) NOT NULL DEFAULT 0,
    tien_giam DECIMAL(12,2) NOT NULL DEFAULT 0,
    tien_dich_vu DECIMAL(12,2) NOT NULL DEFAULT 0,
    tien_hang DECIMAL(12,2) NOT NULL DEFAULT 0,
    kieu_thanh_toan_dich_vu ENUM('TINH_SAU','GOM_VOI_COC') NOT NULL DEFAULT 'TINH_SAU',
    tong_thanh_toan DECIMAL(12,2) NOT NULL DEFAULT 0,
    -- Tiền cọc sân giữ lại khi khách hủy sau khi đã cọc / khách không đến (không hoàn, tính doanh thu).
    tien_giu_lai DECIMAL(12,2) NOT NULL DEFAULT 0,
    thoi_gian_giu_lai DATETIME NULL,

    trang_thai ENUM(
        'GIU_CHO',
        'DA_XAC_NHAN',
        'DA_NHAN_SAN',
        'HOAN_THANH',
        'DA_HUY',
        'HET_HAN'
    ) NOT NULL DEFAULT 'GIU_CHO',

    thoi_gian_het_han_giu_cho DATETIME NULL,

    ghi_chu VARCHAR(1000) NULL,
    ly_do_huy VARCHAR(1000) NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_don_dat_khach
        FOREIGN KEY (ma_khach_hang)
        REFERENCES nguoi_dung(ma_nguoi_dung),

    CONSTRAINT fk_don_dat_nhan_vien
        FOREIGN KEY (ma_nhan_vien_tao)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE SET NULL,

    CONSTRAINT fk_don_dat_khuyen_mai
        FOREIGN KEY (ma_khuyen_mai)
        REFERENCES khuyen_mai(ma_khuyen_mai)
        ON DELETE SET NULL,

    CONSTRAINT fk_don_dat_lich_co_dinh
        FOREIGN KEY (ma_lich_co_dinh)
        REFERENCES lich_dat_co_dinh(ma_lich_co_dinh)
        ON DELETE SET NULL,

    -- Mỗi lịch cố định chỉ có 1 đơn cho mỗi tháng.
    CONSTRAINT uq_don_dat_lich_ky UNIQUE (ma_lich_co_dinh, ky_lich_co_dinh),

    CONSTRAINT ck_don_dat_tien_san
        CHECK (tien_san >= 0),

    CONSTRAINT ck_don_dat_tien_giam
        CHECK (tien_giam >= 0),

    CONSTRAINT ck_don_dat_tien_dich_vu
        CHECK (tien_dich_vu >= 0),

    CONSTRAINT ck_don_dat_tien_hang
        CHECK (tien_hang >= 0),

    CONSTRAINT ck_don_dat_tong
        CHECK (tong_thanh_toan >= 0),

    CONSTRAINT ck_don_dat_tien_logic
        CHECK (
            tong_thanh_toan = GREATEST(tien_san - tien_giam, 0) + tien_dich_vu + tien_hang
        ),

    CONSTRAINT ck_don_dat_giu_cho
        CHECK (
            trang_thai <> 'GIU_CHO'
            OR thoi_gian_het_han_giu_cho IS NOT NULL
        ),

    INDEX idx_don_dat_khach_ngay
        (ma_khach_hang, ngay_tao),

    INDEX idx_don_dat_trang_thai_het_han
        (trang_thai, thoi_gian_het_han_giu_cho)
) ENGINE=InnoDB;

-- =====================================================================
-- 16. CHI TIẾT ĐẶT SÂN
--
-- Không còn ma_khung_gio.
-- Booking dùng khoảng giờ trực tiếp.
--
-- Overlap:
--   new_start < existing_end
--   AND new_end > existing_start
--
-- Ví dụ:
--   13:00-15:30 và 14:00-16:00 => trùng.
--   13:00-15:30 và 15:30-17:00 => không trùng.
-- =====================================================================
CREATE TABLE chi_tiet_dat_san (
    ma_chi_tiet BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_don_dat BIGINT UNSIGNED NOT NULL,
    ma_san BIGINT UNSIGNED NOT NULL,

    ngay_choi DATE NOT NULL,
    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,

    -- Tổng tiền của riêng khoảng sân này sau khi tách các đoạn giá.
    tien_san DECIMAL(12,2) NOT NULL DEFAULT 0,

    trang_thai ENUM(
        'GIU_CHO',
        'DA_DAT',
        'DA_NHAN_SAN',
        'HOAN_THANH',
        'DA_HUY',
        'HET_HAN'
    ) NOT NULL DEFAULT 'GIU_CHO',
    da_nhac_truoc_gio BOOLEAN NOT NULL DEFAULT FALSE,
    da_nhac_chot BOOLEAN NOT NULL DEFAULT FALSE,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_chi_tiet_don
        FOREIGN KEY (ma_don_dat)
        REFERENCES don_dat_san(ma_don_dat)
        ON DELETE CASCADE,

    CONSTRAINT fk_chi_tiet_san
        FOREIGN KEY (ma_san)
        REFERENCES san(ma_san),

    CONSTRAINT ck_chi_tiet_gio
        CHECK (gio_ket_thuc > gio_bat_dau),

    CONSTRAINT ck_chi_tiet_lam_tron
        CHECK (
            MOD(MINUTE(gio_bat_dau), 30) = 0
            AND SECOND(gio_bat_dau) = 0
            AND MOD(MINUTE(gio_ket_thuc), 30) = 0
            AND SECOND(gio_ket_thuc) = 0
        ),

    CONSTRAINT ck_chi_tiet_tien
        CHECK (tien_san >= 0),

    INDEX idx_chi_tiet_tra_cuu (
        ma_san,
        ngay_choi,
        gio_bat_dau,
        gio_ket_thuc,
        trang_thai
    ),

    INDEX idx_chi_tiet_don
        (ma_don_dat, trang_thai)
) ENGINE=InnoDB;

-- =====================================================================
-- 17. CHI TIẾT GIÁ ĐẶT SÂN
--
-- Snapshot cách hệ thống đã tính tiền cho một chi tiết booking.
--
-- Ví dụ booking 15:00-17:30:
--   15:00-16:00 | 60 phút | 60.000/h  | 60.000
--   16:00-17:30 | 90 phút | 100.000/h | 150.000
--
-- Tổng chi tiết = 210.000
-- =====================================================================
CREATE TABLE chi_tiet_gia_dat_san (
    ma_chi_tiet_gia BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_chi_tiet BIGINT UNSIGNED NOT NULL,
    ma_gia BIGINT UNSIGNED NULL,

    loai_ngay_ap_dung ENUM('NGAY_THUONG','CUOI_TUAN','NGAY_LE') NOT NULL,
    loai_khach_ap_dung ENUM('VANG_LAI','THANH_VIEN','CO_DINH') NOT NULL,

    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,

    so_phut INT UNSIGNED NOT NULL,
    gia_moi_gio DECIMAL(12,2) NOT NULL,
    thanh_tien DECIMAL(12,2) NOT NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_ct_gia_chi_tiet
        FOREIGN KEY (ma_chi_tiet)
        REFERENCES chi_tiet_dat_san(ma_chi_tiet)
        ON DELETE CASCADE,

    CONSTRAINT fk_ct_gia_bang_gia
        FOREIGN KEY (ma_gia)
        REFERENCES bang_gia_san(ma_gia)
        ON DELETE SET NULL,

    CONSTRAINT ck_ct_gia_gio
        CHECK (gio_ket_thuc > gio_bat_dau),

    CONSTRAINT ck_ct_gia_so_phut
        CHECK (so_phut > 0 AND MOD(so_phut, 30) = 0),

    CONSTRAINT ck_ct_gia_tien
        CHECK (gia_moi_gio >= 0 AND thanh_tien >= 0),

    INDEX idx_ct_gia_chi_tiet (ma_chi_tiet, gio_bat_dau)
) ENGINE=InnoDB;

-- =====================================================================
-- 18. THANH TOÁN
-- Có thể thanh toán:
--   - đơn đặt sân
--   - đăng ký thành viên
--   - lịch cố định
-- Mỗi record chỉ thuộc đúng 1 nghiệp vụ.
-- =====================================================================
CREATE TABLE thanh_toan (
    ma_thanh_toan BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_don_dat BIGINT UNSIGNED NULL,
    ma_dang_ky_thanh_vien BIGINT UNSIGNED NULL,
    ma_lich_co_dinh BIGINT UNSIGNED NULL,
    ma_don_ban BIGINT UNSIGNED NULL,

    phuong_thuc ENUM('TIEN_MAT','CHUYEN_KHOAN') NOT NULL,
    so_tien DECIMAL(12,2) NOT NULL,

    trang_thai ENUM('CHO_XAC_NHAN','DA_THANH_TOAN','DA_HUY')
        NOT NULL DEFAULT 'CHO_XAC_NHAN',

    ma_giao_dich VARCHAR(100) NULL,
    noi_dung_chuyen_khoan VARCHAR(255) NULL,

    ma_nguoi_xac_nhan BIGINT UNSIGNED NULL,
    ma_ca BIGINT UNSIGNED NULL,
    thoi_gian_thanh_toan DATETIME NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_thanh_toan_don
        FOREIGN KEY (ma_don_dat)
        REFERENCES don_dat_san(ma_don_dat)
        ON DELETE CASCADE,

    CONSTRAINT fk_thanh_toan_dang_ky
        FOREIGN KEY (ma_dang_ky_thanh_vien)
        REFERENCES dang_ky_thanh_vien(ma_dang_ky)
        ON DELETE CASCADE,

    CONSTRAINT fk_thanh_toan_lich_co_dinh
        FOREIGN KEY (ma_lich_co_dinh)
        REFERENCES lich_dat_co_dinh(ma_lich_co_dinh)
        ON DELETE CASCADE,

    CONSTRAINT fk_thanh_toan_nguoi_xac_nhan
        FOREIGN KEY (ma_nguoi_xac_nhan)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE SET NULL,

    CONSTRAINT ck_thanh_toan_tien
        CHECK (so_tien > 0),

    CONSTRAINT ck_thanh_toan_mot_doi_tuong
        CHECK (
            (ma_don_dat IS NOT NULL)
            + (ma_dang_ky_thanh_vien IS NOT NULL)
            + (ma_lich_co_dinh IS NOT NULL)
            + (ma_don_ban IS NOT NULL)
            = 1
        ),

    CONSTRAINT ck_thanh_toan_da_tt
        CHECK (
            trang_thai <> 'DA_THANH_TOAN'
            OR thoi_gian_thanh_toan IS NOT NULL
        ),

    INDEX idx_thanh_toan_don
        (ma_don_dat, trang_thai),

    INDEX idx_thanh_toan_dang_ky
        (ma_dang_ky_thanh_vien, trang_thai),

    INDEX idx_thanh_toan_lich_co_dinh
        (ma_lich_co_dinh, trang_thai)
) ENGINE=InnoDB;

-- =====================================================================
-- 19. HOÀN TIỀN (thêm 2026-12-02)
--
-- Chính sách: đơn bị HỦY hoặc HẾT HẠN thì toàn bộ tiền khách đã trả
-- (kể cả tiền cọc, kể cả tiền khách chuyển khoản sau khi đơn đã hết hạn)
-- phải được hoàn lại cho khách. Mỗi lần hoàn là 1 dòng ở đây.
--   Tiền phải hoàn = SUM(thanh_toan DA_THANH_TOAN) - SUM(hoan_tien) của đơn.
-- Doanh thu không tính tiền của đơn DA_HUY / HET_HAN.
-- =====================================================================
CREATE TABLE hoan_tien (
    ma_hoan_tien BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_don_dat BIGINT UNSIGNED NOT NULL,

    so_tien DECIMAL(12,2) NOT NULL,
    phuong_thuc ENUM('TIEN_MAT','CHUYEN_KHOAN') NOT NULL,

    ma_giao_dich VARCHAR(100) NULL,

    -- Tài khoản / người nhận tiền hoàn (khách chưa lưu số tài khoản trong hệ thống).
    tai_khoan_nhan VARCHAR(255) NULL,
    ghi_chu VARCHAR(500) NULL,

    ma_nguoi_thuc_hien BIGINT UNSIGNED NULL,
    ma_ca BIGINT UNSIGNED NULL,
    thoi_gian_hoan DATETIME NOT NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_hoan_tien_don
        FOREIGN KEY (ma_don_dat)
        REFERENCES don_dat_san(ma_don_dat)
        ON DELETE CASCADE,

    CONSTRAINT fk_hoan_tien_nguoi_thuc_hien
        FOREIGN KEY (ma_nguoi_thuc_hien)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE SET NULL,

    CONSTRAINT ck_hoan_tien_so_tien
        CHECK (so_tien > 0),

    INDEX idx_hoan_tien_don (ma_don_dat),
    INDEX idx_hoan_tien_thoi_gian (thoi_gian_hoan)
) ENGINE=InnoDB;

-- =====================================================================
-- 20. NHẬT KÝ KIỂM TOÁN (thêm 2026-12-04 - GĐ0)
-- =====================================================================
CREATE TABLE nhat_ky_kiem_toan (
    ma_nhat_ky BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_nguoi_thuc_hien BIGINT UNSIGNED NULL,
    ma_co_so BIGINT UNSIGNED NULL,

    hanh_dong VARCHAR(60) NOT NULL,
    doi_tuong_loai VARCHAR(60) NOT NULL,
    doi_tuong_id BIGINT UNSIGNED NULL,

    mo_ta VARCHAR(500) NOT NULL,
    du_lieu_cu JSON NULL,
    du_lieu_moi JSON NULL,
    dia_chi_ip VARCHAR(45) NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_nhat_ky_nguoi_thuc_hien
        FOREIGN KEY (ma_nguoi_thuc_hien)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE SET NULL,

    CONSTRAINT fk_nhat_ky_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so)
        ON DELETE SET NULL,

    INDEX idx_nhat_ky_thoi_gian (ngay_tao),
    INDEX idx_nhat_ky_co_so_thoi_gian (ma_co_so, ngay_tao),
    INDEX idx_nhat_ky_hanh_dong (hanh_dong, ngay_tao),
    INDEX idx_nhat_ky_doi_tuong (doi_tuong_loai, doi_tuong_id)
) ENGINE=InnoDB;

-- =====================================================================
-- 21. THÔNG BÁO TRONG APP (thêm 2026-12-04 - GĐ0, chuẩn Laravel)
-- =====================================================================
CREATE TABLE notifications (
    id CHAR(36) NOT NULL PRIMARY KEY,
    type VARCHAR(255) NOT NULL,
    notifiable_type VARCHAR(255) NOT NULL,
    notifiable_id BIGINT UNSIGNED NOT NULL,
    data TEXT NOT NULL,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    INDEX notifications_notifiable_type_notifiable_id_index (notifiable_type, notifiable_id),
    INDEX idx_notifications_unread (notifiable_id, read_at, created_at)
) ENGINE=InnoDB;

-- =====================================================================
-- 22. LỊCH SỬ ĐỔI LỊCH (thêm 2026-12-04 - GĐ1)
-- =====================================================================
CREATE TABLE lich_su_doi_lich (
    ma_lich_su BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_don_dat BIGINT UNSIGNED NOT NULL,
    ma_chi_tiet BIGINT UNSIGNED NOT NULL,

    ma_san_cu BIGINT UNSIGNED NOT NULL,
    ngay_cu DATE NOT NULL,
    gio_bat_dau_cu TIME NOT NULL,
    gio_ket_thuc_cu TIME NOT NULL,
    tien_san_cu DECIMAL(12,2) NOT NULL DEFAULT 0,

    ma_san_moi BIGINT UNSIGNED NOT NULL,
    ngay_moi DATE NOT NULL,
    gio_bat_dau_moi TIME NOT NULL,
    gio_ket_thuc_moi TIME NOT NULL,
    tien_san_moi DECIMAL(12,2) NOT NULL DEFAULT 0,

    chenh_lech DECIMAL(12,2) NOT NULL DEFAULT 0,
    ly_do VARCHAR(500) NULL,
    ma_nguoi_thuc_hien BIGINT UNSIGNED NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_doi_lich_don
        FOREIGN KEY (ma_don_dat)
        REFERENCES don_dat_san(ma_don_dat)
        ON DELETE CASCADE,

    CONSTRAINT fk_doi_lich_chi_tiet
        FOREIGN KEY (ma_chi_tiet)
        REFERENCES chi_tiet_dat_san(ma_chi_tiet)
        ON DELETE CASCADE,

    CONSTRAINT fk_doi_lich_san_cu
        FOREIGN KEY (ma_san_cu)
        REFERENCES san(ma_san),

    CONSTRAINT fk_doi_lich_san_moi
        FOREIGN KEY (ma_san_moi)
        REFERENCES san(ma_san),

    CONSTRAINT fk_doi_lich_nguoi
        FOREIGN KEY (ma_nguoi_thuc_hien)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE SET NULL,

    INDEX idx_doi_lich_don (ma_don_dat, ngay_tao)
) ENGINE=InnoDB;

-- =====================================================================
-- 23. DỊCH VỤ ĐI KÈM SÂN (thêm 2026-12-04 - GĐ1)
-- =====================================================================
CREATE TABLE dich_vu (
    ma_dich_vu BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_co_so BIGINT UNSIGNED NOT NULL,

    ten_dich_vu VARCHAR(150) NOT NULL,
    don_vi VARCHAR(50) NOT NULL DEFAULT 'lượt',
    don_gia DECIMAL(12,2) NOT NULL,
    cach_tinh ENUM('THEO_LAN','THEO_GIO') NOT NULL DEFAULT 'THEO_LAN',
    mo_ta VARCHAR(500) NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_dich_vu_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so),

    CONSTRAINT ck_dich_vu_don_gia
        CHECK (don_gia >= 0),

    INDEX idx_dich_vu_co_so (ma_co_so, dang_hoat_dong)
) ENGINE=InnoDB;

-- =====================================================================
-- 24. DỊCH VỤ GẮN VÀO ĐƠN (thêm 2026-12-04 - GĐ1)
-- =====================================================================
CREATE TABLE don_dich_vu (
    ma_don_dich_vu BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_don_dat BIGINT UNSIGNED NOT NULL,
    ma_dich_vu BIGINT UNSIGNED NULL,

    ten_dich_vu VARCHAR(150) NOT NULL,
    don_vi VARCHAR(50) NOT NULL DEFAULT 'lượt',
    don_gia DECIMAL(12,2) NOT NULL,
    so_luong DECIMAL(8,2) NOT NULL DEFAULT 1,
    thanh_tien DECIMAL(12,2) NOT NULL,

    thoi_diem_them ENUM('LUC_DAT','PHAT_SINH') NOT NULL DEFAULT 'LUC_DAT',
    ma_nguoi_them BIGINT UNSIGNED NULL,
    ghi_chu VARCHAR(500) NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_don_dv_don
        FOREIGN KEY (ma_don_dat)
        REFERENCES don_dat_san(ma_don_dat)
        ON DELETE CASCADE,

    CONSTRAINT fk_don_dv_dich_vu
        FOREIGN KEY (ma_dich_vu)
        REFERENCES dich_vu(ma_dich_vu)
        ON DELETE SET NULL,

    CONSTRAINT fk_don_dv_nguoi_them
        FOREIGN KEY (ma_nguoi_them)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE SET NULL,

    CONSTRAINT ck_don_dv_gia
        CHECK (don_gia >= 0 AND so_luong > 0 AND thanh_tien >= 0),

    INDEX idx_don_dv_don (ma_don_dat)
) ENGINE=InnoDB;

-- =====================================================================
-- 25-31. GIAI ĐOẠN 2: NHÀ CUNG CẤP, SẢN PHẨM, KHO, POS & CA TIỀN MẶT
-- =====================================================================
CREATE TABLE nha_cung_cap (
    ma_ncc BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    ten_ncc VARCHAR(150) NOT NULL,
    so_dien_thoai VARCHAR(20) NULL,
    email VARCHAR(255) NULL,
    dia_chi VARCHAR(500) NULL,
    ghi_chu VARCHAR(500) NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ncc_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so),
    INDEX idx_ncc_co_so (ma_co_so, dang_hoat_dong)
) ENGINE=InnoDB;

CREATE TABLE san_pham (
    ma_san_pham BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    sku VARCHAR(50) NOT NULL,
    ten_san_pham VARCHAR(150) NOT NULL,
    don_vi VARCHAR(50) NOT NULL DEFAULT 'cái',
    gia_ban DECIMAL(12,2) NOT NULL,
    gia_von DECIMAL(12,2) NOT NULL DEFAULT 0,
    ton_kho INT NOT NULL DEFAULT 0,
    ton_toi_thieu INT NOT NULL DEFAULT 5,
    mo_ta VARCHAR(500) NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_san_pham_co_so_sku UNIQUE (ma_co_so, sku),
    CONSTRAINT fk_san_pham_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so),
    CONSTRAINT ck_san_pham_duong CHECK (gia_ban >= 0 AND gia_von >= 0 AND ton_kho >= 0 AND ton_toi_thieu >= 0),
    INDEX idx_san_pham_co_so (ma_co_so, dang_hoat_dong)
) ENGINE=InnoDB;

CREATE TABLE ca_thu_ngan (
    ma_ca BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    ma_nhan_vien BIGINT UNSIGNED NOT NULL,
    mo_luc DATETIME NOT NULL,
    dong_luc DATETIME NULL,
    tien_dau_ca DECIMAL(12,2) NOT NULL DEFAULT 0,
    tien_ky_vong DECIMAL(12,2) NULL,
    tien_thuc_te DECIMAL(12,2) NULL,
    chenh_lech DECIMAL(12,2) NULL,
    ly_do_chenh_lech VARCHAR(500) NULL,
    ghi_chu VARCHAR(500) NULL,
    trang_thai ENUM('DANG_MO','DA_DONG') NOT NULL DEFAULT 'DANG_MO',
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ca_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so),
    CONSTRAINT fk_ca_nhan_vien FOREIGN KEY (ma_nhan_vien) REFERENCES nguoi_dung(ma_nguoi_dung),
    CONSTRAINT ck_ca_tien_dau CHECK (tien_dau_ca >= 0),
    INDEX idx_ca_co_so_trang_thai (ma_co_so, trang_thai, mo_luc),
    INDEX idx_ca_nhan_vien (ma_nhan_vien, trang_thai)
) ENGINE=InnoDB;

CREATE TABLE phieu_nhap (
    ma_phieu_nhap BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_phieu_code VARCHAR(40) NOT NULL UNIQUE,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    ma_ncc BIGINT UNSIGNED NULL,
    ma_nguoi_nhap BIGINT UNSIGNED NULL,
    ma_ca BIGINT UNSIGNED NULL,
    phuong_thuc_thanh_toan ENUM('TIEN_MAT','CHUYEN_KHOAN') NOT NULL DEFAULT 'TIEN_MAT',
    tong_tien DECIMAL(12,2) NOT NULL DEFAULT 0,
    ghi_chu VARCHAR(500) NULL,
    ngay_nhap DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_phieu_nhap_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so),
    CONSTRAINT fk_phieu_nhap_ncc FOREIGN KEY (ma_ncc) REFERENCES nha_cung_cap(ma_ncc) ON DELETE SET NULL,
    CONSTRAINT fk_phieu_nhap_nguoi FOREIGN KEY (ma_nguoi_nhap) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE SET NULL,
    CONSTRAINT fk_phieu_nhap_ca FOREIGN KEY (ma_ca) REFERENCES ca_thu_ngan(ma_ca) ON DELETE SET NULL,
    CONSTRAINT ck_phieu_nhap_tong CHECK (tong_tien >= 0),
    INDEX idx_phieu_nhap_co_so_ngay (ma_co_so, ngay_nhap),
    INDEX idx_phieu_nhap_ca (ma_ca)
) ENGINE=InnoDB;

CREATE TABLE chi_tiet_phieu_nhap (
    ma_ct_nhap BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_phieu_nhap BIGINT UNSIGNED NOT NULL,
    ma_san_pham BIGINT UNSIGNED NOT NULL,
    so_luong INT UNSIGNED NOT NULL,
    don_gia_nhap DECIMAL(12,2) NOT NULL,
    thanh_tien DECIMAL(12,2) NOT NULL,
    gia_von_sau_nhap DECIMAL(12,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_ct_nhap_phieu FOREIGN KEY (ma_phieu_nhap) REFERENCES phieu_nhap(ma_phieu_nhap) ON DELETE CASCADE,
    CONSTRAINT fk_ct_nhap_sp FOREIGN KEY (ma_san_pham) REFERENCES san_pham(ma_san_pham),
    CONSTRAINT ck_ct_nhap CHECK (so_luong > 0 AND don_gia_nhap >= 0 AND thanh_tien >= 0)
) ENGINE=InnoDB;

CREATE TABLE don_ban_hang (
    ma_don_ban BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_don_code VARCHAR(40) NOT NULL UNIQUE,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    ma_khach_hang BIGINT UNSIGNED NULL,
    ma_don_dat BIGINT UNSIGNED NULL,
    ma_nhan_vien BIGINT UNSIGNED NULL,
    ma_ca BIGINT UNSIGNED NULL,
    loai_ban ENUM('BAN_LE','GOP_DON_SAN') NOT NULL DEFAULT 'BAN_LE',
    tong_tien DECIMAL(12,2) NOT NULL DEFAULT 0,
    trang_thai ENUM('DA_THANH_TOAN','CHO_CHOT_SAN','DA_HUY') NOT NULL DEFAULT 'DA_THANH_TOAN',
    ghi_chu VARCHAR(500) NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_don_ban_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so),
    CONSTRAINT fk_don_ban_khach FOREIGN KEY (ma_khach_hang) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE SET NULL,
    CONSTRAINT fk_don_ban_don_san FOREIGN KEY (ma_don_dat) REFERENCES don_dat_san(ma_don_dat) ON DELETE CASCADE,
    CONSTRAINT fk_don_ban_nv FOREIGN KEY (ma_nhan_vien) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE SET NULL,
    CONSTRAINT fk_don_ban_ca FOREIGN KEY (ma_ca) REFERENCES ca_thu_ngan(ma_ca) ON DELETE SET NULL,
    CONSTRAINT ck_don_ban_tong CHECK (tong_tien >= 0),
    INDEX idx_don_ban_co_so_ngay (ma_co_so, ngay_tao),
    INDEX idx_don_ban_don_san (ma_don_dat)
) ENGINE=InnoDB;

CREATE TABLE chi_tiet_ban_hang (
    ma_ct_ban BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_don_ban BIGINT UNSIGNED NOT NULL,
    ma_san_pham BIGINT UNSIGNED NOT NULL,
    ten_san_pham VARCHAR(150) NOT NULL,
    don_vi VARCHAR(50) NOT NULL DEFAULT 'cái',
    so_luong INT UNSIGNED NOT NULL,
    don_gia_ban DECIMAL(12,2) NOT NULL,
    gia_von_luc_ban DECIMAL(12,2) NOT NULL DEFAULT 0,
    thanh_tien DECIMAL(12,2) NOT NULL,
    da_go BOOLEAN NOT NULL DEFAULT FALSE,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ct_ban_don FOREIGN KEY (ma_don_ban) REFERENCES don_ban_hang(ma_don_ban) ON DELETE CASCADE,
    CONSTRAINT fk_ct_ban_sp FOREIGN KEY (ma_san_pham) REFERENCES san_pham(ma_san_pham),
    CONSTRAINT ck_ct_ban CHECK (so_luong > 0 AND don_gia_ban >= 0 AND thanh_tien >= 0),
    INDEX idx_ct_ban_don (ma_don_ban, da_go)
) ENGINE=InnoDB;

CREATE TABLE bien_dong_kho (
    ma_bien_dong BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    ma_san_pham BIGINT UNSIGNED NOT NULL,
    loai ENUM('NHAP','BAN','GO_HANG','DOI_TRA','DOI_MOI','DIEU_CHINH') NOT NULL,
    so_luong_thay_doi INT NOT NULL,
    ton_truoc INT NOT NULL,
    ton_sau INT NOT NULL,
    tham_chieu_loai VARCHAR(40) NULL,
    tham_chieu_id BIGINT UNSIGNED NULL,
    ghi_chu VARCHAR(500) NULL,
    ma_nguoi_thuc_hien BIGINT UNSIGNED NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bdk_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so),
    CONSTRAINT fk_bdk_sp FOREIGN KEY (ma_san_pham) REFERENCES san_pham(ma_san_pham),
    CONSTRAINT fk_bdk_nguoi FOREIGN KEY (ma_nguoi_thuc_hien) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE SET NULL,
    INDEX idx_bdk_sp_ngay (ma_san_pham, ngay_tao)
) ENGINE=InnoDB;

ALTER TABLE thanh_toan
    ADD CONSTRAINT fk_thanh_toan_don_ban FOREIGN KEY (ma_don_ban) REFERENCES don_ban_hang(ma_don_ban) ON DELETE CASCADE,
    ADD CONSTRAINT fk_thanh_toan_ca FOREIGN KEY (ma_ca) REFERENCES ca_thu_ngan(ma_ca) ON DELETE SET NULL,
    ADD INDEX idx_thanh_toan_don_ban (ma_don_ban, trang_thai),
    ADD INDEX idx_thanh_toan_ca (ma_ca, phuong_thuc, trang_thai);

ALTER TABLE hoan_tien
    ADD CONSTRAINT fk_hoan_tien_ca FOREIGN KEY (ma_ca) REFERENCES ca_thu_ngan(ma_ca) ON DELETE SET NULL,
    ADD INDEX idx_hoan_tien_ca (ma_ca, phuong_thuc);

-- =====================================================================
-- 32-38. GIAI ĐOẠN 3: DANH SÁCH CHỜ, LOYALTY, ĐÁNH GIÁ & PHIẾU HỖ TRỢ
-- =====================================================================
CREATE TABLE danh_sach_cho (
    ma_cho BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_khach_hang BIGINT UNSIGNED NOT NULL,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    ma_san BIGINT UNSIGNED NULL,
    ngay_choi DATE NOT NULL,
    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,
    trang_thai ENUM('DANG_CHO','DA_BAO','HET_HAN','DA_HUY') NOT NULL DEFAULT 'DANG_CHO',
    da_bao_luc DATETIME NULL,
    ghi_chu VARCHAR(500) NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cho_khach FOREIGN KEY (ma_khach_hang) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
    CONSTRAINT fk_cho_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so) ON DELETE CASCADE,
    CONSTRAINT fk_cho_san FOREIGN KEY (ma_san) REFERENCES san(ma_san) ON DELETE SET NULL,
    CONSTRAINT ck_cho_gio CHECK (gio_ket_thuc > gio_bat_dau),
    INDEX idx_cho_tra_cuu (trang_thai, ngay_choi, ma_co_so)
) ENGINE=InnoDB;

CREATE TABLE hang_khach_hang (
    ma_hang BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_code VARCHAR(30) NOT NULL UNIQUE,
    ten_hang VARCHAR(100) NOT NULL,
    diem_toi_thieu INT UNSIGNED NOT NULL DEFAULT 0,
    mo_ta VARCHAR(500) NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO hang_khach_hang (ma_code, ten_hang, diem_toi_thieu, mo_ta) VALUES
('DONG',      'Thành viên Đồng',     0,    'Hạng khởi đầu cho mọi khách hàng'),
('BAC',       'Thành viên Bạc',      100,  'Tích lũy từ 100 điểm trở lên'),
('VANG',      'Thành viên Vàng',     500,  'Tích lũy từ 500 điểm trở lên'),
('KIM_CUONG', 'Thành viên Kim Cương', 1500, 'Tích lũy từ 1.500 điểm trở lên');

CREATE TABLE phan_thuong (
    ma_phan_thuong BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_co_so BIGINT UNSIGNED NULL,
    ten_phan_thuong VARCHAR(150) NOT NULL,
    so_diem_can INT UNSIGNED NOT NULL,
    loai_giam ENUM('PHAN_TRAM','SO_TIEN') NOT NULL DEFAULT 'SO_TIEN',
    gia_tri_giam DECIMAL(12,2) NOT NULL,
    giam_toi_da DECIMAL(12,2) NULL,
    don_hang_toi_thieu DECIMAL(12,2) NOT NULL DEFAULT 0,
    so_ngay_hieu_luc INT UNSIGNED NOT NULL DEFAULT 30,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_phan_thuong_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so) ON DELETE CASCADE,
    CONSTRAINT ck_phan_thuong CHECK (so_diem_can > 0 AND gia_tri_giam > 0 AND so_ngay_hieu_luc > 0)
) ENGINE=InnoDB;

INSERT INTO phan_thuong (ma_co_so, ten_phan_thuong, so_diem_can, loai_giam, gia_tri_giam, giam_toi_da, don_hang_toi_thieu, so_ngay_hieu_luc) VALUES
(NULL, 'Voucher giảm 25.000đ tiền sân',       50,  'SO_TIEN',   25000, NULL,  60000,  30),
(NULL, 'Voucher giảm 15% (tối đa 80.000đ)',   100, 'PHAN_TRAM', 15,    80000, 100000, 30);

CREATE TABLE giao_dich_diem (
    ma_giao_dich_diem BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_khach_hang BIGINT UNSIGNED NOT NULL,
    loai ENUM('TICH_DON_SAN','TICH_POS','DOI_THUONG','DIEU_CHINH') NOT NULL,
    so_diem INT NOT NULL,
    so_du_sau INT NOT NULL,
    tham_chieu_loai VARCHAR(40) NULL,
    tham_chieu_id BIGINT UNSIGNED NULL,
    mo_ta VARCHAR(500) NOT NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_diem_khach FOREIGN KEY (ma_khach_hang) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
    INDEX idx_diem_khach_ngay (ma_khach_hang, ngay_tao)
) ENGINE=InnoDB;

ALTER TABLE ho_so_khach_hang
    ADD CONSTRAINT fk_hskh_hang FOREIGN KEY (ma_hang) REFERENCES hang_khach_hang(ma_hang) ON DELETE SET NULL;

ALTER TABLE khuyen_mai
    ADD CONSTRAINT fk_km_khach_hang FOREIGN KEY (ma_khach_hang) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE SET NULL;

CREATE TABLE danh_gia (
    ma_danh_gia BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_don_dat BIGINT UNSIGNED NOT NULL UNIQUE,
    ma_khach_hang BIGINT UNSIGNED NOT NULL,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    so_sao TINYINT UNSIGNED NOT NULL,
    nhan_xet VARCHAR(1000) NULL,
    hinh_anhs JSON NULL,
    phan_hoi VARCHAR(1000) NULL,
    ma_nguoi_phan_hoi BIGINT UNSIGNED NULL,
    phan_hoi_luc DATETIME NULL,
    bi_an BOOLEAN NOT NULL DEFAULT FALSE,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dg_don FOREIGN KEY (ma_don_dat) REFERENCES don_dat_san(ma_don_dat) ON DELETE CASCADE,
    CONSTRAINT fk_dg_khach FOREIGN KEY (ma_khach_hang) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
    CONSTRAINT fk_dg_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so) ON DELETE CASCADE,
    CONSTRAINT fk_dg_nguoi_ph FOREIGN KEY (ma_nguoi_phan_hoi) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE SET NULL,
    CONSTRAINT ck_dg_sao CHECK (so_sao BETWEEN 1 AND 5),
    INDEX idx_dg_co_so (ma_co_so, bi_an, ngay_tao)
) ENGINE=InnoDB;

CREATE TABLE phieu_ho_tro (
    ma_phieu BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_phieu_code VARCHAR(40) NOT NULL UNIQUE,
    ma_khach_hang BIGINT UNSIGNED NOT NULL,
    ma_co_so BIGINT UNSIGNED NULL,
    ma_don_dat BIGINT UNSIGNED NULL,
    tieu_de VARCHAR(200) NOT NULL,
    trang_thai ENUM('MOI','DANG_XU_LY','DA_GIAI_QUYET','DONG') NOT NULL DEFAULT 'MOI',
    ma_nhan_vien_phu_trach BIGINT UNSIGNED NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ht_khach FOREIGN KEY (ma_khach_hang) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
    CONSTRAINT fk_ht_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so) ON DELETE SET NULL,
    CONSTRAINT fk_ht_don FOREIGN KEY (ma_don_dat) REFERENCES don_dat_san(ma_don_dat) ON DELETE SET NULL,
    CONSTRAINT fk_ht_nv FOREIGN KEY (ma_nhan_vien_phu_trach) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE SET NULL,
    INDEX idx_ht_trang_thai (trang_thai, ngay_cap_nhat)
) ENGINE=InnoDB;

CREATE TABLE tin_nhan_ho_tro (
    ma_tin_nhan BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_phieu BIGINT UNSIGNED NOT NULL,
    ma_nguoi_gui BIGINT UNSIGNED NOT NULL,
    noi_dung TEXT NOT NULL,
    la_nhan_vien BOOLEAN NOT NULL DEFAULT FALSE,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tn_phieu FOREIGN KEY (ma_phieu) REFERENCES phieu_ho_tro(ma_phieu) ON DELETE CASCADE,
    CONSTRAINT fk_tn_nguoi_gui FOREIGN KEY (ma_nguoi_gui) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
    INDEX idx_tn_phieu (ma_phieu, ngay_tao)
) ENGINE=InnoDB;

-- =====================================================================
-- TRIGGER: KHÔNG CHO BẢNG GIÁ CHỒNG LẤN
--
-- Cùng:
--   sân + loại ngày + loại khách
-- nếu khoảng giờ overlap và khoảng ngày hiệu lực overlap
-- thì không được tồn tại đồng thời.
-- =====================================================================
DELIMITER $$

CREATE TRIGGER trg_bang_gia_no_overlap_ins
BEFORE INSERT ON bang_gia_san
FOR EACH ROW
BEGIN
    IF NEW.dang_hoat_dong = TRUE
       AND EXISTS (
            SELECT 1
            FROM bang_gia_san bg
            WHERE bg.ma_san = NEW.ma_san
              AND bg.loai_ngay = NEW.loai_ngay
              AND bg.loai_khach = NEW.loai_khach
              AND bg.dang_hoat_dong = TRUE

              AND NEW.gio_bat_dau < bg.gio_ket_thuc
              AND NEW.gio_ket_thuc > bg.gio_bat_dau

              AND COALESCE(NEW.den_ngay, '9999-12-31')
                    >= COALESCE(bg.tu_ngay, '1000-01-01')
              AND COALESCE(bg.den_ngay, '9999-12-31')
                    >= COALESCE(NEW.tu_ngay, '1000-01-01')
       )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Quy tac gia bi chong lan thoi gian/hieu luc';
    END IF;
END$$

CREATE TRIGGER trg_bang_gia_no_overlap_upd
BEFORE UPDATE ON bang_gia_san
FOR EACH ROW
BEGIN
    IF NEW.dang_hoat_dong = TRUE
       AND EXISTS (
            SELECT 1
            FROM bang_gia_san bg
            WHERE bg.ma_gia <> NEW.ma_gia
              AND bg.ma_san = NEW.ma_san
              AND bg.loai_ngay = NEW.loai_ngay
              AND bg.loai_khach = NEW.loai_khach
              AND bg.dang_hoat_dong = TRUE

              AND NEW.gio_bat_dau < bg.gio_ket_thuc
              AND NEW.gio_ket_thuc > bg.gio_bat_dau

              AND COALESCE(NEW.den_ngay, '9999-12-31')
                    >= COALESCE(bg.tu_ngay, '1000-01-01')
              AND COALESCE(bg.den_ngay, '9999-12-31')
                    >= COALESCE(NEW.tu_ngay, '1000-01-01')
       )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Quy tac gia bi chong lan thoi gian/hieu luc';
    END IF;
END$$

-- =====================================================================
-- TRIGGER: KHÔNG CHO LỊCH KHÓA SÂN CHỒNG LẤN
-- NULL/NULL được xem là khóa cả ngày.
-- =====================================================================
CREATE TRIGGER trg_lich_khoa_no_overlap_ins
BEFORE INSERT ON lich_khoa_san
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM lich_khoa_san lk
        WHERE lk.ma_san = NEW.ma_san
          AND lk.ngay = NEW.ngay
          AND (
                NEW.gio_bat_dau IS NULL
                OR lk.gio_bat_dau IS NULL
                OR (
                    NEW.gio_bat_dau < lk.gio_ket_thuc
                    AND NEW.gio_ket_thuc > lk.gio_bat_dau
                )
          )
    )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lich khoa san bi chong lan';
    END IF;
END$$

CREATE TRIGGER trg_lich_khoa_no_overlap_upd
BEFORE UPDATE ON lich_khoa_san
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM lich_khoa_san lk
        WHERE lk.ma_lich_khoa <> NEW.ma_lich_khoa
          AND lk.ma_san = NEW.ma_san
          AND lk.ngay = NEW.ngay
          AND (
                NEW.gio_bat_dau IS NULL
                OR lk.gio_bat_dau IS NULL
                OR (
                    NEW.gio_bat_dau < lk.gio_ket_thuc
                    AND NEW.gio_ket_thuc > lk.gio_bat_dau
                )
          )
    )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lich khoa san bi chong lan';
    END IF;
END$$

DELIMITER ;

-- =====================================================================
-- VIEW: THÀNH VIÊN HIỆN TẠI
-- =====================================================================
CREATE OR REPLACE VIEW v_thanh_vien_hien_tai AS
SELECT
    dk.ma_dang_ky,
    dk.ma_khach_hang,
    dk.ma_goi,
    g.ma_code AS ma_goi_code,
    g.ten_goi,
    dk.tu_ngay,
    dk.den_ngay,
    dk.muc_phi_da_chot
FROM dang_ky_thanh_vien dk
JOIN goi_thanh_vien g
    ON g.ma_goi = dk.ma_goi
WHERE dk.trang_thai = 'HOAT_DONG'
  AND CURRENT_DATE BETWEEN dk.tu_ngay AND dk.den_ngay;

-- =====================================================================
-- PROCEDURE 1: GIẢI PHÓNG GIỮ CHỖ HẾT HẠN
-- Nên gọi định kỳ từ Laravel Scheduler/Cron.
-- =====================================================================
DELIMITER $$

CREATE PROCEDURE sp_giai_phong_giu_cho_het_han()
BEGIN
    START TRANSACTION;

    UPDATE chi_tiet_dat_san ct
    JOIN don_dat_san d
      ON d.ma_don_dat = ct.ma_don_dat
    SET ct.trang_thai = 'HET_HAN'
    WHERE d.trang_thai = 'GIU_CHO'
      AND d.thoi_gian_het_han_giu_cho <= NOW()
      AND ct.trang_thai = 'GIU_CHO';

    UPDATE don_dat_san
    SET trang_thai = 'HET_HAN'
    WHERE trang_thai = 'GIU_CHO'
      AND thoi_gian_het_han_giu_cho <= NOW();

    COMMIT;
END$$

DELIMITER ;

-- =====================================================================
-- PROCEDURE 2: HỦY ĐƠN ĐẶT SÂN
-- Parent + detail được cập nhật trong cùng transaction.
-- =====================================================================
DELIMITER $$

CREATE PROCEDURE sp_huy_don_dat_san(
    IN p_ma_don_dat BIGINT UNSIGNED,
    IN p_ly_do_huy VARCHAR(1000)
)
BEGIN
    DECLARE v_trang_thai VARCHAR(30) DEFAULT NULL;

    START TRANSACTION;

    SELECT trang_thai
      INTO v_trang_thai
    FROM don_dat_san
    WHERE ma_don_dat = p_ma_don_dat
    FOR UPDATE;

    IF v_trang_thai IS NULL THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Khong tim thay don dat san';
    END IF;

    IF v_trang_thai IN ('HOAN_THANH','DA_HUY','HET_HAN') THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Don dat san khong the huy o trang thai hien tai';
    END IF;

    UPDATE chi_tiet_dat_san
    SET trang_thai = 'DA_HUY'
    WHERE ma_don_dat = p_ma_don_dat
      AND trang_thai IN ('GIU_CHO','DA_DAT');

    UPDATE don_dat_san
    SET trang_thai = 'DA_HUY',
        ly_do_huy = p_ly_do_huy
    WHERE ma_don_dat = p_ma_don_dat;

    COMMIT;
END$$

DELIMITER ;

-- =====================================================================
-- PROCEDURE 3: TÍNH GIÁ CHO MỘT CHI TIẾT ĐẶT SÂN
--
-- QUAN TRỌNG:
--   Procedure này KHÔNG tự START TRANSACTION.
--   Hãy gọi nó bên trong transaction đặt sân của ứng dụng.
--
-- Nó:
--   1. Xác định loại ngày.
--   2. Lấy các rule bảng giá overlap với booking.
--   3. Tách booking thành các đoạn giá.
--   4. Lưu snapshot vào chi_tiet_gia_dat_san.
--   5. Kiểm tra tổng số phút đã được phủ đủ.
--   6. Cập nhật chi_tiet_dat_san.tien_san.
-- =====================================================================
DELIMITER $$

CREATE PROCEDURE sp_tinh_gia_chi_tiet_dat_san(
    IN p_ma_chi_tiet BIGINT UNSIGNED
)
BEGIN
    DECLARE v_ma_san BIGINT UNSIGNED;
    DECLARE v_ngay_choi DATE;
    DECLARE v_gio_bat_dau TIME;
    DECLARE v_gio_ket_thuc TIME;
    DECLARE v_loai_khach VARCHAR(20);
    DECLARE v_loai_ngay VARCHAR(20);
    DECLARE v_ma_co_so BIGINT UNSIGNED;
    DECLARE v_ap_dung_gia_le TINYINT DEFAULT 0;

    DECLARE v_tong_phut INT DEFAULT 0;
    DECLARE v_phut_da_phu INT DEFAULT 0;
    DECLARE v_tong_tien DECIMAL(12,2) DEFAULT 0;

    DECLARE v_done INT DEFAULT 0;

    DECLARE v_ma_gia BIGINT UNSIGNED;
    DECLARE v_gia_start TIME;
    DECLARE v_gia_end TIME;
    DECLARE v_gia_moi_gio DECIMAL(12,2);

    DECLARE v_seg_start TIME;
    DECLARE v_seg_end TIME;
    DECLARE v_seg_phut INT;
    DECLARE v_seg_tien DECIMAL(12,2);

    DECLARE cur_gia CURSOR FOR
        SELECT
            bg.ma_gia,
            bg.gio_bat_dau,
            bg.gio_ket_thuc,
            bg.gia_moi_gio
        FROM bang_gia_san bg
        WHERE bg.ma_san = v_ma_san
          AND bg.loai_ngay = v_loai_ngay
          AND bg.loai_khach = v_loai_khach
          AND bg.dang_hoat_dong = TRUE

          AND (bg.tu_ngay IS NULL OR bg.tu_ngay <= v_ngay_choi)
          AND (bg.den_ngay IS NULL OR bg.den_ngay >= v_ngay_choi)

          AND bg.gio_bat_dau < v_gio_ket_thuc
          AND bg.gio_ket_thuc > v_gio_bat_dau

        ORDER BY bg.gio_bat_dau;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    SELECT
        ct.ma_san,
        ct.ngay_choi,
        ct.gio_bat_dau,
        ct.gio_ket_thuc,
        d.loai_khach_ap_dung
    INTO
        v_ma_san,
        v_ngay_choi,
        v_gio_bat_dau,
        v_gio_ket_thuc,
        v_loai_khach
    FROM chi_tiet_dat_san ct
    JOIN don_dat_san d
      ON d.ma_don_dat = ct.ma_don_dat
    WHERE ct.ma_chi_tiet = p_ma_chi_tiet;

    IF v_ma_san IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Khong tim thay chi tiet dat san';
    END IF;

    -- Ngày đặc biệt: lấy dòng RIÊNG của cơ sở trước, không có thì lấy dòng CHUNG (ma_co_so NULL).
    -- Dùng SET ... = (subquery) thay vì SELECT ... INTO để không kích hoạt
    -- CONTINUE HANDLER FOR NOT FOUND (handler đó sẽ làm vòng đọc bảng giá thoát ngay).
    SET v_ma_co_so = (SELECT s.ma_co_so FROM san s WHERE s.ma_san = v_ma_san);

    SET v_ap_dung_gia_le = COALESCE((
        SELECT nd.ap_dung_gia_ngay_le
        FROM ngay_dac_biet nd
        WHERE nd.ngay = v_ngay_choi
          AND nd.dang_hoat_dong = TRUE
          AND (nd.ma_co_so IS NULL OR nd.ma_co_so = v_ma_co_so)
        ORDER BY (nd.ma_co_so IS NULL) ASC
        LIMIT 1
    ), 0);

    IF v_ap_dung_gia_le = 1 THEN
        SET v_loai_ngay = 'NGAY_LE';
    ELSEIF DAYOFWEEK(v_ngay_choi) IN (1, 7) THEN
        SET v_loai_ngay = 'CUOI_TUAN';
    ELSE
        SET v_loai_ngay = 'NGAY_THUONG';
    END IF;

    SET v_tong_phut =
        TIME_TO_SEC(TIMEDIFF(v_gio_ket_thuc, v_gio_bat_dau)) DIV 60;

    DELETE FROM chi_tiet_gia_dat_san
    WHERE ma_chi_tiet = p_ma_chi_tiet;

    OPEN cur_gia;

    read_loop: LOOP
        FETCH cur_gia
        INTO v_ma_gia, v_gia_start, v_gia_end, v_gia_moi_gio;

        IF v_done = 1 THEN
            LEAVE read_loop;
        END IF;

        SET v_seg_start = GREATEST(v_gio_bat_dau, v_gia_start);
        SET v_seg_end = LEAST(v_gio_ket_thuc, v_gia_end);

        SET v_seg_phut =
            TIME_TO_SEC(TIMEDIFF(v_seg_end, v_seg_start)) DIV 60;

        IF v_seg_phut > 0 THEN
            SET v_seg_tien =
                ROUND((v_seg_phut / 60.0) * v_gia_moi_gio, 2);

            INSERT INTO chi_tiet_gia_dat_san (
                ma_chi_tiet,
                ma_gia,
                loai_ngay_ap_dung,
                loai_khach_ap_dung,
                gio_bat_dau,
                gio_ket_thuc,
                so_phut,
                gia_moi_gio,
                thanh_tien
            )
            VALUES (
                p_ma_chi_tiet,
                v_ma_gia,
                v_loai_ngay,
                v_loai_khach,
                v_seg_start,
                v_seg_end,
                v_seg_phut,
                v_gia_moi_gio,
                v_seg_tien
            );

            SET v_phut_da_phu = v_phut_da_phu + v_seg_phut;
            SET v_tong_tien = v_tong_tien + v_seg_tien;
        END IF;
    END LOOP;

    CLOSE cur_gia;

    IF v_phut_da_phu <> v_tong_phut THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'Bang gia khong phu day du khoang thoi gian booking';
    END IF;

    UPDATE chi_tiet_dat_san
    SET tien_san = v_tong_tien
    WHERE ma_chi_tiet = p_ma_chi_tiet;
END$$

DELIMITER ;

-- =====================================================================
-- DỮ LIỆU MẪU CƠ BẢN
-- =====================================================================
INSERT INTO vai_tro (ma_code, ten_vai_tro, mo_ta) VALUES
('ADMIN',    'Quản trị viên', 'Quản trị hệ thống'),
('OWNER',    'Chủ sân',       'Chủ cơ sở sân cầu lông'),
('STAFF',    'Nhân viên',     'Nhân viên tại sân'),
('CASHIER',  'Thu ngân',      'Thu ngân POS, xác nhận thanh toán và quản lý ca tiền mặt'),
('CUSTOMER', 'Khách hàng',    'Khách đặt sân');

-- =====================================================================
-- 39-41. GIAI ĐOẠN 4: MA TRẬN PHÂN QUYỀN ĐỘNG & NHÂN SỰ NHIỀU CƠ SỞ
-- =====================================================================
CREATE TABLE quyen (
    ma_quyen BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_code VARCHAR(60) NOT NULL UNIQUE,
    nhom VARCHAR(60) NOT NULL,
    ten_quyen VARCHAR(150) NOT NULL,
    mo_ta VARCHAR(500) NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vai_tro_quyen (
    ma_vai_tro INT UNSIGNED NOT NULL,
    ma_quyen BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (ma_vai_tro, ma_quyen),
    CONSTRAINT fk_vtq_vai_tro FOREIGN KEY (ma_vai_tro) REFERENCES vai_tro(ma_vai_tro) ON DELETE CASCADE,
    CONSTRAINT fk_vtq_quyen FOREIGN KEY (ma_quyen) REFERENCES quyen(ma_quyen) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO quyen (ma_code, nhom, ten_quyen, mo_ta) VALUES
('don.xem',           'Đơn đặt sân', 'Xem đơn đặt sân',                 'Xem danh sách và chi tiết đơn đặt sân'),
('don.dat_quay',      'Đơn đặt sân', 'Đặt sân tại quầy',                'Tạo đơn giữ chỗ và lịch cố định tại quầy'),
('don.thanh_toan',    'Đơn đặt sân', 'Xác nhận thanh toán',             'Ghi nhận thu tiền đặt sân và gói thành viên'),
('don.huy',           'Đơn đặt sân', 'Hủy đơn đặt sân',                 'Hủy đơn đặt sân thay khách'),
('don.hoan_tien',     'Đơn đặt sân', 'Hoàn tiền cho khách',             'Ghi nhận hoàn tiền đơn hủy/hết hạn hoặc trả dư'),
('don.van_hanh',      'Đơn đặt sân', 'Check-in / Hoàn thành',           'Nhận sân (QR Check-in), thêm dịch vụ, chốt đơn'),
('don.doi_lich',      'Đơn đặt sân', 'Đổi sân / Đổi giờ',               'Đổi sân/khung giờ cho đơn đặt sân'),
('co_so.quan_ly',     'Cấu hình sân','Quản lý cơ sở & sân',             'Thêm, sửa cơ sở và danh sách sân'),
('bang_gia.quan_ly',  'Cấu hình sân','Quản lý bảng giá & khuyến mãi',   'Cấu hình bảng giá, ngày đặc biệt, khuyến mãi'),
('dich_vu.quan_ly',   'Cấu hình sân','Quản lý dịch vụ sân',             'Thêm, sửa, bật/tắt dịch vụ đi kèm sân'),
('khoa_san.quan_ly',  'Cấu hình sân','Khóa / Mở khóa sân',              'Tạo và gỡ lịch bảo trì khóa sân'),
('kho.xem',           'Kho & POS',   'Xem kho hàng',                    'Xem tồn kho sản phẩm và nhà cung cấp'),
('kho.nhap',          'Kho & POS',   'Nhập kho & điều chỉnh tồn',       'Lập phiếu nhập kho và điều chỉnh tồn'),
('pos.ban_hang',      'Kho & POS',   'Bán hàng POS & gộp đơn sân',      'Bán lẻ POS, gộp đơn sân, gỡ hàng, đổi hàng'),
('ca.quan_ly',        'Kho & POS',   'Mở & Chốt ca tiền mặt',           'Mở ca, theo dõi két tiền mặt và chốt ca'),
('cham_soc.xu_ly',    'Chăm sóc KH', 'Xử lý đánh giá & phiếu hỗ trợ',   'Phản hồi đánh giá và giải quyết phiếu hỗ trợ'),
('bao_cao.xem',       'Báo cáo',     'Xem & xuất báo cáo doanh thu',    'Xem biểu đồ doanh thu và xuất PDF/Excel/CSV'),
('nhan_vien.quan_ly', 'Hệ thống',    'Quản lý nhân sự',                 'Thêm, sửa, khóa và phân cơ sở cho nhân viên'),
('phan_quyen.quan_ly','Hệ thống',    'Quản lý ma trận phân quyền',      'Cấu hình quyền cho từng vai trò'),
('nhat_ky.xem',       'Hệ thống',    'Xem nhật ký kiểm toán',           'Tra cứu lịch sử thao tác hệ thống'),
('sao_luu.quan_ly',   'Hệ thống',    'Sao lưu & Khôi phục CSDL',        'Tạo, tải và khôi phục bản sao lưu mã hóa');

INSERT INTO vai_tro_quyen (ma_vai_tro, ma_quyen)
SELECT vt.ma_vai_tro, q.ma_quyen FROM vai_tro vt CROSS JOIN quyen q WHERE vt.ma_code = 'ADMIN';

INSERT INTO vai_tro_quyen (ma_vai_tro, ma_quyen)
SELECT vt.ma_vai_tro, q.ma_quyen FROM vai_tro vt CROSS JOIN quyen q
WHERE vt.ma_code = 'OWNER' AND q.ma_code NOT IN ('phan_quyen.quan_ly', 'sao_luu.quan_ly');

INSERT INTO vai_tro_quyen (ma_vai_tro, ma_quyen)
SELECT vt.ma_vai_tro, q.ma_quyen FROM vai_tro vt CROSS JOIN quyen q
WHERE vt.ma_code = 'STAFF' AND q.ma_code IN (
    'don.xem', 'don.dat_quay', 'don.thanh_toan', 'don.huy', 'don.hoan_tien',
    'don.van_hanh', 'don.doi_lich', 'kho.xem', 'kho.nhap', 'pos.ban_hang',
    'ca.quan_ly', 'cham_soc.xu_ly'
);

INSERT INTO vai_tro_quyen (ma_vai_tro, ma_quyen)
SELECT vt.ma_vai_tro, q.ma_quyen FROM vai_tro vt CROSS JOIN quyen q
WHERE vt.ma_code = 'CASHIER' AND q.ma_code IN (
    'don.xem', 'don.thanh_toan', 'don.hoan_tien', 'pos.ban_hang', 'ca.quan_ly', 'kho.xem'
);

CREATE TABLE nhan_vien_co_so (
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_nguoi_dung, ma_co_so),
    CONSTRAINT fk_nvcs_nguoi FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
    CONSTRAINT fk_nvcs_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Gói thành viên mẫu được tạo theo cơ sở trong SampleDataSeeder (gói phải thuộc một cơ sở).

-- Ví dụ ngày lễ.
INSERT INTO ngay_dac_biet (
    ngay,
    ten_ngay,
    loai_ngay,
    ap_dung_gia_ngay_le,
    ghi_chu
)
VALUES
('2026-09-02', 'Quốc khánh', 'NGAY_LE', TRUE, 'Áp dụng bảng giá ngày lễ');

-- =====================================================================
-- MẪU TRANSACTION ĐẶT SÂN AN TOÀN
--
-- Ví dụ khách muốn đặt:
--   Sân 1 - 2026-09-20 - 13:00 -> 15:30
--
-- BƯỚC 1: START TRANSACTION
--
-- START TRANSACTION;
--
-- BƯỚC 2: tạo dòng khóa sân/ngày nếu chưa có.
--
-- INSERT INTO lich_san_ngay(ma_san, ngay)
-- VALUES (1, '2026-09-20')
-- ON DUPLICATE KEY UPDATE ngay = VALUES(ngay);
--
-- BƯỚC 3: khóa dòng sân/ngày.
--
-- SELECT ma_san, ngay
-- FROM lich_san_ngay
-- WHERE ma_san = 1
--   AND ngay = '2026-09-20'
-- FOR UPDATE;
--
-- Nếu một đơn đặt nhiều sân/ngày:
--   - tạo tất cả các dòng lich_san_ngay cần thiết trước
--   - khóa theo thứ tự cố định: ORDER BY ma_san, ngay
-- để giảm nguy cơ deadlock.
--
-- BƯỚC 4: kiểm tra sân có bị khóa/bảo trì không.
--
-- SELECT ma_lich_khoa
-- FROM lich_khoa_san
-- WHERE ma_san = 1
--   AND ngay = '2026-09-20'
--   AND (
--        gio_bat_dau IS NULL
--        OR (
--             gio_bat_dau < '15:30:00'
--             AND gio_ket_thuc > '13:00:00'
--        )
--   );
--
-- Nếu có dòng => không cho đặt.
--
-- BƯỚC 5: kiểm tra overlap booking đang chiếm chỗ.
--
-- SELECT ct.ma_chi_tiet
-- FROM chi_tiet_dat_san ct
-- WHERE ct.ma_san = 1
--   AND ct.ngay_choi = '2026-09-20'
--   AND ct.trang_thai IN ('GIU_CHO','DA_DAT','DA_NHAN_SAN')
--   AND ct.gio_bat_dau < '15:30:00'
--   AND ct.gio_ket_thuc > '13:00:00'
-- FOR UPDATE;
--
-- Nếu có dòng => trùng lịch => ROLLBACK.
--
-- BƯỚC 6: kiểm tra khoảng giờ nằm trong giờ mở cửa của cơ sở.
--
-- BƯỚC 7: kiểm tra booking có đúng bước 30 phút.
-- Database CHECK cũng bảo vệ bước này.
--
-- BƯỚC 8:
--   - INSERT don_dat_san
--   - INSERT tất cả chi_tiet_dat_san
--   - CALL sp_tinh_gia_chi_tiet_dat_san(...) cho từng chi tiết
--   - SUM chi_tiet_dat_san.tien_san
--   - cập nhật don_dat_san.tien_san
--   - áp khuyến mãi
--   - cập nhật tong_thanh_toan
--
-- BƯỚC 9:
-- COMMIT;
--
-- Nếu bất kỳ bước nào lỗi:
-- ROLLBACK;
--
-- =====================================================================
-- CÔNG THỨC OVERLAP
-- =====================================================================
-- Hai khoảng thời gian bị trùng nếu:
--
--     new_start < existing_end
-- AND new_end   > existing_start
--
-- Ví dụ:
--   13:00-15:30 với 14:00-16:00 => TRÙNG
--   13:00-15:30 với 15:30-17:00 => KHÔNG TRÙNG
--
-- =====================================================================
-- CÔNG THỨC TÍNH GIÁ
-- =====================================================================
-- Tổng tiền sân:
--
--   SUM(
--       so_phut_cua_doan / 60
--       * gia_moi_gio_cua_doan
--   )
--
-- Ví dụ:
--   Bảng giá:
--     13:00-16:00 = 60.000/h
--     16:00-22:00 = 100.000/h
--
--   Khách đặt 15:00-17:30:
--     15:00-16:00 = 60 phút  x 60.000/h  = 60.000
--     16:00-17:30 = 90 phút  x 100.000/h = 150.000
--     Tổng = 210.000
--
-- =====================================================================
-- CÁC INDEX BỔ SUNG
-- =====================================================================
CREATE INDEX idx_san_co_so_trang_thai
    ON san(ma_co_so, trang_thai);

CREATE INDEX idx_ngay_dac_biet_trang_thai
    ON ngay_dac_biet(dang_hoat_dong, ap_dung_gia_ngay_le);

CREATE INDEX idx_lich_san_ngay_ngay
    ON lich_san_ngay(ngay, ma_san);

-- =====================================================================
-- GHI CHÚ NGHIỆP VỤ
-- =====================================================================
-- 1. Vai trò hệ thống:
--      ADMIN / OWNER / STAFF / CUSTOMER.
--
-- 2. Loại khách kinh doanh:
--      VANG_LAI / THANH_VIEN / CO_DINH.
--    Đây KHÔNG phải vai trò đăng nhập.
--
-- 3. Booking không cố định 1 giờ:
--      13:00-15:30, 17:30-20:00... đều hợp lệ.
--    Nhưng phút bắt đầu/kết thúc phải là 00 hoặc 30.
--
-- 4. Giá:
--      tính theo giờ nhưng prorate theo số phút.
--      30 phút = 0.5 giờ.
--      Nếu đi qua nhiều khung giá, tách thành nhiều đoạn.
--
-- 5. Ngày:
--      nếu có trong ngay_dac_biet và ap_dung_gia_ngay_le = TRUE
--          => NGAY_LE
--      nếu không, Thứ Bảy/Chủ Nhật
--          => CUOI_TUAN
--      còn lại
--          => NGAY_THUONG.
--
-- 6. Chống double-booking:
--      Không thể dùng UNIQUE(san, ngay, gio) vì booking là khoảng thời gian.
--      Phải khóa lich_san_ngay trước rồi kiểm tra overlap.
--
-- 7. Khách vãng lai:
--      nhân viên có thể tạo nguoi_dung bằng họ tên + SĐT.
--      email/mật khẩu có thể NULL.
--
-- 8. Thành viên:
--      xác định bằng dang_ky_thanh_vien đang HOAT_DONG.
--      được áp dụng bảng giá loai_khach = THANH_VIEN.
--
-- 9. Khách cố định:
--      lich_dat_co_dinh lưu quy tắc lặp.
--      khi kích hoạt nên sinh booking cụ thể theo từng ngày.
--
-- 10. Snapshot giá:
--      chi_tiet_gia_dat_san lưu giá/giờ thực tế lúc đặt.
--      Sau này bảng giá đổi, booking cũ không bị thay đổi.
--
-- 11. Giữ chỗ:
--      don_dat_san.thoi_gian_het_han_giu_cho.
--      Laravel Scheduler/Cron gọi sp_giai_phong_giu_cho_het_han().
--
-- 12. Thanh toán:
--      chỉ mô phỏng TIEN_MAT / CHUYEN_KHOAN.
--
-- 13. Đã bỏ khỏi mô hình:
--      khung_gio cố định
--      QuyTacHoaHong / HoaHongDonDat / DoiSoat
--      YeuThich / KhieuNai marketplace.
--
-- 14. Thông báo giao diện:
--      Không lưu trong MySQL.
--      Các thông báo một lần như "Đặt sân thành công", "Thanh toán thành công"
--      nên xử lý ở tầng PHP/Laravel bằng Session Flash.
-- =====================================================================

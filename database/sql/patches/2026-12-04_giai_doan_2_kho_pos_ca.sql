-- =====================================================================
-- PATCH 2026-12-04: Giai đoạn 2 - Kho, Nhà cung cấp, POS & Ca tiền mặt
--   1. Bảng nha_cung_cap, san_pham, ca_thu_ngan
--   2. Bảng phieu_nhap, chi_tiet_phieu_nhap
--   3. Bảng don_ban_hang, chi_tiet_ban_hang, bien_dong_kho
--   4. Mở rộng thanh_toan (+ ma_don_ban, + ma_ca) và hoan_tien (+ ma_ca)
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

-- ---------------------------------------------------------------------
-- 1. NHÀ CUNG CẤP (theo cơ sở)
-- ---------------------------------------------------------------------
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

-- ---------------------------------------------------------------------
-- 2. SẢN PHẨM BÁN LẺ (có tồn kho & giá vốn bình quân gia quyền)
-- ---------------------------------------------------------------------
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

-- ---------------------------------------------------------------------
-- 3. CA TIỀN MẶT (cash_shifts)
-- ---------------------------------------------------------------------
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

-- ---------------------------------------------------------------------
-- 4. PHIẾU NHẬP KHO & CHI TIẾT NHẬP
-- ---------------------------------------------------------------------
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

-- ---------------------------------------------------------------------
-- 5. ĐƠN BÁN HÀNG POS (Bán lẻ & Gộp hóa đơn sân)
-- ---------------------------------------------------------------------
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

-- ---------------------------------------------------------------------
-- 6. BIẾN ĐỘNG KHO (Sổ cái tồn kho)
-- ---------------------------------------------------------------------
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

-- ---------------------------------------------------------------------
-- 7. MỞ RỘNG thanh_toan & hoan_tien CHO POS VÀ CA TIỀN MẶT
-- ---------------------------------------------------------------------
ALTER TABLE thanh_toan
    ADD COLUMN ma_don_ban BIGINT UNSIGNED NULL AFTER ma_lich_co_dinh,
    ADD COLUMN ma_ca BIGINT UNSIGNED NULL AFTER ma_nguoi_xac_nhan,
    ADD CONSTRAINT fk_thanh_toan_don_ban FOREIGN KEY (ma_don_ban) REFERENCES don_ban_hang(ma_don_ban) ON DELETE CASCADE,
    ADD CONSTRAINT fk_thanh_toan_ca FOREIGN KEY (ma_ca) REFERENCES ca_thu_ngan(ma_ca) ON DELETE SET NULL,
    DROP CHECK ck_thanh_toan_mot_doi_tuong,
    ADD CONSTRAINT ck_thanh_toan_mot_doi_tuong CHECK (
        (ma_don_dat IS NOT NULL)
        + (ma_dang_ky_thanh_vien IS NOT NULL)
        + (ma_lich_co_dinh IS NOT NULL)
        + (ma_don_ban IS NOT NULL)
        = 1
    ),
    ADD INDEX idx_thanh_toan_don_ban (ma_don_ban, trang_thai),
    ADD INDEX idx_thanh_toan_ca (ma_ca, phuong_thuc, trang_thai);

ALTER TABLE hoan_tien
    ADD COLUMN ma_ca BIGINT UNSIGNED NULL AFTER ma_nguoi_thuc_hien,
    ADD CONSTRAINT fk_hoan_tien_ca FOREIGN KEY (ma_ca) REFERENCES ca_thu_ngan(ma_ca) ON DELETE SET NULL,
    ADD INDEX idx_hoan_tien_ca (ma_ca, phuong_thuc);

-- =====================================================================
-- PATCH 2026-12-04: Giai đoạn 1 - Vận hành đặt sân & chăm sóc tại quầy
--   1. Bảng lich_su_doi_lich (lịch sử đổi sân / đổi giờ).
--   2. Bảng dich_vu (danh mục dịch vụ đi kèm sân theo cơ sở).
--   3. Bảng don_dich_vu (dịch vụ gắn vào đơn lúc đặt và phát sinh khi chơi).
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

-- ---------------------------------------------------------------------
-- 1. LỊCH SỬ ĐỔI LỊCH (Reschedule)
-- ---------------------------------------------------------------------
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

-- ---------------------------------------------------------------------
-- 2. DỊCH VỤ ĐI KÈM SÂN (theo cơ sở, không tồn kho)
-- ---------------------------------------------------------------------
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

-- ---------------------------------------------------------------------
-- 3. DỊCH VỤ GẮN VÀO ĐƠN (snapshot đơn giá lúc thêm)
-- ---------------------------------------------------------------------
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

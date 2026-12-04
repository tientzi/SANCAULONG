-- =====================================================================
-- PATCH 2026-12-04: Giai đoạn 3 - Giữ chân Khách hàng & Hỗ trợ
--   1. danh_sach_cho + cờ nhắc lịch trên chi_tiet_dat_san
--   2. hang_khach_hang, phan_thuong, giao_dich_diem + mở rộng ho_so_khach_hang & khuyen_mai
--   3. danh_gia, phieu_ho_tro, tin_nhan_ho_tro
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

-- ---------------------------------------------------------------------
-- 1. DANH SÁCH CHỜ & CỜ NHẮC LỊCH
-- ---------------------------------------------------------------------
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

ALTER TABLE chi_tiet_dat_san
    ADD COLUMN da_nhac_truoc_gio BOOLEAN NOT NULL DEFAULT FALSE AFTER trang_thai,
    ADD COLUMN da_nhac_chot BOOLEAN NOT NULL DEFAULT FALSE AFTER da_nhac_truoc_gio;

-- ---------------------------------------------------------------------
-- 2. TÍCH ĐIỂM & ĐỔI THƯỞNG (LOYALTY)
-- ---------------------------------------------------------------------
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
    ADD COLUMN diem_kha_dung INT UNSIGNED NOT NULL DEFAULT 0 AFTER ghi_chu,
    ADD COLUMN diem_tich_luy INT UNSIGNED NOT NULL DEFAULT 0 AFTER diem_kha_dung,
    ADD COLUMN ma_hang BIGINT UNSIGNED NULL AFTER diem_tich_luy,
    ADD CONSTRAINT fk_hskh_hang FOREIGN KEY (ma_hang) REFERENCES hang_khach_hang(ma_hang) ON DELETE SET NULL;

ALTER TABLE khuyen_mai
    ADD COLUMN ma_khach_hang BIGINT UNSIGNED NULL AFTER ma_co_so,
    ADD CONSTRAINT fk_km_khach_hang FOREIGN KEY (ma_khach_hang) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE SET NULL;

-- ---------------------------------------------------------------------
-- 3. ĐÁNH GIÁ SÂN & PHIẾU HỖ TRỢ
-- ---------------------------------------------------------------------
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

-- =====================================================================
-- PATCH 2026-12-04: Giai đoạn 0 - Nền tảng dùng chung
--   1. Mở rộng cấu trúc tiền trên don_dat_san (tien_dich_vu, tien_hang,
--      kieu_thanh_toan_dich_vu) để sẵn sàng cho dịch vụ đi kèm & POS gộp đơn.
--   2. Tạo bảng nhat_ky_kiem_toan (lõi Nhật ký kiểm toán).
--   3. Tạo bảng notifications (lõi Thông báo trong app chuẩn Laravel).
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

-- ---------------------------------------------------------------------
-- 1. Mở rộng don_dat_san
-- ---------------------------------------------------------------------
ALTER TABLE don_dat_san
    ADD COLUMN tien_dich_vu DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER tien_giam,
    ADD COLUMN tien_hang DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER tien_dich_vu,
    ADD COLUMN kieu_thanh_toan_dich_vu ENUM('TINH_SAU','GOM_VOI_COC') NOT NULL DEFAULT 'TINH_SAU' AFTER tien_hang,
    ADD CONSTRAINT ck_don_dat_tien_dich_vu CHECK (tien_dich_vu >= 0),
    ADD CONSTRAINT ck_don_dat_tien_hang CHECK (tien_hang >= 0),
    DROP CHECK ck_don_dat_tien_logic,
    ADD CONSTRAINT ck_don_dat_tien_logic CHECK (
        tong_thanh_toan = GREATEST(tien_san - tien_giam, 0) + tien_dich_vu + tien_hang
    );

-- ---------------------------------------------------------------------
-- 2. Bảng nhat_ky_kiem_toan (Audit Log)
-- ---------------------------------------------------------------------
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

-- ---------------------------------------------------------------------
-- 3. Bảng notifications (Thông báo trong app chuẩn Laravel)
-- ---------------------------------------------------------------------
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

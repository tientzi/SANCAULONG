-- =====================================================================
-- PATCH 2026-12-05: Đăng nhập Google (Firebase Google Auth)
--   1. Cho phép nguoi_dung.so_dien_thoai NULL (khách đăng nhập Google có thể bổ sung SĐT sau)
--   2. Thêm cột google_uid (UNIQUE) để liên kết tài khoản Google chính xác
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================

ALTER TABLE nguoi_dung
    MODIFY COLUMN so_dien_thoai VARCHAR(20) NULL,
    ADD COLUMN google_uid VARCHAR(128) NULL AFTER email,
    ADD CONSTRAINT uq_nguoi_dung_google_uid UNIQUE (google_uid);

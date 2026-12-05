-- =====================================================================
-- Patch 2026-12-06: Xóa chức năng Xác nhận tài khoản (cột da_xac_thuc_dien_thoai)
-- Chạy an toàn nhiều lần (idempotent) trên MySQL 8.4+.
-- =====================================================================

-- 1. Kích hoạt các tài khoản khách đã đăng ký mật khẩu nhưng trước đây chờ duyệt
UPDATE nguoi_dung
SET trang_thai = 'ACTIVE'
WHERE trang_thai = 'CHUA_KICH_HOAT'
  AND mat_khau_hash IS NOT NULL;

-- 2. Xóa cột da_xac_thuc_dien_thoai nếu còn tồn tại
SET @co_cot = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'nguoi_dung'
      AND COLUMN_NAME = 'da_xac_thuc_dien_thoai'
);

SET @sql_drop = IF(
    @co_cot > 0,
    'ALTER TABLE nguoi_dung DROP COLUMN da_xac_thuc_dien_thoai',
    'SELECT 1'
);

PREPARE stmt FROM @sql_drop;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

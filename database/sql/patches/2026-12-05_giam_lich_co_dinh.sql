-- Thêm cấu hình phần trăm giảm giá lịch cố định cho từng cơ sở (mặc định 10.00%, cho phép 0% - 100%)
-- Script idempotent: chạy lại nhiều lần không lỗi.

SET @col_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'co_so_san'
      AND COLUMN_NAME = 'phan_tram_giam_co_dinh'
);

SET @sql_add_col := IF(
    @col_exists = 0,
    'ALTER TABLE co_so_san ADD COLUMN phan_tram_giam_co_dinh DECIMAL(5,2) NOT NULL DEFAULT 10.00 AFTER gio_dong_cua',
    'SELECT 1'
);

PREPARE stmt_add_col FROM @sql_add_col;
EXECUTE stmt_add_col;
DEALLOCATE PREPARE stmt_add_col;

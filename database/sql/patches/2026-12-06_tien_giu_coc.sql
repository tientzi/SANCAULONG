-- Patch 2026-12-06: tiền cọc sân giữ lại khi khách hủy sau khi đã cọc / khách không đến.
--   tien_giu_lai     : số tiền khách đã trả mà sân KHÔNG hoàn (tối đa bằng tiền cọc tối thiểu của đơn).
--                      Được trừ khỏi "tiền phải hoàn" và tính vào doanh thu đặt sân.
--   thoi_gian_giu_lai: thời điểm giữ cọc (ngày ghi nhận doanh thu của khoản này).
-- Idempotent: chạy lại nhiều lần không lỗi.

SET @col_gl = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'don_dat_san' AND COLUMN_NAME = 'tien_giu_lai'
);
SET @sql_gl = IF(
    @col_gl = 0,
    'ALTER TABLE don_dat_san ADD COLUMN tien_giu_lai DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER tong_thanh_toan',
    'SELECT 1'
);
PREPARE stmt_gl FROM @sql_gl;
EXECUTE stmt_gl;
DEALLOCATE PREPARE stmt_gl;

SET @col_tg = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'don_dat_san' AND COLUMN_NAME = 'thoi_gian_giu_lai'
);
SET @sql_tg = IF(
    @col_tg = 0,
    'ALTER TABLE don_dat_san ADD COLUMN thoi_gian_giu_lai DATETIME NULL AFTER tien_giu_lai',
    'SELECT 1'
);
PREPARE stmt_tg FROM @sql_tg;
EXECUTE stmt_tg;
DEALLOCATE PREPARE stmt_tg;

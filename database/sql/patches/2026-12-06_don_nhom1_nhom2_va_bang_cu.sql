-- =====================================================================
-- Patch 2026-12-06: Xóa hoàn tiền (hoan_tien, quyền don.hoan_tien),
-- cập nhật mô tả quyền cũ và dọn các bảng/view/cột không còn tồn tại
-- trong ứng dụng (danh_gia, danh_sach_cho, goi_thanh_vien,
-- dang_ky_thanh_vien, v_thanh_vien_hien_tai).
-- Idempotent trên MySQL 8.4+.
-- =====================================================================

-- 1. Cập nhật quyền động
DELETE FROM quyen WHERE ma_code = 'don.hoan_tien';

UPDATE quyen
SET ten_quyen = 'Quản lý khách hàng & tích điểm',
    mo_ta = 'Xem, cập nhật khách hàng, điều chỉnh điểm và quản lý tích điểm'
WHERE ma_code = 'cham_soc.xu_ly';

UPDATE quyen
SET mo_ta = 'Cấu hình bảng giá sân, mức giảm lịch cố định và khuyến mãi'
WHERE ma_code = 'bang_gia.quan_ly';

UPDATE quyen
SET mo_ta = 'Ghi nhận thu tiền đơn đặt sân'
WHERE ma_code = 'don.thanh_toan';

-- 2. Xóa các bảng/view không còn sử dụng
DROP VIEW IF EXISTS v_thanh_vien_hien_tai;
DROP TABLE IF EXISTS hoan_tien;
DROP TABLE IF EXISTS danh_gia;
DROP TABLE IF EXISTS danh_sach_cho;

-- 3. Gỡ khóa ngoại và cột ma_dang_ky_thanh_vien trên thanh_toan (nếu còn)
SET @co_cot_tt = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanh_toan'
      AND COLUMN_NAME = 'ma_dang_ky_thanh_vien'
);

SET @co_fk_tt = (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanh_toan'
      AND CONSTRAINT_NAME = 'fk_thanh_toan_dang_ky'
);
SET @sql = IF(@co_fk_tt > 0, 'ALTER TABLE thanh_toan DROP FOREIGN KEY fk_thanh_toan_dang_ky', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @co_ck_tt = (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanh_toan'
      AND CONSTRAINT_NAME = 'ck_thanh_toan_mot_doi_tuong'
);
SET @sql = IF(@co_cot_tt > 0 AND @co_ck_tt > 0, 'ALTER TABLE thanh_toan DROP CHECK ck_thanh_toan_mot_doi_tuong', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @co_idx_tt = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanh_toan'
      AND INDEX_NAME = 'idx_thanh_toan_dang_ky'
);
SET @sql = IF(@co_idx_tt > 0, 'ALTER TABLE thanh_toan DROP INDEX idx_thanh_toan_dang_ky', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(@co_cot_tt > 0, 'ALTER TABLE thanh_toan DROP COLUMN ma_dang_ky_thanh_vien', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @co_ck_tt_sau = (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'thanh_toan'
      AND CONSTRAINT_NAME = 'ck_thanh_toan_mot_doi_tuong'
);
SET @sql = IF(
    @co_ck_tt_sau = 0,
    'ALTER TABLE thanh_toan ADD CONSTRAINT ck_thanh_toan_mot_doi_tuong CHECK (((ma_don_dat IS NOT NULL) + (ma_lich_co_dinh IS NOT NULL) + (ma_don_ban IS NOT NULL)) = 1)',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. Gỡ khóa ngoại và cột ma_dang_ky_thanh_vien trên lich_dat_co_dinh (nếu còn)
SET @co_fk_lcd = (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'lich_dat_co_dinh'
      AND CONSTRAINT_NAME = 'fk_lich_co_dinh_dang_ky'
);
SET @sql = IF(@co_fk_lcd > 0, 'ALTER TABLE lich_dat_co_dinh DROP FOREIGN KEY fk_lich_co_dinh_dang_ky', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @co_idx_lcd = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'lich_dat_co_dinh'
      AND INDEX_NAME = 'fk_lich_co_dinh_dang_ky'
);
SET @sql = IF(@co_idx_lcd > 0, 'ALTER TABLE lich_dat_co_dinh DROP INDEX fk_lich_co_dinh_dang_ky', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @co_cot_lcd = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'lich_dat_co_dinh'
      AND COLUMN_NAME = 'ma_dang_ky_thanh_vien'
);
SET @sql = IF(@co_cot_lcd > 0, 'ALTER TABLE lich_dat_co_dinh DROP COLUMN ma_dang_ky_thanh_vien', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5. Xóa bảng gói thành viên đã gỡ
DROP TABLE IF EXISTS dang_ky_thanh_vien;
DROP TABLE IF EXISTS goi_thanh_vien;

-- Patch đợt 2 (2026-12-05):
-- 1. Bảng password_reset_tokens cho chức năng Quên mật khẩu gửi Email.
-- 2. Cột pham_vi_ap_dung ('SAN' | 'DICH_VU') trên phan_thuong & khuyen_mai (hỗ trợ voucher giảm giá sân & giảm giá dịch vụ, tối đa 1 mã/đơn).
-- 3. Cập nhật sp_tinh_gia_chi_tiet_dat_san:
--    - Ngày lễ (ap_dung_gia_ngay_le = 1): tự động +20% trên đơn giá từng khung giờ gốc.
--    - Lịch cố định (CO_DINH): quyền lợi đồng giá như ngày thường kể cả ngày lễ (không +20%).

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thêm cột pham_vi_ap_dung vào phan_thuong (idempotent qua dynamic SQL)
SET @col_pt = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'phan_thuong' AND COLUMN_NAME = 'pham_vi_ap_dung'
);
SET @sql_pt = IF(
    @col_pt = 0,
    'ALTER TABLE phan_thuong ADD COLUMN pham_vi_ap_dung ENUM(''SAN'',''DICH_VU'') NOT NULL DEFAULT ''SAN'' AFTER ten_phan_thuong',
    'SELECT 1'
);
PREPARE stmt_pt FROM @sql_pt;
EXECUTE stmt_pt;
DEALLOCATE PREPARE stmt_pt;

-- Thêm cột pham_vi_ap_dung vào khuyen_mai
SET @col_km = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'khuyen_mai' AND COLUMN_NAME = 'pham_vi_ap_dung'
);
SET @sql_km = IF(
    @col_km = 0,
    'ALTER TABLE khuyen_mai ADD COLUMN pham_vi_ap_dung ENUM(''SAN'',''DICH_VU'') NOT NULL DEFAULT ''SAN'' AFTER ten_khuyen_mai',
    'SELECT 1'
);
PREPARE stmt_km FROM @sql_km;
EXECUTE stmt_km;
DEALLOCATE PREPARE stmt_km;

DROP PROCEDURE IF EXISTS sp_tinh_gia_chi_tiet_dat_san;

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
    DECLARE v_loai_khach_tra VARCHAR(20);
    DECLARE v_loai_ngay VARCHAR(20);
    DECLARE v_loai_ngay_tra VARCHAR(20);
    DECLARE v_ma_co_so BIGINT UNSIGNED;
    DECLARE v_ap_dung_gia_le TINYINT DEFAULT 0;
    DECLARE v_he_so DECIMAL(5,2) DEFAULT 1.00;
    DECLARE v_co_gia_rieng INT DEFAULT 0;

    DECLARE v_tong_phut INT DEFAULT 0;
    DECLARE v_phut_da_phu INT DEFAULT 0;
    DECLARE v_tong_tien DECIMAL(12,2) DEFAULT 0;

    DECLARE v_done INT DEFAULT 0;

    DECLARE v_ma_gia BIGINT UNSIGNED;
    DECLARE v_gia_start TIME;
    DECLARE v_gia_end TIME;
    DECLARE v_gia_moi_gio DECIMAL(12,2);
    DECLARE v_gia_ap_dung DECIMAL(12,2);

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
          AND bg.loai_ngay = v_loai_ngay_tra
          AND bg.loai_khach = v_loai_khach_tra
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

    -- Quyền lợi lịch cố định (CO_DINH): đồng giá như ngày thường kể cả ngày lễ (không cộng 20%)
    IF v_loai_khach = 'CO_DINH' THEN
        SET v_loai_ngay = 'NGAY_THUONG';
        SET v_loai_ngay_tra = 'NGAY_THUONG';
        SET v_he_so = 1.00;
        SET v_co_gia_rieng = (
            SELECT COUNT(*) FROM bang_gia_san bg
            WHERE bg.ma_san = v_ma_san
              AND bg.loai_ngay = 'NGAY_THUONG'
              AND bg.loai_khach = 'CO_DINH'
              AND bg.dang_hoat_dong = TRUE
              AND (bg.tu_ngay IS NULL OR bg.tu_ngay <= v_ngay_choi)
              AND (bg.den_ngay IS NULL OR bg.den_ngay >= v_ngay_choi)
        );
        SET v_loai_khach_tra = IF(v_co_gia_rieng > 0, 'CO_DINH', 'VANG_LAI');
    ELSE
        SET v_loai_khach_tra = v_loai_khach;
        IF DAYOFWEEK(v_ngay_choi) IN (1, 7) THEN
            SET v_loai_ngay_tra = 'CUOI_TUAN';
        ELSE
            SET v_loai_ngay_tra = 'NGAY_THUONG';
        END IF;

        IF v_ap_dung_gia_le = 1 THEN
            SET v_loai_ngay = 'NGAY_LE';
            SET v_he_so = 1.20;
        ELSE
            SET v_loai_ngay = v_loai_ngay_tra;
            SET v_he_so = 1.00;
        END IF;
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
            SET v_gia_ap_dung = ROUND(v_gia_moi_gio * v_he_so, 2);
            SET v_seg_tien = ROUND((v_seg_phut / 60.0) * v_gia_ap_dung, 2);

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
                v_gia_ap_dung,
                v_seg_tien
            );

            SET v_phut_da_phu = v_phut_da_phu + v_seg_phut;
            SET v_tong_tien = v_tong_tien + v_seg_tien;
        END IF;
    END LOOP;

    CLOSE cur_gia;

    IF v_phut_da_phu <> v_tong_phut THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Bang gia khong phu day du khoang thoi gian booking';
    END IF;

    UPDATE chi_tiet_dat_san
    SET tien_san = v_tong_tien
    WHERE ma_chi_tiet = p_ma_chi_tiet;
END$$

DELIMITER ;

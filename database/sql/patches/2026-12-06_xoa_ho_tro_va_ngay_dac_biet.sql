-- Patch 2026-12-06: Gỡ chức năng Phiếu hỗ trợ (phieu_ho_tro, tin_nhan_ho_tro)
-- và chức năng Ngày đặc biệt (ngay_dac_biet).
-- Bước 1: Cập nhật sp_tinh_gia_chi_tiet_dat_san bỏ phụ thuộc ngay_dac_biet TRƯỚC khi xóa bảng.
-- Bước 2: Xóa 3 bảng tin_nhan_ho_tro, phieu_ho_tro, ngay_dac_biet.
-- Bước 3: Cập nhật mô tả quyền liên quan.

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
    DECLARE v_co_gia_rieng INT DEFAULT 0;

    DECLARE v_tong_phut INT DEFAULT 0;
    DECLARE v_phut_da_phu INT DEFAULT 0;
    DECLARE v_tong_tien DECIMAL(12,2) DEFAULT 0;

    DECLARE v_done INT DEFAULT 0;

    DECLARE v_ma_gia BIGINT UNSIGNED;
    DECLARE v_gia_start TIME;
    DECLARE v_gia_end TIME;
    DECLARE v_gia_moi_gio DECIMAL(12,2);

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
          AND bg.loai_ngay = v_loai_ngay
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

    IF v_loai_khach = 'CO_DINH' THEN
        SET v_loai_ngay = 'NGAY_THUONG';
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
            SET v_loai_ngay = 'CUOI_TUAN';
        ELSE
            SET v_loai_ngay = 'NGAY_THUONG';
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
            SET v_seg_tien = ROUND((v_seg_phut / 60.0) * v_gia_moi_gio, 2);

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
                v_gia_moi_gio,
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

DROP TABLE IF EXISTS tin_nhan_ho_tro;
DROP TABLE IF EXISTS phieu_ho_tro;
DROP TABLE IF EXISTS ngay_dac_biet;

UPDATE quyen
SET mo_ta = 'Cấu hình bảng giá, khuyến mãi và tích điểm'
WHERE ma_code = 'bang_gia.quan_ly';

UPDATE quyen
SET ten_quyen = 'Xác nhận tài khoản & chăm sóc KH',
    mo_ta = 'Xác nhận tài khoản khách và quản lý tích điểm'
WHERE ma_code = 'cham_soc.xu_ly';

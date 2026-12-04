-- =====================================================================
-- PATCH 2026-12-04: Giai đoạn 4 - Phân quyền động, Nhiều cơ sở & Thu ngân
--   1. Thêm vai trò CASHIER (Thu ngân)
--   2. Bảng quyen & vai_tro_quyen (ma trận phân quyền động)
--   3. Bảng nhan_vien_co_so (gán 1 nhân sự phụ trách nhiều cơ sở)
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

-- 1. Bổ sung vai trò Thu ngân (CASHIER)
INSERT INTO vai_tro (ma_code, ten_vai_tro, mo_ta, dang_hoat_dong)
SELECT 'CASHIER', 'Thu ngân', 'Thu ngân POS, xác nhận thanh toán và quản lý ca tiền mặt', TRUE
WHERE NOT EXISTS (SELECT 1 FROM vai_tro WHERE ma_code = 'CASHIER');

-- 2. Bảng quyen & vai_tro_quyen
CREATE TABLE quyen (
    ma_quyen BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_code VARCHAR(60) NOT NULL UNIQUE,
    nhom VARCHAR(60) NOT NULL,
    ten_quyen VARCHAR(150) NOT NULL,
    mo_ta VARCHAR(500) NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vai_tro_quyen (
    ma_vai_tro INT UNSIGNED NOT NULL,
    ma_quyen BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (ma_vai_tro, ma_quyen),
    CONSTRAINT fk_vtq_vai_tro FOREIGN KEY (ma_vai_tro) REFERENCES vai_tro(ma_vai_tro) ON DELETE CASCADE,
    CONSTRAINT fk_vtq_quyen FOREIGN KEY (ma_quyen) REFERENCES quyen(ma_quyen) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO quyen (ma_code, nhom, ten_quyen, mo_ta) VALUES
('don.xem',           'Đơn đặt sân', 'Xem đơn đặt sân',                 'Xem danh sách và chi tiết đơn đặt sân'),
('don.dat_quay',      'Đơn đặt sân', 'Đặt sân tại quầy',                'Tạo đơn giữ chỗ và lịch cố định tại quầy'),
('don.thanh_toan',    'Đơn đặt sân', 'Xác nhận thanh toán',             'Ghi nhận thu tiền đặt sân và gói thành viên'),
('don.huy',           'Đơn đặt sân', 'Hủy đơn đặt sân',                 'Hủy đơn đặt sân thay khách'),
('don.hoan_tien',     'Đơn đặt sân', 'Hoàn tiền cho khách',             'Ghi nhận hoàn tiền đơn hủy/hết hạn hoặc trả dư'),
('don.van_hanh',      'Đơn đặt sân', 'Check-in / Hoàn thành',           'Nhận sân (QR Check-in), thêm dịch vụ, chốt đơn'),
('don.doi_lich',      'Đơn đặt sân', 'Đổi sân / Đổi giờ',               'Đổi sân/khung giờ cho đơn đặt sân'),
('co_so.quan_ly',     'Cấu hình sân','Quản lý cơ sở & sân',             'Thêm, sửa cơ sở và danh sách sân'),
('bang_gia.quan_ly',  'Cấu hình sân','Quản lý bảng giá & khuyến mãi',   'Cấu hình bảng giá, ngày đặc biệt, khuyến mãi'),
('dich_vu.quan_ly',   'Cấu hình sân','Quản lý dịch vụ sân',             'Thêm, sửa, bật/tắt dịch vụ đi kèm sân'),
('khoa_san.quan_ly',  'Cấu hình sân','Khóa / Mở khóa sân',              'Tạo và gỡ lịch bảo trì khóa sân'),
('kho.xem',           'Kho & POS',   'Xem kho hàng',                    'Xem tồn kho sản phẩm và nhà cung cấp'),
('kho.nhap',          'Kho & POS',   'Nhập kho & điều chỉnh tồn',       'Lập phiếu nhập kho và điều chỉnh tồn'),
('pos.ban_hang',      'Kho & POS',   'Bán hàng POS & gộp đơn sân',      'Bán lẻ POS, gộp đơn sân, gỡ hàng, đổi hàng'),
('ca.quan_ly',        'Kho & POS',   'Mở & Chốt ca tiền mặt',           'Mở ca, theo dõi két tiền mặt và chốt ca'),
('cham_soc.xu_ly',    'Chăm sóc KH', 'Xử lý đánh giá & phiếu hỗ trợ',   'Phản hồi đánh giá và giải quyết phiếu hỗ trợ'),
('bao_cao.xem',       'Báo cáo',     'Xem & xuất báo cáo doanh thu',    'Xem biểu đồ doanh thu và xuất PDF/Excel/CSV'),
('nhan_vien.quan_ly', 'Hệ thống',    'Quản lý nhân sự',                 'Thêm, sửa, khóa và phân cơ sở cho nhân viên'),
('phan_quyen.quan_ly','Hệ thống',    'Quản lý ma trận phân quyền',      'Cấu hình quyền cho từng vai trò'),
('nhat_ky.xem',       'Hệ thống',    'Xem nhật ký kiểm toán',           'Tra cứu lịch sử thao tác hệ thống'),
('sao_luu.quan_ly',   'Hệ thống',    'Sao lưu & Khôi phục CSDL',        'Tạo, tải và khôi phục bản sao lưu mã hóa');

-- Gán quyền mặc định cho ADMIN (tất cả)
INSERT INTO vai_tro_quyen (ma_vai_tro, ma_quyen)
SELECT vt.ma_vai_tro, q.ma_quyen
FROM vai_tro vt CROSS JOIN quyen q
WHERE vt.ma_code = 'ADMIN';

-- Gán quyền mặc định cho OWNER (mọi quyền trừ phan_quyen.quan_ly và sao_luu.quan_ly)
INSERT INTO vai_tro_quyen (ma_vai_tro, ma_quyen)
SELECT vt.ma_vai_tro, q.ma_quyen
FROM vai_tro vt CROSS JOIN quyen q
WHERE vt.ma_code = 'OWNER'
  AND q.ma_code NOT IN ('phan_quyen.quan_ly', 'sao_luu.quan_ly');

-- Gán quyền mặc định cho STAFF
INSERT INTO vai_tro_quyen (ma_vai_tro, ma_quyen)
SELECT vt.ma_vai_tro, q.ma_quyen
FROM vai_tro vt CROSS JOIN quyen q
WHERE vt.ma_code = 'STAFF'
  AND q.ma_code IN (
      'don.xem', 'don.dat_quay', 'don.thanh_toan', 'don.huy', 'don.hoan_tien',
      'don.van_hanh', 'don.doi_lich', 'kho.xem', 'kho.nhap', 'pos.ban_hang',
      'ca.quan_ly', 'cham_soc.xu_ly'
  );

-- Gán quyền mặc định cho CASHIER (chuyên thu ngân POS, thanh toán, hoàn tiền & ca tiền mặt)
INSERT INTO vai_tro_quyen (ma_vai_tro, ma_quyen)
SELECT vt.ma_vai_tro, q.ma_quyen
FROM vai_tro vt CROSS JOIN quyen q
WHERE vt.ma_code = 'CASHIER'
  AND q.ma_code IN (
      'don.xem', 'don.thanh_toan', 'don.hoan_tien', 'pos.ban_hang', 'ca.quan_ly', 'kho.xem'
  );

-- 3. Bảng nhan_vien_co_so (nhiều cơ sở cho 1 nhân sự)
CREATE TABLE nhan_vien_co_so (
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL,
    ma_co_so BIGINT UNSIGNED NOT NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_nguoi_dung, ma_co_so),
    CONSTRAINT fk_nvcs_nguoi FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung(ma_nguoi_dung) ON DELETE CASCADE,
    CONSTRAINT fk_nvcs_co_so FOREIGN KEY (ma_co_so) REFERENCES co_so_san(ma_co_so) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Chuyển dữ liệu hiện có từ nguoi_dung.ma_co_so sang nhan_vien_co_so
INSERT IGNORE INTO nhan_vien_co_so (ma_nguoi_dung, ma_co_so)
SELECT ma_nguoi_dung, ma_co_so
FROM nguoi_dung
WHERE ma_co_so IS NOT NULL;

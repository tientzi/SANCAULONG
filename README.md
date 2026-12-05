---
title: San Cau Long Ngoi Sao
emoji: 🏸
colorFrom: green
colorTo: teal
sdk: docker
app_port: 7860
---

# Hệ Thống Quản Lý & Đặt Sân Cầu Lông Ngôi Sao

Ứng dụng web quản lý và đặt sân cầu lông xây dựng trên **Laravel 13 (PHP 8.3)**, **Tailwind CSS / Vite** và **MySQL 8** (Stored Procedures & Triggers).

## Tính năng chính
- Đặt sân trực tuyến theo khung giờ linh hoạt 30 phút, chống trùng lịch (`lich_san_ngay` + `FOR UPDATE`), đổi sân/đổi giờ có xem trước chênh lệch giá.
- Dịch vụ đi kèm sân với 2 phương án thanh toán (*toàn bộ sân + dịch vụ* hoặc *chỉ tiền sân, dịch vụ trả khi tới nơi*).
- Đăng nhập tài khoản thường và **Đăng nhập bằng Google (Firebase Auth RS256)**.
- QR Check-in nhận sân tại quầy, xuất hóa đơn PDF và báo cáo doanh thu PDF / Excel (`.xlsx`) / CSV.
- Quản lý Kho hàng, Nhà cung cấp, Bán hàng POS (bán lẻ tích điểm & gộp vào đơn sân) và Ca tiền mặt.
- Thông báo trong app, Khuyến mãi & Tích điểm đổi thưởng (Loyalty), Lịch cố định giảm giá cấu hình theo cơ sở, Đánh giá sân & Phiếu hỗ trợ.
- Phân quyền động RBAC (21 quyền), nhân sự đa chi nhánh, Nhật ký kiểm toán (Audit Log) và Sao lưu/Khôi phục CSDL mã hóa AES-256.

# Phạm Vi Nghiệp Vụ Cần Triển Khai — `DOAN_SANCAULONG`

Tài liệu đã được chốt lại theo các ghi chú, **loại bỏ hoàn toàn** các phần không cần thiết và **tách riêng 2 hạng mục để cuối (chỉ làm khi có yêu cầu/duyệt)**.

---

## 1. Danh Sách 10 Nghiệp Vụ Cần Làm (Theo Lộ Trình Triển Khai)

### Giai đoạn 1 — Hoàn thiện Vận hành Đặt sân & Chăm sóc tại quầy

| # | Hạng mục | Phạm vi nghiệp vụ cần làm cho `DOAN_SANCAULONG` |
| :-: | :--- | :--- |
| 1 | **Đổi sân / Đổi giờ (Reschedule)** | Cho phép khách (trước 4 tiếng nếu đã trả tiền) hoặc nhân viên đổi sân/khung giờ trong cùng cơ sở; có bước xem trước chênh lệch giá, kiểm tra trùng qua ổ khóa `lich_san_ngay`, tính lại giá bằng stored procedure, xử lý giữ/bỏ mã khuyến mãi và đối chiếu tiền đã cọc/đã trả. |
| 2 | **Dịch vụ đi kèm sân (`services`)** | Danh mục dịch vụ theo cơ sở (thuê vợt, cầu, đèn, nước...). Cho phép chọn dịch vụ khi đặt sân và **thêm dịch vụ phát sinh khi khách đang chơi (`DA_NHAN_SAN`)**. Tiền dịch vụ tách riêng, **không áp giảm giá tiền sân**. |
| 3 | **QR Check-in & Xuất Hóa đơn / Báo cáo** | Sinh mã QR nhận sân cho từng đơn đặt; màn hình quét QR (hoặc nhập mã đơn) tại quầy để check-in nhanh; xuất **hóa đơn PDF** cho khách và xuất báo cáo doanh thu ra **PDF / Excel (XLSX) / CSV**. |

### Giai đoạn 2 — Kho, Nhà cung cấp, POS & Ca thu ngân

| # | Hạng mục | Phạm vi nghiệp vụ cần làm cho `DOAN_SANCAULONG` |
| :-: | :--- | :--- |
| 4 | **Sản phẩm, Kho & Nhà cung cấp** | Quản lý sản phẩm bán lẻ (SKU, giá bán, tồn kho, giá vốn), danh mục nhà cung cấp theo cơ sở, lập **phiếu nhập kho** (cộng tồn kho + tự tính **giá vốn bình quân gia quyền**) và điều chỉnh tồn kho có ghi chú. |
| 5 | **Bán hàng POS & Gộp hóa đơn sân** | Hai chế độ bán hàng: (1) Bán lẻ thanh toán ngay (tiền mặt/chuyển khoản) trừ kho; (2) **Gộp vào hóa đơn sân đang mở** để chốt thu phần còn thiếu cuối buổi. Hỗ trợ **gỡ hàng chưa thanh toán** khỏi đơn sân và **đổi hàng ngang/cao giá** (chỉ thu chênh lệch) cho đơn POS lẻ. |
| 6 | **Quản lý Ca tiền mặt (`cash_shifts`)** | Nhân viên/thu ngân mở ca (nhập tiền đầu ca + chụp mốc giao dịch), hệ thống tính **tiền mặt kỳ vọng cuối ca** (chỉ tính dòng tiền mặt, loại trừ chuyển khoản), chốt ca bắt buộc nhập lý do nếu có chênh lệch. *(Công thức điều chỉnh do không làm Chi phí/Lương: `Tiền đầu ca + Thu TM đặt sân + Thu TM POS & Gói TV - Hoàn TM - Nhập hàng TM`)*. |

### Giai đoạn 3 — Giữ chân Khách hàng & Hỗ trợ

| # | Hạng mục | Phạm vi nghiệp vụ cần làm cho `DOAN_SANCAULONG` |
| :-: | :--- | :--- |
| 7 | **Danh sách chờ (`waitlist`) & Thông báo trong app** | Khách đăng ký danh sách chờ khi sân/giờ mong muốn đang bận (chỉ gửi thông báo khi có chỗ, không tự đặt). Hệ thống thông báo trong app (`notifications`) cho: xác nhận đơn, hủy/đổi lịch, sân chờ vừa trống, **nhắc lịch trước giờ chơi 30 phút** và **nhắc chốt hóa đơn khi hết giờ** (chạy qua Scheduler). |
| 8 | **Tích điểm & Đổi thưởng (Loyalty)** | Tích điểm khi đơn đặt sân hoàn thành (`HOAN_THANH`) hoặc mua POS lẻ (ví dụ: 1 điểm / 10.000đ). Tự động xét thăng hạng thành viên theo tổng điểm tích lũy; dùng điểm khả dụng để **đổi mã giảm giá / voucher hoặc ưu đãi** *(điều chỉnh thay cho cộng Ví nội bộ vì không làm Ví)*. |
| 9 | **Đánh giá sân (`reviews`) & Phiếu hỗ trợ (`support_tickets`)** | Khách đánh giá sao + nhận xét + ảnh sau khi hoàn thành buổi chơi, cơ sở phản hồi đánh giá. Khách gửi phiếu yêu cầu hỗ trợ (gắn mã đơn nếu có) và nhân viên/quản lý theo dõi, trả lời. |

### Giai đoạn 4 — Quản trị Hệ thống & Kiểm soát

| # | Hạng mục | Phạm vi nghiệp vụ cần làm cho `DOAN_SANCAULONG` |
| :-: | :--- | :--- |
| 10 | **Phân quyền động, Audit Log & Sao lưu CSDL** | Mở rộng phân quyền chi tiết theo ma trận quyền (`role_permissions`), cho phép gán nhân sự phụ trách nhiều cơ sở và bổ sung vai trò thu ngân nếu cần. Ghi **Nhật ký kiểm toán (`audit_logs`)** tiếng Việt dễ đọc cho mọi thao tác tiền/lịch/kho/quyền. Thêm chức năng **Sao lưu & Khôi phục CSDL mã hóa** dành riêng cho Admin. |

---

## 2. Hạng Mục Tạm Hoãn (Để Cuối — Chỉ Làm Khi Được Yêu Cầu / Duyệt)

> **Lưu ý:** Hai hạng mục dưới đây **chưa đụng tới** trong các giai đoạn trên; chỉ triển khai ở bước cuối cùng khi có xác nhận.

1. **Cổng thanh toán tự động & Đối soát**: Tích hợp PayOS (QR động, webhook, đồng bộ tự động mỗi phút) và luồng khách gửi chứng từ đối soát chuyển khoản riêng. *(Hiện vẫn giữ nguyên VietQR tĩnh + nhân viên xác nhận tay của `DOAN_SANCAULONG`)*.
2. **Xác thực mở rộng & Quên mật khẩu**: Quên mật khẩu qua Email OTP, xác thực SĐT qua SMS OTP, đăng nhập/liên kết Google (Firebase/OAuth).

---

## 3. Nguyên Tắc Bảo Toàn Khi Nâng Cấp `DOAN_SANCAULONG`

Mọi tính năng mới sẽ được thiết kế hòa hợp với nền tảng hiện có của dự án, **giữ nguyên các điểm mạnh sẵn có**:
- Cơ chế chống double-booking bằng bảng ổ khóa `lich_san_ngay` + `lockForUpdate`.
- Tính giá sân bằng Stored Procedure `sp_tinh_gia_chi_tiet_dat_san`, `KiemTraDoPhuGia` và quản lý `NgayDacBiet`.
- Luồng đặt nhiều sân/khung giờ trong 1 đơn (`DonDatSan` -> `ChiTietDatSan`), lịch cố định theo tháng có bỏ qua buổi trùng, giữ chỗ tại quầy đến giờ chơi, và luồng hoàn tiền (`HoanTienService`).

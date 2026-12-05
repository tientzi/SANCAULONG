# Kế hoạch Thống nhất Luồng Thao tác — Bản 2 (đã đối chiếu với code)

> **Mục tiêu giữ nguyên:** người lần đầu đặt sân / lần đầu quản lý sân nhìn màn hình là biết bước tiếp theo.
> **Ràng buộc giữ nguyên:** không đổi CSDL, không đổi logic tính giá / giữ chỗ / thanh toán 2 option / RBAC.
> **Thay đổi so với bản 1:** sửa các chẩn đoán không khớp code, thay "khoảng giá tham khảo" bằng **tạm tính chính xác**, gom logic trùng lặp vào service/partial dùng chung, chia **giai đoạn** theo thứ tự phụ thuộc.

---

## 0. Kết quả rà soát bản 1

| Nhận định bản 1 | Thực tế trong code | Điều chỉnh |
| :--- | :--- | :--- |
| Dashboard hiển thị số cứng | **Đúng.** `routes/web.php:70` trả view trực tiếp, `dashboard.blade.php` hard-code `1`, `4`, `05:00-22:00`. | Giữ hạng mục. |
| Dashboard cho `ADMIN/OWNER/STAFF` | Route cho cả **`CASHIER`** vào; bản 1 bỏ sót. | Hiển thị thẻ theo **quyền** (`coQuyen`), không theo vai trò. |
| Không có stepper, không tạm tính trên `/dat-san` | **Đúng.** `partials/luoi-gio.blade.php` không mang dữ liệu giá. | Giữ, nhưng tạm tính **chính xác** (xem GĐ1). |
| "Khoảng giá min–max tham khảo" | Đã có `DoiLichService::tinhGiaDuKien()` — tính giá dự kiến **khớp 100% `sp_tinh_gia_chi_tiet_dat_san`**, chỉ đọc (đang `private`). | Tách ra service dùng chung → tạm tính đúng từng ô và **báo "chưa có bảng giá" trước khi bấm giữ chỗ**. |
| Trang chi tiết đơn khách chỉ có giờ hết hạn | **Đúng** (`don-cua-toi/show.blade.php:34` hiển thị giờ tĩnh). | Thêm đếm ngược; về 0 thì tải lại trang (server là nguồn sự thật). |
| Trang chi tiết đơn quản trị "dàn 7–8 form cùng lúc" | **Không đúng.** Các khối đã render có điều kiện: *Vận hành tại sân* chỉ khi `DA_XAC_NHAN/DA_NHAN_SAN`, form thu tiền khi `$coTheThu`, hoàn tiền khi `$phaiHoan > 0`, hủy khi `$coTheHuy`. | Thu hẹp phạm vi: chỉ thêm **stepper + banner hành động chính** và **sắp lại thứ tự** khối; không viết lại trang. |
| Danh sách đơn phải chọn dropdown + bấm Lọc | **Đúng.** Bộ lọc `CHO_HOAN` đã có sẵn trong controller. | Tab là link GET dùng lại tham số `trang_thai`, `ngay` sẵn có. |
| Thiếu breadcrumb Cơ sở › Sân › Bảng giá | `san/index.blade.php` **đã có** breadcrumb `Cơ sở sân › Tên cơ sở`. | Chỉ rà lại cho đồng bộ ở `bang-gia/*`, `san/show`; bỏ khỏi danh sách việc chính. |
| Đặt quầy "phải nhập lại họ tên khách quen" | Backend **đã xử lý**: `ho_ten` là `nullable`, `KhachTaiQuayService::timHoacTao()` tìm theo SĐT. Thiếu là **phản hồi trên giao diện**. | Endpoint tra cứu chỉ để hiển thị; phải giới hạn tần suất và trả dữ liệu tối thiểu. |
| Checklist thiết lập 4/4 gồm Dịch vụ | Dịch vụ là **tùy chọn** — thiếu dịch vụ khách vẫn đặt được. Thứ thật sự chặn đặt sân là **bảng giá không phủ đủ giờ** (lỗi 1644 → `BangGiaKhongPhuException`). | Checklist: 3 bước bắt buộc + 1 bước khuyến nghị. |
| Checklist ở cả Dashboard và trang Cơ sở | Hai nơi tự tính sẽ lệch nhau. | Một service tính, hai nơi hiển thị. |
| Không có thứ tự triển khai | Các hạng mục phụ thuộc nhau (dashboard và tab cùng định nghĩa "chờ xác nhận"). | Chia 5 giai đoạn, nền tảng trước. |
| Luồng khách: sơ đồ 4 bước, mục 2 lại ghi 3 bước + 4 trạng thái | Ba cách đánh số khác nhau gây rối đúng điều kế hoạch muốn sửa. | **Một** stepper hành trình 4 bước dùng ở mọi trang (xem GĐ3). |

---

## 1. Giai đoạn 1 — Nền tảng dùng chung (làm trước, không đổi giao diện)

1. **Query scope trên `DonDatSan`** (`app/Models/DonDatSan.php`):
   - `scopeDuocQuanLyBoi(NguoiDung $u)` — chuyển logic từ `DonDatSanController::donDuocQuanLy()` (private) sang model để Dashboard dùng lại.
   - `scopeChoiHomNay()`, `scopeChoXacNhanTien()` (`GIU_CHO` và `thoi_gian_het_han_giu_cho > now()`), `scopeSapChoi()`, `scopeDangChoi()`, `scopeChoHoanTien()` (chuyển `whereRaw` CHO_HOAN đang nằm trong controller).
   - **Lý do:** thẻ số trên Dashboard và tab trên danh sách đơn đếm bằng **cùng một scope** → bấm thẻ ra đúng số đơn.
2. **`app/Services/DatSan/GiaDuKienService.php`**: tách `tinhGiaDuKien()` từ `DoiLichService` (DoiLichService gọi lại service mới — không đổi hành vi). Thêm hàm trả về theo từng khung giờ + cờ `thieu_bang_gia`.
3. **`app/Services/CoSo/TrangThaiThietLapService.php`**: với một cơ sở trả về `{co_so_ok, so_san_hoat_dong, san_thieu_bang_gia[], so_dich_vu}`. Dùng chung cho Dashboard và `co-so/show`.
4. **Partial `partials/stepper-don.blade.php`**: nhận `$don` (hoặc `$buoc` cho trang `/dat-san`), tính bước hiện tại **dùng lại `daQuaHanGiuCho()`** như `partials/trang-thai-don.blade.php` để không lệch nhãn (đơn còn `GIU_CHO` nhưng đã quá hạn → nhánh *Hết hạn*).

**Test:** unit test cho từng scope (đặc biệt `GIU_CHO` quá hạn không tính vào "chờ xác nhận"); test `GiaDuKienService` cho kết quả bằng giá mà stored procedure ghi vào `chi_tiet_dat_san` trên cùng dữ liệu; chạy lại toàn bộ test đổi lịch hiện có.

---

## 2. Giai đoạn 2 — Vận hành hằng ngày phía quản trị (giá trị cao nhất)

### 2.1 Dashboard "Trung tâm điều hành"
- `app/Http/Controllers/QuanTri/DashboardController.php` (mới), route `quan-tri.dashboard` trỏ vào controller (giữ middleware `vai_tro:ADMIN,OWNER,STAFF,CASHIER`).
- **Thẻ số (mỗi thẻ là link sang tab tương ứng ở 2.2), hiện theo quyền:**
  | Thẻ | Scope | Quyền |
  | :-- | :-- | :-- |
  | Đơn chơi hôm nay | `choiHomNay` | `don.xem` |
  | Chờ xác nhận tiền | `choXacNhanTien` | `don.xem` |
  | Sắp chơi / Đang chơi | `sapChoi` + `dangChoi`, ngày hôm nay | `don.van_hanh` |
  | Thực thu hôm nay + trạng thái ca | `thanh_toan` `DA_THANH_TOAN` hôm nay trừ `hoan_tien` hôm nay | `ca.quan_ly` hoặc `bao_cao.xem` |
- **Việc cần xử lý ngay** (tối đa 5, theo độ gấp): giữ chỗ sắp hết hạn (< 5 phút) → đơn đến giờ chơi trong 30 phút chưa nhận sân → đơn chờ hoàn tiền. Rỗng → "Không có việc tồn đọng".
- **Thiết lập** (chỉ `co_so.quan_ly` / `bang_gia.quan_ly`): chỉ hiện khi `TrangThaiThietLapService` báo thiếu bước bắt buộc.
- Gộp truy vấn: một query `selectRaw(SUM(CASE...))` cho các số đếm đơn, tránh N truy vấn (giữ tinh thần commit tối ưu `4b8839e`). Không cache số đếm (cần số thời gian thực).
- Giữ lại khối "Lối tắt vận hành nhanh" hiện có.

### 2.2 Danh sách đơn: tab lọc nhanh
- `quan-tri/don-dat-san/index.blade.php`: hàng tab `Tất cả | Hôm nay | Chờ xác nhận tiền | Sắp chơi | Đang chơi | Chờ hoàn tiền`, mỗi tab có số đếm (một query gộp như 2.1).
- Tab là link GET `?tab=...`; controller ánh xạ `tab` → scope. Ô tìm kiếm `tu_khoa` giữ nguyên và **kết hợp** được với tab; dropdown trạng thái chuyển vào "Lọc nâng cao" (thu gọn).
- Góc trên phải: **+ Đặt sân tại quầy** (`don.dat_quay`), **Quét QR Check-in** (`don.van_hanh`).

### 2.3 Chi tiết đơn: stepper + hành động chính
- `quan-tri/don-dat-san/show.blade.php`: chèn `stepper-don` ở đầu trang.
- **Banner hành động chính** đầu cột phải, nội dung theo trạng thái, nút cuộn/đưa focus vào form sẵn có (không nhân đôi form):
  - `GIU_CHO` còn hạn → "Thu tiền / cọc tối thiểu X đ để chốt đơn" + đếm ngược.
  - `GIU_CHO` quá hạn → "Đơn đã hết hạn — tạo đơn mới nếu khách vẫn muốn chơi".
  - `DA_XAC_NHAN` → "Xác nhận khách nhận sân" (chỉ bật khi đúng ngày chơi — khớp ràng buộc service).
  - `DA_NHAN_SAN`, `conLai > 0` → "Thu nốt X đ" ; `conLai = 0` → "Hoàn thành đơn".
  - `DA_HUY/HET_HAN` có `phaiHoan > 0` → "Hoàn tiền X đ cho khách".
- **Sắp thứ tự cột phải:** khối hành động chính lên đầu; *Ghi nhận tiền sau hủy* và *Hủy đơn* xuống cuối trong `<details>` "Thao tác khác".

**Test (Feature):** Dashboard không còn chuỗi số cứng và đếm đúng theo phạm vi cơ sở (ADMIN thấy tất cả, STAFF chỉ cơ sở mình, CASHIER không thấy thẻ cần `don.xem`); mỗi tab trả đúng tập đơn; số đếm của thẻ dashboard = số dòng của tab tương ứng; banner hiển thị đúng hành động cho từng trạng thái.

---

## 3. Giai đoạn 3 — Luồng đặt sân của khách

### 3.1 Một stepper hành trình duy nhất (dùng ở `/dat-san`, `/don-cua-toi/{id}`)
`① Chọn sân & giờ` → `② Giữ chỗ & thanh toán` → `③ Nhận sân` → `④ Hoàn thành`
(nhánh kết thúc: badge *Đã hủy* / *Hết hạn* thay cho phần còn lại). Phía quản trị dùng cùng partial → hai bên cùng một ngôn ngữ.

Trên `/dat-san` các khối được **đánh số mục** (1. Cơ sở & ngày · 2. Khung giờ · 3. Dịch vụ & mã khuyến mãi) — đây là các mục của form, không phải stepper thứ hai.

### 3.2 Tạm tính chính xác
- Route mới `POST /dat-san/tam-tinh` (throttle, ví dụ `throttle:60,1`) → `DatSanController::tamTinh` gọi `GiaDuKienService` với danh sách ô đang chọn, trả `{tien_san, chi_tiet[], thieu_bang_gia[]}`.
- JS gọi endpoint khi chọn/bỏ ô (debounce ~300 ms). Tiền dịch vụ tính phía client từ đơn giá sẵn có.
- **Thẻ tóm tắt cố định ở đáy:** các khung đã chọn · tổng giờ · tiền sân · tiền dịch vụ · **tổng tạm tính** · nút duy nhất **Giữ chỗ 15 phút →**.
- Nếu `thieu_bang_gia` khác rỗng: tô ô liên quan + khóa nút, thông báo "Khung giờ này sân chưa có giá, vui lòng chọn giờ khác" (thay vì để khách bấm rồi mới lỗi).
- Ghi rõ "Giá cuối cùng xác nhận khi giữ chỗ" vì khuyến mãi được áp dụng khi tạo đơn.

### 3.3 Trang chi tiết đơn của khách
- Stepper ở đầu + hộp **"Bước tiếp theo của bạn"**:
  - `GIU_CHO` còn hạn: đếm ngược (về 0 → tải lại trang) + nút cuộn tới mã VietQR.
  - `DA_XAC_NHAN`: mã **QR Check-in** (đã có `$qrCheckIn`, chỉ chuyển lên vị trí nổi bật) + ngày giờ & sân cần tới.
  - `DA_NHAN_SAN`: "Đang chơi — số tiền còn lại X đ thanh toán tại quầy" (nếu có).
  - `HOAN_THANH` chưa đánh giá: lời mời đánh giá.

**Test:** `tam-tinh` trả đúng giá so với đơn thật tạo ra; báo `thieu_bang_gia` khi bảng giá không phủ; endpoint chỉ cho người đã đăng nhập (theo đúng middleware của `/dat-san`); stepper đúng bước cho từng trạng thái, kể cả `GIU_CHO` quá hạn.

---

## 4. Giai đoạn 4 — Thiết lập cơ sở

- `co-so/show.blade.php`: thanh **Mức sẵn sàng** dùng `TrangThaiThietLapService`:
  1. Thông tin & giờ mở cửa — bắt buộc
  2. Ít nhất 1 sân `HOAT_DONG` — bắt buộc (nút `+ Thêm sân`)
  3. Mọi sân hoạt động đều có bảng giá — bắt buộc; liệt kê **từng sân thiếu** kèm nút `Thiết lập bảng giá →`
  4. Dịch vụ đi kèm — **khuyến nghị**, không chặn trạng thái "Sẵn sàng nhận đặt sân"
- Đủ 3 bước bắt buộc → thu gọn thành badge "Sẵn sàng nhận đặt sân".
- Rà breadcrumb cho đồng bộ ở `bang-gia/*`, `san/show` (đã có ở `san/index`).
- Về sau (ngoài phạm vi bản này): kiểm tra bảng giá **phủ đủ giờ mở cửa** theo từng loại ngày, không chỉ "có ít nhất một dòng" — có thể dùng lại `GiaDuKienService` quét từng khung 30 phút.

**Test:** cơ sở thiếu bảng giá ở 1 sân → hiện đúng tên sân thiếu; đủ 3 bước mà không có dịch vụ → vẫn là "Sẵn sàng".

---

## 5. Giai đoạn 5 — Đặt sân tại quầy

- Stepper 2 bước `① Chọn sân & giờ` → `② Thông tin khách & tạo đơn` (thu tiền tiếp ở trang chi tiết đơn — đúng luồng hiện tại).
- `GET /quan-tri/dat-san-quay/tim-khach?sdt=...`, nằm trong group `quyen:don.dat_quay`, thêm `throttle:30,1`:
  - Chỉ chạy khi SĐT hợp lệ (10 số); chỉ trả `ho_ten` + hạng thành viên — **không** trả email, địa chỉ, lịch sử.
  - Giao diện: điền sẵn Họ tên (vẫn sửa được), badge `Khách quen · Hạng …` hoặc `Khách mới — sẽ tạo hồ sơ khi lưu`.
- Không đổi `store()` — `KhachTaiQuayService::timHoacTao()` vẫn là nơi quyết định cuối cùng.
- Dùng chung khối tạm tính của GĐ3 cho lưới quầy (cùng endpoint logic, route quản trị riêng).

**Test:** đúng quyền `don.dat_quay` (người không có quyền → 403); SĐT không tồn tại → `khach_moi`; dữ liệu trả về không chứa trường thừa; throttle hoạt động.

---

## 6. Kiểm chứng chung

1. Mỗi giai đoạn là một commit/PR riêng; chạy `php artisan test` (hiện **232** test) xanh 100% trước khi sang giai đoạn sau.
2. `npm.cmd run build` thành công; kiểm tra thủ công trên trình duyệt với 4 tài khoản `ADMIN`, `OWNER`, `STAFF`, `CASHIER` và một khách hàng.
3. Kiểm tra mobile (thẻ tóm tắt cố định ở đáy không che lưới giờ / nút).
4. Đo số truy vấn của Dashboard và danh sách đơn (Debugbar / `DB::listen`) — không tăng quá vài truy vấn so với hiện tại.

## 7. Thứ tự ưu tiên nếu thiếu thời gian

GĐ1 → GĐ2 (dashboard + tab) → GĐ3.2 (tạm tính) → GĐ3.3 → GĐ2.3 → GĐ4 → GĐ5.

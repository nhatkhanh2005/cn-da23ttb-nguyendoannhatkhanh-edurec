# VL-PartTime — Website Hỗ Trợ Tìm Kiếm Việc Làm Part-Time Tại Vĩnh Long

---

## 1. Tính năng chính
1. **Tìm kiếm & Lọc thông minh đặc thù Tỉnh Vĩnh Long mới:**
   - Cập nhật theo **Nghị quyết 202/2025/QH15** & **Nghị quyết 1687/NQ-UBTVQH15** (hợp nhất Vĩnh Long + Bến Tre + Trà Vinh thành Tỉnh Vĩnh Long mới, mô hình 2 cấp bỏ cấp huyện).
   - Lọc theo 3 vùng địa lý (**Khu vực Vĩnh Long trung tâm, Khu vực Bến Tre, Khu vực Trà Vinh**) tới danh sách **Phường/Xã mới** (Phường Long Châu, Phước Hậu, Tân Hạnh, Tân Ngãi, Thanh Đức, An Hội, Trà Vinh...).
   - **Bản đồ tương tác (Leaflet + OpenStreetMap):** Nhà tuyển dụng ghim trực tiếp tọa độ nơi làm việc trên bản đồ khi đăng tin; sinh viên xem tất cả ghim việc làm trên bản đồ, định vị GPS tính khoảng cách gần nhất và mở chỉ đường Google Maps.
   - Lọc theo nhiều **Ca làm việc** cùng lúc (Ca sáng, Ca chiều, Ca tối, Ca khuya, Cuối tuần, Linh hoạt), ngày rảnh trong tuần (`T2`–`CN`), ngành nghề, mức lương và cơ sở đã xác thực.
2. **3 Phân hệ hoàn chỉnh:**
   - **Ứng viên (Sinh viên):** Tạo hồ sơ CV trực tuyến, upload CV PDF/DOCX, lưu việc làm, nộp đơn ứng tuyển, theo dõi phản hồi, báo cáo tin lừa đảo.
   - **Nhà tuyển dụng:** Cập nhật thông tin cơ sở & gửi yêu cầu xác thực MST/GPKD, đăng/sửa/đóng tin theo ca, xem CV và mời phỏng vấn sinh viên.
   - **Quản trị viên (Admin):** Thống kê theo khu vực Vĩnh Long, kiểm duyệt tin đăng (kèm quét từ khóa rủi ro tự động), xác thực nhà tuyển dụng, xử lý báo cáo vi phạm, quản lý từ điển chống lừa đảo và khóa/mở khóa tài khoản.

---

## 2. Hướng dẫn cài đặt và chạy trên XAMPP

### Bước 1: Đưa mã nguồn vào thư mục `htdocs` của XAMPP
Copy (hoặc tạo thư mục liên kết) toàn bộ thư mục dự án vào:
`D:\xampp\htdocs\vl-parttime`

### Bước 2: Khởi động Apache và MySQL
Mở **XAMPP Control Panel** và nhấn **Start** cho cả **Apache** và **MySQL**.

### Bước 3: Khởi tạo Cơ sở dữ liệu
Bạn có 2 cách:
- **Cách 1 (Tự động 1 click):** Mở trình duyệt truy cập `http://localhost/vl-parttime/install.php` và nhấn **Khởi tạo Cơ sở dữ liệu ngay**.
- **Cách 2 (Thủ công qua phpMyAdmin):** Mở `http://localhost/phpmyadmin`, chọn **Import** và nạp tệp `database/schema_and_seed.sql`.

### Bước 4: Truy cập Website
Mở trình duyệt và truy cập: `http://localhost/vl-parttime/`

---

## 3. Tài khoản dùng thử (Demo Accounts)
Mật khẩu mặc định cho tất cả tài khoản mẫu là: `password`.

| Vai trò | Email | Mô tả |
| :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin@vlparttime.vn` | Kiểm duyệt tin, xác thực NTD, xử lý báo cáo lừa đảo |
| **Nhà tuyển dụng (Đã xác thực)** | `tuyendung.river@vlparttime.vn` | The River Coffee & Tea Vĩnh Long |
| **Nhà tuyển dụng (Chờ xác thực)** | `english.achau@vlparttime.vn` | Trung tâm Ngoại ngữ & Tin học Á Châu VL |
| **Ứng viên (Sinh viên)** | `minhanh.sv@vlparttime.vn` | Sinh viên ĐH Sư phạm Kỹ thuật Vĩnh Long |

---

## 4. Tài liệu thiết kế đính kèm
- [Đặc tả yêu cầu & Khảo sát (SRS)](docs/requirements_and_survey.md)
- [Thiết kế hệ thống UML & ERD](docs/system_design.md)
- [Kịch bản kiểm thử hộp đen (Test Cases)](docs/test_cases.md)

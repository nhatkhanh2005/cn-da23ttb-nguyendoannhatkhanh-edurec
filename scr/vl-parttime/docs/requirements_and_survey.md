# BÁO CÁO KHẢO SÁT THỰC TRẠNG & ĐẶC TẢ YÊU CẦU HỆ THỐNG (SRS)

- **Đề tài:** Xây dựng website hỗ trợ tìm kiếm việc làm part-time trên địa bàn tỉnh Vĩnh Long

---

## 1. Khảo sát nhu cầu thực tế tại tỉnh Vĩnh Long
### 1.1. Nhu cầu của Sinh viên (ĐH/CĐ tại Vĩnh Long)
Sinh viên đang theo học tại các trường trên địa bàn tỉnh Vĩnh Long (ĐH Sư phạm Kỹ thuật Vĩnh Long, ĐH Xây dựng Miền Tây, Phân hiệu ĐH Kinh tế TP.HCM tại Vĩnh Long, CĐ Vĩnh Long...) có nhu cầu tìm việc làm thêm cao để trang trải sinh hoạt phí và tích lũy kỹ năng mềm. Tuy nhiên:
- Khó tìm công việc khớp đúng khung giờ trống giữa các buổi học (ca sáng, chiều, tối, cuối tuần).
- Khó lọc theo khu vực gần ký túc xá / nhà trọ (TP. Vĩnh Long, Long Hồ, Bình Minh...).
- Các hội nhóm mạng xã hội thường bị trôi bài, thiếu thông tin mức lương minh bạch và tiềm ẩn rủi ro lừa đảo (thu phí giữ chỗ, đặt cọc, đa cấp).

### 1.2. Nhu cầu của Cơ sở kinh doanh / Nhà tuyển dụng địa phương
Quán cà phê, trà sữa, nhà hàng, cửa hàng tiện lợi, trung tâm gia sư, kho vận tại Vĩnh Long thường xuyên cần tuyển lao động linh hoạt theo ca, nhưng gặp khó khăn khi tiếp cận đúng sinh viên rảnh đúng khung giờ cần tuyển.

---

## 2. Đặc tả Yêu cầu Chức năng (Functional Requirements)

### 2.1. Phân hệ Khách & Tìm kiếm thông minh
- **FR-01:** Xem danh sách việc làm part-time đã được kiểm duyệt trên địa bàn tỉnh Vĩnh Long.
- **FR-02:** Lọc thông minh đa tiêu chí: Từ khóa, Khu vực thuộc Tỉnh Vĩnh Long mới (hợp nhất Vĩnh Long, Bến Tre, Trà Vinh — mô hình chính quyền 2 cấp bỏ cấp huyện), Phường/Xã mới (tải động theo NQ 1687/NQ-UBTVQH15), Ngành nghề, Ca làm việc (nhiều ca đồng thời), Ngày làm trong tuần (`T2`–`CN`), Mức lương tối thiểu, Cơ sở đã xác thực uy tín.
- **FR-03:** Xem chi tiết tin tuyển dụng, ca làm, địa chỉ cụ thể, thông tin cơ sở và huy hiệu xác thực.

### 2.2. Phân hệ Xác thực & Phân quyền
- **FR-04:** Đăng ký tài khoản với lựa chọn vai trò **Ứng viên (Sinh viên)** hoặc **Nhà tuyển dụng**.
- **FR-05:** Đăng nhập dùng chung cho cả 3 vai trò (**Ứng viên**, **Nhà tuyển dụng**, **Quản trị viên**) và tự động điều hướng về bảng điều khiển tương ứng.
- **FR-06:** Chặn đăng nhập đối với tài khoản bị khóa (`is_active = 0`), bảo vệ CSRF và mã hóa mật khẩu bằng `bcrypt`.

### 2.3. Phân hệ Ứng viên (Sinh viên)
- **FR-07:** Tạo và cập nhật Hồ sơ CV sinh viên trực tuyến (Trường, Chuyên ngành, Năm học, Khu vực ở Vĩnh Long, Kỹ năng, Kinh nghiệm, Ngày/Ca rảnh) và tải lên tệp CV (`PDF/DOC/DOCX`).
- **FR-08:** Lưu tin tuyển dụng yêu thích (`saved_jobs`) và bỏ lưu.
- **FR-09:** Nộp hồ sơ ứng tuyển kèm lời nhắn giới thiệu và tệp CV; theo dõi trạng thái (`Chờ xem`, `Đã xem`, `Mời phỏng vấn`, `Đã trúng tuyển`, `Chưa phù hợp`) và phản hồi từ Nhà tuyển dụng.
- **FR-10:** Gửi báo cáo tin đăng nghi ngờ lừa đảo / thu phí đặt cọc cho Quản trị viên.

### 2.4. Phân hệ Nhà tuyển dụng
- **FR-11:** Cập nhật hồ sơ cơ sở kinh doanh, nhập MST/GPKD và gửi yêu cầu xác thực uy tín lên Quản trị viên.
- **FR-12:** Đăng tin, chỉnh sửa và đóng/mở tin tuyển dụng theo ca làm và địa bàn Vĩnh Long. Hệ thống tự động quét từ khóa rủi ro lừa đảo và đưa tin vào trạng thái chờ duyệt.
- **FR-13:** Xem danh sách ứng viên đã nộp, xem CV trực tuyến/tải file CV, cập nhật trạng thái và gửi lịch hẹn phỏng vấn.

### 2.5. Phân hệ Quản trị viên (Admin)
- **FR-14:** Bảng điều khiển thống kê toàn hệ thống (ứng viên, nhà tuyển dụng, tin theo khu vực Vĩnh Long và ngành nghề).
- **FR-15:** Kiểm duyệt tin tuyển dụng (`Duyệt` / `Từ chối` kèm lý do), lọc nhanh tin có cờ cảnh báo từ khóa lừa đảo (`fraud_flag = 1`).
- **FR-16:** Xác thực tài khoản Nhà tuyển dụng (`Đã xác thực uy tín` / `Từ chối`).
- **FR-17:** Xử lý báo cáo vi phạm từ sinh viên (gỡ tin vi phạm / bỏ qua) và quản lý từ điển từ khóa cảnh báo lừa đảo (`fraud_keywords`).
- **FR-18:** Quản lý tài khoản người dùng (Khóa / Mở khóa tài khoản vi phạm).

---

## 3. Đặc tả Yêu cầu Phi chức năng (Non-Functional Requirements)
- **NFR-01 (Bảo mật):** Sử dụng PDO Prepared Statements chống SQL Injection; `htmlspecialchars` chống XSS; CSRF token cho mọi biểu mẫu POST; `password_hash` (bcrypt); chặn thực thi PHP trong thư mục `uploads/`.
- **NFR-02 (Hiệu năng & Tương thích):** Chạy ổn định trên XAMPP (Apache + PHP 8+ + MySQL/MariaDB), hỗ trợ Unicode `utf8mb4` đầy đủ cho tiếng Việt.
- **NFR-03 (Giao diện Responsive):** Hiển thị tốt trên cả máy tính, máy tính bảng và điện thoại di động.

# KỊCH BẢN KIỂM THỬ HỘP ĐEN (BLACK-BOX TEST CASES)

- **Hệ thống:** VL-PartTime Vĩnh Long
- **Phương pháp:** Kiểm thử hộp đen (Black-box Testing) theo từng phân hệ chức năng

| Mã TC | Phân hệ | Kịch bản kiểm thử | Dữ liệu đầu vào | Kết quả mong đợi |
| :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Đăng ký | Đăng ký tài khoản Ứng viên hợp lệ | Họ tên, Email chưa tồn tại, SĐT, Pass >= 6 ký tự, Role = `candidate` | Tạo dòng trong `users` + `candidate_profiles`, tự động đăng nhập và chuyển về `candidate/profile.php`. |
| **TC-02** | Đăng ký | Đăng ký trùng Email đã tồn tại | Email `admin@vlparttime.vn` | Từ chối tạo mới, hiển thị thông báo lỗi email đã tồn tại. |
| **TC-03** | Đăng nhập | Đăng nhập tài khoản Admin | `admin@vlparttime.vn` / `password` | Xác thực `password_verify` thành công, chuyển về `admin/dashboard.php`. |
| **TC-04** | Đăng nhập | Đăng nhập sai mật khẩu | `admin@vlparttime.vn` / `sai123` | Từ chối đăng nhập, hiển thị thông báo sai email hoặc mật khẩu. |
| **TC-05** | Phân quyền | Ứng viên cố truy cập trang Admin | Truy cập `/admin/jobs.php` khi đang đăng nhập role `candidate` | Chặn truy cập, flash warning và điều hướng về `candidate/dashboard.php`. |
| **TC-06** | Tìm kiếm & Lọc | Lọc việc theo Khu vực Vĩnh Long mới + Ca tối | `district_id = 1` (Khu vực Vĩnh Long trung tâm), `shift_ids = [3]` (Ca tối) | Trả về đúng các tin đã duyệt thuộc Khu vực Vĩnh Long trung tâm có Ca tối. |
| **TC-07** | AJAX Phường/Xã | Chọn Khu vực Bến Tre thuộc Tỉnh Vĩnh Long mới | Chọn `Khu vực Bến Tre (Vĩnh Long mới)` | Gọi `api/wards.php?district_id=2` và cập nhật dropdown Phường/Xã mới tương ứng (`Phường An Hội`, `Phường Bến Tre`, `Xã Chợ Lách`...). |
| **TC-08** | Ứng viên (CV) | Cập nhật CV & upload file PDF hợp lệ | File `cv_sv.pdf` (< 5MB), Trường ĐH SPKT Vĩnh Long | Lưu file vào `uploads/cvs/` và lưu thông tin CV vào `candidate_profiles`. |
| **TC-09** | Ứng viên (CV) | Upload file sai định dạng (`.php`/`.exe`) | File `shell.php` | Từ chối upload, thông báo chỉ chấp nhận PDF/DOC/DOCX. |
| **TC-10** | Ứng tuyển | Nộp hồ sơ vào tin đang mở | Lời nhắn + chọn CV | Lưu vào `applications` với `status = 'pending'`; nếu nộp lần 2 vào cùng tin thì báo đã ứng tuyển. |
| **TC-11** | Nhà tuyển dụng | Đăng tin chứa từ khóa lừa đảo | Mô tả chứa `"đặt cọc"`, `"đóng phí"` | Tin lưu ở trạng thái `pending` và tự động gắn `fraud_flag = 1`, `fraud_keywords_matched = 'đặt cọc, đóng phí'`. |
| **TC-12** | Nhà tuyển dụng | Cập nhật trạng thái ứng viên | Đổi sang `Mời phỏng vấn` + ghi chú lịch hẹn | Cập nhật `applications` và hiển thị ngay trên trang `candidate/applications.php` của sinh viên. |
| **TC-13** | Quản trị viên | Kiểm duyệt tin đăng từ chối tin lừa đảo | Chọn `Từ chối tin` + nhập lý do cho tin `#8` | Tin chuyển sang `rejected`, không hiển thị trên trang tìm kiếm công khai. |
| **TC-14** | Quản trị viên | Xác thực tài khoản Nhà tuyển dụng | Nhấn `Cấp xác thực uy tín` cho NTD `#4` | `verification_status = 'verified'`, các tin của NTD hiển thị huy hiệu `Đã xác thực`. |
| **TC-15** | Quản trị viên | Khóa tài khoản vi phạm | Nhấn `Khóa TK` ở `admin/users.php` | `is_active = 0`; tài khoản đó không thể đăng nhập và bị đăng xuất nếu còn session. |
| **TC-16** | Bản đồ NTD | Ghim vị trí nơi làm việc khi đăng tin | Chọn điểm trên bản đồ Leaflet hoặc bấm "Tìm địa chỉ trên bản đồ" | Điền `latitude`, `longitude` hợp lệ và lưu vào bảng `jobs`. |
| **TC-17** | Bản đồ Ứng viên | Xem bản đồ việc làm & chỉ đường tới nơi làm việc | Mở `jobs.php` hoặc `job-detail.php?id=1`, bấm "Tìm việc gần tôi (GPS)" / "Chỉ đường Google Maps" | Hiển thị ghim việc làm, tính khoảng cách đường chim bay (km) và mở dẫn đường Google Maps tới tọa độ đã ghim. |

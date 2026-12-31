# Hướng dẫn cài đặt VL-PartTime

## Yêu cầu

- XAMPP (Apache, PHP 8 trở lên, MySQL/MariaDB)
- Trình duyệt web; cần Internet để hiển thị bản đồ

## Các bước

1. Tải repository về (**Code → Download ZIP**) rồi giải nén.
2. Chép toàn bộ nội dung thư mục `scr/` vào `C:\xampp\htdocs\vieclam\`.
3. Mở XAMPP Control Panel, bấm **Start** cho Apache và MySQL.
4. Kiểm tra thông tin kết nối CSDL trong thư mục `config/` (máy chủ, tên CSDL `vl_parttime`, tài khoản, mật khẩu).
5. Khởi tạo CSDL bằng một trong hai cách:
   - Mở `http://localhost/vieclam/install.php`.
   - Hoặc vào `http://localhost/phpmyadmin`, tạo CSDL `vl_parttime` (utf8mb4), chọn **Import** và nạp `database/schema_and_seed.sql`.
6. Nạp thêm dữ liệu thử: import `database/import_parttime_2025_2026.sql`.
7. Mở `http://localhost/vieclam/`.

## Dữ liệu thử

| Tệp | Nội dung |
|---|---|
| `schema_and_seed.sql` | Cấu trúc bảng, danh mục (3 khu vực, 100 phường/xã, 7 ngành nghề, 6 ca, 10 từ khóa rủi ro), tài khoản dùng thử |
| `import_parttime_2025_2026.sql` | Tin bán thời gian lọc từ bộ dữ liệu công khai |

## Kiểm tra

Trong thư mục dự án, chạy:

    C:\xampp\php\php.exe tests\verify_app.php

## Lưu ý

Trước khi đưa lên hosting: đổi mật khẩu các tài khoản mẫu, xóa hoặc khóa `install.php`, bật HTTPS.

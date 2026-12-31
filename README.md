# EduRec AI – Hệ thống gợi ý khóa học/tài liệu học tập cá nhân hóa

Đồ án chuyên ngành – Khoa Công nghệ thông tin, Trường Kỹ thuật và Công nghệ (2026).

| Thông tin | Nội dung |
|---|---|
| Sinh viên | Nguyễn Đoàn Nhật Khánh |
| MSSV / Lớp | 110123238 / DA23TTB |
| GVHD | Phan Thị Phương Nam |
| Email | nguyendoannhatkhanh03112005@gmail.com |
| Điện thoại | 0335902603 |

## Giới thiệu
Hệ thống gợi ý học liệu có độ khó sát với năng lực người học và sắp thành lộ trình 3 bước.

## Chức năng chính
- Đăng ký, đăng nhập, khảo sát đầu vào
- Gợi ý theo HYBRID, SVD hoặc NCF
- Lưu, đánh dấu hoàn thành học liệu
- Kiểm tra ngắn và cập nhật trình độ

## Công nghệ
- Python: NumPy, pandas, scikit-learn, PyTorch, SQLAlchemy, PyMySQL
- Web: PHP (PDO), MySQL

## Cấu trúc thư mục
```
setup/            tệp cài đặt, dữ liệu thử
src/data/         dữ liệu
src/python/       tiền xử lý, huấn luyện
src/web/          ứng dụng web PHP
progress-report/  báo cáo tiến độ hằng tuần
thesis/           doc, pdf, html, abs (slide), refs
soft/             phần mềm liên quan
```

## Cài đặt và chạy
1. Cài Python, PHP và MySQL (phiên bản: [điền]).
2. Cài thư viện: `pip install numpy pandas scikit-learn torch sqlalchemy pymysql openpyxl`
3. Tạo cơ sở dữ liệu `learning_rec_system` (MySQL tại 127.0.0.1:3306), nhập tệp [điền tên tệp .sql].
4. Chạy các script trong `src/python/` theo thứ tự từ 01 đến 06 (`update_books_link.py` bổ sung liên kết sách).
5. Chạy web: `php -S localhost:8000 -t src/web`, mở http://localhost:8000

## Kết quả (RMSE, càng thấp càng tốt)
| Mô hình | OULAD | Dữ liệu web (mô phỏng) |
|---|---|---|
| CF | 0,8445 | 1,0986 |
| SVD | 0,8123 | 0,9635 |
| NCF | 0,8232 | 1,1629 |

## Dữ liệu
OULAD, Coursera, Udemy, dữ liệu sách và Open Library (xem nguồn trong báo cáo).

## Hạn chế
Dữ liệu web là dữ liệu mô phỏng; chưa đo tác động lên kết quả học tập thực tế.

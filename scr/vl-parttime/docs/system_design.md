# TÀI LIỆU PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG (UML & ERD)

- **Hệ thống:** Website hỗ trợ tìm kiếm việc làm Part-Time tại tỉnh Vĩnh Long (`VL-PartTime`)
- **Kiến trúc:** PHP 8+ (Monolithic Modular Architecture) + MySQL/MariaDB (PDO) + HTML5/CSS3/Vanilla JS

---

## 1. Sơ đồ Use Case Tổng quát

```mermaid
flowchart LR
    Guest([Khách vãng lai])
    Cand([Ứng viên / Sinh viên])
    Emp([Nhà tuyển dụng])
    Admin([Quản trị viên])

    subgraph VL_PartTime["Hệ thống VL-PartTime Vĩnh Long"]
        UC1["Tìm kiếm & Lọc việc theo Ca/Khu vực Vĩnh Long"]
        UC2["Xem chi tiết việc làm"]
        UC3["Đăng ký / Đăng nhập / Đăng xuất"]
        UC4["Quản lý Hồ sơ CV & Upload CV"]
        UC5["Nộp hồ sơ ứng tuyển & Theo dõi trạng thái"]
        UC6["Lưu việc làm & Báo cáo lừa đảo"]
        UC7["Quản lý Hồ sơ cơ sở & Gửi xác thực"]
        UC8["Đăng / Sửa / Đóng tin tuyển dụng"]
        UC9["Duyệt hồ sơ ứng viên & Hẹn phỏng vấn"]
        UC10["Kiểm duyệt tin đăng & Cảnh báo từ khóa"]
        UC11["Xác thực tài khoản Nhà tuyển dụng"]
        UC12["Xử lý báo cáo vi phạm & Khóa tài khoản"]
    end

    Guest --> UC1
    Guest --> UC2
    Guest --> UC3

    Cand --> UC1
    Cand --> UC2
    Cand --> UC3
    Cand --> UC4
    Cand --> UC5
    Cand --> UC6

    Emp --> UC3
    Emp --> UC7
    Emp --> UC8
    Emp --> UC9

    Admin --> UC3
    Admin --> UC10
    Admin --> UC11
    Admin --> UC12
```

---

## 2. Sơ đồ Tuần tự (Sequence Diagram)

### 2.1. Quy trình Đăng tin tuyển dụng & Kiểm duyệt chống lừa đảo

```mermaid
sequenceDiagram
    actor NTD as Nhà tuyển dụng
    participant UI as post-job.php
    participant Fraud as scan_fraud_keywords()
    participant DB as MySQL (vl_parttime)
    actor Admin as Quản trị viên

    NTD->>UI: Nhập tiêu đề, ca làm, địa bàn Vĩnh Long, mô tả, lương
    UI->>Fraud: Quét nội dung với bảng fraud_keywords
    Fraud-->>UI: Trả về fraud_flag (0/1) & từ khóa khớp
    UI->>DB: INSERT jobs (status = 'pending', fraud_flag) + job_shifts
    DB-->>UI: Lưu thành công
    UI-->>NTD: Thông báo tin đang chờ kiểm duyệt

    Admin->>DB: Truy vấn danh sách tin pending / flagged
    DB-->>Admin: Hiển thị tin & cảnh báo từ khóa (nếu có)
    alt Tin hợp lệ
        Admin->>DB: UPDATE jobs SET status = 'approved'
    else Tin có dấu hiệu lừa đảo / thu phí
        Admin->>DB: UPDATE jobs SET status = 'rejected', moderation_note
    end
```

### 2.2. Quy trình Ứng tuyển & Duyệt hồ sơ

```mermaid
sequenceDiagram
    actor SV as Sinh viên (Ứng viên)
    participant Detail as job-detail.php
    participant DB as MySQL (vl_parttime)
    actor NTD as Nhà tuyển dụng

    SV->>Detail: Chọn CV (hồ sơ hoặc upload mới) + Lời nhắn
    Detail->>DB: Kiểm tra trùng (job_id, candidate_id)
    Detail->>DB: INSERT applications (status = 'pending')
    DB-->>SV: Chuyển trang theo dõi ứng tuyển

    NTD->>DB: Xem danh sách ứng viên & CV
    NTD->>DB: UPDATE applications SET status = 'interview', employer_note
    SV->>DB: Xem trạng thái mới & lịch hẹn phỏng vấn
```

---

## 3. Sơ đồ Lớp (Class / Module Diagram)

```mermaid
classDiagram
    class User {
        +int id
        +string full_name
        +string email
        +string phone
        +string password_hash
        +enum role
        +bool is_active
    }
    class CandidateProfile {
        +int user_id
        +string school_name
        +string major
        +string academic_year
        +string available_days
        +string available_shift_ids
        +string cv_file_path
    }
    class EmployerProfile {
        +int user_id
        +string company_name
        +string tax_or_license_code
        +enum verification_status
        +int verified_by
    }
    class Job {
        +int id
        +int employer_id
        +int district_id
        +int ward_id
        +string title
        +decimal latitude
        +decimal longitude
        +int salary_min
        +int salary_max
        +enum status
        +bool fraud_flag
    }
    class Shift {
        +int id
        +string code
        +string name
        +string time_range
    }
    class Application {
        +int id
        +int job_id
        +int candidate_id
        +enum status
        +string employer_note
    }
    class JobReport {
        +int id
        +int job_id
        +int reporter_id
        +string reason
        +enum status
    }

    User "1" --> "0..1" CandidateProfile
    User "1" --> "0..1" EmployerProfile
    User "1" --> "*" Job : posts
    Job "*" --> "*" Shift : job_shifts
    Job "1" --> "*" Application
    User "1" --> "*" Application : applies
    Job "1" --> "*" JobReport
```

---

## 4. Sơ đồ Thực thể Kết hợp (ERD — 13 Bảng chuẩn hóa)

```mermaid
erDiagram
    users ||--o| candidate_profiles : "has"
    users ||--o| employer_profiles : "has"
    users ||--o{ jobs : "posts"
    users ||--o{ applications : "submits"
    users ||--o{ saved_jobs : "bookmarks"
    users ||--o{ job_reports : "reports"
    districts ||--o{ wards : "contains"
    districts ||--o{ jobs : "locates"
    wards ||--o{ jobs : "locates"
    categories ||--o{ jobs : "classifies"
    jobs ||--o{ job_shifts : "schedules"
    shifts ||--o{ job_shifts : "assigned_to"
    jobs ||--o{ applications : "receives"
    jobs ||--o{ saved_jobs : "saved_in"
    jobs ||--o{ job_reports : "reported_in"
```

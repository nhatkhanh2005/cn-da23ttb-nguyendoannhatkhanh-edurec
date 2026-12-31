<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'An toàn chống lừa đảo & Thông tin đề tài';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Cơ chế An toàn Chống lừa đảo &amp; Giới thiệu Đề tài</h1>
        <p>Minh bạch hóa quy trình tuyển dụng bán thời gian cho sinh viên các trường ĐH/CĐ tại tỉnh Vĩnh Long.</p>
    </div>
</div>

<div class="container">
    <div class="grid-2 mb-4">
        <div class="card">
            <h2 style="margin-top:0; font-size:1.25rem;">3 Lớp bảo vệ Sinh viên tìm việc</h2>
            <ol style="padding-left: 18px; color: var(--text-muted);">
                <li class="mb-2">
                    <strong>Xác thực Nhà tuyển dụng địa phương:</strong> Cơ sở kinh doanh tại Vĩnh Long cung cấp Mã số thuế / Giấy phép kinh doanh để Admin kiểm tra và cấp huy hiệu <em>"Đã xác thực uy tín"</em>.
                </li>
                <li class="mb-2">
                    <strong>Quét từ khóa lừa đảo tự động:</strong> Khi nhà tuyển dụng đăng tin, hệ thống tự động đối chiếu với từ điển rủi ro (đặt cọc, đóng phí, việc nhẹ lương cao, chuyển khoản trước, đa cấp...) và gắn cờ cảnh báo cho Quản trị viên.
                </li>
                <li>
                    <strong>Kiểm duyệt trước khi hiển thị &amp; Báo cáo cộng đồng:</strong> Mọi tin mới đều vào trạng thái <em>Chờ kiểm duyệt</em>. Sinh viên có thể báo cáo trực tiếp tin nghi vấn để Admin gỡ bỏ và khóa tài khoản vi phạm.
                </li>
            </ol>
        </div>

        <div class="card">
            <h2 style="margin-top:0; font-size:1.25rem;">Thông tin Đề tài</h2>
            <table class="data-table">
                <tbody>
                    <tr><th>Tên đề tài</th><td><?= e(PROJECT_INFO['title']) ?></td></tr>
                    <tr><th>Công nghệ triển khai</th><td>PHP 8+ (PDO), MySQL/MariaDB (XAMPP), HTML5/CSS3/JS Responsive</td></tr>
                    <tr><th>Địa bàn hành chính</th><td>Tỉnh Vĩnh Long mới (hợp nhất Vĩnh Long, Bến Tre, Trà Vinh — mô hình 2 cấp, 124 đơn vị cấp xã theo NQ 1687/NQ-UBTVQH15)</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

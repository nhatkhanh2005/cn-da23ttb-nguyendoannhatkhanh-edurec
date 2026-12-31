<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$keywords = db()->query('SELECT keyword, severity FROM fraud_keywords ORDER BY severity DESC, id ASC')->fetchAll();

$pageTitle = 'Cẩm nang tìm việc an toàn';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Cẩm nang tìm việc part-time an toàn</h1>
        <p>Kinh nghiệm ứng tuyển, nhận biết dấu hiệu lừa đảo và bảo vệ bản thân khi đi làm thêm tại Vĩnh Long.</p>
    </div>
</div>

<div class="container">
    <div class="grid-2 mb-4">
        <div class="card">
            <h2 style="margin-top:0; font-size:1.2rem; color:var(--danger);">Dấu hiệu lừa đảo cần tránh</h2>
            <ul style="padding-left:18px; color:var(--text-muted); margin-bottom:0;">
                <li class="mb-2"><strong>Yêu cầu đặt cọc / đóng phí:</strong> Tuyệt đối không chuyển tiền giữ chỗ, phí hồ sơ, phí đồng phục trước khi đi làm.</li>
                <li class="mb-2"><strong>Giữ giấy tờ gốc:</strong> Không giao CMND/CCCD, bằng lái hoặc thẻ sinh viên bản gốc cho nơi tuyển dụng.</li>
                <li class="mb-2"><strong>Việc nhẹ lương cao bất thường:</strong> Cảnh giác tin nhập liệu, duyệt đơn online hứa hoa hồng quá cao.</li>
                <li><strong>Địa chỉ mập mờ:</strong> Nên ưu tiên cơ sở có địa chỉ rõ ràng và có huy hiệu <span class="badge badge-success">Đã xác thực uy tín</span>.</li>
            </ul>
        </div>

        <div class="card">
            <h2 style="margin-top:0; font-size:1.2rem; color:var(--primary-dark);">Từ khóa hệ thống tự động cảnh báo</h2>
            <p class="text-small text-muted">
                Mọi tin tuyển dụng và bình luận chứa các cụm từ dưới đây (kể cả không dấu hoặc chen dấu câu) sẽ được gắn cờ để Quản trị viên kiểm tra.
            </p>
            <div style="display:flex; flex-wrap:wrap; gap:8px;">
                <?php foreach ($keywords as $kw): ?>
                    <span class="badge <?= $kw['severity'] === 'high' ? 'badge-danger' : 'badge-warning' ?>">
                        <?= e($kw['keyword']) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="grid-2 mb-4">
        <div class="card">
            <h2 style="margin-top:0; font-size:1.2rem;">Mẹo chuẩn bị hồ sơ &amp; phỏng vấn</h2>
            <ol style="padding-left:18px; color:var(--text-muted); margin-bottom:0;">
                <li class="mb-2">Cập nhật rõ <strong>trường học, chuyên ngành và các ca rảnh</strong> trong mục Hồ sơ CV để nhà tuyển dụng dễ xếp ca.</li>
                <li class="mb-2">Thỏa thuận minh bạch mức lương theo giờ/ca, phụ cấp, ngày trả lương và quy định đổi ca mùa thi trước khi nhận việc.</li>
                <li class="mb-2">Đi phỏng vấn ban ngày tại địa điểm công khai; báo trước cho bạn bè hoặc người thân biết địa chỉ quán.</li>
                <li>Nếu phát hiện bất thường, hãy bấm <strong>Gửi báo cáo cho Admin</strong> ngay tại trang chi tiết tin tuyển dụng.</li>
            </ol>
        </div>

        <div class="card">
            <h2 style="margin-top:0; font-size:1.2rem;">Bắt đầu ngay trên VL-PartTime</h2>
            <p class="text-small text-muted">
                Chọn đúng vai trò của bạn để tìm việc phù hợp hoặc đăng tin tuyển dụng sinh viên tại Vĩnh Long.
            </p>
            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
                <a href="<?= e(url('jobs.php')) ?>" class="btn btn-primary">Tìm việc ngay</a>
                <a href="<?= e(url('employers.php')) ?>" class="btn btn-outline">Xem nhà tuyển dụng</a>
                <a href="<?= e(url('register.php')) ?>" class="btn btn-accent">Tạo hồ sơ CV</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

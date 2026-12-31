<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['admin']);
$pdo = db();

$stats = [
    'candidates' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'candidate'")->fetchColumn(),
    'employers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employer'")->fetchColumn(),
    'pending_jobs' => (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'pending'")->fetchColumn(),
    'flagged_jobs' => (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE fraud_flag = 1 AND status IN ('pending','approved')")->fetchColumn(),
    'approved_jobs' => (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'approved'")->fetchColumn(),
    'pending_verif' => (int)$pdo->query("SELECT COUNT(*) FROM employer_profiles WHERE verification_status = 'pending'")->fetchColumn(),
    'open_reports' => (int)$pdo->query("SELECT COUNT(*) FROM job_reports WHERE status = 'open'")->fetchColumn(),
    'total_apps' => (int)$pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn(),
];

$byDistrict = $pdo->query("
    SELECT d.name,
           COUNT(j.id) AS total_jobs,
           SUM(j.status = 'approved') AS approved_jobs,
           SUM(j.status = 'pending') AS pending_jobs
    FROM districts d
    LEFT JOIN jobs j ON j.district_id = d.id
    GROUP BY d.id
    ORDER BY total_jobs DESC, d.id ASC
")->fetchAll();

$byCategory = $pdo->query("
    SELECT c.name, COUNT(j.id) AS total_jobs
    FROM categories c
    LEFT JOIN jobs j ON j.category_id = c.id
    GROUP BY c.id
    ORDER BY total_jobs DESC
")->fetchAll();

$pageTitle = 'Bảng điều khiển Quản trị viên';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Bảng điều khiển Quản trị viên (Admin)</h1>
        <p>Giám sát kiểm duyệt bài đăng, xác thực Nhà tuyển dụng và phòng chống lừa đảo trên địa bàn Vĩnh Long.</p>
    </div>
</div>

<div class="container">
    <div class="grid-4 mb-4">
        <div class="stat-card">
            <div class="stat-label">Tin chờ kiểm duyệt</div>
            <div class="stat-value" style="color: var(--accent);"><?= $stats['pending_jobs'] ?></div>
            <div class="stat-sub"><a href="<?= e(url('admin/jobs.php?filter=pending')) ?>">Kiểm duyệt ngay &rarr;</a></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Tin có cờ từ khóa rủi ro</div>
            <div class="stat-value" style="color: var(--danger);"><?= $stats['flagged_jobs'] ?></div>
            <div class="stat-sub"><a href="<?= e(url('admin/jobs.php?filter=flagged')) ?>">Kiểm tra cảnh báo &rarr;</a></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">NTD chờ xác thực</div>
            <div class="stat-value" style="color: var(--info);"><?= $stats['pending_verif'] ?></div>
            <div class="stat-sub"><a href="<?= e(url('admin/employers.php')) ?>">Xác thực hồ sơ &rarr;</a></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Báo cáo lừa đảo đang mở</div>
            <div class="stat-value" style="color: var(--danger);"><?= $stats['open_reports'] ?></div>
            <div class="stat-sub"><a href="<?= e(url('admin/reports.php')) ?>">Xử lý báo cáo &rarr;</a></div>
        </div>
    </div>

    <div class="grid-4 mb-4">
        <div class="stat-card">
            <div class="stat-label">Ứng viên (Sinh viên)</div>
            <div class="stat-value"><?= $stats['candidates'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Nhà tuyển dụng</div>
            <div class="stat-value"><?= $stats['employers'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Tin đang hiển thị</div>
            <div class="stat-value" style="color: var(--success);"><?= $stats['approved_jobs'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Lượt nộp hồ sơ</div>
            <div class="stat-value"><?= $stats['total_apps'] ?></div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3 style="margin-top:0;">Phân bố tin tuyển dụng theo khu vực Vĩnh Long</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Đơn vị hành chính</th>
                            <th>Đang hiển thị</th>
                            <th>Chờ duyệt</th>
                            <th>Tổng tin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($byDistrict as $row): ?>
                            <tr>
                                <td><strong><?= e($row['name']) ?></strong></td>
                                <td><?= (int)($row['approved_jobs'] ?? 0) ?></td>
                                <td><?= (int)($row['pending_jobs'] ?? 0) ?></td>
                                <td><?= (int)($row['total_jobs'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h3 style="margin-top:0;">Phân bố theo ngành nghề Part-Time</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ngành nghề</th>
                            <th>Số tin tuyển dụng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($byCategory as $cat): ?>
                            <tr>
                                <td><?= e($cat['name']) ?></td>
                                <td><strong><?= (int)$cat['total_jobs'] ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

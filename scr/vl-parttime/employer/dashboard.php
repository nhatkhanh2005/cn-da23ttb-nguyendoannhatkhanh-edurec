<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['employer']);
$pdo = db();

$empStmt = $pdo->prepare('SELECT ep.*, d.name AS district_name FROM employer_profiles ep LEFT JOIN districts d ON d.id = ep.district_id WHERE ep.user_id = ? LIMIT 1');
$empStmt->execute([(int)$user['id']]);
$employer = $empStmt->fetch();

if (!$employer) {
    $pdo->prepare('INSERT INTO employer_profiles (user_id, company_name) VALUES (?, ?)')->execute([(int)$user['id'], $user['full_name']]);
    $empStmt->execute([(int)$user['id']]);
    $employer = $empStmt->fetch();
}

$jobStatsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_jobs,
        SUM(status = 'approved') AS approved_jobs,
        SUM(status = 'pending') AS pending_jobs,
        COALESCE(SUM(views_count), 0) AS total_views
    FROM jobs WHERE employer_id = ?
");
$jobStatsStmt->execute([(int)$user['id']]);
$jobStats = $jobStatsStmt->fetch();

$appCountStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_apps,
        SUM(a.status = 'pending') AS new_apps
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    WHERE j.employer_id = ?
");
$appCountStmt->execute([(int)$user['id']]);
$appStats = $appCountStmt->fetch();

// Các ứng viên mới nộp gần đây
$recentAppsStmt = $pdo->prepare("
    SELECT a.*, j.title AS job_title, u.full_name AS candidate_name, u.phone AS candidate_phone
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    INNER JOIN users u ON u.id = a.candidate_id
    WHERE j.employer_id = ?
    ORDER BY a.created_at DESC
    LIMIT 5
");
$recentAppsStmt->execute([(int)$user['id']]);
$recentApps = $recentAppsStmt->fetchAll();

$verifBadge = verification_badge($employer['verification_status'] ?? 'unverified');

$pageTitle = 'Tổng quan Nhà tuyển dụng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <div class="mb-1">
                <span class="badge <?= e($verifBadge['class']) ?>"><?= e($verifBadge['label']) ?></span>
            </div>
            <h1><?= e($employer['company_name']) ?></h1>
            <p>Quản lý tin tuyển dụng part-time và hồ sơ ứng viên sinh viên tại Vĩnh Long.</p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="<?= e(url('employer/profile.php')) ?>" class="btn btn-outline">Hồ sơ &amp; Xác thực</a>
            <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-primary">+ Đăng tin tuyển dụng</a>
        </div>
    </div>
</div>

<div class="container">
    <?php if (($employer['verification_status'] ?? 'unverified') === 'unverified'): ?>
        <div class="alert alert-warning mb-3">
            <span>Cơ sở của bạn chưa gửi xác thực. Hãy cập nhật Mã số thuế / Giấy phép kinh doanh tại mục <a href="<?= e(url('employer/profile.php')) ?>"><strong>Cơ sở &amp; Xác thực</strong></a> để nhận huy hiệu uy tín.</span>
        </div>
    <?php endif; ?>

    <div class="grid-4 mb-4">
        <div class="stat-card">
            <div class="stat-label">Tin đang hiển thị</div>
            <div class="stat-value"><?= (int)($jobStats['approved_jobs'] ?? 0) ?></div>
            <div class="stat-sub">Tổng <?= (int)($jobStats['total_jobs'] ?? 0) ?> tin đã tạo</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Tin chờ Admin duyệt</div>
            <div class="stat-value" style="color: var(--accent);"><?= (int)($jobStats['pending_jobs'] ?? 0) ?></div>
            <div class="stat-sub"><a href="<?= e(url('employer/jobs.php')) ?>">Quản lý tin đăng &rarr;</a></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Ứng viên mới chờ xem</div>
            <div class="stat-value" style="color: var(--info);"><?= (int)($appStats['new_apps'] ?? 0) ?></div>
            <div class="stat-sub">Tổng <?= (int)($appStats['total_apps'] ?? 0) ?> hồ sơ đã nộp</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Tổng lượt xem tin</div>
            <div class="stat-value"><?= (int)($jobStats['total_views'] ?? 0) ?></div>
            <div class="stat-sub">Tiếp cận sinh viên Vĩnh Long</div>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <div>
                <h2>Hồ sơ ứng viên mới nộp gần đây</h2>
                <p>Xem nhanh và phản hồi sớm cho sinh viên</p>
            </div>
            <a href="<?= e(url('employer/applicants.php')) ?>" class="btn btn-outline btn-sm">Xem tất cả ứng viên</a>
        </div>

        <?php if (empty($recentApps)): ?>
            <p class="text-muted">Chưa có ứng viên nào nộp hồ sơ vào các tin của bạn.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ứng viên</th>
                            <th>Vị trí ứng tuyển</th>
                            <th>Ngày nộp</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentApps as $app): ?>
                            <?php $badge = application_status_badge($app['status']); ?>
                            <tr>
                                <td>
                                    <strong><?= e($app['candidate_name']) ?></strong>
                                    <div class="text-small text-muted"><?= e($app['candidate_phone'] ?: 'Chưa cập nhật SĐT') ?></div>
                                </td>
                                <td><?= e($app['job_title']) ?></td>
                                <td class="text-small"><?= e(date('d/m/Y H:i', strtotime($app['created_at']))) ?></td>
                                <td><span class="badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span></td>
                                <td>
                                    <a href="<?= e(url('employer/applicants.php?job_id=' . (int)$app['job_id'])) ?>" class="btn btn-outline btn-sm">Duyệt hồ sơ</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

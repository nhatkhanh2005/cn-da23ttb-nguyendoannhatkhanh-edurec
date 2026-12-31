<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['candidate']);
$pdo = db();

// Lấy hồ sơ ứng viên
$profStmt = $pdo->prepare('SELECT cp.*, d.name AS district_name FROM candidate_profiles cp LEFT JOIN districts d ON d.id = cp.district_id WHERE cp.user_id = ? LIMIT 1');
$profStmt->execute([(int)$user['id']]);
$profile = $profStmt->fetch();

// Thống kê ứng tuyển
$statStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_apps,
        SUM(status = 'interview') AS interview_count,
        SUM(status = 'accepted') AS accepted_count
    FROM applications WHERE candidate_id = ?
");
$statStmt->execute([(int)$user['id']]);
$appStats = $statStmt->fetch();

$savedStmt = $pdo->prepare('SELECT COUNT(*) FROM saved_jobs WHERE candidate_id = ?');
$savedStmt->execute([(int)$user['id']]);
$savedCount = (int)$savedStmt->fetchColumn();

// Gợi ý việc làm phù hợp với ca rảnh & khu vực trong CV sinh viên
$availableShifts = array_filter(array_map('intval', explode(',', (string)($profile['available_shift_ids'] ?? ''))));
$whereParts = ["j.status = 'approved'", "u.is_active = 1"];
$params = [];
if (!empty($availableShifts)) {
    $ph = implode(',', array_fill(0, count($availableShifts), '?'));
    $whereParts[] = "EXISTS (SELECT 1 FROM job_shifts js WHERE js.job_id = j.id AND js.shift_id IN ($ph))";
    $params = array_merge($params, $availableShifts);
}
if (!empty($profile['district_id'])) {
    // Ưu tiên sắp xếp cùng huyện lên đầu thay vì lọc cứng để luôn có gợi ý
    $orderBy = '(j.district_id = ' . (int)$profile['district_id'] . ') DESC, j.created_at DESC';
} else {
    $orderBy = 'j.created_at DESC';
}

$recSql = "
    SELECT j.*, ep.company_name, ep.verification_status,
           d.name AS district_name, w.name AS ward_name, c.name AS category_name,
           GROUP_CONCAT(DISTINCT s.name ORDER BY s.id SEPARATOR '||') AS shift_names
    FROM jobs j
    INNER JOIN users u ON u.id = j.employer_id
    INNER JOIN employer_profiles ep ON ep.user_id = j.employer_id
    INNER JOIN districts d ON d.id = j.district_id
    LEFT JOIN wards w ON w.id = j.ward_id
    INNER JOIN categories c ON c.id = j.category_id
    LEFT JOIN job_shifts js ON js.job_id = j.id
    LEFT JOIN shifts s ON s.id = js.shift_id
    WHERE " . implode(' AND ', $whereParts) . "
    GROUP BY j.id
    ORDER BY $orderBy
    LIMIT 4
";
$recStmt = $pdo->prepare($recSql);
$recStmt->execute($params);
$recommendedJobs = $recStmt->fetchAll();

$pageTitle = 'Tổng quan Ứng viên';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h1>Xin chào, <?= e($user['full_name']) ?></h1>
            <p>
                <?= $profile && !empty($profile['school_name']) ? e($profile['school_name']) . ' — ' . e($profile['major'] ?: 'Sinh viên') : 'Hãy hoàn thiện hồ sơ CV để tăng cơ hội trúng tuyển tại Vĩnh Long.' ?>
            </p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="<?= e(url('candidate/profile.php')) ?>" class="btn btn-outline">Cập nhật CV</a>
            <a href="<?= e(url('jobs.php')) ?>" class="btn btn-primary">Tìm việc ngay</a>
        </div>
    </div>
</div>

<div class="container">
    <div class="grid-4 mb-4">
        <div class="stat-card">
            <div class="stat-label">Đơn đã ứng tuyển</div>
            <div class="stat-value"><?= (int)($appStats['total_apps'] ?? 0) ?></div>
            <div class="stat-sub"><a href="<?= e(url('candidate/applications.php')) ?>">Xem trạng thái &rarr;</a></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Lời mời phỏng vấn</div>
            <div class="stat-value" style="color: var(--info);"><?= (int)($appStats['interview_count'] ?? 0) ?></div>
            <div class="stat-sub">Kiểm tra ghi chú của NTD</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Đã trúng tuyển</div>
            <div class="stat-value" style="color: var(--success);"><?= (int)($appStats['accepted_count'] ?? 0) ?></div>
            <div class="stat-sub">Chúc mừng bạn!</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Việc làm đã lưu</div>
            <div class="stat-value" style="color: var(--accent);"><?= $savedCount ?></div>
            <div class="stat-sub"><a href="<?= e(url('candidate/saved-jobs.php')) ?>">Mở danh sách lưu &rarr;</a></div>
        </div>
    </div>

    <div class="section-header">
        <div>
            <h2>Gợi ý việc làm theo ca rảnh &amp; khu vực của bạn</h2>
            <p>Dựa trên thiết lập ca rảnh trong Hồ sơ CV sinh viên</p>
        </div>
        <a href="<?= e(url('jobs.php')) ?>" class="btn btn-outline btn-sm">Khám phá thêm</a>
    </div>

    <?php if (empty($recommendedJobs)): ?>
        <div class="card text-center text-muted">
            Chưa có tin khớp chính xác với ca rảnh của bạn. <a href="<?= e(url('jobs.php')) ?>">Xem tất cả việc làm tại Vĩnh Long</a>.
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($recommendedJobs as $job): ?>
                <?php include __DIR__ . '/../includes/job_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

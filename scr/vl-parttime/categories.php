<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$categories = $pdo->query("
    SELECT c.*,
           COUNT(j.id) AS active_jobs,
           MIN(CASE WHEN j.salary_unit = 'hour' AND j.salary_min > 0 THEN j.salary_min END) AS min_hour_salary,
           MAX(CASE WHEN j.salary_unit = 'hour' AND j.salary_max > 0 THEN j.salary_max END) AS max_hour_salary
    FROM categories c
    LEFT JOIN jobs j ON j.category_id = c.id AND j.status = 'approved'
    GROUP BY c.id
    ORDER BY active_jobs DESC, c.id ASC
")->fetchAll();

$shifts = $pdo->query("
    SELECT s.*, COUNT(DISTINCT j.id) AS active_jobs
    FROM shifts s
    LEFT JOIN job_shifts js ON js.shift_id = s.id
    LEFT JOIN jobs j ON j.id = js.job_id AND j.status = 'approved'
    GROUP BY s.id
    ORDER BY s.id ASC
")->fetchAll();

$pageTitle = 'Việc làm theo ngành nghề';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Khám phá theo ngành nghề &amp; ca làm</h1>
        <p>Chọn nhanh nhóm công việc phù hợp kỹ năng và khung giờ trống của sinh viên tại Vĩnh Long.</p>
    </div>
</div>

<div class="container">
    <div class="section-header">
        <div>
            <h2>Ngành nghề phổ biến</h2>
            <p>Bấm vào từng ngành để xem danh sách việc đang tuyển</p>
        </div>
        <a href="<?= e(url('jobs.php')) ?>" class="btn btn-outline btn-sm">Xem tất cả việc làm</a>
    </div>

    <div class="grid-3 mb-4">
        <?php foreach ($categories as $cat): ?>
            <a href="<?= e(url('jobs.php?category_id=' . (int)$cat['id'])) ?>" class="job-card" style="color:inherit; text-decoration:none;">
                <div>
                    <div class="mb-2" style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                        <span class="badge badge-primary"><?= (int)$cat['active_jobs'] ?> tin đang tuyển</span>
                    </div>
                    <h3 class="job-title" style="color:var(--primary-dark);"><?= e($cat['name']) ?></h3>
                    <p class="text-small text-muted" style="margin:6px 0 0;"><?= e($cat['description'] ?: 'Các vị trí bán thời gian linh hoạt theo ca.') ?></p>
                </div>
                <div class="job-card-footer">
                    <span>
                        <?php if (!empty($cat['min_hour_salary']) && !empty($cat['max_hour_salary'])): ?>
                            <?= e(format_salary((int)$cat['min_hour_salary'], (int)$cat['max_hour_salary'], 'hour')) ?>
                        <?php else: ?>
                            Lương linh hoạt theo ca / tháng
                        <?php endif; ?>
                    </span>
                    <span style="color:var(--primary); font-weight:600;">Xem tin &rarr;</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="section-header">
        <div>
            <h2>Chọn nhanh theo ca làm việc</h2>
            <p>Số lượng tin hiện đang mở theo từng khung giờ</p>
        </div>
    </div>

    <div class="shift-chips">
        <?php foreach ($shifts as $s): ?>
            <a class="shift-chip" href="<?= e(url('jobs.php?shift_ids[]=' . (int)$s['id'])) ?>">
                <strong><?= e($s['name']) ?></strong>
                <span><?= e($s['time_range']) ?></span>
                <span class="mt-1" style="color:var(--primary); font-weight:600;"><?= (int)$s['active_jobs'] ?> việc làm</span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

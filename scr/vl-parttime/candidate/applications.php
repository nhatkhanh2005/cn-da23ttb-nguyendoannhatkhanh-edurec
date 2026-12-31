<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['candidate']);
$pdo = db();

$stmt = $pdo->prepare("
    SELECT a.*, j.title AS job_title, j.salary_min, j.salary_max, j.salary_unit,
           ep.company_name, d.name AS district_name
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    INNER JOIN employer_profiles ep ON ep.user_id = j.employer_id
    INNER JOIN districts d ON d.id = j.district_id
    WHERE a.candidate_id = ?
    ORDER BY a.created_at DESC
");
$stmt->execute([(int)$user['id']]);
$applications = $stmt->fetchAll();

$pageTitle = 'Việc làm đã ứng tuyển';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Lịch sử hồ sơ đã ứng tuyển</h1>
        <p>Theo dõi tiến trình duyệt hồ sơ và lịch hẹn phỏng vấn từ nhà tuyển dụng tại Vĩnh Long.</p>
    </div>
</div>

<div class="container">
    <?php if (empty($applications)): ?>
        <div class="card text-center">
            <p class="text-muted">Bạn chưa nộp hồ sơ ứng tuyển vào công việc nào.</p>
            <a href="<?= e(url('jobs.php')) ?>" class="btn btn-primary">Tìm việc làm ngay</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Công việc &amp; Cơ sở</th>
                        <th>Mức lương &amp; Khu vực</th>
                        <th>Ngày nộp</th>
                        <th>Trạng thái</th>
                        <th>Phản hồi từ Nhà tuyển dụng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                        <?php $badge = application_status_badge($app['status']); ?>
                        <tr>
                            <td>
                                <strong><a href="<?= e(url('job-detail.php?id=' . (int)$app['job_id'])) ?>"><?= e($app['job_title']) ?></a></strong>
                                <div class="text-small text-muted"><?= e($app['company_name']) ?></div>
                            </td>
                            <td>
                                <div><?= e(format_salary((int)$app['salary_min'], (int)$app['salary_max'], (string)$app['salary_unit'])) ?></div>
                                <div class="text-small text-muted"><?= e($app['district_name']) ?></div>
                            </td>
                            <td class="text-small"><?= e(date('d/m/Y H:i', strtotime($app['created_at']))) ?></td>
                            <td><span class="badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span></td>
                            <td class="text-small">
                                <?= !empty($app['employer_note']) ? e($app['employer_note']) : '<span class="text-muted">Chưa có ghi chú mới</span>' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

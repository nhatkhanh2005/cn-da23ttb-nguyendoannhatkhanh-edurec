<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['employer']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $jobId = (int)($_POST['job_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');

    if ($jobId > 0 && $action === 'close') {
        $pdo->prepare("UPDATE jobs SET status = 'closed' WHERE id = ? AND employer_id = ?")->execute([$jobId, (int)$user['id']]);
        set_flash('info', 'Đã đóng tin tuyển dụng.');
    } elseif ($jobId > 0 && $action === 'reopen') {
        $pdo->prepare("UPDATE jobs SET status = 'pending' WHERE id = ? AND employer_id = ? AND status = 'closed'")->execute([$jobId, (int)$user['id']]);
        set_flash('success', 'Đã mở lại tin tuyển dụng (chuyển sang chờ duyệt).');
    }
    redirect('employer/jobs.php');
}

$stmt = $pdo->prepare("
    SELECT j.*, d.name AS district_name, c.name AS category_name,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS app_count
    FROM jobs j
    INNER JOIN districts d ON d.id = j.district_id
    INNER JOIN categories c ON c.id = j.category_id
    WHERE j.employer_id = ?
    ORDER BY j.created_at DESC
");
$stmt->execute([(int)$user['id']]);
$jobs = $stmt->fetchAll();

$pageTitle = 'Quản lý tin tuyển dụng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h1>Tin tuyển dụng đã đăng</h1>
            <p>Theo dõi trạng thái kiểm duyệt và quản lý danh sách sinh viên ứng tuyển.</p>
        </div>
        <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-primary">+ Đăng tin mới</a>
    </div>
</div>

<div class="container">
    <?php if (empty($jobs)): ?>
        <div class="card text-center">
            <p class="text-muted">Bạn chưa đăng tin tuyển dụng nào.</p>
            <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-primary">Đăng tin đầu tiên</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tiêu đề &amp; Khu vực</th>
                        <th>Mức lương</th>
                        <th>Trạng thái kiểm duyệt</th>
                        <th>Ứng viên</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $j): ?>
                        <?php $badge = job_status_badge($j['status']); ?>
                        <tr>
                            <td>
                                <strong><a href="<?= e(url('job-detail.php?id=' . (int)$j['id'])) ?>"><?= e($j['title']) ?></a></strong>
                                <div class="text-small text-muted"><?= e($j['category_name']) ?> &bull; <?= e($j['district_name']) ?></div>
                                <?php if ((int)$j['fraud_flag'] === 1): ?>
                                    <div class="mt-1"><span class="badge badge-danger">Cảnh báo từ khóa: <?= e($j['fraud_keywords_matched']) ?></span></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-small"><?= e(format_salary((int)$j['salary_min'], (int)$j['salary_max'], (string)$j['salary_unit'])) ?></td>
                            <td>
                                <span class="badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span>
                                <?php if (!empty($j['moderation_note'])): ?>
                                    <div class="text-small text-muted mt-1">Admin: <?= e($j['moderation_note']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= e(url('employer/applicants.php?job_id=' . (int)$j['id'])) ?>" class="btn btn-outline btn-sm">
                                    <?= (int)$j['app_count'] ?> hồ sơ
                                </a>
                            </td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <a href="<?= e(url('employer/post-job.php?id=' . (int)$j['id'])) ?>" class="btn btn-outline btn-sm">Sửa</a>
                                    <?php if ($j['status'] === 'approved' || $j['status'] === 'pending'): ?>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                                            <input type="hidden" name="action" value="close">
                                            <button type="submit" class="btn btn-danger btn-sm">Đóng tin</button>
                                        </form>
                                    <?php elseif ($j['status'] === 'closed'): ?>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                                            <input type="hidden" name="action" value="reopen">
                                            <button type="submit" class="btn btn-success btn-sm">Mở lại</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

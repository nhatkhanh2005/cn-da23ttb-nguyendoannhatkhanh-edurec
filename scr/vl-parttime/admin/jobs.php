<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['admin']);
$pdo = db();

$filter = (string)($_GET['filter'] ?? 'all');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $jobId = (int)($_POST['job_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $note = trim((string)($_POST['moderation_note'] ?? ''));

    if ($jobId > 0 && in_array($action, ['approve', 'reject', 'close'], true)) {
        $newStatus = match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'close' => 'closed',
        };
        if ($note === '' && $action === 'approve') {
            $note = 'Tin hợp lệ, đã được kiểm duyệt.';
        }
        $upd = $pdo->prepare('UPDATE jobs SET status = ?, moderation_note = ?, moderated_by = ?, moderated_at = NOW() WHERE id = ?');
        $upd->execute([$newStatus, $note, (int)$user['id'], $jobId]);
        set_flash('success', 'Đã cập nhật trạng thái kiểm duyệt tin tuyển dụng #' . $jobId . '.');
    }
    redirect('admin/jobs.php?filter=' . urlencode($filter));
}

$where = '1=1';
if ($filter === 'pending') {
    $where = "j.status = 'pending'";
} elseif ($filter === 'flagged') {
    $where = "j.fraud_flag = 1";
} elseif ($filter === 'approved') {
    $where = "j.status = 'approved'";
} elseif ($filter === 'rejected') {
    $where = "j.status = 'rejected'";
}

$counts = $pdo->query("
    SELECT
        COUNT(*) AS all_cnt,
        SUM(status = 'pending') AS pending_cnt,
        SUM(fraud_flag = 1) AS flagged_cnt,
        SUM(status = 'approved') AS approved_cnt,
        SUM(status = 'rejected') AS rejected_cnt
    FROM jobs
")->fetch() ?: [];

$jobs = $pdo->query("
    SELECT j.*, ep.company_name, ep.verification_status, d.name AS district_name, c.name AS category_name
    FROM jobs j
    INNER JOIN employer_profiles ep ON ep.user_id = j.employer_id
    INNER JOIN districts d ON d.id = j.district_id
    INNER JOIN categories c ON c.id = j.category_id
    WHERE $where
    ORDER BY (j.status = 'pending') DESC, j.fraud_flag DESC, j.created_at DESC
")->fetchAll();

$pageTitle = 'Kiểm duyệt tin tuyển dụng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h1>Kiểm duyệt bài đăng tuyển dụng</h1>
            <p>Duyệt tin hợp lệ hoặc từ chối các tin có dấu hiệu thu phí, đặt cọc, đa cấp.</p>
        </div>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <a href="<?= e(url('admin/jobs.php?filter=all')) ?>" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?>">Tất cả (<?= (int)($counts['all_cnt'] ?? 0) ?>)</a>
            <a href="<?= e(url('admin/jobs.php?filter=pending')) ?>" class="btn btn-sm <?= $filter === 'pending' ? 'btn-primary' : 'btn-outline' ?>">Chờ duyệt (<?= (int)($counts['pending_cnt'] ?? 0) ?>)</a>
            <a href="<?= e(url('admin/jobs.php?filter=flagged')) ?>" class="btn btn-sm <?= $filter === 'flagged' ? 'btn-danger' : 'btn-outline' ?>">Cảnh báo lừa đảo (<?= (int)($counts['flagged_cnt'] ?? 0) ?>)</a>
            <a href="<?= e(url('admin/jobs.php?filter=approved')) ?>" class="btn btn-sm <?= $filter === 'approved' ? 'btn-primary' : 'btn-outline' ?>">Đã duyệt (<?= (int)($counts['approved_cnt'] ?? 0) ?>)</a>
            <a href="<?= e(url('admin/jobs.php?filter=rejected')) ?>" class="btn btn-sm <?= $filter === 'rejected' ? 'btn-primary' : 'btn-outline' ?>">Đã từ chối (<?= (int)($counts['rejected_cnt'] ?? 0) ?>)</a>
        </div>
    </div>
</div>

<div class="container">
    <?php if (empty($jobs)): ?>
        <div class="card text-center text-muted">Không có tin tuyển dụng nào trong mục này.</div>
    <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:14px;">
            <?php foreach ($jobs as $j): ?>
                <?php
                $badge = job_status_badge($j['status']);
                $verifBadge = verification_badge($j['verification_status']);
                ?>
                <div class="card" style="<?= (int)$j['fraud_flag'] === 1 ? 'border-color:#fca5a5; background:#fffafa;' : '' ?>">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
                        <div>
                            <div class="mb-1" style="display:flex; gap:6px; flex-wrap:wrap;">
                                <span class="badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span>
                                <span class="badge <?= e($verifBadge['class']) ?>"><?= e($verifBadge['label']) ?></span>
                                <?php if ((int)$j['fraud_flag'] === 1): ?>
                                    <span class="badge badge-danger">Hệ thống cảnh báo từ khóa: <?= e($j['fraud_keywords_matched']) ?></span>
                                <?php endif; ?>
                            </div>
                            <h3 style="margin:4px 0;">
                                <a href="<?= e(url('job-detail.php?id=' . (int)$j['id'])) ?>"><?= e($j['title']) ?></a>
                            </h3>
                            <div class="text-small text-muted">
                                <strong><?= e($j['company_name']) ?></strong> &bull; <?= e($j['district_name']) ?> &bull; <?= e($j['category_name']) ?> &bull; Lương: <?= e(format_salary((int)$j['salary_min'], (int)$j['salary_max'], (string)$j['salary_unit'])) ?>
                            </div>
                        </div>
                        <a href="<?= e(url('job-detail.php?id=' . (int)$j['id'])) ?>" class="btn btn-outline btn-sm" target="_blank">Xem chi tiết</a>
                    </div>

                    <p class="text-small mt-2 mb-2" style="background:#f8fafc; padding:10px; border-radius:8px;">
                        <?= e(mb_strimwidth((string)$j['description'], 0, 260, '...', 'UTF-8')) ?>
                    </p>

                    <form method="post" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                        <input type="text" name="moderation_note" class="form-control" style="flex:1; min-width:240px;" value="<?= e($j['moderation_note']) ?>" placeholder="Ghi chú kiểm duyệt / Lý do từ chối...">
                        <button type="submit" name="action" value="approve" class="btn btn-success btn-sm"<?= (int)$j['fraud_flag'] === 1 ? ' onclick="return confirm(\'Tin này có cảnh báo từ khóa lừa đảo. Bạn chắc chắn muốn duyệt hiển thị?\');"' : '' ?>>Duyệt hiển thị</button>
                        <?php if ($j['status'] === 'approved'): ?>
                            <button type="submit" name="action" value="close" class="btn btn-outline btn-sm">Đóng tin</button>
                        <?php endif; ?>
                        <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">Từ chối tin</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

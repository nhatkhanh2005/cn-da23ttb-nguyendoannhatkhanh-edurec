<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['candidate']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'unsave') {
    verify_csrf();
    $jobId = (int)($_POST['job_id'] ?? 0);
    $pdo->prepare('DELETE FROM saved_jobs WHERE candidate_id = ? AND job_id = ?')->execute([(int)$user['id'], $jobId]);
    set_flash('info', 'Đã xóa tin khỏi danh sách đã lưu.');
    redirect('candidate/saved-jobs.php');
}

$stmt = $pdo->prepare("
    SELECT j.*, ep.company_name, ep.verification_status,
           d.name AS district_name, w.name AS ward_name, c.name AS category_name,
           GROUP_CONCAT(DISTINCT s.name ORDER BY s.id SEPARATOR '||') AS shift_names
    FROM saved_jobs sj
    INNER JOIN jobs j ON j.id = sj.job_id
    INNER JOIN employer_profiles ep ON ep.user_id = j.employer_id
    INNER JOIN districts d ON d.id = j.district_id
    LEFT JOIN wards w ON w.id = j.ward_id
    INNER JOIN categories c ON c.id = j.category_id
    LEFT JOIN job_shifts js ON js.job_id = j.id
    LEFT JOIN shifts s ON s.id = js.shift_id
    WHERE sj.candidate_id = ?
    GROUP BY j.id
    ORDER BY sj.created_at DESC
");
$stmt->execute([(int)$user['id']]);
$savedJobs = $stmt->fetchAll();

$pageTitle = 'Việc làm đã lưu';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Việc làm đã lưu</h1>
        <p>Danh sách các tin tuyển dụng part-time bạn đang quan tâm.</p>
    </div>
</div>

<div class="container">
    <?php if (empty($savedJobs)): ?>
        <div class="card text-center">
            <p class="text-muted">Bạn chưa lưu công việc nào.</p>
            <a href="<?= e(url('jobs.php')) ?>" class="btn btn-primary">Khám phá việc làm</a>
        </div>
    <?php else: ?>
        <div class="grid-3">
            <?php foreach ($savedJobs as $job): ?>
                <div>
                    <?php include __DIR__ . '/../includes/job_card.php'; ?>
                    <form method="post" class="mt-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="unsave">
                        <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm btn-block">Bỏ lưu tin này</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

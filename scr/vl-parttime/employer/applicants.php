<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['employer']);
$pdo = db();

$filterJobId = (int)($_GET['job_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $appId = (int)($_POST['application_id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? '');
    $employerNote = trim((string)($_POST['employer_note'] ?? ''));

    $allowedStatuses = ['pending', 'viewed', 'interview', 'accepted', 'rejected'];
    if ($appId > 0 && in_array($newStatus, $allowedStatuses, true)) {
        // Chỉ cho phép cập nhật đơn thuộc tin của chính Nhà tuyển dụng này
        $upd = $pdo->prepare("
            UPDATE applications a
            INNER JOIN jobs j ON j.id = a.job_id
            SET a.status = ?, a.employer_note = ?
            WHERE a.id = ? AND j.employer_id = ?
        ");
        $upd->execute([$newStatus, $employerNote, $appId, (int)$user['id']]);
        set_flash('success', 'Đã cập nhật trạng thái hồ sơ ứng viên.');
    }

    redirect('employer/applicants.php' . ($filterJobId > 0 ? '?job_id=' . $filterJobId : ''));
}

// Danh sách tin của NTD để lọc
$jobsListStmt = $pdo->prepare('SELECT id, title FROM jobs WHERE employer_id = ? ORDER BY created_at DESC');
$jobsListStmt->execute([(int)$user['id']]);
$employerJobs = $jobsListStmt->fetchAll();

$where = 'j.employer_id = ?';
$params = [(int)$user['id']];
if ($filterJobId > 0) {
    $where .= ' AND j.id = ?';
    $params[] = $filterJobId;
}

$stmt = $pdo->prepare("
    SELECT a.*, j.title AS job_title,
           u.full_name AS candidate_name, u.email AS candidate_email, u.phone AS candidate_phone,
           cp.school_name, cp.major, cp.academic_year, cp.skills, cp.experience, cp.available_days, cp.cv_file_path AS profile_cv_path
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    INNER JOIN users u ON u.id = a.candidate_id
    LEFT JOIN candidate_profiles cp ON cp.user_id = u.id
    WHERE $where
    ORDER BY a.created_at DESC
");
$stmt->execute($params);
$applicants = $stmt->fetchAll();

$pageTitle = 'Quản lý hồ sơ ứng viên';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h1>Duyệt hồ sơ Ứng viên</h1>
            <p>Xem CV sinh viên, mời phỏng vấn và phản hồi kết quả ứng tuyển.</p>
        </div>
        <form method="get" style="display:flex; gap:8px; align-items:center;">
            <select name="job_id" class="form-control" onchange="this.form.submit()">
                <option value="0">-- Tất cả tin tuyển dụng --</option>
                <?php foreach ($employerJobs as $ej): ?>
                    <option value="<?= (int)$ej['id'] ?>" <?= $filterJobId === (int)$ej['id'] ? 'selected' : '' ?>>
                        <?= e($ej['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>

<div class="container">
    <?php if (empty($applicants)): ?>
        <div class="card text-center text-muted">Chưa có hồ sơ ứng tuyển nào phù hợp với bộ lọc hiện tại.</div>
    <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:16px;">
            <?php foreach ($applicants as $app): ?>
                <?php
                $badge = application_status_badge($app['status']);
                $cvFile = $app['cv_file_path'] ?: $app['profile_cv_path'];
                ?>
                <div class="card">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
                        <div>
                            <h3 style="margin:0 0 4px;"><?= e($app['candidate_name']) ?> <span class="badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span></h3>
                            <div class="text-small text-muted">
                                Ứng tuyển vào: <strong><?= e($app['job_title']) ?></strong> &bull; Nộp lúc <?= e(date('d/m/Y H:i', strtotime($app['created_at']))) ?>
                            </div>
                            <div class="text-small mt-1">
                                SĐT: <?= e($app['candidate_phone'] ?: 'Chưa có SĐT') ?> &bull; Email: <?= e($app['candidate_email']) ?>
                            </div>
                        </div>
                        <?php if ($cvFile): ?>
                            <a href="<?= e(url($cvFile)) ?>" target="_blank" class="btn btn-outline btn-sm">Mở file CV đính kèm</a>
                        <?php endif; ?>
                    </div>

                    <div class="grid-2 mt-3" style="background:#f8fafc; padding:14px; border-radius:10px;">
                        <div class="text-small">
                            <div><strong>Trường:</strong> <?= e($app['school_name'] ?: 'Chưa cập nhật') ?> (<?= e($app['academic_year'] ?: '-') ?>)</div>
                            <div><strong>Chuyên ngành:</strong> <?= e($app['major'] ?: 'Chưa cập nhật') ?></div>
                            <div><strong>Ngày rảnh:</strong> <?= e($app['available_days'] ?: 'Chưa cập nhật') ?></div>
                            <div><strong>Kỹ năng:</strong> <?= e($app['skills'] ?: 'Chưa cập nhật') ?></div>
                        </div>
                        <div class="text-small">
                            <div><strong>Kinh nghiệm:</strong> <?= e($app['experience'] ?: 'Chưa cập nhật') ?></div>
                            <div class="mt-1"><strong>Lời nhắn ứng tuyển:</strong> <?= e($app['cover_letter'] ?: '-') ?></div>
                        </div>
                    </div>

                    <form method="post" class="mt-3 applicant-action-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
                        <div class="form-group" style="margin:0;">
                            <label>Cập nhật trạng thái</label>
                            <select name="status" class="form-control">
                                <option value="pending" <?= $app['status'] === 'pending' ? 'selected' : '' ?>>Chờ xem</option>
                                <option value="viewed" <?= $app['status'] === 'viewed' ? 'selected' : '' ?>>Đã xem hồ sơ</option>
                                <option value="interview" <?= $app['status'] === 'interview' ? 'selected' : '' ?>>Mời phỏng vấn</option>
                                <option value="accepted" <?= $app['status'] === 'accepted' ? 'selected' : '' ?>>Đã trúng tuyển</option>
                                <option value="rejected" <?= $app['status'] === 'rejected' ? 'selected' : '' ?>>Chưa phù hợp</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Lời nhắn / Lịch hẹn phỏng vấn gửi sinh viên</label>
                            <input type="text" name="employer_note" class="form-control" value="<?= e($app['employer_note']) ?>" placeholder="VD: Mời bạn 14h thứ 6 đến phỏng vấn tại quán...">
                        </div>
                        <button type="submit" class="btn btn-primary">Lưu phản hồi</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

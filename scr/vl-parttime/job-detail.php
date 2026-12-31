<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$jobId = (int)($_GET['id'] ?? 0);
if ($jobId <= 0) {
    redirect('jobs.php');
}

$currentUser = current_user();

$stmt = $pdo->prepare("
    SELECT j.*, u.full_name AS employer_contact_name, u.phone AS employer_phone, u.email AS employer_email,
           ep.company_name, ep.business_type, ep.address AS company_address, ep.website, ep.description AS company_desc, ep.verification_status,
           d.name AS district_name, w.name AS ward_name, c.name AS category_name
    FROM jobs j
    INNER JOIN users u ON u.id = j.employer_id
    INNER JOIN employer_profiles ep ON ep.user_id = j.employer_id
    INNER JOIN districts d ON d.id = j.district_id
    LEFT JOIN wards w ON w.id = j.ward_id
    INNER JOIN categories c ON c.id = j.category_id
    WHERE j.id = ?
    LIMIT 1
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    set_flash('warning', 'Tin tuyển dụng không tồn tại.');
    redirect('jobs.php');
}

// Chỉ cho phép xem tin chưa duyệt nếu là Admin hoặc chính Nhà tuyển dụng đăng tin đó
$canViewUnapproved = $currentUser && (
    $currentUser['role'] === 'admin' ||
    ($currentUser['role'] === 'employer' && (int)$currentUser['id'] === (int)$job['employer_id'])
);
if ($job['status'] !== 'approved' && !$canViewUnapproved) {
    set_flash('warning', 'Tin tuyển dụng này đang chờ kiểm duyệt hoặc đã đóng.');
    redirect('jobs.php');
}

// Lấy danh sách ca làm của tin
$shiftStmt = $pdo->prepare('SELECT s.* FROM shifts s INNER JOIN job_shifts js ON js.shift_id = s.id WHERE js.job_id = ? ORDER BY s.id ASC');
$shiftStmt->execute([$jobId]);
$jobShifts = $shiftStmt->fetchAll();

// Xử lý POST actions (Lưu việc, Ứng tuyển, Báo cáo lừa đảo, Bình luận)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $user = require_login();
    $action = (string)($_POST['action'] ?? '');
    $reportReasons = report_reasons_list();

    if ($action === 'toggle_save') {
        if ($user['role'] !== 'candidate') {
            set_flash('warning', 'Chỉ tài khoản Ứng viên mới có thể lưu tin tuyển dụng.');
            redirect('job-detail.php?id=' . $jobId);
        }

        $checkSaved = $pdo->prepare('SELECT 1 FROM saved_jobs WHERE candidate_id = ? AND job_id = ?');
        $checkSaved->execute([(int)$user['id'], $jobId]);
        if ($checkSaved->fetch()) {
            $pdo->prepare('DELETE FROM saved_jobs WHERE candidate_id = ? AND job_id = ?')->execute([(int)$user['id'], $jobId]);
            set_flash('info', 'Đã bỏ lưu tin tuyển dụng.');
        } else {
            $pdo->prepare('INSERT INTO saved_jobs (candidate_id, job_id) VALUES (?, ?)')->execute([(int)$user['id'], $jobId]);
            set_flash('success', 'Đã lưu tin tuyển dụng vào danh sách yêu thích.');
        }
        redirect('job-detail.php?id=' . $jobId);
    }

    if ($action === 'apply') {
        if ($user['role'] !== 'candidate') {
            set_flash('warning', 'Chỉ tài khoản Ứng viên (Sinh viên) mới có thể nộp hồ sơ ứng tuyển.');
            redirect('job-detail.php?id=' . $jobId);
        }
        if ($job['status'] !== 'approved') {
            set_flash('danger', 'Tin tuyển dụng hiện không mở nhận hồ sơ.');
            redirect('job-detail.php?id=' . $jobId);
        }

        $coverLetter = trim((string)($_POST['cover_letter'] ?? ''));
        $useProfileCv = isset($_POST['use_profile_cv']);

        $dupCheck = $pdo->prepare('SELECT id FROM applications WHERE job_id = ? AND candidate_id = ?');
        $dupCheck->execute([$jobId, (int)$user['id']]);
        if ($dupCheck->fetch()) {
            set_flash('warning', 'Bạn đã nộp hồ sơ ứng tuyển vào công việc này rồi.');
            redirect('job-detail.php?id=' . $jobId);
        }

        $cvPath = null;
        if (!empty($_FILES['cv_file']['name'])) {
            $upload = handle_cv_upload($_FILES['cv_file'], (int)$user['id']);
            if (!$upload['ok']) {
                set_flash('danger', $upload['error']);
                redirect('job-detail.php?id=' . $jobId);
            }
            $cvPath = $upload['path'];
        } elseif ($useProfileCv) {
            $profStmt = $pdo->prepare('SELECT cv_file_path FROM candidate_profiles WHERE user_id = ?');
            $profStmt->execute([(int)$user['id']]);
            $cvPath = $profStmt->fetchColumn() ?: null;
        }

        $insApp = $pdo->prepare('INSERT INTO applications (job_id, candidate_id, cover_letter, cv_file_path, status) VALUES (?, ?, ?, ?, ?)');
        $insApp->execute([$jobId, (int)$user['id'], $coverLetter, $cvPath, 'pending']);
        set_flash('success', 'Nộp hồ sơ ứng tuyển thành công! Bạn có thể theo dõi phản hồi tại mục "Đã ứng tuyển".');
        redirect('candidate/applications.php');
    }

    if ($action === 'report') {
        if ((int)$user['id'] === (int)$job['employer_id']) {
            set_flash('warning', 'Bạn không thể tự báo cáo tin tuyển dụng của chính mình.');
            redirect('job-detail.php?id=' . $jobId);
        }
        if (!in_array($job['status'], ['approved', 'pending'], true)) {
            set_flash('info', 'Tin tuyển dụng này đã được gỡ bỏ hoặc đã đóng.');
            redirect('job-detail.php?id=' . $jobId);
        }

        $reason = trim((string)($_POST['reason'] ?? ''));
        $details = trim((string)($_POST['details'] ?? ''));
        if ($reason === '' || !array_key_exists($reason, $reportReasons)) {
            set_flash('danger', 'Vui lòng chọn lý do báo cáo vi phạm hợp lệ.');
            redirect('job-detail.php?id=' . $jobId);
        }
        if (mb_strlen($details, 'UTF-8') > 1000) {
            set_flash('danger', 'Mô tả báo cáo tối đa 1.000 ký tự.');
            redirect('job-detail.php?id=' . $jobId);
        }

        $dupRep = $pdo->prepare("SELECT id FROM job_reports WHERE job_id = ? AND reporter_id = ? AND status = 'open' LIMIT 1");
        $dupRep->execute([$jobId, (int)$user['id']]);
        if ($dupRep->fetch()) {
            set_flash('warning', 'Bạn đã gửi báo cáo cho tin này và đang chờ Quản trị viên xử lý.');
            redirect('job-detail.php?id=' . $jobId);
        }

        $insRep = $pdo->prepare('INSERT INTO job_reports (job_id, reporter_id, reason, details, status) VALUES (?, ?, ?, ?, ?)');
        $insRep->execute([$jobId, (int)$user['id'], $reason, $details, 'open']);
        set_flash('success', 'Cảm ơn bạn đã báo cáo! Quản trị viên sẽ kiểm tra tin đăng này để bảo vệ sinh viên Vĩnh Long.');
        redirect('job-detail.php?id=' . $jobId);
    }

    if ($action === 'add_comment') {
        $content = trim((string)($_POST['content'] ?? ''));
        $ratingRaw = trim((string)($_POST['rating'] ?? ''));
        $rating = ($user['role'] === 'candidate' && $ratingRaw !== '') ? (int)$ratingRaw : null;
        if ($rating !== null && ($rating < 1 || $rating > 5)) {
            $rating = null;
        }

        if (mb_strlen($content, 'UTF-8') < 3) {
            set_flash('danger', 'Nội dung bình luận phải có ít nhất 3 ký tự.');
            redirect('job-detail.php?id=' . $jobId . '#comments');
        }
        if (mb_strlen($content, 'UTF-8') > 1000) {
            set_flash('danger', 'Nội dung bình luận tối đa 1.000 ký tự.');
            redirect('job-detail.php?id=' . $jobId . '#comments');
        }

        $scan = scan_fraud_keywords($content, $pdo);
        $insCmt = $pdo->prepare('INSERT INTO job_comments (job_id, user_id, rating, content, fraud_flag, fraud_keywords_matched, is_hidden) VALUES (?, ?, ?, ?, ?, ?, 0)');
        $insCmt->execute([$jobId, (int)$user['id'], $rating, $content, $scan['flagged'], $scan['matched_text']]);

        if ($scan['flagged'] === 1) {
            set_flash('warning', 'Bình luận đã được gửi nhưng hệ thống phát hiện từ khóa nhạy cảm (' . $scan['matched_text'] . ') để Admin kiểm tra.');
        } else {
            set_flash('success', 'Đã đăng bình luận của bạn.');
        }
        redirect('job-detail.php?id=' . $jobId . '#comments');
    }

    if ($action === 'delete_comment') {
        $commentId = (int)($_POST['comment_id'] ?? 0);
        if ($commentId > 0) {
            if ($user['role'] === 'admin') {
                $pdo->prepare('DELETE FROM job_comments WHERE id = ? AND job_id = ?')->execute([$commentId, $jobId]);
            } else {
                $pdo->prepare('DELETE FROM job_comments WHERE id = ? AND job_id = ? AND user_id = ?')->execute([$commentId, $jobId, (int)$user['id']]);
            }
            set_flash('info', 'Đã xóa bình luận.');
        }
        redirect('job-detail.php?id=' . $jobId . '#comments');
    }

    if ($action === 'toggle_hide_comment' && $user['role'] === 'admin') {
        $commentId = (int)($_POST['comment_id'] ?? 0);
        if ($commentId > 0) {
            $pdo->prepare('UPDATE job_comments SET is_hidden = IF(is_hidden = 1, 0, 1) WHERE id = ? AND job_id = ?')->execute([$commentId, $jobId]);
            set_flash('success', 'Đã cập nhật trạng thái hiển thị bình luận.');
        }
        redirect('job-detail.php?id=' . $jobId . '#comments');
    }
}

// Tăng lượt xem cho tin đang hiển thị
if ($job['status'] === 'approved') {
    $pdo->prepare('UPDATE jobs SET views_count = views_count + 1 WHERE id = ?')->execute([$jobId]);
    $job['views_count'] = (int)$job['views_count'] + 1;
}

// Kiểm tra trạng thái đã lưu / đã ứng tuyển / đã báo cáo của người dùng hiện tại
$isSaved = false;
$existingApp = null;
$candProfile = null;
$hasOpenReport = false;
$reportReasons = report_reasons_list();

if ($currentUser) {
    $rStmt = $pdo->prepare("SELECT 1 FROM job_reports WHERE job_id = ? AND reporter_id = ? AND status = 'open' LIMIT 1");
    $rStmt->execute([$jobId, (int)$currentUser['id']]);
    $hasOpenReport = (bool)$rStmt->fetch();
}
if ($currentUser && $currentUser['role'] === 'candidate') {
    $sStmt = $pdo->prepare('SELECT 1 FROM saved_jobs WHERE candidate_id = ? AND job_id = ?');
    $sStmt->execute([(int)$currentUser['id'], $jobId]);
    $isSaved = (bool)$sStmt->fetch();

    $aStmt = $pdo->prepare('SELECT * FROM applications WHERE candidate_id = ? AND job_id = ? LIMIT 1');
    $aStmt->execute([(int)$currentUser['id'], $jobId]);
    $existingApp = $aStmt->fetch() ?: null;

    $cStmt = $pdo->prepare('SELECT * FROM candidate_profiles WHERE user_id = ? LIMIT 1');
    $cStmt->execute([(int)$currentUser['id']]);
    $candProfile = $cStmt->fetch() ?: null;
}

// Lấy danh sách bình luận (Admin thấy cả bình luận đã ẩn)
$isAdminViewer = $currentUser && $currentUser['role'] === 'admin';
$cmtSql = "
    SELECT jc.*, u.full_name AS author_name, u.role AS author_role
    FROM job_comments jc
    INNER JOIN users u ON u.id = jc.user_id
    WHERE jc.job_id = ?" . ($isAdminViewer ? '' : ' AND jc.is_hidden = 0') . "
    ORDER BY jc.created_at DESC
";
$cmtStmt = $pdo->prepare($cmtSql);
$cmtStmt->execute([$jobId]);
$comments = $cmtStmt->fetchAll();

$ratingSum = 0;
$ratingCount = 0;
foreach ($comments as $cm) {
    if ((int)$cm['is_hidden'] === 0 && $cm['rating'] !== null) {
        $ratingSum += (int)$cm['rating'];
        $ratingCount++;
    }
}
$avgRating = $ratingCount > 0 ? round($ratingSum / $ratingCount, 1) : null;

$statusBadge = job_status_badge($job['status']);
$verifBadge = verification_badge($job['verification_status']);
$salaryLabel = format_salary((int)$job['salary_min'], (int)$job['salary_max'], (string)$job['salary_unit']);
$locationLabel = trim(($job['ward_name'] ? $job['ward_name'] . ', ' : '') . $job['district_name']);

$useMap = true;
$pageTitle = $job['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap;">
            <div>
                <div class="mb-2" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                    <span class="badge <?= e($statusBadge['class']) ?>"><?= e($statusBadge['label']) ?></span>
                    <span class="badge <?= e($verifBadge['class']) ?>"><?= e($verifBadge['label']) ?></span>
                    <?php if ((int)$job['fraud_flag'] === 1): ?>
                        <span class="badge badge-danger">Cảnh báo từ khóa rủi ro: <?= e($job['fraud_keywords_matched']) ?></span>
                    <?php endif; ?>
                </div>
                <h1><?= e($job['title']) ?></h1>
                <p><strong><?= e($job['company_name']) ?></strong> &bull; <?= e($locationLabel) ?> &bull; <?= (int)$job['views_count'] ?> lượt xem</p>
            </div>
            <div style="text-align:right;">
                <div class="job-salary" style="font-size:1.05rem; padding:7px 14px;"><?= e($salaryLabel) ?></div>
                <?php if ($currentUser && $currentUser['role'] === 'candidate'): ?>
                    <form method="post" class="mt-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_save">
                        <button type="submit" class="btn btn-outline btn-sm">
                            <?= $isSaved ? 'Đã lưu tin' : 'Lưu tin này' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container detail-layout">
    <div>
        <?php if ((int)$job['fraud_flag'] === 1): ?>
            <div class="alert alert-danger mb-3">
                <span>
                    <strong>Cảnh báo an toàn:</strong> Hệ thống phát hiện nội dung có từ khóa rủi ro lừa đảo
                    (<em><?= e($job['fraud_keywords_matched']) ?></em>).
                    Tuyệt đối không chuyển tiền, đặt cọc hoặc giao giấy tờ gốc!
                </span>
            </div>
        <?php endif; ?>

        <div class="card mb-3">
            <h2 style="margin-top:0; font-size:1.2rem;">Thông tin chi tiết công việc</h2>
            <div class="grid-2 mb-3">
                <div><strong>Ngành nghề:</strong> <?= e($job['category_name']) ?></div>
                <div><strong>Số lượng tuyển:</strong> <?= (int)$job['positions_count'] ?> người</div>
                <div><strong>Địa điểm làm việc:</strong> <?= e($job['work_address']) ?> (<?= e($locationLabel) ?>)</div>
                <div><strong>Hạn nộp hồ sơ:</strong> <?= $job['deadline'] ? e(date('d/m/Y', strtotime($job['deadline']))) : 'Tuyển liên tục' ?></div>
                <div><strong>Ngày làm việc:</strong> <?= e($job['work_days']) ?></div>
                <div><strong>Ghi chú ca làm:</strong> <?= e($job['shift_note'] ?: 'Trao đổi khi phỏng vấn') ?></div>
            </div>

            <div class="mb-3">
                <strong>Khung ca làm việc:</strong>
                <div class="shift-pills mt-1">
                    <?php foreach ($jobShifts as $s): ?>
                        <span class="shift-pill"><?= e($s['name']) ?> (<?= e($s['time_range']) ?>)</span>
                    <?php endforeach; ?>
                </div>
            </div>

            <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">

            <h3 style="font-size:1.05rem;">Mô tả công việc</h3>
            <p style="white-space:pre-line;"><?= e($job['description']) ?></p>

            <?php if (!empty($job['requirements'])): ?>
                <h3 style="font-size:1.05rem;">Yêu cầu ứng viên</h3>
                <p style="white-space:pre-line;"><?= e($job['requirements']) ?></p>
            <?php endif; ?>

            <?php if (!empty($job['benefits'])): ?>
                <h3 style="font-size:1.05rem;">Quyền lợi &amp; Chế độ</h3>
                <p style="white-space:pre-line;"><?= e($job['benefits']) ?></p>
            <?php endif; ?>
        </div>

        <div class="card mb-3">
            <h3 style="margin-top:0; font-size:1.1rem;">Vị trí nơi làm việc &amp; Chỉ đường</h3>
            <p class="text-small text-muted mb-2">
                <strong>Địa chỉ:</strong> <?= e($job['work_address']) ?> (<?= e($locationLabel) ?>)
            </p>
            <?php if (!empty($job['latitude']) && !empty($job['longitude'])): ?>
                <?php $gmapsDirUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($job['latitude'] . ',' . $job['longitude']); ?>
                <div class="map-toolbar">
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" id="calcDistBtn" class="btn btn-outline btn-sm">Tính khoảng cách từ vị trí của bạn</button>
                        <a href="<?= e($gmapsDirUrl) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Chỉ đường Google Maps</a>
                    </div>
                    <span class="coord-pill"><?= e((string)$job['latitude'] . ', ' . (string)$job['longitude']) ?></span>
                </div>
                <div id="jobDetailMap" class="map-box map-box-sm"></div>
                <div class="text-small text-muted mt-2" id="jobDistInfo">Bấm "Tính khoảng cách từ vị trí của bạn" để xem quãng đường từ chỗ ở/trường học của bạn.</div>
            <?php else: ?>
                <?php $gmapsSearchUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($job['work_address'] . ', Vĩnh Long'); ?>
                <p class="text-small text-muted">Nhà tuyển dụng chưa ghim tọa độ cụ thể, bạn có thể tìm đường theo địa chỉ:</p>
                <a href="<?= e($gmapsSearchUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Tìm địa chỉ trên Google Maps</a>
            <?php endif; ?>
        </div>

        <div class="card mb-3">
            <h3 style="margin-top:0; font-size:1.1rem;">Thông tin cơ sở tuyển dụng</h3>
            <p>
                <strong><?= e($job['company_name']) ?></strong>
                <?php if ($job['business_type']): ?>
                    <span class="text-muted">(<?= e($job['business_type']) ?>)</span>
                <?php endif; ?>
            </p>
            <?php if ($job['company_desc']): ?>
                <p class="text-muted text-small"><?= e($job['company_desc']) ?></p>
            <?php endif; ?>
            <div class="text-small text-muted">
                <div><strong>Địa chỉ:</strong> <?= e($job['company_address'] ?: $job['work_address']) ?></div>
                <div><strong>Người liên hệ:</strong> <?= e($job['employer_contact_name']) ?> — <?= e($job['employer_phone'] ?: $job['employer_email']) ?></div>
            </div>
        </div>

        <div class="card" id="comments">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
                <h3 style="margin:0; font-size:1.1rem;">Bình luận &amp; Hỏi đáp (<?= count($comments) ?>)</h3>
                <?php if ($avgRating !== null): ?>
                    <span class="badge badge-warning">Đánh giá: <?= number_format($avgRating, 1) ?>/5 ★ (<?= $ratingCount ?> lượt)</span>
                <?php endif; ?>
            </div>

            <?php if ($currentUser): ?>
                <form method="post" class="mb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_comment">
                    <?php if ($currentUser['role'] === 'candidate'): ?>
                        <div class="form-group">
                            <label for="comment_rating">Đánh giá (tùy chọn)</label>
                            <select id="comment_rating" name="rating" class="form-control" style="max-width:240px;">
                                <option value="">-- Không đánh giá sao --</option>
                                <option value="5">★★★★★ (5/5 - Rất uy tín)</option>
                                <option value="4">★★★★☆ (4/5 - Tốt)</option>
                                <option value="3">★★★☆☆ (3/5 - Bình thường)</option>
                                <option value="2">★★☆☆☆ (2/5 - Cần lưu ý)</option>
                                <option value="1">★☆☆☆☆ (1/5 - Nghi ngờ / Không tốt)</option>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="comment_content">Nội dung bình luận hoặc câu hỏi cho nhà tuyển dụng</label>
                        <textarea id="comment_content" name="content" class="form-control" maxlength="1000" required placeholder="VD: Quán có hỗ trợ xoay ca mùa thi không ạ?"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Gửi bình luận</button>
                </form>
            <?php else: ?>
                <div class="alert alert-info mb-3">
                    <span><a href="<?= e(url('login.php')) ?>"><strong>Đăng nhập</strong></a> để đặt câu hỏi, bình luận hoặc chia sẻ đánh giá về tin tuyển dụng này.</span>
                </div>
            <?php endif; ?>

            <?php if (empty($comments)): ?>
                <p class="text-small text-muted mb-0">Chưa có bình luận nào. Hãy là người đầu tiên đặt câu hỏi hoặc nhận xét!</p>
            <?php else: ?>
                <div class="comment-list">
                    <?php foreach ($comments as $cm): ?>
                        <?php
                        $isOwner = (int)$cm['user_id'] === (int)$job['employer_id'];
                        $canDelete = $currentUser && ($currentUser['role'] === 'admin' || (int)$currentUser['id'] === (int)$cm['user_id']);
                        $itemClasses = 'comment-item';
                        if ((int)$cm['is_hidden'] === 1) {
                            $itemClasses .= ' comment-hidden';
                        } elseif ((int)$cm['fraud_flag'] === 1) {
                            $itemClasses .= ' comment-flagged';
                        }
                        ?>
                        <div class="<?= $itemClasses ?>">
                            <div class="comment-header">
                                <div class="comment-meta">
                                    <strong><?= e($cm['author_name']) ?></strong>
                                    <?php if ($isOwner): ?>
                                        <span class="badge badge-primary">Chủ tin</span>
                                    <?php else: ?>
                                        <span class="badge badge-neutral"><?= e(role_label($cm['author_role'])) ?></span>
                                    <?php endif; ?>
                                    <?php if ($cm['rating'] !== null): ?>
                                        <span class="comment-rating" title="<?= (int)$cm['rating'] ?>/5 sao"><?= str_repeat('★', (int)$cm['rating']) . str_repeat('☆', max(0, 5 - (int)$cm['rating'])) ?></span>
                                    <?php endif; ?>
                                    <?php if ((int)$cm['is_hidden'] === 1): ?>
                                        <span class="badge badge-neutral">Đã ẩn</span>
                                    <?php endif; ?>
                                    <?php if ((int)$cm['fraud_flag'] === 1): ?>
                                        <span class="badge badge-danger">
                                            Cảnh báo từ khóa<?= $isAdminViewer ? ': ' . e($cm['fraud_keywords_matched']) : '' ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="text-small text-muted"><?= e(date('d/m/Y H:i', strtotime($cm['created_at']))) ?></span>
                                </div>
                                <?php if ($canDelete): ?>
                                    <div class="comment-actions">
                                        <?php if ($isAdminViewer): ?>
                                            <form method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_hide_comment">
                                                <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                                <button type="submit" class="btn btn-outline btn-sm" style="padding:2px 8px;"><?= (int)$cm['is_hidden'] === 1 ? 'Hiện' : 'Ẩn' ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" onsubmit="return confirm('Xóa bình luận này?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_comment">
                                            <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" style="padding:2px 8px;">Xóa</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <p class="comment-body"><?= e($cm['content']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <aside>
        <div class="card mb-3">
            <h3 style="margin-top:0; font-size:1.12rem;">Ứng tuyển công việc này</h3>

            <?php if (!$currentUser): ?>
                <p class="text-muted text-small">Đăng nhập bằng tài khoản <strong>Ứng viên (Sinh viên)</strong> để nộp CV trực tuyến hoặc đính kèm file PDF/DOCX.</p>
                <a href="<?= e(url('login.php')) ?>" class="btn btn-primary btn-block">Đăng nhập để ứng tuyển</a>
                <a href="<?= e(url('register.php')) ?>" class="btn btn-outline btn-block mt-2">Đăng ký tài khoản Sinh viên</a>
            <?php elseif ($currentUser['role'] !== 'candidate'): ?>
                <div class="alert alert-info">
                    <span>Bạn đang đăng nhập với vai trò <strong><?= e(role_label($currentUser['role'])) ?></strong>. Chức năng nộp CV chỉ dành cho tài khoản Ứng viên.</span>
                </div>
            <?php elseif ($existingApp): ?>
                <?php $appBadge = application_status_badge($existingApp['status']); ?>
                <div class="alert alert-success mb-2">
                    <span>Bạn đã nộp hồ sơ vào ngày <?= e(date('d/m/Y H:i', strtotime($existingApp['created_at']))) ?>.</span>
                </div>
                <p class="text-small">Trạng thái hiện tại: <span class="badge <?= e($appBadge['class']) ?>"><?= e($appBadge['label']) ?></span></p>
                <?php if (!empty($existingApp['employer_note'])): ?>
                    <div class="card" style="background:#f8fafc; padding:12px;">
                        <strong class="text-small">Phản hồi từ Nhà tuyển dụng:</strong>
                        <p class="text-small mb-2 mt-1"><?= e($existingApp['employer_note']) ?></p>
                    </div>
                <?php endif; ?>
                <a href="<?= e(url('candidate/applications.php')) ?>" class="btn btn-outline btn-block mt-2">Xem lịch sử ứng tuyển</a>
            <?php elseif ($job['status'] !== 'approved'): ?>
                <div class="alert alert-warning">
                    <span>Tin tuyển dụng này hiện chưa được duyệt hoặc đã đóng nên không nhận hồ sơ.</span>
                </div>
            <?php else: ?>
                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="apply">

                    <div class="form-group">
                        <label for="cover_letter">Lời nhắn giới thiệu &amp; lịch rảnh của bạn *</label>
                        <textarea id="cover_letter" name="cover_letter" class="form-control" required placeholder="VD: Em là sinh viên ĐH SPKT Vĩnh Long, rảnh các ca chiều T2-T4-T6 và cuối tuần..."></textarea>
                    </div>

                    <?php if ($candProfile && !empty($candProfile['cv_file_path'])): ?>
                        <div class="form-group">
                            <label class="check-item">
                                <input type="checkbox" name="use_profile_cv" value="1" checked>
                                <span>Dùng file CV đã lưu trong hồ sơ (<a href="<?= e(url($candProfile['cv_file_path'])) ?>" target="_blank">Xem CV</a>)</span>
                            </label>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="cv_file">Hoặc tải lên tệp CV mới (PDF/DOC/DOCX, &le; 5MB)</label>
                        <input type="file" id="cv_file" name="cv_file" class="form-control" accept=".pdf,.doc,.docx">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Gửi hồ sơ ứng tuyển</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card" style="border-color: #fecaca; background: #fffbfb;">
            <h3 style="margin-top:0; font-size:1.05rem; color: var(--danger);">Cảnh báo an toàn &amp; Báo cáo lừa đảo</h3>
            <p class="text-small text-muted">
                Tuyệt đối <strong>không đóng phí, đặt cọc, mua đồng phục trước hoặc giao giấy tờ gốc</strong> khi đi xin việc part-time. Nếu phát hiện dấu hiệu lừa đảo, hãy báo cáo ngay cho Admin.
            </p>

            <?php if (!$currentUser): ?>
                <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm btn-block">Đăng nhập để báo cáo tin này</a>
            <?php elseif ((int)$currentUser['id'] === (int)$job['employer_id']): ?>
                <p class="text-small text-muted mb-0">Đây là tin tuyển dụng do bạn đăng.</p>
            <?php elseif (!in_array($job['status'], ['approved', 'pending'], true)): ?>
                <p class="text-small text-muted mb-0">Tin này đã được gỡ bỏ hoặc đã đóng nên không nhận báo cáo mới.</p>
            <?php elseif ($hasOpenReport): ?>
                <div class="alert alert-warning">
                    <span>Bạn đã gửi báo cáo cho tin này. Quản trị viên đang kiểm tra.</span>
                </div>
            <?php else: ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="report">
                    <div class="form-group">
                        <label for="rep_reason">Dấu hiệu vi phạm</label>
                        <select id="rep_reason" name="reason" class="form-control" required>
                            <option value="">-- Chọn lý do --</option>
                            <?php foreach ($reportReasons as $val => $label): ?>
                                <option value="<?= e($val) ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="rep_details">Mô tả thêm (tùy chọn)</label>
                        <textarea id="rep_details" name="details" class="form-control" maxlength="1000" style="min-height:70px;" placeholder="Ghi rõ thông tin bạn phát hiện..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-danger btn-sm btn-block">Gửi báo cáo cho Admin</button>
                </form>
            <?php endif; ?>
        </div>
    </aside>
</div>

<?php if (!empty($job['latitude']) && !empty($job['longitude'])): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.VLMap) {
        window.VLMap.initJobDetailMap({
            mapId: 'jobDetailMap',
            lat: <?= json_encode((float)$job['latitude']) ?>,
            lng: <?= json_encode((float)$job['longitude']) ?>,
            title: <?= json_encode((string)$job['title'], JSON_UNESCAPED_UNICODE) ?>,
            company: <?= json_encode((string)$job['company_name'], JSON_UNESCAPED_UNICODE) ?>,
            address: <?= json_encode((string)$job['work_address'], JSON_UNESCAPED_UNICODE) ?>,
            calcBtnId: 'calcDistBtn',
            distInfoId: 'jobDistInfo',
        });
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

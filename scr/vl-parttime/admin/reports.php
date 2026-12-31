<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['admin']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'resolve_report') {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $resolution = (string)($_POST['resolution'] ?? '');
        $adminNote = trim((string)($_POST['admin_note'] ?? ''));

        if ($reportId > 0 && in_array($resolution, ['reject_job', 'reject_and_lock', 'dismiss'], true)) {
            $repStmt = $pdo->prepare('SELECT r.id, r.job_id, j.employer_id FROM job_reports r INNER JOIN jobs j ON j.id = r.job_id WHERE r.id = ? LIMIT 1');
            $repStmt->execute([$reportId]);
            $repRow = $repStmt->fetch();

            if (!$repRow) {
                set_flash('danger', 'Không tìm thấy báo cáo cần xử lý.');
            } elseif ($resolution === 'reject_job' || $resolution === 'reject_and_lock') {
                $targetJobId = (int)$repRow['job_id'];
                $targetEmployerId = (int)$repRow['employer_id'];
                $pdo->beginTransaction();
                try {
                    $noteText = $adminNote !== '' ? $adminNote : 'Gỡ tin do vi phạm / có dấu hiệu lừa đảo.';
                    $pdo->prepare("UPDATE jobs SET status = 'rejected', moderation_note = ?, moderated_by = ?, moderated_at = NOW() WHERE id = ?")
                        ->execute([$noteText, (int)$user['id'], $targetJobId]);
                    $pdo->prepare("UPDATE job_reports SET status = 'resolved', admin_note = ?, resolved_by = ?, resolved_at = NOW() WHERE job_id = ? AND status = 'open'")
                        ->execute([$noteText, (int)$user['id'], $targetJobId]);

                    if ($resolution === 'reject_and_lock' && $targetEmployerId !== (int)$user['id']) {
                        $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = ? AND role <> ?')
                            ->execute([$targetEmployerId, 'admin']);
                        $msg = 'Đã gỡ tin vi phạm, đóng mọi báo cáo liên quan và khóa tài khoản Nhà tuyển dụng.';
                    } else {
                        $msg = 'Đã gỡ tin vi phạm và đánh dấu tất cả báo cáo liên quan là đã xử lý.';
                    }
                    $pdo->commit();
                    set_flash('success', $msg);
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    set_flash('danger', 'Không thể xử lý báo cáo: ' . $e->getMessage());
                }
            } else {
                $pdo->prepare("UPDATE job_reports SET status = 'dismissed', admin_note = ?, resolved_by = ?, resolved_at = NOW() WHERE id = ?")
                    ->execute([$adminNote !== '' ? $adminNote : 'Tin không vi phạm sau khi kiểm tra.', (int)$user['id'], $reportId]);
                set_flash('info', 'Đã bỏ qua báo cáo.');
            }
        }
    } elseif ($action === 'add_keyword') {
        $kw = trim((string)($_POST['keyword'] ?? ''));
        $sev = ($_POST['severity'] ?? 'high') === 'medium' ? 'medium' : 'high';
        if (mb_strlen($kw, 'UTF-8') < 2) {
            set_flash('danger', 'Từ khóa cảnh báo phải có ít nhất 2 ký tự.');
        } else {
            $kwLower = mb_strtolower($kw, 'UTF-8');
            $stmt = $pdo->prepare('INSERT IGNORE INTO fraud_keywords (keyword, severity) VALUES (?, ?)');
            $stmt->execute([$kwLower, $sev]);
            if ($stmt->rowCount() > 0) {
                $flagged = rescan_all_jobs_for_fraud($pdo);
                set_flash('success', 'Đã thêm từ khóa "' . $kwLower . '" và quét lại toàn bộ tin (' . $flagged . ' tin bị gắn cờ).');
            } else {
                set_flash('warning', 'Từ khóa "' . $kwLower . '" đã tồn tại trong từ điển.');
            }
        }
    } elseif ($action === 'delete_keyword') {
        $kwId = (int)($_POST['keyword_id'] ?? 0);
        if ($kwId > 0) {
            $pdo->prepare('DELETE FROM fraud_keywords WHERE id = ?')->execute([$kwId]);
            $flagged = rescan_all_jobs_for_fraud($pdo);
            set_flash('info', 'Đã xóa từ khóa và quét lại toàn bộ tin (' . $flagged . ' tin bị gắn cờ).');
        }
    } elseif ($action === 'rescan_jobs') {
        $flagged = rescan_all_jobs_for_fraud($pdo);
        set_flash('success', 'Đã quét lại toàn bộ tin đang chờ duyệt/hiển thị. Hiện có ' . $flagged . ' tin có cờ cảnh báo.');
    } elseif ($action === 'toggle_hide_comment') {
        $cmtId = (int)($_POST['comment_id'] ?? 0);
        if ($cmtId > 0) {
            $pdo->prepare('UPDATE job_comments SET is_hidden = IF(is_hidden = 1, 0, 1) WHERE id = ?')->execute([$cmtId]);
            set_flash('success', 'Đã cập nhật trạng thái hiển thị bình luận.');
        }
    } elseif ($action === 'delete_comment') {
        $cmtId = (int)($_POST['comment_id'] ?? 0);
        if ($cmtId > 0) {
            $pdo->prepare('DELETE FROM job_comments WHERE id = ?')->execute([$cmtId]);
            set_flash('info', 'Đã xóa bình luận.');
        }
    }

    redirect('admin/reports.php');
}

$reports = $pdo->query("
    SELECT r.*, j.title AS job_title, j.status AS job_status, ep.company_name, u.full_name AS reporter_name
    FROM job_reports r
    INNER JOIN jobs j ON j.id = r.job_id
    INNER JOIN employer_profiles ep ON ep.user_id = j.employer_id
    INNER JOIN users u ON u.id = r.reporter_id
    ORDER BY (r.status = 'open') DESC, r.created_at DESC
")->fetchAll();

$keywords = $pdo->query('SELECT * FROM fraud_keywords ORDER BY severity DESC, id DESC')->fetchAll();

$recentComments = $pdo->query("
    SELECT jc.*, j.title AS job_title, u.full_name AS author_name, u.role AS author_role
    FROM job_comments jc
    INNER JOIN jobs j ON j.id = jc.job_id
    INNER JOIN users u ON u.id = jc.user_id
    ORDER BY jc.fraud_flag DESC, jc.created_at DESC
    LIMIT 20
")->fetchAll();

$pageTitle = 'Phòng chống lừa đảo & Báo cáo vi phạm';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Phòng chống Lừa đảo &amp; Xử lý Báo cáo</h1>
        <p>Xử lý phản ánh của sinh viên, quản lý bình luận và cập nhật bộ từ khóa tự động (hỗ trợ cả tiếng Việt không dấu).</p>
    </div>
</div>

<div class="container detail-layout">
    <div>
        <h2 style="margin-top:0; font-size:1.25rem;">Danh sách báo cáo từ người dùng</h2>
        <?php if (empty($reports)): ?>
            <div class="card text-muted mb-4">Chưa có báo cáo vi phạm nào.</div>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:14px;" class="mb-4">
                <?php foreach ($reports as $rep): ?>
                    <?php
                    $repBadge = match ($rep['status']) {
                        'open' => ['label' => 'Đang chờ xử lý', 'class' => 'badge-danger'],
                        'resolved' => ['label' => 'Đã gỡ tin vi phạm', 'class' => 'badge-success'],
                        default => ['label' => 'Đã bỏ qua', 'class' => 'badge-neutral'],
                    };
                    ?>
                    <div class="card">
                        <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                            <strong><a href="<?= e(url('job-detail.php?id=' . (int)$rep['job_id'])) ?>" target="_blank"><?= e($rep['job_title']) ?></a></strong>
                            <span class="badge <?= e($repBadge['class']) ?>"><?= e($repBadge['label']) ?></span>
                        </div>
                        <div class="text-small text-muted mt-1">
                            Cơ sở: <?= e($rep['company_name']) ?> &bull; Người báo cáo: <?= e($rep['reporter_name']) ?> &bull; <?= e(date('d/m/Y H:i', strtotime($rep['created_at']))) ?>
                        </div>
                        <div class="mt-2">
                            <strong>Lý do:</strong> <span style="color:var(--danger);"><?= e($rep['reason']) ?></span>
                            <?php if (!empty($rep['details'])): ?>
                                <p class="text-small text-muted mt-1 mb-2"><?= e($rep['details']) ?></p>
                            <?php endif; ?>
                        </div>

                        <?php if ($rep['status'] === 'open'): ?>
                            <form method="post" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;" class="mt-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="resolve_report">
                                <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                <input type="text" name="admin_note" class="form-control" style="flex:1; min-width:200px;" placeholder="Ghi chú xử lý...">
                                <button type="submit" name="resolution" value="reject_job" class="btn btn-danger btn-sm">Gỡ tin</button>
                                <button type="submit" name="resolution" value="reject_and_lock" class="btn btn-danger btn-sm" onclick="return confirm('Gỡ tin vi phạm VÀ khóa tài khoản Nhà tuyển dụng này?');">Gỡ tin &amp; Khóa NTD</button>
                                <button type="submit" name="resolution" value="dismiss" class="btn btn-outline btn-sm">Bỏ qua</button>
                            </form>
                        <?php elseif (!empty($rep['admin_note'])): ?>
                            <div class="text-small text-muted">Ghi chú xử lý: <?= e($rep['admin_note']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 style="font-size:1.25rem;">Kiểm duyệt bình luận gần đây</h2>
        <?php if (empty($recentComments)): ?>
            <div class="card text-muted">Chưa có bình luận nào trên hệ thống.</div>
        <?php else: ?>
            <div class="comment-list" style="margin-top:0;">
                <?php foreach ($recentComments as $cm): ?>
                    <?php
                    $cls = 'comment-item';
                    if ((int)$cm['is_hidden'] === 1) {
                        $cls .= ' comment-hidden';
                    } elseif ((int)$cm['fraud_flag'] === 1) {
                        $cls .= ' comment-flagged';
                    }
                    ?>
                    <div class="<?= $cls ?>">
                        <div class="comment-header">
                            <div class="comment-meta">
                                <strong><?= e($cm['author_name']) ?></strong>
                                <span class="badge badge-neutral"><?= e(role_label($cm['author_role'])) ?></span>
                                <?php if ((int)$cm['fraud_flag'] === 1): ?>
                                    <span class="badge badge-danger">Cảnh báo: <?= e($cm['fraud_keywords_matched']) ?></span>
                                <?php endif; ?>
                                <?php if ((int)$cm['is_hidden'] === 1): ?>
                                    <span class="badge badge-neutral">Đã ẩn</span>
                                <?php endif; ?>
                                <span class="text-small text-muted"><?= e(date('d/m/Y H:i', strtotime($cm['created_at']))) ?></span>
                            </div>
                            <div class="comment-actions">
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_hide_comment">
                                    <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm" style="padding:2px 8px;"><?= (int)$cm['is_hidden'] === 1 ? 'Hiện' : 'Ẩn' ?></button>
                                </form>
                                <form method="post" onsubmit="return confirm('Xóa vĩnh viễn bình luận này?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_comment">
                                    <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" style="padding:2px 8px;">Xóa</button>
                                </form>
                            </div>
                        </div>
                        <div class="text-small text-muted mt-1">
                            Trên tin: <a href="<?= e(url('job-detail.php?id=' . (int)$cm['job_id'] . '#comments')) ?>" target="_blank"><?= e($cm['job_title']) ?></a>
                        </div>
                        <p class="comment-body"><?= e($cm['content']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <aside class="card">
        <h3 style="margin-top:0; font-size:1.1rem;">Từ điển từ khóa cảnh báo</h3>
        <p class="text-small text-muted">
            Hệ thống tự động quét (cả tiếng Việt không dấu &amp; ký tự chen ngang) và gắn cờ <code>fraud_flag</code> cho tin đăng lẫn bình luận.
        </p>

        <form method="post" class="mb-2">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_keyword">
            <div class="form-group">
                <label for="kw_input">Thêm từ khóa nghi ngờ</label>
                <input type="text" id="kw_input" name="keyword" class="form-control" minlength="2" placeholder="VD: phí giữ chỗ" required>
            </div>
            <div class="form-group">
                <label for="kw_sev">Mức độ</label>
                <select id="kw_sev" name="severity" class="form-control">
                    <option value="high">Nguy cơ cao</option>
                    <option value="medium">Cần lưu ý</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm btn-block">+ Thêm từ khóa &amp; quét lại tin</button>
        </form>

        <form method="post" class="mb-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="rescan_jobs">
            <button type="submit" class="btn btn-outline btn-sm btn-block">Quét lại toàn bộ tin ngay</button>
        </form>

        <div style="display:flex; flex-direction:column; gap:6px;">
            <?php foreach ($keywords as $kw): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 10px; border:1px solid var(--border); border-radius:8px;">
                    <span class="text-small">
                        <strong><?= e($kw['keyword']) ?></strong>
                        <span class="badge <?= $kw['severity'] === 'high' ? 'badge-danger' : 'badge-warning' ?>"><?= $kw['severity'] === 'high' ? 'Cao' : 'TB' ?></span>
                    </span>
                    <form method="post" onsubmit="return confirm('Xóa từ khóa này và quét lại các tin?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_keyword">
                        <input type="hidden" name="keyword_id" value="<?= (int)$kw['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm" style="padding:2px 8px;">&times;</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </aside>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

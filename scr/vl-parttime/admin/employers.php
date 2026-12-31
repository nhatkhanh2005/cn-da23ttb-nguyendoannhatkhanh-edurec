<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['admin']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $empUserId = (int)($_POST['user_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $note = trim((string)($_POST['verification_note'] ?? ''));

    if ($empUserId > 0 && in_array($action, ['verify', 'reject'], true)) {
        $newStatus = $action === 'verify' ? 'verified' : 'rejected';
        if ($note === '' && $action === 'verify') {
            $note = 'Đã kiểm tra thông tin cơ sở kinh doanh hợp lệ tại Vĩnh Long.';
        }
        $upd = $pdo->prepare('
            UPDATE employer_profiles
            SET verification_status = ?, verification_note = ?, verified_at = NOW(), verified_by = ?
            WHERE user_id = ?
        ');
        $upd->execute([$newStatus, $note, (int)$user['id'], $empUserId]);
        set_flash('success', 'Đã cập nhật trạng thái xác thực Nhà tuyển dụng.');
    }
    redirect('admin/employers.php');
}

$employers = $pdo->query("
    SELECT ep.*, u.full_name, u.email, u.phone, u.is_active, d.name AS district_name,
           (SELECT COUNT(*) FROM jobs j WHERE j.employer_id = u.id) AS total_jobs
    FROM employer_profiles ep
    INNER JOIN users u ON u.id = ep.user_id
    LEFT JOIN districts d ON d.id = ep.district_id
    ORDER BY (ep.verification_status = 'pending') DESC, u.created_at DESC
")->fetchAll();

$pageTitle = 'Xác thực Nhà tuyển dụng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Xác thực tài khoản Nhà tuyển dụng</h1>
        <p>Đối chiếu Mã số thuế / Giấy phép kinh doanh để cấp huy hiệu uy tín cho cơ sở tại Vĩnh Long.</p>
    </div>
</div>

<div class="container">
    <div style="display:flex; flex-direction:column; gap:14px;">
        <?php foreach ($employers as $emp): ?>
            <?php $badge = verification_badge($emp['verification_status']); ?>
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px;">
                    <div>
                        <h3 style="margin:0 0 4px;">
                            <?= e($emp['company_name']) ?>
                            <span class="badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span>
                        </h3>
                        <div class="text-small text-muted">
                            Liên hệ: <strong><?= e($emp['full_name']) ?></strong> &bull; <?= e($emp['phone'] ?: '-') ?> &bull; <?= e($emp['email']) ?>
                        </div>
                        <div class="text-small mt-1">
                            <strong>MST / GPKD:</strong> <code><?= e($emp['tax_or_license_code'] ?: 'Chưa cung cấp') ?></code> &bull;
                            <strong>Khu vực:</strong> <?= e($emp['district_name'] ?: '-') ?> &bull;
                            <strong>Địa chỉ:</strong> <?= e($emp['address'] ?: '-') ?> &bull;
                            <strong>Số tin:</strong> <?= (int)$emp['total_jobs'] ?>
                        </div>
                    </div>
                </div>

                <form method="post" class="mt-3" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$emp['user_id'] ?>">
                    <input type="text" name="verification_note" class="form-control" style="flex:1; min-width:240px;" value="<?= e($emp['verification_note']) ?>" placeholder="Ghi chú xác thực...">
                    <button type="submit" name="action" value="verify" class="btn btn-success btn-sm">Cấp xác thực uy tín</button>
                    <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">Từ chối xác thực</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

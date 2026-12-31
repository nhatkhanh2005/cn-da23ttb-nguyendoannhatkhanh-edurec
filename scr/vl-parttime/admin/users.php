<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['admin']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $targetId = (int)($_POST['target_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');

    if ($targetId === (int)$user['id']) {
        set_flash('warning', 'Bạn không thể tự khóa tài khoản Quản trị viên đang đăng nhập.');
    } elseif ($targetId > 0 && in_array($action, ['lock', 'unlock'], true)) {
        $newState = $action === 'unlock' ? 1 : 0;
        $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$newState, $targetId]);
        set_flash('success', $newState === 1 ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản vi phạm.');
    }
    redirect('admin/users.php');
}

$roleFilter = (string)($_GET['role'] ?? 'all');
$where = '1=1';
$params = [];
if (in_array($roleFilter, ['candidate', 'employer', 'admin'], true)) {
    $where = 'u.role = ?';
    $params[] = $roleFilter;
}

$stmt = $pdo->prepare("
    SELECT u.*, ep.company_name, ep.verification_status, cp.school_name
    FROM users u
    LEFT JOIN employer_profiles ep ON ep.user_id = u.id
    LEFT JOIN candidate_profiles cp ON cp.user_id = u.id
    WHERE $where
    ORDER BY u.created_at DESC
");
$stmt->execute($params);
$usersList = $stmt->fetchAll();

$pageTitle = 'Quản lý người dùng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h1>Quản lý tài khoản Người dùng</h1>
            <p>Quản trị viên có thể kiểm tra và khóa các tài khoản có hành vi vi phạm hoặc lừa đảo.</p>
        </div>
        <div style="display:flex; gap:6px;">
            <a href="<?= e(url('admin/users.php?role=all')) ?>" class="btn btn-sm <?= $roleFilter === 'all' ? 'btn-primary' : 'btn-outline' ?>">Tất cả</a>
            <a href="<?= e(url('admin/users.php?role=candidate')) ?>" class="btn btn-sm <?= $roleFilter === 'candidate' ? 'btn-primary' : 'btn-outline' ?>">Ứng viên</a>
            <a href="<?= e(url('admin/users.php?role=employer')) ?>" class="btn btn-sm <?= $roleFilter === 'employer' ? 'btn-primary' : 'btn-outline' ?>">Nhà tuyển dụng</a>
            <a href="<?= e(url('admin/users.php?role=admin')) ?>" class="btn btn-sm <?= $roleFilter === 'admin' ? 'btn-primary' : 'btn-outline' ?>">Admin</a>
        </div>
    </div>
</div>

<div class="container">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID &amp; Họ tên</th>
                    <th>Email / SĐT</th>
                    <th>Vai trò</th>
                    <th>Thông tin bổ sung</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usersList as $u): ?>
                    <tr>
                        <td>
                            <strong>#<?= (int)$u['id'] ?> — <?= e($u['full_name']) ?></strong>
                            <div class="text-small text-muted">Tạo: <?= e(date('d/m/Y', strtotime($u['created_at']))) ?></div>
                        </td>
                        <td class="text-small">
                            <div><?= e($u['email']) ?></div>
                            <div class="text-muted"><?= e($u['phone'] ?: '-') ?></div>
                        </td>
                        <td><span class="user-role-tag role-<?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span></td>
                        <td class="text-small">
                            <?php if ($u['role'] === 'employer'): ?>
                                <?= e($u['company_name'] ?: '-') ?>
                            <?php elseif ($u['role'] === 'candidate'): ?>
                                <?= e($u['school_name'] ?: 'Chưa cập nhật trường') ?>
                            <?php else: ?>
                                Quản trị hệ thống
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)$u['is_active'] === 1): ?>
                                <span class="badge badge-success">Đang hoạt động</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Đã bị khóa</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="target_id" value="<?= (int)$u['id'] ?>">
                                    <?php if ((int)$u['is_active'] === 1): ?>
                                        <button type="submit" name="action" value="lock" class="btn btn-danger btn-sm">Khóa TK</button>
                                    <?php else: ?>
                                        <button type="submit" name="action" value="unlock" class="btn btn-success btn-sm">Mở khóa</button>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <span class="text-small text-muted">Đang đăng nhập</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

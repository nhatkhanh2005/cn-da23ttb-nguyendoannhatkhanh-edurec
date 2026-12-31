<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(dashboard_path_for_role(current_user()['role']));
}

$error = '';
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } else {
        $stmt = db()->prepare('SELECT id, full_name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Email hoặc mật khẩu không chính xác.';
        } elseif ((int)$user['is_active'] !== 1) {
            $error = 'Tài khoản của bạn đã bị khóa bởi Quản trị viên. Vui lòng liên hệ hỗ trợ.';
        } else {
            login_user($user);
            set_flash('success', 'Đăng nhập thành công! Xin chào ' . $user['full_name'] . '.');
            redirect(dashboard_path_for_role($user['role']));
        }
    }
}

$pageTitle = 'Đăng nhập';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="auth-wrapper">
        <div class="card">
            <h1 style="margin-top: 0; font-size: 1.5rem;">Đăng nhập hệ thống</h1>
            <p class="text-muted text-small mb-3">
                Sử dụng chung cho tài khoản <strong>Ứng viên (Sinh viên)</strong>, <strong>Nhà tuyển dụng</strong> và <strong>Quản trị viên (Admin)</strong>.
            </p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger mb-3">
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="loginEmail">Địa chỉ Email</label>
                    <input type="email" id="loginEmail" name="email" class="form-control" value="<?= e($email) ?>" placeholder="Nhập địa chỉ email" autocomplete="off" required>
                </div>

                <div class="form-group">
                    <label for="loginPassword">Mật khẩu</label>
                    <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Nhập mật khẩu" autocomplete="new-password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block mt-2">Đăng nhập</button>
            </form>

            <p class="text-small text-muted mt-3 text-center">
                Chưa có tài khoản? <a href="<?= e(url('register.php')) ?>">Đăng ký tài khoản mới</a>
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

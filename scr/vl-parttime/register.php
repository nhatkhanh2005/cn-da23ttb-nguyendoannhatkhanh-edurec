<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(dashboard_path_for_role(current_user()['role']));
}

$pdo = db();
$districts = get_districts($pdo);

$role = ($_POST['role'] ?? $_GET['role'] ?? 'candidate') === 'employer' ? 'employer' : 'candidate';
$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$companyName = trim($_POST['company_name'] ?? '');
$districtId = (int)($_POST['district_id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if ($fullName === '') {
        $errors[] = 'Vui lòng nhập họ và tên.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s().]{8,20}$/', $phone)) {
        $errors[] = 'Số điện thoại không hợp lệ.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Địa chỉ email không hợp lệ.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Mật khẩu xác nhận không khớp.';
    }
    if ($role === 'employer' && $companyName === '') {
        $errors[] = 'Vui lòng nhập tên cơ sở kinh doanh / doanh nghiệp.';
    }
    if ($districtId > 0) {
        $validDistrictIds = array_map(fn($d) => (int)$d['id'], $districts);
        if (!in_array($districtId, $validDistrictIds, true)) {
            $districtId = 0;
        }
    }

    if (empty($errors)) {
        $existsStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $existsStmt->execute([$email]);
        if ($existsStmt->fetch()) {
            $errors[] = 'Email này đã được đăng ký trong hệ thống.';
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insUser = $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?, 1)');
            $insUser->execute([$fullName, $email, $phone, $hash, $role]);
            $userId = (int)$pdo->lastInsertId();

            if ($role === 'employer') {
                $insEmp = $pdo->prepare('INSERT INTO employer_profiles (user_id, company_name, district_id, verification_status) VALUES (?, ?, ?, ?)');
                $insEmp->execute([$userId, $companyName, $districtId > 0 ? $districtId : null, 'unverified']);
            } else {
                $insCand = $pdo->prepare('INSERT INTO candidate_profiles (user_id, district_id) VALUES (?, ?)');
                $insCand->execute([$userId, $districtId > 0 ? $districtId : null]);
            }

            $pdo->commit();

            login_user(['id' => $userId, 'role' => $role]);
            set_flash('success', 'Đăng ký tài khoản thành công! Hãy hoàn thiện hồ sơ để bắt đầu.');
            redirect($role === 'employer' ? 'employer/profile.php' : 'candidate/profile.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Không thể tạo tài khoản lúc này: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Đăng ký tài khoản';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width: 680px; margin: 34px auto;">
    <div class="card">
        <h1 style="margin-top: 0; font-size: 1.55rem;">Đăng ký tài khoản mới</h1>
        <p class="text-muted text-small mb-3">
            Chọn vai trò phù hợp để kết nối việc làm part-time an toàn tại tỉnh Vĩnh Long.
        </p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-3">
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div>• <?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" id="registerForm" autocomplete="off">
            <?= csrf_field() ?>

            <div class="form-group">
                <label>Bạn đăng ký với vai trò nào?</label>
                <div class="form-row">
                    <label class="check-item" style="padding: 12px;">
                        <input type="radio" name="role" value="candidate" <?= $role === 'candidate' ? 'checked' : '' ?> onchange="toggleEmployerFields()">
                        <div>
                            <strong>Ứng viên / Sinh viên</strong><br>
                            <small class="text-muted">Tìm việc theo ca, tạo CV, ứng tuyển</small>
                        </div>
                    </label>
                    <label class="check-item" style="padding: 12px;">
                        <input type="radio" name="role" value="employer" <?= $role === 'employer' ? 'checked' : '' ?> onchange="toggleEmployerFields()">
                        <div>
                            <strong>Nhà tuyển dụng</strong><br>
                            <small class="text-muted">Đăng tin, xác thực cơ sở, duyệt CV</small>
                        </div>
                    </label>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="full_name">Họ và tên người liên hệ *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($fullName) ?>" autocomplete="off" required>
                </div>
                <div class="form-group">
                    <label for="phone">Số điện thoại</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="<?= e($phone) ?>" placeholder="09xx xxx xxx" autocomplete="off">
                </div>
            </div>

            <div class="form-group" id="employerCompanyGroup" style="display: <?= $role === 'employer' ? 'block' : 'none' ?>;">
                <label for="company_name">Tên cơ sở kinh doanh / Cửa hàng / Doanh nghiệp *</label>
                <input type="text" id="company_name" name="company_name" class="form-control" value="<?= e($companyName) ?>" placeholder="VD: Quán Cà phê Sông Tiền Vĩnh Long">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Địa chỉ Email *</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" autocomplete="off" required>
                </div>
                <div class="form-group">
                    <label for="district_id">Khu vực tại Vĩnh Long</label>
                    <select id="district_id" name="district_id" class="form-control">
                        <option value="">-- Chọn khu vực --</option>
                        <?php foreach ($districts as $d): ?>
                            <option value="<?= (int)$d['id'] ?>" <?= $districtId === (int)$d['id'] ? 'selected' : '' ?>>
                                <?= e($d['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Mật khẩu (tối thiểu 6 ký tự) *</label>
                    <input type="password" id="password" name="password" class="form-control" autocomplete="new-password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="password_confirm">Nhập lại mật khẩu *</label>
                    <input type="password" id="password_confirm" name="password_confirm" class="form-control" autocomplete="new-password" required minlength="6">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block mt-2">Tạo tài khoản</button>
        </form>

        <p class="text-small text-muted mt-3 text-center">
            Đã có tài khoản? <a href="<?= e(url('login.php')) ?>">Đăng nhập ngay</a>
        </p>
    </div>
</div>

<script>
function toggleEmployerFields() {
    const selected = document.querySelector('input[name="role"]:checked')?.value;
    const group = document.getElementById('employerCompanyGroup');
    const input = document.getElementById('company_name');
    if (selected === 'employer') {
        group.style.display = 'block';
        input.setAttribute('required', 'required');
    } else {
        group.style.display = 'none';
        input.removeAttribute('required');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

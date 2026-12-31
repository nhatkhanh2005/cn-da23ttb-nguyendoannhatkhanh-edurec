<?php
declare(strict_types=1);

/**
 * Lấy thông tin người dùng hiện tại từ session & đồng bộ trạng thái active từ CSDL.
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cachedUser = null;
    if ($cachedUser !== null && (int)$cachedUser['id'] === (int)$_SESSION['user_id']) {
        return $cachedUser;
    }

    $stmt = db()->prepare('SELECT id, full_name, email, phone, role, is_active, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1) {
        logout_user();
        return null;
    }

    $cachedUser = $user;
    return $cachedUser;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Vui lòng đăng nhập để sử dụng chức năng này.');
        redirect('login.php');
    }
    return $user;
}

function require_role(array $allowedRoles): array
{
    $user = require_login();
    if (!in_array($user['role'], $allowedRoles, true)) {
        set_flash('danger', 'Bạn không có quyền truy cập khu vực này.');
        redirect(dashboard_path_for_role($user['role']));
    }
    return $user;
}

function dashboard_path_for_role(string $role): string
{
    return match ($role) {
        'admin' => 'admin/dashboard.php',
        'employer' => 'employer/dashboard.php',
        'candidate' => 'candidate/dashboard.php',
        default => 'index.php',
    };
}

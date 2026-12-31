<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$statusMessage = null;
$statusType = 'info';
$dbReady = false;

try {
    $pdoCheck = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $countUsers = (int)$pdoCheck->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $dbReady = $countUsers > 0;
} catch (Throwable $e) {
    $dbReady = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $sqlPath = APP_ROOT . '/database/schema_and_seed.sql';
        if (!file_exists($sqlPath)) {
            throw new RuntimeException('Không tìm thấy tệp database/schema_and_seed.sql');
        }

        $sqlRaw = file_get_contents($sqlPath);
        if ($sqlRaw === false) {
            throw new RuntimeException('Không đọc được tệp SQL.');
        }

        // Loại bỏ comment dòng -- để tách câu lệnh SQL an toàn (không dùng \R để tránh cắt nhầm byte UTF-8)
        $lines = preg_split('/\r\n|\r|\n/', $sqlRaw) ?: [];
        $cleanLines = [];
        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, '--')) {
                continue;
            }
            $cleanLines[] = $line;
        }
        $cleanSql = implode("\n", $cleanLines);

        $serverPdo = db_server();
        $statements = array_filter(array_map('trim', explode(';', $cleanSql)));
        foreach ($statements as $stmtSql) {
            if ($stmtSql !== '') {
                $serverPdo->exec($stmtSql);
            }
        }

        $dbReady = true;
        $statusType = 'success';
        $statusMessage = 'Khởi tạo cơ sở dữ liệu vl_parttime và dữ liệu mẫu thành công! Bạn có thể đăng nhập ngay.';
    } catch (Throwable $e) {
        $statusType = 'danger';
        $statusMessage = 'Lỗi khởi tạo CSDL: ' . $e->getMessage() . '. Hãy đảm bảo MySQL trong XAMPP đang chạy (Port ' . DB_PORT . ').';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cài đặt CSDL XAMPP | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="container" style="max-width: 720px; margin: 48px auto;">
    <div class="card">
        <div class="brand mb-3">
            <span class="brand-logo">VL</span>
            <span class="brand-text">
                <strong>VL-PartTime — Trình cài đặt CSDL XAMPP</strong>
                <small>Hệ thống hỗ trợ tìm kiếm việc làm part-time Vĩnh Long</small>
            </span>
        </div>

        <?php if ($statusMessage): ?>
            <div class="alert alert-<?= e($statusType) ?> mb-3">
                <span><?= e($statusMessage) ?></span>
            </div>
        <?php endif; ?>

        <p class="text-muted">
            Trang này giúp khởi tạo nhanh cơ sở dữ liệu <code><?= e(DB_NAME) ?></code> trên MySQL của XAMPP (<code><?= e(DB_HOST) ?>:<?= e(DB_PORT) ?></code>) cùng danh mục địa bàn Tỉnh Vĩnh Long mới (mô hình 2 cấp sau sáp nhập Vĩnh Long + Bến Tre + Trà Vinh), ca làm việc, từ khóa chống lừa đảo và tài khoản mẫu.
        </p>

        <div class="card mb-3" style="background: #f8fafc;">
            <strong>Trạng thái hiện tại:</strong>
            <?php if ($dbReady): ?>
                <span class="badge badge-success">CSDL đã sẵn sàng</span>
            <?php else: ?>
                <span class="badge badge-warning">Chưa có dữ liệu hoặc chưa kết nối được CSDL</span>
            <?php endif; ?>
        </div>

        <form method="post" class="mb-3">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary" onclick="return confirm('Thao tác này sẽ tạo mới / reset toàn bộ bảng và dữ liệu mẫu của vl_parttime. Tiếp tục?')">
                <?= $dbReady ? 'Khởi tạo lại dữ liệu mẫu (Reset DB)' : 'Khởi tạo Cơ sở dữ liệu ngay' ?>
            </button>
            <?php if ($dbReady): ?>
                <a href="<?= e(url('index.php')) ?>" class="btn btn-outline">Về trang chủ</a>
                <a href="<?= e(url('login.php')) ?>" class="btn btn-accent">Đi tới Đăng nhập</a>
            <?php endif; ?>
        </form>

        <p class="text-small text-muted">
            Lưu ý: Nếu chạy trên XAMPP, hãy bật cả <strong>Apache</strong> và <strong>MySQL</strong> trong XAMPP Control Panel. Bạn cũng có thể import thủ công tệp <code>database/schema_and_seed.sql</code> trong phpMyAdmin.
        </p>
    </div>
</div>
</body>
</html>

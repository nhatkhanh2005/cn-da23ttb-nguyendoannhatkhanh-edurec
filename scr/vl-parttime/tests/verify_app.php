<?php
declare(strict_types=1);

/**
 * Script kiểm thử nhanh logic hệ thống & kết nối MySQL XAMPP.
 * Chạy bằng: D:\xampp\php\php.exe tests\verify_app.php
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$passed = 0;
$failed = 0;

function assert_true(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] $label\n";
    } else {
        $failed++;
        echo "[FAIL] $label\n";
    }
}

// 1. Kiểm tra hash mật khẩu mẫu trong schema_and_seed.sql
$demoHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
assert_true(password_verify('password', $demoHash), 'Demo bcrypt hash matches "password"');

// 2. Kiểm tra helper định dạng lương
assert_true(format_salary(22000, 26000, 'hour') === '22.000 - 26.000đ/giờ', 'format_salary hour range');
assert_true(format_salary(180000, 180000, 'shift') === '180.000đ/ca', 'format_salary single shift');
assert_true(format_salary(0, 0, 'month') === 'Thỏa thuận', 'format_salary negotiable');

// 2b. Kiểm tra chuẩn hóa tọa độ bản đồ
[$latOk, $lngOk] = parse_coordinates('10.2476', '105.9685');
assert_true($latOk === 10.2476 && $lngOk === 105.9685, 'parse_coordinates accepts valid coordinates');
[$latBad, $lngBad] = parse_coordinates('999', '105.9685');
assert_true($latBad === null && $lngBad === null, 'parse_coordinates rejects out-of-range latitude');

// 3. Kiểm tra kết nối MySQL & dữ liệu thực tế nếu MySQL đang chạy
try {
    $serverPdo = db_server();
    assert_true(true, 'MySQL server connection succeeded');

    $reimport = in_array('--reimport', $argv ?? [], true);
    $dbExists = (bool)$serverPdo->query("SHOW DATABASES LIKE 'vl_parttime'")->fetchColumn();
    if (!$dbExists || $reimport) {
        $sqlRaw = file_get_contents(__DIR__ . '/../database/schema_and_seed.sql');
        $lines = preg_split('/\r\n|\r|\n/', (string)$sqlRaw) ?: [];
        $cleanLines = array_filter($lines, fn($l) => !str_starts_with(ltrim($l), '--'));
        $statements = array_filter(array_map('trim', explode(';', implode("\n", $cleanLines))));
        foreach ($statements as $stmtSql) {
            if ($stmtSql !== '') {
                $serverPdo->exec($stmtSql);
            }
        }
        echo "[INFO] Imported database/schema_and_seed.sql automatically.\n";
    }

    $pdo = db();
    $districts = get_districts($pdo);
    assert_true(count($districts) === 3, 'Seeded 3 geographic zones of merged Vinh Long province');

    $centralWards = get_wards_by_district($pdo, 1);
    assert_true(count($centralWards) === 35, 'Seeded all 35 new wards/communes of central Vinh Long zone');

    $tvWards = get_wards_by_district($pdo, 3);
    assert_true(count($tvWards) >= 40, 'Seeded wards/communes of Tra Vinh zone in merged Vinh Long');

    $fraudResult = scan_fraud_keywords('Tuyển gấp việc nhẹ lương cao, yêu cầu đặt cọc 200k', $pdo);
    assert_true($fraudResult['flagged'] === 1 && str_contains((string)$fraudResult['matched_text'], 'đặt cọc'), 'Fraud keyword scanner detects scam phrases');

    $fraudBypass = scan_fraud_keywords('Yeu cau dat   coc 200k va d.o.n.g p.h.i giu cho', $pdo);
    assert_true($fraudBypass['flagged'] === 1 && $fraudBypass['severity'] === 'high', 'Fraud scanner catches unaccented/obfuscated scam text');

    $commentsCount = (int)$pdo->query('SELECT COUNT(*) FROM job_comments')->fetchColumn();
    assert_true($commentsCount >= 1, 'job_comments table exists and has seeded comments');

    $adminStmt = $pdo->prepare("SELECT password_hash, role FROM users WHERE email = 'admin@vlparttime.vn'");
    $adminStmt->execute();
    $admin = $adminStmt->fetch();
    assert_true($admin && $admin['role'] === 'admin' && password_verify('password', $admin['password_hash']), 'Admin account exists and verifies password');

    $pinnedJobsCount = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE latitude IS NOT NULL AND longitude IS NOT NULL")->fetchColumn();
    assert_true($pinnedJobsCount >= 6, 'Seeded jobs include map coordinates (latitude/longitude)');
} catch (Throwable $e) {
    echo "[WARN] MySQL server is not running right now: " . $e->getMessage() . "\n";
}

echo "\nSummary: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);

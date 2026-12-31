<?php
declare(strict_types=1);

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'vl_parttime');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

/**
 * Trả về kết nối PDO dùng chung (singleton).
 * Nếu CSDL chưa được khởi tạo trên XAMPP, chuyển hướng thân thiện sang install.php.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        $scriptName = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if ($scriptName !== 'install.php' && php_sapi_name() !== 'cli') {
            $installUrl = (defined('BASE_URL') ? BASE_URL : '') . '/install.php';
            header('Location: ' . $installUrl);
            exit;
        }
        throw $e;
    }
}

/**
 * Kết nối trực tiếp MySQL Server (không chọn sẵn dbname) dùng cho install.php.
 */
function db_server(): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

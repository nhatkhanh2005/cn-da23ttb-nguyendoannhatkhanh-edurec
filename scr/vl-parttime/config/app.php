<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

define('APP_NAME', 'VL-PartTime');
define('APP_TITLE', 'Tìm Việc Làm Part-Time Vĩnh Long');
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_CV_DIR', APP_ROOT . '/uploads/cvs');

// Tự động tính BASE_URL để chạy mượt trên cả XAMPP htdocs/vl-parttime và PHP built-in server
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$appRootReal = realpath(APP_ROOT);
$baseUrl = '';
if ($docRoot && $appRootReal) {
    $normDoc = rtrim(str_replace('\\', '/', $docRoot), '/');
    $normApp = rtrim(str_replace('\\', '/', $appRootReal), '/');
    if (stripos($normApp, $normDoc) === 0) {
        $rel = substr($normApp, strlen($normDoc));
        $baseUrl = $rel === false ? '' : rtrim($rel, '/');
    }
}
define('BASE_URL', $baseUrl);

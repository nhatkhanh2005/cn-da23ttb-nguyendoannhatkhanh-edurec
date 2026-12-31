<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_TITLE;
$currentUser = current_user();
$flash = get_flash();
$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <?php if (!empty($useMap)): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <?php endif; ?>
</head>
<body data-base-url="<?= e(BASE_URL) ?>">
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= e(url('index.php')) ?>" class="brand">
            <span class="brand-logo">VL</span>
            <span class="brand-text">
                <strong>VL-PartTime</strong>
                <small>Việc làm sinh viên Vĩnh Long</small>
            </span>
        </a>

        <button class="nav-toggle" type="button" id="navToggle" aria-label="Mở menu">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav">
            <ul class="nav-links">
                <li><a href="<?= e(url('index.php')) ?>" class="<?= str_ends_with($currentScript, '/index.php') ? 'active' : '' ?>">Trang chủ</a></li>
                <li><a href="<?= e(url('jobs.php')) ?>" class="<?= str_ends_with($currentScript, '/jobs.php') || str_ends_with($currentScript, '/job-detail.php') ? 'active' : '' ?>">Tìm việc làm</a></li>
                <li><a href="<?= e(url('employers.php')) ?>" class="<?= str_ends_with($currentScript, '/employers.php') ? 'active' : '' ?>">Nhà tuyển dụng</a></li>
                <?php if (!$currentUser): ?>
                    <li><a href="<?= e(url('categories.php')) ?>" class="<?= str_ends_with($currentScript, '/categories.php') ? 'active' : '' ?>">Ngành nghề</a></li>
                    <li><a href="<?= e(url('guide.php')) ?>" class="<?= str_ends_with($currentScript, '/guide.php') ? 'active' : '' ?>">Cẩm nang</a></li>
                <?php endif; ?>

                <?php if ($currentUser): ?>
                    <?php if ($currentUser['role'] === 'candidate'): ?>
                        <li><a href="<?= e(url('candidate/dashboard.php')) ?>" class="<?= str_contains($currentScript, '/candidate/dashboard.php') ? 'active' : '' ?>">Tổng quan</a></li>
                        <li><a href="<?= e(url('candidate/profile.php')) ?>" class="<?= str_contains($currentScript, '/candidate/profile.php') ? 'active' : '' ?>">Hồ sơ CV</a></li>
                        <li><a href="<?= e(url('candidate/applications.php')) ?>" class="<?= str_contains($currentScript, '/candidate/applications.php') ? 'active' : '' ?>">Đã ứng tuyển</a></li>
                        <li><a href="<?= e(url('candidate/saved-jobs.php')) ?>" class="<?= str_contains($currentScript, '/candidate/saved-jobs.php') ? 'active' : '' ?>">Đã lưu</a></li>
                    <?php elseif ($currentUser['role'] === 'employer'): ?>
                        <li><a href="<?= e(url('employer/dashboard.php')) ?>" class="<?= str_contains($currentScript, '/employer/dashboard.php') ? 'active' : '' ?>">Tổng quan NTD</a></li>
                        <li><a href="<?= e(url('employer/post-job.php')) ?>" class="<?= str_contains($currentScript, '/employer/post-job.php') ? 'active' : '' ?>">Đăng tin</a></li>
                        <li><a href="<?= e(url('employer/jobs.php')) ?>" class="<?= str_contains($currentScript, '/employer/jobs.php') || str_contains($currentScript, '/employer/applicants.php') ? 'active' : '' ?>">Tin &amp; Ứng viên</a></li>
                        <li><a href="<?= e(url('employer/profile.php')) ?>" class="<?= str_contains($currentScript, '/employer/profile.php') ? 'active' : '' ?>">Cơ sở &amp; Xác thực</a></li>
                    <?php elseif ($currentUser['role'] === 'admin'): ?>
                        <li><a href="<?= e(url('admin/dashboard.php')) ?>" class="<?= str_contains($currentScript, '/admin/dashboard.php') ? 'active' : '' ?>">Quản trị</a></li>
                        <li><a href="<?= e(url('admin/jobs.php')) ?>" class="<?= str_contains($currentScript, '/admin/jobs.php') ? 'active' : '' ?>">Duyệt tin</a></li>
                        <li><a href="<?= e(url('admin/employers.php')) ?>" class="<?= str_contains($currentScript, '/admin/employers.php') ? 'active' : '' ?>">Xác thực NTD</a></li>
                        <li><a href="<?= e(url('admin/reports.php')) ?>" class="<?= str_contains($currentScript, '/admin/reports.php') ? 'active' : '' ?>">Chống lừa đảo</a></li>
                        <li><a href="<?= e(url('admin/users.php')) ?>" class="<?= str_contains($currentScript, '/admin/users.php') ? 'active' : '' ?>">Người dùng</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <div class="nav-auth">
                <?php if ($currentUser): ?>
                    <div class="user-pill">
                        <span class="user-role-tag role-<?= e($currentUser['role']) ?>"><?= e(role_label($currentUser['role'])) ?></span>
                        <span class="user-name"><?= e($currentUser['full_name']) ?></span>
                    </div>
                    <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline btn-sm">Đăng xuất</a>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm">Đăng nhập</a>
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Đăng ký</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<main class="site-main">
    <?php if ($flash): ?>
        <div class="container mt-3">
            <div class="alert alert-<?= e($flash['type']) ?>">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        </div>
    <?php endif; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

logout_user();
session_start();
set_flash('info', 'Bạn đã đăng xuất khỏi hệ thống.');
redirect('login.php');

<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

$wasStaff = is_staff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    set_flash('error', 'Yêu cầu đăng xuất không hợp lệ hoặc thiếu xác thực CSRF.');
    redirect($wasStaff ? 'dashboard.php' : '../index.php');
}

$redirectHint = request_string($_POST, 'redirect');

clear_user_session();

if ($redirectHint === 'home' || !$wasStaff) {
    redirect('../index.php');
}
redirect('login.php');

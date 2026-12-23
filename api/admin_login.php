<?php
declare(strict_types=1);
/** API: Dang nhap. POST tu admin/login.php. Nhan vien check password + role + status, khach hang tra cuu theo SDT/email. */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/login.php');
    exit;
}

function loginFail(string $msg): void
{
    echo '<div style="font-family:sans-serif;text-align:center;padding:60px 20px;">'
        . '<h2 style="color:#dc2626;">Đăng nhập thất bại</h2>'
        . '<p>' . e($msg) . '</p>'
        . '<a href="../admin/login.php" style="display:inline-block;margin-top:16px;padding:10px 24px;background:#0b1a2c;color:#fff;text-decoration:none;border-radius:6px;">Thử lại</a></div>';
    exit;
}

if (!verify_csrf_token()) {
    loginFail('Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
}
if (!check_rate_limit('auth_login', 10, 300, false)) {
    loginFail('Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau 5 phút.');
}

$role = request_string($_POST, 'account_role', 'customer');
$username = request_string($_POST, 'username');
$password = isset($_POST['password']) && is_scalar($_POST['password']) ? (string)$_POST['password'] : '';

try {
    if ($role === 'staff') {
        if ($username === '' || $password === '') {
            loginFail('Vui lòng nhập tài khoản và mật khẩu.');
        }
        $u = authenticate_user($username, $password, 'staff');
        if (!$u) {
            check_rate_limit('auth_login', 10, 300, true);
            loginFail('Sai tài khoản, mật khẩu hoặc tài khoản không có quyền quản trị.');
        }
        staffLogin($u);
        if (!empty($_POST['remember'])) {
            set_remember_cookie($u);
        } else {
            clear_remember_cookie();
        }
        header('Location: ../admin/dashboard.php');
        exit;
    }

    if ($username === '') {
        loginFail('Vui lòng nhập số điện thoại hoặc email.');
    }
    if ($password !== '') {
        $u = authenticate_user($username, $password);
        if (!$u) {
            check_rate_limit('auth_login', 10, 300, true);
            loginFail('Sai tài khoản hoặc mật khẩu.');
        }
        $isStaffUser = in_array($u['role'], ['admin', 'receptionist'], true);
        if ($isStaffUser) {
            staffLogin($u);
        } else {
            set_user_session($u);
        }
        if (!empty($_POST['remember'])) {
            set_remember_cookie($u);
        } else {
            clear_remember_cookie();
        }
        header('Location: ' . ($isStaffUser ? '../admin/dashboard.php' : '../index.php'));
        exit;
    }
    header('Location: ../check-booking.php?guest_identity=' . urlencode($username) . '&lookup_mode=all');
    exit;
} catch (Throwable $e) {
    error_log('[admin_login.php] ' . $e->getMessage());
    loginFail('Lỗi hệ thống, vui lòng thử lại.');
}

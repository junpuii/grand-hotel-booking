<?php
declare(strict_types=1);
/** API: Dang ky thanh vien (luu vao bang users). POST tu admin/login.php (pane Dang ky). */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/login.php');
    exit;
}

function regDone(bool $ok, string $msg): void
{
    echo '<div style="font-family:sans-serif;text-align:center;padding:60px 20px;">'
        . '<h2 style="color:' . ($ok ? '#059669' : '#dc2626') . ';">' . e($msg) . '</h2>'
        . '<a href="../admin/login.php" style="display:inline-block;margin-top:16px;padding:10px 24px;background:#0b1a2c;color:#fff;text-decoration:none;border-radius:6px;">Về đăng nhập</a></div>';
    exit;
}

if (!verify_csrf_token()) {
    regDone(false, 'Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
}

$fullname = request_string($_POST, 'fullname');
$phone    = request_string($_POST, 'phone');
$email    = request_string($_POST, 'email');
$password = array_key_exists('reg_password', $_POST)
    ? scalar_string($_POST['reg_password'])
    : request_string($_POST, 'password');
$confirm  = array_key_exists('confirm_password', $_POST) ? scalar_string($_POST['confirm_password']) : null;

if ($confirm !== null && $confirm !== $password) {
    regDone(false, 'Mật khẩu xác nhận không trùng khớp!');
}

try {
    $res = register_user([
        'fullname' => $fullname,
        'phone'    => $phone,
        'email'    => $email,
        'password' => $password,
    ]);
    regDone((bool)$res['success'], (string)$res['message']);
} catch (Throwable $e) {
    error_log('[register.php] ' . $e->getMessage());
    regDone(false, 'Lỗi hệ thống, vui lòng thử lại.');
}

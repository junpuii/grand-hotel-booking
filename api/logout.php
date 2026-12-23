<?php
declare(strict_types=1);
/** Dang xuat quan tri. POST /api/logout.php (kem CSRF) */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'message' => 'Chỉ nhận phương thức POST.'], 405);
}

$p = readPayload();
$rawToken = $p['csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
$token = is_scalar($rawToken) ? (string)$rawToken : null;
if (!verify_csrf_token($token)) {
    jsonOut(['success' => false, 'message' => 'Mã xác thực bảo mật CSRF không hợp lệ.'], 403);
}

staffLogout();
clear_user_session();

$accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
if (str_contains($accept, 'application/json')) {
    jsonOut(['success' => true, 'message' => 'Đã đăng xuất.']);
}
header('Location: ../admin/login.php');
exit;

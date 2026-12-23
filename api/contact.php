<?php
declare(strict_types=1);
/** API: Nhan tin nhan lien he. POST /api/contact.php */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    jsonOut(['status' => 'ok']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'message' => 'Chỉ nhận phương thức POST.'], 405);
}

$p = readPayload();
$rawToken = $p['csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
$token = is_scalar($rawToken) ? (string)$rawToken : null;
if (!verify_csrf_token($token)) {
    jsonOut(['success' => false, 'message' => 'Mã xác thực bảo mật CSRF không hợp lệ.'], 403);
}

$name = request_string($p, 'name');
$email = request_string($p, 'email');
$phone = request_string($p, 'phone');
$subject = request_string($p, 'subject');
$message = request_string($p, 'message');

if ($name === '' || $phone === '' || $message === '') {
    jsonOut(['success' => false, 'message' => 'Vui lòng điền họ tên, SĐT và nội dung.'], 400);
}
if (mb_strlen($name, 'UTF-8') > 100) {
    jsonOut(['success' => false, 'message' => 'Họ và tên tối đa 100 ký tự.'], 400);
}
if (!is_valid_vn_phone($phone)) {
    jsonOut(['success' => false, 'message' => 'Số điện thoại không hợp lệ.'], 400);
}
if (mb_strlen($email, 'UTF-8') > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonOut(['success' => false, 'message' => 'Email không hợp lệ.'], 400);
}
if (mb_strlen($subject, 'UTF-8') > 200) {
    jsonOut(['success' => false, 'message' => 'Chủ đề tối đa 200 ký tự.'], 400);
}
if (mb_strlen($message, 'UTF-8') > 500) {
    jsonOut(['success' => false, 'message' => 'Nội dung yêu cầu tối đa 500 ký tự.'], 400);
}

try {
    if (save_contact_message($name, $email, $phone, $message, $subject !== '' ? $subject : null)) {
        jsonOut(['success' => true, 'message' => 'Đã nhận tin nhắn, Grand Hotel sẽ phản hồi trong 24 giờ.'], 201);
    }
    jsonOut(['success' => false, 'message' => 'Không thể lưu tin nhắn.'], 500);
} catch (Throwable $e) {
    error_log('[contact.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Lỗi gửi tin nhắn.'], 500);
}

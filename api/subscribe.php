<?php
declare(strict_types=1);
/** API: Dang ky ban tin (luu vao bang contacts voi subject = Newsletter). POST /api/subscribe.php */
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

$email = request_string($p, 'email');
if (mb_strlen($email, 'UTF-8') > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonOut(['success' => false, 'message' => 'Email không hợp lệ.'], 400);
}

try {
    $existing = db()->fetchOne(
        "SELECT contact_id FROM contacts WHERE email = ? AND subject = 'Newsletter' LIMIT 1",
        [$email]
    );
    if (!$existing) {
        $saved = save_contact_message(
            'Khách đăng ký bản tin',
            $email,
            '',
            'Đăng ký nhận bản tin khuyến mãi từ website',
            'Newsletter'
        );
        if (!$saved) {
            jsonOut(['success' => false, 'message' => 'Không thể lưu đăng ký bản tin lúc này.'], 500);
        }
    }
    jsonOut(['success' => true, 'message' => 'Đăng ký bản tin thành công!'], 201);
} catch (Throwable $e) {
    error_log('[subscribe.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Lỗi đăng ký bản tin.'], 500);
}

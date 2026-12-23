<?php
declare(strict_types=1);
/** API: Khach huy don (xac minh ma don + SDT). POST {booking_code, phone} */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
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

$code = ltrim(request_string($p, 'booking_code') ?: request_string($p, 'code'), '#');
$phone = normalize_vn_phone(request_string($p, 'phone'));
if ($code === '' || $phone === '') {
    jsonOut(['success' => false, 'message' => 'Thiếu mã đơn hoặc số điện thoại.'], 400);
}

try {
    $booking = get_booking_by_code($code);
    if (!$booking) {
        jsonOut(['success' => false, 'message' => 'Mã đơn hoặc số điện thoại không khớp.'], 404);
    }

    $storedPhone = normalize_vn_phone((string)($booking['customer_phone'] ?? ''));
    if ($storedPhone !== $phone) {
        jsonOut(['success' => false, 'message' => 'Mã đơn hoặc số điện thoại không khớp.'], 404);
    }

    if ($booking['status'] === 'cancelled') {
        jsonOut(['success' => true, 'message' => 'Đơn này đã được hủy trước đó.']);
    }
    if (in_array($booking['status'], ['checkedin', 'completed'], true)) {
        jsonOut(['success' => false, 'message' => 'Không thể hủy đơn đã nhận phòng hoặc đã hoàn tất.'], 409);
    }
    if ($booking['status'] === 'confirmed') {
        $checkInStr = (string)($booking['check_in'] ?? '');
        $todayStr = date('Y-m-d');
        $checkInTs = strtotime($checkInStr . ' 14:00:00');
        if ($checkInStr === '' || $todayStr >= $checkInStr || ($checkInTs !== false && ($checkInTs - time()) < 86400)) {
            jsonOut([
                'success' => false,
                'message' => 'Đơn đã xác nhận không thể tự hủy khi đã đến ngày nhận phòng hoặc còn dưới 24 giờ trước giờ nhận phòng (14:00). Vui lòng liên hệ lễ tân 1900 6868 để được hỗ trợ.'
            ], 409);
        }
    }

    if (admin_update_booking_status((int)$booking['booking_id'], 'cancelled')) {
        jsonOut(['success' => true, 'message' => 'Đã hủy đơn ' . $code . ' thành công.']);
    }
    jsonOut(['success' => false, 'message' => 'Không thể hủy đơn lúc này.'], 500);
} catch (Throwable $e) {
    error_log('[cancel.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Lỗi hủy đơn, vui lòng thử lại.'], 500);
}

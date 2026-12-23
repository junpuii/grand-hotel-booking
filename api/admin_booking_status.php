<?php
declare(strict_types=1);
/** API (admin): Cap nhat trang thai don. POST {booking_id|booking_code, to: pending|confirmed|checkedin|completed|cancelled} */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireStaff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/booking-list.php');
    exit;
}

$p = readPayload();
$rawToken = $p['csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
$token = is_scalar($rawToken) ? (string)$rawToken : null;
if (!verify_csrf_token($token)) {
    set_flash('error', 'Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
    header('Location: ../admin/booking-list.php');
    exit;
}

$bookingId = (int)request_string($p, 'booking_id', '0');
$code = request_string($p, 'booking_code');
$to = request_string($p, 'to') ?: request_string($p, 'action');
$validStatuses = ['pending', 'confirmed', 'checkedin', 'completed', 'cancelled'];

if (($bookingId <= 0 && $code === '') || !in_array($to, $validStatuses, true)) {
    header('Location: ../admin/booking-list.php');
    exit;
}

try {
    if ($bookingId <= 0 && $code !== '') {
        $row = get_booking_by_code($code);
        $bookingId = $row ? (int)$row['booking_id'] : 0;
    }
    if ($bookingId > 0 && admin_update_booking_status($bookingId, $to)) {
        set_flash('success', 'Cập nhật trạng thái đơn đặt phòng thành công!');
    } else {
        set_flash('error', 'Không thể cập nhật trạng thái đơn đặt phòng.');
    }
    header('Location: ../admin/booking-list.php' . ($code !== '' ? '?updated=' . urlencode($code) : ''));
    exit;
} catch (Throwable $e) {
    error_log('[admin_booking_status.php] ' . $e->getMessage());
    header('Location: ../admin/booking-list.php');
    exit;
}

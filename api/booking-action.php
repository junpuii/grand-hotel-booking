<?php
declare(strict_types=1);
/**
 * GRAND HOTEL - XỬ LÝ LƯU ĐƠN ĐẶT PHÒNG VÀO CƠ SỞ DỮ LIỆU MYSQL (FORM POST)
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../booking.php');
    exit;
}

function bookingActionError(string $msg): void
{
    echo '<div style="font-family:sans-serif;text-align:center;padding:50px 20px;">'
        . '<h3 style="color:#dc2626;">' . e($msg) . '</h3>'
        . '<a href="../booking.php" style="display:inline-block;margin-top:16px;padding:10px 24px;background:#0b1a2c;color:#fff;text-decoration:none;border-radius:6px;">Quay lại đặt phòng</a></div>';
    exit;
}

if (!verify_csrf_token()) {
    bookingActionError('Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
}

$fullname      = request_string($_POST, 'fullname');
$phone         = request_string($_POST, 'phone');
$email         = request_string($_POST, 'email');
$idCard        = request_string($_POST, 'id_card');
$roomId        = (int)request_string($_POST, 'room_id', '0');
$roomNo        = request_string($_POST, 'room_no') ?: request_string($_POST, 'room_number');
$checkin       = request_string($_POST, 'checkin', date('Y-m-d'));
$checkout      = request_string($_POST, 'checkout', date('Y-m-d', strtotime('+2 days')));
$parseStrictInt = static function (array $src, string $key, int $default): ?int {
    if (!array_key_exists($key, $src) || $src[$key] === null || $src[$key] === '') {
        return $default;
    }
    $val = $src[$key];
    if (is_bool($val) || !is_scalar($val)) {
        return null;
    }
    $parsed = filter_var(trim((string)$val), FILTER_VALIDATE_INT);
    return ($parsed === false) ? null : (int)$parsed;
};
$adults        = $parseStrictInt($_POST, 'adults', 2);
$children      = $parseStrictInt($_POST, 'children', 0);
$quantity      = $parseStrictInt($_POST, 'quantity', 1);
$notes         = request_string($_POST, 'notes');
$paymentMethod = request_string($_POST, 'payment_method', 'banking');
$couponCode    = strtoupper(request_string($_POST, 'coupon_code'));

if (mb_strlen($notes, 'UTF-8') > 500) {
    bookingActionError('Yêu cầu đặc biệt tối đa 500 ký tự.');
}
if ($adults === null || $children === null || $quantity === null || $adults < 1 || $children < 0 || $quantity < 1) {
    bookingActionError('Số lượng phòng hoặc số lượng khách không hợp lệ.');
}

$room = null;
if ($roomId > 0) {
    $room = get_room_by_id($roomId);
} elseif ($roomNo !== '') {
    $room = get_room_by_number($roomNo);
} else {
    $room = get_first_available_room() ?? get_room_by_id(1);
}

if (!$room) {
    bookingActionError('Không tìm thấy phòng yêu cầu.');
}

$err = null;
$bookingCode = create_booking(
    [
        'fullname' => $fullname,
        'phone'    => $phone,
        'email'    => $email,
        'id_card'  => $idCard,
    ],
    [
        'checkin'        => $checkin,
        'checkout'       => $checkout,
        'adults'         => $adults,
        'children'       => $children,
        'quantity'       => $quantity,
        'notes'          => $notes,
        'payment_method' => $paymentMethod,
        'coupon_code'    => $couponCode,
    ],
    $room,
    $err
);

if ($bookingCode) {
    remember_recent_booking_code($bookingCode);
    header('Location: ../booking-success.php?code=' . urlencode($bookingCode));
    exit;
}

bookingActionError($err ?: 'Đã xảy ra lỗi khi lưu đơn đặt phòng!');

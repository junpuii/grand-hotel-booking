<?php
declare(strict_types=1);
/** API: Tao don dat phong. POST /api/book.php (JSON hoac form). */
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

$fullname = request_string($p, 'fullname');
$phone    = request_string($p, 'phone');
$email    = request_string($p, 'email');
$idCard   = request_string($p, 'id_card');
$roomIdRaw = request_string($p, 'room_id', '0');
$roomId   = ctype_digit($roomIdRaw) ? (int)$roomIdRaw : 0;
if (array_key_exists('room_id', $p) && $roomIdRaw !== '' && !ctype_digit($roomIdRaw)) {
    jsonOut(['success' => false, 'message' => 'Mã phòng không hợp lệ.'], 400);
}
$roomNo   = request_string($p, 'room_no') ?: (request_string($p, 'room_number') ?: request_string($p, 'room'));
$checkin  = request_string($p, 'checkin');
$checkout = request_string($p, 'checkout');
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
$adults   = $parseStrictInt($p, 'adults', 2);
$children = $parseStrictInt($p, 'children', 0);
$quantity = $parseStrictInt($p, 'quantity', 1);
$notes    = request_string($p, 'notes');
$coupon   = strtoupper(request_string($p, 'coupon_code') ?: request_string($p, 'coupon'));
$pay      = request_string($p, 'payment_method', 'banking');

if (mb_strlen($notes, 'UTF-8') > 500) {
    jsonOut(['success' => false, 'message' => 'Yêu cầu đặc biệt tối đa 500 ký tự.'], 400);
}
if ($adults === null || $children === null || $quantity === null || $adults < 1 || $children < 0 || $quantity < 1) {
    jsonOut(['success' => false, 'message' => 'Số lượng phòng hoặc số lượng khách không hợp lệ.'], 400);
}

try {
    $room = null;
    if ($roomId > 0) {
        $room = get_room_by_id($roomId);
    } elseif ($roomNo !== '') {
        $room = get_room_by_number($roomNo);
    } else {
        $room = get_first_available_room() ?? get_room_by_id(1);
    }

    if (!$room) {
        jsonOut(['success' => false, 'message' => 'Không tìm thấy phòng yêu cầu.'], 404);
    }

    $err = null;
    $code = create_booking(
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
            'payment_method' => $pay,
            'coupon_code'    => $coupon,
        ],
        $room,
        $err
    );

    if (!$code) {
        $status = ($err && (str_contains($err, 'đặt kín') || str_contains($err, 'hết quỹ') || str_contains($err, 'bảo trì') || str_contains($err, 'đang có khách'))) ? 409 : 400;
        jsonOut(['success' => false, 'message' => $err ?: 'Không thể tạo đơn đặt phòng.'], $status);
    }

    remember_recent_booking_code($code);
    $booking = get_booking_by_code($code);
    $nights = calculate_stay_nights($checkin, $checkout);
    $unitPrice = (!empty($room['sale_price']) && (float)$room['sale_price'] > 0)
        ? (float)$room['sale_price']
        : (float)$room['price'];
    $pricing = calculate_booking_pricing($unitPrice, $nights, $coupon, $quantity);

    jsonOut([
        'success' => true,
        'message' => 'Đặt phòng thành công!',
        'booking' => [
            'booking_code' => $code,
            'room_id'      => (int)$room['room_id'],
            'room_number'  => $room['room_number'],
            'room_no'      => $room['room_number'],
            'room_name'    => $room['room_name'],
            'checkin'      => $checkin,
            'checkout'     => $checkout,
            'nights'       => $nights,
            'quantity'     => $quantity,
            'room_total'   => $pricing['room_total'],
            'vat'          => $pricing['vat'],
            'service_fee'  => $pricing['service_fee'],
            'discount'     => $pricing['discount'],
            'total_amount' => $booking ? (float)$booking['total_amount'] : $pricing['total_amount'],
        ]
    ], 201);
} catch (Throwable $e) {
    error_log('[book.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Lỗi lưu đơn, vui lòng thử lại.'], 500);
}

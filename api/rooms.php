<?php
declare(strict_types=1);
/** API: Danh sach phong. GET /api/rooms.php?type=deluxe&checkin=2026-10-15&checkout=2026-10-17&max_price=2000000 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

$rawType = $_GET['type'] ?? 'all';
$types = [];
if (is_array($rawType)) {
    foreach ($rawType as $tItem) {
        $tStr = scalar_string($tItem);
        if ($tStr !== '' && $tStr !== 'all') {
            $types[] = $tStr;
        }
    }
} else {
    $tStr = scalar_string($rawType, 'all');
    if ($tStr !== '' && $tStr !== 'all') {
        $types[] = $tStr;
    }
}
$roomId = (int)request_string($_GET, 'room_id', '0');
$checkin = request_string($_GET, 'checkin');
$checkout = request_string($_GET, 'checkout');
$maxPrice = (int)request_string($_GET, 'max_price', '0');
$guests = (int)request_string($_GET, 'guests', '0');
$keyword = request_string($_GET, 'keyword');

try {
    $filters = [
        'keyword'  => $keyword,
        'guests'   => $guests,
        'checkin'  => $checkin,
        'checkout' => $checkout,
    ];
    if (!empty($types)) {
        $filters['type'] = $types;
    }

    $rows = get_all_rooms($filters);
    if ($roomId > 0) {
        $rows = array_values(array_filter($rows, fn($r) => (int)$r['room_id'] === $roomId));
    }
    if ($maxPrice > 0) {
        $rows = array_values(array_filter($rows, function ($r) use ($maxPrice) {
            $activePrice = (float)($r['sale_price'] ?? $r['price']);
            return $activePrice <= $maxPrice;
        }));
    }

    $hasValidDates = is_valid_iso_date($checkin) && is_valid_iso_date($checkout) && $checkout > $checkin;
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime($today . ' +1 day'));
    foreach ($rows as &$r) {
        if ($hasValidDates) {
            $r['available_rooms'] = get_room_available_qty_for_dates($r, $checkin, $checkout);
        } elseif ((int)($r['status'] ?? 1) === 0) {
            $r['available_rooms'] = 0;
        } else {
            $availToday = get_room_available_qty_for_dates($r, $today, $tomorrow);
            $checkedinNow = get_room_checkedin_qty((int)$r['room_id']);
            $availByCheckin = max(0, max(1, (int)($r['total_rooms'] ?? 1)) - $checkedinNow);
            $r['available_rooms'] = min($availToday, $availByCheckin);
        }
    }
    unset($r);

    jsonOut(['success' => true, 'count' => count($rows), 'data' => $rows]);
} catch (Throwable $e) {
    error_log('[rooms.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Lỗi tải danh sách phòng.'], 500);
}

<?php
declare(strict_types=1);
/** API (admin): Xoa phong (hoac tam ngung neu da co don). POST {room_id|room_no} */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/room-list.php');
    exit;
}

$p = readPayload();
$rawToken = $p['csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
$token = is_scalar($rawToken) ? (string)$rawToken : null;
if (!verify_csrf_token($token)) {
    set_flash('error', 'Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
    header('Location: ../admin/room-list.php');
    exit;
}

$roomId = (int)request_string($p, 'room_id', '0');
$roomNo = request_string($p, 'room_number') ?: request_string($p, 'room_no');
if ($roomId <= 0 && $roomNo === '') {
    header('Location: ../admin/room-list.php');
    exit;
}

try {
    if ($roomId <= 0 && $roomNo !== '') {
        $room = get_room_by_number($roomNo);
        $roomId = $room ? (int)$room['room_id'] : 0;
    }
    if ($roomId <= 0) {
        set_flash('error', 'Không tìm thấy phòng cần xóa.');
        header('Location: ../admin/room-list.php');
        exit;
    }

    $outcome = null;
    if (admin_delete_room($roomId, $outcome)) {
        if ($outcome === 'deactivated') {
            set_flash('success', 'Phòng đang có đơn đặt liên kết nên không thể xóa vĩnh viễn. Đã chuyển trạng thái phòng sang Bảo trì / Ngừng nhận đặt!');
        } else {
            set_flash('success', 'Đã xóa vĩnh viễn phòng khỏi cơ sở dữ liệu thành công!');
        }
    } elseif ($outcome === 'has_checkedin') {
        set_flash('error', 'Không thể xóa hoặc chuyển phòng sang Bảo trì vì đang có khách lưu trú (Check-in).');
    } else {
        set_flash('error', 'Không thể xóa phòng. Vui lòng thử lại.');
    }
    header('Location: ../admin/room-list.php');
    exit;
} catch (Throwable $e) {
    error_log('[admin_room_delete.php] ' . $e->getMessage());
    header('Location: ../admin/room-list.php');
    exit;
}

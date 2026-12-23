<?php
declare(strict_types=1);
/** API: Thong ke tong quan cho dashboard admin. GET /api/admin_stats.php */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (!currentStaff()) {
    jsonOut(['success' => false, 'message' => 'Chưa đăng nhập hoặc không có quyền truy cập.'], 401);
}

try {
    $stats = admin_get_dashboard_stats();
    $recent = admin_get_recent_bookings(5);

    jsonOut([
        'success' => true,
        'stats' => [
            'rooms_empty'       => $stats['vacant_rooms'],
            'rooms_total'       => $stats['total_rooms'],
            'rooms_operational' => $stats['operational_rooms'],
            'rooms_maintenance' => $stats['maintenance_rooms'],
            'rooms_occupied'    => $stats['occupied_rooms'],
            'orders_pending'    => $stats['today_bookings'],
            'revenue'           => $stats['total_revenue'],
            'guests'            => $stats['active_guests'],
            'vacant_rate'       => $stats['vacant_rate'],
            'occupancy_rate'    => $stats['occupancy_rate'],
        ],
        'recent' => $recent,
    ]);
} catch (Throwable $e) {
    error_log('[admin_stats.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Lỗi tải thống kê.'], 500);
}

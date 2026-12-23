<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$page = request_string($_GET, 'page', 'dashboard');

$routes = [
    'dashboard'    => __DIR__ . '/dashboard.php',
    'rooms'        => __DIR__ . '/room-list.php',
    'room-list'    => __DIR__ . '/room-list.php',
    'categories'   => __DIR__ . '/categories.php',
    'room-add'     => __DIR__ . '/room-add.php',
    'bookings'     => __DIR__ . '/booking-list.php',
    'booking-list' => __DIR__ . '/booking-list.php',
    'login'        => __DIR__ . '/login.php',
    'logout'       => __DIR__ . '/logout.php',
];

if (isset($routes[$page]) && file_exists($routes[$page])) {
    require_once $routes[$page];
    exit;
}

require_once __DIR__ . '/dashboard.php';

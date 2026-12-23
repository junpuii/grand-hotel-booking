<?php
/** GRAND HOTEL - Phien dang nhap admin (session). */
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function currentStaff() {
    if (!empty($_SESSION['staff']) && is_array($_SESSION['staff'])) {
        return $_SESSION['staff'];
    }
    if (!empty($_SESSION['user']) && is_array($_SESSION['user']) && in_array($_SESSION['user']['role'] ?? '', ['admin', 'receptionist'], true)) {
        return [
            'user_id'   => (int)($_SESSION['user']['user_id'] ?? $_SESSION['user']['id'] ?? 0),
            'username'  => $_SESSION['user']['username'] ?? '',
            'fullname'  => $_SESSION['user']['full_name'] ?? $_SESSION['user']['fullname'] ?? 'Quản Trị Viên',
            'full_name' => $_SESSION['user']['full_name'] ?? $_SESSION['user']['fullname'] ?? 'Quản Trị Viên',
            'role'      => $_SESSION['user']['role'],
        ];
    }
    return null;
}

function requireStaff() {
    if (!currentStaff()) {
        header('Location: ../admin/login.php');
        exit;
    }
}

function requireAdmin() {
    $staff = currentStaff();
    if (!$staff) {
        header('Location: ../admin/login.php');
        exit;
    }
    if (($staff['role'] ?? '') !== 'admin') {
        if (function_exists('set_flash')) {
            set_flash('error', 'Chức năng này chỉ dành cho Quản trị viên (Admin).');
        }
        header('Location: ../admin/dashboard.php');
        exit;
    }
}

function staffLogin($row) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $fullName = $row['full_name'] ?? $row['fullname'] ?? $row['name'] ?? $row['username'] ?? 'Quản Trị Viên';
    $userId = (int)($row['user_id'] ?? $row['id'] ?? 0);
    $role = $row['role'] ?? 'receptionist';

    $_SESSION['staff'] = [
        'user_id'   => $userId,
        'username'  => $row['username'] ?? '',
        'fullname'  => $fullName,
        'full_name' => $fullName,
        'email'     => $row['email'] ?? '',
        'phone'     => $row['phone'] ?? '',
        'role'      => $role,
    ];

    $_SESSION['user'] = [
        'id'        => $userId,
        'username'  => $row['username'] ?? '',
        'full_name' => $fullName,
        'email'     => $row['email'] ?? '',
        'phone'     => $row['phone'] ?? '',
        'role'      => $role,
    ];
}

function staffLogout() {
    unset($_SESSION['staff'], $_SESSION['user']);
    if (function_exists('clear_remember_cookie')) {
        clear_remember_cookie();
    }
}

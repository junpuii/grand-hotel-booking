<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Phương thức không hợp lệ.']);
    exit;
}

if (!check_rate_limit('auth_check', 30, 60, true)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'message' => 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút!']);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = json_decode((string)$rawBody, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$mode = request_string($payload, 'mode', 'login_identifier');

if ($mode === 'login_identifier') {
    $identifier = request_string($payload, 'identifier');
    if ($identifier === '') {
        echo json_encode(['ok' => false, 'message' => 'Vui lòng nhập tài khoản, email hoặc số điện thoại!']);
        exit;
    }

    if (str_contains($identifier, '@')) {
        if (!filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['ok' => false, 'message' => 'Địa chỉ email không đúng định dạng!']);
            exit;
        }
        $parts = explode('@', $identifier);
        $domain = $parts[1] ?? '';
        if (!str_contains($domain, '.') || preg_match('/\.\./', $domain)) {
            echo json_encode(['ok' => false, 'message' => 'Tên miền email không hợp lệ, vui lòng kiểm tra lại!']);
            exit;
        }
    } elseif (preg_match('/^[\d+\s.()-]+$/', $identifier)) {
        if (!is_valid_vn_phone($identifier)) {
            echo json_encode(['ok' => false, 'message' => 'Số điện thoại không hợp lệ (10–11 số, bắt đầu bằng 0 hoặc +84)!']);
            exit;
        }
    } else {
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $identifier)) {
            echo json_encode(['ok' => false, 'message' => 'Tên tài khoản phải từ 3 ký tự, không chứa khoảng trắng hay ký tự đặc biệt!']);
            exit;
        }
    }

    $normPhone = normalize_vn_phone($identifier);
    $user = db()->fetchOne(
        "SELECT user_id, username, full_name, role
         FROM users
         WHERE (username = ? OR email = ? OR phone = ? OR phone = ?) AND status = 1
         LIMIT 1",
        [$identifier, $identifier, $identifier, $normPhone]
    );

    if (!$user) {
        echo json_encode(['ok' => false, 'message' => 'Không tìm thấy tài khoản, email hoặc số điện thoại này trong hệ thống!']);
        exit;
    }

    echo json_encode([
        'ok'      => true,
        'display' => $identifier,
    ]);
    exit;
}

if ($mode === 'register_check') {
    $field = request_string($payload, 'field');
    $value = request_string($payload, 'value');

    if ($field === 'email') {
        if ($value === '') {
            echo json_encode(['ok' => false, 'message' => 'Vui lòng nhập địa chỉ Email!']);
            exit;
        }
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['ok' => false, 'message' => 'Địa chỉ Email không hợp lệ!']);
            exit;
        }
        $existEmail = db()->fetchOne("SELECT user_id FROM users WHERE email = ? LIMIT 1", [$value]);
        if ($existEmail) {
            echo json_encode(['ok' => false, 'message' => 'Email này đã được đăng ký tài khoản. Vui lòng dùng email khác hoặc chuyển sang Đăng nhập!']);
            exit;
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($field === 'phone') {
        if ($value === '') {
            echo json_encode(['ok' => false, 'message' => 'Vui lòng nhập số điện thoại!']);
            exit;
        }
        if (!is_valid_vn_phone($value)) {
            echo json_encode(['ok' => false, 'message' => 'Số điện thoại không hợp lệ (10–11 số, bắt đầu bằng 0 hoặc +84)!']);
            exit;
        }
        $normPhone = normalize_vn_phone($value);
        $existPhone = db()->fetchOne("SELECT user_id FROM users WHERE phone = ? OR phone = ? LIMIT 1", [$value, $normPhone]);
        if ($existPhone) {
            echo json_encode(['ok' => false, 'message' => 'Số điện thoại này đã tồn tại trên hệ thống!']);
            exit;
        }
        echo json_encode(['ok' => true]);
        exit;
    }
}

echo json_encode(['ok' => false, 'message' => 'Yêu cầu không được hỗ trợ.']);

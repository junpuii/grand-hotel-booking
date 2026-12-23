<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

function start_secure_session(): void
{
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
}

start_secure_session();

function e(mixed $value): string
{
    if ($value === null || (!is_scalar($value) && !($value instanceof Stringable))) {
        return '';
    }
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function scalar_string(mixed $value, string $default = ''): string
{
    if (!is_scalar($value) || is_bool($value)) {
        return $default;
    }
    return trim((string)$value);
}

function request_string(array $source, string $key, string $default = ''): string
{
    return array_key_exists($key, $source) ? scalar_string($source[$key], $default) : $default;
}

function escape_like_pattern(string $value): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
}

function remember_recent_booking_code(string $code): void
{
    $clean = strtoupper(ltrim(trim($code), '#'));
    if ($clean === '') {
        return;
    }
    start_secure_session();
    if (!isset($_SESSION['recent_booking_codes']) || !is_array($_SESSION['recent_booking_codes'])) {
        $_SESSION['recent_booking_codes'] = [];
    }
    $now = time();
    $_SESSION['recent_booking_codes'] = array_filter(
        $_SESSION['recent_booking_codes'],
        static fn($ts) => is_int($ts) && ($now - $ts) < 86400
    );
    $_SESSION['recent_booking_codes'][$clean] = $now;
    if (count($_SESSION['recent_booking_codes']) > 20) {
        asort($_SESSION['recent_booking_codes']);
        $_SESSION['recent_booking_codes'] = array_slice($_SESSION['recent_booking_codes'], -20, null, true);
    }
}

function is_recent_booking_code(string $code): bool
{
    $clean = strtoupper(ltrim(trim($code), '#'));
    if ($clean === '' || empty($_SESSION['recent_booking_codes']) || !is_array($_SESSION['recent_booking_codes'])) {
        return false;
    }
    $ts = $_SESSION['recent_booking_codes'][$clean] ?? null;
    return is_int($ts) && (time() - $ts) < 86400;
}

function url(string $page = 'index', array $params = []): string
{
    $file = str_ends_with($page, '.php') ? $page : $page . '.php';
    if (!empty($params)) {
        return $file . '?' . http_build_query($params);
    }
    return $file;
}

function admin_url(string $page = 'dashboard', array $params = []): string
{
    $file = str_ends_with($page, '.php') ? $page : $page . '.php';
    if (!empty($params)) {
        return $file . '?' . http_build_query($params);
    }
    return $file;
}

function slugify(string $text): string
{
    $vietnameseMap = [
        'á' => 'a', 'à' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
        'ă' => 'a', 'ắ' => 'a', 'ằ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
        'â' => 'a', 'ấ' => 'a', 'ầ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
        'đ' => 'd',
        'é' => 'e', 'è' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
        'ê' => 'e', 'ế' => 'e', 'ề' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
        'í' => 'i', 'ì' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
        'ô' => 'o', 'ố' => 'o', 'ồ' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
        'ơ' => 'o', 'ớ' => 'o', 'ờ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
        'ư' => 'u', 'ứ' => 'u', 'ừ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
        'ý' => 'y', 'ỳ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        'Á' => 'A', 'À' => 'A', 'Ả' => 'A', 'Ã' => 'A', 'Ạ' => 'A',
        'Ă' => 'A', 'Ắ' => 'A', 'Ằ' => 'A', 'Ẳ' => 'A', 'Ẵ' => 'A', 'Ặ' => 'A',
        'Â' => 'A', 'Ấ' => 'A', 'Ầ' => 'A', 'Ẩ' => 'A', 'Ẫ' => 'A', 'Ậ' => 'A',
        'Đ' => 'D',
        'É' => 'E', 'È' => 'E', 'Ẻ' => 'E', 'Ẽ' => 'E', 'Ẹ' => 'E',
        'Ê' => 'E', 'Ế' => 'E', 'Ề' => 'E', 'Ể' => 'E', 'Ễ' => 'E', 'Ệ' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Ỉ' => 'I', 'Ĩ' => 'I', 'Ị' => 'I',
        'Ó' => 'O', 'Ò' => 'O', 'Ỏ' => 'O', 'Õ' => 'O', 'Ọ' => 'O',
        'Ô' => 'O', 'Ố' => 'O', 'Ồ' => 'O', 'Ổ' => 'O', 'Ỗ' => 'O', 'Ộ' => 'O',
        'Ơ' => 'O', 'Ớ' => 'O', 'Ờ' => 'O', 'Ở' => 'O', 'Ỡ' => 'O', 'Ợ' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Ủ' => 'U', 'Ũ' => 'U', 'Ụ' => 'U',
        'Ư' => 'U', 'Ứ' => 'U', 'Ừ' => 'U', 'Ử' => 'U', 'Ữ' => 'U', 'Ự' => 'U',
        'Ý' => 'Y', 'Ỳ' => 'Y', 'Ỷ' => 'Y', 'Ỹ' => 'Y', 'Ỵ' => 'Y',
    ];
    $ascii = strtr($text, $vietnameseMap);
    $slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $ascii), '-'));
    return $slug !== '' ? $slug : 'room';
}

function normalize_vn_phone(string $phone): string
{
    $clean = preg_replace('/[\s.\-()]+/', '', trim($phone)) ?? '';
    if (str_starts_with($clean, '+84')) {
        $clean = '0' . substr($clean, 3);
    } elseif (str_starts_with($clean, '84') && strlen($clean) >= 11) {
        $clean = '0' . substr($clean, 2);
    }
    return $clean;
}

function is_valid_vn_phone(string $phone): bool
{
    $normalized = normalize_vn_phone($phone);
    return (bool)preg_match('/^0\d{9,10}$/', $normalized);
}

function is_valid_id_card(string $idCard): bool
{
    $clean = trim($idCard);
    return (bool)preg_match('/^[A-Za-z0-9]{6,20}$/', $clean);
}

function is_valid_iso_date(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

function calculate_stay_nights(string $checkin, string $checkout): int
{
    $ci = DateTimeImmutable::createFromFormat('!Y-m-d', trim($checkin));
    $co = DateTimeImmutable::createFromFormat('!Y-m-d', trim($checkout));
    if ($ci && $co && $ci->format('Y-m-d') === trim($checkin) && $co->format('Y-m-d') === trim($checkout) && $co > $ci) {
        return max(1, (int)$ci->diff($co)->days);
    }
    return 1;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function format_currency(float|int|string|null $amount): string
{
    $num = (float)($amount ?? 0);
    return number_format($num, 0, ',', '.') . 'đ';
}

function format_date(?string $date, string $format = 'd/m/Y'): string
{
    if (empty($date)) {
        return '';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : $date;
}

function asset_prefix(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
    return (str_contains($scriptName, '/admin/') || str_contains($scriptName, '/api/')) ? '../' : '';
}

function get_room_image(?string $thumbnail): string
{
    $prefix = asset_prefix();

    if (empty($thumbnail)) {
        return $prefix . 'assets/images/room-p101.jpg';
    }

    if (str_starts_with($thumbnail, 'http://') || str_starts_with($thumbnail, 'https://')) {
        return $thumbnail;
    }

    // Ánh xạ tên file cũ sang file cục bộ chuẩn assets/images/room-p*.jpg
    $legacyMap = [
        'standard-101.jpg' => 'assets/images/room-p101.jpg',
        'deluxe-201.jpg'   => 'assets/images/room-p201.jpg',
        'deluxe-202.jpg'   => 'assets/images/room-p202.jpg',
        'deluxe-301.jpg'   => 'assets/images/room-p301.jpg',
        'suite-401.jpg'    => 'assets/images/room-p401.jpg',
        'suite-501.jpg'    => 'assets/images/room-p501.jpg',
        'suite-601.jpg'    => 'assets/images/room-p601.jpg',
    ];

    if (isset($legacyMap[$thumbnail])) {
        $thumbnail = $legacyMap[$thumbnail];
    }

    // Chuẩn hóa đường dẫn cục bộ
    $cleanPath = ltrim(preg_replace('#^(\.\./)+#', '', $thumbnail), '/');
    $baseDir = dirname(__DIR__); // web_khach_san root
    $fullPhysicalPath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanPath);

    if (file_exists($fullPhysicalPath)) {
        return $prefix . $cleanPath;
    }

    // Ánh xạ fallback cục bộ theo mã số phòng (không phụ thuộc ảnh ngoài)
    $fallbackMap = [
        '101' => 'assets/images/room-p101.jpg',
        '102' => 'assets/images/room-p102.jpg',
        '103' => 'assets/images/room-p103.jpg',
        '104' => 'assets/images/room-p104.jpg',
        '201' => 'assets/images/room-p201.jpg',
        '202' => 'assets/images/room-p202.jpg',
        '203' => 'assets/images/room-p203.jpg',
        '204' => 'assets/images/room-p204.jpg',
        '301' => 'assets/images/room-p301.jpg',
        '302' => 'assets/images/room-p302.jpg',
        '401' => 'assets/images/room-p401.jpg',
        '402' => 'assets/images/room-p402.jpg',
        '501' => 'assets/images/room-p501.jpg',
        '601' => 'assets/images/room-p601.jpg',
    ];

    foreach ($fallbackMap as $key => $localPath) {
        if (str_contains($thumbnail, (string)$key)) {
            return $prefix . $localPath;
        }
    }

    return $prefix . 'assets/images/room-p101.jpg';
}

function get_service_image(?string $image, string $slug = ''): string
{
    $prefix = asset_prefix();
    $slugMap = [
        'ho-boi'   => 'assets/images/service-pool.jpg',
        'pool'     => 'assets/images/service-pool.jpg',
        'spa'      => 'assets/images/service-spa.jpg',
        'nha-hang' => 'assets/images/service-food.jpg',
        'food'     => 'assets/images/service-food.jpg',
        'am-thuc'  => 'assets/images/service-food.jpg',
        'xe-dua'   => 'assets/images/service-car.jpg',
        'san-bay'  => 'assets/images/service-car.jpg',
        'car'      => 'assets/images/service-car.jpg',
    ];

    if (!empty($image) && !str_starts_with($image, 'http://') && !str_starts_with($image, 'https://')) {
        $cleanPath = ltrim(preg_replace('#^(\.\./)+#', '', $image), '/');
        $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanPath);
        if (file_exists($fullPath)) {
            return $prefix . $cleanPath;
        }
    }

    $lowerSlug = mb_strtolower($slug, 'UTF-8');
    foreach ($slugMap as $needle => $localPath) {
        if ($lowerSlug !== '' && str_contains($lowerSlug, $needle)) {
            return $prefix . $localPath;
        }
    }

    if (!empty($image) && (str_starts_with($image, 'http://') || str_starts_with($image, 'https://'))) {
        return $image;
    }

    return $prefix . 'assets/images/service-pool.jpg';
}

function get_payment_method_label(?string $method): string
{
    $key = trim((string)($method ?? ''));
    $map = [
        'banking'       => 'Chuyển khoản QR Ngân hàng',
        'bank_transfer' => 'Chuyển khoản Ngân hàng',
        'Bank Transfer' => 'Chuyển khoản Ngân hàng',
        'credit_card'   => 'Thẻ tín dụng / Ghi nợ quốc tế',
        'pay_at_hotel'  => 'Thanh toán trực tiếp tại quầy',
        'cod'           => 'Thanh toán trực tiếp tại quầy (COD)',
        'COD'           => 'Thanh toán trực tiếp tại quầy (COD)',
        'vnpay'         => 'Cổng thanh toán VNPay',
        'VNPay'         => 'Cổng thanh toán VNPay',
        'momo'          => 'Ví điện tử MoMo',
        'Momo'          => 'Ví điện tử MoMo',
    ];
    if ($key === '') {
        return 'Chuyển khoản QR Ngân hàng';
    }
    return $map[$key] ?? $map[strtolower($key)] ?? $key;
}

function get_role_label(?string $role): string
{
    return match ($role) {
        'admin'        => 'Quản Trị Viên',
        'receptionist' => 'Lễ Tân',
        'customer'     => 'Khách Hàng',
        default        => ucfirst((string)($role ?? 'Thành viên')),
    };
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

function has_flash(string $type): bool
{
    return isset($_SESSION['flash'][$type]);
}

function get_flash(string $type): ?string
{
    if (isset($_SESSION['flash'][$type])) {
        $msg = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $msg;
    }
    return null;
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token(?string $token = null): bool
{
    start_secure_session();
    if ($token === null) {
        $raw = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $token = is_scalar($raw) ? (string)$raw : null;
    }
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals((string)$_SESSION['csrf_token'], (string)$token);
}

function set_user_session(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $role = (string)($user['role'] ?? 'customer');
    if (!in_array($role, ['admin', 'receptionist'], true)) {
        unset($_SESSION['staff']);
    }
    $_SESSION['user'] = [
        'id'        => (int)($user['user_id'] ?? $user['id'] ?? 0),
        'username'  => $user['username'] ?? '',
        'full_name' => $user['full_name'] ?? $user['fullname'] ?? $user['name'] ?? $user['username'] ?? 'Thành viên',
        'email'     => $user['email'] ?? '',
        'phone'     => $user['phone'] ?? '',
        'role'      => $role,
    ];
}

function current_user(): ?array
{
    if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
        if (empty($_SESSION['user']['full_name'])) {
            $_SESSION['user']['full_name'] = $_SESSION['user']['fullname']
                ?? $_SESSION['user']['name']
                ?? $_SESSION['user']['username']
                ?? 'Thành viên';
        }
        return $_SESSION['user'];
    }
    if (!empty($_SESSION['staff']) && is_array($_SESSION['staff'])) {
        return [
            'id'        => (int)($_SESSION['staff']['user_id'] ?? 0),
            'username'  => $_SESSION['staff']['username'] ?? '',
            'full_name' => $_SESSION['staff']['full_name'] ?? $_SESSION['staff']['fullname'] ?? $_SESSION['staff']['username'] ?? 'Quản Trị Viên',
            'email'     => $_SESSION['staff']['email'] ?? '',
            'phone'     => $_SESSION['staff']['phone'] ?? '',
            'role'      => $_SESSION['staff']['role'] ?? 'admin',
        ];
    }
    return null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']) || !empty($_SESSION['staff']);
}

function current_user_role(): string
{
    $user = current_user();
    return (string)($user['role'] ?? '');
}

function is_staff(): bool
{
    return in_array(current_user_role(), ['admin', 'receptionist'], true);
}

function is_super_admin(): bool
{
    return current_user_role() === 'admin';
}

function is_admin(): bool
{
    return is_staff();
}

function remember_token_secret(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $envSecret = getenv('APP_SECRET');
    if (is_string($envSecret) && strlen($envSecret) >= 32) {
        $cached = $envSecret;
        return $cached;
    }

    $secretFile = dirname(__DIR__) . '/config/app_secret.php';
    if (file_exists($secretFile)) {
        $loaded = @include $secretFile;
        if (is_string($loaded) && strlen($loaded) >= 32) {
            $cached = $loaded;
            return $cached;
        }
    }

    $newSecret = bin2hex(random_bytes(32));
    $phpContent = "<?php\ndeclare(strict_types=1);\nreturn '" . $newSecret . "';\n";
    @file_put_contents($secretFile, $phpContent, LOCK_EX);
    $cached = $newSecret;
    return $cached;
}

function get_client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
}

function check_rate_limit(string $scope, int $maxAttempts = 15, int $windowSeconds = 60, bool $increment = true): bool
{
    $ip = get_client_ip();
    $key = hash('sha256', $scope . '|' . $ip);
    $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gh_rl_' . $key . '.json';
    $now = time();

    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return true;
    }

    $allowed = true;
    if (@flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $data = ($raw !== false && $raw !== '') ? json_decode($raw, true) : null;
        $timestamps = is_array($data['ts'] ?? null) ? $data['ts'] : [];
        $cutoff = $now - $windowSeconds;
        $timestamps = array_values(array_filter($timestamps, fn($t) => is_int($t) && $t > $cutoff));

        if (count($timestamps) >= $maxAttempts) {
            $allowed = false;
        } elseif ($increment) {
            $timestamps[] = $now;
        }

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, (string)json_encode(['ts' => $timestamps]));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
    return $allowed;
}

function mask_phone_number(?string $phone): string
{
    $clean = trim((string)($phone ?? ''));
    $len = strlen($clean);
    if ($len <= 4) {
        return $clean !== '' ? str_repeat('*', $len) : '';
    }
    return substr($clean, 0, 3) . str_repeat('*', max(2, $len - 6)) . substr($clean, -3);
}

function mask_email_address(?string $email): string
{
    $clean = trim((string)($email ?? ''));
    if ($clean === '' || !str_contains($clean, '@')) {
        return '';
    }
    [$local, $domain] = explode('@', $clean, 2);
    $localLen = strlen($local);
    $prefix = $localLen > 1 ? substr($local, 0, 2) : substr($local, 0, 1);
    return $prefix . '***@' . $domain;
}

function mask_person_name(?string $name): string
{
    $clean = trim((string)($name ?? ''));
    if ($clean === '') {
        return 'Khách lưu trú';
    }
    $parts = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (empty($parts)) {
        return 'Khách lưu trú';
    }
    $masked = [];
    foreach ($parts as $idx => $part) {
        $len = mb_strlen($part, 'UTF-8');
        if ($idx === 0) {
            $masked[] = $len > 1 ? mb_substr($part, 0, 1, 'UTF-8') . str_repeat('*', min(3, $len - 1)) : $part;
        } elseif ($idx === count($parts) - 1 && count($parts) > 1) {
            $masked[] = $len > 1 ? mb_substr($part, 0, 1, 'UTF-8') . str_repeat('*', min(3, $len - 1)) : $part;
        } else {
            $masked[] = '***';
        }
    }
    return implode(' ', $masked);
}

function redact_booking_pii(array $row, bool $isAuthorized = false): array
{
    if ($isAuthorized) {
        return $row;
    }
    unset($row['customer_id_card'], $row['special_notes'], $row['user_id']);
    $row['customer_name'] = mask_person_name($row['customer_name'] ?? '');
    $row['customer_phone'] = mask_phone_number($row['customer_phone'] ?? '');
    $row['customer_email'] = mask_email_address($row['customer_email'] ?? '');
    $row['pii_redacted'] = true;
    return $row;
}

function set_remember_cookie(array $user, int $days = 30): void
{
    if (headers_sent()) {
        return;
    }
    $userId = (int)($user['user_id'] ?? $user['id'] ?? 0);
    $passHash = (string)($user['password'] ?? '');
    if ($userId <= 0 || $passHash === '') {
        return;
    }
    $expires = time() + ($days * 86400);
    $payload = $userId . '|' . $expires;
    $sig = hash_hmac('sha256', $payload . '|' . $passHash, remember_token_secret());
    $token = base64_encode($payload . '|' . $sig);
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
    setcookie('gh_remember', $token, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (session_status() === PHP_SESSION_ACTIVE) {
        setcookie(session_name(), session_id(), [
            'expires'  => $expires,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function clear_remember_cookie(): void
{
    if (!headers_sent()) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie('gh_remember', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    unset($_COOKIE['gh_remember']);
}

function clear_user_session(): void
{
    unset($_SESSION['user']);
    unset($_SESSION['staff']);
    clear_remember_cookie();
}

function luxury_icon(string $name, int $size = 18, string $color = '#b8861d', string $extraClass = ''): string
{
    $paths = [
        'sparkles'    => '<path d="M12 3l2.1 5.9L20 11l-5.9 2.1L12 19l-2.1-5.9L4 11l5.9-2.1Z"/>',
        'star'        => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'utensils'    => '<path d="M3 3v7a3 3 0 0 0 6 0V3"/><path d="M6 3v18"/><path d="M18 3v18"/><path d="M18 3c-2.5 2.5-3 6-3 8h3"/>',
        'map-pin'     => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'phone'       => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail'        => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'clock'       => '<circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/>',
        'refresh'     => '<path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 21v-5h5"/>',
        'shield'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'crown'       => '<path d="m3 17 2-9 5 4 2-6 2 6 5-4 2 9Z"/><path d="M4 20h16"/>',
        'diamond'     => '<path d="M6 3h12l4 6-10 12L2 9Z"/><path d="M2 9h20"/><path d="M12 21 8 9l4-6 4 6-4 12Z"/>',
        'coffee'      => '<path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/>',
        'pool'        => '<path d="M2 15c2.2 1.5 4.4 1.5 6.6 0 2.2-1.5 4.4-1.5 6.8 0 2.2 1.5 4.4 1.5 6.6 0"/><path d="M2 19c2.2 1.5 4.4 1.5 6.6 0 2.2-1.5 4.4-1.5 6.8 0 2.2 1.5 4.4 1.5 6.6 0"/><path d="M8 11V6a2 2 0 0 1 4 0v5"/><path d="M16 11V6a2 2 0 0 1 4 0v5"/>',
        'spa'         => '<path d="M12 3c2.5 3 4 5.8 4 8.5a4 4 0 1 1-8 0C8 8.8 9.5 6 12 3Z"/><path d="M5 12c-1.5 2-2 4-1 5.5s3.5 1.8 6 .5"/><path d="M19 12c1.5 2 2 4 1 5.5s-3.5 1.8-6 .5"/>',
        'car'         => '<path d="M5 17h14v-5l-2.2-5A2 2 0 0 0 15 5.8H9a2 2 0 0 0-1.8 1.2L5 12Z"/><circle cx="7.5" cy="17" r="1.5"/><circle cx="16.5" cy="17" r="1.5"/>',
        'bell'        => '<path d="M12 3a6 6 0 0 0-6 6v4l-2 2v1h16v-1l-2-2V9a6 6 0 0 0-6-6Z"/><path d="M10 19a2 2 0 0 0 4 0"/>',
        'wifi'        => '<path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><circle cx="12" cy="20" r="1"/>',
        'credit-card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>',
        'printer'     => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'search'      => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.35-4.35"/>',
        'clipboard'   => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6"/><path d="M9 16h4"/>',
        'hotel'       => '<path d="M4 21V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v16"/><path d="M2 21h20"/><path d="M9 7h1"/><path d="M14 7h1"/><path d="M9 11h1"/><path d="M14 11h1"/><path d="M10 21v-5a2 2 0 0 1 4 0v5"/>',
        'user'        => '<path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/>',
        'tv'          => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 19v2"/>',
        'bathtub'     => '<path d="M4 12h16a1 1 0 0 1 1 1v2a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4v-2a1 1 0 0 1 1-1Z"/><path d="M6 12V6a2 2 0 0 1 2-2h1"/><path d="M7 19v2"/><path d="M17 19v2"/>',
        'wind'        => '<path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/><path d="M9.6 4.6A2 2 0 1 1 11 8H2"/><path d="M12.6 19.4A2 2 0 1 0 14 16H2"/>',
        'lock'        => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'sunrise'     => '<path d="M12 2v4"/><path d="m4.93 10.93 1.41 1.41"/><path d="M2 18h2"/><path d="M20 18h2"/><path d="m19.07 10.93-1.41 1.41"/><path d="M22 22H2"/><path d="M8 18a4 4 0 0 1 8 0"/>',
        'snowflake'   => '<line x1="2" y1="12" x2="22" y2="12"/><line x1="12" y1="2" x2="12" y2="22"/><path d="m20 16-4-4 4-4"/><path d="m4 8 4 4-4 4"/><path d="m16 4-4 4-4-4"/><path d="m8 20 4-4 4 4"/>',
        'alert'       => '<path d="m10.29 3.86-8.18 14A2 2 0 0 0 3.84 21h16.32a2 2 0 0 0 1.73-3.14l-8.18-14a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'check'       => '<polyline points="20 6 9 17 4 12"/>',
        'maximize'    => '<polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/>',
        'bed'         => '<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>',
        'users'       => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'dashboard'   => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'tag'         => '<path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/>',
        'plus'        => '<circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>',
        'globe'       => '<circle cx="12" cy="12" r="9"/><line x1="3" y1="12" x2="21" y2="12"/><path d="M12 3a14.5 14.5 0 0 0 0 18 14.5 14.5 0 0 0 0-18"/>',
        'logout'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'inbox'       => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'wallet'      => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'edit'        => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'trash'       => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'menu'        => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'chevron-left'=> '<polyline points="15 18 9 12 15 6"/>',
        'upload'      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'copy'        => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'info'        => '<circle cx="12" cy="12" r="9"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
    ];
    $body = $paths[$name] ?? $paths['sparkles'];
    $clsAttr = $extraClass !== '' ? ' class="' . e($extraClass) . '"' : '';
    return '<svg' . $clsAttr . ' width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="' . e($color) . '" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block;vertical-align:-0.18em;flex-shrink:0;" aria-hidden="true">' . $body . '</svg>';
}

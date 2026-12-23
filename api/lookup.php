<?php
declare(strict_types=1);
/** API: Tra cuu don theo ma don + SDT/email. GET /api/lookup.php?code=...&phone=... */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

if (!check_rate_limit('api_lookup', 20, 60)) {
    jsonOut(['success' => false, 'message' => 'Bạn đã tra cứu quá nhiều lần. Vui lòng thử lại sau ít phút.'], 429);
}

$code    = ltrim(request_string($_GET, 'code'), '#');
$contact = request_string($_GET, 'phone') ?: (request_string($_GET, 'email') ?: request_string($_GET, 'guest_identity'));
$isStaff = is_staff();

if (!$isStaff) {
    if ($code === '' || $contact === '') {
        jsonOut([
            'success' => false,
            'message' => 'Vui lòng cung cấp cả Mã đơn đặt phòng và Số điện thoại (hoặc Email) để xác minh tra cứu.',
        ], 400);
    }
}

$identity = $code !== '' ? $code : $contact;
if ($identity === '') {
    jsonOut(['success' => false, 'message' => 'Nhập mã đơn, số điện thoại hoặc email.'], 400);
}

try {
    $secondary = (!$isStaff || ($code !== '' && $contact !== '')) ? $contact : null;
    $rows = lookup_booking_records($identity, null, null, null, $secondary);

    if ($code !== '' && $contact !== '') {
        $normPhone = normalize_vn_phone($contact);
        $lowerContact = mb_strtolower($contact, 'UTF-8');
        $rows = array_values(array_filter($rows, static function ($r) use ($code, $normPhone, $lowerContact) {
            $rowCode = ltrim((string)($r['booking_code'] ?? ''), '#');
            $rowPhone = normalize_vn_phone((string)($r['customer_phone'] ?? ''));
            $rowEmail = mb_strtolower(trim((string)($r['customer_email'] ?? '')), 'UTF-8');
            return strcasecmp($rowCode, $code) === 0
                && (($normPhone !== '' && $rowPhone === $normPhone) || ($lowerContact !== '' && $rowEmail === $lowerContact));
        }));
    }

    $curUser = current_user();
    $curUserId = $curUser ? (int)($curUser['id'] ?? 0) : 0;
    $rows = array_map(static function (array $r) use ($isStaff, $curUserId): array {
        $isOwner = $curUserId > 0 && isset($r['user_id']) && (int)$r['user_id'] === $curUserId;
        return redact_booking_pii($r, $isStaff || $isOwner);
    }, $rows);

    jsonOut(['success' => true, 'count' => count($rows), 'data' => $rows]);
} catch (Throwable $e) {
    error_log('[lookup.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Lỗi tra cứu, vui lòng thử lại.'], 500);
}

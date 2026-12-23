<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';

function get_all_room_categories(): array
{
    $sql = "SELECT * FROM room_categories WHERE status = 1 ORDER BY category_id ASC";
    return db()->fetchAll($sql, []);
}

function admin_get_all_categories_with_count(): array
{
    $sql = "SELECT rc.*, p.category_name AS parent_name, COUNT(r.room_id) AS total_rooms
            FROM room_categories rc
            LEFT JOIN room_categories p ON rc.parent_id = p.category_id
            LEFT JOIN rooms r ON rc.category_id = r.category_id
            GROUP BY rc.category_id
            ORDER BY rc.category_id ASC";
    return db()->fetchAll($sql, []);
}

function admin_get_category_by_id(int $categoryId): ?array
{
    if ($categoryId <= 0) {
        return null;
    }
    return db()->fetchOne("SELECT * FROM room_categories WHERE category_id = ? LIMIT 1", [$categoryId]);
}

function admin_check_category_slug_exists(string $slug, int $excludeId = 0): bool
{
    $row = db()->fetchOne(
        "SELECT COUNT(*) AS total FROM room_categories WHERE slug = ? AND category_id != ?",
        [trim($slug), $excludeId]
    );
    return (int)($row['total'] ?? 0) > 0;
}

function admin_insert_category(array $data, ?string &$errorMessage = null): int|false
{
    $name = trim((string)($data['category_name'] ?? ''));
    $slugInput = trim((string)($data['slug'] ?? ''));
    $slug = $slugInput !== '' ? slugify($slugInput) : slugify($name);
    $parentId = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;
    $description = trim((string)($data['description'] ?? ''));
    $status = ((int)($data['status'] ?? 1) === 0) ? 0 : 1;

    if ($name === '' || mb_strlen($name, 'UTF-8') < 2) {
        $errorMessage = 'Tên hạng phòng phải có ít nhất 2 ký tự.';
        return false;
    }
    if (admin_check_category_slug_exists($slug)) {
        $errorMessage = "Đường dẫn (slug) '{$slug}' đã tồn tại. Vui lòng chọn tên hoặc slug khác.";
        return false;
    }
    if ($parentId !== null && !admin_get_category_by_id($parentId)) {
        $errorMessage = 'Hạng phòng cha không hợp lệ.';
        return false;
    }

    try {
        $ok = db()->execute(
            "INSERT INTO room_categories (parent_id, category_name, slug, description, status) VALUES (?, ?, ?, ?, ?)",
            [$parentId, $name, $slug, $description !== '' ? $description : null, $status]
        );
        return $ok ? db()->insertId() : false;
    } catch (Throwable $e) {
        error_log('Lỗi thêm hạng phòng: ' . $e->getMessage());
        $errorMessage = 'Không thể thêm hạng phòng vào CSDL.';
        return false;
    }
}

function admin_update_category(int $categoryId, array $data, ?string &$errorMessage = null): bool
{
    $existing = admin_get_category_by_id($categoryId);
    if (!$existing) {
        $errorMessage = 'Không tìm thấy hạng phòng cần cập nhật.';
        return false;
    }

    $name = trim((string)($data['category_name'] ?? ''));
    $slugInput = trim((string)($data['slug'] ?? ''));
    $slug = $slugInput !== '' ? slugify($slugInput) : slugify($name);
    $parentId = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;
    $description = trim((string)($data['description'] ?? ''));
    $status = ((int)($data['status'] ?? 1) === 0) ? 0 : 1;

    if ($name === '' || mb_strlen($name, 'UTF-8') < 2) {
        $errorMessage = 'Tên hạng phòng phải có ít nhất 2 ký tự.';
        return false;
    }
    if ($parentId !== null && $parentId === $categoryId) {
        $errorMessage = 'Hạng phòng không thể là danh mục cha của chính nó.';
        return false;
    }
    if ($parentId !== null) {
        $parentRow = admin_get_category_by_id($parentId);
        if (!$parentRow) {
            $errorMessage = 'Hạng phòng cha không hợp lệ.';
            return false;
        }
        $visited = [$categoryId => true];
        $cursor = $parentRow;
        while ($cursor !== null) {
            $cid = (int)$cursor['category_id'];
            if (isset($visited[$cid])) {
                $errorMessage = 'Không thể chọn hạng phòng con làm hạng phòng cha (tạo vòng lặp danh mục).';
                return false;
            }
            $visited[$cid] = true;
            $nextParentId = !empty($cursor['parent_id']) ? (int)$cursor['parent_id'] : 0;
            $cursor = $nextParentId > 0 ? admin_get_category_by_id($nextParentId) : null;
        }
    }
    if (admin_check_category_slug_exists($slug, $categoryId)) {
        $errorMessage = "Đường dẫn (slug) '{$slug}' đã tồn tại ở hạng phòng khác.";
        return false;
    }

    try {
        return db()->execute(
            "UPDATE room_categories SET parent_id = ?, category_name = ?, slug = ?, description = ?, status = ? WHERE category_id = ?",
            [$parentId, $name, $slug, $description !== '' ? $description : null, $status, $categoryId]
        );
    } catch (Throwable $e) {
        error_log('Lỗi cập nhật hạng phòng: ' . $e->getMessage());
        $errorMessage = 'Không thể cập nhật hạng phòng.';
        return false;
    }
}

function admin_delete_category(int $categoryId, ?string &$errorMessage = null): bool
{
    $existing = admin_get_category_by_id($categoryId);
    if (!$existing) {
        $errorMessage = 'Không tìm thấy hạng phòng cần xóa.';
        return false;
    }

    $roomCnt = (int)(db()->fetchOne("SELECT COUNT(*) AS total FROM rooms WHERE category_id = ?", [$categoryId])['total'] ?? 0);
    if ($roomCnt > 0) {
        $errorMessage = "Không thể xóa hạng phòng '{$existing['category_name']}' vì đang có {$roomCnt} phòng thuộc hạng này. Bạn có thể chuyển trạng thái sang Tạm Đóng.";
        return false;
    }

    $childCnt = (int)(db()->fetchOne("SELECT COUNT(*) AS total FROM room_categories WHERE parent_id = ?", [$categoryId])['total'] ?? 0);
    if ($childCnt > 0) {
        $errorMessage = "Không thể xóa hạng phòng '{$existing['category_name']}' vì đang có {$childCnt} hạng phòng con trực thuộc.";
        return false;
    }

    try {
        return db()->execute("DELETE FROM room_categories WHERE category_id = ?", [$categoryId]);
    } catch (Throwable $e) {
        error_log('Lỗi xóa hạng phòng: ' . $e->getMessage());
        $errorMessage = 'Không thể xóa hạng phòng khỏi CSDL.';
        return false;
    }
}

function get_room_overlap_booked_qty(int $roomId, string $checkin, string $checkout, ?int $excludeBookingId = null, ?PDO $pdo = null): int
{
    if ($roomId <= 0 || !is_valid_iso_date($checkin) || !is_valid_iso_date($checkout) || $checkout <= $checkin) {
        return 0;
    }
    $conn = $pdo ?? db()->pdo();
    $sql = "SELECT COALESCE(SUM(bi.quantity), 0)
            FROM bookings b
            INNER JOIN booking_items bi ON b.booking_id = bi.booking_id
            WHERE bi.room_id = ?
              AND b.status NOT IN ('cancelled', 'completed')
              AND b.check_in < ?
              AND b.check_out > ?";
    $params = [$roomId, $checkout, $checkin];
    if ($excludeBookingId !== null && $excludeBookingId > 0) {
        $sql .= " AND b.booking_id != ?";
        $params[] = $excludeBookingId;
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function get_room_checkedin_qty(int $roomId, ?int $excludeBookingId = null, ?PDO $pdo = null): int
{
    if ($roomId <= 0) {
        return 0;
    }
    $conn = $pdo ?? db()->pdo();
    $sql = "SELECT COALESCE(SUM(bi.quantity), 0)
            FROM bookings b
            INNER JOIN booking_items bi ON b.booking_id = bi.booking_id
            WHERE bi.room_id = ?
              AND b.status = 'checkedin'";
    $params = [$roomId];
    if ($excludeBookingId !== null && $excludeBookingId > 0) {
        $sql .= " AND b.booking_id != ?";
        $params[] = $excludeBookingId;
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function count_public_rooms(): int
{
    try {
        $row = db()->fetchOne("SELECT COUNT(*) AS total FROM rooms WHERE status >= 0");
        return (int)($row['total'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function get_room_available_qty_for_dates(array $room, string $checkin, string $checkout, ?PDO $pdo = null): int
{
    $roomId = (int)($room['room_id'] ?? 0);
    if ($roomId <= 0) {
        return 0;
    }
    $roomStatus = (int)($room['status'] ?? 1);
    if ($roomStatus === 0) {
        return 0;
    }
    if ($roomStatus === 2 && is_valid_iso_date($checkin) && $checkin <= date('Y-m-d')) {
        if (get_room_checkedin_qty($roomId, null, $pdo) === 0) {
            return 0;
        }
    }
    $totalRooms = max(1, (int)($room['total_rooms'] ?? 1));
    $bookedQty = get_room_overlap_booked_qty($roomId, $checkin, $checkout, null, $pdo);
    return max(0, $totalRooms - $bookedQty);
}

function is_room_bookable_for_dates(array $room, string $checkin, string $checkout, ?PDO $pdo = null): bool
{
    return get_room_available_qty_for_dates($room, $checkin, $checkout, $pdo) > 0;
}

function sync_room_inventory_and_status(PDO $pdo, int $roomId, bool $allowStatusRelease = false): void
{
    if ($roomId <= 0) {
        return;
    }
    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $forUpdate = ($driver === 'mysql') ? ' FOR UPDATE' : '';

    $stmtRoom = $pdo->prepare(
        "SELECT r.room_id, r.status, ri.inventory_id, COALESCE(ri.total_rooms, 1) AS total_rooms
         FROM rooms r
         LEFT JOIN room_inventory ri ON r.room_id = ri.room_id
         WHERE r.room_id = ?{$forUpdate}"
    );
    $stmtRoom->execute([$roomId]);
    $row = $stmtRoom->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return;
    }

    $totalRooms = max(1, (int)$row['total_rooms']);
    $today = date('Y-m-d');

    $stmtReserved = $pdo->prepare(
        "SELECT COALESCE(SUM(bi.quantity), 0)
         FROM bookings b
         INNER JOIN booking_items bi ON b.booking_id = bi.booking_id
         WHERE bi.room_id = ?
           AND (
             b.status = 'checkedin'
             OR (b.status IN ('pending', 'confirmed') AND b.check_in <= ? AND b.check_out > ?)
           )"
    );
    $stmtReserved->execute([$roomId, $today, $today]);
    $reservedNow = min($totalRooms, max(0, (int)$stmtReserved->fetchColumn()));

    if (empty($row['inventory_id'])) {
        $pdo->prepare("INSERT INTO room_inventory (room_id, total_rooms, reserved_rooms, updated_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)")
            ->execute([$roomId, $totalRooms, $reservedNow]);
    } else {
        $pdo->prepare("UPDATE room_inventory SET reserved_rooms = ?, updated_at = CURRENT_TIMESTAMP WHERE room_id = ?")
            ->execute([$reservedNow, $roomId]);
    }

    $roomStatus = (int)$row['status'];
    if ($roomStatus !== 0) {
        $checkedinQty = get_room_checkedin_qty($roomId, null, $pdo);
        if ($checkedinQty >= $totalRooms && $roomStatus !== 2) {
            $pdo->prepare("UPDATE rooms SET status = 2 WHERE room_id = ? AND status != 0")
                ->execute([$roomId]);
        } elseif ($allowStatusRelease && $roomStatus === 2 && $checkedinQty < $totalRooms) {
            $pdo->prepare("UPDATE rooms SET status = 1 WHERE room_id = ? AND status = 2")
                ->execute([$roomId]);
        }
    }
}

function map_spec_values_to_amenity_keys(array $specValues): array
{
    $keys = [];
    foreach ($specValues as $val) {
        $lower = mb_strtolower(trim((string)$val), 'UTF-8');
        if ($lower === '') {
            continue;
        }
        if (str_contains($lower, 'wifi')) {
            $keys['wifi'] = true;
        }
        if (str_contains($lower, 'bữa sáng') || str_contains($lower, 'ăn sáng') || str_contains($lower, 'buffet')) {
            $keys['breakfast'] = true;
        }
        if (str_contains($lower, 'ban công') || str_contains($lower, 'balcony')) {
            $keys['balcony'] = true;
        }
        if (str_contains($lower, 'bồn tắm') || str_contains($lower, 'jacuzzi') || str_contains($lower, 'bathtub')) {
            $keys['bathtub'] = true;
        }
    }
    return array_keys($keys);
}

function get_rooms_amenities_map(array $roomIds): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $roomIds), fn($id) => $id > 0)));
    if (empty($ids)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT room_id, spec_value
            FROM room_specifications
            WHERE room_id IN ({$placeholders}) AND spec_name IN ('Tiện ích', 'amenity')
            ORDER BY sort_order ASC, spec_id ASC";
    $rows = db()->fetchAll($sql, $ids);
    $map = [];
    foreach ($rows as $row) {
        $rid = (int)$row['room_id'];
        $map[$rid][] = $row['spec_value'];
    }
    return $map;
}

function get_all_rooms(array $filters = []): array
{
    $conditions = ["r.status >= 0"];
    $params = [];

    if (!empty($filters['type'])) {
        $rawTypes = is_array($filters['type']) ? $filters['type'] : [$filters['type']];
        $types = [];
        foreach ($rawTypes as $t) {
            $t = scalar_string($t);
            if ($t !== '') {
                $types[] = $t;
            }
        }
        $lowerTypes = array_map(static fn(string $v): string => mb_strtolower($v, 'UTF-8'), $types);
        $broadKeys = ['standard', 'deluxe', 'suite', 'president'];
        $hasAllToken = in_array('all', $lowerTypes, true);
        $hasAllBroadGroups = count(array_intersect($broadKeys, $lowerTypes)) === count($broadKeys);

        // Only filter when not explicitly selecting "all" or all 4 broad groups
        if (!empty($types) && !$hasAllToken && !$hasAllBroadGroups) {
            $typeClauses = [];
            foreach ($types as $t) {
                $tLower = mb_strtolower($t, 'UTF-8');
                if ($tLower === 'suite') {
                    $typeClauses[] = "(rc.slug LIKE '%suite%' AND rc.slug NOT LIKE '%president%')";
                } elseif ($tLower === 'president') {
                    $typeClauses[] = "(rc.slug LIKE '%president%')";
                } elseif ($tLower === 'deluxe') {
                    $typeClauses[] = "(rc.slug LIKE '%deluxe%')";
                } elseif ($tLower === 'standard') {
                    $typeClauses[] = "(rc.slug LIKE '%standard%')";
                } elseif (ctype_digit($t)) {
                    $typeClauses[] = "r.category_id = ?";
                    $params[] = (int)$t;
                } else {
                    $typeClauses[] = "rc.slug = ?";
                    $params[] = $tLower;
                }
            }
            if (!empty($typeClauses)) {
                $conditions[] = "(" . implode(' OR ', $typeClauses) . ")";
            }
        }
    } elseif (!empty($filters['category_id'])) {
        $conditions[] = "r.category_id = ?";
        $params[] = (int)$filters['category_id'];
    }

    if (!empty($filters['guests']) && is_scalar($filters['guests']) && (int)$filters['guests'] > 0) {
        $conditions[] = "r.capacity >= ?";
        $params[] = (int)$filters['guests'];
    }

    $checkin = scalar_string($filters['checkin'] ?? '');
    $checkout = scalar_string($filters['checkout'] ?? '');
    if (
        is_valid_iso_date($checkin)
        && is_valid_iso_date($checkout)
        && $checkout > $checkin
    ) {
        $today = date('Y-m-d');
        $conditions[] = "r.status IN (1, 2)";
        if ($checkin <= $today) {
            $conditions[] = "NOT (r.status = 2 AND NOT EXISTS (
                SELECT 1
                FROM booking_items bi_chk
                INNER JOIN bookings b_chk ON bi_chk.booking_id = b_chk.booking_id
                WHERE bi_chk.room_id = r.room_id
                  AND b_chk.status = 'checkedin'
            ))";
        }
        $conditions[] = "COALESCE(ri.total_rooms, 1) > (
            SELECT COALESCE(SUM(bi.quantity), 0)
            FROM booking_items bi
            INNER JOIN bookings b ON bi.booking_id = b.booking_id
            WHERE bi.room_id = r.room_id
              AND b.status NOT IN ('cancelled', 'completed')
              AND b.check_in < ?
              AND b.check_out > ?
        )";
        $params[] = $checkout;
        $params[] = $checkin;
    }

    if (!empty($filters['amenity'])) {
        $amenities = is_array($filters['amenity']) ? $filters['amenity'] : [$filters['amenity']];
        foreach ($amenities as $am) {
            $am = scalar_string($am);
            if ($am === 'wifi') {
                $conditions[] = "EXISTS (SELECT 1 FROM room_specifications rs WHERE rs.room_id = r.room_id AND rs.spec_name IN ('Tiện ích', 'amenity') AND LOWER(rs.spec_value) LIKE '%wifi%')";
            } elseif ($am === 'breakfast') {
                $conditions[] = "EXISTS (SELECT 1 FROM room_specifications rs WHERE rs.room_id = r.room_id AND rs.spec_name IN ('Tiện ích', 'amenity') AND (LOWER(rs.spec_value) LIKE '%bữa sáng%' OR LOWER(rs.spec_value) LIKE '%ăn sáng%' OR LOWER(rs.spec_value) LIKE '%buffet%'))";
            } elseif ($am === 'balcony') {
                $conditions[] = "EXISTS (SELECT 1 FROM room_specifications rs WHERE rs.room_id = r.room_id AND rs.spec_name IN ('Tiện ích', 'amenity') AND (LOWER(rs.spec_value) LIKE '%ban công%' OR LOWER(rs.spec_value) LIKE '%balcony%'))";
            } elseif ($am === 'bathtub') {
                $conditions[] = "EXISTS (SELECT 1 FROM room_specifications rs WHERE rs.room_id = r.room_id AND rs.spec_name IN ('Tiện ích', 'amenity') AND (LOWER(rs.spec_value) LIKE '%bồn tắm%' OR LOWER(rs.spec_value) LIKE '%jacuzzi%' OR LOWER(rs.spec_value) LIKE '%bathtub%'))";
            }
        }
    }

    $priceFilter = scalar_string($filters['price'] ?? '');
    if ($priceFilter !== '' && $priceFilter !== 'all') {
        if ($priceFilter === 'under-1m') {
            $conditions[] = "COALESCE(r.sale_price, r.price) < 1000000";
        } elseif ($priceFilter === '1m-2m') {
            $conditions[] = "COALESCE(r.sale_price, r.price) BETWEEN 1000000 AND 2500000";
        } elseif ($priceFilter === 'over-2.5m') {
            $conditions[] = "COALESCE(r.sale_price, r.price) > 2500000";
        }
    }

    $keywordFilter = scalar_string($filters['keyword'] ?? '');
    if ($keywordFilter !== '') {
        $kwWords = preg_split('/\s+/u', $keywordFilter, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($kwWords as $word) {
            $conditions[] = "(r.room_name LIKE ? ESCAPE '\\\\' OR r.room_number LIKE ? ESCAPE '\\\\' OR rc.category_name LIKE ? ESCAPE '\\\\' OR r.short_description LIKE ? ESCAPE '\\\\' OR r.view_direction LIKE ? ESCAPE '\\\\' OR EXISTS (SELECT 1 FROM room_specifications rs_kw WHERE rs_kw.room_id = r.room_id AND rs_kw.spec_value LIKE ? ESCAPE '\\\\'))";
            $likeWord = '%' . escape_like_pattern($word) . '%';
            $params[] = $likeWord;
            $params[] = $likeWord;
            $params[] = $likeWord;
            $params[] = $likeWord;
            $params[] = $likeWord;
            $params[] = $likeWord;
        }
    }

    $whereClause = implode(' AND ', $conditions);
    $sql = "SELECT r.*, rc.category_name, rc.slug AS category_slug,
                   COALESCE(ri.total_rooms, 1) AS total_rooms,
                   COALESCE(ri.reserved_rooms, 0) AS reserved_rooms
            FROM rooms r
            INNER JOIN room_categories rc ON r.category_id = rc.category_id
            LEFT JOIN room_inventory ri ON r.room_id = ri.room_id
            WHERE {$whereClause}
            ORDER BY r.room_id ASC";

    $rooms = db()->fetchAll($sql, $params);
    if (!empty($rooms)) {
        $amenMap = get_rooms_amenities_map(array_column($rooms, 'room_id'));
        foreach ($rooms as &$room) {
            $rid = (int)$room['room_id'];
            $rawAm = $amenMap[$rid] ?? [];
            $room['amenities'] = $rawAm;
            $room['amenity_keys'] = map_spec_values_to_amenity_keys($rawAm);
        }
        unset($room);
    }

    return $rooms;
}

function get_first_available_room(?string $checkin = null, ?string $checkout = null): ?array
{
    $today = date('Y-m-d');
    $ci = ($checkin && is_valid_iso_date($checkin)) ? $checkin : $today;
    $co = ($checkout && is_valid_iso_date($checkout) && $checkout > $ci)
        ? $checkout
        : date('Y-m-d', strtotime($ci . ' +1 day'));

    $manualOccupiedCond = ($ci <= $today)
        ? "AND NOT (r.status = 2 AND NOT EXISTS (
                SELECT 1 FROM booking_items bi_chk
                INNER JOIN bookings b_chk ON bi_chk.booking_id = b_chk.booking_id
                WHERE bi_chk.room_id = r.room_id AND b_chk.status = 'checkedin'
           ))"
        : '';

    $sql = "SELECT r.*, rc.category_name, rc.slug AS category_slug, rc.description AS category_desc,
                   COALESCE(ri.total_rooms, 1) AS total_rooms,
                   COALESCE(ri.reserved_rooms, 0) AS reserved_rooms
            FROM rooms r
            INNER JOIN room_categories rc ON r.category_id = rc.category_id
            LEFT JOIN room_inventory ri ON r.room_id = ri.room_id
            WHERE r.status IN (1, 2)
              {$manualOccupiedCond}
              AND COALESCE(ri.total_rooms, 1) > (
                  SELECT COALESCE(SUM(bi.quantity), 0)
                  FROM booking_items bi
                  INNER JOIN bookings b ON bi.booking_id = b.booking_id
                  WHERE bi.room_id = r.room_id
                    AND b.status NOT IN ('cancelled', 'completed')
                    AND b.check_in < ?
                    AND b.check_out > ?
              )
            ORDER BY r.room_id ASC
            LIMIT 1";
    return db()->fetchOne($sql, [$co, $ci]);
}

function get_featured_rooms(int $limit = 3): array
{
    $sql = "SELECT r.*, rc.category_name, rc.slug AS category_slug
            FROM rooms r
            INNER JOIN room_categories rc ON r.category_id = rc.category_id
            WHERE r.status = 1
            ORDER BY r.price DESC
            LIMIT " . (int)$limit;
    return db()->fetchAll($sql, []);
}

function get_room_by_id(int $roomId): ?array
{
    $sql = "SELECT r.*, rc.category_name, rc.slug AS category_slug, rc.description AS category_desc,
                   COALESCE(ri.total_rooms, 1) AS total_rooms,
                   COALESCE(ri.reserved_rooms, 0) AS reserved_rooms
            FROM rooms r
            INNER JOIN room_categories rc ON r.category_id = rc.category_id
            LEFT JOIN room_inventory ri ON r.room_id = ri.room_id
            WHERE r.room_id = ?";
    return db()->fetchOne($sql, [$roomId]);
}

function get_room_by_number(string $roomNumber): ?array
{
    $cleanNo = trim($roomNumber);
    if ($cleanNo === '') {
        return null;
    }

    $baseSelect = "SELECT r.*, rc.category_name, rc.slug AS category_slug,
                          COALESCE(ri.total_rooms, 1) AS total_rooms,
                          COALESCE(ri.reserved_rooms, 0) AS reserved_rooms
                   FROM rooms r
                   INNER JOIN room_categories rc ON r.category_id = rc.category_id
                   LEFT JOIN room_inventory ri ON r.room_id = ri.room_id";

    // 1. Exact room_number or slug match first
    $exact = db()->fetchOne($baseSelect . " WHERE r.room_number = ? OR r.slug = ? LIMIT 1", [$cleanNo, $cleanNo]);
    if ($exact) {
        return $exact;
    }

    // 2. Normalized exact room-number match (e.g. '101', 'P101', 'Phòng 101' -> 'P.101')
    $stripped = trim((string)preg_replace('/^(p\.?\s*|ph[oò]ng\s*)/iu', '', $cleanNo));
    if ($stripped !== '' && preg_match('/^[A-Za-z0-9]+$/', $stripped)) {
        $candidates = array_values(array_unique([
            $stripped,
            'P.' . $stripped,
            'P' . $stripped,
            'Phòng ' . $stripped,
            'Phong ' . $stripped,
        ]));
        $ph = implode(',', array_fill(0, count($candidates), '?'));
        return db()->fetchOne($baseSelect . " WHERE r.room_number IN ({$ph}) LIMIT 1", $candidates);
    }

    return null;
}

function get_room_specifications(int $roomId): array
{
    $sql = "SELECT * FROM room_specifications WHERE room_id = ? ORDER BY sort_order ASC, spec_id ASC";
    return db()->fetchAll($sql, [$roomId]);
}

function calculate_booking_pricing(float $unitPrice, int $nights, string $couponCode = '', int $quantity = 1): array
{
    $nights = max(1, $nights);
    $quantity = max(1, $quantity);
    $rawTotal = round($unitPrice * $nights * $quantity, 2);
    $vat = round($rawTotal * 0.08, 2);
    $serviceFee = round($rawTotal * 0.05, 2);
    $cleanCoupon = strtoupper(trim($couponCode));

    $couponValid = true;
    $defaultOnlineDiscount = min(150000.00, $rawTotal);
    if ($cleanCoupon === 'GRAND2026') {
        $pctDiscount = round($rawTotal * 0.20, 2);
        if ($pctDiscount >= $defaultOnlineDiscount) {
            $discount = $pctDiscount;
            $discountLabel = 'Ưu đãi mã GRAND2026 (-20%)';
        } else {
            $discount = $defaultOnlineDiscount;
            $discountLabel = 'Ưu đãi mã GRAND2026 (tối thiểu 150.000đ)';
        }
    } elseif ($cleanCoupon === '') {
        $discount = $defaultOnlineDiscount;
        $discountLabel = 'Ưu đãi đặt phòng trực tuyến';
    } else {
        $couponValid = false;
        $discount = 0.0;
        $discountLabel = 'Mã ưu đãi không hợp lệ';
    }

    $totalAmount = max(0.0, $rawTotal + $vat + $serviceFee - $discount);

    return [
        'unit_price'     => $unitPrice,
        'nights'         => $nights,
        'quantity'       => $quantity,
        'room_total'     => $rawTotal,
        'vat'            => $vat,
        'service_fee'    => $serviceFee,
        'discount'       => $discount,
        'total_amount'   => $totalAmount,
        'coupon_code'    => $cleanCoupon,
        'coupon_valid'   => $couponValid,
        'discount_label' => $discountLabel,
    ];
}

function create_booking(array $custData, array $bookData, array $roomData, ?string &$errorMessage = null): ?string
{
    $pdo = db()->pdo();
    $errorMessage = null;

    try {
        $fullname = trim((string)($custData['fullname'] ?? ''));
        $phoneRaw = trim((string)($custData['phone'] ?? ''));
        $email = trim((string)($custData['email'] ?? ''));
        $idCard = trim((string)($custData['id_card'] ?? ''));

        if ($fullname === '' || mb_strlen($fullname, 'UTF-8') < 2) {
            throw new InvalidArgumentException('Vui lòng nhập họ và tên hợp lệ (tối thiểu 2 ký tự).');
        }
        if (!is_valid_vn_phone($phoneRaw)) {
            throw new InvalidArgumentException('Số điện thoại không hợp lệ (vui lòng nhập 10-11 chữ số bắt đầu bằng 0 hoặc +84).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Địa chỉ Email không đúng định dạng.');
        }
        if ($idCard === '' || !is_valid_id_card($idCard)) {
            throw new InvalidArgumentException('Vui lòng nhập số CCCD / Hộ chiếu hợp lệ (6-20 ký tự chữ hoặc số).');
        }

        $todayStr = date('Y-m-d');
        $checkinStr = trim((string)($bookData['checkin'] ?? ''));
        $checkoutStr = trim((string)($bookData['checkout'] ?? ''));

        $ci = DateTimeImmutable::createFromFormat('!Y-m-d', $checkinStr);
        $co = DateTimeImmutable::createFromFormat('!Y-m-d', $checkoutStr);
        $ciValid = $ci && $ci->format('Y-m-d') === $checkinStr;
        $coValid = $co && $co->format('Y-m-d') === $checkoutStr;

        if (!$ciValid || !$coValid) {
            throw new InvalidArgumentException('Định dạng ngày nhận hoặc trả phòng không hợp lệ (YYYY-MM-DD).');
        }

        if ($checkinStr < $todayStr) {
            throw new InvalidArgumentException('Ngày nhận phòng không thể ở trong quá khứ.');
        }

        if ($checkoutStr <= $checkinStr) {
            throw new InvalidArgumentException('Ngày trả phòng phải sau ngày nhận phòng ít nhất 1 đêm.');
        }

        $nights = (int)$ci->diff($co)->days;
        if ($nights < 1) {
            throw new InvalidArgumentException('Số đêm lưu trú tối thiểu là 1 đêm.');
        }

        $paymentMethod = trim((string)($bookData['payment_method'] ?? 'banking'));
        if (!in_array($paymentMethod, ['banking', 'credit_card', 'pay_at_hotel'], true)) {
            throw new InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
        }

        $couponCode = trim((string)($bookData['coupon_code'] ?? ''));
        if ($couponCode !== '' && strtoupper($couponCode) !== 'GRAND2026') {
            throw new InvalidArgumentException('Mã ưu đãi không hợp lệ hoặc đã hết hạn. Mã hiện hành: GRAND2026 (-20%).');
        }

        $roomId = (int)($roomData['room_id'] ?? 0);
        if ($roomId <= 0) {
            throw new InvalidArgumentException('Thông tin phòng đặt không hợp lệ.');
        }

        $adults = (int)($bookData['adults'] ?? 2);
        $children = (int)($bookData['children'] ?? 0);
        $quantity = (int)($bookData['quantity'] ?? 1);
        if ($adults < 1) {
            throw new InvalidArgumentException('Số người lớn phải ít nhất là 1 khách.');
        }
        if ($children < 0) {
            throw new InvalidArgumentException('Số lượng trẻ em không hợp lệ.');
        }
        if ($quantity < 1) {
            throw new InvalidArgumentException('Số lượng phòng đặt phải ít nhất là 1 phòng.');
        }

        $notes = trim((string)($bookData['notes'] ?? ''));
        if (mb_strlen($notes, 'UTF-8') > 500) {
            throw new InvalidArgumentException('Yêu cầu đặc biệt tối đa 500 ký tự.');
        }

        $pdo->beginTransaction();

        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $forUpdate = ($driver === 'mysql') ? ' FOR UPDATE' : '';

        $stmtRoom = $pdo->prepare(
            "SELECT r.*, COALESCE(ri.total_rooms, 1) AS total_rooms, COALESCE(ri.reserved_rooms, 0) AS reserved_rooms,
                    ri.inventory_id
             FROM rooms r
             LEFT JOIN room_inventory ri ON r.room_id = ri.room_id
             WHERE r.room_id = ?{$forUpdate}"
        );
        $stmtRoom->execute([$roomId]);
        $lockedRoom = $stmtRoom->fetch(PDO::FETCH_ASSOC);

        if (!$lockedRoom) {
            throw new RuntimeException('Không tìm thấy phòng yêu cầu trong hệ thống.');
        }

        $maxCapacity = max(1, (int)($lockedRoom['capacity'] ?? 2));
        $totalGuests = $adults + $children;
        if ($totalGuests > ($maxCapacity * $quantity)) {
            throw new InvalidArgumentException(
                "Tổng số khách ({$totalGuests} khách) vượt quá sức chứa tối đa của phòng này (" . ($maxCapacity * $quantity) . " khách). Vui lòng giảm số khách hoặc chọn hạng phòng lớn hơn."
            );
        }

        $roomStatus = (int)$lockedRoom['status'];
        if ($roomStatus === 0) {
            throw new RuntimeException('Phòng này hiện đang dọn dẹp hoặc bảo trì, vui lòng chọn phòng khác.');
        }
        if ($roomStatus === 2 && $checkinStr <= $todayStr && get_room_checkedin_qty($roomId, null, $pdo) === 0) {
            throw new RuntimeException('Phòng này hiện đang có khách lưu trú, vui lòng chọn ngày nhận phòng khác hoặc phòng khác.');
        }

        if (empty($lockedRoom['inventory_id'])) {
            $pdo->prepare("INSERT INTO room_inventory (room_id, total_rooms, reserved_rooms, updated_at) VALUES (?, 1, 0, CURRENT_TIMESTAMP)")
                ->execute([$roomId]);
            $lockedRoom['total_rooms'] = 1;
            $lockedRoom['reserved_rooms'] = 0;
        }

        $totalRooms = max(1, (int)$lockedRoom['total_rooms']);
        $overlapCount = get_room_overlap_booked_qty($roomId, $checkinStr, $checkoutStr, null, $pdo);
        if (($overlapCount + $quantity) > $totalRooms) {
            throw new RuntimeException('Phòng đã được đặt kín hoặc không đủ số lượng trong khoảng thời gian từ ' . format_date($checkinStr) . ' đến ' . format_date($checkoutStr) . '.');
        }

        $bookingCode = '';
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'GH' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4)) . '-' . random_int(100, 999);
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE booking_code = ?");
            $checkStmt->execute([$candidate]);
            if ((int)$checkStmt->fetchColumn() === 0) {
                $bookingCode = $candidate;
                break;
            }
        }
        if ($bookingCode === '') {
            $bookingCode = 'GH' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4))) . '-' . random_int(100, 999);
        }

        $unitPrice = (!empty($lockedRoom['sale_price']) && (float)$lockedRoom['sale_price'] > 0)
            ? (float)$lockedRoom['sale_price']
            : (float)($lockedRoom['price'] ?? 1500000);
        $pricing = calculate_booking_pricing($unitPrice, $nights, $couponCode, $quantity);
        $rawTotal = $pricing['room_total'];
        $totalAmount = $pricing['total_amount'];

        if ($couponCode !== '' && strtoupper($couponCode) === 'GRAND2026') {
            $couponNote = '[Mã ưu đãi: GRAND2026 -20%]';
            $notes = $notes !== '' ? ($notes . ' ' . $couponNote) : $couponNote;
        }

        $sqlBooking = "INSERT INTO bookings (booking_code, user_id, customer_name, customer_phone, customer_email, customer_id_card, check_in, check_out, adults, children, special_notes, total_amount, status, created_at)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', CURRENT_TIMESTAMP)";

        $userId = current_user()['id'] ?? null;
        if ($userId !== null && (int)$userId <= 0) {
            $userId = null;
        }
        $stmtBooking = $pdo->prepare($sqlBooking);
        $stmtBooking->execute([
            $bookingCode,
            $userId,
            $fullname,
            normalize_vn_phone($phoneRaw),
            $email,
            $idCard,
            $checkinStr,
            $checkoutStr,
            $adults,
            $children,
            $notes,
            $totalAmount
        ]);
        $bookingId = (int)$pdo->lastInsertId();

        $sqlItem = "INSERT INTO booking_items (booking_id, room_id, room_name, quantity, unit_price, subtotal)
                    VALUES (?, ?, ?, ?, ?, ?)";
        $stmtItem = $pdo->prepare($sqlItem);
        $roomTitle = ($lockedRoom['room_name'] ?? 'Phòng Khách Sạn') . ' (' . ($lockedRoom['room_number'] ?? 'P.100') . ')';
        $stmtItem->execute([
            $bookingId,
            $roomId,
            $roomTitle,
            $quantity,
            $unitPrice,
            $rawTotal
        ]);

        $sqlPayment = "INSERT INTO payments (booking_id, payment_method, amount, payment_status, created_at)
                       VALUES (?, ?, ?, 'pending', CURRENT_TIMESTAMP)";
        $stmtPayment = $pdo->prepare($sqlPayment);
        $stmtPayment->execute([
            $bookingId,
            $paymentMethod,
            $totalAmount
        ]);

        sync_room_inventory_and_status($pdo, $roomId, false);

        $pdo->commit();
        return $bookingCode;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof InvalidArgumentException || $e instanceof RuntimeException) {
            $errorMessage = $e->getMessage();
        } else {
            $errorMessage = 'Có lỗi xảy ra trong quá trình ghi dữ liệu đặt phòng. Vui lòng thử lại!';
        }
        error_log('Lỗi tạo booking: ' . $e->getMessage());
        return null;
    }
}

function get_booking_by_code(string $code): ?array
{
    $cleanCode = ltrim(trim($code), '#');
    if ($cleanCode === '') {
        return null;
    }
    $sql = "SELECT b.*, bi.room_id, bi.room_name, bi.unit_price, bi.quantity, bi.subtotal, bi.item_count,
                   p.payment_method, p.payment_status,
                   r.thumbnail, r.room_number, rc.category_name
            FROM bookings b
            LEFT JOIN (
                SELECT bi1.booking_id,
                       CAST(SUBSTRING_INDEX(GROUP_CONCAT(bi1.room_id ORDER BY bi1.item_id SEPARATOR ','), ',', 1) AS UNSIGNED) AS room_id,
                       GROUP_CONCAT(bi1.room_name ORDER BY bi1.item_id SEPARATOR ', ') AS room_name,
                       CAST(SUBSTRING_INDEX(GROUP_CONCAT(bi1.unit_price ORDER BY bi1.item_id SEPARATOR ','), ',', 1) AS DECIMAL(12,2)) AS unit_price,
                       SUM(bi1.quantity) AS quantity,
                       SUM(bi1.subtotal) AS subtotal,
                       COUNT(*) AS item_count
                FROM booking_items bi1
                GROUP BY bi1.booking_id
            ) bi ON b.booking_id = bi.booking_id
            LEFT JOIN (
                SELECT p1.booking_id, p1.payment_method, p1.payment_status
                FROM payments p1
                INNER JOIN (
                    SELECT booking_id, MAX(payment_id) AS max_payment_id
                    FROM payments
                    GROUP BY booking_id
                ) p2 ON p1.payment_id = p2.max_payment_id
            ) p ON b.booking_id = p.booking_id
            LEFT JOIN rooms r ON bi.room_id = r.room_id
            LEFT JOIN room_categories rc ON r.category_id = rc.category_id
            WHERE b.booking_code = ? OR b.booking_code = ?
            ORDER BY b.booking_id DESC
            LIMIT 1";
    return db()->fetchOne($sql, [$cleanCode, '#' . $cleanCode]);
}

function lookup_booking_records(string $identity, ?string $checkinDate = null, ?int $tripMonth = null, ?int $tripYear = null, ?string $secondaryContact = null): array
{
    $cleanIdentity = trim($identity);
    if ($cleanIdentity === '') {
        return [];
    }
    $compactPhone = normalize_vn_phone($cleanIdentity);
    $codeNoHash = ltrim($cleanIdentity, '#');
    $codeWithHash = $codeNoHash !== '' ? ('#' . $codeNoHash) : '';

    $identityParts = ["b.customer_phone = ?", "b.customer_email = ?"];
    $params = [$cleanIdentity, $cleanIdentity];
    if ($compactPhone !== '') {
        $identityParts[] = "b.customer_phone = ?";
        $params[] = $compactPhone;
    }
    if ($codeNoHash !== '') {
        $identityParts[] = "b.booking_code = ?";
        $identityParts[] = "b.booking_code = ?";
        $params[] = $codeNoHash;
        $params[] = $codeWithHash;
    }
    $conditions = ['(' . implode(' OR ', $identityParts) . ')'];

    $cleanSecondary = trim((string)($secondaryContact ?? ''));
    if ($cleanSecondary !== '') {
        $secPhone = normalize_vn_phone($cleanSecondary);
        $secParts = ["b.customer_phone = ?", "b.customer_email = ?"];
        $params[] = $cleanSecondary;
        $params[] = $cleanSecondary;
        if ($secPhone !== '') {
            $secParts[] = "b.customer_phone = ?";
            $params[] = $secPhone;
        }
        $conditions[] = '(' . implode(' OR ', $secParts) . ')';
    }

    if (!empty($checkinDate) && is_valid_iso_date($checkinDate)) {
        $conditions[] = "b.check_in = ?";
        $params[] = $checkinDate;
    } elseif ($tripMonth && $tripYear && $tripMonth >= 1 && $tripMonth <= 12 && $tripYear >= 2000 && $tripYear <= 2100) {
        $monthStart = sprintf('%04d-%02d-01', $tripYear, $tripMonth);
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $conditions[] = "b.check_in >= ? AND b.check_in <= ?";
        $params[] = $monthStart;
        $params[] = $monthEnd;
    }

    $where = implode(' AND ', $conditions);
    $sql = "SELECT b.booking_id, b.booking_code, b.user_id, b.customer_name, b.customer_phone,
                   b.customer_email, b.customer_id_card, b.check_in, b.check_out,
                   b.adults, b.children, b.special_notes, b.total_amount, b.status, b.created_at,
                   bi.item_id, bi.room_id, bi.room_name AS booked_room_name,
                   bi.quantity, bi.unit_price, bi.subtotal, bi.item_count,
                   p.payment_method, p.payment_status,
                   r.thumbnail, r.room_number, rc.category_name
            FROM bookings b
            LEFT JOIN (
                SELECT bi1.booking_id,
                       MIN(bi1.item_id) AS item_id,
                       MIN(bi1.room_id) AS room_id,
                       GROUP_CONCAT(bi1.room_name ORDER BY bi1.item_id SEPARATOR ', ') AS room_name,
                       SUM(bi1.quantity) AS quantity,
                       MIN(bi1.unit_price) AS unit_price,
                       SUM(bi1.subtotal) AS subtotal,
                       COUNT(*) AS item_count
                FROM booking_items bi1
                GROUP BY bi1.booking_id
            ) bi ON b.booking_id = bi.booking_id
            LEFT JOIN (
                SELECT p1.booking_id, p1.payment_method, p1.payment_status
                FROM payments p1
                INNER JOIN (
                    SELECT booking_id, MAX(payment_id) AS max_payment_id
                    FROM payments
                    GROUP BY booking_id
                ) p2 ON p1.payment_id = p2.max_payment_id
            ) p ON b.booking_id = p.booking_id
            LEFT JOIN rooms r ON bi.room_id = r.room_id
            LEFT JOIN room_categories rc ON r.category_id = rc.category_id
            WHERE {$where}
            ORDER BY b.booking_id DESC";

    return db()->fetchAll($sql, $params);
}

function admin_get_all_rooms(): array
{
    $today = date('Y-m-d');
    $sql = "SELECT r.*, rc.category_name, rc.slug AS category_slug,
                   COALESCE(ri.total_rooms, 1) AS total_rooms,
                   LEAST(
                       COALESCE(ri.total_rooms, 1),
                       COALESCE((
                           SELECT SUM(bi.quantity)
                           FROM booking_items bi
                           INNER JOIN bookings b ON bi.booking_id = b.booking_id
                           WHERE bi.room_id = r.room_id
                             AND (
                                 b.status = 'checkedin'
                                 OR (b.status IN ('pending', 'confirmed') AND b.check_in <= ? AND b.check_out > ?)
                             )
                       ), 0)
                   ) AS reserved_rooms
            FROM rooms r
            INNER JOIN room_categories rc ON r.category_id = rc.category_id
            LEFT JOIN room_inventory ri ON r.room_id = ri.room_id
            ORDER BY r.room_id DESC";
    return db()->fetchAll($sql, [$today, $today]);
}

function admin_check_room_number_exists(string $roomNumber, int $excludeId = 0): bool
{
    $sql = "SELECT COUNT(*) AS total FROM rooms WHERE room_number = ? AND room_id != ?";
    $row = db()->fetchOne($sql, [trim($roomNumber), $excludeId]);
    return ($row['total'] ?? 0) > 0;
}

function admin_check_room_slug_exists(string $slug, int $excludeId = 0): bool
{
    $sql = "SELECT COUNT(*) AS total FROM rooms WHERE slug = ? AND room_id != ?";
    $row = db()->fetchOne($sql, [trim($slug), $excludeId]);
    return ($row['total'] ?? 0) > 0;
}

function admin_generate_unique_room_slug(string $title, string $roomNo, int $excludeId = 0): string
{
    $base = slugify($title);
    $suffix = strtolower((string)preg_replace('/[^A-Za-z0-9]+/', '', $roomNo));
    $candidate = $suffix !== '' ? ($base . '-' . $suffix) : $base;
    if (!admin_check_room_slug_exists($candidate, $excludeId)) {
        return $candidate;
    }
    for ($i = 2; $i <= 50; $i++) {
        $next = $candidate . '-' . $i;
        if (!admin_check_room_slug_exists($next, $excludeId)) {
            return $next;
        }
    }
    return $candidate . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
}

function admin_save_room_amenities(int $roomId, array $amenities, ?PDO $pdo = null): void
{
    if ($roomId <= 0) return;
    $conn = $pdo ?? db()->pdo();
    $delStmt = $conn->prepare("DELETE FROM room_specifications WHERE room_id = ? AND (spec_name = 'Tiện ích' OR spec_name = 'amenity')");
    $delStmt->execute([$roomId]);
    $insStmt = $conn->prepare("INSERT INTO room_specifications (room_id, spec_name, spec_value, sort_order) VALUES (?, 'Tiện ích', ?, ?)");
    $order = 10;
    foreach ($amenities as $am) {
        $am = scalar_string($am);
        if ($am !== '') {
            $insStmt->execute([$roomId, $am, $order++]);
        }
    }
}

function admin_upsert_room_spec(int $roomId, string $specName, string $specValue, int $sortOrder, ?PDO $pdo = null): void
{
    $conn = $pdo ?? db()->pdo();
    $stmt = $conn->prepare("SELECT spec_id FROM room_specifications WHERE room_id = ? AND spec_name = ? LIMIT 1");
    $stmt->execute([$roomId, $specName]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($existing) {
        $conn->prepare("UPDATE room_specifications SET spec_value = ?, sort_order = ? WHERE spec_id = ?")
            ->execute([$specValue, $sortOrder, (int)$existing['spec_id']]);
    } else {
        $conn->prepare("INSERT INTO room_specifications (room_id, spec_name, spec_value, sort_order) VALUES (?, ?, ?, ?)")
            ->execute([$roomId, $specName, $specValue, $sortOrder]);
    }
}

function admin_insert_room(array $data, ?string &$errorMessage = null): int|bool
{
    $pdo = db()->pdo();
    $errorMessage = null;
    try {
        $categoryId = (int)($data['category_id'] ?? 0);
        $roomNumber = scalar_string($data['room_number'] ?? '');
        $roomName = scalar_string($data['room_name'] ?? '');
        $price = (float)($data['price'] ?? 0);
        $salePrice = (isset($data['sale_price']) && $data['sale_price'] !== '' && $data['sale_price'] !== null)
            ? (float)$data['sale_price']
            : null;
        $area = (int)($data['area'] ?? 35);
        $capacity = (int)($data['capacity'] ?? 2);
        $totalRooms = (int)($data['total_rooms'] ?? 1);
        $status = (int)($data['status'] ?? 1);

        if ($categoryId <= 0 || !admin_get_category_by_id($categoryId)) {
            $errorMessage = 'Hạng phòng không hợp lệ.';
            return false;
        }
        if ($roomNumber === '' || $roomName === '' || $price <= 0) {
            $errorMessage = 'Vui lòng nhập đầy đủ số phòng, tên phòng và đơn giá lớn hơn 0.';
            return false;
        }
        if ($salePrice !== null && ($salePrice <= 0 || $salePrice >= $price)) {
            $errorMessage = 'Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn đơn giá gốc.';
            return false;
        }
        if ($area <= 0 || $capacity <= 0 || $totalRooms <= 0) {
            $errorMessage = 'Diện tích, sức chứa và tổng số phòng phải lớn hơn 0.';
            return false;
        }
        if (!in_array($status, [0, 1, 2], true)) {
            $errorMessage = 'Trạng thái phòng không hợp lệ.';
            return false;
        }
        if (admin_check_room_number_exists($roomNumber)) {
            $errorMessage = "Số phòng '{$roomNumber}' đã tồn tại trong hệ thống.";
            return false;
        }

        $bedType = scalar_string($data['bed_type'] ?? '');
        $viewDir = scalar_string($data['view_direction'] ?? '');
        if ($bedType === '') $bedType = '1 Giường King';
        if ($viewDir === '') $viewDir = 'Hướng Thành Phố';

        $slug = scalar_string($data['slug'] ?? '');
        if ($slug === '' || admin_check_room_slug_exists($slug)) {
            $slug = admin_generate_unique_room_slug($roomName, $roomNumber);
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO rooms (category_id, room_number, room_name, slug, price, sale_price, area, capacity, bed_type, view_direction, short_description, thumbnail, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)"
        );
        $stmt->execute([
            $categoryId,
            $roomNumber,
            $roomName,
            $slug,
            $price,
            $salePrice,
            $area,
            $capacity,
            $bedType,
            $viewDir,
            scalar_string($data['short_description'] ?? ''),
            scalar_string($data['thumbnail'] ?? 'assets/images/room-p101.jpg'),
            $status,
        ]);

        $newId = (int)$pdo->lastInsertId();
        if ($newId <= 0) {
            $pdo->rollBack();
            $errorMessage = 'Không thể tạo mã phòng mới.';
            return false;
        }

        $pdo->prepare("INSERT INTO room_inventory (room_id, total_rooms, reserved_rooms, updated_at) VALUES (?, ?, 0, CURRENT_TIMESTAMP)")
            ->execute([$newId, $totalRooms]);

        admin_upsert_room_spec($newId, 'Diện tích', $area . ' m²', 1, $pdo);
        admin_upsert_room_spec($newId, 'Giường ngủ', $bedType, 2, $pdo);
        admin_upsert_room_spec($newId, 'Sức chứa', $capacity . ' Khách', 3, $pdo);
        admin_upsert_room_spec($newId, 'Hướng nhìn', $viewDir, 4, $pdo);

        if (!empty($data['amenities']) && is_array($data['amenities'])) {
            admin_save_room_amenities($newId, $data['amenities'], $pdo);
        }

        $pdo->commit();
        return $newId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Lỗi thêm phòng: ' . $e->getMessage());
        $errorMessage = 'Không thể lưu thông tin phòng mới vào CSDL.';
        return false;
    }
}

function get_room_min_required_inventory(int $roomId, ?PDO $pdo = null): int
{
    if ($roomId <= 0) {
        return 1;
    }
    $conn = $pdo ?? db()->pdo();
    $checkedinQty = get_room_checkedin_qty($roomId, null, $conn);
    $today = date('Y-m-d');

    $stmt = $conn->prepare(
        "SELECT b.check_in, b.check_out, bi.quantity
         FROM bookings b
         INNER JOIN booking_items bi ON b.booking_id = bi.booking_id
         WHERE bi.room_id = ?
           AND (
             b.status = 'checkedin'
             OR (b.status IN ('pending', 'confirmed') AND b.check_out >= ?)
           )"
    );
    $stmt->execute([$roomId, $today]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $events = [];
    foreach ($rows as $r) {
        $ci = (string)($r['check_in'] ?? '');
        $co = (string)($r['check_out'] ?? '');
        $qty = max(1, (int)($r['quantity'] ?? 1));
        if ($ci === '' || $co === '' || $co <= $ci) {
            continue;
        }
        $events[] = ['date' => $ci, 'delta' => $qty];
        $events[] = ['date' => $co, 'delta' => -$qty];
    }

    usort($events, static function (array $a, array $b): int {
        $cmp = strcmp($a['date'], $b['date']);
        if ($cmp !== 0) {
            return $cmp;
        }
        return $a['delta'] <=> $b['delta'];
    });

    $peak = $checkedinQty;
    $cur = 0;
    foreach ($events as $ev) {
        $cur += $ev['delta'];
        if ($cur > $peak) {
            $peak = $cur;
        }
    }
    return max(1, $peak);
}

function admin_update_room(int $roomId, array $data, ?string &$errorMessage = null): bool
{
    $pdo = db()->pdo();
    $errorMessage = null;
    if ($roomId <= 0) {
        $errorMessage = 'Mã phòng không hợp lệ.';
        return false;
    }

    try {
        $pdo->beginTransaction();
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $forUpdate = ($driver === 'mysql') ? ' FOR UPDATE' : '';

        $stmtExist = $pdo->prepare(
            "SELECT r.*, COALESCE(ri.total_rooms, 1) AS total_rooms, ri.inventory_id
             FROM rooms r
             LEFT JOIN room_inventory ri ON r.room_id = ri.room_id
             WHERE r.room_id = ?{$forUpdate}"
        );
        $stmtExist->execute([$roomId]);
        $existing = $stmtExist->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            $pdo->rollBack();
            $errorMessage = 'Không tìm thấy phòng cần cập nhật.';
            return false;
        }

        $categoryId = array_key_exists('category_id', $data) ? (int)$data['category_id'] : (int)$existing['category_id'];
        $roomNumber = array_key_exists('room_number', $data) ? scalar_string($data['room_number']) : (string)$existing['room_number'];
        $roomName = array_key_exists('room_name', $data) ? scalar_string($data['room_name']) : (string)$existing['room_name'];
        $price = array_key_exists('price', $data) ? (float)$data['price'] : (float)$existing['price'];
        $salePrice = array_key_exists('sale_price', $data)
            ? (($data['sale_price'] !== '' && $data['sale_price'] !== null) ? (float)$data['sale_price'] : null)
            : ($existing['sale_price'] !== null ? (float)$existing['sale_price'] : null);
        $area = array_key_exists('area', $data) ? (int)$data['area'] : (int)($existing['area'] ?? 35);
        $capacity = array_key_exists('capacity', $data) ? (int)$data['capacity'] : (int)($existing['capacity'] ?? 2);
        $totalRooms = array_key_exists('total_rooms', $data) ? (int)$data['total_rooms'] : max(1, (int)($existing['total_rooms'] ?? 1));
        $status = array_key_exists('status', $data) ? (int)$data['status'] : (int)$existing['status'];

        if ($categoryId <= 0 || !admin_get_category_by_id($categoryId)) {
            $pdo->rollBack();
            $errorMessage = 'Hạng phòng không hợp lệ.';
            return false;
        }
        if ($roomNumber === '' || $roomName === '' || $price <= 0) {
            $pdo->rollBack();
            $errorMessage = 'Vui lòng nhập đầy đủ số phòng, tên phòng và đơn giá lớn hơn 0.';
            return false;
        }
        if ($salePrice !== null && ($salePrice <= 0 || $salePrice >= $price)) {
            $pdo->rollBack();
            $errorMessage = 'Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn đơn giá gốc.';
            return false;
        }
        if ($area <= 0 || $capacity <= 0 || $totalRooms <= 0) {
            $pdo->rollBack();
            $errorMessage = 'Diện tích, sức chứa và tổng số phòng phải lớn hơn 0.';
            return false;
        }
        if (!in_array($status, [0, 1, 2], true)) {
            $pdo->rollBack();
            $errorMessage = 'Trạng thái phòng không hợp lệ.';
            return false;
        }
        if (admin_check_room_number_exists($roomNumber, $roomId)) {
            $pdo->rollBack();
            $errorMessage = "Số phòng '{$roomNumber}' đã tồn tại trong hệ thống.";
            return false;
        }

        $checkedinNow = get_room_checkedin_qty($roomId, null, $pdo);
        if ($status === 0 && $checkedinNow > 0) {
            $pdo->rollBack();
            $errorMessage = "Không thể chuyển phòng sang Bảo trì vì hiện đang có {$checkedinNow} phòng có khách lưu trú (Check-in).";
            return false;
        }

        $minRequired = get_room_min_required_inventory($roomId, $pdo);
        if ($totalRooms < $minRequired) {
            $pdo->rollBack();
            $errorMessage = "Không thể giảm tổng số phòng xuống {$totalRooms} vì đang có tối đa {$minRequired} phòng đã được đặt hoặc đang có khách lưu trú.";
            return false;
        }

        $bedType = scalar_string($data['bed_type'] ?? ($existing['bed_type'] ?? '1 Giường King'));
        $viewDir = scalar_string($data['view_direction'] ?? ($existing['view_direction'] ?? 'Hướng Thành Phố'));
        if ($bedType === '') $bedType = (string)($existing['bed_type'] ?? '1 Giường King');
        if ($viewDir === '') $viewDir = (string)($existing['view_direction'] ?? 'Hướng Thành Phố');

        $slug = scalar_string($data['slug'] ?? ($existing['slug'] ?? ''));
        if ($slug === '' || admin_check_room_slug_exists($slug, $roomId)) {
            $slug = admin_generate_unique_room_slug($roomName, $roomNumber, $roomId);
        }

        $stmtUpd = $pdo->prepare(
            "UPDATE rooms SET
                category_id = ?,
                room_number = ?,
                room_name = ?,
                slug = ?,
                price = ?,
                sale_price = ?,
                area = ?,
                capacity = ?,
                bed_type = ?,
                view_direction = ?,
                short_description = ?,
                thumbnail = ?,
                status = ?
             WHERE room_id = ?"
        );
        $stmtUpd->execute([
            $categoryId,
            $roomNumber,
            $roomName,
            $slug,
            $price,
            $salePrice,
            $area,
            $capacity,
            $bedType,
            $viewDir,
            scalar_string($data['short_description'] ?? ''),
            scalar_string($data['thumbnail'] ?? ($existing['thumbnail'] ?? 'assets/images/room-p101.jpg')),
            $status,
            $roomId,
        ]);

        if (!empty($existing['inventory_id'])) {
            $pdo->prepare("UPDATE room_inventory SET total_rooms = ?, updated_at = CURRENT_TIMESTAMP WHERE room_id = ?")
                ->execute([$totalRooms, $roomId]);
        } else {
            $pdo->prepare("INSERT INTO room_inventory (room_id, total_rooms, reserved_rooms, updated_at) VALUES (?, ?, 0, CURRENT_TIMESTAMP)")
                ->execute([$roomId, $totalRooms]);
        }

        $oldTotalRooms = max(1, (int)($existing['total_rooms'] ?? 1));
        $oldStatus = (int)($existing['status'] ?? 1);
        $allowRelease = ($oldStatus === 2 && $status === 2 && $checkedinNow >= $oldTotalRooms && $checkedinNow < $totalRooms);
        sync_room_inventory_and_status($pdo, $roomId, $allowRelease);

        admin_upsert_room_spec($roomId, 'Diện tích', $area . ' m²', 1, $pdo);
        admin_upsert_room_spec($roomId, 'Giường ngủ', $bedType, 2, $pdo);
        admin_upsert_room_spec($roomId, 'Sức chứa', $capacity . ' Khách', 3, $pdo);
        admin_upsert_room_spec($roomId, 'Hướng nhìn', $viewDir, 4, $pdo);

        if (isset($data['amenities']) && is_array($data['amenities'])) {
            admin_save_room_amenities($roomId, $data['amenities'], $pdo);
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Lỗi cập nhật phòng: ' . $e->getMessage());
        $errorMessage = 'Không thể cập nhật thông tin phòng trong CSDL.';
        return false;
    }
}

function admin_delete_room(int $roomId, ?string &$outcome = null): bool
{
    $outcome = 'error';
    if ($roomId <= 0) {
        $outcome = 'not_found';
        return false;
    }

    $pdo = db()->pdo();
    try {
        $pdo->beginTransaction();
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $forUpdate = ($driver === 'mysql') ? ' FOR UPDATE' : '';

        $stmtRoom = $pdo->prepare("SELECT room_id, status FROM rooms WHERE room_id = ?{$forUpdate}");
        $stmtRoom->execute([$roomId]);
        $existing = $stmtRoom->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            $pdo->rollBack();
            $outcome = 'not_found';
            return false;
        }

        $checkedinQty = get_room_checkedin_qty($roomId, null, $pdo);
        if ($checkedinQty > 0) {
            $pdo->rollBack();
            $outcome = 'has_checkedin';
            return false;
        }

        $stmtBooking = $pdo->prepare("SELECT COUNT(*) FROM booking_items WHERE room_id = ?");
        $stmtBooking->execute([$roomId]);
        if ((int)$stmtBooking->fetchColumn() > 0) {
            $pdo->prepare("UPDATE rooms SET status = 0 WHERE room_id = ?")->execute([$roomId]);
            $pdo->commit();
            $outcome = 'deactivated';
            return true;
        }

        $pdo->prepare("DELETE FROM room_specifications WHERE room_id = ?")->execute([$roomId]);
        $pdo->prepare("DELETE FROM room_inventory WHERE room_id = ?")->execute([$roomId]);
        $pdo->prepare("DELETE FROM rooms WHERE room_id = ?")->execute([$roomId]);
        $pdo->commit();
        $outcome = 'deleted';
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Lỗi xóa phòng: ' . $e->getMessage());
        $outcome = 'error';
        return false;
    }
}

function admin_get_all_bookings(string $search = '', string $status = ''): array
{
    $conditions = ["1=1"];
    $params = [];

    if (!empty($search)) {
        $rawSearch = trim($search);
        $cleanCode = ltrim($rawSearch, '#');
        $normPhone = normalize_vn_phone($rawSearch);
        $kw = '%' . escape_like_pattern($rawSearch) . '%';
        $kwCode = '%' . escape_like_pattern($cleanCode) . '%';
        $kwPhone = '%' . escape_like_pattern($normPhone !== '' ? $normPhone : $rawSearch) . '%';
        $conditions[] = "(b.booking_code LIKE ? ESCAPE '\\\\' OR b.booking_code LIKE ? ESCAPE '\\\\' OR b.customer_name LIKE ? ESCAPE '\\\\' OR b.customer_phone LIKE ? ESCAPE '\\\\' OR b.customer_phone LIKE ? ESCAPE '\\\\' OR b.customer_email LIKE ? ESCAPE '\\\\')";
        $params[] = $kw;
        $params[] = $kwCode;
        $params[] = $kw;
        $params[] = $kw;
        $params[] = $kwPhone;
        $params[] = $kw;
    }

    if (!empty($status)) {
        $conditions[] = "b.status = ?";
        $params[] = trim($status);
    }

    $where = implode(' AND ', $conditions);
    $sql = "SELECT b.*, bi.room_id, bi.room_name, bi.quantity, bi.item_count, p.payment_method, p.payment_status
            FROM bookings b
            LEFT JOIN (
                SELECT bi1.booking_id,
                       MIN(bi1.room_id) AS room_id,
                       GROUP_CONCAT(bi1.room_name ORDER BY bi1.item_id SEPARATOR ', ') AS room_name,
                       SUM(bi1.quantity) AS quantity,
                       COUNT(*) AS item_count
                FROM booking_items bi1
                GROUP BY bi1.booking_id
            ) bi ON b.booking_id = bi.booking_id
            LEFT JOIN (
                SELECT p1.booking_id, p1.payment_method, p1.payment_status
                FROM payments p1
                INNER JOIN (
                    SELECT booking_id, MAX(payment_id) AS max_payment_id
                    FROM payments
                    GROUP BY booking_id
                ) p2 ON p1.payment_id = p2.max_payment_id
            ) p ON b.booking_id = p.booking_id
            WHERE {$where}
            ORDER BY b.booking_id DESC";

    return db()->fetchAll($sql, $params);
}

function admin_update_booking_status(int $bookingId, string $status): bool
{
    $validStatuses = ['pending', 'confirmed', 'checkedin', 'completed', 'cancelled'];
    if ($bookingId <= 0 || !in_array($status, $validStatuses, true)) {
        return false;
    }

    $pdo = db()->pdo();
    try {
        $pdo->beginTransaction();

        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $forUpdate = ($driver === 'mysql') ? ' FOR UPDATE' : '';

        $stmtBooking = $pdo->prepare("SELECT booking_id, status, check_in, check_out FROM bookings WHERE booking_id = ?{$forUpdate}");
        $stmtBooking->execute([$bookingId]);
        $booking = $stmtBooking->fetch(PDO::FETCH_ASSOC);
        if (!$booking) {
            $pdo->rollBack();
            return false;
        }

        $oldStatus = (string)$booking['status'];
        if ($oldStatus === $status) {
            $pdo->commit();
            return true;
        }

        $allowedTransitions = [
            'pending'   => ['confirmed', 'checkedin', 'cancelled'],
            'confirmed' => ['checkedin', 'cancelled'],
            'checkedin' => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];
        if (!in_array($status, $allowedTransitions[$oldStatus] ?? [], true)) {
            $pdo->rollBack();
            return false;
        }

        $stmtItems = $pdo->prepare("SELECT room_id, quantity FROM booking_items WHERE booking_id = ?");
        $stmtItems->execute([$bookingId]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        if ($status === 'checkedin') {
            foreach ($items as $item) {
                $roomId = (int)($item['room_id'] ?? 0);
                $qty = max(1, (int)($item['quantity'] ?? 1));
                if ($roomId <= 0) {
                    continue;
                }
                $stmtInv = $pdo->prepare(
                    "SELECT r.status, COALESCE(ri.total_rooms, 1) AS total_rooms
                     FROM rooms r
                     LEFT JOIN room_inventory ri ON r.room_id = ri.room_id
                     WHERE r.room_id = ?{$forUpdate}"
                );
                $stmtInv->execute([$roomId]);
                $inv = $stmtInv->fetch(PDO::FETCH_ASSOC);
                if (!$inv || (int)$inv['status'] === 0) {
                    $pdo->rollBack();
                    return false;
                }
                $totalRooms = max(1, (int)$inv['total_rooms']);
                $checkedinQty = get_room_checkedin_qty($roomId, $bookingId, $pdo);
                if ($checkedinQty + $qty > $totalRooms) {
                    $pdo->rollBack();
                    return false;
                }
            }
        }

        $stmtUpdate = $pdo->prepare("UPDATE bookings SET status = ? WHERE booking_id = ?");
        $stmtUpdate->execute([$status, $bookingId]);

        $affectedRoomIds = [];
        foreach ($items as $item) {
            $roomId = (int)($item['room_id'] ?? 0);
            if ($roomId > 0) {
                $affectedRoomIds[$roomId] = true;
            }
        }
        $allowStatusRelease = ($oldStatus === 'checkedin' && in_array($status, ['completed', 'cancelled'], true));
        foreach (array_keys($affectedRoomIds) as $roomId) {
            sync_room_inventory_and_status($pdo, (int)$roomId, $allowStatusRelease);
        }

        if (in_array($status, ['confirmed', 'checkedin', 'completed'], true)) {
            $pdo->prepare("UPDATE payments SET payment_status = 'paid', paid_at = COALESCE(paid_at, CURRENT_TIMESTAMP) WHERE booking_id = ?")
                ->execute([$bookingId]);
        } elseif ($status === 'pending') {
            $pdo->prepare("UPDATE payments SET payment_status = 'pending', paid_at = NULL WHERE booking_id = ?")
                ->execute([$bookingId]);
        } elseif ($status === 'cancelled') {
            $stmtPay = $pdo->prepare("SELECT payment_status FROM payments WHERE booking_id = ? LIMIT 1");
            $stmtPay->execute([$bookingId]);
            $pay = $stmtPay->fetch(PDO::FETCH_ASSOC);
            if ($pay) {
                $nextPayStatus = ($pay['payment_status'] === 'paid') ? 'refunded' : 'failed';
                $pdo->prepare("UPDATE payments SET payment_status = ? WHERE booking_id = ?")
                    ->execute([$nextPayStatus, $bookingId]);
            }
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Lỗi cập nhật trạng thái booking: ' . $e->getMessage());
        return false;
    }
}

function admin_delete_booking(int $bookingId, ?string &$errorMessage = null): bool
{
    $errorMessage = null;
    if ($bookingId <= 0) {
        $errorMessage = 'Mã đơn đặt phòng không hợp lệ.';
        return false;
    }

    $pdo = db()->pdo();
    try {
        $pdo->beginTransaction();

        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $forUpdate = ($driver === 'mysql') ? ' FOR UPDATE' : '';

        $stmtBooking = $pdo->prepare("SELECT booking_id, status FROM bookings WHERE booking_id = ?{$forUpdate}");
        $stmtBooking->execute([$bookingId]);
        $booking = $stmtBooking->fetch(PDO::FETCH_ASSOC);
        if (!$booking) {
            $pdo->rollBack();
            $errorMessage = 'Không tìm thấy đơn đặt phòng cần xóa.';
            return false;
        }

        $bookingStatus = (string)($booking['status'] ?? '');
        if (!in_array($bookingStatus, ['completed', 'cancelled'], true)) {
            $pdo->rollBack();
            $errorMessage = 'Không thể xóa đơn đang xử lý (Chờ duyệt, Đã xác nhận hoặc Đang lưu trú). Vui lòng hủy hoặc hoàn tất đơn trước khi xóa.';
            return false;
        }

        $stmtItems = $pdo->prepare("SELECT room_id, quantity FROM booking_items WHERE booking_id = ?");
        $stmtItems->execute([$bookingId]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        $affectedRoomIds = [];
        foreach ($items as $item) {
            $roomId = (int)($item['room_id'] ?? 0);
            if ($roomId > 0) {
                $affectedRoomIds[$roomId] = true;
            }
        }

        $pdo->prepare("DELETE FROM payments WHERE booking_id = ?")->execute([$bookingId]);
        $pdo->prepare("DELETE FROM booking_items WHERE booking_id = ?")->execute([$bookingId]);
        $pdo->prepare("DELETE FROM bookings WHERE booking_id = ?")->execute([$bookingId]);

        foreach (array_keys($affectedRoomIds) as $roomId) {
            sync_room_inventory_and_status($pdo, (int)$roomId, false);
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Lỗi xóa booking: ' . $e->getMessage());
        $errorMessage = 'Không thể xóa đơn đặt phòng khỏi CSDL.';
        return false;
    }
}

function admin_get_dashboard_stats(): array
{
    $totalRooms = (int)(db()->fetchOne("SELECT COUNT(*) AS total FROM rooms")['total'] ?? 0);
    $operationalRooms = (int)(db()->fetchOne("SELECT COUNT(*) AS total FROM rooms WHERE status IN (1, 2)")['total'] ?? 0);
    $maintenanceRooms = max(0, $totalRooms - $operationalRooms);
    $vacantRooms = (int)(db()->fetchOne("SELECT COUNT(*) AS total FROM rooms WHERE status = 1")['total'] ?? 0);
    $checkedinUnits = (int)(db()->fetchOne(
        "SELECT COALESCE(SUM(bi.quantity), 0) AS total
         FROM bookings b
         INNER JOIN booking_items bi ON b.booking_id = bi.booking_id
         WHERE b.status = 'checkedin'"
    )['total'] ?? 0);
    $manualOccupied = (int)(db()->fetchOne(
        "SELECT COUNT(*) AS total
         FROM rooms r
         WHERE r.status = 2
           AND NOT EXISTS (
             SELECT 1 FROM booking_items bi
             INNER JOIN bookings b ON bi.booking_id = b.booking_id
             WHERE bi.room_id = r.room_id AND b.status = 'checkedin'
           )"
    )['total'] ?? 0);
    $occupiedRooms = $checkedinUnits + $manualOccupied;

    $todayStart = date('Y-m-d') . ' 00:00:00';
    $todayBookings = (int)(db()->fetchOne("SELECT COUNT(*) AS total FROM bookings WHERE created_at >= ? OR status = 'pending'", [$todayStart])['total'] ?? 0);

    $revenueRow = db()->fetchOne("SELECT SUM(amount) AS total FROM payments WHERE payment_status = 'paid'");
    $totalRevenue = (float)($revenueRow['total'] ?? 0);
    if ($totalRevenue <= 0) {
        $revenueRow = db()->fetchOne("SELECT SUM(total_amount) AS total FROM bookings WHERE status IN ('confirmed', 'checkedin', 'completed')");
        $totalRevenue = (float)($revenueRow['total'] ?? 0);
    }

    $guestsRow = db()->fetchOne("SELECT SUM(adults + children) AS total FROM bookings WHERE status = 'checkedin'");
    $activeGuests = (int)($guestsRow['total'] ?? 0);

    $vacantRate = $operationalRooms > 0 ? round(($vacantRooms / $operationalRooms) * 100, 1) : 0.0;
    $occupancyRate = $operationalRooms > 0 ? round((min($operationalRooms, max(0, $operationalRooms - $vacantRooms)) / $operationalRooms) * 100, 1) : 0.0;

    return [
        'total_rooms'       => $totalRooms,
        'operational_rooms' => $operationalRooms,
        'maintenance_rooms' => $maintenanceRooms,
        'vacant_rooms'      => $vacantRooms,
        'occupied_rooms'    => $occupiedRooms,
        'today_bookings'    => $todayBookings,
        'active_guests'     => $activeGuests,
        'total_revenue'     => $totalRevenue,
        'vacant_rate'       => $vacantRate,
        'occupancy_rate'    => $occupancyRate,
    ];
}

function admin_get_recent_bookings(int $limit = 5): array
{
    $sql = "SELECT b.*, bi.room_name, bi.quantity, bi.item_count, p.payment_method, p.payment_status
            FROM bookings b
            LEFT JOIN (
                SELECT bi1.booking_id,
                       GROUP_CONCAT(bi1.room_name ORDER BY bi1.item_id SEPARATOR ', ') AS room_name,
                       SUM(bi1.quantity) AS quantity,
                       COUNT(*) AS item_count
                FROM booking_items bi1
                GROUP BY bi1.booking_id
            ) bi ON b.booking_id = bi.booking_id
            LEFT JOIN (
                SELECT p1.booking_id, p1.payment_method, p1.payment_status
                FROM payments p1
                INNER JOIN (
                    SELECT booking_id, MAX(payment_id) AS max_payment_id
                    FROM payments
                    GROUP BY booking_id
                ) p2 ON p1.payment_id = p2.max_payment_id
            ) p ON b.booking_id = p.booking_id
            ORDER BY b.booking_id DESC
            LIMIT " . max(1, (int)$limit);
    return db()->fetchAll($sql, []);
}

function authenticate_user(string $identifier, string $password, ?string $role = null): ?array
{
    $cleanId = trim($identifier);
    if ($cleanId === '') {
        return null;
    }
    $normPhone = normalize_vn_phone($cleanId);
    $params = [$cleanId, $cleanId, $cleanId, $normPhone];

    if ($role !== null && $role !== '') {
        if ($role === 'staff') {
            $sql = "SELECT * FROM users WHERE (username = ? OR email = ? OR phone = ? OR phone = ?) AND role IN ('admin', 'receptionist') AND status = 1 LIMIT 1";
        } elseif (in_array($role, ['admin', 'receptionist', 'customer'], true)) {
            $sql = "SELECT * FROM users WHERE (username = ? OR email = ? OR phone = ? OR phone = ?) AND role = ? AND status = 1 LIMIT 1";
            $params[] = $role;
        } else {
            return null;
        }
    } else {
        $sql = "SELECT * FROM users WHERE (username = ? OR email = ? OR phone = ? OR phone = ?) AND status = 1 LIMIT 1";
    }

    $user = db()->fetchOne($sql, $params);
    if (!$user) {
        return null;
    }

    if (password_verify($password, $user['password'])) {
        return $user;
    }

    return null;
}

function register_user(array $data): array
{
    $fullname = trim((string)($data['fullname'] ?? ''));
    $phoneRaw = trim((string)($data['phone'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $password = trim((string)($data['password'] ?? ''));

    if ($fullname === '' || $phoneRaw === '' || $email === '' || $password === '') {
        return ['success' => false, 'message' => 'Vui lòng điền đầy đủ tất cả các trường thông tin!'];
    }
    if (mb_strlen($fullname, 'UTF-8') < 2) {
        return ['success' => false, 'message' => 'Họ và tên phải có ít nhất 2 ký tự!'];
    }
    if (!is_valid_vn_phone($phoneRaw)) {
        return ['success' => false, 'message' => 'Số điện thoại không hợp lệ (10-11 số, bắt đầu bằng 0 hoặc +84)!'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Địa chỉ Email không hợp lệ!'];
    }
    if (mb_strlen($password, 'UTF-8') < 6) {
        return ['success' => false, 'message' => 'Mật khẩu phải có ít nhất 6 ký tự!'];
    }

    $phone = normalize_vn_phone($phoneRaw);

    $existEmail = db()->fetchOne("SELECT user_id FROM users WHERE email = ? OR username = ? LIMIT 1", [$email, $email]);
    if ($existEmail) {
        return ['success' => false, 'message' => 'Email này đã được đăng ký tài khoản. Vui lòng dùng email khác hoặc đăng nhập!'];
    }
    $existPhone = db()->fetchOne("SELECT user_id FROM users WHERE phone = ? OR phone = ? LIMIT 1", [$phone, $phoneRaw]);
    if ($existPhone) {
        return ['success' => false, 'message' => 'Số điện thoại này đã tồn tại trên hệ thống!'];
    }

    $usernameBase = preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $email)[0]) ?: 'user';
    $usernameBase = substr($usernameBase, 0, 60);
    $username = '';
    for ($i = 0; $i < 10; $i++) {
        $candidate = $usernameBase . random_int(100, 9999);
        $taken = db()->fetchOne("SELECT user_id FROM users WHERE username = ? LIMIT 1", [$candidate]);
        if (!$taken) {
            $username = $candidate;
            break;
        }
    }
    if ($username === '') {
        $username = $usernameBase . '_' . substr(bin2hex(random_bytes(4)), 0, 7);
    }

    $hashedPass = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (username, password, full_name, email, phone, role, status, created_at)
            VALUES (?, ?, ?, ?, ?, 'customer', 1, CURRENT_TIMESTAMP)";

    $res = db()->execute($sql, [$username, $hashedPass, $fullname, $email, $phone]);
    if ($res) {
        return ['success' => true, 'message' => 'Đăng ký tài khoản thành công!'];
    }

    return ['success' => false, 'message' => 'Đã có lỗi xảy ra trong quá trình tạo tài khoản.'];
}

function save_contact_message(string $name, string $email, string $phone, string $message, ?string $subject = null): bool
{
    $name = trim($name);
    $email = trim($email);
    $phone = trim($phone);
    $message = trim($message);
    $subject = $subject !== null ? trim($subject) : null;
    if (
        $name === '' || mb_strlen($name, 'UTF-8') > 100
        || $email === '' || mb_strlen($email, 'UTF-8') > 150
        || mb_strlen($phone, 'UTF-8') > 30
        || $message === '' || mb_strlen($message, 'UTF-8') > 500
        || ($subject !== null && mb_strlen($subject, 'UTF-8') > 200)
    ) {
        return false;
    }
    try {
        $sql = "INSERT INTO contacts (name, email, phone, subject, message, status, created_at)
                VALUES (?, ?, ?, ?, ?, 'unread', CURRENT_TIMESTAMP)";
        return db()->execute($sql, [$name, $email, $phone, $subject !== '' ? $subject : null, $message]);
    } catch (Throwable $e) {
        error_log('Lỗi lưu liên hệ: ' . $e->getMessage());
        return false;
    }
}

function admin_update_contact_status(int $contactId, string $status): bool
{
    if ($contactId <= 0 || !in_array($status, ['unread', 'read', 'replied'], true)) {
        return false;
    }
    try {
        return db()->execute("UPDATE contacts SET status = ? WHERE contact_id = ?", [$status, $contactId]);
    } catch (Throwable $e) {
        error_log('Lỗi cập nhật trạng thái liên hệ: ' . $e->getMessage());
        return false;
    }
}

function get_all_services(): array
{
    try {
        $sql = "SELECT * FROM services WHERE status = 1 ORDER BY service_id ASC";
        return db()->fetchAll($sql, []);
    } catch (Throwable $e) {
        return [];
    }
}

function admin_get_recent_contacts(int $limit = 10): array
{
    try {
        $sql = "SELECT * FROM contacts ORDER BY contact_id DESC LIMIT " . (int)$limit;
        return db()->fetchAll($sql, []);
    } catch (Throwable $e) {
        return [];
    }
}

function restore_remembered_session(): void
{
    if (is_logged_in() || empty($_COOKIE['gh_remember'])) {
        return;
    }
    $scriptBase = basename(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptBase === 'logout.php') {
        return;
    }
    $decoded = base64_decode((string)$_COOKIE['gh_remember'], true);
    if ($decoded === false) {
        clear_remember_cookie();
        return;
    }
    $parts = explode('|', $decoded, 3);
    if (count($parts) !== 3) {
        clear_remember_cookie();
        return;
    }
    [$uidRaw, $expRaw, $sig] = $parts;
    $userId = (int)$uidRaw;
    $expires = (int)$expRaw;
    if ($userId <= 0 || $expires < time()) {
        clear_remember_cookie();
        return;
    }
    try {
        $user = db()->fetchOne("SELECT * FROM users WHERE user_id = ? AND status = 1 LIMIT 1", [$userId]);
        if (!$user || empty($user['password'])) {
            clear_remember_cookie();
            return;
        }
        $expected = hash_hmac('sha256', $userId . '|' . $expires . '|' . $user['password'], remember_token_secret());
        if (!hash_equals($expected, $sig)) {
            clear_remember_cookie();
            return;
        }
        if (in_array($user['role'] ?? '', ['admin', 'receptionist'], true)) {
            $fullName = $user['full_name'] ?? $user['username'] ?? 'Quản Trị Viên';
            $_SESSION['staff'] = [
                'user_id'   => $userId,
                'username'  => $user['username'] ?? '',
                'fullname'  => $fullName,
                'full_name' => $fullName,
                'email'     => $user['email'] ?? '',
                'phone'     => $user['phone'] ?? '',
                'role'      => $user['role'],
            ];
        }
        set_user_session($user);
    } catch (Throwable $e) {
        error_log('[remember_me] ' . $e->getMessage());
    }
}

restore_remembered_session();

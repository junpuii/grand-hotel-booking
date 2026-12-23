<?php
declare(strict_types=1);
/** API (admin): Them / sua phong. POST multipart/form-data tu admin/room-add.php */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/room-list.php');
    exit;
}

function back(string $msg, bool $ok = false): void
{
    echo '<div style="font-family:sans-serif;text-align:center;padding:60px 20px;">'
        . '<h2 style="color:' . ($ok ? '#059669' : '#dc2626') . ';">' . e($msg) . '</h2>'
        . '<a href="../admin/room-list.php" style="display:inline-block;margin-top:16px;padding:10px 24px;background:#0b1a2c;color:#fff;text-decoration:none;border-radius:6px;">Về danh sách phòng</a></div>';
    exit;
}

if (!verify_csrf_token()) {
    back('Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
}

$roomId = (int)request_string($_POST, 'room_id', '0');
$editOf = request_string($_POST, 'edit_of');
$roomNo = request_string($_POST, 'room_no') ?: request_string($_POST, 'room_number');
$title = request_string($_POST, 'title') ?: request_string($_POST, 'room_name');
$categoryIn = request_string($_POST, 'category') ?: request_string($_POST, 'category_id', 'deluxe');
$priceRaw = request_string($_POST, 'price', '0');
$price = is_numeric($priceRaw) ? (float)$priceRaw : 0.0;
$salePriceRaw = request_string($_POST, 'sale_price');
if ($salePriceRaw !== '' && !is_numeric($salePriceRaw)) {
    back('Giá khuyến mãi không hợp lệ.');
}
$salePrice = ($salePriceRaw !== '') ? (float)$salePriceRaw : null;
$areaRaw = request_string($_POST, 'area', '35');
$capacityRaw = request_string($_POST, 'capacity', '2');
if (!ctype_digit($areaRaw) || (int)$areaRaw <= 0 || !ctype_digit($capacityRaw) || (int)$capacityRaw <= 0) {
    back('Diện tích và sức chứa phải là số nguyên lớn hơn 0.');
}
$area = (int)$areaRaw;
$capacity = (int)$capacityRaw;
$bedType = request_string($_POST, 'bed_type') ?: request_string($_POST, 'bed');
$viewDirection = request_string($_POST, 'view_direction');
$description = request_string($_POST, 'description') ?: request_string($_POST, 'short_description');
$statusIn = request_string($_POST, 'status', '1');
$status = ($statusIn === 'repair' || $statusIn === '0') ? 0 : (($statusIn === 'occupied' || $statusIn === '2') ? 2 : 1);

$postedAmenities = $_POST['amenities'] ?? ($_POST['amen'] ?? []);
if (!is_array($postedAmenities)) {
    $postedAmenities = [];
}
$postedAmenities = array_values(array_filter(array_map(static fn($v): string => scalar_string($v), $postedAmenities), static fn(string $v): bool => $v !== ''));

if ($roomNo === '' || $title === '' || $price <= 0) {
    back('Vui lòng nhập đầy đủ số phòng, tên hiển thị và đơn giá hợp lệ.');
}
if ($salePrice !== null && ($salePrice <= 0 || $salePrice >= $price)) {
    back('Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn đơn giá gốc.');
}

try {
    $categories = get_all_room_categories();
    $categoryId = 0;
    if (ctype_digit($categoryIn)) {
        $candId = (int)$categoryIn;
        foreach ($categories as $cat) {
            if ((int)$cat['category_id'] === $candId) {
                $categoryId = $candId;
                break;
            }
        }
    } elseif ($categoryIn !== '') {
        foreach ($categories as $cat) {
            if ($cat['slug'] === $categoryIn) {
                $categoryId = (int)$cat['category_id'];
                break;
            }
        }
    }
    if ($categoryId <= 0) {
        back('Hạng phòng không hợp lệ.');
    }

    if ($roomId <= 0 && $editOf !== '') {
        $existingRoom = get_room_by_number($editOf);
        if ($existingRoom) {
            $roomId = (int)$existingRoom['room_id'];
        }
    } else {
        $existingRoom = ($roomId > 0) ? get_room_by_id($roomId) : null;
    }

    if (admin_check_room_number_exists($roomNo, $roomId)) {
        back("Số phòng '{$roomNo}' đã tồn tại trong hệ thống.");
    }

    $oldThumbnail = (string)($existingRoom['thumbnail'] ?? '');
    $thumbnail = $oldThumbnail !== '' ? $oldThumbnail : 'assets/images/room-p101.jpg';
    $newUploadedPhysicalPath = null;
    if (!empty($_FILES['image']['name'])) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            back('Lỗi tải tệp ảnh lên máy chủ.');
        }
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $fileExt = strtolower(pathinfo((string)$_FILES['image']['name'], PATHINFO_EXTENSION));
        $tmpPath = (string)$_FILES['image']['tmp_name'];
        if (!in_array($fileExt, $allowedExts, true)) {
            back('Ảnh phải là JPG, PNG hoặc WEBP.');
        }
        if ((int)$_FILES['image']['size'] > 5 * 1024 * 1024) {
            back('Ảnh vượt quá giới hạn 5MB.');
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_file($finfo, $tmpPath) : '';
        if ($finfo) finfo_close($finfo);
        $imgInfo = @getimagesize($tmpPath);
        if (!in_array($mime, $allowedMimes, true) || $imgInfo === false) {
            back('Nội dung tệp không phải hình ảnh hợp lệ.');
        }
        $uploadDir = dirname(__DIR__) . '/assets/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $safeName = 'room_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
        $destPath = $uploadDir . '/' . $safeName;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            back('Không thể lưu tệp ảnh vào máy chủ.');
        }
        $thumbnail = 'assets/uploads/' . $safeName;
        $newUploadedPhysicalPath = $destPath;
    }

    $slug = admin_generate_unique_room_slug($title, $roomNo, $roomId);
    if (array_key_exists('total_rooms', $_POST) && !is_scalar($_POST['total_rooms'])) {
        back('Tổng số phòng không hợp lệ.');
    }
    $totalRoomsRaw = request_string($_POST, 'total_rooms', (string)($existingRoom['total_rooms'] ?? 1));
    if (!ctype_digit($totalRoomsRaw) || (int)$totalRoomsRaw <= 0) {
        back('Tổng số phòng phải là số nguyên lớn hơn 0.');
    }
    $totalRooms = (int)$totalRoomsRaw;
    $roomData = [
        'category_id'       => $categoryId,
        'room_number'       => $roomNo,
        'room_name'         => $title,
        'slug'              => $slug,
        'price'             => $price,
        'sale_price'        => $salePrice,
        'area'              => $area,
        'capacity'          => $capacity,
        'total_rooms'       => $totalRooms,
        'bed_type'          => $bedType !== '' ? $bedType : ($existingRoom['bed_type'] ?? '1 Giường King'),
        'view_direction'    => $viewDirection !== '' ? $viewDirection : ($existingRoom['view_direction'] ?? 'Hướng Thành Phố'),
        'short_description' => $description,
        'thumbnail'         => $thumbnail,
        'status'            => $status,
        'amenities'         => $postedAmenities,
    ];

    if ($roomId > 0) {
        $updateErr = null;
        if (admin_update_room($roomId, $roomData, $updateErr)) {
            if ($newUploadedPhysicalPath !== null && str_starts_with($oldThumbnail, 'assets/uploads/') && $oldThumbnail !== $thumbnail) {
                $oldPhysicalPath = dirname(__DIR__) . '/' . ltrim($oldThumbnail, '/');
                if (is_file($oldPhysicalPath)) {
                    @unlink($oldPhysicalPath);
                }
            }
            back('Cập nhật phòng ' . $roomNo . ' thành công!', true);
        }
        if ($newUploadedPhysicalPath !== null && is_file($newUploadedPhysicalPath)) {
            @unlink($newUploadedPhysicalPath);
        }
        back($updateErr ?: 'Không thể cập nhật phòng.');
    }

    $insertErr = null;
    if (admin_insert_room($roomData, $insertErr)) {
        back('Thêm phòng ' . $roomNo . ' thành công!', true);
    }
    if ($newUploadedPhysicalPath !== null && is_file($newUploadedPhysicalPath)) {
        @unlink($newUploadedPhysicalPath);
    }
    back($insertErr ?: 'Không thể thêm phòng mới.');
} catch (Throwable $e) {
    error_log('[admin_room_save.php] ' . $e->getMessage());
    back('Lỗi lưu thông tin phòng.');
}

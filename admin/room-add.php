<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (!is_admin()) {
    redirect('login.php');
}
if (!is_super_admin()) {
    set_flash('error', 'Chức năng thêm/sửa phòng chỉ dành cho Quản trị viên (Admin).');
    redirect('dashboard.php');
}

$roomIdParam = request_string($_GET, 'id');
$roomId = ctype_digit($roomIdParam) ? (int)$roomIdParam : 0;
$room = null;
$isEdit = false;

if (isset($_GET['id'])) {
    if ($roomId > 0) {
        $room = get_room_by_id($roomId);
    }
    if ($room) {
        $isEdit = true;
    } else {
        set_flash('error', 'Không tìm thấy phòng cần chỉnh sửa trong cơ sở dữ liệu.');
        redirect('room-list.php');
    }
}

$categories = get_all_room_categories();
if ($isEdit && $room) {
    $hasCurrentCat = false;
    foreach ($categories as $cat) {
        if ((int)$cat['category_id'] === (int)$room['category_id']) {
            $hasCurrentCat = true;
            break;
        }
    }
    if (!$hasCurrentCat) {
        $closedCat = admin_get_category_by_id((int)$room['category_id']);
        if ($closedCat) {
            $closedCat['category_name'] = $closedCat['category_name'] . ' (Tạm đóng)';
            $categories[] = $closedCat;
        }
    }
}
$errorMsg = null;

$allAmenities = [
    'Wifi tốc độ cao',
    'Bồn tắm nằm',
    'Smart TV 4K',
    'Máy sấy tóc',
    'Két sắt bảo mật',
    'Ban công view sông',
    'Máy pha cafe',
    'Bữa sáng miễn phí'
];

$savedAmenities = [];
$savedGalleryImages = [];
if ($isEdit && $roomId > 0) {
    try {
        $specs = db()->fetchAll("SELECT spec_name, spec_value FROM room_specifications WHERE room_id = ? ORDER BY sort_order ASC, spec_id ASC", [$roomId]);
        foreach ($specs as $sp) {
            if (in_array($sp['spec_name'], ['Tiện ích', 'amenity'], true)) {
                $savedAmenities[] = $sp['spec_value'];
            } elseif ($sp['spec_name'] === 'gallery_image' && trim((string)$sp['spec_value']) !== '') {
                $savedGalleryImages[] = trim((string)$sp['spec_value']);
            }
        }
    } catch (Throwable $e) {
        $savedAmenities = [];
        $savedGalleryImages = [];
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $roomNo = request_string($_POST, 'room_no');
    $title = request_string($_POST, 'title');
    $categorySlugOrId = request_string($_POST, 'category', 'deluxe');
    $price = (float)request_string($_POST, 'price', '0');
    $salePriceRaw = request_string($_POST, 'sale_price');
    $salePrice = ($salePriceRaw !== '') ? (float)$salePriceRaw : null;
    $area = (int)request_string($_POST, 'area', '35');
    $capacity = (int)request_string($_POST, 'capacity', '2');
    $totalRooms = (int)request_string($_POST, 'total_rooms', (string)($room['total_rooms'] ?? 1));
    $bedType = request_string($_POST, 'bed_type');
    $viewDirection = request_string($_POST, 'view_direction');
    $description = request_string($_POST, 'description');
    $statusVal = request_string($_POST, 'status', '1');
    $status = ($statusVal === 'repair' || $statusVal === '0') ? 0 : (($statusVal === 'occupied' || $statusVal === '2') ? 2 : 1);
    $postedAmenities = isset($_POST['amenities']) && is_array($_POST['amenities'])
        ? array_values(array_filter(array_map(static fn($v): string => scalar_string($v), $_POST['amenities']), static fn(string $v): bool => $v !== ''))
        : [];

    $categoryId = 0;
    if (ctype_digit($categorySlugOrId)) {
        $candId = (int)$categorySlugOrId;
        foreach ($categories as $cat) {
            if ((int)$cat['category_id'] === $candId) {
                $categoryId = $candId;
                break;
            }
        }
    } else {
        foreach ($categories as $cat) {
            if ($cat['slug'] === $categorySlugOrId) {
                $categoryId = (int)$cat['category_id'];
                break;
            }
        }
    }

    if (!verify_csrf_token()) {
        $errorMsg = 'Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng thử lại!';
    } elseif ($categoryId <= 0) {
        $errorMsg = 'Hạng phòng được chọn không hợp lệ!';
    } elseif (empty($roomNo) || empty($title) || $price <= 0) {
        $errorMsg = 'Vui lòng nhập đầy đủ Số phòng, Tên phòng và Đơn giá hợp lệ!';
    } elseif ($salePrice !== null && ($salePrice <= 0 || $salePrice >= $price)) {
        $errorMsg = 'Đơn giá khuyến mãi phải lớn hơn 0 và nhỏ hơn đơn giá gốc!';
    } elseif ($area <= 0 || $capacity <= 0 || $totalRooms <= 0) {
        $errorMsg = 'Diện tích, sức chứa và số lượng quỹ phòng phải lớn hơn 0!';
    } elseif ($isEdit && $totalRooms < get_room_min_required_inventory($roomId)) {
        $minReq = get_room_min_required_inventory($roomId);
        $errorMsg = "Không thể giảm tổng số phòng xuống {$totalRooms} vì đang có tối đa {$minReq} phòng đã được đặt hoặc đang có khách lưu trú!";
    } else {

        if (admin_check_room_number_exists($roomNo, $roomId)) {
            $errorMsg = "Số phòng '{$roomNo}' đã tồn tại trong hệ thống. Vui lòng chọn số phòng khác!";
        } else {

            $slug = admin_generate_unique_room_slug($title, $roomNo, $roomId);

            $oldThumbnail = (string)($room['thumbnail'] ?? '');
            $oldAllImages = [];
            if ($isEdit) {
                if ($oldThumbnail !== '') {
                    $oldAllImages[] = $oldThumbnail;
                }
                foreach ($savedGalleryImages as $gImg) {
                    if ($gImg !== '' && !in_array($gImg, $oldAllImages, true)) {
                        $oldAllImages[] = $gImg;
                    }
                }
            }

            $keptImages = [];
            if (isset($_POST['gallery_form_touched'])) {
                $rawKeep = $_POST['keep_existing_images'] ?? [];
                if (is_array($rawKeep)) {
                    foreach ($rawKeep as $kPath) {
                        $kPath = trim((string)$kPath);
                        if ($kPath !== '' && in_array($kPath, $oldAllImages, true) && !in_array($kPath, $keptImages, true)) {
                            $keptImages[] = $kPath;
                        }
                    }
                }
            } elseif ($isEdit) {
                $keptImages = $oldAllImages;
            }

            // Chuẩn hóa danh sách file upload (hỗ trợ cả multi images[] và single image fallback)
            $incomingFiles = [];
            if (isset($_FILES['images']) && is_array($_FILES['images']['name'] ?? null)) {
                $count = count($_FILES['images']['name']);
                for ($i = 0; $i < $count; $i++) {
                    $err = (int)($_FILES['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE);
                    $name = (string)($_FILES['images']['name'][$i] ?? '');
                    if ($err === UPLOAD_ERR_NO_FILE || $name === '') {
                        continue;
                    }
                    $incomingFiles[] = [
                        'name'     => $name,
                        'tmp_name' => (string)($_FILES['images']['tmp_name'][$i] ?? ''),
                        'error'    => $err,
                        'size'     => (int)($_FILES['images']['size'][$i] ?? 0),
                    ];
                }
            } elseif (!empty($_FILES['image']['name'])) {
                $incomingFiles[] = [
                    'name'     => (string)$_FILES['image']['name'],
                    'tmp_name' => (string)($_FILES['image']['tmp_name'] ?? ''),
                    'error'    => (int)($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE),
                    'size'     => (int)($_FILES['image']['size'] ?? 0),
                ];
            }

            $newlyUploadedPaths = [];
            $newUploadedPhysicalPaths = [];
            $uploadError = false;

            if (!empty($incomingFiles)) {
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
                $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
                $targetUploadDir = dirname(__DIR__) . '/assets/uploads';
                if (!is_dir($targetUploadDir)) {
                    mkdir($targetUploadDir, 0755, true);
                }

                foreach ($incomingFiles as $file) {
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        $errorMsg = 'Lỗi trong quá trình tải tệp ảnh "' . htmlspecialchars($file['name']) . '" lên máy chủ (mã lỗi: ' . $file['error'] . ')!';
                        $uploadError = true;
                        break;
                    }

                    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $tmpPath = $file['tmp_name'];

                    if (!in_array($fileExt, $allowedExts, true)) {
                        $errorMsg = 'Định dạng tệp "' . htmlspecialchars($file['name']) . '" không hợp lệ! Chỉ chấp nhận: .jpg, .jpeg, .png, .webp.';
                        $uploadError = true;
                        break;
                    }
                    if ($file['size'] > 5 * 1024 * 1024) {
                        $errorMsg = 'Dung lượng tệp "' . htmlspecialchars($file['name']) . '" vượt quá giới hạn 5MB cho phép!';
                        $uploadError = true;
                        break;
                    }

                    $mime = '';
                    if (function_exists('finfo_open')) {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        if ($finfo) {
                            $mime = (string)finfo_file($finfo, $tmpPath);
                            finfo_close($finfo);
                        }
                    } elseif (function_exists('mime_content_type')) {
                        $mime = (string)mime_content_type($tmpPath);
                    }

                    if (!in_array($mime, $allowedMimes, true)) {
                        $errorMsg = 'Nội dung tệp "' . htmlspecialchars($file['name']) . '" không phải ảnh hợp lệ (MIME Type: ' . $mime . ')!';
                        $uploadError = true;
                        break;
                    }

                    $imgInfo = @getimagesize($tmpPath);
                    if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
                        $errorMsg = 'Tệp "' . htmlspecialchars($file['name']) . '" không phải là hình ảnh hợp lệ hoặc dữ liệu ảnh bị hư hại!';
                        $uploadError = true;
                        break;
                    }

                    $safeName = 'room_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
                    $destPath = $targetUploadDir . '/' . $safeName;
                    if (move_uploaded_file($tmpPath, $destPath)) {
                        $newlyUploadedPaths[] = 'assets/uploads/' . $safeName;
                        $newUploadedPhysicalPaths[] = $destPath;
                    } else {
                        $errorMsg = 'Không thể lưu tệp ảnh "' . htmlspecialchars($file['name']) . '" vào thư mục máy chủ!';
                        $uploadError = true;
                        break;
                    }
                }

                if ($uploadError && !empty($newUploadedPhysicalPaths)) {
                    foreach ($newUploadedPhysicalPaths as $physPath) {
                        if (is_file($physPath)) {
                            @unlink($physPath);
                        }
                    }
                    $newlyUploadedPaths = [];
                    $newUploadedPhysicalPaths = [];
                }
            }

            $finalImages = array_values(array_unique(array_merge($keptImages, $newlyUploadedPaths)));
            $thumbnail = !empty($finalImages) ? $finalImages[0] : 'assets/images/room-p101.jpg';
            $extraGalleryImages = count($finalImages) > 1 ? array_slice($finalImages, 1) : [];

            if (!$uploadError) {
                $defaultBed = ($capacity >= 3) ? '2 Giường Đơn' : '1 Giường King';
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
                    'bed_type'          => $bedType !== '' ? $bedType : ($room['bed_type'] ?? $defaultBed),
                    'view_direction'    => $viewDirection !== '' ? $viewDirection : ($room['view_direction'] ?? 'Hướng Thành Phố'),
                    'short_description' => $description,
                    'thumbnail'         => $thumbnail,
                    'status'            => $status,
                    'amenities'         => $postedAmenities
                ];

                if ($isEdit) {
                    $updateErr = null;
                    $res = admin_update_room($roomId, $roomData, $updateErr);
                    if ($res) {
                        // Đồng bộ ảnh phụ (gallery_image) vào room_specifications
                        db()->execute("DELETE FROM room_specifications WHERE room_id = ? AND spec_name = 'gallery_image'", [$roomId]);
                        foreach ($extraGalleryImages as $gPath) {
                            db()->execute(
                                "INSERT INTO room_specifications (room_id, spec_name, spec_value) VALUES (?, 'gallery_image', ?)",
                                [$roomId, $gPath]
                            );
                        }

                        // Xóa file vật lý cũ trong assets/uploads/ nếu không còn trong danh sách ảnh giữ lại
                        foreach ($oldAllImages as $oldPath) {
                            if (str_starts_with($oldPath, 'assets/uploads/') && !in_array($oldPath, $finalImages, true)) {
                                $oldPhysicalPath = dirname(__DIR__) . '/' . ltrim($oldPath, '/');
                                if (is_file($oldPhysicalPath)) {
                                    @unlink($oldPhysicalPath);
                                }
                            }
                        }
                        set_flash('success', "Cập nhật thông tin phòng {$roomNo} thành công!");
                        redirect('room-list.php');
                    } else {
                        foreach ($newUploadedPhysicalPaths as $physPath) {
                            if (is_file($physPath)) {
                                @unlink($physPath);
                            }
                        }
                        $errorMsg = $updateErr ?: 'Không thể cập nhật thông tin phòng. Vui lòng thử lại!';
                    }
                } else {
                    $insertErr = null;
                    $newRoomId = admin_insert_room($roomData, $insertErr);
                    if ($newRoomId) {
                        foreach ($extraGalleryImages as $gPath) {
                            db()->execute(
                                "INSERT INTO room_specifications (room_id, spec_name, spec_value) VALUES (?, 'gallery_image', ?)",
                                [(int)$newRoomId, $gPath]
                            );
                        }
                        set_flash('success', "Thêm mới phòng {$roomNo} thành công!");
                        redirect('room-list.php');
                    } else {
                        foreach ($newUploadedPhysicalPaths as $physPath) {
                            if (is_file($physPath)) {
                                @unlink($physPath);
                            }
                        }
                        $errorMsg = $insertErr ?: 'Không thể lưu thông tin phòng mới. Vui lòng kiểm tra lại!';
                    }
                }
            }
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $valRoomNo = request_string($_POST, 'room_no');
    $valTitle = request_string($_POST, 'title');
    $valCatId = (int)request_string($_POST, 'category', '2');
    $valPrice = request_string($_POST, 'price');
    $valSalePrice = request_string($_POST, 'sale_price');
    $valArea = request_string($_POST, 'area');
    $valCapacity = (int)request_string($_POST, 'capacity', '2');
    $valTotalRooms = max(1, (int)request_string($_POST, 'total_rooms', '1'));
    $valBedType = request_string($_POST, 'bed_type');
    $valViewDir = request_string($_POST, 'view_direction');
    $valDesc = request_string($_POST, 'description');
    $valStatus = request_string($_POST, 'status', '1');
    $selectedAmenities = $postedAmenities ?? [];
} elseif ($isEdit && $room) {
    $valRoomNo = $room['room_number'] ?? '';
    $valTitle = $room['room_name'] ?? '';
    $valCatId = (int)($room['category_id'] ?? 2);
    $valPrice = $room['price'] ?? '';
    $valSalePrice = $room['sale_price'] ?? '';
    $valArea = $room['area'] ?? '';
    $valCapacity = (int)($room['capacity'] ?? 2);
    $valTotalRooms = max(1, (int)($room['total_rooms'] ?? 1));
    $valBedType = $room['bed_type'] ?? '1 Giường King';
    $valViewDir = $room['view_direction'] ?? 'Hướng Thành Phố';
    $valDesc = $room['short_description'] ?? '';
    $valStatus = (string)($room['status'] ?? '1');
    $selectedAmenities = $savedAmenities;
} else {
    $valRoomNo = '';
    $valTitle = '';
    $valCatId = 2;
    $valPrice = '';
    $valSalePrice = '';
    $valArea = 35;
    $valCapacity = 2;
    $valTotalRooms = 4;
    $valBedType = '1 Giường King';
    $valViewDir = 'Hướng Thành Phố';
    $valDesc = '';
    $valStatus = '1';
    $selectedAmenities = ['Wifi tốc độ cao', 'Bữa sáng miễn phí', 'Bồn tắm nằm', 'Smart TV 4K', 'Máy sấy tóc', 'Két sắt bảo mật'];
}
$currentThumbPreview = $isEdit && !empty($room['thumbnail']) ? get_room_image($room['thumbnail']) : '';

$adminActive = $isEdit ? 'room-list' : 'room-add';
$adminTitle = $isEdit ? 'Cập Nhật Thông Tin Phòng' : 'Thêm Phòng Nghỉ Mới';
echo <<<'HTML'
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>
HTML;
echo $isEdit ? 'Sửa Phòng' : 'Thêm Phòng Mới'; echo <<<'HTML'
 - Grand Hotel Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,500;0,600;0,700;0,800;1,600&family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230b1a2c'/%3E%3Ctext x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' font-family='Georgia,serif' font-weight='700' font-size='28' fill='%23e5be53'%3EGH%3C/text%3E%3C/svg%3E">
  <link rel="stylesheet" href="../assets/css/base.css">
  <link rel="stylesheet" href="../assets/css/style-admin.css">
  <link rel="stylesheet" href="../assets/css/designbookmark-motion.css?v=
HTML;
echo filemtime(dirname(__DIR__) . '/assets/css/designbookmark-motion.css'); echo <<<'HTML'
">
</head>
<body>

  <div class="admin-wrapper">

    
HTML;
require_once __DIR__ . '/includes/sidebar.php'; echo <<<'HTML'

    <div class="admin-main">
      
HTML;
require_once __DIR__ . '/includes/header.php'; echo <<<'HTML'

      <main class="admin-body">
        <div class="admin-card-box">
          <div class="admin-card-header">
            <div>
              <h2 style="font-size: 18px; color: var(--primary-color);">
                
HTML;
echo $isEdit ? "Cập Nhật Thông Tin Phòng " . e($valRoomNo) : "Biểu Mẫu Nhập Liệu Phòng Mới"; echo <<<'HTML'
              </h2>
              <p style="font-size: 13px; color: var(--gray-color);">Điền thông số phòng để lưu vào hệ thống và hiển thị trên trang đặt phòng</p>
            </div>
            <div>
              <a href="room-list.php" class="btn btn-outline btn-sm">Quay Lại Danh Sách</a>
            </div>
          </div>

          
HTML;
if (!empty($errorMsg)): echo <<<'HTML'
            <div class="admin-flash-banner admin-flash-error" style="margin: 15px 0;">
              
HTML;
echo luxury_icon('alert', 16, '#dc2626'); echo '              <span>';
echo e($errorMsg); echo <<<'HTML'
</span>
            </div>
          
HTML;
endif; echo <<<'HTML'

          <form action="
HTML;
echo $isEdit ? "room-add.php?id={$roomId}" : 'room-add.php'; echo <<<'HTML'
" method="POST" enctype="multipart/form-data">
            
HTML;
echo csrf_field(); echo <<<'HTML'
            <div class="admin-form-grid">

              <div class="admin-form-group">
                <label for="room-no">Số phòng / Mã phòng *</label>
                <input type="text" id="room-no" name="room_no" required placeholder="Ví dụ: P.202" value="
HTML;
echo e($valRoomNo); echo <<<'HTML'
">
              </div>

              <div class="admin-form-group">
                <label for="room-title">Tên hiển thị của phòng *</label>
                <input type="text" id="room-title" name="title" required placeholder="Ví dụ: Deluxe River View" value="
HTML;
echo e($valTitle); echo <<<'HTML'
">
              </div>

              <div class="admin-form-group">
                <label for="room-cat">Hạng phòng (Category) *</label>
                <select id="room-cat" name="category" required>
                  
HTML;
foreach ($categories as $cat): echo '                    <option value="';
echo (int)$cat['category_id']; echo '" ';
echo ($valCatId == $cat['category_id']) ? 'selected' : ''; echo <<<'HTML'
>
                      
HTML;
echo e($cat['category_name']); echo <<<'HTML'
                    </option>
                  
HTML;
endforeach; echo <<<'HTML'
                </select>
              </div>

              <div class="admin-form-group">
                <label for="room-price">Đơn giá thuê mỗi đêm (VNĐ) *</label>
                <input type="number" id="room-price" name="price" required min="1" step="any" placeholder="1500000" value="
HTML;
echo e($valPrice !== '' ? (string)(float)$valPrice : ''); echo <<<'HTML'
">
              </div>

              <div class="admin-form-group">
                <label for="room-sale-price">Giá khuyến mãi / đêm (VNĐ)</label>
                <input type="number" id="room-sale-price" name="sale_price" min="1" step="any" placeholder="Để trống nếu không giảm giá" value="
HTML;
echo e(($valSalePrice !== null && $valSalePrice !== '') ? (string)(float)$valSalePrice : ''); echo <<<'HTML'
">
              </div>

              <div class="admin-form-group">
                <label for="room-area">Diện tích phòng (m²)</label>
                <input type="number" id="room-area" name="area" min="1" placeholder="38" value="
HTML;
echo e((string)$valArea); echo <<<'HTML'
">
              </div>

              <div class="admin-form-group">
                <label for="room-max">Sức chứa tối đa (Khách)</label>
                <input type="number" id="room-max" name="capacity" min="1" placeholder="2" value="
HTML;
echo e((string)$valCapacity); echo <<<'HTML'
">
              </div>

              <div class="admin-form-group">
                <label for="room-total-inv">Tổng số phòng trong quỹ (Tồn kho) *</label>
                <input type="number" id="room-total-inv" name="total_rooms" required min="1" max="200" placeholder="4" value="
HTML;
echo e((string)$valTotalRooms); echo <<<'HTML'
">
              </div>

              <div class="admin-form-group">
                <label for="room-bed">Loại giường ngủ</label>
                <input type="text" id="room-bed" name="bed_type" placeholder="Ví dụ: 1 Giường King" value="
HTML;
echo e($valBedType); echo <<<'HTML'
">
              </div>

              <div class="admin-form-group">
                <label for="room-view">Hướng nhìn phòng</label>
                <input type="text" id="room-view" name="view_direction" placeholder="Ví dụ: Hướng Thành Phố" value="
HTML;
echo e($valViewDir); echo <<<'HTML'
">
              </div>

              <div class="admin-form-group full-width">
                <label for="room-img">Hình ảnh phòng (Có thể chọn hoặc kéo thả nhiều ảnh)</label>
                
HTML;
                  $existingImgList = [];
                  if ($isEdit && !empty($room['thumbnail'])) {
                      $existingImgList[] = (string)$room['thumbnail'];
                  }
                  foreach ($savedGalleryImages as $gPath) {
                      if (!in_array($gPath, $existingImgList, true)) {
                          $existingImgList[] = $gPath;
                      }
                  }
                echo <<<'HTML'
                <input type="hidden" name="gallery_form_touched" value="1">
                <div id="room-existing-inputs">
                  
HTML;
foreach ($existingImgList as $exPath): echo '                    <input type="hidden" name="keep_existing_images[]" value="';
echo e($exPath); echo <<<'HTML'
">
                  
HTML;
endforeach; echo <<<'HTML'
                </div>
                <div class="admin-file-drop" id="roomFileDropZone">
                  <input type="file" id="room-img" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="admin-file-input">
                  <div class="admin-file-drop-content">
                    <div class="admin-file-drop-icon" aria-hidden="true">
                      
HTML;
echo luxury_icon('upload', 24, '#b8965a'); echo <<<'HTML'
                    </div>
                    <div class="admin-file-drop-text">
                      <strong>Kéo thả nhiều ảnh vào đây</strong> hoặc <span class="admin-file-browse">chọn tệp từ máy</span>
                    </div>
                    <small class="admin-file-drop-hint">Hỗ trợ JPG, PNG, WEBP (tối đa 5MB/ảnh). 
HTML;
echo $isEdit ? 'Bấm × để xóa ảnh không muốn giữ.' : 'Ảnh đầu tiên sẽ làm ảnh đại diện chính.'; echo <<<'HTML'
</small>
                  </div>
                  <div id="room-gallery-grid" class="db-fd-gallery" style="display: 
HTML;
echo !empty($existingImgList) ? 'grid' : 'none'; echo ';" data-existing="';
echo e(json_encode($existingImgList, JSON_UNESCAPED_SLASHES)); echo <<<'HTML'
"></div>
                </div>
              </div>

              <div class="admin-form-group full-width">
                <label>Các tiện ích trang bị sẵn trong phòng</label>
                <div class="checkbox-group-grid">
                  
HTML;
foreach ($allAmenities as $am): echo <<<'HTML'
                    <label>
                      <input type="checkbox" name="amenities[]" value="
HTML;
echo e($am); echo '" ';
echo in_array($am, $selectedAmenities, true) ? 'checked' : ''; echo <<<'HTML'
>
                      
HTML;
echo e($am); echo <<<'HTML'
                    </label>
                  
HTML;
endforeach; echo <<<'HTML'
                </div>
              </div>

              <div class="admin-form-group full-width">
                <label for="room-desc">Mô tả chi tiết phòng</label>
                <textarea id="room-desc" name="description" rows="4" data-letter-limit="250" placeholder="Nhập bài viết giới thiệu không gian và dịch vụ của phòng...">
HTML;
echo e($valDesc); echo <<<'HTML'
</textarea>
              </div>

              <div class="admin-form-group">
                <label for="room-status">Trạng thái khởi tạo ban đầu</label>
                <select id="room-status" name="status">
                  <option value="1" 
HTML;
echo ($valStatus === '1') ? 'selected' : ''; echo <<<'HTML'
>Sẵn sàng đón khách (Còn trống)</option>
                  <option value="2" 
HTML;
echo ($valStatus === '2') ? 'selected' : ''; echo <<<'HTML'
>Khách đang ở (Occupied)</option>
                  <option value="0" 
HTML;
echo ($valStatus === '0') ? 'selected' : ''; echo <<<'HTML'
>Đang sửa chữa / Dọn dẹp (Bảo trì)</option>
                </select>
              </div>

            </div>

            <div style="margin-top: 25px; display: flex; gap: 15px; flex-wrap: wrap;">
              <button type="submit" class="btn btn-gold db-loading-btn" style="padding: 12px 30px;">
                <span class="db-btn-label">
HTML;
echo $isEdit ? 'Cập Nhật Phòng' : 'Lưu Thông Tin Phòng'; echo <<<'HTML'
</span>
              </button>
              <a href="room-list.php" class="btn btn-outline" style="padding: 12px 20px;">Hủy Bỏ</a>
            </div>
          </form>
        </div>
      </main>
    </div>
  </div>

  <script>
    (function() {
      var dropZone = document.getElementById('roomFileDropZone');
      var fileInput = document.getElementById('room-img');
      var grid = document.getElementById('room-gallery-grid');
      var existingWrap = document.getElementById('room-existing-inputs');
      if (!fileInput || !grid) return;

      var existingImages = [];
      try {
        existingImages = JSON.parse(grid.dataset.existing || '[]') || [];
      } catch (e) { existingImages = []; }
      var selectedFiles = [];

      function syncFileInput() {
        try {
          var dt = new DataTransfer();
          selectedFiles.forEach(function(f) { dt.items.add(f); });
          fileInput.files = dt.files;
        } catch (err) {}
      }

      function syncExistingHidden() {
        if (!existingWrap) return;
        existingWrap.innerHTML = '';
        existingImages.forEach(function(path) {
          var inp = document.createElement('input');
          inp.type = 'hidden';
          inp.name = 'keep_existing_images[]';
          inp.value = path;
          existingWrap.appendChild(inp);
        });
      }

      var REMOVE_ICON_SVG = '<svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M2.5 2.5l7 7M9.5 2.5l-7 7"/></svg>';

      function createRemoveBtn(onRemove) {
        var rm = document.createElement('button');
        rm.type = 'button';
        rm.className = 'db-fd-remove';
        rm.title = 'Xóa ảnh này';
        rm.setAttribute('aria-label', 'Xóa ảnh này');
        rm.innerHTML = REMOVE_ICON_SVG;
        rm.addEventListener('click', function(ev) {
          ev.preventDefault();
          ev.stopPropagation();
          onRemove();
        });
        return rm;
      }

      function renderGallery() {
        grid.innerHTML = '';
        var total = existingImages.length + selectedFiles.length;
        grid.style.display = total > 0 ? 'grid' : 'none';
        var indexCounter = 0;

        existingImages.forEach(function(path, idx) {
          var item = document.createElement('div');
          item.className = 'db-fd-thumb-item';
          var img = document.createElement('img');
          img.src = (path.indexOf('http') === 0 || path.indexOf('/') === 0) ? path : ('../' + path);
          img.alt = 'Ảnh phòng đã lưu';
          item.appendChild(img);

          if (indexCounter === 0) {
            var badge = document.createElement('span');
            badge.className = 'db-fd-main-badge';
            badge.textContent = 'Ảnh chính';
            item.appendChild(badge);
          }
          indexCounter++;

          item.appendChild(createRemoveBtn(function() {
            existingImages.splice(idx, 1);
            syncExistingHidden();
            renderGallery();
          }));
          grid.appendChild(item);
        });

        selectedFiles.forEach(function(file, idx) {
          var item = document.createElement('div');
          item.className = 'db-fd-thumb-item';
          var img = document.createElement('img');
          img.alt = file.name;
          var reader = new FileReader();
          reader.onload = function(ev) { img.src = ev.target.result; };
          reader.readAsDataURL(file);
          item.appendChild(img);

          if (indexCounter === 0) {
            var badge = document.createElement('span');
            badge.className = 'db-fd-main-badge';
            badge.textContent = 'Ảnh chính';
            item.appendChild(badge);
          }
          indexCounter++;

          item.appendChild(createRemoveBtn(function() {
            selectedFiles.splice(idx, 1);
            syncFileInput();
            renderGallery();
          }));
          grid.appendChild(item);
        });
      }

      function addFiles(fileList) {
        if (!fileList || !fileList.length) return;
        Array.prototype.slice.call(fileList).forEach(function(f) {
          if (f && f.type && f.type.indexOf('image/') === 0) {
            selectedFiles.push(f);
          }
        });
        syncFileInput();
        renderGallery();
      }

      fileInput.addEventListener('change', function() {
        if (fileInput.files && fileInput.files.length > 0) {
          var picked = Array.prototype.slice.call(fileInput.files);
          addFiles(picked);
        }
      });

      if (dropZone) {
        ['dragenter', 'dragover'].forEach(function(evtName) {
          dropZone.addEventListener(evtName, function(e) {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.add('is-dragover');
          });
        });
        ['dragleave', 'drop'].forEach(function(evtName) {
          dropZone.addEventListener(evtName, function(e) {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.remove('is-dragover');
          });
        });
        dropZone.addEventListener('drop', function(e) {
          var files = e.dataTransfer && e.dataTransfer.files;
          if (files && files.length > 0) {
            addFiles(files);
          }
        });
      }

      renderGallery();
    })();
  </script>
  
HTML;
require_once __DIR__ . '/includes/footer.php'; echo <<<'HTML'


HTML;

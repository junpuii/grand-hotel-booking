<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/functions.php';

$idParam = request_string($_GET, 'id');
$roomIdParam = request_string($_GET, 'room_id');
$roomNoParam = request_string($_GET, 'room');
$hasExplicitRoomParam = ($idParam !== '' || $roomIdParam !== '' || $roomNoParam !== '');
$room = null;

if ($idParam !== '') {
    $room = ctype_digit($idParam) ? get_room_by_id((int)$idParam) : null;
} elseif ($roomIdParam !== '') {
    $room = ctype_digit($roomIdParam) ? get_room_by_id((int)$roomIdParam) : null;
    if (!$room) {
        $room = get_room_by_number($roomIdParam);
    }
} elseif ($roomNoParam !== '') {
    $room = get_room_by_number($roomNoParam);
}

if (!$room && !$hasExplicitRoomParam) {
    $room = get_first_available_room() ?? get_room_by_id(1);
}

if (!$room) {
    http_response_code(404);
    $activeNav = 'rooms';
    $pageTitle = 'Không Tìm Thấy Phòng - Grand Hotel';
    $customCss = 'assets/css/style-rooms.css';
    require_once __DIR__ . '/includes/header.php';
    echo <<<'HTML'
    <main class="container" style="padding: 70px 20px; text-align: center;">
      <div style="max-width: 560px; margin: 0 auto; background: #fdfcf9; padding: 48px 32px; border-radius: var(--radius-lg); border: 1px solid rgba(184, 150, 90, 0.25); box-shadow: var(--shadow);">
        <div style="margin-bottom: 14px; display: inline-flex; align-items: center; justify-content: center; width: 68px; height: 68px; border-radius: 16px; background: rgba(184, 150, 90, 0.10); border: 1px solid rgba(184, 150, 90, 0.28);">
HTML;
echo luxury_icon('hotel', 32); echo <<<'HTML'
</div>
        <h1 style="font-size: 26px; color: var(--primary-color); margin-bottom: 10px;">Không Tìm Thấy Phòng Yêu Cầu</h1>
        <p style="color: var(--gray-color); font-size: 14.5px; margin-bottom: 26px; line-height: 1.65;">
          Phòng bạn đang tìm không tồn tại hoặc đã ngừng phục vụ. Quý khách vui lòng xem lại danh sách các hạng phòng hiện có tại Grand Hotel.
        </p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
          <a href="rooms.php" class="btn btn-gold">Xem Danh Sách Phòng</a>
          <a href="index.php" class="btn btn-outline">Về Trang Chủ</a>
        </div>
      </div>
    </main>
    
HTML;
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$currentRoomId = (int)$room['room_id'];
$specs = get_room_specifications($currentRoomId);

$specMap = [];
$roomAmenities = [];
$galleryExtraImages = [];
foreach ($specs as $s) {
    if (in_array($s['spec_name'], ['Tiện ích', 'amenity'], true)) {
        $roomAmenities[] = $s['spec_value'];
    } elseif ($s['spec_name'] === 'gallery_image' && trim((string)$s['spec_value']) !== '') {
        $galleryExtraImages[] = trim((string)$s['spec_value']);
    } else {
        $specMap[$s['spec_name']] = $s['spec_value'];
    }
}

$amenityKeys = map_spec_values_to_amenity_keys($roomAmenities);
$hasBathtub = in_array('bathtub', $amenityKeys, true);
$hasBalcony = in_array('balcony', $amenityKeys, true);

$roomImg = get_room_image($room['thumbnail']);
$galleryThumbs = [
    ['src' => $roomImg, 'alt' => $room['room_name'] . ' - Góc nhìn chính'],
];
foreach ($galleryExtraImages as $idx => $extraImgPath) {
    $galleryThumbs[] = [
        'src' => get_room_image($extraImgPath),
        'alt' => $room['room_name'] . ' - Góc nhìn ' . ($idx + 2),
    ];
}
if (count($galleryThumbs) < 4) {
    $galleryThumbs[] = ['src' => 'assets/images/service-pool.jpg', 'alt' => 'Hồ bơi vô cực tầng thượng Grand Hotel'];
    $galleryThumbs[] = ['src' => 'assets/images/service-food.jpg', 'alt' => 'Nhà hàng ẩm thực 5 sao Imperial'];
    $galleryThumbs[] = ['src' => 'assets/images/service-spa.jpg', 'alt' => 'Không gian thư giãn The Lotus Spa'];
}
$pricePerNight = (!empty($room['sale_price']) && (float)$room['sale_price'] > 0)
    ? (float)$room['sale_price']
    : (float)$room['price'];
$today = date('Y-m-d');
$rawIn = request_string($_GET, 'checkin');
$rawOut = request_string($_GET, 'checkout');
$defaultCheckin = ($rawIn !== '' && is_valid_iso_date($rawIn) && $rawIn >= $today)
    ? $rawIn
    : $today;
$defaultCheckout = ($rawOut !== '' && is_valid_iso_date($rawOut) && $rawOut > $defaultCheckin)
    ? $rawOut
    : date('Y-m-d', strtotime($defaultCheckin . ' +2 days'));
$minCheckout = date('Y-m-d', strtotime($defaultCheckin . ' +1 day'));
$defaultNights = calculate_stay_nights($defaultCheckin, $defaultCheckout);
$maxCapacity = max(1, (int)($room['capacity'] ?? 2));
$defaultGuestCount = min(2, $maxCapacity);
$guestsRaw = request_string($_GET, 'guests');
$selectedGuests = $guestsRaw !== '' ? max(1, min($maxCapacity, (int)$guestsRaw)) : $defaultGuestCount;

$roomStatus = (int)($room['status'] ?? 1);
$totalRooms = max(1, (int)($room['total_rooms'] ?? 1));
$availableForDates = get_room_available_qty_for_dates($room, $defaultCheckin, $defaultCheckout);
$isRoomAvailable = ($roomStatus !== 0) && ($availableForDates > 0);

$activeNav = 'rooms';
$pageTitle = $room['room_name'] . ' - Chi Tiết Phòng - Grand Hotel';
$customCss = 'assets/css/style-rooms.css';

require_once __DIR__ . '/includes/header.php';
echo <<<'HTML'

  <div class="breadcrumb-nav">
    <div class="container">
      <a href="index.php">Trang Chủ</a> &nbsp;&gt;&nbsp;
      <a href="rooms.php">Danh Sách Phòng</a> &nbsp;&gt;&nbsp;
      <span>
HTML;
echo e($room['room_name']); echo <<<'HTML'
</span>
    </div>
  </div>

  <main class="container room-detail-layout">

    <div>
      <section class="detail-gallery">
        <div class="gallery-main-wrap">
          <img src="
HTML;
echo e($roomImg); echo '" alt="';
echo e($room['room_name']); echo <<<'HTML'
" class="gallery-main-img">
          <span class="gallery-badge-overlay">
HTML;
echo e($room['category_name']); echo ' &middot; ';
echo e($room['room_number']); echo <<<'HTML'
</span>
        </div>
        <div class="gallery-thumbs">
          
HTML;
foreach ($galleryThumbs as $thumb): echo '            <img src="';
echo e($thumb['src']); echo '" alt="';
echo e($thumb['alt']); echo <<<'HTML'
" class="gallery-thumb-img">
          
HTML;
endforeach; echo <<<'HTML'
        </div>
      </section>

      <article class="detail-info-block">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 12px;">
          <div>
            <span class="detail-eyebrow">
              Hạng Phòng 
HTML;
echo e($room['category_name']); echo ' &middot; Phòng ';
echo e($room['room_number']); echo <<<'HTML'
            </span>
            <h1>
HTML;
echo e($room['room_name']); echo <<<'HTML'
</h1>
          </div>
          <div class="detail-rating-pill"><span class="stars">&#9733;&#9733;&#9733;&#9733;&#9733;</span> <span>4.9 / 5</span></div>
        </div>

        <div class="spec-grid">
          <div class="spec-item"><strong>
HTML;
echo luxury_icon('maximize', 13, '#9e7b40'); echo ' Diện tích</strong> ';
echo e($specMap['Diện tích'] ?? ($room['area'] . ' m²')); echo <<<'HTML'
</div>
          <div class="spec-item"><strong>
HTML;
echo luxury_icon('bed', 13, '#9e7b40'); echo ' Giường ngủ</strong> ';
echo e($specMap['Giường ngủ'] ?? $room['bed_type']); echo <<<'HTML'
</div>
          <div class="spec-item"><strong>
HTML;
echo luxury_icon('users', 13, '#9e7b40'); echo ' Sức chứa tối đa</strong> ';
echo e($specMap['Sức chứa'] ?? ($room['capacity'] . ' Người lớn')); echo <<<'HTML'
</div>
          <div class="spec-item"><strong>
HTML;
echo luxury_icon('sunrise', 13, '#9e7b40'); echo ' Hướng phòng</strong> ';
echo e($specMap['Hướng nhìn'] ?? $room['view_direction']); echo <<<'HTML'
</div>
        </div>

        <h2>Mô Tả Không Gian</h2>
        <p style="margin-bottom: 14px; color: var(--dark-color); line-height: 1.7;">
          
HTML;
echo e($room['short_description'] ?? 'Phòng nghỉ sở hữu tầm nhìn trực diện tuyệt đẹp, thiết kế đón ánh sáng tự nhiên tạo cảm giác thoáng đãng và dễ chịu cho kỳ nghỉ của bạn.'); echo <<<'HTML'
        </p>
        <p style="margin-bottom: 24px; color: var(--dark-color); line-height: 1.7;">
          
HTML;
if ($hasBathtub): echo '            Nội thất được chế tác từ gỗ cao cấp kết hợp hệ thống đèn âm trần điều chỉnh theo tâm trạng. Bồn tắm nằm thư giãn';
echo $hasBalcony ? ' cùng ban công thoáng đãng' : ''; echo <<<'HTML'
 và bộ đồ dùng phòng tắm nhập khẩu cao cấp sẽ mang đến cho quý khách trải nghiệm nghỉ dưỡng chuẩn 5 sao quốc tế.
          
HTML;
else: echo '            Nội thất được thiết kế tinh tế với chất liệu gỗ ấm cúng, hệ thống đèn điều chỉnh linh hoạt và cách âm chuẩn 5 sao. Phòng tắm kính đứng vòi sen mưa';
echo $hasBalcony ? ' cùng ban công riêng thoáng mát' : ''; echo <<<'HTML'
 và bộ đồ dùng cá nhân cao cấp giúp quý khách thư giãn trọn vẹn sau mỗi hành trình.
          
HTML;
endif; echo <<<'HTML'
        </p>

        <h2>Tiện Nghi Nổi Bật</h2>
        <div class="amenities-tag-list">
          
HTML;
if (!empty($roomAmenities)): echo '            ';
foreach ($roomAmenities as $amText): echo '              ';
                $amLower = mb_strtolower($amText, 'UTF-8');
                $amIconKey = 'sparkles';
                if (str_contains($amLower, 'wifi')) $amIconKey = 'wifi';
                elseif (str_contains($amLower, 'cafe') || str_contains($amLower, 'cà phê')) $amIconKey = 'coffee';
                elseif (str_contains($amLower, 'bồn tắm') || str_contains($amLower, 'jacuzzi')) $amIconKey = 'bathtub';
                elseif (str_contains($amLower, 'tv')) $amIconKey = 'tv';
                elseif (str_contains($amLower, 'máy sấy')) $amIconKey = 'wind';
                elseif (str_contains($amLower, 'két sắt')) $amIconKey = 'lock';
                elseif (str_contains($amLower, 'bữa sáng') || str_contains($amLower, 'ăn sáng')) $amIconKey = 'utensils';
                elseif (str_contains($amLower, 'ban công')) $amIconKey = 'sunrise';
              echo '              <span class="amenity-tag" style="display: inline-flex; align-items: center; gap: 6px;">';
echo luxury_icon($amIconKey, 15); echo ' ';
echo e($amText); echo <<<'HTML'
</span>
            
HTML;
endforeach; echo '          ';
else: echo '            <span class="amenity-tag" style="display: inline-flex; align-items: center; gap: 6px;">';
echo luxury_icon('wifi', 15); echo <<<'HTML'
 Wifi tốc độ cao miễn phí</span>
            <span class="amenity-tag" style="display: inline-flex; align-items: center; gap: 6px;">
HTML;
echo luxury_icon('snowflake', 15); echo <<<'HTML'
 Điều hòa 2 chiều lọc khí</span>
            <span class="amenity-tag" style="display: inline-flex; align-items: center; gap: 6px;">
HTML;
echo luxury_icon('lock', 15); echo <<<'HTML'
 Két sắt bảo mật điện tử</span>
          
HTML;
endif; echo <<<'HTML'
        </div>

        <h2 style="margin-top: 30px;">Chính Sách Lưu Trú</h2>
        <ul style="list-style: disc; padding-left: 20px; color: var(--gray-color); font-size: 14px; line-height: 1.8;">
          <li><strong>Giờ nhận phòng:</strong> Sau 14:00 chiều | <strong>Giờ trả phòng:</strong> Trước 12:00 trưa.</li>
          <li><strong>Chính sách hủy:</strong> Miễn phí hủy phòng trước 24 giờ trước giờ check-in.</li>
          <li><strong>Trẻ em & Giường phụ:</strong> Trẻ em dưới 6 tuổi ở chung giường với bố mẹ được miễn phí hoàn toàn.</li>
        </ul>
      </article>
    </div>

    <aside>
      <div class="quick-booking-card"
           data-unit-price="
HTML;
echo (float)$pricePerNight; echo <<<'HTML'
"
           data-room-id="
HTML;
echo $currentRoomId; echo <<<'HTML'
"
           data-total-rooms="
HTML;
echo $totalRooms; echo <<<'HTML'
"
           data-room-status="
HTML;
echo $roomStatus; echo <<<'HTML'
">
        <div class="quick-booking-header">
          <span class="quick-booking-eyebrow">BEST AVAILABLE RATE</span>
          <div class="price-tag">
            
HTML;
echo format_currency($pricePerNight); echo <<<'HTML'
 <span>/ đêm</span>
          </div>
        </div>

        <div class="quick-booking-body">
          <form action="booking.php" method="GET">
            <input type="hidden" name="room_id" value="
HTML;
echo $currentRoomId; echo <<<'HTML'
">
            <input type="hidden" name="room_name" value="
HTML;
echo e($room['room_name']); echo <<<'HTML'
">

            <div class="booking-field">
              <label for="b-checkin">Ngày nhận phòng (Check-in)</label>
              <input type="date" id="b-checkin" name="checkin" required min="
HTML;
echo e($today); echo '" value="';
echo e($defaultCheckin); echo <<<'HTML'
">
            </div>

            <div class="booking-field">
              <label for="b-checkout">Ngày trả phòng (Check-out)</label>
              <input type="date" id="b-checkout" name="checkout" required min="
HTML;
echo e($minCheckout); echo '" value="';
echo e($defaultCheckout); echo <<<'HTML'
">
            </div>

            <div class="booking-field">
              <label for="b-guests">Số lượng khách (tối đa 
HTML;
echo $maxCapacity; echo <<<'HTML'
 khách)</label>
              <select id="b-guests" name="guests">
                
HTML;
for ($g = 1; $g <= $maxCapacity; $g++): echo '                  <option value="';
echo $g; echo '" ';
echo ($selectedGuests === $g) ? 'selected' : ''; echo <<<'HTML'
>
                    
HTML;
echo $g; echo <<<'HTML'
 Khách
                  </option>
                
HTML;
endfor; echo <<<'HTML'
              </select>
            </div>

            <div class="quick-booking-summary-box">
              <div style="display: flex; justify-content: space-between; margin-bottom: 6px; color: var(--primary-color);">
                <span id="detail-stay-label">Tạm tính (
HTML;
echo $defaultNights; echo <<<'HTML'
 đêm):</span>
                <strong id="detail-subtotal-price">
HTML;
echo format_currency($pricePerNight * $defaultNights); echo <<<'HTML'
</strong>
              </div>
              <div style="display: flex; justify-content: space-between; color: var(--gray-color); font-size: 13px; margin-bottom: 6px;">
                <span style="white-space: nowrap;">Thuế &amp; Phí phục vụ:</span>
                <span>Chưa bao gồm (8% VAT + 5% phí)</span>
              </div>
              
HTML;
if ($roomStatus !== 0): echo '                <div id="detail-avail-row" style="display: flex; justify-content: space-between; color: ';
echo $availableForDates > 0 ? 'var(--success-color)' : 'var(--danger-color)'; echo <<<'HTML'
; font-size: 12.5px; font-weight: 600;">
                  <span>Quỹ phòng trống ngày đã chọn:</span>
                  <span id="detail-avail-count">
HTML;
echo $availableForDates; echo ' / ';
echo $totalRooms; echo <<<'HTML'
 phòng</span>
                </div>
              
HTML;
endif; echo <<<'HTML'
            </div>

            
HTML;
if ($roomStatus === 0): echo <<<'HTML'
              <div style="display: flex; align-items: center; justify-content: center; gap: 8px; background: #fee2e2; color: #991b1b; padding: 10px 12px; border-radius: 6px; font-size: 13px; margin-bottom: 12px; text-align: center;">
                
HTML;
echo luxury_icon('alert', 16, '#dc2626'); echo <<<'HTML'
                <span>Phòng này hiện đang bảo trì / dọn dẹp, tạm ngừng nhận đặt.</span>
              </div>
              <a href="rooms.php" class="btn btn-outline" style="width: 100%; padding: 12px; font-size: 15px; text-align: center; display: block;">
                Xem Các Phòng Còn Trống
              </a>
            
HTML;
else: echo '              <div id="detail-avail-warning" style="display: ';
echo !$isRoomAvailable ? 'flex' : 'none'; echo <<<'HTML'
; align-items: center; justify-content: center; gap: 8px; background: #fef3c7; color: #92400e; padding: 10px 12px; border-radius: 6px; font-size: 13px; margin-bottom: 12px; text-align: center;">
                
HTML;
echo luxury_icon('alert', 16, '#d97706'); echo '                <span>Đã kín quỹ phòng cho giai đoạn <span id="detail-avail-range">';
echo format_date($defaultCheckin); echo ' – ';
echo format_date($defaultCheckout); echo <<<'HTML'
</span>. Quý khách có thể chọn ngày khác bên trên.</span>
              </div>
              <button type="submit" id="detail-book-btn" class="btn btn-gold" 
HTML;
echo !$isRoomAvailable ? 'disabled' : ''; echo ' style="width: 100%; padding: 14px; font-size: 16px;';
echo !$isRoomAvailable ? ' opacity: 0.55; cursor: not-allowed;' : ''; echo <<<'HTML'
">
                
HTML;
echo $isRoomAvailable ? 'Tiến Hành Đặt Phòng Ngay' : 'Đã Hết Phòng Cho Ngày Đã Chọn'; echo <<<'HTML'
              </button>
            
HTML;
endif; echo <<<'HTML'
          </form>

          <p style="display: flex; align-items: center; justify-content: center; gap: 6px; text-align: center; font-size: 12px; color: var(--gray-color); margin-top: 14px;">
            
HTML;
echo luxury_icon('shield', 15); echo <<<'HTML'
            <span>Cam kết giá tốt nhất - Xác nhận đặt phòng ngay lập tức</span>
          </p>
        </div>
      </div>
    </aside>

  </main>


HTML;
require_once __DIR__ . '/includes/footer.php'; 
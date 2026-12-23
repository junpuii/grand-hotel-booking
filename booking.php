<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/functions.php';

$roomIdParam = request_string($_REQUEST, 'room_id');
$roomParam = request_string($_REQUEST, 'room');
$roomNoParam = request_string($_REQUEST, 'room_no');
$hasExplicitRoomParam = ($roomIdParam !== '' || $roomParam !== '' || $roomNoParam !== '');
$room = null;

if ($roomIdParam !== '') {
    $room = ctype_digit($roomIdParam) ? get_room_by_id((int)$roomIdParam) : null;
    if (!$room) {
        $room = get_room_by_number($roomIdParam);
    }
}
if (!$room && $roomParam !== '') {
    $room = get_room_by_number($roomParam);
}
if (!$room && $roomNoParam !== '') {
    $room = get_room_by_number($roomNoParam);
}
if (!$room && !$hasExplicitRoomParam) {
    $room = get_first_available_room() ?? get_room_by_id(1);
}

if (!$room) {
    http_response_code(404);
    $activeNav = 'rooms';
    $pageTitle = 'Không Tìm Thấy Phòng - Grand Hotel';
    $customCss = 'assets/css/style-booking.css';
    require_once __DIR__ . '/includes/header.php';
    echo <<<'HTML'
    <main class="container" style="padding: 70px 20px; text-align: center;">
      <div style="max-width: 560px; margin: 0 auto; background: #fdfcf9; padding: 48px 32px; border-radius: var(--radius-lg); border: 1px solid rgba(184, 150, 90, 0.25); box-shadow: var(--shadow);">
        <div style="margin-bottom: 14px; display: inline-flex; align-items: center; justify-content: center; width: 68px; height: 68px; border-radius: 16px; background: rgba(184, 150, 90, 0.10); border: 1px solid rgba(184, 150, 90, 0.28);">
HTML;
echo luxury_icon('hotel', 32); echo <<<'HTML'
</div>
        <h1 style="font-size: 26px; color: var(--primary-color); margin-bottom: 10px;">Không Tìm Thấy Phòng Đặt</h1>
        <p style="color: var(--gray-color); font-size: 14.5px; margin-bottom: 26px; line-height: 1.65;">
          Phòng bạn yêu cầu không tồn tại trong hệ thống. Vui lòng chọn phòng khác từ danh sách phòng nghỉ của Grand Hotel.
        </p>
        <a href="rooms.php" class="btn btn-gold">Xem Danh Sách Phòng</a>
      </div>
    </main>
    
HTML;
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$checkinReq = request_string($_REQUEST, 'checkin');
$checkoutReq = request_string($_REQUEST, 'checkout');
$checkin = $checkinReq !== '' ? $checkinReq : $today;
$checkout = $checkoutReq !== '' ? $checkoutReq : $tomorrow;

if (!$isPost) {
    if (!is_valid_iso_date($checkin) || $checkin < $today) {
        $checkin = $today;
    }
    if (!is_valid_iso_date($checkout) || $checkout <= $checkin) {
        $checkout = date('Y-m-d', strtotime($checkin . ' +1 day'));
    }
}

$minCheckout = (is_valid_iso_date($checkin) && $checkin >= $today)
    ? date('Y-m-d', strtotime($checkin . ' +1 day'))
    : $tomorrow;

$maxCapacity = max(1, (int)($room['capacity'] ?? 2));
$roomStatus = (int)($room['status'] ?? 1);
$hasValidBookingDates = is_valid_iso_date($checkin) && is_valid_iso_date($checkout) && $checkout > $checkin;
$availRooms = $hasValidBookingDates
    ? get_room_available_qty_for_dates($room, $checkin, $checkout)
    : (($roomStatus === 1) ? max(1, (int)($room['total_rooms'] ?? 1)) : 0);
$maxSelectableRooms = max(1, $availRooms > 0 ? $availRooms : (int)($room['total_rooms'] ?? 1));

$qtyReq = request_string($_REQUEST, 'quantity');
$guestsReq = request_string($_REQUEST, 'guests');
$adultsReq = request_string($_REQUEST, 'adults');
$childrenReq = request_string($_REQUEST, 'children');
$quantityRaw = $qtyReq !== '' ? (int)$qtyReq : null;
$adultsRaw = $adultsReq !== '' ? (int)$adultsReq : null;
$childrenRaw = $childrenReq !== '' ? (int)$childrenReq : null;

if ($qtyReq !== '') {
    $quantity = $isPost ? (int)$qtyReq : max(1, (int)$qtyReq);
} elseif ($guestsReq !== '') {
    $guestsParam = max(1, (int)$guestsReq);
    $quantity = min($maxSelectableRooms, max(1, (int)ceil($guestsParam / $maxCapacity)));
} else {
    $quantity = 1;
}

$displayQty = max(1, $quantity);
$maxTotalCapacity = $maxCapacity * $displayQty;
$maxDropdownGuests = $maxCapacity * $maxSelectableRooms;

if ($adultsReq !== '') {
    $adults = $isPost ? (int)$adultsReq : max(1, (int)$adultsReq);
    $children = $childrenReq !== '' ? ($isPost ? (int)$childrenReq : max(0, (int)$childrenReq)) : 0;
} elseif ($guestsReq !== '') {
    $guestsParam = max(1, (int)$guestsReq);
    $adults = min($maxTotalCapacity, $guestsParam);
    $children = 0;
} else {
    $adults = min(2, $maxTotalCapacity);
    $children = 0;
}

$nights = calculate_stay_nights($checkin, $checkout);

$couponCode = strtoupper(request_string($_REQUEST, 'coupon_code'));
$unitPrice = (!empty($room['sale_price']) && (float)$room['sale_price'] > 0)
    ? (float)$room['sale_price']
    : (float)$room['price'];
$pricing = calculate_booking_pricing($unitPrice, $nights, $couponCode, $displayQty);
$roomTotal = $pricing['room_total'];
$vat = $pricing['vat'];
$serviceFee = $pricing['service_fee'];
$discount = $pricing['discount'];
$discountLabel = $pricing['discount_label'];
$grandTotal = $pricing['total_amount'];

$selectedPaymentMethod = request_string($_POST, 'payment_method', 'banking');
if (!in_array($selectedPaymentMethod, ['banking', 'credit_card', 'pay_at_hotel'], true)) {
    $selectedPaymentMethod = 'banking';
}

$isManualOccupiedToday = ($roomStatus === 2 && $checkin <= $today && get_room_checkedin_qty((int)$room['room_id']) === 0);
$isRoomBookable = $hasValidBookingDates
    ? ($availRooms >= $displayQty && $roomStatus !== 0 && !$isManualOccupiedToday)
    : ($roomStatus !== 0 && !$isManualOccupiedToday);
$errorMsg = null;

if ($isPost) {
    $fullname = request_string($_POST, 'fullname');
    $phone = request_string($_POST, 'phone');
    $email = request_string($_POST, 'email');
    $idCard = request_string($_POST, 'id_card');
    $notes = request_string($_POST, 'notes');
    $paymentMethod = request_string($_POST, 'payment_method', 'banking');
    $agreeTerms = !empty($_POST['agree_terms']);

    if (!verify_csrf_token()) {
        $errorMsg = 'Phiên làm việc hoặc mã xác thực bảo mật CSRF không hợp lệ. Vui lòng tải lại trang và thử lại!';
    } elseif (!$agreeTerms) {
        $errorMsg = 'Vui lòng đồng ý với điều khoản và chính sách hủy phòng của Grand Hotel trước khi đặt phòng!';
    } elseif ($fullname === '' || $phone === '' || $email === '' || $idCard === '') {
        $errorMsg = 'Vui lòng điền đầy đủ họ tên, số điện thoại, email và số CCCD / Hộ chiếu!';
    } elseif (!is_valid_vn_phone($phone)) {
        $errorMsg = 'Số điện thoại không hợp lệ (vui lòng nhập 10-11 chữ số bắt đầu bằng 0 hoặc +84).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Địa chỉ Email không đúng định dạng.';
    } elseif (!is_valid_id_card($idCard)) {
        $errorMsg = 'Số CCCD / Hộ chiếu không hợp lệ (6-20 ký tự chữ hoặc số).';
    } elseif (mb_strlen($notes, 'UTF-8') > 500) {
        $errorMsg = 'Yêu cầu đặc biệt tối đa 500 ký tự.';
    } elseif (($quantityRaw !== null && $quantityRaw < 1) || ($adultsRaw !== null && $adultsRaw < 1) || ($childrenRaw !== null && $childrenRaw < 0)) {
        $errorMsg = 'Số lượng phòng hoặc số lượng khách không hợp lệ.';
    } elseif (!is_valid_iso_date($checkin) || !is_valid_iso_date($checkout)) {
        $errorMsg = 'Định dạng ngày nhận hoặc ngày trả phòng không hợp lệ.';
    } elseif ($checkin < $today) {
        $errorMsg = 'Ngày nhận phòng không thể ở trong quá khứ.';
    } elseif ($checkout <= $checkin) {
        $errorMsg = 'Ngày trả phòng phải sau ngày nhận phòng ít nhất 1 đêm.';
    } elseif ($displayQty > $availRooms) {
        $errorMsg = "Số lượng phòng yêu cầu ({$displayQty} phòng) vượt quá số phòng trống hiện có ({$availRooms} phòng) cho khoảng ngày đã chọn.";
    } elseif (($adults + $children) > ($maxCapacity * $displayQty)) {
        $errorMsg = "Tổng số khách (" . ($adults + $children) . " khách) vượt quá sức chứa tối đa của {$displayQty} phòng (" . ($maxCapacity * $displayQty) . " khách). Vui lòng tăng số lượng phòng hoặc chọn hạng phòng lớn hơn.";
    } elseif ($couponCode !== '' && !$pricing['coupon_valid']) {
        $errorMsg = 'Mã ưu đãi "' . $couponCode . '" không hợp lệ hoặc đã hết hạn (mã hiện hành: GRAND2026).';
    } else {
        $custData = [
            'fullname' => $fullname,
            'phone'    => $phone,
            'email'    => $email,
            'id_card'  => $idCard,
        ];

        $bookData = [
            'checkin'        => $checkin,
            'checkout'       => $checkout,
            'adults'         => $adults,
            'children'       => $children,
            'quantity'       => $displayQty,
            'notes'          => $notes,
            'payment_method' => $paymentMethod,
            'coupon_code'    => $couponCode,
        ];

        $createErr = null;
        $bookingCode = create_booking($custData, $bookData, $room, $createErr);

        if ($bookingCode) {
            remember_recent_booking_code($bookingCode);
            redirect('booking-success.php?code=' . urlencode($bookingCode));
        } else {
            $errorMsg = $createErr ?: 'Có lỗi xảy ra trong quá trình ghi dữ liệu đặt phòng vào MySQL. Vui lòng thử lại!';
        }
    }
}

$user = is_logged_in() ? current_user() : null;
$valName = request_string($_POST, 'fullname', (string)($user['full_name'] ?? ''));
$valPhone = request_string($_POST, 'phone', (string)($user['phone'] ?? ''));
$valEmail = request_string($_POST, 'email', (string)($user['email'] ?? ''));
$valIdCard = request_string($_POST, 'id_card', (string)($user['id_card'] ?? ''));
$valNotes = request_string($_POST, 'notes', '');

$activeNav = 'rooms';
$pageTitle = 'Xác Nhận Đặt Phòng - Grand Hotel';
$customCss = 'assets/css/style-booking.css';

$roomImg = get_room_image($room['thumbnail']);

require_once __DIR__ . '/includes/header.php';
echo <<<'HTML'

  <section class="booking-editorial-header">
    <div class="container">
      <div class="booking-editorial-inner">
        <div>
          <span class="booking-editorial-eyebrow">RESERVATION &amp; SECURE CHECKOUT</span>
          <h1>THÔNG TIN ĐẶT PHÒNG &amp; THANH TOÁN</h1>
          <p>Vui lòng điền chính xác thông tin để chúng tôi gửi xác nhận và giữ phòng cho quý khách</p>
        </div>
        <div class="booking-steps" aria-label="Tiến trình đặt phòng">
          <span class="booking-step-pill is-active"><span class="step-num">01</span> Thông Tin Lưu Trú</span>
          <span class="booking-step-pill is-active"><span class="step-num">02</span> Thanh Toán Bảo Mật</span>
          <span class="booking-step-pill"><span class="step-num">03</span> Xác Nhận Đặt Phòng</span>
        </div>
      </div>
    </div>
  </section>

  <main class="container booking-checkout-layout">

    <div class="booking-form-card">
      
HTML;
if (!empty($errorMsg)): echo <<<'HTML'
        <div style="display: flex; align-items: flex-start; gap: 10px; background: #fee2e2; border-left: 4px solid #ef4444; color: #991b1b; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px;">
          
HTML;
echo luxury_icon('alert', 18, '#dc2626'); echo '          <span>';
echo e($errorMsg); echo <<<'HTML'
</span>
        </div>
      
HTML;
endif; echo <<<'HTML'

      <div id="booking-availability-alert" style="display: 
HTML;
echo !$isRoomBookable ? 'flex' : 'none'; echo <<<'HTML'
; align-items: flex-start; gap: 10px; background: #fef3c7; border-left: 4px solid #f59e0b; color: #92400e; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px;">
        
HTML;
echo luxury_icon('alert', 18, '#d97706'); echo '        <span>Phòng <strong>';
echo e($room['room_name']); echo <<<'HTML'
</strong> hiện đang bảo trì hoặc đã hết quỹ phòng trống cho khoảng ngày đã chọn. Quý khách có thể đổi ngày nhận/trả phòng hoặc <a href="rooms.php" style="color: #92400e; font-weight: 700; text-decoration: underline;">chọn phòng khác</a>.</span>
      </div>

      <h2>1. Thông Tin Khách Hàng</h2>

      <form id="bookingForm" action="booking.php" method="POST" data-max-capacity="
HTML;
echo $maxCapacity; echo '" data-room-status="';
echo $roomStatus; echo '" data-manual-occupied-today="';
echo $isManualOccupiedToday ? '1' : '0'; echo <<<'HTML'
">
        
HTML;
echo csrf_field(); echo '        <input type="hidden" name="room_id" value="';
echo (int)$room['room_id']; echo <<<'HTML'
">

        <div class="form-row-2">
          <div class="form-field-group">
            <label for="cust-name">Họ và tên người đặt <span class="req">*</span></label>
            <input type="text" id="cust-name" name="fullname" required placeholder="Ví dụ: Nguyễn Văn An" value="
HTML;
echo e($valName); echo <<<'HTML'
">
          </div>
          <div class="form-field-group">
            <label for="cust-phone">Số điện thoại <span class="req">*</span></label>
            <input type="tel" id="cust-phone" name="phone" required placeholder="0901234567" value="
HTML;
echo e($valPhone); echo <<<'HTML'
">
          </div>
        </div>

        <div class="form-row-2">
          <div class="form-field-group">
            <label for="cust-email">Địa chỉ Email <span class="req">*</span></label>
            <input type="email" id="cust-email" name="email" required placeholder="example@gmail.com" value="
HTML;
echo e($valEmail); echo <<<'HTML'
">
          </div>
          <div class="form-field-group">
            <label for="cust-cccd">Số CCCD / Hộ chiếu <span class="req">*</span></label>
            <input type="text" id="cust-cccd" name="id_card" required placeholder="07920100xxxx" value="
HTML;
echo e($valIdCard); echo <<<'HTML'
">
          </div>
        </div>

        <h2 style="margin-top: 25px;">2. Thời Gian & Số Lượng Khách</h2>

        <div class="form-row-2">
          <div class="form-field-group">
            <label for="book-in">Ngày nhận phòng (Check-in)</label>
            <input type="date" id="book-in" name="checkin" required min="
HTML;
echo e($today); echo '" value="';
echo e($checkin); echo <<<'HTML'
">
          </div>
          <div class="form-field-group">
            <label for="book-out">Ngày trả phòng (Check-out)</label>
            <input type="date" id="book-out" name="checkout" required min="
HTML;
echo e($minCheckout); echo '" value="';
echo e($checkout); echo <<<'HTML'
">
          </div>
        </div>

        <div class="form-field-group">
          <label for="book-quantity">Số lượng phòng (còn 
HTML;
echo (int)$availRooms; echo ' phòng trống · ';
echo $maxCapacity; echo <<<'HTML'
 khách/phòng)</label>
          <select id="book-quantity" name="quantity">
            
HTML;
for ($qOpt = 1; $qOpt <= $maxSelectableRooms; $qOpt++): echo '              <option value="';
echo $qOpt; echo '" ';
echo ($quantity === $qOpt) ? 'selected' : ''; echo '>';
echo $qOpt; echo ' Phòng (tối đa ';
echo $qOpt * $maxCapacity; echo <<<'HTML'
 khách)</option>
            
HTML;
endfor; echo <<<'HTML'
          </select>
        </div>

        <div class="form-row-2">
          <div class="form-field-group">
            <label for="book-adults">Số người lớn (tối đa 
HTML;
echo $maxTotalCapacity; echo <<<'HTML'
 khách/đơn)</label>
            <select id="book-adults" name="adults">
              
HTML;
for ($aOpt = 1; $aOpt <= $maxDropdownGuests; $aOpt++): echo '                <option value="';
echo $aOpt; echo '" ';
echo ($adults === $aOpt) ? 'selected' : ''; echo '>';
echo $aOpt; echo <<<'HTML'
 Người</option>
              
HTML;
endfor; echo <<<'HTML'
            </select>
          </div>
          <div class="form-field-group">
            <label for="book-children">Trẻ em (dưới 12 tuổi)</label>
            <select id="book-children" name="children">
              
HTML;
$maxChildrenOpt = max(0, $maxDropdownGuests - 1); echo '              ';
for ($cOpt = 0; $cOpt <= $maxChildrenOpt; $cOpt++): echo '                <option value="';
echo $cOpt; echo '" ';
echo ($children === $cOpt) ? 'selected' : ''; echo '>';
echo $cOpt; echo <<<'HTML'
 Trẻ em</option>
              
HTML;
endfor; echo <<<'HTML'
            </select>
          </div>
        </div>
        <div id="guest-capacity-warning" style="display: none; background: #fee2e2; border-left: 4px solid #ef4444; color: #991b1b; padding: 10px 14px; border-radius: 6px; margin-bottom: 18px; font-size: 13px;"></div>

        <div class="form-field-group">
          <label for="coupon-code">Mã ưu đãi / Voucher (Nếu có)</label>
          <div class="coupon-input-row">
            <input type="text" id="coupon-code" name="coupon_code" placeholder="Nhập mã GRAND2026 để giảm 20%" value="
HTML;
echo e($couponCode); echo <<<'HTML'
" style="text-transform: uppercase;">
            <button type="button" id="apply-coupon-btn" class="btn btn-outline">Áp Dụng</button>
          </div>
          <small id="coupon-feedback" style="display: block; margin-top: 6px; font-size: 12.5px; color: var(--gray-color);">
            Mặc định giảm 150.000đ khi đặt trực tuyến, hoặc nhập mã <strong>GRAND2026</strong> để được giảm 20% tiền phòng.
          </small>
        </div>

        <div class="form-field-group">
          <label for="special-notes">Yêu cầu đặc biệt (Không bắt buộc)</label>
          <textarea id="special-notes" name="notes" rows="3" data-letter-limit="500" placeholder="Ví dụ: Phòng tầng cao, 1 giường lớn, nhận phòng muộn sau 18h...">
HTML;
echo e($valNotes); echo <<<'HTML'
</textarea>
        </div>

        <h2 style="margin-top: 25px;">3. Chọn Phương Thức Thanh Toán</h2>

        <div class="payment-methods-box">
          <label class="payment-option-label">
            <input type="radio" name="payment_method" value="banking" 
HTML;
echo ($selectedPaymentMethod === 'banking') ? 'checked' : ''; echo <<<'HTML'
>
            <div>
              <strong>Chuyển khoản QR Ngân hàng (Khuyên dùng)</strong>
              <div style="font-size: 13px; color: var(--gray-color);">Quét mã VietQR thanh toán nhanh chóng, tự động xác nhận sau 1 phút</div>
            </div>
          </label>

          <label class="payment-option-label">
            <input type="radio" name="payment_method" value="credit_card" 
HTML;
echo ($selectedPaymentMethod === 'credit_card') ? 'checked' : ''; echo <<<'HTML'
>
            <div>
              <strong>Thẻ tín dụng / Ghi nợ quốc tế (Visa, Mastercard, JCB)</strong>
              <div style="font-size: 13px; color: var(--gray-color);">Cổng thanh toán mã hóa bảo mật chuẩn PCI DSS</div>
            </div>
          </label>

          <label class="payment-option-label">
            <input type="radio" name="payment_method" value="pay_at_hotel" 
HTML;
echo ($selectedPaymentMethod === 'pay_at_hotel') ? 'checked' : ''; echo <<<'HTML'
>
            <div>
              <strong>Thanh toán trực tiếp khi nhận phòng tại quầy lễ tân</strong>
              <div style="font-size: 13px; color: var(--gray-color);">Chỉ áp dụng giữ phòng đến trước 18:00 của ngày nhận phòng</div>
            </div>
          </label>
        </div>

        <div style="margin-bottom: 25px;">
          <label style="display: flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer;">
            <input type="checkbox" name="agree_terms" value="1" required 
HTML;
echo (!$isPost || !empty($_POST['agree_terms'])) ? 'checked' : ''; echo <<<'HTML'
>
            <span>Tôi đồng ý với các <a href="about.php#policies" style="color: var(--primary-color); text-decoration: underline;">điều khoản và chính sách</a> hủy phòng của Grand Hotel.</span>
          </label>
        </div>

        <button type="submit" id="booking-submit-btn" class="btn btn-gold db-loading-btn" data-db-done-text="Đã Đặt Phòng" 
HTML;
echo !$isRoomBookable ? 'disabled' : ''; echo ' style="width: 100%; padding: 16px; font-size: 18px;';
echo !$isRoomBookable ? ' opacity: 0.55; cursor: not-allowed;' : ''; echo <<<'HTML'
">
          
HTML;
echo $isRoomBookable ? 'XÁC NHẬN VÀ HOÀN TẤT ĐẶT PHÒNG' : ($roomStatus === 0 ? 'PHÒNG ĐANG BẢO TRÌ - KHÔNG THỂ ĐẶT' : ($isManualOccupiedToday ? 'PHÒNG ĐANG CÓ KHÁCH - KHÔNG THỂ ĐẶT' : 'PHÒNG ĐÃ HẾT QUỸ CHO NGÀY ĐÃ CHỌN')); echo <<<'HTML'
        </button>
      </form>
    </div>

    <aside>
      <div class="booking-summary-card" data-unit-price="
HTML;
echo (float)$unitPrice; echo '" data-discount="';
echo (float)$discount; echo <<<'HTML'
">
        <h2>Tóm Tắt Đơn Phòng</h2>
        <div class="selected-room-mini">
          <img src="
HTML;
echo e($roomImg); echo '" alt="';
echo e($room['room_name']); echo <<<'HTML'
">
          <div>
            <h3>
HTML;
echo e($room['room_name']); echo <<<'HTML'
</h3>
            <div style="font-size: 13px; color: rgba(247, 244, 239, 0.72); margin-top: 4px;">Hạng phòng: 
HTML;
echo e($room['category_name']); echo ' (';
echo e($room['room_number']); echo <<<'HTML'
)</div>
            <div style="font-size: 12.5px; color: #e2c58e; font-weight: 600; margin-top: 4px;">Tặng kèm Buffet sáng 5 sao</div>
          </div>
        </div>

        <div class="booking-summary-meta">
          <p id="summary-checkin-row"><strong>Ngày nhận:</strong> 14:00 - 
HTML;
echo format_date($checkin); echo <<<'HTML'
</p>
          <p id="summary-checkout-row"><strong>Ngày trả:</strong> 12:00 - 
HTML;
echo format_date($checkout); echo <<<'HTML'
</p>
          <p id="summary-nights-row"><strong>Thời gian lưu trú:</strong> 
HTML;
echo $nights; echo ' đêm (';
echo $displayQty; echo <<<'HTML'
 phòng)</p>
          <p id="summary-guests-row"><strong>Số lượng khách:</strong> 
HTML;
echo max(1, $adults); echo ' Người lớn';
echo ($children > 0) ? " + {$children} Trẻ em" : ''; echo <<<'HTML'
</p>
        </div>

        <div class="price-breakdown-list">
          <div class="price-item-row" id="summary-room-calc-row">
            <span>Đơn giá phòng (<span id="calc-nights-label">
HTML;
echo $nights; echo ' đêm';
echo $displayQty > 1 ? " x {$displayQty} phòng" : ''; echo '</span> x ';
echo format_currency($unitPrice); echo <<<'HTML'
):</span>
            <span id="calc-room-subtotal">
HTML;
echo format_currency($roomTotal); echo <<<'HTML'
</span>
          </div>
          <div class="price-item-row">
            <span>Thuế GTGT (VAT 8%):</span>
            <span id="calc-vat">
HTML;
echo format_currency($vat); echo <<<'HTML'
</span>
          </div>
          <div class="price-item-row">
            <span>Phí dịch vụ khách sạn (5%):</span>
            <span id="calc-service-fee">
HTML;
echo format_currency($serviceFee); echo <<<'HTML'
</span>
          </div>
          <div class="price-item-row discount-row">
            <span id="calc-discount-label">
HTML;
echo e($discountLabel); echo <<<'HTML'
:</span>
            <span id="calc-discount-amount">- 
HTML;
echo format_currency($discount); echo <<<'HTML'
</span>
          </div>
          <div class="price-total-row" style="margin-top: 8px;">
            <span>TỔNG THANH TOÁN:</span>
            <span id="calc-grand-total">
HTML;
echo format_currency($grandTotal); echo <<<'HTML'
</span>
          </div>
        </div>

        <div class="booking-summary-guarantee">
          
HTML;
echo luxury_icon('shield', 18, '#e2c58e'); echo <<<'HTML'
          <span>Đơn đặt phòng của bạn được bảo đảm tức thì và lưu trữ an toàn trong cơ sở dữ liệu hệ thống khách sạn.</span>
        </div>
      </div>
    </aside>

  </main>


HTML;
require_once __DIR__ . '/includes/footer.php'; 
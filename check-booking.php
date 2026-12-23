<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/functions.php';

$identity = request_string($_GET, 'guest_identity');
$checkinDateRaw = request_string($_GET, 'checkin_date');
$checkinDate = $checkinDateRaw !== '' ? $checkinDateRaw : null;
$tripMonthRaw = request_string($_GET, 'trip_month');
$tripYearRaw = request_string($_GET, 'trip_year');
$tripMonth = $tripMonthRaw !== '' ? (int)$tripMonthRaw : null;
$tripYear = $tripYearRaw !== '' ? (int)$tripYearRaw : null;

$rawLookupMode = request_string($_GET, 'lookup_mode');
if (in_array($rawLookupMode, ['daily', 'monthly', 'all'], true)) {
    $lookupMode = $rawLookupMode;
} elseif ($identity !== '' && $checkinDate === null && $tripMonth === null && $tripYear === null) {
    $lookupMode = 'all';
} elseif ($tripMonth !== null || $tripYear !== null) {
    $lookupMode = 'monthly';
} else {
    $lookupMode = 'daily';
}

if ($lookupMode === 'monthly') {
    $checkinDate = null;
} elseif ($lookupMode === 'all') {
    $checkinDate = null;
    $tripMonth = null;
    $tripYear = null;
} else {
    $tripMonth = null;
    $tripYear = null;
}

$viewCode = request_string($_GET, 'view_code');
$bookings = [];
$unfilteredBookingsCount = 0;
$lookupError = null;
$hasDateOrMonthFilter = !empty($checkinDate) || ($tripMonth && $tripYear);
if ($identity !== '') {
    $isCachedVoucherClick = false;
    if ($viewCode !== '' && !empty($_SESSION['last_lookup_codes']) && is_array($_SESSION['last_lookup_codes'])) {
        $normView = strtoupper(ltrim($viewCode, '#'));
        $isCachedVoucherClick = in_array($normView, $_SESSION['last_lookup_codes'], true);
    }
    if (!$isCachedVoucherClick && !check_rate_limit('page_lookup', 20, 60)) {
        $lookupError = 'Bạn đã tra cứu quá nhiều lần. Vui lòng thử lại sau ít phút.';
    } elseif ($lookupMode === 'daily' && (empty($checkinDate) || !is_valid_iso_date($checkinDate))) {
        $lookupError = 'Vui lòng chọn Ngày Nhận Phòng (Check-in) hợp lệ để tra cứu đơn theo ngày.';
    } elseif ($lookupMode === 'monthly' && (!$tripMonth || !$tripYear || $tripMonth < 1 || $tripMonth > 12 || $tripYear < 2000 || $tripYear > 2100)) {
        $lookupError = 'Vui lòng chọn đầy đủ Tháng (01–12) và Năm hợp lệ để tra cứu đơn theo tháng.';
    } else {
        $bookings = lookup_booking_records($identity, $checkinDate, $tripMonth, $tripYear);
        $_SESSION['last_lookup_codes'] = array_values(array_unique(array_map(
            static fn(array $r): string => strtoupper(ltrim((string)($r['booking_code'] ?? ''), '#')),
            $bookings
        )));
        $curUser = current_user();
        $curUserId = $curUser ? (int)($curUser['id'] ?? 0) : 0;
        $isStaffUser = is_staff();
        $bookings = array_map(static function (array $r) use ($isStaffUser, $curUserId): array {
            $isOwner = $curUserId > 0 && isset($r['user_id']) && (int)$r['user_id'] === $curUserId;
            $isRecent = is_recent_booking_code((string)($r['booking_code'] ?? ''));
            $hasGrand2026 = str_contains(strtoupper((string)($r['special_notes'] ?? '')), 'GRAND2026');
            $redacted = redact_booking_pii($r, $isStaffUser || $isOwner || $isRecent);
            $redacted['_detected_coupon'] = $hasGrand2026 ? 'GRAND2026' : '';
            return $redacted;
        }, $bookings);

        if (empty($bookings) && $hasDateOrMonthFilter && is_logged_in()) {
            $unfilteredBookingsCount = count(lookup_booking_records($identity, null, null, null));
        }
    }
}

$statusMap = [
    'pending'   => ['label' => 'Chờ Duyệt Cọc', 'class' => 'badge-pending'],
    'confirmed' => ['label' => '✓ Đã Xác Nhận Đặt Cọc', 'class' => 'badge-confirmed'],
    'checkedin' => ['label' => 'Đang Lưu Trú', 'class' => 'badge-checkedin'],
    'completed' => ['label' => 'Đã Hoàn Thành', 'class' => 'badge-completed'],
    'cancelled' => ['label' => 'Đã Hủy', 'class' => 'badge-cancelled'],
];

$currentMonth = (int)date('n');
$currentYear = (int)date('Y');
$yearOptions = range($currentYear - 1, $currentYear + 2);
if ($tripYear && !in_array($tripYear, $yearOptions, true)) {
    $yearOptions[] = $tripYear;
    sort($yearOptions);
}

// viewCode already normalized above
$primaryBooking = null;
if (!empty($viewCode)) {
    $normViewCode = strtoupper(ltrim($viewCode, '#'));
    foreach ($bookings as $bk) {
        $normRowCode = strtoupper(ltrim((string)($bk['booking_code'] ?? ''), '#'));
        if ($normRowCode === $normViewCode) {
            $primaryBooking = $bk;
            break;
        }
    }
}
if (!$primaryBooking && !empty($bookings)) {
    $primaryBooking = $bookings[0];
}

$activeNav = 'check-booking';
$pageTitle = 'Tra Cứu Kỳ Nghỉ & Thông Tin Đặt Phòng - Grand Hotel';
$customCss = 'assets/css/style-booking.css';

require_once __DIR__ . '/includes/header.php';
echo <<<'HTML'

  <section class="page-banner page-banner-editorial">
    <div class="container">
      <span class="banner-eyebrow" style="display: inline-block; font-size: 11px; font-weight: 700; letter-spacing: 3.5px; text-transform: uppercase; color: #e2c58e; margin-bottom: 10px;">CONCIERGE RESERVATION LOOKUP</span>
      <h1>TRA CỨU KỲ NGHỈ CỦA QUÝ KHÁCH</h1>
      <p>Kiểm tra thông tin chi tiết phòng nghỉ, lịch trình nhận phòng và đặc quyền kỳ nghỉ bạn đã đặt tại Grand Hotel</p>
    </div>
  </section>

  <main class="container">

    <div class="search-booking-panel">
      <div class="lookup-console-head">
        <div>
          <span class="lookup-console-eyebrow">CONCIERGE LOOKUP CONSOLE</span>
          <h2 style="font-family: var(--font-serif); font-size: 24px; font-weight: 600; color: var(--primary-color); margin: 4px 0 0;">Tra Cứu Phiếu Xác Nhận Đặt Phòng</h2>
        </div>
        <div class="lookup-type-selector" role="radiogroup" aria-label="Chế độ tra cứu">
          <label class="lookup-type-option">
            <input type="radio" name="lookup_mode" value="daily" id="mode-daily" 
HTML;
echo ($lookupMode === 'daily') ? 'checked' : ''; echo <<<'HTML'
 onchange="toggleGuestLookup()">
            <span>Theo Ngày Nhận Phòng</span>
          </label>
          <label class="lookup-type-option">
            <input type="radio" name="lookup_mode" value="monthly" id="mode-monthly" 
HTML;
echo ($lookupMode === 'monthly') ? 'checked' : ''; echo <<<'HTML'
 onchange="toggleGuestLookup()">
            <span>Theo Tháng / Năm</span>
          </label>
          <label class="lookup-type-option">
            <input type="radio" name="lookup_mode" value="all" id="mode-all" 
HTML;
echo ($lookupMode === 'all') ? 'checked' : ''; echo <<<'HTML'
 onchange="toggleGuestLookup()">
            <span>Tất Cả Thời Gian</span>
          </label>
        </div>
      </div>

      <form id="check-booking-form" action="check-booking.php" method="GET" novalidate>
        <input type="hidden" name="lookup_mode" id="form-lookup-mode" value="
HTML;
echo e($lookupMode); echo <<<'HTML'
">
        <div class="lookup-inputs-row">
          <div class="form-field-group" style="margin-bottom: 0;">
            <label for="guest-identity">Số Điện Thoại, Email Hoặc Mã Đơn <span class="req">*</span></label>
            <input type="text" id="guest-identity" name="guest_identity" value="
HTML;
echo e($identity !== '' ? $identity : (is_logged_in() ? (current_user()['phone'] ?? current_user()['email'] ?? '') : '')); echo <<<'HTML'
" required placeholder="0901 234 567 hoặc email@domain.com">
          </div>

          <div class="form-field-group" id="guest-field-date" style="margin-bottom: 0; 
HTML;
echo ($lookupMode !== 'daily') ? 'display: none;' : ''; echo <<<'HTML'
">
            <label for="search-date">Ngày Nhận Phòng (Check-in) <span class="req">*</span></label>
            <input type="date" id="search-date" name="checkin_date" value="
HTML;
echo e($checkinDate ?? ''); echo '" ';
echo ($lookupMode === 'daily') ? 'required' : ''; echo <<<'HTML'
>
          </div>

          <div class="form-field-group" id="guest-field-month" style="margin-bottom: 0; 
HTML;
echo ($lookupMode === 'monthly') ? '' : 'display: none;'; echo <<<'HTML'
">
            <label for="search-month">Chọn Tháng Chuyến Đi</label>
            <select id="search-month" name="trip_month">
              
HTML;
for ($m = 1; $m <= 12; $m++): echo '                <option value="';
echo $m; echo '" ';
echo (($tripMonth ?? $currentMonth) === $m) ? 'selected' : ''; echo '>Tháng ';
echo sprintf('%02d', $m); echo <<<'HTML'
</option>
              
HTML;
endfor; echo <<<'HTML'
            </select>
          </div>

          <div class="form-field-group" id="guest-field-year" style="margin-bottom: 0; 
HTML;
echo ($lookupMode === 'monthly') ? '' : 'display: none;'; echo <<<'HTML'
">
            <label for="search-year">Chọn Năm</label>
            <select id="search-year" name="trip_year">
              
HTML;
foreach ($yearOptions as $yOpt): echo '                <option value="';
echo $yOpt; echo '" ';
echo (($tripYear ?? $currentYear) === $yOpt) ? 'selected' : ''; echo '>Năm ';
echo $yOpt; echo <<<'HTML'
</option>
              
HTML;
endforeach; echo <<<'HTML'
            </select>
          </div>

          <div>
            <button type="submit" class="btn btn-gold" style="padding: 13px 26px;">Tra Cứu Kỳ Nghỉ</button>
          </div>
        </div>
        <div id="lookup-inline-error" style="display: 
HTML;
echo $lookupError ? 'flex' : 'none'; echo <<<'HTML'
; align-items: center; gap: 8px; margin-top: 14px; padding: 11px 14px; background: #fef2f2; border-left: 4px solid #dc2626; color: #991b1b; border-radius: 8px; font-size: 13.5px; font-weight: 500;" role="alert">
          
HTML;
echo luxury_icon('alert', 17, '#dc2626'); echo '          <span id="lookup-inline-error-text">';
echo e($lookupError ?? ''); echo <<<'HTML'
</span>
        </div>
      </form>
    </div>

    
HTML;
if ($primaryBooking): echo '      ';
        $roomImg = get_room_image($primaryBooking['thumbnail']);
        $nights = (!empty($primaryBooking['check_in']) && !empty($primaryBooking['check_out']))
            ? calculate_stay_nights((string)$primaryBooking['check_in'], (string)$primaryBooking['check_out'])
            : 1;
        $primaryStatus = (string)($primaryBooking['status'] ?? 'pending');
        $stInfo = $statusMap[$primaryStatus] ?? ['label' => 'Chờ Xử Lý', 'class' => 'badge-pending'];
        $canCancelPrimary = in_array($primaryStatus, ['pending', 'confirmed'], true);

        $tierText = mb_strtolower((string)($primaryBooking['category_name'] ?? '') . ' ' . (string)($primaryBooking['booked_room_name'] ?? ''), 'UTF-8');
        $isSuiteTier = str_contains($tierText, 'suite') || str_contains($tierText, 'president') || str_contains($tierText, 'executive');

        $unitPrice = (float)($primaryBooking['unit_price'] ?? 0);
        $quantity = max(1, (int)($primaryBooking['quantity'] ?? 1));
        $itemCount = max(1, (int)($primaryBooking['item_count'] ?? 1));
        $roomSubtotal = (float)($primaryBooking['subtotal'] ?? ($unitPrice * $nights * $quantity));
        if ($roomSubtotal <= 0) {
            $roomSubtotal = (float)$primaryBooking['total_amount'];
        }
        $totalAmount = (float)$primaryBooking['total_amount'];
        $detectedCoupon = (string)($primaryBooking['_detected_coupon'] ?? (str_contains(strtoupper((string)($primaryBooking['special_notes'] ?? '')), 'GRAND2026') ? 'GRAND2026' : ''));
        $calcPricing = ($unitPrice > 0 && $itemCount === 1) ? calculate_booking_pricing($unitPrice, $nights, $detectedCoupon, $quantity) : null;
        if ($calcPricing && abs($calcPricing['total_amount'] - $totalAmount) >= 1.0 && $detectedCoupon !== '') {
            $fallbackPricing = calculate_booking_pricing($unitPrice, $nights, '', $quantity);
            if (abs($fallbackPricing['total_amount'] - $totalAmount) < 1.0) {
                $calcPricing = $fallbackPricing;
            }
        }
        $hasDetailedPricing = $calcPricing && abs($calcPricing['total_amount'] - $totalAmount) < 1.0;

        $payStatus = (string)($primaryBooking['payment_status'] ?? 'pending');
        $payStatusLabel = match ($payStatus) {
            'paid', 'confirmed' => ['label' => 'Đã thanh toán', 'class' => 'badge-confirmed'],
            'refunded'          => ['label' => 'Đã hoàn tiền', 'class' => 'badge-checkedin'],
            'failed'            => ['label' => 'Đã hủy / Không thanh toán', 'class' => 'badge-cancelled'],
            default             => ['label' => 'Chờ thanh toán / Duyệt cọc', 'class' => 'badge-pending'],
        };
      echo <<<'HTML'
      <article class="guest-voucher-card"
               
HTML;
if ($primaryStatus !== 'cancelled'): echo '                 data-qr-code="';
echo e($primaryBooking['booking_code']); echo <<<'HTML'
"
                 data-qr-guest="
HTML;
echo e(empty($primaryBooking['pii_redacted']) ? ($primaryBooking['customer_name'] ?? 'Quý khách') : 'Khách lưu trú'); echo <<<'HTML'
"
                 data-qr-room="
HTML;
echo e($primaryBooking['booked_room_name'] ?? 'Phòng Nghỉ'); echo <<<'HTML'
"
                 data-qr-dates="
HTML;
echo e(format_date($primaryBooking['check_in']) . ' - ' . format_date($primaryBooking['check_out'])); echo <<<'HTML'
"
                 data-qr-nights="
HTML;
echo (int)$nights; echo <<<'HTML'
 đêm"
                 data-qr-status="
HTML;
echo e($stInfo['label'] ?? 'Chờ Xử Lý'); echo <<<'HTML'
"
               
HTML;
endif; echo <<<'HTML'
>
        <div class="voucher-header">
          <div class="voucher-header-title">
            <span class="voucher-header-eyebrow">GRAND HOTEL &middot; OFFICIAL CONFIRMATION FOLIO</span>
            <h3>PHIẾU XÁC NHẬN ĐẶT PHÒNG NGHỈ DƯỠNG</h3>
            <span>Mã đơn đặt phòng:
              <button type="button" class="db-copy-btn db-copy-btn-inline" data-copy="
HTML;
echo e($primaryBooking['booking_code']); echo <<<'HTML'
" title="Sao chép mã đơn">
                <span class="db-copy-code">
HTML;
echo e($primaryBooking['booking_code']); echo <<<'HTML'
</span>
                <span class="db-copy-icon" aria-hidden="true">
HTML;
echo luxury_icon('copy', 13, 'currentColor'); echo <<<'HTML'
</span>
              </button>
              &middot; Ngày tạo đơn: 
HTML;
echo format_date($primaryBooking['created_at']); echo <<<'HTML'
            </span>
          </div>
          <span class="badge-status 
HTML;
echo e($stInfo['class']); echo '" style="font-size: 13px; padding: 7px 16px;">';
echo e($stInfo['label']); echo <<<'HTML'
</span>
        </div>

        <div class="voucher-body">
          
HTML;
if ($primaryStatus !== 'cancelled'):
            $stepMap = ['pending' => 0, 'confirmed' => 1, 'checkedin' => 2, 'completed' => 3];
            $stepActiveIdx = $stepMap[$primaryStatus] ?? 0;
          echo '            <div class="db-steps-widget db-steps-widget--compact" data-db-steps="Chờ Duyệt|Đã Xác Nhận|Đang Lưu Trú|Hoàn Thành" data-db-step-active="';
echo $stepActiveIdx; echo <<<'HTML'
"></div>
          
HTML;
endif; echo <<<'HTML'
          <div class="voucher-grid">

            <div>
              <div class="voucher-room-img-box">
                <img src="
HTML;
echo e($roomImg); echo '" alt="';
echo e($primaryBooking['booked_room_name'] ?? 'Phòng Nghỉ'); echo <<<'HTML'
">
                <div class="caption">Hạng phòng: 
HTML;
echo e($primaryBooking['booked_room_name'] ?? 'Deluxe Double City View'); echo <<<'HTML'
</div>
              </div>
              <div style="margin-top: 14px; font-size: 13px; color: var(--gray-color); line-height: 1.6;">
                Không gian nghỉ dưỡng chuẩn 5 sao quốc tế với dịch vụ lễ tân và hỗ trợ lưu trú 24/7 tại Grand Hotel.
              </div>
            </div>

            <div class="voucher-info-section">
              <h4>THÔNG TIN KỲ NGHỈ CỦA BẠN</h4>

              <div class="voucher-meta-list">
                <div class="voucher-meta-row">
                  <span style="color: var(--gray-color); width: 140px;">Khách lưu trú:</span>
                  <strong>
HTML;
echo e($primaryBooking['customer_name']); echo ' (';
echo e($primaryBooking['customer_phone']); echo <<<'HTML'
)</strong>
                </div>
                <div class="voucher-meta-row">
                  <span style="color: var(--gray-color); width: 140px;">Email liên hệ:</span>
                  <span>
HTML;
echo e($primaryBooking['customer_email']); echo <<<'HTML'
</span>
                </div>
                <div class="voucher-meta-row">
                  <span style="color: var(--gray-color); width: 140px;">Ngày nhận phòng:</span>
                  <strong>14:00 - 
HTML;
echo format_date($primaryBooking['check_in']); echo <<<'HTML'
</strong>
                </div>
                <div class="voucher-meta-row">
                  <span style="color: var(--gray-color); width: 140px;">Ngày trả phòng:</span>
                  <strong>12:00 - 
HTML;
echo format_date($primaryBooking['check_out']); echo '</strong> <small style="color: var(--secondary-color); font-weight: 700;">(';
echo $nights; echo <<<'HTML'
 Đêm)</small>
                </div>
                <div class="voucher-meta-row">
                  <span style="color: var(--gray-color); width: 140px;">Số lượng khách:</span>
                  <span>
HTML;
echo (int)($primaryBooking['adults'] ?? 2); echo ' Người lớn';
echo !empty($primaryBooking['children']) ? " + {$primaryBooking['children']} Trẻ em" : ''; echo <<<'HTML'
</span>
                </div>
                <div class="voucher-meta-row">
                  <span style="color: var(--gray-color); width: 140px;">Yêu cầu đặc biệt:</span>
                  <span>
HTML;
echo e(!empty($primaryBooking['pii_redacted']) ? 'Đã ẩn để bảo mật (vui lòng đăng nhập để xem)' : (!empty($primaryBooking['special_notes']) ? $primaryBooking['special_notes'] : 'Không có yêu cầu đặc biệt')); echo <<<'HTML'
</span>
                </div>
              </div>

              <div class="voucher-privileges-box">
                <h5>ĐẶC QUYỀN ĐÃ BAO GỒM TRONG KỲ NGHỈ</h5>
                <div class="voucher-privilege-item">
                  <span>
HTML;
echo luxury_icon('coffee', 16); echo <<<'HTML'
</span>
                  <span>Miễn phí bữa sáng Buffet chuẩn 5 sao mỗi ngày tại nhà hàng Imperial</span>
                </div>
                <div class="voucher-privilege-item">
                  <span>
HTML;
echo luxury_icon('pool', 16); echo <<<'HTML'
</span>
                  <span>Miễn phí sử dụng hồ bơi vô cực tầng 25 &amp; phòng tập Gym cao cấp 24/7</span>
                </div>
                
HTML;
if ($isSuiteTier): echo <<<'HTML'
                  <div class="voucher-privilege-item">
                    <span>
HTML;
echo luxury_icon('car', 16); echo <<<'HTML'
</span>
                    <span>Đặc quyền hạng Suite: Xe sang đưa đón sân bay 1 chiều miễn phí &amp; Executive Lounge</span>
                  </div>
                
HTML;
else: echo <<<'HTML'
                  <div class="voucher-privilege-item">
                    <span>
HTML;
echo luxury_icon('bell', 16); echo <<<'HTML'
</span>
                    <span>Hỗ trợ đặt xe đưa đón sân bay 24/7 theo yêu cầu &amp; dịch vụ hành lý ưu tiên</span>
                  </div>
                
HTML;
endif; echo <<<'HTML'
                <div class="voucher-privilege-item">
                  <span>
HTML;
echo luxury_icon('wifi', 16); echo <<<'HTML'
</span>
                  <span>Wifi cáp quang tốc độ cao &amp; Nước suối, trà, cà phê miễn phí tại phòng</span>
                </div>
              </div>
            </div>

            <div>
              <div class="voucher-price-box">
                <h4>CHI TIẾT THANH TOÁN</h4>
                <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: var(--gray-color); margin-bottom: 8px;">
                  <span>Tiền phòng (
HTML;
echo $nights; echo ' đêm';
echo $quantity > 1 ? " &times; {$quantity} phòng" : ''; echo <<<'HTML'
):</span>
                  <span>
HTML;
echo format_currency($roomSubtotal); echo <<<'HTML'
</span>
                </div>
                
HTML;
if ($hasDetailedPricing): echo <<<'HTML'
                  <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: var(--gray-color); margin-bottom: 8px;">
                    <span>Thuế GTGT (VAT 8%):</span>
                    <span>
HTML;
echo format_currency($calcPricing['vat']); echo <<<'HTML'
</span>
                  </div>
                  <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: var(--gray-color); margin-bottom: 8px;">
                    <span>Phí dịch vụ khách sạn (5%):</span>
                    <span>
HTML;
echo format_currency($calcPricing['service_fee']); echo <<<'HTML'
</span>
                  </div>
                  <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: var(--success-color); margin-bottom: 8px;">
                    <span>
HTML;
echo e($calcPricing['discount_label']); echo <<<'HTML'
:</span>
                    <span>- 
HTML;
echo format_currency($calcPricing['discount']); echo <<<'HTML'
</span>
                  </div>
                
HTML;
else: echo '                  ';
                    $extraCharges = max(0.0, $totalAmount - $roomSubtotal);
                    $legacyDiscount = max(0.0, $roomSubtotal - $totalAmount);
                  echo <<<'HTML'
                  <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: var(--gray-color); margin-bottom: 8px;">
                    <span>Thuế VAT &amp; Phí dịch vụ:</span>
                    <span>
HTML;
echo $extraCharges > 0 ? format_currency($extraCharges) : 'Đã bao gồm'; echo <<<'HTML'
</span>
                  </div>
                  
HTML;
if ($legacyDiscount > 0): echo <<<'HTML'
                    <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: var(--success-color); margin-bottom: 8px;">
                      <span>Ưu đãi áp dụng:</span>
                      <span>- 
HTML;
echo format_currency($legacyDiscount); echo <<<'HTML'
</span>
                    </div>
                  
HTML;
endif; echo '                ';
endif; echo <<<'HTML'
                <div style="border-top: 1px dashed var(--border-color); padding-top: 12px; margin-top: 10px;">
                  <span style="font-size: 13px; font-weight: 600; color: var(--gray-color);">TỔNG CỘNG THANH TOÁN:</span>
                  <div class="total-amount">
HTML;
echo format_currency($totalAmount); echo <<<'HTML'
</div>
                  <div style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; color: var(--primary-color); font-weight: 600; margin-bottom: 8px;">
                    
HTML;
echo luxury_icon('credit-card', 15); echo '                    <span>Phương thức: ';
echo e(get_payment_method_label($primaryBooking['payment_method'] ?? 'banking')); echo <<<'HTML'
</span>
                  </div>
                  <div>
                    <span class="badge-status 
HTML;
echo e($payStatusLabel['class']); echo '">';
echo e($payStatusLabel['label']); echo <<<'HTML'
</span>
                  </div>
                </div>
              </div>

              <div class="guest-action-btns">
                <button type="button" class="btn btn-gold" onclick="window.print()">
HTML;
echo luxury_icon('printer', 16, 'currentColor'); echo <<<'HTML'
 In Phiếu Xác Nhận / Voucher</button>
                
HTML;
if ($canCancelPrimary): echo <<<'HTML'
                  <button type="button"
                          class="btn btn-danger-outline"
                          data-cancel-code="
HTML;
echo e($primaryBooking['booking_code']); echo <<<'HTML'
"
                          data-cancel-phone="
HTML;
echo e(empty($primaryBooking['pii_redacted']) ? ($primaryBooking['customer_phone'] ?? '') : ''); echo <<<'HTML'
"
                          onclick="openCancelBookingModal(this.dataset.cancelCode, this.dataset.cancelPhone)">
                    ✕ Hủy Đơn Đặt Phòng
                  </button>
                
HTML;
endif; echo '                <a href="contact.php?subject=';
echo urlencode('Yêu cầu hỗ trợ / đổi lịch đơn ' . $primaryBooking['booking_code']); echo '" class="btn btn-outline" style="font-size: 13px;">';
echo luxury_icon('phone', 15); echo <<<'HTML'
 Yêu Cầu Đổi Lịch / Hỗ Trợ</a>
              </div>
            </div>

          </div>
        </div>
      </article>

      <div class="check-table-wrap">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
          <h3 style="font-size: 19px; color: var(--primary-color);">Lịch Sử Các Chuyến Đi Của Bạn Tại Grand Hotel</h3>
          <span style="font-size: 13px; color: var(--gray-color);">Tìm thấy 
HTML;
echo count($bookings); echo ' kỳ nghỉ liên kết với thông tin <strong>';
echo e($identity); echo <<<'HTML'
</strong></span>
        </div>

        <table class="table-custom">
          <thead>
            <tr>
              <th>Mã Đơn Đặt</th>
              <th>Hạng Phòng Nghỉ</th>
              <th>Thời Gian Lưu Trú</th>
              <th>Số Đêm</th>
              <th>Tổng Chi Phí</th>
              <th>Trạng Thái Kỳ Nghỉ</th>
              <th>Thao Tác</th>
            </tr>
          </thead>
          <tbody>
            
HTML;
foreach ($bookings as $b): echo '              ';
                $n = (!empty($b['check_in']) && !empty($b['check_out']))
                    ? calculate_stay_nights((string)$b['check_in'], (string)$b['check_out'])
                    : 1;
                $stRow = $statusMap[$b['status'] ?? 'pending'] ?? ['label' => ucfirst((string)($b['status'] ?? 'pending')), 'class' => 'badge-pending'];
                $canCancelRow = in_array((string)($b['status'] ?? ''), ['pending', 'confirmed'], true);
                $viewQuery = ['guest_identity' => $identity, 'lookup_mode' => $lookupMode, 'view_code' => $b['booking_code']];
                if ($lookupMode === 'monthly' && $tripMonth && $tripYear) {
                    $viewQuery['trip_month'] = $tripMonth;
                    $viewQuery['trip_year'] = $tripYear;
                } elseif (!empty($checkinDate)) {
                    $viewQuery['checkin_date'] = $checkinDate;
                }
              echo <<<'HTML'
              <tr>
                <td><strong style="color: var(--primary-color);">
HTML;
echo e($b['booking_code']); echo <<<'HTML'
</strong></td>
                <td>
HTML;
echo e($b['booked_room_name'] ?? 'Phòng Nghỉ 5 Sao'); echo <<<'HTML'
</td>
                <td>
HTML;
echo format_date($b['check_in']); echo ' &rarr; ';
echo format_date($b['check_out']); echo <<<'HTML'
</td>
                <td>
HTML;
echo $n; echo <<<'HTML'
 Đêm</td>
                <td><strong>
HTML;
echo format_currency($b['total_amount']); echo <<<'HTML'
</strong></td>
                <td><span class="badge-status 
HTML;
echo e($stRow['class']); echo '">';
echo e($stRow['label']); echo <<<'HTML'
</span></td>
                <td style="display: flex; gap: 6px; flex-wrap: wrap;">
                  <a href="check-booking.php?
HTML;
echo e(http_build_query($viewQuery)); echo <<<'HTML'
" class="btn btn-gold" style="padding: 6px 12px; font-size: 12px;">Xem Voucher</a>
                  <a href="booking-success.php?code=
HTML;
echo urlencode($b['booking_code']); echo <<<'HTML'
" class="btn btn-outline" style="padding: 6px 10px; font-size: 12px;" target="_blank" rel="noopener noreferrer">In Chi Tiết</a>
                  
HTML;
if ($canCancelRow): echo <<<'HTML'
                    <button type="button"
                            class="btn btn-danger-outline"
                            style="padding: 6px 10px; font-size: 12px;"
                            data-cancel-code="
HTML;
echo e($b['booking_code']); echo <<<'HTML'
"
                            data-cancel-phone="
HTML;
echo e(empty($b['pii_redacted']) ? ($b['customer_phone'] ?? '') : ''); echo <<<'HTML'
"
                            onclick="openCancelBookingModal(this.dataset.cancelCode, this.dataset.cancelPhone)">
                      Hủy Đơn
                    </button>
                  
HTML;
endif; echo <<<'HTML'
                </td>
              </tr>
            
HTML;
endforeach; echo <<<'HTML'
          </tbody>
        </table>
      </div>

      <div class="checkin-guide-card">
        <div>
          <h4 style="font-size: 17px; color: var(--primary-color); margin-bottom: 6px;">Hướng Dẫn Thủ Tục Check-in Nhanh Chóng</h4>
          <p style="font-size: 13.5px; color: var(--gray-color); max-width: 750px; line-height: 1.6;">
            Khi đến khách sạn tại 123 Đường Trần Phú, Quận 1, quý khách chỉ cần xuất trình Căn cước công dân / Hộ chiếu cùng Mã đơn đặt phòng <strong>
HTML;
echo e($primaryBooking['booking_code']); echo <<<'HTML'
</strong> tại quầy lễ tân tầng 1 để nhận phòng trong vòng 3 phút.
          </p>
        </div>
        <div style="flex-shrink: 0;">
          <a href="tel:19006868" class="btn btn-gold" style="white-space: nowrap;">Hotline Quản Gia: 1900 6868</a>
        </div>
      </div>

    
HTML;
elseif ($identity !== '' && !$lookupError): echo <<<'HTML'
      <div style="background: #fdfcf9; padding: 54px 30px; text-align: center; border-radius: var(--radius-lg); border: 1px solid rgba(184, 150, 90, 0.28); margin-top: 20px; box-shadow: 0 12px 34px -14px rgba(13, 21, 32, 0.08);">
        <div style="margin-bottom: 14px; display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 16px; background: rgba(184, 150, 90, 0.10); border: 1px solid rgba(184, 150, 90, 0.30);">
HTML;
echo luxury_icon('search', 30); echo <<<'HTML'
</div>
        <h3 style="font-family: var(--font-serif); font-size: 24px; font-weight: 600; color: var(--primary-color); margin-bottom: 10px;">Không tìm thấy kỳ nghỉ nào phù hợp</h3>
        <p style="color: var(--gray-color); max-width: 550px; margin: 0 auto 20px auto; font-size: 14.5px; line-height: 1.65;">
          
HTML;
if ($hasDateOrMonthFilter && $unfilteredBookingsCount > 0): echo '            Không có đơn đặt phòng nào cho "<strong>';
echo e($identity); echo '</strong>" khớp với bộ lọc ngày/tháng đã chọn (hiện có <strong>';
echo $unfilteredBookingsCount; echo <<<'HTML'
</strong> đơn ở thời gian khác).
          
HTML;
else: echo '            Hệ thống không tìm thấy đơn đặt phòng nào gắn với thông tin "<strong>';
echo e($identity); echo <<<'HTML'
</strong>". Quý khách vui lòng kiểm tra lại số điện thoại, email hoặc mã đơn đã dùng khi đặt phòng.
          
HTML;
endif; echo <<<'HTML'
        </p>
        
HTML;
if ($hasDateOrMonthFilter && $unfilteredBookingsCount > 0): echo '          <a href="check-booking.php?guest_identity=';
echo urlencode($identity); echo <<<'HTML'
&amp;lookup_mode=all" class="btn btn-gold">Xem Tất Cả Kỳ Nghỉ Của Bạn</a>
        
HTML;
endif; echo <<<'HTML'
      </div>
    
HTML;
else: echo <<<'HTML'
      <div style="background: #fdfcf9; padding: 52px 30px; text-align: center; border-radius: var(--radius-lg); border: 1px dashed rgba(184, 150, 90, 0.40); margin-top: 25px;">
        <div style="margin-bottom: 14px; display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 16px; background: rgba(184, 150, 90, 0.10); border: 1px solid rgba(184, 150, 90, 0.30);">
HTML;
echo luxury_icon('clipboard', 28); echo <<<'HTML'
</div>
        <h3 style="font-family: var(--font-serif); font-size: 24px; font-weight: 600; color: var(--primary-color); margin-bottom: 8px;">Tra Cứu Thông Tin Kỳ Nghỉ &amp; Phiếu Đặt Phòng</h3>
        <p style="color: var(--gray-color); max-width: 560px; margin: 0 auto; font-size: 14.5px; line-height: 1.65;">
          Vui lòng nhập số điện thoại, email hoặc mã đặt phòng (ví dụ: GH2026-XXXX) vào ô tra cứu phía trên để xem chi tiết phiếu xác nhận đặt phòng và lịch trình nhận phòng của quý khách tại Grand Hotel.
        </p>
      </div>
    
HTML;
endif; echo <<<'HTML'

  </main>

  <!-- Modal xác nhận hủy đơn đặt phòng -->
  <div class="guest-cancel-modal-overlay" id="cancelBookingModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="cancelModalTitle" onclick="if (event.target === this) closeCancelBookingModal();">
    <div class="guest-cancel-modal-card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <h3 id="cancelModalTitle" style="display: flex; align-items: center; gap: 8px; font-size: 19px; color: var(--danger-color); margin: 0;">
HTML;
echo luxury_icon('alert', 20, '#dc2626'); echo <<<'HTML'
 Xác Nhận Hủy Đơn Đặt Phòng</h3>
        <button type="button" onclick="closeCancelBookingModal()" aria-label="Đóng" style="background: none; border: none; font-size: 24px; color: var(--gray-color); cursor: pointer; line-height: 1;">&times;</button>
      </div>
      <p style="font-size: 14px; color: #475569; line-height: 1.6; margin-bottom: 16px;">
        Bạn đang yêu cầu hủy đơn đặt phòng <strong id="cancel-modal-code" style="color: var(--primary-color);"></strong>.
        Nếu đơn đã thanh toán cọc, trạng thái sẽ được chuyển sang hoàn tiền theo chính sách khách sạn.
      </p>
      <form id="cancelBookingForm" onsubmit="submitCancelBooking(event)">
        <input type="hidden" id="cancel-booking-code-input" value="">
        <div class="form-field-group" style="margin-bottom: 14px;">
          <label for="cancel-phone-input">Nhập số điện thoại đặt phòng để xác minh <span class="req">*</span></label>
          <input type="tel" id="cancel-phone-input" required placeholder="0901234567">
        </div>
        <div id="cancel-modal-error" style="display: none; background: #fee2e2; color: #991b1b; padding: 9px 12px; border-radius: 6px; font-size: 13px; margin-bottom: 14px;"></div>
        <div style="display: flex; gap: 10px; justify-content: flex-end;">
          <button type="button" class="btn btn-outline" onclick="closeCancelBookingModal()">Giữ Lại Đơn</button>
          <button type="submit" id="cancel-confirm-submit-btn" class="btn db-loading-btn" data-db-done-text="Đã Hủy" style="background: #dc2626; color: #fff;">Xác Nhận Hủy Đơn</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function toggleGuestLookup() {
      var isMonthly = document.getElementById('mode-monthly') && document.getElementById('mode-monthly').checked;
      var isAll = document.getElementById('mode-all') && document.getElementById('mode-all').checked;
      var dateField = document.getElementById('guest-field-date');
      var dateInput = document.getElementById('search-date');
      var monthField = document.getElementById('guest-field-month');
      var yearField = document.getElementById('guest-field-year');
      var modeInput = document.getElementById('form-lookup-mode');
      var inlineErr = document.getElementById('lookup-inline-error');
      if (inlineErr) inlineErr.style.display = 'none';
      if (isMonthly) {
        dateField.style.display = 'none';
        if (dateInput) dateInput.required = false;
        monthField.style.display = 'block';
        yearField.style.display = 'block';
        modeInput.value = 'monthly';
      } else if (isAll) {
        dateField.style.display = 'none';
        if (dateInput) dateInput.required = false;
        monthField.style.display = 'none';
        yearField.style.display = 'none';
        modeInput.value = 'all';
      } else {
        dateField.style.display = 'block';
        if (dateInput) dateInput.required = true;
        monthField.style.display = 'none';
        yearField.style.display = 'none';
        modeInput.value = 'daily';
      }
    }

    (function initLookupValidation() {
      var form = document.getElementById('check-booking-form');
      var idInput = document.getElementById('guest-identity');
      var dateInput = document.getElementById('search-date');
      var errBox = document.getElementById('lookup-inline-error');
      var errText = document.getElementById('lookup-inline-error-text');
      if (!form) return;

      function showLookupError(msg, targetEl) {
        if (errText) errText.textContent = msg;
        if (errBox) errBox.style.display = 'flex';
        if (targetEl) {
          targetEl.classList.add('field-error-shake', 'field-invalid-highlight');
          setTimeout(function() { targetEl.classList.remove('field-error-shake'); }, 500);
          targetEl.focus();
        }
        if (window.showGrandToast) {
          window.showGrandToast(msg, 'error');
        }
      }

      if (idInput) idInput.addEventListener('input', function() { idInput.classList.remove('field-invalid-highlight'); if (errBox) errBox.style.display = 'none'; });
      if (dateInput) dateInput.addEventListener('change', function() { dateInput.classList.remove('field-invalid-highlight'); if (errBox) errBox.style.display = 'none'; });

      form.addEventListener('submit', function(e) {
        var isDaily = !(document.getElementById('mode-monthly') && document.getElementById('mode-monthly').checked)
          && !(document.getElementById('mode-all') && document.getElementById('mode-all').checked);
        if (idInput && !idInput.value.trim()) {
          e.preventDefault();
          showLookupError('Vui lòng nhập Số điện thoại, Email hoặc Mã đơn đặt phòng.', idInput);
          return;
        }
        if (isDaily && dateInput && !dateInput.value.trim()) {
          e.preventDefault();
          showLookupError('Vui lòng chọn Ngày Nhận Phòng (Check-in) để tra cứu theo ngày.', dateInput);
          return;
        }
      });
    })();

    function openCancelBookingModal(code, defaultPhone) {
      var modal = document.getElementById('cancelBookingModal');
      var codeText = document.getElementById('cancel-modal-code');
      var codeInput = document.getElementById('cancel-booking-code-input');
      var phoneInput = document.getElementById('cancel-phone-input');
      var errBox = document.getElementById('cancel-modal-error');
      var submitBtn = document.getElementById('cancel-confirm-submit-btn');
      if (!modal) return;
      codeText.textContent = code;
      codeInput.value = code;
      phoneInput.value = defaultPhone || '';
      errBox.style.display = 'none';
      errBox.textContent = '';
      if (submitBtn) {
        submitBtn.disabled = false;
        if (typeof submitBtn._dbLoadingReset === 'function') submitBtn._dbLoadingReset();
      }
      modal.classList.add('is-open');
      modal.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
      setTimeout(function() { phoneInput.focus(); }, 50);
    }

    function closeCancelBookingModal() {
      var modal = document.getElementById('cancelBookingModal');
      if (!modal) return;
      modal.classList.remove('is-open');
      modal.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
    }

    function submitCancelBooking(e) {
      e.preventDefault();
      var code = document.getElementById('cancel-booking-code-input').value.trim();
      var phone = document.getElementById('cancel-phone-input').value.trim();
      var errBox = document.getElementById('cancel-modal-error');
      var submitBtn = document.getElementById('cancel-confirm-submit-btn');

      if (!code || !phone) {
        errBox.textContent = 'Vui lòng nhập đầy đủ số điện thoại xác minh.';
        errBox.style.display = 'block';
        return;
      }

      errBox.style.display = 'none';
      submitBtn.disabled = true;
      if (typeof submitBtn._dbLoadingStart === 'function') submitBtn._dbLoadingStart();

      window.postGrandJSON('api/cancel.php', { booking_code: code, phone: phone })
        .then(function(res) {
          if (res && res.success) {
            if (typeof submitBtn._dbLoadingDone === 'function') submitBtn._dbLoadingDone('Đã Hủy');
            if (window.showGrandToast) {
              window.showGrandToast(res.message || 'Đã hủy đơn đặt phòng thành công!', 'success');
            }
            setTimeout(function() {
              closeCancelBookingModal();
              window.location.reload();
            }, 900);
          } else {
            errBox.textContent = (res && res.message) ? res.message : 'Không thể hủy đơn lúc này.';
            errBox.style.display = 'block';
            submitBtn.disabled = false;
            if (typeof submitBtn._dbLoadingReset === 'function') submitBtn._dbLoadingReset();
          }
        })
        .catch(function() {
          errBox.textContent = 'Lỗi kết nối máy chủ. Vui lòng thử lại.';
          errBox.style.display = 'block';
          submitBtn.disabled = false;
          if (typeof submitBtn._dbLoadingReset === 'function') submitBtn._dbLoadingReset();
        });
    }

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        var modal = document.getElementById('cancelBookingModal');
        if (modal && modal.classList.contains('is-open')) {
          closeCancelBookingModal();
        }
      }
    });
  </script>


HTML;
require_once __DIR__ . '/includes/footer.php'; 
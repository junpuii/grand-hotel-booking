<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/functions.php';

$code = request_string($_GET, 'code');
$rateLimited = false;
$booking = null;
$isAuthorized = false;

if ($code !== '') {
    if (!check_rate_limit('booking_success', 30, 60)) {
        http_response_code(429);
        $rateLimited = true;
    } else {
        $booking = get_booking_by_code($code);
        if (!$booking) {
            http_response_code(404);
        } else {
            $curUser = current_user();
            $curUserId = $curUser ? (int)($curUser['id'] ?? 0) : 0;
            $isStaffUser = is_staff();
            $isOwner = $curUserId > 0 && isset($booking['user_id']) && (int)$booking['user_id'] === $curUserId;
            $isRecent = is_recent_booking_code((string)$booking['booking_code']);
            $isAuthorized = $isStaffUser || $isOwner || $isRecent;
            $booking = redact_booking_pii($booking, $isAuthorized);
        }
    }
}
$isRedacted = $booking && !empty($booking['pii_redacted']);

$pmLabel = $booking ? get_payment_method_label($booking['payment_method'] ?? 'banking') : '';
$payStatus = $booking['payment_status'] ?? 'pending';
$isPaid = $booking ? in_array($payStatus, ['paid', 'confirmed'], true) : false;
$bookingStatus = $booking ? (string)($booking['status'] ?? 'pending') : '';
$isCancelled = ($bookingStatus === 'cancelled');
$isCompleted = ($bookingStatus === 'completed');

$bookingStatusMeta = [
    'pending'   => ['label' => 'Chờ Xác Nhận Cọc', 'class' => 'badge-pending'],
    'confirmed' => ['label' => 'Đã Xác Nhận Đặt Cọc', 'class' => 'badge-confirmed'],
    'checkedin' => ['label' => 'Đang Lưu Trú (Check-in)', 'class' => 'badge-checkedin'],
    'completed' => ['label' => 'Đã Hoàn Thành', 'class' => 'badge-completed'],
    'cancelled' => ['label' => 'Đã Hủy', 'class' => 'badge-cancelled'],
];
$stMeta = $bookingStatusMeta[$bookingStatus] ?? ['label' => 'Đang xử lý', 'class' => 'badge-pending'];

$nights = ($booking && !empty($booking['check_in']) && !empty($booking['check_out']))
    ? calculate_stay_nights((string)$booking['check_in'], (string)$booking['check_out'])
    : 1;

$activeNav = '';
if (!$booking) {
    $pageTitle = 'Thông Tin Đặt Phòng - Grand Hotel';
} elseif ($isCancelled) {
    $pageTitle = 'Đơn Đặt Phòng Đã Hủy - Grand Hotel';
} elseif ($isCompleted) {
    $pageTitle = 'Hóa Đơn Kỳ Nghỉ Đã Hoàn Tất - Grand Hotel';
} else {
    $pageTitle = 'Đặt Phòng Thành Công - Grand Hotel';
}
$customCss = 'assets/css/style-booking.css';

require_once __DIR__ . '/includes/header.php';
echo <<<'HTML'

  <main class="container">
    
HTML;
if ($booking): echo '      <div class="success-container-box';
echo $isCancelled ? ' booking-cancelled-box' : ''; echo <<<'HTML'
"
           
HTML;
if (!$isCancelled): echo '             data-qr-code="';
echo e($booking['booking_code']); echo <<<'HTML'
"
             data-qr-guest="
HTML;
echo e($isRedacted ? 'Khách lưu trú' : ($booking['customer_name'] ?? '')); echo <<<'HTML'
"
             data-qr-room="
HTML;
echo e($booking['room_name'] ?? 'Phòng Nghỉ'); echo <<<'HTML'
"
             data-qr-dates="
HTML;
echo e(format_date($booking['check_in']) . ' - ' . format_date($booking['check_out'])); echo <<<'HTML'
"
             data-qr-nights="
HTML;
echo (int)$nights; echo <<<'HTML'
 đêm"
             data-qr-status="
HTML;
echo e($stMeta['label'] ?? 'Chờ Xác Nhận'); echo <<<'HTML'
"
           
HTML;
endif; echo <<<'HTML'
>
        
HTML;
if ($isCancelled): echo <<<'HTML'
          <div class="cancelled-badge-icon" aria-hidden="true">✕</div>
          <h1 style="font-size: 28px; color: var(--danger-color); margin-bottom: 8px;">ĐƠN ĐẶT PHÒNG ĐÃ BỊ HỦY</h1>
          <p style="color: var(--gray-color); font-size: 15px;">
            Đơn đặt phòng này đã được hủy trong hệ thống Grand Hotel (email đăng ký: <strong>
HTML;
echo e($booking['customer_email']); echo <<<'HTML'
</strong>). Quý khách có thể đặt phòng mới bất cứ lúc nào.
          </p>
        
HTML;
elseif ($isCompleted): echo <<<'HTML'
          <div class="success-badge-icon" data-celebrate="false">✓</div>
          <h1 style="font-size: 28px; color: var(--primary-color); margin-bottom: 8px;">KỲ NGHỈ ĐÃ HOÀN TẤT</h1>
          <p style="color: var(--gray-color); font-size: 15px;">
            Cảm ơn quý khách đã lưu trú tại Grand Hotel. Dưới đây là phiếu xác nhận lưu trú được lưu trữ trong hệ thống cho email <strong>
HTML;
echo e($booking['customer_email']); echo <<<'HTML'
</strong>.
          </p>
        
HTML;
else: echo <<<'HTML'
          <div class="success-badge-icon" data-celebrate="true">✓</div>
          <h1 style="font-size: 28px; color: var(--primary-color); margin-bottom: 8px;">ĐẶT PHÒNG THÀNH CÔNG!</h1>
          <p style="color: var(--gray-color); font-size: 15px;">
            Cảm ơn quý khách đã tin tưởng lựa chọn dịch vụ của Grand Hotel. Thông tin đặt phòng đã được ghi nhận trong hệ thống với email <strong>
HTML;
echo e($booking['customer_email']); echo <<<'HTML'
</strong>. Quý khách vui lòng lưu lại mã đặt phòng hoặc in phiếu xác nhận dưới đây để làm thủ tục check-in.
          </p>
        
HTML;
endif; echo <<<'HTML'

        <div>
          <span style="font-size: 13px; color: var(--gray-color); text-transform: uppercase; letter-spacing: 1px; display: block; margin-top: 15px;">Mã Đặt Phòng Của Bạn (Booking Code)</span>
          <button type="button" class="booking-code-pill db-copy-btn db-copy-btn-pill" data-copy="
HTML;
echo e($booking['booking_code']); echo <<<'HTML'
" title="Nhấn để sao chép mã đặt phòng">
            <span class="db-copy-code">
HTML;
echo e($booking['booking_code']); echo <<<'HTML'
</span>
            <span class="db-copy-icon" aria-hidden="true">
HTML;
echo luxury_icon('copy', 15, 'currentColor'); echo <<<'HTML'
</span>
          </button>
        </div>

        
HTML;
if (!$isCancelled): echo <<<'HTML'
          <div class="db-steps-widget" data-db-steps="Chọn Phòng|Thông Tin|Thanh Toán|Hoàn Tất" data-db-step-active="3" style="margin: 22px auto 4px;"></div>
        
HTML;
endif; echo <<<'HTML'

        <table class="success-info-table">
          <tbody>
            <tr>
              <td>Trạng thái đơn đặt phòng:</td>
              <td><span class="badge-status 
HTML;
echo e($stMeta['class']); echo '">';
echo e($stMeta['label']); echo <<<'HTML'
</span></td>
            </tr>
            <tr>
              <td>Họ và tên khách hàng:</td>
              <td><strong>
HTML;
echo e($booking['customer_name']); echo <<<'HTML'
</strong></td>
            </tr>
            <tr>
              <td>Số điện thoại liên hệ:</td>
              <td><strong>
HTML;
echo e($booking['customer_phone']); echo <<<'HTML'
</strong></td>
            </tr>
            <tr>
              <td>Phòng đã đặt:</td>
              <td><strong>
HTML;
echo e($booking['room_name'] ?? 'Deluxe Double City View'); echo <<<'HTML'
</strong></td>
            </tr>
            <tr>
              <td>Thời gian lưu trú:</td>
              <td><strong>
HTML;
echo format_date($booking['check_in']); echo ' ➔ ';
echo format_date($booking['check_out']); echo ' (';
echo $nights; echo <<<'HTML'
 Đêm)</strong></td>
            </tr>
            <tr>
              <td>Số lượng khách:</td>
              <td><strong>
HTML;
echo (int)($booking['adults'] ?? 2); echo ' Người lớn';
echo !empty($booking['children']) ? " + {$booking['children']} Trẻ em" : ''; echo <<<'HTML'
</strong></td>
            </tr>
            <tr>
              <td>Phương thức thanh toán:</td>
              <td><strong>
HTML;
echo e($pmLabel); echo <<<'HTML'
</strong></td>
            </tr>
            <tr>
              <td>Trạng thái thanh toán:</td>
              <td>
                
HTML;
if ($isPaid): echo <<<'HTML'
                  <span class="badge-status badge-confirmed">Đã thanh toán / Xác nhận cọc</span>
                
HTML;
elseif ($payStatus === 'refunded'): echo <<<'HTML'
                  <span class="badge-status badge-checkedin">Đã hoàn tiền</span>
                
HTML;
elseif ($payStatus === 'failed' || $isCancelled): echo <<<'HTML'
                  <span class="badge-status badge-cancelled">Đã hủy / Không thanh toán</span>
                
HTML;
else: echo <<<'HTML'
                  <span class="badge-status badge-pending">Chờ xác nhận duyệt cọc</span>
                
HTML;
endif; echo <<<'HTML'
              </td>
            </tr>
            <tr>
              <td>Tổng giá trị thanh toán:</td>
              <td>
                
HTML;
if ($isRedacted): echo <<<'HTML'
                  <strong style="color: var(--gray-color); font-size: 14px;">Đã ẩn để bảo mật (vui lòng đăng nhập tài khoản đặt phòng để xem chi tiết)</strong>
                
HTML;
else: echo '                  <strong style="color: var(--secondary-color); font-size: 18px;">';
echo format_currency($booking['total_amount']); echo <<<'HTML'
</strong>
                
HTML;
endif; echo <<<'HTML'
              </td>
            </tr>
          </tbody>
        </table>

        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
          <button onclick="window.print()" class="btn btn-outline">
HTML;
echo luxury_icon('printer', 16); echo <<<'HTML'
 In Phiếu Xác Nhận</button>
          <a href="check-booking.php?guest_identity=
HTML;
echo urlencode($isRedacted ? $booking['booking_code'] : $booking['customer_phone']); echo <<<'HTML'
&amp;lookup_mode=all" class="btn btn-gold">Tra Cứu Tình Trạng Đơn</a>
          
HTML;
if ($isCancelled): echo <<<'HTML'
            <a href="rooms.php" class="btn btn-primary">Đặt Phòng Mới</a>
          
HTML;
else: echo <<<'HTML'
            <a href="index.php" class="btn btn-primary">Quay Lại Trang Chủ</a>
          
HTML;
endif; echo <<<'HTML'
        </div>
      </div>
    
HTML;
else: echo <<<'HTML'
      <div class="success-container-box" style="text-align: center; padding: 60px 30px;">
        <div style="margin-bottom: 16px; display: inline-flex; align-items: center; justify-content: center; width: 68px; height: 68px; border-radius: 16px; background: rgba(217, 119, 6, 0.08); border: 1px solid rgba(217, 119, 6, 0.25);">
HTML;
echo luxury_icon('alert', 32, '#d97706'); echo <<<'HTML'
</div>
        <h1 style="font-size: 24px; color: #dc2626; margin-bottom: 12px;">
HTML;
echo $rateLimited ? 'QUÁ GIỚI HẠN TRUY CẬP' : 'KHÔNG TÌM THẤY ĐƠN ĐẶT PHÒNG'; echo <<<'HTML'
</h1>
        <p style="color: var(--gray-color); font-size: 15px; max-width: 600px; margin: 0 auto 30px auto; line-height: 1.6;">
          
HTML;
if ($rateLimited): echo <<<'HTML'
            Quý khách đã tra cứu mã đơn quá nhiều lần trong thời gian ngắn. Vui lòng thử lại sau ít phút.
          
HTML;
else: echo <<<'HTML'
            Không tìm thấy thông tin đơn đặt phòng hoặc mã đơn không hợp lệ. Quý khách vui lòng kiểm tra lại mã đơn hoặc sử dụng tính năng tra cứu đơn đặt phòng.
          
HTML;
endif; echo <<<'HTML'
        </p>
        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
          <a href="check-booking.php" class="btn btn-gold">Tra Cứu Kỳ Nghỉ & Đơn Hàng</a>
          <a href="index.php" class="btn btn-primary">Quay Về Trang Chủ</a>
        </div>
      </div>
    
HTML;
endif; echo <<<'HTML'
  </main>


HTML;
require_once __DIR__ . '/includes/footer.php'; 
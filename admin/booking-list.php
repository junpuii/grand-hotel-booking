<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (!is_admin()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['booking_id'])) {
    $returnParams = [];
    $retSearch = request_string($_POST, 'return_search');
    $retStatus = request_string($_POST, 'return_status');
    if ($retSearch !== '') {
        $returnParams['search'] = $retSearch;
    }
    if ($retStatus !== '') {
        $returnParams['status'] = $retStatus;
    }
    $redirectTarget = admin_url('booking-list', $returnParams);

    if (!verify_csrf_token()) {
        set_flash('error', 'Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
        redirect($redirectTarget);
    }
    $bId = (int)request_string($_POST, 'booking_id', '0');
    $act = request_string($_POST, 'action');

    if ($act === 'delete') {
        if (!is_super_admin()) {
            set_flash('error', 'Chỉ Quản trị viên (Admin) mới có quyền xóa vĩnh viễn đơn đặt phòng.');
            redirect($redirectTarget);
        }
        $deleteErr = null;
        if (admin_delete_booking($bId, $deleteErr)) {
            set_flash('success', 'Đã xóa đơn đặt phòng khỏi cơ sở dữ liệu!');
        } else {
            set_flash('error', $deleteErr ?: 'Không thể xóa đơn đặt phòng hoặc đơn không tồn tại.');
        }
    } elseif (in_array($act, ['pending', 'confirmed', 'checkedin', 'completed', 'cancelled'], true)) {
        if (admin_update_booking_status($bId, $act)) {
            $statusLabels = [
                'confirmed' => 'Đã xác nhận',
                'checkedin' => 'Đang lưu trú (Check-in)',
                'completed' => 'Đã hoàn thành (Check-out)',
                'cancelled' => 'Đã hủy',
                'pending'   => 'Chờ xác nhận',
            ];
            $stLabel = $statusLabels[$act] ?? $act;
            set_flash('success', "Đã cập nhật trạng thái đơn sang '{$stLabel}' thành công!");
        } else {
            set_flash('error', 'Không thể cập nhật trạng thái đơn đặt phòng (đơn không tồn tại, chuyển trạng thái không hợp lệ hoặc quỹ phòng đã đầy).');
        }
    }
    redirect($redirectTarget);
}

$search = request_string($_GET, 'search');
$statusFilter = request_string($_GET, 'status');

$bookings = admin_get_all_bookings($search, $statusFilter);

$adminActive = 'booking-list';
$adminTitle = 'Danh Sách & Xử Lý Đơn Đặt Phòng';
echo <<<'HTML'
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản Lý Đơn Đặt Phòng - Grand Hotel Admin</title>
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

        
HTML;
if (has_flash('success')): echo <<<'HTML'
          <div class="admin-flash-banner">
            
HTML;
echo luxury_icon('check', 16, '#15803d'); echo '            <span>';
echo e(get_flash('success')); echo <<<'HTML'
</span>
          </div>
        
HTML;
endif; echo <<<'HTML'

        
HTML;
if (has_flash('error')): echo <<<'HTML'
          <div class="admin-flash-banner admin-flash-error">
            
HTML;
echo luxury_icon('alert', 16, '#dc2626'); echo '            <span>';
echo e(get_flash('error')); echo <<<'HTML'
</span>
          </div>
        
HTML;
endif; echo <<<'HTML'

        <div class="admin-card-box">
          <div class="admin-card-header">
            <div>
              <h2 style="font-size: 18px; color: var(--primary-color);">Tất Cả Đơn Đặt Phòng (
HTML;
echo count($bookings); echo <<<'HTML'
 đơn)</h2>
              <p style="font-size: 13px; color: var(--gray-color);">Theo dõi tiến trình nhận phòng, trả phòng và xác nhận đặt cọc của khách hàng</p>
            </div>

            <form method="GET" action="booking-list.php" id="bookingFilterForm" class="admin-booking-filter-form">
              <input type="text" name="search" value="
HTML;
echo e($search); echo <<<'HTML'
" placeholder="Tìm theo tên, mã đơn hoặc SĐT...">
              <select name="status" id="bookingStatusSelect" onchange="this.form.submit()">
                <option value="">Tất cả trạng thái</option>
                <option value="pending" 
HTML;
echo ($statusFilter === 'pending') ? 'selected' : ''; echo <<<'HTML'
>Chờ duyệt</option>
                <option value="confirmed" 
HTML;
echo ($statusFilter === 'confirmed') ? 'selected' : ''; echo <<<'HTML'
>Đã xác nhận</option>
                <option value="checkedin" 
HTML;
echo ($statusFilter === 'checkedin') ? 'selected' : ''; echo <<<'HTML'
>Đang ở</option>
                <option value="completed" 
HTML;
echo ($statusFilter === 'completed') ? 'selected' : ''; echo <<<'HTML'
>Hoàn thành</option>
                <option value="cancelled" 
HTML;
echo ($statusFilter === 'cancelled') ? 'selected' : ''; echo <<<'HTML'
>Đã hủy</option>
              </select>
              <button type="submit" class="btn btn-sm btn-gold">Lọc</button>
              
HTML;
if (!empty($search) || !empty($statusFilter)): echo <<<'HTML'
                <a href="booking-list.php" class="btn btn-sm btn-outline">Bỏ lọc</a>
              
HTML;
endif; echo <<<'HTML'
            </form>
          </div>

          <div class="db-seg-bar-wrap" style="margin-bottom: 18px;">
            <div class="db-seg-control" id="bookingStatusSeg" role="tablist" aria-label="Lọc nhanh trạng thái đơn">
              <span class="db-seg-pill" aria-hidden="true"></span>
              
HTML;
                $segTabs = [
                    ''          => 'Tất cả',
                    'pending'   => 'Chờ duyệt',
                    'confirmed' => 'Đã xác nhận',
                    'checkedin' => 'Đang ở',
                    'completed' => 'Hoàn thành',
                ];
                foreach ($segTabs as $val => $lbl):
                  $isActiveSeg = ($statusFilter === $val);
              echo '                <button type="button" class="db-seg-btn ';
echo $isActiveSeg ? 'is-active' : ''; echo '" data-status-val="';
echo e($val); echo '" role="tab" aria-selected="';
echo $isActiveSeg ? 'true' : 'false'; echo <<<'HTML'
">
                  
HTML;
echo e($lbl); echo <<<'HTML'
                </button>
              
HTML;
endforeach; echo <<<'HTML'
            </div>
          </div>

          <div class="admin-table-container">
            <table class="admin-table admin-booking-table">
              <thead>
                <tr>
                  <th>Mã Booking</th>
                  <th>Thông Tin Khách Hàng</th>
                  <th>Phòng Đặt</th>
                  <th>Nhận - Trả Phòng</th>
                  <th>Tổng Tiền</th>
                  <th>Thanh Toán</th>
                  <th>Trạng Thái</th>
                  <th>Xử Lý Nghiệp Vụ</th>
                </tr>
              </thead>
              <tbody>
                
HTML;
if (!empty($bookings)): echo '                  ';
foreach ($bookings as $b): echo '                    ';
                      $statusBadge = [
                          'pending'   => ['label' => 'Chờ Duyệt Cọc', 'class' => 'badge-status badge-pending'],
                          'confirmed' => ['label' => 'Đã Xác Nhận', 'class' => 'badge-status badge-confirmed'],
                          'checkedin' => ['label' => 'Đang Lưu Trú', 'class' => 'badge-status badge-checkedin'],
                          'completed' => ['label' => 'Đã Hoàn Thành', 'class' => 'badge-status badge-completed'],
                          'cancelled' => ['label' => 'Đã Hủy', 'class' => 'badge-status badge-cancelled'],
                      ];
                      $st = $statusBadge[$b['status'] ?? 'pending'] ?? ['label' => (string)($b['status'] ?? 'pending'), 'class' => 'badge-status badge-pending'];

                      $nights = (!empty($b['check_in']) && !empty($b['check_out']))
                          ? calculate_stay_nights((string)$b['check_in'], (string)$b['check_out'])
                          : 1;
                      $adultsCount = (int)($b['adults'] ?? 2);
                      $childrenCount = (int)($b['children'] ?? 0);
                      $guestSummary = $adultsCount . ' Người lớn' . ($childrenCount > 0 ? " + {$childrenCount} Trẻ em" : '');
                    echo <<<'HTML'
                    <tr>
                      <td data-label="Mã Booking" class="cell-nowrap">
                        <button type="button" class="db-copy-btn" data-copy="
HTML;
echo e($b['booking_code']); echo <<<'HTML'
" title="Sao chép mã booking">
                          <span class="db-copy-code">
HTML;
echo e($b['booking_code']); echo <<<'HTML'
</span>
                          <span class="db-copy-icon" aria-hidden="true">
HTML;
echo luxury_icon('copy', 13, 'currentColor'); echo <<<'HTML'
</span>
                        </button>
                      </td>
                      <td data-label="Khách Hàng">
                        <div class="booking-cell-value">
                          <strong>
HTML;
echo e($b['customer_name']); echo <<<'HTML'
</strong>
                          <div class="admin-contact-sub">
HTML;
echo luxury_icon('phone', 12, '#64748b'); echo ' <span>';
echo e($b['customer_phone']); echo <<<'HTML'
</span></div>
                          <div class="admin-contact-sub">
HTML;
echo luxury_icon('mail', 12, '#64748b'); echo ' <span>';
echo e($b['customer_email']); echo <<<'HTML'
</span></div>
                        </div>
                      </td>
                      <td data-label="Phòng Đặt">
HTML;
echo e($b['room_name'] ?? 'Phòng Khách Sạn'); echo <<<'HTML'
</td>
                      <td data-label="Nhận - Trả">
                        <div class="booking-cell-value">
                          <span class="booking-date-range"><span>
HTML;
echo e(format_date($b['check_in'])); echo ' &rarr;</span> <span>';
echo e(format_date($b['check_out'])); echo <<<'HTML'
</span></span>
                          <div class="booking-date-meta">(
HTML;
echo $nights; echo ' Đêm &middot; ';
echo e($guestSummary); echo <<<'HTML'
)</div>
                        </div>
                      </td>
                      <td data-label="Tổng Tiền" class="cell-nowrap"><strong style="color: var(--primary-color);">
HTML;
echo format_currency($b['total_amount']); echo <<<'HTML'
</strong></td>
                      <td data-label="Thanh Toán">
                        
HTML;
                          $payStatus = (string)($b['payment_status'] ?? 'pending');
                          $payBadge = match ($payStatus) {
                              'paid', 'confirmed' => ['label' => 'Đã thanh toán', 'class' => 'badge-confirmed'],
                              'refunded'          => ['label' => 'Đã hoàn tiền', 'class' => 'badge-checkedin'],
                              'failed'            => ['label' => 'Thất bại / Hủy', 'class' => 'badge-cancelled'],
                              default             => ['label' => 'Chờ thanh toán', 'class' => 'badge-pending'],
                          };
                        echo <<<'HTML'
                        <div class="booking-cell-value">
                          <div>
HTML;
echo e(get_payment_method_label($b['payment_method'] ?? 'banking')); echo <<<'HTML'
</div>
                          <div style="margin-top: 4px;"><span class="badge-status 
HTML;
echo e($payBadge['class']); echo '" style="font-size: 11px; padding: 3px 8px;">';
echo e($payBadge['label']); echo <<<'HTML'
</span></div>
                        </div>
                      </td>
                      <td data-label="Trạng Thái" class="cell-nowrap">
                        <span class="
HTML;
echo e($st['class']); echo <<<'HTML'
">
                          
HTML;
echo e($st['label']); echo <<<'HTML'
                        </span>
                      </td>
                      <td data-label="Xử Lý" class="cell-actions">
                        <div class="action-btns action-btns-wrap">
                          
HTML;
if ($b['status'] === 'pending'): echo <<<'HTML'
                            <form method="POST" action="booking-list.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo '                              <input type="hidden" name="return_search" value="';
echo e($search); echo <<<'HTML'
">
                              <input type="hidden" name="return_status" value="
HTML;
echo e($statusFilter); echo <<<'HTML'
">
                              <input type="hidden" name="action" value="confirmed">
                              <input type="hidden" name="booking_id" value="
HTML;
echo (int)$b['booking_id']; echo <<<'HTML'
">
                              <button type="submit" class="btn btn-sm btn-approve db-loading-btn" data-confirm="Xác nhận thanh toán và duyệt đơn 
HTML;
echo e($b['booking_code']); echo <<<'HTML'
?">Xác Nhận</button>
                            </form>
                            <form method="POST" action="booking-list.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo '                              <input type="hidden" name="return_search" value="';
echo e($search); echo <<<'HTML'
">
                              <input type="hidden" name="return_status" value="
HTML;
echo e($statusFilter); echo <<<'HTML'
">
                              <input type="hidden" name="action" value="checkedin">
                              <input type="hidden" name="booking_id" value="
HTML;
echo (int)$b['booking_id']; echo <<<'HTML'
">
                              <button type="submit" class="btn btn-sm btn-edit db-loading-btn" data-confirm="Xác nhận thủ tục nhận phòng (Check-in) cho khách hàng đơn 
HTML;
echo e($b['booking_code']); echo <<<'HTML'
?">Check-in</button>
                            </form>
                            <form method="POST" action="booking-list.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo '                              <input type="hidden" name="return_search" value="';
echo e($search); echo <<<'HTML'
">
                              <input type="hidden" name="return_status" value="
HTML;
echo e($statusFilter); echo <<<'HTML'
">
                              <input type="hidden" name="action" value="cancelled">
                              <input type="hidden" name="booking_id" value="
HTML;
echo (int)$b['booking_id']; echo <<<'HTML'
">
                              <button type="submit" class="btn btn-sm btn-delete db-loading-btn" data-confirm="Bạn có chắc chắn muốn hủy đơn 
HTML;
echo e($b['booking_code']); echo <<<'HTML'
?">Hủy</button>
                            </form>
                          
HTML;
elseif ($b['status'] === 'confirmed'): echo <<<'HTML'
                            <form method="POST" action="booking-list.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo '                              <input type="hidden" name="return_search" value="';
echo e($search); echo <<<'HTML'
">
                              <input type="hidden" name="return_status" value="
HTML;
echo e($statusFilter); echo <<<'HTML'
">
                              <input type="hidden" name="action" value="checkedin">
                              <input type="hidden" name="booking_id" value="
HTML;
echo (int)$b['booking_id']; echo <<<'HTML'
">
                              <button type="submit" class="btn btn-sm btn-edit db-loading-btn" data-confirm="Xác nhận thủ tục nhận phòng (Check-in) cho khách hàng đơn 
HTML;
echo e($b['booking_code']); echo <<<'HTML'
?">Check-in</button>
                            </form>
                            <form method="POST" action="booking-list.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo '                              <input type="hidden" name="return_search" value="';
echo e($search); echo <<<'HTML'
">
                              <input type="hidden" name="return_status" value="
HTML;
echo e($statusFilter); echo <<<'HTML'
">
                              <input type="hidden" name="action" value="cancelled">
                              <input type="hidden" name="booking_id" value="
HTML;
echo (int)$b['booking_id']; echo <<<'HTML'
">
                              <button type="submit" class="btn btn-sm btn-delete db-loading-btn" data-confirm="Bạn có chắc chắn muốn hủy đơn 
HTML;
echo e($b['booking_code']); echo <<<'HTML'
?">Hủy</button>
                            </form>
                          
HTML;
elseif ($b['status'] === 'checkedin'): echo <<<'HTML'
                            <form method="POST" action="booking-list.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo '                              <input type="hidden" name="return_search" value="';
echo e($search); echo <<<'HTML'
">
                              <input type="hidden" name="return_status" value="
HTML;
echo e($statusFilter); echo <<<'HTML'
">
                              <input type="hidden" name="action" value="completed">
                              <input type="hidden" name="booking_id" value="
HTML;
echo (int)$b['booking_id']; echo <<<'HTML'
">
                              <button type="submit" class="btn btn-sm btn-gold db-loading-btn" data-confirm="Hoàn tất thủ tục trả phòng (Check-out) cho khách hàng đơn 
HTML;
echo e($b['booking_code']); echo <<<'HTML'
?">Check-out</button>
                            </form>
                          
HTML;
else: echo '                            <a href="../booking-success.php?code=';
echo urlencode($b['booking_code']); echo <<<'HTML'
" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Xem Lại</a>
                            
HTML;
if (is_super_admin()): echo <<<'HTML'
                              <form method="POST" action="booking-list.php" style="display:inline;">
                                
HTML;
echo csrf_field(); echo '                                <input type="hidden" name="return_search" value="';
echo e($search); echo <<<'HTML'
">
                                <input type="hidden" name="return_status" value="
HTML;
echo e($statusFilter); echo <<<'HTML'
">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="booking_id" value="
HTML;
echo (int)$b['booking_id']; echo <<<'HTML'
">
                                <button type="submit" class="btn btn-sm btn-delete db-hold-btn" data-hold-ms="800" title="Nhấn giữ 0.8 giây để xóa">
                                  <span class="db-hold-fill" aria-hidden="true"></span>
                                  <span class="db-hold-label">Xóa</span>
                                </button>
                              </form>
                            
HTML;
endif; echo '                          ';
endif; echo <<<'HTML'
                        </div>
                      </td>
                    </tr>
                  
HTML;
endforeach; echo '                ';
else: echo <<<'HTML'
                  <tr>
                    <td colspan="8" style="text-align: center; color: var(--gray-color); padding: 30px;">Không tìm thấy đơn đặt phòng nào phù hợp điều kiện lọc.</td>
                  </tr>
                
HTML;
endif; echo <<<'HTML'
              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  </div>

  
HTML;
require_once __DIR__ . '/includes/footer.php'; echo <<<'HTML'


HTML;

<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (!is_admin()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token()) {
        set_flash('error', 'Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('dashboard.php');
    }
    $postAction = request_string($_POST, 'action');
    if ($postAction === 'approve') {
        $bookingId = (int)request_string($_POST, 'booking_id', '0');
        if ($bookingId > 0) {
            if (admin_update_booking_status($bookingId, 'confirmed')) {
                set_flash('success', 'Đã phê duyệt và xác nhận đơn đặt phòng thành công!');
            } else {
                set_flash('error', 'Không thể phê duyệt đơn đặt phòng này.');
            }
            redirect('dashboard.php');
        }
    } elseif ($postAction === 'contact_status') {
        $contactId = (int)request_string($_POST, 'contact_id', '0');
        $nextStatus = request_string($_POST, 'next_status');
        if ($contactId > 0 && admin_update_contact_status($contactId, $nextStatus)) {
            $lbl = match ($nextStatus) {
                'read'    => 'Đã Xem',
                'replied' => 'Đã Phản Hồi',
                default   => 'Chờ Phản Hồi',
            };
            set_flash('success', "Đã cập nhật trạng thái liên hệ #{$contactId} sang '{$lbl}'.");
        } else {
            set_flash('error', 'Không thể cập nhật trạng thái yêu cầu liên hệ.');
        }
        redirect('dashboard.php');
    }
}

$stats = admin_get_dashboard_stats();
$recentBookings = admin_get_recent_bookings(5);
$recentContacts = admin_get_recent_contacts(10);

$adminActive = 'dashboard';
$adminTitle = 'Bảng Điều Khiển & Chỉ Số Vận Hành';
echo <<<'HTML'
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bảng Điều Khiển Tổng Quan - Grand Hotel Admin</title>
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

        <section class="dashboard-kpi-grid">
          <a href="room-list.php" class="kpi-card" title="Xem danh sách phòng">
            <div>
              <div class="kpi-title">Phòng Còn Trống</div>
              <div class="kpi-value" id="kpiVacantVal">
HTML;
echo $stats['vacant_rooms']; echo ' / ';
echo $stats['total_rooms']; echo <<<'HTML'
</div>
              <div class="kpi-sub kpi-sub-success" id="kpiVacantSub">Tỷ lệ trống 
HTML;
echo $stats['vacant_rate']; echo <<<'HTML'
%</div>
            </div>
            <div class="kpi-icon">
HTML;
echo luxury_icon('bed', 22, '#b8965a'); echo <<<'HTML'
</div>
          </a>

          <a href="booking-list.php?status=pending" class="kpi-card" title="Xem đơn chờ duyệt">
            <div>
              <div class="kpi-title">Đơn Đặt Mới / Chờ Duyệt</div>
              <div class="kpi-value" id="kpiPendingVal">
HTML;
echo $stats['today_bookings']; echo <<<'HTML'
 Đơn</div>
              <div class="kpi-sub kpi-sub-info">Cần xử lý trong ngày</div>
            </div>
            <div class="kpi-icon">
HTML;
echo luxury_icon('inbox', 22, '#b8965a'); echo <<<'HTML'
</div>
          </a>

          <a href="booking-list.php?status=checkedin" class="kpi-card" title="Xem khách đang lưu trú">
            <div>
              <div class="kpi-title">Khách Đang Lưu Trú</div>
              <div class="kpi-value" id="kpiGuestsVal">
HTML;
echo $stats['active_guests']; echo <<<'HTML'
 Khách</div>
              <div class="kpi-sub" id="kpiGuestsSub">
HTML;
echo $stats['occupied_rooms']; echo <<<'HTML'
 phòng đang sử dụng</div>
            </div>
            <div class="kpi-icon">
HTML;
echo luxury_icon('users', 22, '#b8965a'); echo <<<'HTML'
</div>
          </a>

          <a href="booking-list.php?status=completed" class="kpi-card" title="Xem đơn đã hoàn thành">
            <div>
              <div class="kpi-title">Doanh Thu Tạm Tính</div>
              <div class="kpi-value" id="kpiRevenueVal">
HTML;
echo number_format($stats['total_revenue'] / 1000000, 1); echo <<<'HTML'
M</div>
              <div class="kpi-sub kpi-sub-success" id="kpiRevenueSub">Thực thu: 
HTML;
echo format_currency($stats['total_revenue']); echo <<<'HTML'
</div>
            </div>
            <div class="kpi-icon">
HTML;
echo luxury_icon('wallet', 22, '#b8965a'); echo <<<'HTML'
</div>
          </a>
        </section>

        
HTML;
          $todayOrders = (int)($stats['today_bookings'] ?? 0);
          $totalRevM = (int)round(((float)($stats['total_revenue'] ?? 0)) / 1000000);
          $vacantRateVal = round((float)($stats['vacant_rate'] ?? 0), 1);
          $occRate = round((float)($stats['occupancy_rate'] ?? max(0, 100 - $vacantRateVal)), 1);
          $rollerDigits = max(3, strlen((string)max(0, $todayOrders, $totalRevM)));
          $adminSwitchCfg = [
              'mode'     => 'admin_refresh',
              'digits'   => $rollerDigits,
              'defaultB' => true,
              'a' => [
                  'value'    => $todayOrders,
                  'unit'     => 'đơn hôm nay',
                  'bill'     => 'Đơn mới hôm nay cần lễ tân duyệt',
                  'badge'    => 'Trực tiếp',
                  'cta'      => 'Làm Mới Số Liệu',
                  'doneText' => 'Đã Đồng Bộ Số Liệu',
              ],
              'b' => [
                  'value'    => $totalRevM,
                  'unit'     => 'triệu VNĐ',
                  'bill'     => 'Doanh thu thực thu & đã xác nhận',
                  'badge'    => 'Lấp đầy ' . $occRate . '%',
                  'cta'      => 'Làm Mới Số Liệu',
                  'doneText' => 'Đã Đồng Bộ Số Liệu',
              ],
          ];
        echo <<<'HTML'
        <section class="db-admin-switch-row">
          <div class="admin-card-box" style="margin-bottom: 0; display: flex; flex-direction: column; justify-content: center;">
            <span style="font-size: 11px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #b8861d; margin-bottom: 6px;">EXECUTIVE SNAPSHOT</span>
            <h2 style="font-size: 20px; color: var(--primary-color); margin-bottom: 8px;">Tổng Quan Vận Hành Khách Sạn</h2>
            <p style="font-size: 13.5px; color: var(--gray-color); line-height: 1.65; margin-bottom: 14px;">
              Hệ thống hiện đang vận hành <strong id="snapTotalRooms">
HTML;
echo (int)($stats['operational_rooms'] ?? $stats['total_rooms']); echo ' phòng</strong><span id="snapMaintenanceNote">';
if (!empty($stats['maintenance_rooms'])): echo ' (';
echo (int)$stats['maintenance_rooms']; echo ' bảo trì)';
endif; echo '</span>, có <strong id="snapActiveGuests">';
echo (int)$stats['active_guests']; echo ' khách</strong> đang lưu trú và tỷ lệ phòng trống đạt <strong id="snapVacantRate">';
echo $vacantRateVal; echo <<<'HTML'
%</strong>. Sử dụng thẻ Plan Switch bên cạnh để chuyển nhanh giữa số đơn mới trong ngày và tổng doanh thu toàn hệ thống.
            </p>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
              <a href="booking-list.php" class="btn btn-primary btn-sm">Xử Lý Đơn Ngay &rarr;</a>
              <a href="room-list.php" class="btn btn-outline btn-sm">Quản Lý Quỹ Phòng</a>
            </div>
          </div>

          <div class="db-plan-card" data-plan-config="
HTML;
echo e(json_encode($adminSwitchCfg, JSON_UNESCAPED_UNICODE)); echo <<<'HTML'
">
            <div class="db-plan-seg" role="radiogroup" aria-label="Chế độ thống kê">
              <span class="db-plan-hl" aria-hidden="true"></span>
              <button type="button" role="radio" aria-checked="false" data-plan-opt="a">Hôm Nay</button>
              <button type="button" role="radio" aria-checked="true" data-plan-opt="b">Doanh Thu</button>
            </div>
            <div class="db-plan-body">
              <div class="db-plan-head">
                <span>Chỉ Số Nhanh</span>
                <span class="db-plan-save">Lấp đầy 
HTML;
echo $occRate; echo <<<'HTML'
%</span>
              </div>
              <div class="db-plan-price">
                <span class="db-plan-num" aria-hidden="true"></span>
                <span class="db-plan-per">triệu VNĐ</span>
              </div>
              <div class="db-plan-bill db-plan-roll-line" aria-live="polite"></div>
            </div>
            <ul class="db-plan-feats">
              <li id="snapFeatRooms"><span class="db-plan-ck"><svg viewBox="0 0 24 24"><path d="M6 12.5l4 4 8-9"/></svg></span><span>Phòng trống: 
HTML;
echo (int)$stats['vacant_rooms']; echo ' / ';
echo (int)$stats['total_rooms']; echo <<<'HTML'
 phòng</span></li>
              <li id="snapFeatGuests"><span class="db-plan-ck"><svg viewBox="0 0 24 24"><path d="M6 12.5l4 4 8-9"/></svg></span><span>Đang lưu trú: 
HTML;
echo (int)$stats['active_guests']; echo <<<'HTML'
 khách</span></li>
              <li class="is-extra" id="snapFeatRevenue"><span class="db-plan-ck is-green"><svg viewBox="0 0 24 24"><path d="M6 12.5l4 4 8-9"/></svg></span><span>Doanh thu: 
HTML;
echo format_currency($stats['total_revenue']); echo <<<'HTML'
</span></li>
            </ul>
            <button type="button" class="db-plan-cta"><span class="db-plan-cta-in"></span></button>
          </div>
        </section>

        <section class="admin-card-box">
          <div class="admin-card-header">
            <div>
              <h2 style="font-size: 18px; color: var(--primary-color);">Đơn Đặt Phòng Mới Nhất Chờ Xử Lý</h2>
              <p style="font-size: 13px; color: var(--gray-color);">Khách hàng vừa gửi đơn đặt phòng trực tuyến qua Website</p>
            </div>
            <a href="booking-list.php" class="btn btn-outline btn-sm">Xem Toàn Bộ Đơn &rarr;</a>
          </div>

          <div class="admin-table-container">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Mã Booking</th>
                  <th>Họ Tên Khách</th>
                  <th>Số Điện Thoại</th>
                  <th>Phòng Yêu Cầu</th>
                  <th>Ngày Nhận / Trả</th>
                  <th>Tổng Tiền</th>
                  <th>Trạng Thái</th>
                  <th>Thao Tác Nhanh</th>
                </tr>
              </thead>
              <tbody>
                
HTML;
if (!empty($recentBookings)): echo '                  ';
foreach ($recentBookings as $b): echo '                    ';
                      $statusBadge = [
                          'pending'   => ['label' => 'Chờ Duyệt Cọc', 'class' => 'badge-pending'],
                          'confirmed' => ['label' => 'Đã Xác Nhận', 'class' => 'badge-confirmed'],
                          'checkedin' => ['label' => 'Đang Ở', 'class' => 'badge-checkedin'],
                          'completed' => ['label' => 'Đã Hoàn Thành', 'class' => 'badge-completed'],
                          'cancelled' => ['label' => 'Đã Hủy', 'class' => 'badge-cancelled'],
                      ];
                      $st = $statusBadge[$b['status'] ?? 'pending'] ?? ['label' => (string)($b['status'] ?? 'pending'), 'class' => 'badge-pending'];
                      $nights = (!empty($b['check_in']) && !empty($b['check_out']))
                          ? calculate_stay_nights((string)$b['check_in'], (string)$b['check_out'])
                          : 1;
                    echo <<<'HTML'
                    <tr>
                      <td class="cell-nowrap">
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
                      <td>
HTML;
echo e($b['customer_name']); echo <<<'HTML'
</td>
                      <td class="cell-nowrap">
HTML;
echo e($b['customer_phone']); echo <<<'HTML'
</td>
                      <td>
HTML;
echo e($b['room_name'] ?? 'Phòng Khách Sạn'); echo <<<'HTML'
</td>
                      <td>
HTML;
echo e(format_date($b['check_in'])); echo ' - ';
echo e(format_date($b['check_out'])); echo ' <span class="text-muted">(';
echo $nights; echo <<<'HTML'
 đêm)</span></td>
                      <td class="cell-nowrap"><strong>
HTML;
echo format_currency($b['total_amount']); echo <<<'HTML'
</strong></td>
                      <td class="cell-nowrap"><span class="badge-status 
HTML;
echo e($st['class']); echo '">';
echo e($st['label']); echo <<<'HTML'
</span></td>
                      <td class="cell-actions">
                        <div class="action-btns">
                          
HTML;
if ($b['status'] === 'pending'): echo <<<'HTML'
                            <form method="POST" action="dashboard.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo <<<'HTML'
                              <input type="hidden" name="action" value="approve">
                              <input type="hidden" name="booking_id" value="
HTML;
echo (int)$b['booking_id']; echo <<<'HTML'
">
                              <button type="submit" class="btn btn-sm btn-approve db-loading-btn" data-confirm="Xác nhận phê duyệt và nhận tiền đặt cọc cho đơn 
HTML;
echo e($b['booking_code']); echo <<<'HTML'
?">Duyệt Đơn</button>
                            </form>
                          
HTML;
endif; echo '                          <a href="booking-list.php?search=';
echo urlencode($b['booking_code']); echo <<<'HTML'
" class="btn btn-sm btn-edit">Chi Tiết</a>
                        </div>
                      </td>
                    </tr>
                  
HTML;
endforeach; echo '                ';
else: echo <<<'HTML'
                  <tr>
                    <td colspan="8" style="text-align: center; color: var(--gray-color); padding: 24px;">Hiện chưa có đơn đặt phòng nào trong hệ thống.</td>
                  </tr>
                
HTML;
endif; echo <<<'HTML'
              </tbody>
            </table>
          </div>
        </section>

        <section class="admin-card-box" style="margin-top: 24px;">
          <div class="admin-card-header">
            <div>
              <h2 style="font-size: 18px; color: var(--primary-color);">Yêu Cầu Tư Vấn &amp; Hỗ Trợ Khách Hàng</h2>
              <p style="font-size: 13px; color: var(--gray-color);">Thông tin và email khách gửi qua biểu mẫu liên hệ trực tuyến trên Website</p>
            </div>
            <span class="badge-status badge-confirmed">
HTML;
echo count($recentContacts); echo <<<'HTML'
 Yêu Cầu Mới Nhất</span>
          </div>

          <div class="admin-table-container">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Mã ID</th>
                  <th>Họ Tên Khách</th>
                  <th>Liên Hệ</th>
                  <th>Chủ Đề</th>
                  <th>Nội Dung Yêu Cầu Tư Vấn</th>
                  <th>Thời Gian Gửi</th>
                  <th>Trạng Thái</th>
                  <th>Thao Tác</th>
                </tr>
              </thead>
              <tbody>
                
HTML;
if (!empty($recentContacts)): echo '                  ';
foreach ($recentContacts as $c): echo '                    ';
                      $cStatus = (string)($c['status'] ?? 'unread');
                      $cMeta = match ($cStatus) {
                          'replied' => ['label' => 'Đã Phản Hồi', 'class' => 'badge-confirmed'],
                          'read'    => ['label' => 'Đã Xem', 'class' => 'badge-checkedin'],
                          default   => ['label' => 'Chờ Phản Hồi', 'class' => 'badge-pending'],
                      };
                    echo <<<'HTML'
                    <tr>
                      <td><strong>#
HTML;
echo (int)$c['contact_id']; echo <<<'HTML'
</strong></td>
                      <td><strong>
HTML;
echo e($c['name']); echo <<<'HTML'
</strong></td>
                      <td>
                        <div><a href="mailto:
HTML;
echo e($c['email']); echo '" style="color: var(--secondary-color); font-weight: 600; text-decoration: underline;">';
echo e($c['email']); echo <<<'HTML'
</a></div>
                        
HTML;
if (!empty($c['phone'])): echo <<<'HTML'
                          <div style="font-size: 12px; color: var(--gray-color); display: inline-flex; align-items: center; gap: 5px; margin-top: 2px;">
                            
HTML;
echo luxury_icon('phone', 12, '#64748b'); echo '                            <span>';
echo e($c['phone']); echo <<<'HTML'
</span>
                          </div>
                        
HTML;
endif; echo <<<'HTML'
                      </td>
                      <td><strong>
HTML;
echo e(!empty($c['subject']) ? $c['subject'] : 'Tư vấn chung'); echo <<<'HTML'
</strong></td>
                      <td style="max-width: 300px; line-height: 1.45;">
HTML;
echo e($c['message']); echo <<<'HTML'
</td>
                      <td>
HTML;
echo e(format_date($c['created_at'], 'd/m/Y H:i')); echo <<<'HTML'
</td>
                      <td>
                        <span class="badge-status 
HTML;
echo e($cMeta['class']); echo <<<'HTML'
">
                          
HTML;
echo e($cMeta['label']); echo <<<'HTML'
                        </span>
                      </td>
                      <td>
                        <div class="action-btns">
                          
HTML;
if ($cStatus === 'unread'): echo <<<'HTML'
                            <form method="POST" action="dashboard.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo <<<'HTML'
                              <input type="hidden" name="action" value="contact_status">
                              <input type="hidden" name="contact_id" value="
HTML;
echo (int)$c['contact_id']; echo <<<'HTML'
">
                              <input type="hidden" name="next_status" value="read">
                              <button type="submit" class="btn btn-sm btn-edit db-loading-btn">Đã Xem</button>
                            </form>
                          
HTML;
endif; echo '                          ';
if ($cStatus !== 'replied'): echo <<<'HTML'
                            <form method="POST" action="dashboard.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo <<<'HTML'
                              <input type="hidden" name="action" value="contact_status">
                              <input type="hidden" name="contact_id" value="
HTML;
echo (int)$c['contact_id']; echo <<<'HTML'
">
                              <input type="hidden" name="next_status" value="replied">
                              <button type="submit" class="btn btn-sm btn-approve db-loading-btn">Đã Phản Hồi</button>
                            </form>
                          
HTML;
else: echo <<<'HTML'
                            <span style="font-size: 12px; color: var(--success-color); display: inline-flex; align-items: center; gap: 4px; font-weight: 600;">
                              
HTML;
echo luxury_icon('check', 13, '#059669'); echo <<<'HTML'
                              <span>Hoàn tất</span>
                            </span>
                          
HTML;
endif; echo <<<'HTML'
                        </div>
                      </td>
                    </tr>
                  
HTML;
endforeach; echo '                ';
else: echo <<<'HTML'
                  <tr>
                    <td colspan="8" style="text-align: center; color: var(--gray-color); padding: 24px;">Hiện chưa có yêu cầu tư vấn nào từ khách hàng.</td>
                  </tr>
                
HTML;
endif; echo <<<'HTML'
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>
  </div>

  
HTML;
require_once __DIR__ . '/includes/footer.php'; echo <<<'HTML'


HTML;

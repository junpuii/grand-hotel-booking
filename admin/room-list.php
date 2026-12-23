<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (!is_admin()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && request_string($_POST, 'action') === 'delete') {
    if (!is_super_admin()) {
        set_flash('error', 'Chỉ Quản trị viên (Admin) mới có quyền xóa hoặc ngừng hoạt động phòng.');
        redirect('room-list.php');
    }
    if (!verify_csrf_token()) {
        set_flash('error', 'Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('room-list.php');
    }
    $delId = (int)request_string($_POST, 'room_id', '0');
    if ($delId > 0) {
        $outcome = null;
        $ok = admin_delete_room($delId, $outcome);
        if ($ok && $outcome === 'deleted') {
            set_flash('success', 'Đã xóa vĩnh viễn phòng khỏi cơ sở dữ liệu thành công!');
        } elseif ($ok && $outcome === 'deactivated') {
            set_flash('warning', 'Phòng đang có đơn đặt liên kết nên không thể xóa vĩnh viễn. Hệ thống đã chuyển trạng thái phòng sang Bảo trì / Ngừng nhận đặt!');
        } elseif ($outcome === 'has_checkedin') {
            set_flash('error', 'Không thể xóa hoặc chuyển phòng sang Bảo trì vì đang có khách lưu trú (Check-in).');
        } else {
            set_flash('error', 'Không thể xóa phòng hoặc phòng không tồn tại.');
        }
        redirect('room-list.php');
    }
}

$rooms = admin_get_all_rooms();

$adminActive = 'room-list';
$adminTitle = 'Danh Mục Phòng Khách Sạn';
echo <<<'HTML'
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản Lý Danh Sách Phòng - Grand Hotel Admin</title>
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
if (has_flash('warning')): echo <<<'HTML'
          <div class="admin-flash-banner admin-flash-warning">
            
HTML;
echo luxury_icon('info', 16, '#d97706'); echo '            <span>';
echo e(get_flash('warning')); echo <<<'HTML'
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
              <h2 style="font-size: 18px; color: var(--primary-color);">Tất Cả Các Phòng (Hiện có <span id="roomListCount">
HTML;
echo count($rooms); echo <<<'HTML'
</span> phòng)</h2>
              <p style="font-size: 13px; color: var(--gray-color);">Kiểm soát trạng thái sẵn sàng đón khách, quỹ phòng tồn kho hoặc bảo trì</p>
            </div>
            <div class="admin-header-tools">
              <div class="admin-quick-search">
                <span class="admin-quick-search-icon" aria-hidden="true">
HTML;
echo luxury_icon('search', 15, '#64748b'); echo <<<'HTML'
</span>
                <input type="search" id="roomQuickSearch" placeholder="Tìm số phòng, tên phòng, hạng phòng..." aria-label="Tìm kiếm nhanh phòng">
              </div>
              
HTML;
if (is_super_admin()): echo <<<'HTML'
                <a href="room-add.php" class="btn btn-gold btn-sm">
                  
HTML;
echo luxury_icon('plus', 15, 'currentColor'); echo <<<'HTML'
                  <span>Thêm Phòng Mới</span>
                </a>
              
HTML;
endif; echo <<<'HTML'
            </div>
          </div>

          <div class="admin-table-container">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Ảnh</th>
                  <th>Số Phòng</th>
                  <th>Tên Phòng</th>
                  <th>Hạng Phòng</th>
                  <th>Giá / Đêm</th>
                  <th>Sức Chứa</th>
                  <th>Quỹ Phòng</th>
                  <th>Trạng Thái</th>
                  
HTML;
if (is_super_admin()): echo <<<'HTML'
                    <th>Thao Tác</th>
                  
HTML;
endif; echo <<<'HTML'
                </tr>
              </thead>
              <tbody>
                
HTML;
if (!empty($rooms)): echo '                  ';
foreach ($rooms as $r): echo '                    ';
                      $roomImg = get_room_image($r['thumbnail']);
                      $priceDisplay = format_currency($r['sale_price'] ?? $r['price']);
                      $statusCode = (int)$r['status'];
                      $totInv = max(1, (int)($r['total_rooms'] ?? 1));
                      $resInv = max(0, (int)($r['reserved_rooms'] ?? 0));
                      if ($statusCode === 1) {
                          $badgeHtml = '<span class="badge-room-empty">Còn Trống</span>';
                      } elseif ($statusCode === 2) {
                          $badgeHtml = '<span class="badge-room-occupied">Đang Ở</span>';
                      } else {
                          $badgeHtml = '<span class="badge-room-repair">Đang Bảo Trì</span>';
                      }
                    echo '                    <tr data-room-search="';
echo e(mb_strtolower(($r['room_number'] ?? '') . ' ' . ($r['room_name'] ?? '') . ' ' . ($r['category_name'] ?? ''), 'UTF-8')); echo <<<'HTML'
">
                      <td><img src="
HTML;
echo e($roomImg); echo '" alt="';
echo e($r['room_name']); echo <<<'HTML'
" class="table-img"></td>
                      <td class="cell-nowrap"><strong>
HTML;
echo e($r['room_number']); echo <<<'HTML'
</strong></td>
                      <td>
HTML;
echo e($r['room_name']); echo <<<'HTML'
</td>
                      <td>
HTML;
echo e($r['category_name'] ?? 'Phổ thông'); echo <<<'HTML'
</td>
                      <td class="cell-nowrap">
HTML;
echo $priceDisplay; echo <<<'HTML'
</td>
                      <td class="cell-nowrap">
HTML;
echo (int)($r['capacity'] ?? 2); echo <<<'HTML'
 Khách</td>
                      <td class="cell-nowrap">
                        <strong>
HTML;
echo max(0, $totInv - $resInv); echo ' / ';
echo $totInv; echo <<<'HTML'
</strong>
                        <div style="font-size: 11.5px; color: var(--gray-color);">Đang dùng: 
HTML;
echo $resInv; echo <<<'HTML'
</div>
                      </td>
                      <td class="cell-nowrap">
HTML;
echo $badgeHtml; echo <<<'HTML'
</td>
                      
HTML;
if (is_super_admin()): echo <<<'HTML'
                        <td class="cell-actions">
                          <div class="action-btns">
                            <a href="room-add.php?id=
HTML;
echo (int)$r['room_id']; echo <<<'HTML'
" class="btn btn-sm btn-edit">Sửa</a>
                            <form method="POST" action="room-list.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo <<<'HTML'
                              <input type="hidden" name="action" value="delete">
                              <input type="hidden" name="room_id" value="
HTML;
echo (int)$r['room_id']; echo <<<'HTML'
">
                              <button type="submit" class="btn btn-sm btn-delete db-hold-btn" data-hold-ms="800" title="Nhấn giữ 0.8 giây để xóa">
                                <span class="db-hold-fill" aria-hidden="true"></span>
                                <span class="db-hold-label">Xóa</span>
                              </button>
                            </form>
                          </div>
                        </td>
                      
HTML;
endif; echo <<<'HTML'
                    </tr>
                  
HTML;
endforeach; echo <<<'HTML'
                  <tr id="roomQuickSearchEmpty" style="display: none;">
                    <td colspan="
HTML;
echo is_super_admin() ? 9 : 8; echo <<<'HTML'
" style="text-align: center; color: var(--gray-color); padding: 28px;">Không tìm thấy phòng nào phù hợp từ khóa tìm kiếm.</td>
                  </tr>
                
HTML;
else: echo <<<'HTML'
                  <tr>
                    <td colspan="
HTML;
echo is_super_admin() ? 9 : 8; echo <<<'HTML'
" style="text-align: center; color: var(--gray-color); padding: 30px;">Chưa có dữ liệu phòng nào. Hãy thêm phòng mới!</td>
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

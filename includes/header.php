<?php
if (!defined('APP_INIT')) {
    define('APP_INIT', true);
}
$activeNav = $activeNav ?? '';
$pageTitle = $pageTitle ?? 'Grand Hotel - Khách Sạn Nghỉ Dưỡng 5 Sao Quốc Tế';
$customCss = $customCss ?? 'assets/css/style-home.css';
echo <<<'HTML'
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="
HTML;
echo e(csrf_token()); echo <<<'HTML'
">
  <title>
HTML;
echo e($pageTitle); echo <<<'HTML'
</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,500;0,600;0,700;0,800;1,600&family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230b1a2c'/%3E%3Ctext x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' font-family='Georgia,serif' font-weight='700' font-size='28' fill='%23e5be53'%3EGH%3C/text%3E%3C/svg%3E">
  <link rel="stylesheet" href="assets/css/base.css?v=
HTML;
echo filemtime(__DIR__ . '/../assets/css/base.css'); echo <<<'HTML'
">
  <link rel="stylesheet" href="
HTML;
echo e($customCss); echo '?v=';
echo file_exists(__DIR__ . '/../' . $customCss) ? filemtime(__DIR__ . '/../' . $customCss) : '1'; echo <<<'HTML'
">
  <link rel="stylesheet" href="assets/css/designbookmark-motion.css?v=
HTML;
echo filemtime(__DIR__ . '/../assets/css/designbookmark-motion.css'); echo <<<'HTML'
">
</head>
<body class="page-
HTML;
echo e($activeNav !== '' ? $activeNav : 'default'); echo '" data-room-count="';
echo function_exists('count_public_rooms') ? (int)count_public_rooms() : 0; echo <<<'HTML'
">

  <header class="site-header">
    <div class="container header-container">
      <div class="logo">
        <a href="index.php">GRAND <span>HOTEL</span></a>
      </div>
      <nav class="main-nav" aria-label="Điều hướng chính">
        <ul>
          <li><a href="index.php" class="
HTML;
echo ($activeNav === 'index') ? 'active' : ''; echo <<<'HTML'
">Trang Chủ</a></li>
          <li><a href="rooms.php" class="
HTML;
echo ($activeNav === 'rooms') ? 'active' : ''; echo <<<'HTML'
">Danh Sách Phòng</a></li>
          <li><a href="services.php" class="
HTML;
echo ($activeNav === 'services') ? 'active' : ''; echo <<<'HTML'
">Dịch Vụ</a></li>
          <li><a href="about.php" class="
HTML;
echo ($activeNav === 'about') ? 'active' : ''; echo <<<'HTML'
">Giới Thiệu</a></li>
          <li><a href="contact.php" class="
HTML;
echo ($activeNav === 'contact') ? 'active' : ''; echo <<<'HTML'
">Liên Hệ</a></li>
          <li><a href="check-booking.php" class="
HTML;
echo ($activeNav === 'check-booking') ? 'active' : ''; echo <<<'HTML'
">Tra Cứu Phòng & Đơn</a></li>
        </ul>
      </nav>
      <div class="header-actions">
        <!-- Morphing Spring Command Palette Search (Ctrl+K) -->
        <div class="nav-cmd-anchor" id="navCmdAnchor">
          <div class="nav-cmd-pal" id="navCmdPal">
            
HTML;
$isAppleOS = (bool)preg_match('/Macintosh|Mac OS X|iPhone|iPad|iPod/i', $_SERVER['HTTP_USER_AGENT'] ?? ''); $cmdShortcutLabel = $isAppleOS ? '⌘K' : 'Ctrl K'; echo '            <button type="button" class="nav-cmd-trig" id="navCmdTrig" aria-expanded="false" aria-controls="navCmdBox" aria-label="Tìm phòng, dịch vụ (';
echo $cmdShortcutLabel; echo <<<'HTML'
)">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></svg>
              <span class="nav-cmd-ph">Tìm kiếm...</span>
              <kbd id="navCmdKbd">
HTML;
echo $cmdShortcutLabel; echo <<<'HTML'
</kbd>
            </button>
            <div class="nav-cmd-box" id="navCmdBox">
              <form class="nav-cmd-q" id="navCmdForm" action="rooms.php" method="GET" role="search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></svg>
                <input id="navCmdInput" name="keyword" type="text" value="
HTML;
echo e(request_string($_GET, 'keyword')); echo <<<'HTML'
" placeholder="Tìm phòng Suite, Deluxe, Spa, mã đơn..." autocomplete="off" spellcheck="false" aria-label="Tìm kiếm phòng và dịch vụ">
                <kbd id="navCmdEsc" title="Đóng (Esc)">ESC</kbd>
              </form>
              <ul class="nav-cmd-res" id="navCmdRes" role="listbox" aria-label="Kết quả tìm kiếm">
                <span class="nav-cmd-hl" id="navCmdHl" aria-hidden="true"></span>
              </ul>
            </div>
          </div>
        </div>
        <a href="rooms.php" class="btn btn-gold">Đặt Phòng Ngay</a>
        
HTML;
if (is_logged_in()): echo '          ';
            $u = current_user();
            $displayName = $u['full_name'] ?? $u['fullname'] ?? $u['name'] ?? $u['username'] ?? 'Thành viên';
          echo '          <span style="display: inline-flex; align-items: center; gap: 5px; font-size: 13.5px; color: var(--primary-color); font-weight: 600; white-space: nowrap;">';
echo luxury_icon('user', 15); echo ' ';
echo e($displayName); echo <<<'HTML'
</span>
          
HTML;
if (is_admin()): echo <<<'HTML'
            <a href="admin/dashboard.php" class="btn btn-user-auth">Vào Quản Trị</a>
          
HTML;
endif; echo <<<'HTML'
          <form method="POST" action="admin/logout.php" style="display:inline;margin:0;">
            
HTML;
echo csrf_field(); echo <<<'HTML'
            <input type="hidden" name="redirect" value="home">
            <button type="submit" class="btn btn-outline" style="padding: 6px 12px; font-size: 13px; white-space: nowrap;">Đăng Xuất</button>
          </form>
        
HTML;
else: echo <<<'HTML'
          <a href="admin/login.php" class="btn btn-user-auth">Đăng Ký / Đăng Nhập</a>
        
HTML;
endif; echo <<<'HTML'
      </div>

      <button class="mobile-menu-toggle" id="mobileMenuBtn" aria-label="Mở menu điều hướng" aria-expanded="false">
        <span class="hamburger-bar"></span>
        <span class="hamburger-bar"></span>
        <span class="hamburger-bar"></span>
      </button>
    </div>
  </header>

  <!-- Mobile Navigation Drawer (ngoài .site-header để tránh containing block của backdrop-filter/transform) -->
  <div class="mobile-drawer-backdrop" id="drawerBackdrop" aria-hidden="true"></div>
  <div class="mobile-drawer" id="mobileDrawer" aria-hidden="true" role="dialog" aria-label="Menu điều hướng mobile">
    <div class="drawer-header">
      <div class="logo">
        <a href="index.php">GRAND <span>HOTEL</span></a>
      </div>
      <button class="drawer-close-btn" id="drawerCloseBtn" aria-label="Đóng menu">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>
    <div class="drawer-body">
      <div class="drawer-stars">★★★★★ 5-STAR LUXURY</div>
      <nav class="drawer-nav" aria-label="Điều hướng mobile">
        <ul>
          <li>
            <a href="index.php" class="
HTML;
echo ($activeNav === 'index') ? 'active' : ''; echo <<<'HTML'
">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg>
              <span>Trang Chủ</span>
            </a>
          </li>
          <li>
            <a href="rooms.php" class="
HTML;
echo ($activeNav === 'rooms') ? 'active' : ''; echo <<<'HTML'
">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7v11"/><path d="M21 11v7"/><path d="M3 15h18"/><path d="M7 15v-4a2 2 0 0 1 2-2h8a4 4 0 0 1 4 4v2"/><circle cx="6.5" cy="10.5" r="1.5"/></svg>
              <span>Danh Sách Phòng</span>
            </a>
          </li>
          <li>
            <a href="services.php" class="
HTML;
echo ($activeNav === 'services') ? 'active' : ''; echo <<<'HTML'
">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0-6 6v4l-2 2v1h16v-1l-2-2V9a6 6 0 0 0-6-6Z"/><path d="M10 19a2 2 0 0 0 4 0"/></svg>
              <span>Dịch Vụ</span>
            </a>
          </li>
          <li>
            <a href="about.php" class="
HTML;
echo ($activeNav === 'about') ? 'active' : ''; echo <<<'HTML'
">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
              <span>Giới Thiệu</span>
            </a>
          </li>
          <li>
            <a href="contact.php" class="
HTML;
echo ($activeNav === 'contact') ? 'active' : ''; echo <<<'HTML'
">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              <span>Liên Hệ</span>
            </a>
          </li>
          <li>
            <a href="check-booking.php" class="
HTML;
echo ($activeNav === 'check-booking') ? 'active' : ''; echo <<<'HTML'
">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10"/><path d="M7 13h6"/><path d="m15 16 2 2 4-4"/></svg>
              <span>Tra Cứu Phòng & Đơn</span>
            </a>
          </li>
        </ul>
      </nav>
      <div class="drawer-actions">
        <button type="button" class="btn btn-outline db-cmd-trigger db-cmd-trigger-mobile" style="width: 100%;" aria-label="Tìm kiếm nhanh">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></svg>
          <span>Tìm Kiếm Nhanh</span>
        </button>
        <a href="rooms.php" class="btn btn-gold" style="width: 100%;">Đặt Phòng Ngay</a>
        
HTML;
if (is_logged_in()): echo '          ';
            $u = current_user();
            $displayName = $u['full_name'] ?? $u['fullname'] ?? $u['name'] ?? $u['username'] ?? 'Thành viên';
          echo <<<'HTML'
          <div class="drawer-user-pill">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>
            <span>
HTML;
echo e($displayName); echo <<<'HTML'
</span>
          </div>
          
HTML;
if (is_admin()): echo <<<'HTML'
            <a href="admin/dashboard.php" class="btn btn-user-auth" style="width: 100%;">Vào Quản Trị</a>
          
HTML;
endif; echo <<<'HTML'
          <form method="POST" action="admin/logout.php" style="width: 100%; margin: 0;">
            
HTML;
echo csrf_field(); echo <<<'HTML'
            <input type="hidden" name="redirect" value="home">
            <button type="submit" class="btn btn-outline" style="width: 100%;">Đăng Xuất</button>
          </form>
        
HTML;
else: echo <<<'HTML'
          <a href="admin/login.php" class="btn btn-user-auth" style="width: 100%;">Đăng Ký / Đăng Nhập</a>
        
HTML;
endif; echo <<<'HTML'
      </div>
      <div class="drawer-footer">
        <p>Hotline: <strong>1900 6868</strong></p>
        <p>123 Trần Phú, Q.1, TP.HCM</p>
      </div>
    </div>
  </div>

HTML;

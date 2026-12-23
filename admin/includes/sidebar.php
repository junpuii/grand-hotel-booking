<?php
$adminActive = $adminActive ?? 'dashboard';
echo <<<'HTML'
<div class="admin-drawer-backdrop" id="adminDrawerBackdrop" aria-hidden="true"></div>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Điều hướng quản trị">
  <div class="admin-sidebar-header">
    <a href="dashboard.php" class="admin-brand-link">
      <span class="admin-brand-mark">GH</span>
      <span class="admin-brand-text">GRAND <span>HOTEL</span></span>
    </a>
    <button type="button" class="admin-collapse-btn" id="adminSidebarCollapseBtn" aria-label="Thu gọn thanh bên" title="Thu gọn / Mở rộng menu">
      
HTML;
echo luxury_icon('chevron-left', 16, 'currentColor'); echo <<<'HTML'
    </button>
  </div>
  <ul class="admin-menu-list" id="adminMenuList">
    <li class="admin-menu-item">
      <a href="dashboard.php" class="
HTML;
echo ($adminActive === 'dashboard') ? 'active' : ''; echo <<<'HTML'
" title="Bảng Điều Khiển">
        <span class="admin-menu-icon">
HTML;
echo luxury_icon('dashboard', 17, 'currentColor'); echo <<<'HTML'
</span>
        <span class="admin-menu-label">Bảng Điều Khiển</span>
      </a>
    </li>
    <li class="admin-menu-item">
      <a href="room-list.php" class="
HTML;
echo ($adminActive === 'room-list') ? 'active' : ''; echo <<<'HTML'
" title="Quản Lý Phòng">
        <span class="admin-menu-icon">
HTML;
echo luxury_icon('hotel', 17, 'currentColor'); echo <<<'HTML'
</span>
        <span class="admin-menu-label">Quản Lý Phòng</span>
      </a>
    </li>
    <li class="admin-menu-item">
      <a href="categories.php" class="
HTML;
echo ($adminActive === 'categories') ? 'active' : ''; echo <<<'HTML'
" title="Danh Mục Hạng Phòng">
        <span class="admin-menu-icon">
HTML;
echo luxury_icon('tag', 17, 'currentColor'); echo <<<'HTML'
</span>
        <span class="admin-menu-label">Danh Mục Hạng Phòng</span>
      </a>
    </li>
    
HTML;
if (is_super_admin()): echo <<<'HTML'
      <li class="admin-menu-item">
        <a href="room-add.php" class="
HTML;
echo ($adminActive === 'room-add') ? 'active' : ''; echo <<<'HTML'
" title="Thêm Phòng Mới">
          <span class="admin-menu-icon">
HTML;
echo luxury_icon('plus', 17, 'currentColor'); echo <<<'HTML'
</span>
          <span class="admin-menu-label">Thêm Phòng Mới</span>
        </a>
      </li>
    
HTML;
endif; echo <<<'HTML'
    <li class="admin-menu-item">
      <a href="booking-list.php" class="
HTML;
echo ($adminActive === 'booking-list') ? 'active' : ''; echo <<<'HTML'
" title="Quản Lý Đơn Đặt">
        <span class="admin-menu-icon">
HTML;
echo luxury_icon('clipboard', 17, 'currentColor'); echo <<<'HTML'
</span>
        <span class="admin-menu-label">Quản Lý Đơn Đặt</span>
      </a>
    </li>
    <li class="admin-menu-item">
      <a href="../index.php" target="_blank" rel="noopener" title="Xem Trang Khách">
        <span class="admin-menu-icon">
HTML;
echo luxury_icon('globe', 17, 'currentColor'); echo <<<'HTML'
</span>
        <span class="admin-menu-label">Xem Trang Khách</span>
      </a>
    </li>
  </ul>
  <div class="admin-sidebar-footer">
    <form method="POST" action="logout.php" style="margin: 0;">
      
HTML;
echo csrf_field(); echo <<<'HTML'
      <button type="submit" title="Đăng Xuất">
        <span class="admin-menu-icon">
HTML;
echo luxury_icon('logout', 17, 'currentColor'); echo <<<'HTML'
</span>
        <span class="admin-menu-label">Đăng Xuất</span>
      </button>
    </form>
  </div>
</aside>

HTML;

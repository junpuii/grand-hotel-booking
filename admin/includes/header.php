<?php
$staffSession = (!empty($_SESSION['staff']) && is_array($_SESSION['staff'])) ? $_SESSION['staff'] : null;
$currentUser = current_user() ?? $staffSession ?? [
    'username'  => 'admin',
    'full_name' => 'Quản Trị Viên',
    'role'      => 'Administrator'
];
$adminDisplayName = $currentUser['full_name'] ?? $currentUser['fullname'] ?? $currentUser['username'] ?? 'Quản Trị Viên';
$adminTitle = $adminTitle ?? 'Hệ Thống Quản Trị Khách Sạn';
echo <<<'HTML'
<header class="admin-topbar">
  <div class="admin-topbar-left">
    <button type="button" class="admin-mobile-menu-btn" id="adminMobileMenuBtn" aria-label="Mở menu quản trị" aria-expanded="false" aria-controls="adminSidebar">
      
HTML;
echo luxury_icon('menu', 20, 'currentColor'); echo <<<'HTML'
    </button>
    <h1 class="admin-topbar-title">
HTML;
echo e($adminTitle); echo <<<'HTML'
</h1>
  </div>
  <div class="admin-user-info">
    <div class="admin-avatar">
HTML;
echo e(strtoupper(substr((string)($currentUser['username'] ?? 'AD'), 0, 2))); echo <<<'HTML'
</div>
    <div class="admin-user-meta">
      <strong>
HTML;
echo e($adminDisplayName); echo <<<'HTML'
</strong>
      <div class="admin-user-role">
HTML;
echo e(get_role_label((string)($currentUser['role'] ?? 'admin'))); echo <<<'HTML'
</div>
    </div>
  </div>
</header>

HTML;

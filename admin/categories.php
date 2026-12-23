<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (!is_admin()) {
    redirect('login.php');
}

$canManage = is_super_admin();
$editIdParam = request_string($_GET, 'edit');
$editId = ctype_digit($editIdParam) ? (int)$editIdParam : 0;
$editCat = ($canManage && $editId > 0) ? admin_get_category_by_id($editId) : null;
$formError = null;
$formValues = [
    'category_id'   => $editCat ? (int)$editCat['category_id'] : 0,
    'category_name' => $editCat['category_name'] ?? '',
    'slug'          => $editCat['slug'] ?? '',
    'parent_id'     => $editCat['parent_id'] ?? '',
    'description'   => $editCat['description'] ?? '',
    'status'        => isset($editCat['status']) ? (int)$editCat['status'] : 1,
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!$canManage) {
        set_flash('error', 'Chỉ Quản trị viên (Admin) mới có quyền thêm, sửa hoặc xóa danh mục hạng phòng.');
        redirect('categories.php');
    }
    if (!verify_csrf_token()) {
        set_flash('error', 'Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('categories.php');
    }

    $action = request_string($_POST, 'action');

    if ($action === 'save') {
        $catId = (int)request_string($_POST, 'category_id', '0');
        $parentRaw = request_string($_POST, 'parent_id');
        $payload = [
            'category_name' => request_string($_POST, 'category_name'),
            'slug'          => request_string($_POST, 'slug'),
            'parent_id'     => $parentRaw !== '' ? (int)$parentRaw : null,
            'description'   => request_string($_POST, 'description'),
            'status'        => ((int)request_string($_POST, 'status', '1') === 0) ? 0 : 1,
        ];
        $err = null;
        if ($catId > 0) {
            if (admin_update_category($catId, $payload, $err)) {
                set_flash('success', "Đã cập nhật hạng phòng '{$payload['category_name']}' thành công!");
                redirect('categories.php');
            }
        } else {
            if (admin_insert_category($payload, $err)) {
                set_flash('success', "Đã thêm mới hạng phòng '{$payload['category_name']}' thành công!");
                redirect('categories.php');
            }
        }
        $formError = $err ?: 'Không thể lưu hạng phòng. Vui lòng kiểm tra lại dữ liệu.';
        $formValues = array_merge(['category_id' => $catId], $payload);
        if ($catId > 0) {
            $editCat = admin_get_category_by_id($catId);
        }
    } elseif ($action === 'delete') {
        $delId = (int)request_string($_POST, 'category_id', '0');
        $err = null;
        if ($delId > 0 && admin_delete_category($delId, $err)) {
            set_flash('success', 'Đã xóa danh mục hạng phòng thành công!');
        } else {
            set_flash('error', $err ?: 'Không thể xóa danh mục hạng phòng này.');
        }
        redirect('categories.php');
    }
}

$categories = admin_get_all_categories_with_count();

$adminActive = 'categories';
$adminTitle = 'Quản Lý Danh Mục Hạng Phòng';
echo <<<'HTML'
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản Lý Danh Mục Hạng Phòng - Grand Hotel Admin</title>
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

        
HTML;
if ($canManage): echo <<<'HTML'
          <div class="admin-card-box" id="category-form-box" style="margin-bottom: 24px;">
            <div class="admin-card-header" style="margin-bottom: 16px;">
              <div>
                <h2 style="font-size: 17px; color: var(--primary-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                  
HTML;
if ($formValues['category_id'] > 0): echo '                    ';
echo luxury_icon('edit', 17, '#b8965a'); echo '                    <span>Cập Nhật Hạng Phòng #';
echo (int)$formValues['category_id']; echo <<<'HTML'
</span>
                  
HTML;
else: echo '                    ';
echo luxury_icon('plus', 17, '#b8965a'); echo <<<'HTML'
                    <span>Thêm Hạng Phòng Mới</span>
                  
HTML;
endif; echo <<<'HTML'
                </h2>
              </div>
              
HTML;
if ($formValues['category_id'] > 0): echo <<<'HTML'
                <a href="categories.php" class="btn btn-outline btn-sm">Hủy Sửa</a>
              
HTML;
endif; echo <<<'HTML'
            </div>

            
HTML;
if ($formError): echo <<<'HTML'
              <div class="admin-flash-banner admin-flash-error" style="margin-bottom: 16px;">
                
HTML;
echo luxury_icon('alert', 16, '#dc2626'); echo '                <span>';
echo e($formError); echo <<<'HTML'
</span>
              </div>
            
HTML;
endif; echo <<<'HTML'

            <form method="POST" action="categories.php">
              
HTML;
echo csrf_field(); echo <<<'HTML'
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="category_id" value="
HTML;
echo (int)$formValues['category_id']; echo <<<'HTML'
">

              <div class="admin-form-grid">
                <div class="admin-form-group" style="margin-bottom: 14px;">
                  <label for="cat-name">Tên Hạng Phòng *</label>
                  <input type="text" id="cat-name" name="category_name" required placeholder="Ví dụ: Junior Garden Suite" value="
HTML;
echo e((string)$formValues['category_name']); echo <<<'HTML'
">
                </div>

                <div class="admin-form-group" style="margin-bottom: 14px;">
                  <label for="cat-slug">Đường Dẫn (Slug - để trống tự tạo)</label>
                  <input type="text" id="cat-slug" name="slug" placeholder="junior-garden-suite" value="
HTML;
echo e((string)$formValues['slug']); echo <<<'HTML'
">
                </div>

                <div class="admin-form-group" style="margin-bottom: 14px;">
                  <label for="cat-parent">Hạng Phòng Cha (Không bắt buộc)</label>
                  <select id="cat-parent" name="parent_id">
                    <option value="">-- Hạng phòng gốc (Cấp 1) --</option>
                    
HTML;
foreach ($categories as $pCat): echo '                      ';
if ((int)$pCat['category_id'] === (int)$formValues['category_id']) continue; echo '                      <option value="';
echo (int)$pCat['category_id']; echo '" ';
echo ((string)$formValues['parent_id'] === (string)$pCat['category_id']) ? 'selected' : ''; echo <<<'HTML'
>
                        
HTML;
echo e($pCat['category_name']); echo <<<'HTML'
                      </option>
                    
HTML;
endforeach; echo <<<'HTML'
                  </select>
                </div>

                <div class="admin-form-group" style="margin-bottom: 14px;">
                  <label for="cat-status">Trạng Thái</label>
                  <select id="cat-status" name="status">
                    <option value="1" 
HTML;
echo ((int)$formValues['status'] === 1) ? 'selected' : ''; echo <<<'HTML'
>Hoạt Động</option>
                    <option value="0" 
HTML;
echo ((int)$formValues['status'] === 0) ? 'selected' : ''; echo <<<'HTML'
>Tạm Đóng</option>
                  </select>
                </div>

                <div class="admin-form-group full-width" style="margin-bottom: 14px;">
                  <label for="cat-desc">Mô Tả Tiêu Chuẩn</label>
                  <textarea id="cat-desc" name="description" rows="2" placeholder="Mô tả đặc trưng của hạng phòng...">
HTML;
echo e((string)$formValues['description']); echo <<<'HTML'
</textarea>
                </div>
              </div>

              <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="submit" class="btn btn-gold btn-sm db-loading-btn" style="padding: 10px 22px; font-size: 13.5px;">
                  <span class="db-btn-label">
HTML;
echo $formValues['category_id'] > 0 ? 'Lưu Thay Đổi' : 'Thêm Hạng Phòng'; echo <<<'HTML'
</span>
                </button>
                
HTML;
if ($formValues['category_id'] > 0): echo <<<'HTML'
                  <a href="categories.php" class="btn btn-outline btn-sm" style="padding: 10px 18px; font-size: 13.5px;">Hủy</a>
                
HTML;
endif; echo <<<'HTML'
              </div>
            </form>
          </div>
        
HTML;
endif; echo <<<'HTML'

        <div class="admin-card-box">
          <div class="admin-card-header">
            <div>
              <h2 style="font-size: 18px; color: var(--primary-color); margin: 0 0 6px;">
                Danh Mục Hạng Phòng (
HTML;
echo count($categories); echo <<<'HTML'
 hạng phòng)
              </h2>
              <p style="font-size: 13px; color: var(--gray-color); margin: 0;">
                Quản lý phân loại hạng phòng, đường dẫn hiển thị và số lượng phòng thuộc từng tiêu chuẩn lưu trú
              </p>
            </div>
            
HTML;
if ($canManage): echo <<<'HTML'
              <div>
                <a href="room-add.php" class="btn btn-gold btn-sm">
                  
HTML;
echo luxury_icon('plus', 15, 'currentColor'); echo <<<'HTML'
                  <span>Thêm Phòng Mới</span>
                </a>
              </div>
            
HTML;
endif; echo <<<'HTML'
          </div>

          <div class="admin-table-container">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Mã</th>
                  <th>Tên Hạng Phòng</th>
                  <th>Đường Dẫn</th>
                  <th>Mô Tả Tiêu Chuẩn</th>
                  <th style="text-align: center;">Số Phòng</th>
                  <th>Trạng Thái</th>
                  <th>Thao Tác</th>
                </tr>
              </thead>
              <tbody>
                
HTML;
if (!empty($categories)): echo '                  ';
foreach ($categories as $cat): echo <<<'HTML'
                    <tr>
                      <td class="cell-nowrap" style="color: var(--gray-color); font-weight: 600;">#
HTML;
echo (int)$cat['category_id']; echo <<<'HTML'
</td>
                      <td>
                        <strong style="color: var(--primary-color); font-size: 14px;">
                          
HTML;
echo e($cat['category_name']); echo <<<'HTML'
                        </strong>
                        
HTML;
if (!empty($cat['parent_name'])): echo '                          <div style="font-size: 11.5px; color: var(--gray-color);">Thuộc: ';
echo e($cat['parent_name']); echo <<<'HTML'
</div>
                        
HTML;
endif; echo <<<'HTML'
                      </td>
                      <td class="cell-nowrap"><code>
HTML;
echo e($cat['slug']); echo <<<'HTML'
</code></td>
                      <td style="font-size: 13px; color: #4a5568; min-width: 180px;">
                        
HTML;
echo e($cat['description'] ?? 'Hạng phòng cao cấp tiêu chuẩn 5 sao quốc tế'); echo <<<'HTML'
                      </td>
                      <td class="cell-nowrap" style="text-align: center;">
                        <span class="badge-room-count">
                          
HTML;
echo (int)($cat['total_rooms'] ?? 0); echo <<<'HTML'
 phòng
                        </span>
                      </td>
                      <td class="cell-nowrap">
                        
HTML;
if ((int)$cat['status'] === 1): echo <<<'HTML'
                          <span class="badge-status badge-confirmed">Hoạt Động</span>
                        
HTML;
else: echo <<<'HTML'
                          <span class="badge-status badge-cancelled">Tạm Đóng</span>
                        
HTML;
endif; echo <<<'HTML'
                      </td>
                      <td class="cell-actions">
                        <div class="action-btns">
                          <a href="../rooms.php?type%5B%5D=
HTML;
echo urlencode($cat['slug']); echo <<<'HTML'
" target="_blank" rel="noopener" class="btn btn-sm btn-outline">
                            Lọc Phòng
                          </a>
                          
HTML;
if ($canManage): echo '                            <a href="categories.php?edit=';
echo (int)$cat['category_id']; echo <<<'HTML'
#category-form-box" class="btn btn-sm btn-edit">Sửa</a>
                            <form method="POST" action="categories.php" style="display:inline;">
                              
HTML;
echo csrf_field(); echo <<<'HTML'
                              <input type="hidden" name="action" value="delete">
                              <input type="hidden" name="category_id" value="
HTML;
echo (int)$cat['category_id']; echo <<<'HTML'
">
                              <button type="submit" class="btn btn-sm btn-delete db-hold-btn" data-hold-ms="800" title="Nhấn giữ 0.8 giây để xóa">
                                <span class="db-hold-fill" aria-hidden="true"></span>
                                <span class="db-hold-label">Xóa</span>
                              </button>
                            </form>
                          
HTML;
endif; echo <<<'HTML'
                        </div>
                      </td>
                    </tr>
                  
HTML;
endforeach; echo '                ';
else: echo <<<'HTML'
                  <tr>
                    <td colspan="7" style="text-align: center; color: var(--gray-color); padding: 30px;">
                      Chưa có dữ liệu hạng phòng nào.
                    </td>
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

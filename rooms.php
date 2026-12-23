<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/functions.php';

$selectedTypes = [];
if (isset($_GET['type'])) {
    $rawTypes = is_array($_GET['type']) ? $_GET['type'] : [$_GET['type']];
    $selectedTypes = array_values(array_filter(
        array_map(static fn($v): string => scalar_string($v), $rawTypes),
        static fn(string $v): bool => $v !== '' && $v !== 'all'
    ));
}
$selectedPrice = request_string($_GET, 'price', 'all');
$selectedAmenities = [];
if (isset($_GET['amenity'])) {
    $rawAmenities = is_array($_GET['amenity']) ? $_GET['amenity'] : [$_GET['amenity']];
    $selectedAmenities = array_values(array_filter(
        array_map(static fn($v): string => scalar_string($v), $rawAmenities),
        static fn(string $v): bool => $v !== ''
    ));
}
$keyword = request_string($_GET, 'keyword');
$sort = request_string($_GET, 'sort', 'price-asc');
$checkin = request_string($_GET, 'checkin');
$checkout = request_string($_GET, 'checkout');
$guestsRaw = request_string($_GET, 'guests');
$guests = $guestsRaw !== '' ? max(0, (int)$guestsRaw) : 0;
$isFilterSubmitted = isset($_GET['applied']);

$hasDateFilter = is_valid_iso_date($checkin)
    && is_valid_iso_date($checkout)
    && $checkout > $checkin;

$baseFilters = [
    'checkin'  => $hasDateFilter ? $checkin : '',
    'checkout' => $hasDateFilter ? $checkout : '',
    'guests'   => $guests,
];

$filters = array_merge($baseFilters, [
    'type'    => $selectedTypes,
    'price'   => $selectedPrice,
    'amenity' => $selectedAmenities,
    'keyword' => $keyword,
]);

$rooms = get_all_rooms($baseFilters);
$initialMatchedRooms = get_all_rooms($filters);
$initialMatchedIds = [];
foreach ($initialMatchedRooms as $mr) {
    $initialMatchedIds[(int)$mr['room_id']] = true;
}

if ($sort === 'price-desc') {
    usort($rooms, fn($a, $b) => ($b['sale_price'] ?? $b['price']) <=> ($a['sale_price'] ?? $a['price']));
} elseif ($sort === 'price-asc') {
    usort($rooms, fn($a, $b) => ($a['sale_price'] ?? $a['price']) <=> ($b['sale_price'] ?? $b['price']));
}

// Calculate category counts across eligible rooms
$catCounts = [
    'standard'  => 0,
    'deluxe'    => 0,
    'suite'     => 0,
    'president' => 0
];
foreach ($rooms as $r) {
    $slug = strtolower($r['category_slug'] ?? '');
    if (str_contains($slug, 'president')) {
        $catCounts['president']++;
    } elseif (str_contains($slug, 'suite')) {
        $catCounts['suite']++;
    } elseif (str_contains($slug, 'deluxe')) {
        $catCounts['deluxe']++;
    } elseif (str_contains($slug, 'standard')) {
        $catCounts['standard']++;
    }
}

$initialVisibleCount = count($initialMatchedIds);

// Default checked state: if no type filter sent or all 4 broad groups selected, check all 4 types
$broadTypeKeys = ['standard', 'deluxe', 'suite', 'president'];
$selectedBroadGroups = array_values(array_intersect(array_map('strtolower', $selectedTypes), $broadTypeKeys));
$isAllTypes = empty($selectedTypes) || count($selectedBroadGroups) >= count($broadTypeKeys);
$checkedTypeGroups = [];
$exactSlugFilters = [];
foreach ($selectedTypes as $st) {
    $stLower = strtolower($st);
    if (!in_array($stLower, $broadTypeKeys, true)) {
        $exactSlugFilters[] = $stLower;
    }
    if (str_contains($stLower, 'president')) {
        $checkedTypeGroups['president'] = true;
    } elseif (str_contains($stLower, 'suite')) {
        $checkedTypeGroups['suite'] = true;
    } elseif (str_contains($stLower, 'deluxe')) {
        $checkedTypeGroups['deluxe'] = true;
    } elseif (str_contains($stLower, 'standard')) {
        $checkedTypeGroups['standard'] = true;
    }
}
$detailQueryParams = [];
if ($hasDateFilter) {
    $detailQueryParams['checkin'] = $checkin;
    $detailQueryParams['checkout'] = $checkout;
}
if ($guests > 0) {
    $detailQueryParams['guests'] = $guests;
}

$activeNav = 'rooms';
$pageTitle = 'Danh Sách Phòng Nghỉ - Grand Hotel';
$customCss = 'assets/css/style-rooms.css';

require_once __DIR__ . '/includes/header.php';
echo <<<'HTML'

  <section class="page-banner page-banner-editorial">
    <div class="container">
      <span class="banner-eyebrow">PRIVATE COLLECTION</span>
      <h1>DANH SÁCH PHÒNG NGHỈ</h1>
      <p>Tuyển tập không gian lưu trú thượng lưu, thiết kế tinh tế cho từng kỳ nghỉ và chuyến công tác</p>
    </div>
  </section>

  <div class="container rooms-page-layout rooms-collection-layout">

    <!-- THANH LỌC NGANG TỐI GIẢN PHÍA TRÊN LƯỚI PHÒNG -->
    <section class="rooms-filter-bar" aria-label="Bộ lọc tìm kiếm phòng">
      <form id="room-filter-form" action="rooms.php" method="GET" data-exact-slugs="
HTML;
echo e(implode(',', $exactSlugFilters)); echo <<<'HTML'
">
        <input type="hidden" name="applied" value="1">
        <input type="hidden" name="sort" id="filter-sort-hidden" value="
HTML;
echo e($sort); echo <<<'HTML'
">
        
HTML;
if ($hasDateFilter): echo '          <input type="hidden" name="checkin" value="';
echo e($checkin); echo <<<'HTML'
">
          <input type="hidden" name="checkout" value="
HTML;
echo e($checkout); echo <<<'HTML'
">
        
HTML;
endif; echo '        ';
if ($guests > 0): echo '          <input type="hidden" name="guests" value="';
echo (int)$guests; echo <<<'HTML'
">
        
HTML;
endif; echo <<<'HTML'

        <div class="filter-bar-top">
          <div class="filter-search-wrap">
            <span class="filter-search-icon" aria-hidden="true">
HTML;
echo luxury_icon('search', 16); echo <<<'HTML'
</span>
            <input type="text" id="filter-keyword" name="keyword" value="
HTML;
echo e($keyword); echo <<<'HTML'
" placeholder="Tìm theo tên phòng, số phòng, hướng nhìn...">
          </div>

          <div class="filter-top-controls">
            <div class="filter-sort-wrap">
              <label for="sort-select">Sắp xếp</label>
              <select id="sort-select" name="sort">
                <option value="price-asc" 
HTML;
echo ($sort === 'price-asc') ? 'selected' : ''; echo <<<'HTML'
>Giá: Thấp đến cao</option>
                <option value="price-desc" 
HTML;
echo ($sort === 'price-desc') ? 'selected' : ''; echo <<<'HTML'
>Giá: Cao đến thấp</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Áp Dụng</button>
            <button type="button" id="reset-filter-btn" class="btn btn-outline btn-sm">Đặt Lại</button>
          </div>
        </div>

        <div class="db-room-tabs-wrap" aria-label="Chọn nhanh hạng phòng">
          <div class="db-room-tabs" id="roomsQuickTabBar" role="tablist">
            <span class="db-room-tab-pill" aria-hidden="true"></span>
            
HTML;
              $isStdActive = (!$isAllTypes && !empty($checkedTypeGroups['standard']) && count($checkedTypeGroups) === 1);
              $isDlxActive = (!$isAllTypes && !empty($checkedTypeGroups['deluxe']) && count($checkedTypeGroups) === 1);
              $isSteActive = (!$isAllTypes && !empty($checkedTypeGroups['suite']) && count($checkedTypeGroups) === 1);
              $isPreActive = (!$isAllTypes && !empty($checkedTypeGroups['president']) && count($checkedTypeGroups) === 1);
            echo '            <button type="button" class="db-room-tab-btn ';
echo $isAllTypes ? 'is-active' : ''; echo '" data-room-tab="all" role="tab" aria-selected="';
echo $isAllTypes ? 'true' : 'false'; echo '">Tất cả (';
echo count($rooms); echo <<<'HTML'
)</button>
            <button type="button" class="db-room-tab-btn 
HTML;
echo $isStdActive ? 'is-active' : ''; echo '" data-room-tab="standard" role="tab" aria-selected="';
echo $isStdActive ? 'true' : 'false'; echo '">Standard (';
echo $catCounts['standard']; echo <<<'HTML'
)</button>
            <button type="button" class="db-room-tab-btn 
HTML;
echo $isDlxActive ? 'is-active' : ''; echo '" data-room-tab="deluxe" role="tab" aria-selected="';
echo $isDlxActive ? 'true' : 'false'; echo '">Deluxe (';
echo $catCounts['deluxe']; echo <<<'HTML'
)</button>
            <button type="button" class="db-room-tab-btn 
HTML;
echo $isSteActive ? 'is-active' : ''; echo '" data-room-tab="suite" role="tab" aria-selected="';
echo $isSteActive ? 'true' : 'false'; echo '">Suite (';
echo $catCounts['suite']; echo <<<'HTML'
)</button>
            <button type="button" class="db-room-tab-btn 
HTML;
echo $isPreActive ? 'is-active' : ''; echo '" data-room-tab="president" role="tab" aria-selected="';
echo $isPreActive ? 'true' : 'false'; echo '">President (';
echo $catCounts['president']; echo <<<'HTML'
)</button>
          </div>
        </div>

        <div class="filter-bar-pills">
          <div class="filter-pill-group" style="display: none;" aria-hidden="true">
            <span class="filter-pill-label">Hạng phòng</span>
            <div class="filter-pill-list">
              <label class="filter-pill-item">
                <input type="checkbox" name="type[]" value="standard" 
HTML;
echo ($isAllTypes || !empty($checkedTypeGroups['standard'])) ? 'checked' : ''; echo <<<'HTML'
>
                <span>Standard (
HTML;
echo $catCounts['standard']; echo <<<'HTML'
)</span>
              </label>
              <label class="filter-pill-item">
                <input type="checkbox" name="type[]" value="deluxe" 
HTML;
echo ($isAllTypes || !empty($checkedTypeGroups['deluxe'])) ? 'checked' : ''; echo <<<'HTML'
>
                <span>Deluxe (
HTML;
echo $catCounts['deluxe']; echo <<<'HTML'
)</span>
              </label>
              <label class="filter-pill-item">
                <input type="checkbox" name="type[]" value="suite" 
HTML;
echo ($isAllTypes || !empty($checkedTypeGroups['suite'])) ? 'checked' : ''; echo <<<'HTML'
>
                <span>Suite (
HTML;
echo $catCounts['suite']; echo <<<'HTML'
)</span>
              </label>
              <label class="filter-pill-item">
                <input type="checkbox" name="type[]" value="president" 
HTML;
echo ($isAllTypes || !empty($checkedTypeGroups['president'])) ? 'checked' : ''; echo <<<'HTML'
>
                <span>President (
HTML;
echo $catCounts['president']; echo <<<'HTML'
)</span>
              </label>
            </div>
          </div>

          <div class="filter-pill-group">
            <span class="filter-pill-label">Mức giá</span>
            <div class="filter-pill-list">
              <label class="filter-pill-item">
                <input type="radio" name="price" value="all" 
HTML;
echo ($selectedPrice === 'all') ? 'checked' : ''; echo <<<'HTML'
>
                <span>Tất cả</span>
              </label>
              <label class="filter-pill-item">
                <input type="radio" name="price" value="under-1m" 
HTML;
echo ($selectedPrice === 'under-1m') ? 'checked' : ''; echo <<<'HTML'
>
                <span>&lt; 1 triệu</span>
              </label>
              <label class="filter-pill-item">
                <input type="radio" name="price" value="1m-2m" 
HTML;
echo ($selectedPrice === '1m-2m') ? 'checked' : ''; echo <<<'HTML'
>
                <span>1 – 2.5 triệu</span>
              </label>
              <label class="filter-pill-item">
                <input type="radio" name="price" value="over-2.5m" 
HTML;
echo ($selectedPrice === 'over-2.5m') ? 'checked' : ''; echo <<<'HTML'
>
                <span>&gt; 2.5 triệu</span>
              </label>
            </div>
          </div>

          <div class="filter-pill-group">
            <span class="filter-pill-label">Tiện nghi</span>
            <div class="filter-pill-list">
              <label class="filter-pill-item">
                <input type="checkbox" name="amenity[]" value="breakfast" 
HTML;
echo in_array('breakfast', $selectedAmenities, true) ? 'checked' : ''; echo <<<'HTML'
>
                <span>Buffet sáng</span>
              </label>
              <label class="filter-pill-item">
                <input type="checkbox" name="amenity[]" value="balcony" 
HTML;
echo in_array('balcony', $selectedAmenities, true) ? 'checked' : ''; echo <<<'HTML'
>
                <span>Ban công riêng</span>
              </label>
              <label class="filter-pill-item">
                <input type="checkbox" name="amenity[]" value="bathtub" 
HTML;
echo in_array('bathtub', $selectedAmenities, true) ? 'checked' : ''; echo <<<'HTML'
>
                <span>Bồn tắm / Jacuzzi</span>
              </label>
              <label class="filter-pill-item">
                <input type="checkbox" name="amenity[]" value="wifi" 
HTML;
echo in_array('wifi', $selectedAmenities, true) ? 'checked' : ''; echo <<<'HTML'
>
                <span>Wifi tốc độ cao</span>
              </label>
            </div>
          </div>
        </div>
      </form>
    </section>

    <!-- CATALOG DANH SÁCH 3 CỘT -->
    <main class="rooms-catalog">
      
HTML;
if ($hasDateFilter || $guests > 0): echo <<<'HTML'
        <div class="rooms-date-banner">
          <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
            <strong style="display: inline-flex; align-items: center; gap: 5px;">
HTML;
echo luxury_icon('search', 15); echo <<<'HTML'
 Kết quả tìm phòng trống:</strong>
            
HTML;
if ($hasDateFilter): echo '              <span>Nhận phòng <strong>';
echo e(format_date($checkin)); echo '</strong> &rarr; Trả phòng <strong>';
echo e(format_date($checkout)); echo <<<'HTML'
</strong></span>
            
HTML;
endif; echo '            ';
if ($guests > 0): echo '              <span>';
echo $hasDateFilter ? ' · ' : ''; echo 'Tối thiểu <strong>';
echo (int)$guests; echo <<<'HTML'
 khách</strong></span>
            
HTML;
endif; echo <<<'HTML'
          </div>
          <a href="rooms.php" class="btn btn-outline btn-sm" style="font-size: 12px; padding: 4px 10px;">Xóa tìm kiếm ngày</a>
        </div>
      
HTML;
endif; echo <<<'HTML'
      <div class="rooms-catalog-header">
        <p>Hiển thị <strong id="rooms-count-display">
HTML;
echo $initialVisibleCount; echo <<<'HTML'
</strong> hạng phòng trong Private Collection</p>
      </div>

      <div class="rooms-grid">
        
HTML;
if (!empty($rooms)): echo '          ';
foreach ($rooms as $room): echo '            ';
              $roomImg = get_room_image($room['thumbnail']);
              $priceVal = (float)($room['sale_price'] ?? $room['price']);
              $priceStr = format_currency($priceVal);
              $roomStatus = (int)($room['status'] ?? 1);
              $totalInv = (int)($room['total_rooms'] ?? 1);
              $reservedInv = (int)($room['reserved_rooms'] ?? 0);

              // Determine category key
              $cSlug = strtolower($room['category_slug'] ?? '');
              $typeKey = $cSlug !== '' ? $cSlug : 'other';
              if (str_contains($cSlug, 'president')) {
                  $typeKey = 'president';
              } elseif (str_contains($cSlug, 'suite')) {
                  $typeKey = 'suite';
              } elseif (str_contains($cSlug, 'deluxe')) {
                  $typeKey = 'deluxe';
              } elseif (str_contains($cSlug, 'standard')) {
                  $typeKey = 'standard';
              }

              $hasSale = !empty($room['sale_price']) && (float)$room['sale_price'] < (float)$room['price'];
              $discountRatio = ($hasSale && (float)$room['price'] > 0)
                  ? (((float)$room['price'] - (float)$room['sale_price']) / (float)$room['price'])
                  : 0.0;

              if ($roomStatus === 0) {
                  $badge = 'Đang Bảo Trì';
              } elseif ($roomStatus === 2) {
                  $badge = 'Đang Có Khách';
              } elseif ($typeKey === 'president') {
                  $badge = 'Hoàng Gia VIP';
              } elseif ($typeKey === 'suite') {
                  $badge = 'Thượng Hạng';
              } elseif ($discountRatio >= 0.15) {
                  $badge = 'Ưu Đãi Đặc Biệt';
              } elseif ($typeKey === 'deluxe') {
                  $badge = 'Được Yêu Thích';
              } elseif ($typeKey === 'standard') {
                  $badge = 'Tiêu Chuẩn 5 Sao';
              } else {
                  $badge = $room['category_name'] ?? '5 Sao';
              }

              // Amenities directly from room_specifications
              $amenitiesList = $room['amenity_keys'] ?? [];
              $amenitiesAttr = implode(' ', $amenitiesList);
              $amenitiesVnText = implode(' ', $room['amenities'] ?? []);

              $detailUrl = 'room-detail.php?' . http_build_query(array_merge(['id' => (int)$room['room_id']], $detailQueryParams));

              $searchPayload = mb_strtolower(
                  $room['room_name'] . ' ' .
                  $room['room_number'] . ' ' .
                  ($room['category_name'] ?? '') . ' ' .
                  ($room['short_description'] ?? '') . ' ' .
                  ($room['view_direction'] ?? '') . ' ' .
                  ($room['bed_type'] ?? '') . ' ' .
                  $amenitiesVnText,
                  'UTF-8'
              );
              $isInitiallyVisible = isset($initialMatchedIds[(int)$room['room_id']]);
            echo <<<'HTML'
            <article class="room-card"
                     style="
HTML;
echo $isInitiallyVisible ? '' : 'display: none;'; echo <<<'HTML'
"
                     data-id="
HTML;
echo (int)$room['room_id']; echo <<<'HTML'
"
                     data-type="
HTML;
echo e($typeKey); echo <<<'HTML'
"
                     data-category-slug="
HTML;
echo e($cSlug); echo <<<'HTML'
"
                     data-price="
HTML;
echo (int)$priceVal; echo <<<'HTML'
"
                     data-amenities="
HTML;
echo e($amenitiesAttr); echo <<<'HTML'
"
                     data-detail-url="
HTML;
echo e($detailUrl); echo <<<'HTML'
"
                     data-desc="
HTML;
echo e($room['short_description'] ?? 'Không gian nghỉ ngơi thư thái với tầm nhìn tuyệt đẹp và tiện nghi 5 sao đẳng cấp.'); echo <<<'HTML'
"
                     data-search="
HTML;
echo e($searchPayload); echo <<<'HTML'
">
              <div class="room-card-img-wrap">
                <img src="
HTML;
echo e($roomImg); echo '" alt="';
echo e($room['room_name']); echo <<<'HTML'
" class="room-card-img" loading="lazy">
                <span class="room-card-badge">
HTML;
echo e($badge); echo <<<'HTML'
</span>
              </div>
              <div class="room-card-body">
                <h3 class="room-card-title"><a href="
HTML;
echo e($detailUrl); echo '">';
echo e($room['room_name']); echo <<<'HTML'
</a></h3>
                <div class="room-card-meta">
                  <span>
HTML;
echo e((string)($room['area'] ?? 35)); echo <<<'HTML'
m²</span>
                  <span aria-hidden="true">·</span>
                  <span>
HTML;
echo e($room['bed_type'] ?? '1 Giường King'); echo <<<'HTML'
</span>
                  <span aria-hidden="true">·</span>
                  <span>
HTML;
echo e((string)($room['capacity'] ?? 2)); echo <<<'HTML'
 Khách</span>
                </div>
                <div class="room-card-footer">
                  <div class="room-card-price">
HTML;
echo e($priceStr); echo <<<'HTML'
 <small>/ đêm</small></div>
                  <a href="
HTML;
echo e($detailUrl); echo <<<'HTML'
" class="room-card-cta">Xem phòng &rarr;</a>
                </div>
              </div>
            </article>
          
HTML;
endforeach; echo '        ';
endif; echo <<<'HTML'

        <!-- Empty state khi không khớp bộ lọc -->
        <div id="no-rooms-message" style="display: 
HTML;
echo ($initialVisibleCount === 0) ? 'block' : 'none'; echo <<<'HTML'
; grid-column: 1 / -1; background: #fff; padding: 50px 30px; text-align: center; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
          <div style="margin-bottom: 14px; display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 16px; background: rgba(184, 134, 29, 0.08); border: 1px solid rgba(184, 134, 29, 0.25);">
HTML;
echo luxury_icon('search', 30); echo <<<'HTML'
</div>
          <h3 style="color: var(--primary-color); margin-bottom: 8px;">Không tìm thấy phòng phù hợp</h3>
          <p style="color: var(--gray-color); margin-bottom: 22px; font-size: 14.5px;">Vui lòng thử điều chỉnh lại từ khóa, khoảng giá hoặc chọn thêm hạng phòng khác.</p>
          <button type="button" onclick="document.getElementById('reset-filter-btn').click();" class="btn btn-gold">Xem Tất Cả Phòng</button>
        </div>
      </div>
    </main>

  </div>

  <!-- THANH CAM KẾT ĐẶC QUYỀN 4 CỘT DƯỚI ĐÁY -->
  <div class="container">
    <div class="hotel-guarantee-bar">
      <div class="hotel-guarantee-grid">
        <div class="hotel-guarantee-item">
          <div class="icon">
HTML;
echo luxury_icon('diamond', 24); echo <<<'HTML'
</div>
          <div>
            <h4>Giá Tốt Nhất Trực Tiếp</h4>
            <p>Cam kết giá ưu đãi nhất khi đặt trực tiếp tại website của khách sạn.</p>
          </div>
        </div>
        <div class="hotel-guarantee-item">
          <div class="icon">
HTML;
echo luxury_icon('coffee', 24); echo <<<'HTML'
</div>
          <div>
            <h4>Buffet Sáng 5 Sao</h4>
            <p>Tặng kèm buffet sáng quốc tế thịnh soạn tại nhà hàng sang trọng.</p>
          </div>
        </div>
        <div class="hotel-guarantee-item">
          <div class="icon">
HTML;
echo luxury_icon('shield', 24); echo <<<'HTML'
</div>
          <div>
            <h4>Hủy Phòng Linh Hoạt</h4>
            <p>Hỗ trợ đổi ngày hoặc hủy phòng hoàn toàn miễn phí trước 24 giờ.</p>
          </div>
        </div>
        <div class="hotel-guarantee-item">
          <div class="icon">
HTML;
echo luxury_icon('crown', 24); echo <<<'HTML'
</div>
          <div>
            <h4>Phục Vụ Quản Gia 24/7</h4>
            <p>Đội ngũ lễ tân và nhân viên chăm sóc sẵn sàng hỗ trợ bạn bất kỳ lúc nào.</p>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const keywordInput = document.getElementById('filter-keyword');
  const typeCheckboxes = document.querySelectorAll('input[name="type[]"]');
  const priceRadios = document.querySelectorAll('input[name="price"]');
  const amenityCheckboxes = document.querySelectorAll('input[name="amenity[]"]');
  const sortSelect = document.getElementById('sort-select');
  const roomCards = Array.from(document.querySelectorAll('.room-card'));
  const countDisplay = document.getElementById('rooms-count-display');
  const noRoomsBox = document.getElementById('no-rooms-message');
  const resetBtn = document.getElementById('reset-filter-btn');
  const roomsGrid = document.querySelector('.rooms-grid');

  const filterForm = document.getElementById('room-filter-form');
  let activeExactSlugs = (filterForm && filterForm.dataset.exactSlugs)
    ? filterForm.dataset.exactSlugs.split(',').map(s => s.trim().toLowerCase()).filter(Boolean)
    : [];

  function foldText(str) {
    return String(str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function applyFilters() {
    const kw = (keywordInput ? foldText(keywordInput.value) : '');

    const checkedTypes = Array.from(typeCheckboxes).filter(cb => cb.checked).map(cb => cb.value);
    const allowAllTypes = (checkedTypes.length === typeCheckboxes.length);

    const selectedPriceRadio = Array.from(priceRadios).find(r => r.checked);
    const priceVal = selectedPriceRadio ? selectedPriceRadio.value : 'all';

    const checkedAmenities = Array.from(amenityCheckboxes).filter(cb => cb.checked).map(cb => cb.value);

    let visibleCount = 0;

    roomCards.forEach(card => {
      const cardType = card.dataset.type || '';
      const cardCatSlug = (card.dataset.categorySlug || '').toLowerCase();
      const cardPrice = parseFloat(card.dataset.price) || 0;
      const cardAmenities = (card.dataset.amenities || '').split(' ');
      const cardSearch = foldText((card.dataset.search || '') + ' ' + (card.querySelector('.room-card-title')?.textContent || ''));

      // 1. Keyword check (multi-word matching)
      let matchKeyword = true;
      if (kw) {
        const words = kw.split(' ').filter(Boolean);
        matchKeyword = words.every(word => cardSearch.includes(word));
      }

      // 2. Type check (respect exact subcategory/custom slug filter until user changes type checkboxes)
      let matchType;
      if (activeExactSlugs.length > 0) {
        matchType = activeExactSlugs.some(sl => cardCatSlug === sl);
      } else {
        matchType = allowAllTypes || checkedTypes.includes(cardType);
      }

      // 3. Price check
      let matchPrice = true;
      if (priceVal === 'under-1m') {
        matchPrice = (cardPrice < 1000000);
      } else if (priceVal === '1m-2m') {
        matchPrice = (cardPrice >= 1000000 && cardPrice <= 2500000);
      } else if (priceVal === 'over-2.5m') {
        matchPrice = (cardPrice > 2500000);
      }

      // 4. Amenities check (must match all checked amenities)
      let matchAmenities = true;
      if (checkedAmenities.length > 0) {
        for (const am of checkedAmenities) {
          if (!cardAmenities.includes(am)) {
            matchAmenities = false;
            break;
          }
        }
      }

      if (matchKeyword && matchType && matchPrice && matchAmenities) {
        card.style.display = 'flex';
        card.classList.add('revealed');
        visibleCount++;
      } else {
        card.style.display = 'none';
      }
    });

    if (countDisplay) {
      countDisplay.textContent = visibleCount;
    }

    if (noRoomsBox) {
      noRoomsBox.style.display = (visibleCount === 0) ? 'block' : 'none';
    }
  }

  // Real-time Event Listeners (Bấm là có phản hồi ngay lập tức 0.01s)
  if (keywordInput) {
    let debounceTimer;
    keywordInput.addEventListener('input', function() {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(applyFilters, 150);
    });
  }

  typeCheckboxes.forEach(cb => cb.addEventListener('change', function() {
    activeExactSlugs = [];
    applyFilters();
  }));
  priceRadios.forEach(rb => rb.addEventListener('change', applyFilters));
  amenityCheckboxes.forEach(cb => cb.addEventListener('change', applyFilters));

  // Sắp xếp giá Client-side tức thì
  if (sortSelect) {
    sortSelect.addEventListener('change', function() {
      const mode = this.value;
      const hiddenSort = document.getElementById('filter-sort-hidden');
      if (hiddenSort) hiddenSort.value = mode;
      const sorted = roomCards.slice().sort((a, b) => {
        const pA = parseFloat(a.dataset.price) || 0;
        const pB = parseFloat(b.dataset.price) || 0;
        return mode === 'price-desc' ? pB - pA : pA - pB;
      });
      sorted.forEach(card => roomsGrid.appendChild(card));
      if (noRoomsBox) roomsGrid.appendChild(noRoomsBox);
    });
  }

  // Nút đặt lại bộ lọc
  if (resetBtn) {
    resetBtn.addEventListener('click', function(e) {
      e.preventDefault();
      if (window.location.search && window.location.search.length > 1) {
        window.location.href = 'rooms.php';
        return;
      }
      if (keywordInput) keywordInput.value = '';
      activeExactSlugs = [];
      typeCheckboxes.forEach(cb => cb.checked = true);
      const allPrice = document.querySelector('input[name="price"][value="all"]');
      if (allPrice) allPrice.checked = true;
      amenityCheckboxes.forEach(cb => {
        cb.checked = false;
      });
      applyFilters();
    });
  }
});
</script>


HTML;
require_once __DIR__ . '/includes/footer.php'; 
<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/functions.php';

$page = isset($_GET['page']) ? request_string($_GET, 'page') : null;
if ($page !== null && $page !== '' && !in_array($page, ['home', 'index'], true)) {
    $routes = [
        'rooms'           => __DIR__ . '/rooms.php',
        'room-detail'     => __DIR__ . '/room-detail.php',
        'booking'         => __DIR__ . '/booking.php',
        'booking-success' => __DIR__ . '/booking-success.php',
        'check-booking'   => __DIR__ . '/check-booking.php',
        'services'        => __DIR__ . '/services.php',
        'about'           => __DIR__ . '/about.php',
        'contact'         => __DIR__ . '/contact.php',
    ];
    if (isset($routes[$page]) && file_exists($routes[$page])) {
        require_once $routes[$page];
        exit;
    }
    http_response_code(404);
    $activeNav = '';
    $pageTitle = '404 - Không Tìm Thấy Trang - Grand Hotel';
    $customCss = 'assets/css/style-home.css';
    require_once __DIR__ . '/includes/header.php';
    echo <<<'HTML'
    <main class="container" style="padding: 80px 20px; text-align: center;">
      <div style="max-width: 560px; margin: 0 auto; background: #fdfcf9; padding: 48px 32px; border-radius: var(--radius-lg); border: 1px solid rgba(184, 150, 90, 0.25); box-shadow: var(--shadow);">
        <div style="font-size: 48px; font-weight: 700; color: var(--secondary-color); margin-bottom: 10px;">404</div>
        <h1 style="font-size: 26px; color: var(--primary-color); margin-bottom: 12px;">Không Tìm Thấy Trang</h1>
        <p style="color: var(--gray-color); font-size: 14.5px; margin-bottom: 26px; line-height: 1.65;">
          Đường dẫn hoặc trang bạn yêu cầu không tồn tại trên hệ thống Grand Hotel.
        </p>
        <a href="index.php" class="btn btn-gold">Quay Về Trang Chủ</a>
      </div>
    </main>
    
HTML;
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$featuredRooms = get_featured_rooms(3);

$activeNav = 'index';
$pageTitle = 'Grand Hotel - Khách Sạn Nghỉ Dưỡng 5 Sao Quốc Tế';
$customCss = 'assets/css/style-home.css';

require_once __DIR__ . '/includes/header.php';
echo <<<'HTML'

  <main>

    <section class="hero-section">
      <div class="container hero-content">
        <span class="hero-eyebrow">★★★★★ · SAIGON LUXURY SANCTUARY</span>
        <h1>TRẢI NGHIỆM NGHỈ DƯỠNG<br>ĐẲNG CẤP 5 SAO</h1>
        <p>Kiến tạo không gian nghỉ dưỡng đỉnh cao kết hợp tinh tế giữa phong cách tân cổ điển Châu Âu và lòng hiếu khách Á Đông ngay tại trung tâm thành phố.</p>
        <div class="hero-cta-group">
          <a href="#about-intro" class="btn btn-gold">Khám Phá Grand Hotel</a>
          <a href="rooms.php" class="btn btn-outline hero-btn-secondary">Xem Hạng Phòng</a>
        </div>
      </div>
    </section>

    <section class="hero-search-dock">
      <div class="container">
        <div class="search-bar-wrapper" id="search-bar">
          <form action="rooms.php" method="GET" class="quick-search-form">
            <div class="form-group-item">
              <label for="check-in">Ngày nhận phòng</label>
              <input type="date" id="check-in" name="checkin" required min="
HTML;
echo date('Y-m-d'); echo '" value="';
echo date('Y-m-d'); echo <<<'HTML'
">
            </div>
            <div class="form-group-item">
              <label for="check-out">Ngày trả phòng</label>
              <input type="date" id="check-out" name="checkout" required min="
HTML;
echo date('Y-m-d', strtotime('+1 day')); echo '" value="';
echo date('Y-m-d', strtotime('+2 days')); echo <<<'HTML'
">
            </div>
            <div class="form-group-item">
              <label for="room-type">Hạng phòng</label>
              <select id="room-type" name="type">
                <option value="">Tất cả hạng phòng</option>
                <option value="standard">Standard Cozy Single</option>
                <option value="deluxe">Deluxe City / Ocean View</option>
                <option value="suite">Executive Suite</option>
                <option value="president">President Suite</option>
              </select>
            </div>
            <div class="form-group-item">
              <label for="guests">Số khách</label>
              <select id="guests" name="guests">
                <option value="1">1 Khách</option>
                <option value="2" selected>2 Khách</option>
                <option value="3">3 Khách</option>
                <option value="4">4 Khách (Gia đình)</option>
                <option value="5">5 Khách</option>
                <option value="6">6 Khách (Gia đình lớn)</option>
                <option value="7">7 Khách</option>
                <option value="8">8 Khách (Nhóm / Gia đình)</option>
                <option value="9">9 Khách</option>
                <option value="10">10 Khách (Đoàn)</option>
                <option value="11">11 Khách</option>
                <option value="12">12 Khách (Đoàn lớn)</option>
              </select>
            </div>
            <button type="submit" class="btn btn-gold btn-search">Tìm Phòng Trống</button>
          </form>
        </div>
      </div>
    </section>

    <section class="home-about-section" id="about-intro">
      <div class="container home-about-grid">
        <div class="home-about-text">
          <span class="section-subtitle">VỀ CHÚNG TÔI</span>
          <h2>Không Gian Nghỉ Dưỡng Thượng Lưu Giữa Lòng Đô Thị</h2>
          <p>Được thành lập từ năm 2010, Grand Hotel tự hào là một trong những biểu tượng khách sạn nghỉ dưỡng 5 sao chuẩn quốc tế hàng đầu. Với sứ mệnh mang lại những trải nghiệm lưu trú vô giá, chúng tôi chăm chút từng đường nét kiến trúc tân cổ điển, tiện nghi thông minh cho tới phong thái phục vụ chuẩn mực.</p>
          <p>Mỗi căn phòng tại Grand Hotel mở ra tầm nhìn bao quát chân trời thành phố, giúp bạn tận hưởng trọn vẹn từng khoảnh khắc thư thái sau những giờ làm việc hay du ngoạn.</p>

          <div class="about-features-list">
            <div class="about-feature-item">
              <span class="icon">
HTML;
echo luxury_icon('sparkles', 18); echo <<<'HTML'
</span>
              <span>Kiến Trúc Tân Cổ Điển Sang Trọng</span>
            </div>
            <div class="about-feature-item">
              <span class="icon">
HTML;
echo luxury_icon('crown', 18); echo <<<'HTML'
</span>
              <span>Dịch Vụ Quản Gia &amp; Lễ Tân 24/7</span>
            </div>
            <div class="about-feature-item">
              <span class="icon">
HTML;
echo luxury_icon('utensils', 18); echo <<<'HTML'
</span>
              <span>Ẩm Thực Fine-Dining Michelin</span>
            </div>
            <div class="about-feature-item">
              <span class="icon">
HTML;
echo luxury_icon('map-pin', 18); echo <<<'HTML'
</span>
              <span>Tọa Lạc Trung Tâm Đắc Địa</span>
            </div>
          </div>

          <div class="about-stats-row">
            <div class="about-stat-item">
              <div class="stat-num">150+</div>
              <div class="stat-label">Phòng Nghỉ & Suite</div>
            </div>
            <div class="about-stat-item">
              <div class="stat-num">98.5%</div>
              <div class="stat-label">Khách Hàng Hài Lòng</div>
            </div>
            <div class="about-stat-item">
              <div class="stat-num">15 Năm</div>
              <div class="stat-label">Uy Tín Dẫn Đầu</div>
            </div>
            <div class="about-stat-item">
              <div class="stat-num">24/7</div>
              <div class="stat-label">Phục Vụ Tận Tâm</div>
            </div>
          </div>

          <div style="display: flex; gap: 14px; flex-wrap: wrap;">
            <a href="about.php" class="btn btn-primary">Tìm Hiểu Thêm Về Khách Sạn &rarr;</a>
            <a href="contact.php" class="btn btn-outline">Liên Hệ Đặt Chỗ</a>
          </div>
        </div>

        <div class="about-img-box">
          <img src="assets/images/about.jpg" alt="Không gian sang trọng Grand Hotel" class="about-main-img">
          <div class="about-award-badge">
            <strong>TOP 10 NGHỈ DƯỠNG</strong>
            <span>Khách sạn sang trọng hàng đầu Việt Nam 2026 do Hiệp hội Du lịch vinh danh</span>
          </div>
        </div>
      </div>
    </section>

    <section class="featured-rooms-section">
      <div class="container">
        <div class="section-title-wrap">
          <span class="section-subtitle">LỰA CHỌN NỔI BẬT</span>
          <h2 class="section-title">Hạng Phòng Được Yêu Thích Nhất</h2>
        </div>

        <div class="featured-rooms-grid">
          
HTML;
if (!empty($featuredRooms)): echo '            ';
foreach ($featuredRooms as $index => $room): echo '              ';
                $badge = ($index === 0) ? 'Phổ Biến Nhất' : (($index === 1) ? 'Doanh Nhân' : 'Thượng Hạng');
                $roomImg = get_room_image($room['thumbnail']);
                $priceShow = format_currency($room['sale_price'] ?? $room['price']);
              echo <<<'HTML'
              <article class="home-room-card"
                       data-id="
HTML;
echo (int)$room['room_id']; echo <<<'HTML'
"
                       data-price="
HTML;
echo (int)($room['sale_price'] ?? $room['price'] ?? 0); echo <<<'HTML'
"
                       data-detail-url="room-detail.php?id=
HTML;
echo (int)$room['room_id']; echo <<<'HTML'
">
                <div class="home-room-img-wrap">
                  <img src="
HTML;
echo e($roomImg); echo '" alt="';
echo e($room['room_name']); echo <<<'HTML'
" class="home-room-img">
                  <span class="home-room-badge">
HTML;
echo e($badge); echo <<<'HTML'
</span>
                </div>
                <div class="home-room-body">
                  <h3 class="home-room-title"><a href="room-detail.php?id=
HTML;
echo (int)$room['room_id']; echo '">';
echo e($room['room_name']); echo <<<'HTML'
</a></h3>
                  <div class="home-room-features">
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
                  <div class="home-room-footer">
                    <div class="home-room-price">
HTML;
echo e($priceShow); echo <<<'HTML'
 <span>/ đêm</span></div>
                    <a href="room-detail.php?id=
HTML;
echo (int)$room['room_id']; echo <<<'HTML'
" class="room-card-cta">Xem phòng &rarr;</a>
                  </div>
                </div>
              </article>
            
HTML;
endforeach; echo '          ';
else: echo <<<'HTML'
            <p style="text-align: center; color: var(--gray-color); grid-column: 1 / -1;">Đang tải danh sách phòng từ cơ sở dữ liệu...</p>
          
HTML;
endif; echo <<<'HTML'
        </div>

        <div style="text-align: center;">
          <a href="rooms.php" class="btn btn-primary" style="padding: 14px 32px;">Xem Toàn Bộ Danh Sách Phòng &rarr;</a>
        </div>
      </div>
    </section>

    <section class="amenities-section">
      <div class="container">
        <div class="section-title-wrap section-title-light">
          <span class="section-subtitle">DỊCH VỤ TIỆN ÍCH</span>
          <h2 class="section-title">Đặc Quyền Nghỉ Dưỡng Hoàn Hảo</h2>
        </div>
        <div class="amenities-grid">
          <a href="services.php" class="amenity-card">
            <img src="assets/images/service-pool.jpg" alt="Hồ bơi vô cực tầng thượng Grand Hotel" class="amenity-card-img">
            <div class="amenity-card-overlay">
              <span class="amenity-tag-eyebrow">SKYLINE POOL · TẦNG 25</span>
              <h3>Hồ Bơi Vô Cực</h3>
              <p>Tầm nhìn toàn cảnh thành phố trên tầng cao, nước ấm 4 mùa cùng quầy bar cocktail phục vụ tại chỗ.</p>
            </div>
          </a>
          <a href="services.php" class="amenity-card">
            <img src="assets/images/service-food.jpg" alt="Nhà hàng ẩm thực Fine Dining Imperial" class="amenity-card-img">
            <div class="amenity-card-overlay">
              <span class="amenity-tag-eyebrow">IMPERIAL DINING</span>
              <h3>Ẩm Thực Fine Dining</h3>
              <p>Bữa sáng buffet chuẩn 5 sao và thực đơn ẩm thực Á - Âu thượng hạng từ các bếp trưởng quốc tế.</p>
            </div>
          </a>
          <a href="services.php" class="amenity-card">
            <img src="assets/images/service-spa.jpg" alt="The Lotus Spa và trị liệu hoàng gia" class="amenity-card-img">
            <div class="amenity-card-overlay">
              <span class="amenity-tag-eyebrow">THE LOTUS WELLNESS</span>
              <h3>Spa &amp; Trị Liệu Hoàng Gia</h3>
              <p>Liệu pháp xoa bóp thảo dược thiên nhiên độc quyền giúp phục hồi thể chất và xua tan căng thẳng.</p>
            </div>
          </a>
          <a href="services.php" class="amenity-card">
            <img src="assets/images/service-car.jpg" alt="Dịch vụ đưa đón xe sang VIP" class="amenity-card-img">
            <div class="amenity-card-overlay">
              <span class="amenity-tag-eyebrow">CHAUFFEUR 24/7</span>
              <h3>Đưa Đón Xe Sang VIP</h3>
              <p>Dàn xe limousine sang trọng đưa đón tận nơi từ sân bay hoặc theo lộ trình yêu cầu 24/7.</p>
            </div>
          </a>
        </div>
      </div>
    </section>

    <section class="testimonials-section">
      <div class="container">
        <div class="section-title-wrap">
          <span class="section-subtitle">TRẢI NGHIỆM THƯỢNG KHÁCH</span>
          <h2 class="section-title">Khách Hàng Nói Gì Về Chúng Tôi</h2>
        </div>

        <div class="testimonials-grid">
          <div class="testimonial-card">
            <div>
              <div class="testimonial-rating">★★★★★</div>
              <p class="testimonial-quote">"Kỳ nghỉ tuyệt vời nhất của gia đình tôi. Phòng Executive Suite rất rộng rãi, view ngắm hoàng hôn cực đẹp. Đội ngũ nhân viên phục vụ chu đáo ngoài mong đợi."</p>
            </div>
            <div class="testimonial-author">
              <div>
                <strong>Nguyễn Hoàng Long</strong>
                <span>Doanh nhân - Khách công tác</span>
              </div>
            </div>
          </div>

          <div class="testimonial-card">
            <div>
              <div class="testimonial-rating">★★★★★</div>
              <p class="testimonial-quote">"Hệ thống đặt phòng trực tuyến rất trực quan, kiểm tra lịch trống theo ngày rất thuận tiện. Bữa sáng tại nhà hàng chuẩn 5 sao quốc tế, đồ ăn tươi ngon và phong phú."</p>
            </div>
            <div class="testimonial-author">
              <div>
                <strong>Trần Bích Ngọc</strong>
                <span>Khách du lịch cá nhân</span>
              </div>
            </div>
          </div>

          <div class="testimonial-card">
            <div>
              <div class="testimonial-rating">★★★★★</div>
              <p class="testimonial-quote">"Không gian yên tĩnh, cách âm hoàn hảo giữa trung tâm náo nhiệt. Hồ bơi vô cực và dịch vụ spa làm tôi thực sự ấn tượng. Nhất định sẽ quay lại mỗi khi đến đây."</p>
            </div>
            <div class="testimonial-author">
              <div>
                <strong>David Robertson</strong>
                <span>Chuyên gia tư vấn quốc tế</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

  </main>


HTML;
require_once __DIR__ . '/includes/footer.php'; 
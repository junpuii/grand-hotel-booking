<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/functions.php';

$activeNav = 'services';
$pageTitle = 'Dịch Vụ Tiện Ích - Grand Hotel';
$customCss = 'assets/css/style-rooms.css';

$services = get_all_services();
$totalRoomsCount = count_public_rooms();

require_once __DIR__ . '/includes/header.php';
echo <<<'HTML'

  <section class="page-banner page-banner-editorial">
    <div class="container">
      <span class="banner-eyebrow">BESPOKE EXPERIENCES</span>
      <h1>DỊCH VỤ & TIỆN ÍCH ĐẲNG CẤP</h1>
      <p>Nâng tầm kỳ nghỉ của quý khách với những trải nghiệm được tuyển chọn chuẩn 5 sao quốc tế</p>
    </div>
  </section>

  <main class="container">
    <div class="services-zigzag-list">

      
HTML;
if (!empty($services)): echo '        ';
foreach ($services as $idx => $srv): echo '          ';
            $srvImg = get_service_image($srv['image'] ?? null, (string)($srv['slug'] ?? ''));
            $contactHref = 'contact.php?subject=' . urlencode('Đăng ký dịch vụ: ' . ($srv['service_name'] ?? 'Dịch vụ 5 sao'));
            $numLabel = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
          echo <<<'HTML'
          <article class="service-item-card">
            <div class="service-item-media">
              <img src="
HTML;
echo e($srvImg); echo '" alt="';
echo e($srv['service_name']); echo <<<'HTML'
" class="service-item-img">
            </div>
            <div class="service-item-content">
              <span class="service-item-eyebrow">
HTML;
echo e($numLabel); echo <<<'HTML'
 · GRAND PRIVILEGE</span>
              <h3>
HTML;
echo e($srv['service_name']); echo <<<'HTML'
</h3>
              <p class="service-item-desc">
HTML;
echo e($srv['description']); echo <<<'HTML'
</p>
              <div class="service-item-price">
HTML;
echo e($srv['price_text']); echo <<<'HTML'
</div>
              <a href="
HTML;
echo e($contactHref); echo <<<'HTML'
" class="btn btn-outline">Liên Hệ Đặt Dịch Vụ &rarr;</a>
            </div>
          </article>
        
HTML;
endforeach; echo '      ';
else: echo <<<'HTML'
        <article class="service-item-card">
          <div class="service-item-media">
            <img src="assets/images/service-pool.jpg" alt="Hồ bơi vô cực" class="service-item-img">
          </div>
          <div class="service-item-content">
            <span class="service-item-eyebrow">01 · SKYLINE SANCTUARY</span>
            <h3>Hồ Bơi Vô Cực Tầng Thượng</h3>
            <p class="service-item-desc">Tọa lạc tại tầng 25 với tầm nhìn 360 độ ngắm trọn thành phố. Phục vụ cocktail và mocktail tại quầy bar bên hồ bơi từ 06:00 đến 22:00 hàng ngày.</p>
            <div class="service-item-price">Miễn phí cho khách lưu trú</div>
            <a href="contact.php?subject=
HTML;
echo urlencode('Đăng ký dịch vụ: Hồ Bơi Vô Cực Tầng Thượng'); echo <<<'HTML'
" class="btn btn-outline">Đăng Ký Sử Dụng &rarr;</a>
          </div>
        </article>

        <article class="service-item-card">
          <div class="service-item-media">
            <img src="assets/images/service-spa.jpg" alt="Spa & Massage" class="service-item-img">
          </div>
          <div class="service-item-content">
            <span class="service-item-eyebrow">02 · WELLNESS &amp; RETREAT</span>
            <h3>The Lotus Spa &amp; Wellness</h3>
            <p class="service-item-desc">Liệu trình trị liệu bấm huyệt cổ truyền kết hợp tinh dầu thảo mộc cao cấp, phòng xông hơi đá muối Himalaya giúp tái tạo năng lượng hoàn hảo.</p>
            <div class="service-item-price">Từ 450.000đ / liệu trình</div>
            <a href="contact.php?subject=
HTML;
echo urlencode('Đăng ký dịch vụ: The Lotus Spa & Wellness'); echo <<<'HTML'
" class="btn btn-outline">Đặt Lịch Spa &rarr;</a>
          </div>
        </article>

        <article class="service-item-card">
          <div class="service-item-media">
            <img src="assets/images/service-food.jpg" alt="Nhà hàng 5 sao" class="service-item-img">
          </div>
          <div class="service-item-content">
            <span class="service-item-eyebrow">03 · IMPERIAL FINE DINING</span>
            <h3>Nhà Hàng Ẩm Thực Imperial</h3>
            <p class="service-item-desc">Thực đơn phong phú từ các món hải sản tươi sống, bò Wagyu nướng than hồng cho tới các món truyền thống Việt Nam chuẩn vị hoàng cung.</p>
            <div class="service-item-price">Buffet sáng tặng kèm theo phòng</div>
            <a href="contact.php?subject=
HTML;
echo urlencode('Đăng ký dịch vụ: Nhà Hàng Ẩm Thực Imperial'); echo <<<'HTML'
" class="btn btn-outline">Đặt Bàn Trước &rarr;</a>
          </div>
        </article>

        <article class="service-item-card">
          <div class="service-item-media">
            <img src="assets/images/service-car.jpg" alt="Đưa đón sân bay" class="service-item-img">
          </div>
          <div class="service-item-content">
            <span class="service-item-eyebrow">04 · PRIVATE CHAUFFEUR</span>
            <h3>Xe Đưa Đón Sân Bay Cao Cấp</h3>
            <p class="service-item-desc">Đội xe Mercedes &amp; Sedona đời mới với tài xế riêng chu đáo, đón khách đúng giờ tại sân bay Tân Sơn Nhất về khách sạn an toàn, tiện lợi.</p>
            <div class="service-item-price">Từ 350.000đ / chuyến</div>
            <a href="contact.php?subject=
HTML;
echo urlencode('Đăng ký dịch vụ: Xe Đưa Đón Sân Bay Cao Cấp'); echo <<<'HTML'
" class="btn btn-outline">Đặt Xe Đưa Đón &rarr;</a>
          </div>
        </article>
      
HTML;
endif; echo <<<'HTML'

    </div>

    <!-- Gói Nghỉ Dưỡng Đặc Quyền (DesignBookmark Plan Switch) -->
    
HTML;
      $pkgConfig = [
          'digits'   => 4,
          'defaultB' => true,
          'a' => [
              'value'    => 2800,
              'unit'     => 'k /đêm',
              'bill'     => 'Giảm 150.000đ · Hủy miễn phí trước 24h',
              'badge'    => 'Giá tiêu chuẩn',
              'cta'      => 'Chọn Gói Tiêu Chuẩn',
              'doneText' => 'Đang chuyển tới chọn phòng...',
              'href'     => 'rooms.php',
          ],
          'b' => [
              'value'    => 2240,
              'unit'     => 'k /đêm',
              'bill'     => 'Mã GRAND2026 (-20%, tối thiểu 150k)',
              'badge'    => 'Tiết kiệm 20%',
              'cta'      => 'Đặt Với Mã GRAND2026 (-20%)',
              'doneText' => 'Đã áp dụng mã GRAND2026!',
              'href'     => 'booking.php?coupon_code=GRAND2026',
          ],
      ];
    echo <<<'HTML'
    <section class="db-package-showcase" aria-label="Gói nghỉ dưỡng đặc quyền">
      <div class="db-package-copy">
        <span class="section-subtitle">STAYCATION PACKAGE</span>
        <h2>Chọn Gói Nghỉ Dưỡng Phù Hợp Với Kỳ Nghỉ Của Bạn</h2>
        <p>Chuyển đổi nhanh giữa giá trực tuyến tiêu chuẩn (tự động giảm 150.000đ) hoặc áp dụng mã <strong>GRAND2026</strong> để được giảm 20% tiền phòng (tối thiểu 150.000đ). Hỗ trợ hủy miễn phí trước 24 giờ.</p>
        <a href="rooms.php" class="btn btn-outline btn-sm">Khám Phá 
HTML;
echo (int)$totalRoomsCount; echo <<<'HTML'
 Hạng Phòng &rarr;</a>
      </div>
      <div class="db-plan-card" data-plan-config="
HTML;
echo e(json_encode($pkgConfig, JSON_UNESCAPED_UNICODE)); echo <<<'HTML'
">
        <div class="db-plan-seg" role="radiogroup" aria-label="Hình thức lưu trú">
          <span class="db-plan-hl" aria-hidden="true"></span>
          <button type="button" role="radio" aria-checked="false" data-plan-opt="a">Tiêu Chuẩn</button>
          <button type="button" role="radio" aria-checked="true" data-plan-opt="b">Mã GRAND2026</button>
        </div>
        <div class="db-plan-body">
          <div class="db-plan-head">
            <span>Grand Staycation</span>
            <span class="db-plan-save">Tiết kiệm 20%</span>
          </div>
          <div class="db-plan-price">
            <span class="db-plan-num" aria-hidden="true"></span>
            <span class="db-plan-per">k /đêm</span>
          </div>
          <div class="db-plan-bill db-plan-roll-line" aria-live="polite"></div>
        </div>
        <ul class="db-plan-feats">
          <li><span class="db-plan-ck"><svg viewBox="0 0 24 24"><path d="M6 12.5l4 4 8-9"/></svg></span>Buffet sáng 5 sao hàng ngày</li>
          <li><span class="db-plan-ck"><svg viewBox="0 0 24 24"><path d="M6 12.5l4 4 8-9"/></svg></span>Hồ bơi vô cực &amp; Gym 24/7</li>
          <li class="is-extra"><span class="db-plan-ck is-green"><svg viewBox="0 0 24 24"><path d="M6 12.5l4 4 8-9"/></svg></span>Giảm 20% tiền phòng (tối thiểu 150k)</li>
        </ul>
        <button type="button" class="db-plan-cta"><span class="db-plan-cta-in"></span></button>
      </div>
    </section>

    <!-- Số liệu thống kê chất lượng dịch vụ 5 sao -->
    <section class="services-stats-section" style="margin: 50px 0 20px;">
      <div class="about-stats-row" style="background: #ffffff; padding: 32px 24px; border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); border: 1px solid var(--border-color);">
        <div class="about-stat-item">
          <div class="stat-num">100%</div>
          <div class="stat-label">Hài Lòng Dịch Vụ</div>
        </div>
        <div class="about-stat-item">
          <div class="stat-num">24/7</div>
          <div class="stat-label">Lễ Tân & Quản Gia</div>
        </div>
        <div class="about-stat-item">
          <div class="stat-num">50+</div>
          <div class="stat-label">Đầu Bếp & Chuyên Viên</div>
        </div>
        <div class="about-stat-item">
          <div class="stat-num">15 Năm</div>
          <div class="stat-label">Uy Tín Dẫn Đầu</div>
        </div>
      </div>
    </section>
  </main>


HTML;
require_once __DIR__ . '/includes/footer.php'; 
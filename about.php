<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/functions.php';

$activeNav = 'about';
$pageTitle = 'Giới Thiệu - Grand Hotel';
$customCss = 'assets/css/style-home.css';

require_once __DIR__ . '/includes/header.php';
echo <<<'HTML'

  <section class="editorial-intro-header">
    <div class="container">
      <span class="editorial-intro-eyebrow">HERITAGE &amp; 5-STAR ARCHITECTURE</span>
      <h1>VỀ GRAND HOTEL SAIGON</h1>
      <p>Hơn 15 năm kiến tạo không gian nghỉ dưỡng thượng lưu giữa lòng Quận 1 — nơi nghệ thuật kiến trúc Tân Cổ Điển giao hòa cùng dịch vụ quản gia tận tâm</p>
      <div class="editorial-intro-rule"></div>
    </div>
  </section>

  <main class="container">
    <div class="about-content-grid">
      <div>
        <span class="section-subtitle">LỊCH SỬ HÌNH THÀNH</span>
        <h2 class="section-title" style="margin-bottom: 22px; font-size: clamp(28px, 2.8vw, 36px);">Đẳng Cấp Thượng Lưu Khẳng Định Vị Thế</h2>
        <p style="margin-bottom: 18px; color: var(--gray-color); font-size: 15.5px; line-height: 1.8;">Được thành lập từ năm 2010, Grand Hotel tự hào là một trong những khách sạn tiên phong theo tiêu chuẩn quốc tế 5 sao tại trung tâm thành phố. Với lối kiến trúc kết hợp hài hòa giữa nét cổ điển Châu Âu và sự thanh lịch Á Đông, chúng tôi mang đến trải nghiệm độc bản cho từng thượng khách.</p>
        <p style="margin-bottom: 24px; color: var(--gray-color); font-size: 15.5px; line-height: 1.8;">Mỗi phòng nghỉ đều được trang bị tiện nghi công nghệ cao, view bao quát toàn cảnh thành phố cùng đội ngũ phục vụ chuyên nghiệp, tận tâm suốt 24/7.</p>
        <div class="about-features-list" style="margin: 24px 0 28px;">
          <div class="about-feature-item">
            <span class="icon">
HTML;
echo luxury_icon('sparkles', 18); echo <<<'HTML'
</span>
            <span>Kiến Trúc Tân Cổ Điển Châu Âu</span>
          </div>
          <div class="about-feature-item">
            <span class="icon">
HTML;
echo luxury_icon('crown', 18); echo <<<'HTML'
</span>
            <span>Quản Gia Riêng &amp; Concierge 24/7</span>
          </div>
          <div class="about-feature-item">
            <span class="icon">
HTML;
echo luxury_icon('utensils', 18); echo <<<'HTML'
</span>
            <span>Nhà Hàng Imperial Fine-Dining</span>
          </div>
          <div class="about-feature-item">
            <span class="icon">
HTML;
echo luxury_icon('map-pin', 18); echo <<<'HTML'
</span>
            <span>Vị Trí Vàng Trung Tâm Quận 1</span>
          </div>
        </div>
        <div class="about-stats-row" style="margin: 24px 0 0; padding: 24px 0 0; border-bottom: none;">
          <div class="about-stat-item" style="text-align: left;">
            <div class="stat-num">150+</div>
            <div class="stat-label">Phòng Nghỉ Cao Cấp</div>
          </div>
          <div class="about-stat-item" style="text-align: left;">
            <div class="stat-num">98.5%</div>
            <div class="stat-label">Khách Hài Lòng</div>
          </div>
          <div class="about-stat-item" style="text-align: left;">
            <div class="stat-num">15 Năm</div>
            <div class="stat-label">Uy Tín Thương Hiệu</div>
          </div>
          <div class="about-stat-item" style="text-align: left;">
            <div class="stat-num">24/7</div>
            <div class="stat-label">Dịch Vụ Tận Tâm</div>
          </div>
        </div>
      </div>
      <div class="about-img-box">
        <img src="assets/images/about.jpg" alt="Không gian Grand Hotel" class="about-main-img">
        <div class="about-award-badge">
          <strong>TOP 10 NGHỈ DƯỠNG</strong>
          <span>Khách sạn sang trọng hàng đầu Việt Nam 2026</span>
        </div>
      </div>
    </div>
  </main>

  <section id="policies" class="about-philosophy-section">
    <div class="container">
      <div class="section-title-wrap" style="margin-bottom: 44px;">
        <span class="section-subtitle">PHILOSOPHY &amp; 5-STAR COMMITMENT</span>
        <h2 class="section-title" style="font-size: clamp(28px, 3vw, 38px);">Triết Lý &amp; Cam Kết 5 Sao</h2>
      </div>

      <div class="philosophy-grid">
        <article class="philosophy-card">
          <div class="philosophy-card-top">
            <span class="philosophy-num">01</span>
            <span class="philosophy-icon">
HTML;
echo luxury_icon('clock', 19, '#e2c58e'); echo <<<'HTML'
</span>
          </div>
          <h3>Nhận Phòng &amp; Trả Phòng</h3>
          <ul>
            <li><strong>Nhận phòng (Check-in):</strong> Từ 14:00 chiều. Nhận phòng sớm phụ thuộc vào tình trạng phòng thực tế.</li>
            <li><strong>Trả phòng (Check-out):</strong> Trước 12:00 trưa. Trả phòng trễ đến 18:00 phụ thu 50% giá phòng 1 đêm.</li>
            <li>Quý khách vui lòng xuất trình CCCD hoặc Hộ chiếu hợp lệ cùng mã đặt phòng khi làm thủ tục tại quầy lễ tân.</li>
          </ul>
        </article>

        <article class="philosophy-card">
          <div class="philosophy-card-top">
            <span class="philosophy-num">02</span>
            <span class="philosophy-icon">
HTML;
echo luxury_icon('refresh', 19, '#e2c58e'); echo <<<'HTML'
</span>
          </div>
          <h3>Chính Sách Hủy &amp; Hoàn Tiền</h3>
          <ul>
            <li><strong>Miễn phí hủy phòng:</strong> Hủy trực tuyến tại mục <a href="check-booking.php">Tra Cứu Đơn</a> trước 24 giờ so với giờ nhận phòng.</li>
            <li><strong>Đơn đã thanh toán:</strong> Tiền cọc sẽ được chuyển sang trạng thái hoàn tiền về phương thức thanh toán ban đầu trong 3–5 ngày làm việc.</li>
            <li>Đơn đã nhận phòng (Check-in) hoặc đã hoàn tất không thể hủy trực tuyến.</li>
          </ul>
        </article>

        <article class="philosophy-card">
          <div class="philosophy-card-top">
            <span class="philosophy-num">03</span>
            <span class="philosophy-icon">
HTML;
echo luxury_icon('shield', 19, '#e2c58e'); echo <<<'HTML'
</span>
          </div>
          <h3>Bảo Mật Thông Tin Khách Hàng</h3>
          <ul>
            <li>Mọi thông tin cá nhân (họ tên, SĐT, email, CCCD) chỉ được sử dụng cho mục đích xác nhận lưu trú và xuất hóa đơn theo quy định.</li>
            <li>Grand Hotel cam kết không chia sẻ dữ liệu khách hàng cho bên thứ ba khi chưa có sự đồng ý.</li>
            <li>Hỗ trợ giải đáp 24/7 qua hotline <strong>1900 6868</strong> hoặc <a href="contact.php">trang Liên Hệ</a>.</li>
          </ul>
        </article>
      </div>
    </div>
  </section>


HTML;
require_once __DIR__ . '/includes/footer.php'; 
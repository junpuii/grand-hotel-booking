<?php
echo <<<'HTML'
  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-col">
        <h3>GRAND HOTEL</h3>
        <p>Hệ thống khách sạn chuẩn 5 sao quốc tế mang đến trải nghiệm lưu trú và nghỉ dưỡng tuyệt vời nhất cho quý khách.</p>
      </div>
      <div class="footer-col">
        <h3>Liên Kết Nhanh</h3>
        <ul>
          <li><a href="index.php">Trang Chủ</a></li>
          <li><a href="rooms.php">Danh Sách Phòng</a></li>
          <li><a href="services.php">Dịch Vụ Khách Sạn</a></li>
          <li><a href="about.php">Về Chúng Tôi</a></li>
          <li><a href="contact.php">Liên Hệ Hỗ Trợ</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h3>Khách Hàng</h3>
        <ul>
          <li><a href="check-booking.php">Tra Cứu Phòng & Đơn Đặt</a></li>
          <li><a href="admin/login.php">Đăng Ký / Đăng Nhập</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h3>Địa Chỉ</h3>
        <p style="display: flex; align-items: flex-start; gap: 8px;">
HTML;
echo luxury_icon('map-pin', 16); echo <<<'HTML'
 <span>123 Đường Trần Phú, Quận 1, <span style="white-space: nowrap;">TP. Hồ Chí Minh</span></span></p>
        <p style="display: flex; align-items: center; gap: 8px;">
HTML;
echo luxury_icon('phone', 16); echo <<<'HTML'
 <span>Hotline: 1900 6868</span></p>
      </div>
    </div>
    <div class="container footer-bottom">
      <div>&copy; 2026 Grand Hotel Saigon. All Rights Reserved.</div>
      <div>Luxury Hospitality &amp; Concierge Services</div>
    </div>
  </footer>

  <script src="assets/js/main.js" defer></script>
  <script src="assets/js/designbookmark-motion.js?v=
HTML;
echo filemtime(__DIR__ . '/../assets/js/designbookmark-motion.js'); echo <<<'HTML'
" defer></script>
</body>
</html>

HTML;

<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/functions.php';

$successMsg = get_flash('contact_success');
$errorMsg = null;
$formName = request_string($_POST, 'name', (string)(current_user()['full_name'] ?? ''));
$formEmail = request_string($_POST, 'email', (string)(current_user()['email'] ?? ''));
$formPhone = request_string($_POST, 'phone', (string)(current_user()['phone'] ?? ''));
$formSubject = request_string($_POST, 'subject', request_string($_GET, 'subject'));
$formMessage = request_string($_POST, 'message');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $name = request_string($_POST, 'name');
    $email = request_string($_POST, 'email');
    $phone = request_string($_POST, 'phone');
    $subject = request_string($_POST, 'subject');
    $message = request_string($_POST, 'message');

    if (!verify_csrf_token()) {
        $errorMsg = 'Mã xác thực bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng thử lại!';
    } elseif ($name === '' || $email === '' || $phone === '' || $message === '') {
        $errorMsg = 'Vui lòng điền đầy đủ họ tên, email, số điện thoại và nội dung yêu cầu!';
    } elseif (mb_strlen($name, 'UTF-8') > 100) {
        $errorMsg = 'Họ và tên tối đa 100 ký tự!';
    } elseif (mb_strlen($email, 'UTF-8') > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Địa chỉ Email không hợp lệ!';
    } elseif (!is_valid_vn_phone($phone)) {
        $errorMsg = 'Số điện thoại không hợp lệ (10-11 chữ số, bắt đầu bằng 0 hoặc +84)!';
    } elseif (mb_strlen($subject, 'UTF-8') > 200) {
        $errorMsg = 'Chủ đề tối đa 200 ký tự!';
    } elseif (mb_strlen($message, 'UTF-8') > 500) {
        $errorMsg = 'Nội dung yêu cầu tối đa 500 ký tự!';
    } else {
        $saved = save_contact_message($name, $email, $phone, $message, $subject !== '' ? $subject : null);
        if ($saved) {
            set_flash(
                'contact_success',
                'Cảm ơn quý khách ' . $name . '. Yêu cầu hỗ trợ của bạn đã được ghi nhận vào hệ thống Grand Hotel. Chúng tôi sẽ liên hệ lại sớm nhất!'
            );
            redirect('contact.php');
        } else {
            $errorMsg = 'Không thể lưu yêu cầu lúc này. Vui lòng thử lại sau!';
        }
    }
}

$activeNav = 'contact';
$pageTitle = 'Liên Hệ & Bản Đồ - Grand Hotel';
$customCss = 'assets/css/style-home.css';

require_once __DIR__ . '/includes/header.php';
echo <<<'HTML'

  <section class="editorial-intro-header">
    <div class="container">
      <span class="editorial-intro-eyebrow">24/7 CONCIERGE DESK</span>
      <h1>LIÊN HỆ VỚI CHÚNG TÔI</h1>
      <p>Đội ngũ Quản gia &amp; Lễ tân Grand Hotel luôn sẵn sàng lắng nghe và chuẩn bị mọi yêu cầu riêng biệt của quý khách</p>
      <div class="editorial-intro-rule"></div>
    </div>
  </section>

  <main class="container">
    <div class="contact-grid">

      <div>
        <div class="contact-concierge-card">
          <span class="contact-concierge-eyebrow">GRAND HOTEL SAIGON</span>
          <h2>Thông Tin Concierge</h2>
          <div class="concierge-info-row">
            <span class="concierge-info-icon">
HTML;
echo luxury_icon('map-pin', 18, '#e2c58e'); echo <<<'HTML'
</span>
            <div>
              <strong>Địa Chỉ Khách Sạn</strong>
              <span>123 Đường Trần Phú, Phường Bến Nghé, Quận 1, <span style="white-space: nowrap;">TP. Hồ Chí Minh</span></span>
            </div>
          </div>
          <div class="concierge-info-row">
            <span class="concierge-info-icon">
HTML;
echo luxury_icon('phone', 18, '#e2c58e'); echo <<<'HTML'
</span>
            <div>
              <strong>Hotline 24/7</strong>
              <span>1900 6868 &middot; (028) 3822 9999</span>
            </div>
          </div>
          <div class="concierge-info-row">
            <span class="concierge-info-icon">
HTML;
echo luxury_icon('mail', 18, '#e2c58e'); echo <<<'HTML'
</span>
            <div>
              <strong>Email Đặt Phòng</strong>
              <span>booking@grandhotel.vn</span>
            </div>
          </div>
          <div class="concierge-info-row">
            <span class="concierge-info-icon">
HTML;
echo luxury_icon('clock', 18, '#e2c58e'); echo <<<'HTML'
</span>
            <div>
              <strong>Giờ Nhận &amp; Trả Phòng</strong>
              <span>Check-in từ 14:00 &middot; Check-out trước 12:00 trưa</span>
            </div>
          </div>
        </div>

        <div class="contact-card" style="padding: 26px;">
          <h3 style="font-family: var(--font-serif); font-size: 22px; font-weight: 600; margin-bottom: 14px; color: var(--primary-color);">Vị Trí Trên Bản Đồ</h3>
          <div style="position: relative; background: var(--light-color); border: 1px solid rgba(13, 21, 32, 0.08); border-radius: 12px; overflow: hidden;">
            <iframe
              title="Bản đồ Grand Hotel Saigon"
              src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.4602324215263!2d106.6974113748053!3d10.776019489372671!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752f385570472f%3A0x1787491dd4ed1369!2zVHJ1bmcgVMOibSBUaMOgbmggUGjhu5EgSOG7kyBDaMOtIE1pbmg!5e0!3m2!1svi!2s!4v1700000000000!5m2!1svi!2s"
              width="100%"
              height="220"
              style="border:0; display: block; background: var(--light-color);"
              allowfullscreen=""
              loading="lazy">
            </iframe>
          </div>
          <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 14px; padding: 12px 14px; background: var(--light-color); border-radius: 10px; border: 1px solid rgba(13, 21, 32, 0.08);">
            <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--primary-color); font-weight: 600;">
              
HTML;
echo luxury_icon('map-pin', 16); echo <<<'HTML'
              <span>Trung Tâm Quận 1, TP. Hồ Chí Minh</span>
            </div>
            <a href="https://maps.google.com/?q=10.776019,106.697411" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm" style="font-size: 12.5px; padding: 6px 12px;">Mở trên Google Maps &rarr;</a>
          </div>
        </div>
      </div>

      <div class="contact-card">
        <span style="display: inline-block; font-size: 11px; font-weight: 700; letter-spacing: 2.5px; text-transform: uppercase; color: var(--secondary-hover); margin-bottom: 6px;">BESPOKE INQUIRY</span>
        <h2 style="font-family: var(--font-serif); font-size: 28px; font-weight: 600; color: var(--primary-color); margin-bottom: 22px; padding-bottom: 14px; border-bottom: 1px solid rgba(13, 21, 32, 0.08);">Gửi Tin Nhắn Cho Grand Hotel</h2>
        
HTML;
if ($successMsg): echo <<<'HTML'
          <div style="display: flex; align-items: flex-start; gap: 10px; background: #dcfce7; border-left: 4px solid #22c55e; color: #15803d; padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; font-size: 14px;">
            
HTML;
echo luxury_icon('check', 18, '#15803d'); echo '            <span>';
echo e($successMsg); echo <<<'HTML'
</span>
          </div>
        
HTML;
endif; echo '        ';
if ($errorMsg): echo <<<'HTML'
          <div style="display: flex; align-items: flex-start; gap: 10px; background: #fee2e2; border-left: 4px solid #ef4444; color: #991b1b; padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; font-size: 14px;">
            
HTML;
echo luxury_icon('alert', 18, '#dc2626'); echo '            <span>';
echo e($errorMsg); echo <<<'HTML'
</span>
          </div>
        
HTML;
endif; echo <<<'HTML'
        <form action="contact.php" method="POST">
          
HTML;
echo csrf_field(); echo <<<'HTML'
          <div class="contact-form-group">
            <label for="c-name">Họ và tên của bạn *</label>
            <input type="text" id="c-name" name="name" required placeholder="Nguyễn Văn A" value="
HTML;
echo e($formName); echo <<<'HTML'
">
          </div>
          <div class="contact-form-group">
            <label for="c-email">Địa chỉ Email *</label>
            <input type="email" id="c-email" name="email" required placeholder="example@gmail.com" value="
HTML;
echo e($formEmail); echo <<<'HTML'
">
          </div>
          <div class="contact-form-group">
            <label for="c-phone">Số điện thoại *</label>
            <input type="tel" id="c-phone" name="phone" required placeholder="0901 234 567" value="
HTML;
echo e($formPhone); echo <<<'HTML'
">
          </div>
          <div class="contact-form-group">
            <label for="c-subject">Chủ đề cần tư vấn</label>
            <input type="text" id="c-subject" name="subject" placeholder="Đặt phòng hội nghị / Hỏi thông tin tiệc cưới..." value="
HTML;
echo e($formSubject); echo <<<'HTML'
">
          </div>
          <div class="contact-form-group">
            <label for="c-message">Nội dung yêu cầu *</label>
            <textarea id="c-message" name="message" rows="5" required data-letter-limit="500" placeholder="Nhập chi tiết nội dung cần hỗ trợ...">
HTML;
echo e($formMessage); echo <<<'HTML'
</textarea>
          </div>
          <button type="submit" class="btn btn-gold db-loading-btn" data-db-done-text="Đã Gửi" style="width: 100%; padding: 14px; font-size: 15px;">Gửi Yêu Cầu Hỗ Trợ</button>
        </form>
      </div>
    </div>
  </main>


HTML;
require_once __DIR__ . '/includes/footer.php'; 
<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/auth.php';

$errorMsg = null;
$successMsg = null;
$activeTab = 'login';
$valLoginUser = '';
$valRemember = false;
$valRegFullname = '';
$valRegPhone = '';
$valRegEmail = '';

if (is_admin()) {
    redirect('dashboard.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = request_string($_POST, 'action', 'login');
    if ($action === 'register') {
        $activeTab = 'register';
    }

    if (!verify_csrf_token()) {
        $errorMsg = 'Phiên làm việc hoặc mã xác thực bảo mật CSRF không hợp lệ. Vui lòng tải lại trang và thử lại!';
        $valLoginUser = request_string($_POST, 'username');
        $valRemember = !empty($_POST['remember']);
        $valRegFullname = request_string($_POST, 'fullname');
        $valRegPhone = request_string($_POST, 'phone');
        $valRegEmail = request_string($_POST, 'email');
    } elseif ($action === 'login') {
        $identifier = request_string($_POST, 'username');
        $password = request_string($_POST, 'password');
        $remember = !empty($_POST['remember']);
        $valLoginUser = $identifier;
        $valRemember = $remember;

        if (!check_rate_limit('auth_login', 10, 300, false)) {
            $errorMsg = 'Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau 5 phút!';
        } elseif (empty($identifier) || empty($password)) {
            $errorMsg = 'Vui lòng nhập tài khoản và mật khẩu!';
        } else {
            $user = authenticate_user($identifier, $password);
            if ($user) {
                if (in_array($user['role'], ['admin', 'receptionist'], true)) {
                    staffLogin($user);
                    if ($remember) {
                        set_remember_cookie($user);
                    } else {
                        clear_remember_cookie();
                    }
                    redirect('dashboard.php');
                } else {
                    set_user_session($user);
                    if ($remember) {
                        set_remember_cookie($user);
                    } else {
                        clear_remember_cookie();
                    }
                    redirect('../index.php');
                }
            } else {
                check_rate_limit('auth_login', 10, 300, true);
                $errorMsg = 'Tài khoản hoặc mật khẩu không chính xác. Vui lòng kiểm tra lại!';
            }
        }
    } elseif ($action === 'register') {
        $activeTab = 'register';
        $fullname = request_string($_POST, 'fullname');
        $phone = request_string($_POST, 'phone');
        $email = request_string($_POST, 'email');
        $pass = request_string($_POST, 'reg_password');
        $repass = request_string($_POST, 'confirm_password');

        $valRegFullname = $fullname;
        $valRegPhone = $phone;
        $valRegEmail = $email;

        if ($pass !== $repass) {
            $errorMsg = 'Mật khẩu xác nhận không trùng khớp!';
        } else {
            $res = register_user([
                'fullname' => $fullname,
                'phone'    => $phone,
                'email'    => $email,
                'password' => $pass
            ]);

            if ($res['success']) {
                $successMsg = $res['message'] . ' Bạn có thể đăng nhập ngay bây giờ.';
                $valLoginUser = $email;
                $valRegFullname = '';
                $valRegPhone = '';
                $valRegEmail = '';
                $activeTab = 'login';
            } else {
                $errorMsg = $res['message'];
            }
        }
    }
}
echo <<<'HTML'
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, viewport-fit=cover">
  <title>Cổng Xác Thực - Grand Hotel 5 Sao Luxury</title>
  <meta name="description" content="Cổng đăng nhập và đăng ký thành viên khách sạn Grand Hotel 5 sao đẳng cấp quốc tế. Quản lý phòng nghỉ, đặt phòng trực tuyến và hệ thống quản trị chuyên nghiệp.">
  <meta name="keywords" content="Grand Hotel, Đăng nhập Grand Hotel, Khách sạn 5 sao, Đặt phòng khách sạn, Quản trị khách sạn">
  <meta name="author" content="Grand Hotel Team 01">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#081422">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="vi_VN">
  <meta property="og:site_name" content="Grand Hotel Luxury">
  <meta property="og:title" content="Cổng Đăng Nhập & Đăng Ký - Grand Hotel 5 Sao">
  <meta property="og:description" content="Hệ thống xác thực thành viên và quản trị lưu trú chuẩn 5 sao quốc tế">
  <meta property="og:image" content="../assets/images/hero-home.jpg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,500;0,600;0,700;0,800;1,600&family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230b1a2c'/%3E%3Ctext x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' font-family='Georgia,serif' font-weight='700' font-size='28' fill='%23e5be53'%3EGH%3C/text%3E%3C/svg%3E">
  <link rel="stylesheet" href="../assets/css/base.css">
  <link rel="stylesheet" href="../assets/css/designbookmark-motion.css?v=
HTML;
echo filemtime(dirname(__DIR__) . '/assets/css/designbookmark-motion.css'); echo <<<'HTML'
">
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Hotel",
    "name": "Grand Hotel",
    "image": "../assets/images/hero-home.jpg",
    "description": "Khách sạn 5 sao sang trọng quốc tế",
    "starRating": {
      "@type": "Rating",
      "ratingValue": "5"
    }
  }
  </script>
  <style>
    *, *::before, *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    html {
      height: 100%;
      -webkit-text-size-adjust: 100%;
    }
    body.auth-page {
      min-height: 100%;
      min-height: 100dvh;
      margin: 0;
      padding: clamp(12px, 2vh, 22px) clamp(12px, 3vw, 24px);
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      background: radial-gradient(circle at 50% 12%, rgba(197, 155, 39, 0.22) 0%, rgba(8, 20, 34, 0.94) 75%),
                  linear-gradient(180deg, rgba(8, 20, 34, 0.88) 0%, rgba(8, 20, 34, 0.97) 100%),
                  url('../assets/images/hero-home.jpg') center/cover no-repeat fixed;
      font-family: var(--font-family);
      color: #1e293b;
      overflow-y: auto;
    }
    .auth-container {
      width: 100%;
      max-width: 460px;
      margin: auto;
    }
    .auth-card {
      width: 100%;
      background: #ffffff;
      border-radius: 20px;
      padding: clamp(20px, 3vw, 28px) clamp(20px, 4vw, 32px);
      box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(212, 175, 55, 0.28);
      position: relative;
      overflow: hidden;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .auth-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #c59b27, #fde68a, #c59b27);
    }
    .auth-header {
      text-align: center;
      margin-bottom: 18px;
    }
    .auth-stars {
      color: #d4af37;
      font-size: 14px;
      letter-spacing: 5px;
      margin-bottom: 8px;
      user-select: none;
    }
    .auth-title {
      font-family: var(--font-serif);
      font-size: clamp(22px, 4vw, 26px);
      font-weight: 600;
      letter-spacing: 0.02em;
      color: #0b1a2c;
      margin-bottom: 5px;
      line-height: 1.25;
    }
    .auth-subtitle {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 2px;
      color: #64748b;
      font-weight: 600;
    }
    .auth-alert {
      padding: 11px 15px;
      border-radius: 10px;
      font-size: 13.5px;
      margin-bottom: 18px;
      display: flex;
      align-items: center;
      gap: 10px;
      line-height: 1.4;
    }
    .auth-alert-error {
      background: #fef2f2;
      border-left: 4px solid #ef4444;
      color: #991b1b;
    }
    .auth-alert-success {
      background: #f0fdf4;
      border-left: 4px solid #22c55e;
      color: #166534;
    }
    .auth-tabs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 4px;
      background: #f1f5f9;
      padding: 4px;
      border-radius: 12px;
      margin-bottom: 18px;
    }
    #register-pane .form-group {
      margin-bottom: 10px;
    }
    #register-pane .form-group label {
      margin-bottom: 4px;
      font-size: 12.5px;
    }
    #register-pane .input-wrapper input {
      height: 39px;
      font-size: 13.5px;
    }
    #register-pane .agreement-label {
      margin-bottom: 12px;
    }
    .auth-tab-btn {
      border: none;
      background: transparent;
      padding: 11px 14px;
      font-size: 13.5px;
      font-weight: 600;
      color: #64748b;
      border-radius: 9px;
      cursor: pointer;
      transition: all 0.2s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      font-family: inherit;
    }
    .auth-tab-btn.active {
      background: #ffffff;
      color: #0b1a2c;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
      font-weight: 700;
    }
    .form-group {
      margin-bottom: 18px;
    }
    .form-group label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #1e293b;
      margin-bottom: 7px;
    }
    .input-wrapper {
      position: relative;
      display: flex;
      align-items: center;
      width: 100%;
    }
    .input-wrapper .input-icon {
      position: absolute;
      left: 14px;
      width: 18px;
      height: 18px;
      color: #94a3b8;
      pointer-events: none;
      transition: color 0.2s ease;
    }
    .input-wrapper input {
      width: 100%;
      height: 48px;
      padding: 0 42px 0 42px;
      border: 1.5px solid #e2e8f0;
      border-radius: 10px;
      font-size: 14.5px;
      color: #0f172a;
      background: #ffffff;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
      font-family: inherit;
    }
    .input-wrapper input:focus {
      border-color: #c59b27;
      outline: none;
      box-shadow: 0 0 0 3.5px rgba(197, 155, 39, 0.16);
    }
    .input-wrapper:focus-within .input-icon {
      color: #c59b27;
    }
    .password-toggle {
      position: absolute;
      right: 10px;
      background: none;
      border: none;
      padding: 6px;
      cursor: pointer;
      color: #94a3b8;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 6px;
      transition: color 0.2s ease;
    }
    .password-toggle:hover {
      color: #1e293b;
    }
    .password-toggle svg {
      width: 18px;
      height: 18px;
    }
    .password-toggle .eye-off-icon {
      display: none;
    }
    .password-toggle.visible .eye-icon {
      display: none;
    }
    .password-toggle.visible .eye-off-icon {
      display: block;
    }
    .form-options {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 22px;
      font-size: 13px;
      flex-wrap: wrap;
      gap: 8px;
    }
    .remember-label {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      cursor: pointer;
      color: #475569;
      user-select: none;
    }
    .remember-label input[type="checkbox"] {
      width: 16px;
      height: 16px;
      accent-color: #c59b27;
      cursor: pointer;
    }
    .forgot-link {
      color: #c59b27;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.2s ease;
    }
    .forgot-link:hover {
      color: #ad8319;
      text-decoration: underline;
    }
    .btn-submit {
      width: 100%;
      height: 48px;
      border: none;
      border-radius: 10px;
      background: linear-gradient(135deg, #d8ac34 0%, #b8861d 100%);
      color: #0d1520;
      font-size: 14.5px;
      font-weight: 700;
      letter-spacing: 0.5px;
      cursor: pointer;
      box-shadow: 0 8px 18px -4px rgba(184, 134, 29, 0.4);
      transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.2s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      font-family: inherit;
    }
    .btn-submit:hover {
      background: linear-gradient(135deg, #e0b43c 0%, #c49223 100%);
      transform: translateY(-1px);
      box-shadow: 0 12px 22px -4px rgba(184, 134, 29, 0.5);
    }
    .btn-submit:active {
      transform: translateY(1px);
      box-shadow: 0 4px 10px -2px rgba(184, 134, 29, 0.4);
    }
    .agreement-label {
      display: flex;
      align-items: flex-start;
      gap: 8px;
      cursor: pointer;
      font-size: 12.5px;
      color: #475569;
      line-height: 1.45;
      margin-bottom: 20px;
    }
    .agreement-label input[type="checkbox"] {
      margin-top: 3px;
      accent-color: #c59b27;
      cursor: pointer;
      flex-shrink: 0;
    }
    .agreement-label a {
      color: #c59b27;
      text-decoration: none;
      font-weight: 600;
    }
    .agreement-label a:hover {
      text-decoration: underline;
    }
    .auth-footer {
      text-align: center;
      margin-top: 22px;
      padding-top: 18px;
      border-top: 1px solid #f1f5f9;
    }
    .back-home-link {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: #0b1a2c;
      font-size: 13.5px;
      font-weight: 600;
      text-decoration: none;
      transition: color 0.2s ease, transform 0.2s ease;
    }
    .back-home-link:hover {
      color: #c59b27;
      transform: translateX(-3px);
    }
    @media (max-width: 480px) {
      .auth-card {
        border-radius: 16px;
        padding: 20px 16px;
      }
      .auth-tab-btn {
        white-space: nowrap;
        font-size: 13px;
        padding: 10px 8px;
      }
      .input-wrapper input {
        height: 44px;
        font-size: 14px;
      }
      .btn-submit {
        height: 46px;
      }
    }
    @media (max-height: 640px) {
      body.auth-page {
        padding-top: 16px;
        padding-bottom: 16px;
      }
      .auth-header {
        margin-bottom: 16px;
      }
      .auth-tabs {
        margin-bottom: 16px;
      }
      .form-group {
        margin-bottom: 14px;
      }
    }
  </style>
</head>
<body class="auth-page">

  <main class="auth-container">
    <div class="auth-card">
      <header class="auth-header">
        <div class="auth-stars">★★★★★</div>
        <h1 class="auth-title">GRAND HOTEL</h1>
        <p class="auth-subtitle">Cổng Xác Thực Hệ Thống 5 Sao</p>
      </header>

      
HTML;
if ($errorMsg): echo <<<'HTML'
        <div class="auth-alert auth-alert-error" role="alert">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
          <span>
HTML;
echo e($errorMsg); echo <<<'HTML'
</span>
        </div>
      
HTML;
endif; echo <<<'HTML'

      
HTML;
if ($successMsg): echo <<<'HTML'
        <div class="auth-alert auth-alert-success" role="alert">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
          <span>
HTML;
echo e($successMsg); echo <<<'HTML'
</span>
        </div>
      
HTML;
endif; echo <<<'HTML'

      <div class="auth-tabs" role="tablist">
        <button type="button" class="auth-tab-btn 
HTML;
echo ($activeTab === 'login') ? 'active' : ''; echo '" id="tab-login-btn" role="tab" aria-selected="';
echo ($activeTab === 'login') ? 'true' : 'false'; echo <<<'HTML'
" onclick="switchAuthTab('login')">Đăng Nhập</button>
        <button type="button" class="auth-tab-btn 
HTML;
echo ($activeTab === 'register') ? 'active' : ''; echo '" id="tab-register-btn" role="tab" aria-selected="';
echo ($activeTab === 'register') ? 'true' : 'false'; echo <<<'HTML'
" onclick="switchAuthTab('register')">Đăng Ký Tài Khoản</button>
      </div>

      <div id="login-pane" style="
HTML;
echo ($activeTab === 'login') ? '' : 'display: none;'; echo <<<'HTML'
">
        
HTML;
$startAtStep2 = ($activeTab === 'login' && $valLoginUser !== ''); echo '        <form id="login-form" action="login.php" method="POST" autocomplete="off" data-start-step="';
echo $startAtStep2 ? '2' : '1'; echo <<<'HTML'
">
          
HTML;
echo csrf_field(); echo <<<'HTML'
          <input type="hidden" name="action" value="login">

          <div id="login-step-1" class="db-si-wrap" style="
HTML;
echo $startAtStep2 ? 'display: none;' : ''; echo <<<'HTML'
">
            <div class="db-si-field" id="dbSiField">
              <label class="db-si-label" id="dbSiLabel" for="auth-identifier">Tài khoản, Email hoặc SĐT</label>
              <div class="db-si-box">
                <div class="db-si-layer"><div class="db-si-layer-in" id="dbSiLayer"></div></div>
                <input class="db-si-input" type="text" id="auth-identifier" name="username" required autocomplete="off" aria-required="true" value="
HTML;
echo e($valLoginUser); echo <<<'HTML'
" aria-describedby="login-step1-err">
                <span class="db-si-caret" id="dbSiCaret"></span>
              </div>
              <button type="button" class="db-si-go 
HTML;
echo $valLoginUser === '' ? 'is-idle' : ''; echo <<<'HTML'
" id="login-next-btn" aria-label="Tiếp tục nhập mật khẩu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
              </button>
            </div>
            <p class="db-si-help" id="login-step1-err" aria-live="polite"></p>
          </div>

          <div id="login-step-2" class="db-login-step2" style="
HTML;
echo $startAtStep2 ? '' : 'display: none;'; echo <<<'HTML'
">
            <div class="db-id-pill" id="login-id-pill">
              <div class="db-id-pill-info">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#8c6b32" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span id="login-id-display">
HTML;
echo e($valLoginUser); echo <<<'HTML'
</span>
              </div>
              <button type="button" class="db-id-pill-change" id="login-change-id-btn">Đổi</button>
            </div>

            <div class="db-si-wrap">
              <div class="db-si-field" id="dbSiPassField">
                <label class="db-si-label" id="dbSiPassLabel" for="auth-password">Mật khẩu</label>
                <div class="db-si-box">
                  <div class="db-si-layer"><div class="db-si-layer-in" id="dbSiPassLayer"></div></div>
                  <input class="db-si-input" type="password" id="auth-password" name="password" required autocomplete="new-password" aria-required="true">
                  <span class="db-si-caret" id="dbSiPassCaret"></span>
                </div>
                <button type="button" class="db-si-eye" id="dbSiPassEye" onclick="togglePassword('auth-password', this)" aria-label="Hiện mật khẩu">
                  <svg class="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                  <svg class="eye-off-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                </button>
              </div>
            </div>

            <div class="form-options">
              <label class="remember-label">
                <input type="checkbox" name="remember" value="1" id="auth-remember" 
HTML;
echo $valRemember ? 'checked' : ''; echo <<<'HTML'
>
                <span>Ghi nhớ đăng nhập</span>
              </label>
              <a href="javascript:void(0);" class="forgot-link" onclick="showAuthToast('Vui lòng liên hệ quản trị viên qua hotline 1900 6868 để được cấp lại mật khẩu.')">Quên mật khẩu?</a>
            </div>

            <button type="submit" class="btn-submit db-loading-btn" id="login-submit-btn" data-db-done-text="Đang Vào">
              <span>ĐĂNG NHẬP</span>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </button>
          </div>
        </form>
      </div>

      <div id="register-pane" style="
HTML;
echo ($activeTab === 'register') ? '' : 'display: none;'; echo <<<'HTML'
">
        <form action="login.php" method="POST" autocomplete="off">
          
HTML;
echo csrf_field(); echo <<<'HTML'
          <input type="hidden" name="action" value="register">

          <div class="form-group">
            <label for="reg-fullname">Họ và tên quý khách</label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
              <input type="text" id="reg-fullname" name="fullname" required autocomplete="off" aria-required="true" value="
HTML;
echo e($valRegFullname); echo <<<'HTML'
">
            </div>
          </div>

          <div class="form-group">
            <label for="reg-phone">Số điện thoại liên hệ</label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
              <input type="tel" id="reg-phone" name="phone" required autocomplete="off" aria-required="true" value="
HTML;
echo e($valRegPhone); echo <<<'HTML'
">
            </div>
            <p class="db-reg-err" id="reg-phone-err" aria-live="polite"></p>
          </div>

          <div class="form-group">
            <label for="reg-email">Địa chỉ Email</label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
              <input type="email" id="reg-email" name="email" required autocomplete="off" aria-required="true" value="
HTML;
echo e($valRegEmail); echo <<<'HTML'
">
            </div>
            <p class="db-reg-err" id="reg-email-err" aria-live="polite"></p>
          </div>

          <div class="form-group">
            <label for="reg-pass">Mật khẩu bảo mật</label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
              <input type="password" id="reg-pass" name="reg_password" required autocomplete="new-password" aria-required="true">
              <button type="button" class="password-toggle" onclick="togglePassword('reg-pass', this)" aria-label="Hiện mật khẩu">
                <svg class="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                <svg class="eye-off-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
              </button>
            </div>
            <div class="db-pw-strength" id="regPwStrength" aria-live="polite">
              <div class="db-pw-bars">
                <span class="db-pw-bar"></span>
                <span class="db-pw-bar"></span>
                <span class="db-pw-bar"></span>
                <span class="db-pw-bar"></span>
              </div>
              <span class="db-pw-label">Nhập mật khẩu để kiểm tra độ mạnh</span>
            </div>
          </div>

          <div class="form-group">
            <label for="reg-repass">Nhập lại mật khẩu</label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
              <input type="password" id="reg-repass" name="confirm_password" required autocomplete="new-password" aria-required="true">
              <button type="button" class="password-toggle" onclick="togglePassword('reg-repass', this)" aria-label="Hiện mật khẩu">
                <svg class="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                <svg class="eye-off-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
              </button>
            </div>
          </div>

          <label class="agreement-label">
            <input type="checkbox" required>
            <span>Tôi đồng ý với <a href="../about.php#policies">Điều khoản dịch vụ</a> và Chính sách bảo mật của Grand Hotel</span>
          </label>

          <button type="submit" class="btn-submit db-loading-btn" data-db-done-text="Đã Tạo">
            <span>TẠO TÀI KHOẢN MỚI</span>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
          </button>
        </form>
      </div>

      <footer class="auth-footer">
        <a href="../index.php" class="back-home-link">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
          <span>Quay lại Trang Chủ Grand Hotel</span>
        </a>
      </footer>
    </div>
  </main>

  <script>
    function switchAuthTab(tab) {
      var loginPane = document.getElementById('login-pane');
      var registerPane = document.getElementById('register-pane');
      var loginBtn = document.getElementById('tab-login-btn');
      var registerBtn = document.getElementById('tab-register-btn');
      if (tab === 'login') {
        loginPane.style.display = 'block';
        registerPane.style.display = 'none';
        loginBtn.classList.add('active');
        loginBtn.setAttribute('aria-selected', 'true');
        registerBtn.classList.remove('active');
        registerBtn.setAttribute('aria-selected', 'false');
      } else {
        loginPane.style.display = 'none';
        registerPane.style.display = 'block';
        loginBtn.classList.remove('active');
        loginBtn.setAttribute('aria-selected', 'false');
        registerBtn.classList.add('active');
        registerBtn.setAttribute('aria-selected', 'true');
      }
    }

    function togglePassword(fieldId, btn) {
      var input = document.getElementById(fieldId);
      if (!input) return;
      if (input.type === 'password') {
        input.type = 'text';
        btn.classList.add('visible');
        btn.setAttribute('aria-label', 'Ẩn mật khẩu');
      } else {
        input.type = 'password';
        btn.classList.remove('visible');
        btn.setAttribute('aria-label', 'Hiện mật khẩu');
      }
    }

    function showAuthToast(msg) {
      var t = document.createElement('div');
      t.style.cssText = 'position:fixed;top:16px;right:16px;left:auto;max-width:min(400px, calc(100vw - 32px));background:#0b1a2c;color:#f5d376;padding:12px 18px;border-radius:10px;border:1px solid rgba(212,175,55,0.5);box-shadow:0 12px 28px rgba(0,0,0,0.35);z-index:99999;font-size:13.5px;display:flex;align-items:center;gap:10px;line-height:1.45;';
      t.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#d4af37" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
      var span = document.createElement('span');
      span.textContent = msg;
      t.appendChild(span);
      document.body.appendChild(t);
      setTimeout(function() {
        t.style.opacity = '0';
        t.style.transition = '0.4s';
        setTimeout(function() { if (t.parentNode) t.parentNode.removeChild(t); }, 400);
      }, 4000);
    }
  </script>

  <script src="../assets/js/designbookmark-motion.js?v=
HTML;
echo filemtime(dirname(__DIR__) . '/assets/js/designbookmark-motion.js'); echo <<<'HTML'
" defer></script>
</body>
</html>

HTML;

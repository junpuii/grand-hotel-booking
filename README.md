# Grand Hotel Booking (`grand-hotel-booking`)

Website đặt phòng và quản lý khách sạn xây dựng bằng **PHP 8**, **MySQL (PDO)**, **HTML/CSS/JavaScript thuần** — gồm đầy đủ giao diện khách hàng, API JSON và trang quản trị (Admin/Lễ tân).

![Trang chủ Grand Hotel](docs/screenshots/01-home.png)

---

## Tính năng chính

### Phía khách hàng
- **Trang chủ (`index.php`)**: giới thiệu khách sạn, hạng phòng nổi bật, dịch vụ.
- **Danh sách & chi tiết phòng (`rooms.php`, `room-detail.php`)**: xem 28 phòng mẫu thuộc 7 hạng phòng, thông số chi tiết và kiểm tra phòng trống.
- **Đặt phòng trực tuyến (`booking.php`, `booking-success.php`)**: gửi yêu cầu đặt phòng và xác nhận đơn đặt.
- **Tra cứu & hủy đơn (`check-booking.php`)**: tra cứu thông tin booking theo mã/số điện thoại và yêu cầu hủy.
- **Dịch vụ, Giới thiệu, Liên hệ (`services.php`, `about.php`, `contact.php`)**: xem tiện ích khách sạn, gửi form liên hệ và đăng ký nhận tin.

### Phía quản trị (`admin/`)
- **Tổng quan (`admin/dashboard.php`)**: thống kê nhanh tình hình đặt phòng và dữ liệu hệ thống qua `api/admin_stats.php`.
- **Quản lý phòng & hạng phòng (`admin/room-list.php`, `admin/room-add.php`, `admin/categories.php`)**: thêm, sửa, xóa phòng và phân loại hạng phòng.
- **Quản lý đơn đặt phòng (`admin/booking-list.php`)**: theo dõi và cập nhật trạng thái booking qua `api/admin_booking_status.php`.
- **Phân quyền (`admin`, `receptionist`, `customer`)**: tách biệt quyền quản trị viên và lễ tân.

### Bảo mật tích hợp
- **PDO Prepared Statements** (`ATTR_EMULATE_PREPARES => false`) chống SQL Injection.
- **CSRF Token** (`hash_equals`) cho các thao tác form và API.
- **Session hardening**: `use_strict_mode`, cookie `HttpOnly`, `SameSite=Lax`, tự tái tạo `session_id` khi đăng nhập.
- **Rate limiting** giới hạn tần suất request (`check_rate_limit`).
- **Apache `.htaccess`**: chặn duyệt thư mục, chặn truy cập trực tiếp vào `config/`, `database/`, `includes/`, dotfiles và cấm chạy script trong `assets/uploads/`.
- **App Secret tách riêng**: đọc từ biến môi trường `APP_SECRET` hoặc tự sinh khóa cục bộ `config/.app_secret.key` (đã loại khỏi Git).

---

## Công nghệ sử dụng

- **Backend:** PHP 8+, MySQL (`utf8mb4`), PDO
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Server:** Apache (XAMPP / Laragon hoặc hosting hỗ trợ PHP + MySQL)

---

## Cấu trúc thư mục

```text
grand-hotel-booking/
├── admin/          # Trang quản trị (dashboard, phòng, hạng phòng, booking)
├── api/            # Các endpoint JSON (public & admin)
├── assets/         # CSS, JS, hình ảnh và thư mục uploads (đã chặn thực thi script)
├── config/         # Kết nối CSDL, xác thực session và cấu hình app secret
├── database/       # File SQL khởi tạo cấu trúc + dữ liệu mẫu (hotel_db.sql)
├── docs/           # Ảnh chụp giao diện phục vụ README
├── includes/       # Header, footer, helper functions, Database wrapper
├── index.php       # Trang chủ
├── rooms.php       # Danh sách phòng
├── room-detail.php # Chi tiết phòng
├── booking.php     # Đặt phòng
├── check-booking.php # Tra cứu & hủy đặt phòng
├── services.php    # Dịch vụ
├── about.php       # Giới thiệu
└── contact.php     # Liên hệ
```

### Các bảng dữ liệu chính (`database/hotel_db.sql`)
`users`, `room_categories`, `rooms`, `room_specifications`, `room_inventory`, `services`, `bookings`, `booking_items`, `payments`, `contacts` *(đi kèm dữ liệu mẫu giả lập để chạy thử ngay)*.

---

## Hướng dẫn chạy local (XAMPP)

1. **Clone hoặc tải mã nguồn** vào thư mục `htdocs`:
   ```bash
   git clone https://github.com/junpuii/grand-hotel-booking.git
   ```
   *(Đặt thư mục dự án trong `C:\xampp\htdocs\grand-hotel-booking`.)*

2. **Bật Apache & MySQL** trên XAMPP Control Panel.

3. **Import cơ sở dữ liệu:**
   - Mở `http://localhost/phpmyadmin`.
   - Tạo database tên **`hotel_db`** (collation `utf8mb4_unicode_ci`).
   - Import file `database/hotel_db.sql`.

4. **Kiểm tra cấu hình kết nối DB (`config/database.php`):**
   - Mặc định đang cấu hình cho XAMPP (`host: 127.0.0.1`, `port: 3306`, `dbname: hotel_db`, `user: root`, `pass: ''`).
   - Khi deploy lên server thật, tham khảo `config/database.example.php` để đổi thông tin DB, đặt biến môi trường `APP_SECRET` (tối thiểu 32 ký tự) và đổi toàn bộ mật khẩu tài khoản mẫu.

5. **Mở trình duyệt:**
   - Trang khách hàng: `http://localhost/grand-hotel-booking/`
   - Trang quản trị: `http://localhost/grand-hotel-booking/admin/`

> Lưu ý: `grand-hotel-booking` dùng **PHP + MySQL** nên không chạy trực tiếp trên GitHub Pages (chỉ hỗ trợ web tĩnh). Để deploy demo online, dùng hosting hỗ trợ PHP 8 + MySQL.

---

## Ảnh giao diện

### Danh sách phòng & bộ lọc tìm kiếm
![Danh sách phòng](docs/screenshots/02-rooms.png)

### Chi tiết phòng & kiểm tra quỹ phòng trống
![Chi tiết phòng](docs/screenshots/03-room-detail.png)

### Thông tin đặt phòng & tạm tính chi phí
![Đặt phòng](docs/screenshots/04-booking.png)

### Tra cứu phiếu xác nhận đặt phòng
![Tra cứu đơn](docs/screenshots/05-check-booking.png)

### Cổng đăng nhập / đăng ký tài khoản
![Đăng nhập hệ thống](docs/screenshots/06-admin-login.png)

---
Đây là sản phẩm đầu tay của em, nếu có thắc mắc hay có nhu cầu làm một trang website thì anh/chị liên hệ em dưới đây
## Liên hệ

- **Tác giả:** Jun Bùi
- **GitHub:** [github.com/junpuii](https://github.com/junpuii)
- **Số điện thoại:** 0943786864
- **Email:** junbui1809@gmail.com

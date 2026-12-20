# Âm Sắc Studio (`app-php/`)

Phiên bản **PHP 8+ MVC** hoàn chỉnh, khớp đúng cấu trúc mô-đun:

- `public/index.php` — Front controller, bảo mật session, autoloader PSR-4
- `public/assets/css/style.css` — Giao diện responsive (thanh điều hướng trên điện thoại nằm ngay phía trên giống máy tính)
- `public/assets/js/app.js` — Trình phát âm thanh, so sánh A/B 2 nguồn (tệp ngoài + kho mẫu), hiện/ẩn mật khẩu, gọi AI
- `public/embed/` — Tiện ích nhúng `iframe` độc lập (`index.html`, `embed.js`, `demo-host.html`)
- `src/Controllers/` — `WebController.php`, `AuthController.php`
- `src/Models/` — `SampleRepository.php`, `CommentModel.php`, `UserModel.php`
- `src/Services/` — `AudioClassifierService.php`, `AudioStorageService.php`, `AnalyticsService.php`
- `templates/` — `layout.php`, `auth.php` (trang đăng nhập/đăng ký toàn màn hình), `home.php`, `browse.php`, `search.php`, `compare.php`, `contribute.php`, `admin.php`
- `storage/` — `library/`, `uploads/`, và `data/` (lưu JSON tự động khi chạy)
- `tests/SampleRepositoryTest.php` — Kiểm thử tự động

## Cách chạy trên máy cục bộ (PHP >= 8.1)

```bash
cd app-php
php -S 127.0.0.1:8000 -t public public/index.php
```

Bật tính năng AI nhận diện giai điệu (tùy chọn):

```bash
export GEMINI_API_KEY="your_api_key_here"
php -S 127.0.0.1:8000 -t public public/index.php
```

Chạy kiểm thử:

```bash
php app-php/tests/SampleRepositoryTest.php
```

## Tài khoản Admin đầu tiên

Trên trang **Đăng ký** (`/?route=register`), khi chưa có tài khoản Admin nào trong `storage/data/users.json`, bạn có thể tích chọn **"Thiết lập tài khoản đầu tiên này làm Quản trị viên (Admin)"** để khởi tạo tài khoản quản trị bằng Email + Mật khẩu riêng.

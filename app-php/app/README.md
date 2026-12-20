# Âm Sắc Studio — PHP thuần (PHP 8+ MVC)

Mã nguồn thuần túy **PHP 8+** đặt trọn trong thư mục `app-php/app/`, **không phụ thuộc Node.js, React, Vite hay Firebase**.

## Cấu trúc thư mục

```text
app-php/app/
├── public/
│   ├── assets/
│   │   ├── css/style.css
│   │   ├── images/          # 13 ảnh phòng thu & ảnh đúng từng nhạc cụ
│   │   └── js/app.js
│   ├── embed/
│   │   ├── demo-host.html
│   │   ├── embed.js
│   │   └── index.html
│   └── index.php            # Front controller duy nhất
├── src/
│   ├── bootstrap.php        # Nạp .env, cấu hình, CSRF, StorageManager
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   └── WebController.php
│   ├── Models/
│   │   ├── CommentModel.php
│   │   ├── FeedbackModel.php
│   │   ├── SampleRepository.php
│   │   └── UserModel.php
│   └── Services/
│       ├── AnalyticsService.php
│       ├── AudioClassifierService.php
│       └── AudioStorageService.php
├── storage/
│   ├── library/queries/     # Dữ liệu JSON tự khởi tạo (samples, users, comments, feedback, analytics)
│   └── uploads/             # Tệp âm thanh người dùng tải lên
├── templates/
│   ├── admin.php
│   ├── auth.php
│   ├── browse.php
│   ├── compare.php
│   ├── contribute.php
│   ├── home.php
│   ├── layout.php
│   └── search.php
├── tests/
│   └── run_tests.php
├── .env.example
├── .gitignore
└── composer.json
```

## Cách chạy trên máy của bạn

1. Mở terminal tại thư mục `app-php/app/`.
2. (Tùy chọn) Sao chép `.env.example` thành `.env`:
   - `GEMINI_API_KEY`: khóa API để bật tính năng Nhận diện AI (cần bật `extension=curl` trong `php.ini`).
   - `ADMIN_EMAIL`: email sẽ tự động nhận quyền **Admin** khi đăng ký. (Nếu để trống, tài khoản đầu tiên có thể tick chọn làm Admin.)
3. Chạy máy chủ PHP tích hợp:
   ```bash
   php -S 127.0.0.1:8000 -t public public/index.php
   ```
   Hoặc trỏ DocumentRoot của **XAMPP / Laragon / Apache / Nginx** vào thư mục `app-php/app/public/`.
4. Mở trình duyệt tại `http://127.0.0.1:8000`.
5. Chạy kiểm thử PHP CLI:
   ```bash
   php tests/run_tests.php
   ```

## Phân quyền 3 cấp

- **Khách** (chưa đăng nhập hoặc vào nhanh bằng nút Khách): xem và nghe toàn bộ **Trang chủ** & **Kho âm thanh**. Vẫn nhìn thấy các mục **Nhận diện AI**, **So sánh A/B**, **Đóng góp** (kèm biểu tượng ổ khóa) nhưng bấm vào sẽ yêu cầu **Đăng nhập / Đăng ký**; server chặn thao tác ghi với mã HTTP **403**.
- **Người dùng đã đăng nhập** (Email + mật khẩu mã hóa `password_hash`): mở đầy đủ Nhận diện AI, So sánh A/B, Đánh giá/Bình luận và Đóng góp.
- **Admin**: toàn quyền thêm/sửa/xóa/duyệt mẫu, kiểm duyệt bình luận, xử lý phản hồi AI và phân quyền tài khoản.

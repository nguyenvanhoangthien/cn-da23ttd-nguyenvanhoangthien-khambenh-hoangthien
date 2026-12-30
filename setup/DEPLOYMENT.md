# Triển khai MedBook trên InfinityFree

## 1. Sao lưu và chuẩn bị database

- Schema chuẩn để khởi tạo database mới là `database/schema.sql` (file riêng `MedBook-database.sql` trong gói phát hành có cùng nội dung). Tạo MySQL database trong bảng điều khiển InfinityFree, chọn database vừa tạo trong phpMyAdmin rồi import file SQL. Schema chỉ tạo bảng, không tạo/chọn tên database và không thêm tài khoản mẫu.
- Sau khi import, mở `register.html` trên website và đăng ký tài khoản đầu tiên. Trong phpMyAdmin, chọn đúng database và chạy `UPDATE users SET role = 'admin' WHERE username = 'TEN_DANG_NHAP_CUA_BAN';` thay tên mẫu bằng username vừa đăng ký. Đăng nhập lại tài khoản đó để khởi tạo chuyên khoa và tài khoản bác sĩ. Không dùng tài khoản mặc định dùng chung.
- Với database đã có dữ liệu, sao lưu trước và chỉ chạy các migration còn thiếu trong `database/migrations/`, theo thứ tự phù hợp với cấu trúc hiện tại: `specialty-info.sql`, `specialty-admin.sql`, `booking-reviews.sql`, `appointment-refunds.sql`, `safe.sql`, `vnpay-sandbox.sql`. Một số migration không thể chạy lại nếu các cột đã tồn tại; kiểm tra schema trước khi áp dụng.
- `safe.sql` thay thế các migration thanh toán cũ đã loại bỏ. Nó kiểm tra cột/index hiện có, dừng nếu phát hiện mã giao dịch trùng và không xóa/ghi đè giao dịch. DDL có thể commit từng bước theo đặc tính MySQL/MariaDB; nếu bị ngắt, kiểm tra trạng thái trước khi tiếp tục.
- Gói hosting không chứa dữ liệu demo. Các script trong `database/seeds/` và `database/maintenance/` không cần thiết khi cài mới; không import dữ liệu demo lên hosting thật.

## 2. Cấu hình riêng cho hosting

1. Sao chép `.env.example` thành `.env` trong web root `htdocs` (hoặc đặt `.env` ngoài web root và cấu hình `MEDBOOK_ENV_FILE` nếu hosting cho phép).
2. Đặt `APP_ENV=hosting`.
3. Điền `DB_HOST_HOSTING`, `DB_PORT_HOSTING`, `DB_NAME_HOSTING`, `DB_USER_HOSTING` và `DB_PASSWORD_HOSTING` bằng chính xác thông tin trong InfinityFree Control Panel.
4. Điền `VNP_HASH_SECRET` trong `.env` riêng tư bằng HashSecret được cấp cho Merchant Sandbox. Không ghi giá trị vào `.env.example`, mã nguồn, GitHub hoặc log. Nếu khóa đã bị lộ, hãy yêu cầu VNPay đổi khóa trước khi kiểm thử.
5. Giữ các Return URL và IPN URL hosting trong `.env`. Đăng ký IPN URL tại cấu hình Merchant Sandbox của VNPay; khai báo trong `.env` không tự đăng ký callback.

`.htaccess` chặn truy cập trực tiếp đến `.env`, file SQL và metadata Git. Sau khi tạo `.env` trên hosting, xác minh bằng trình duyệt rằng `https://datlichkham.freedev.app/.env` trả về 403/404, không phải nội dung file.

## 3. Tải mã nguồn lên

- Giải nén nội dung `MedBook-InfinityFree.zip` trực tiếp vào thư mục `htdocs` của domain để `.htaccess`, `public/`, `app/` và các thư mục dự án nằm ngay trong document root.
- Không tải `.git`, `.env` của máy local, file backup, log hoặc dữ liệu bệnh nhân thật.
- Dự án dùng đường dẫn cơ sở động: `/CN` trên XAMPP và `/` trên hosting.
- Bật HTTPS cho domain trước khi kiểm thử thanh toán. Môi trường `hosting` tự tắt hiển thị lỗi PHP và bật ghi lỗi vào log máy chủ.

## 4. Kiểm tra PHP và database

Chọn PHP 8 trở lên và kiểm tra các extension cần có: `mysqli`, `curl`, `openssl`, `json` và `session`. Mở website, đăng nhập từng vai trò và xác minh kết nối database, ảnh, CSS, JavaScript, lịch hẹn và lịch sử thanh toán.

Không gửi thông tin kết nối hoặc dữ liệu bệnh nhân qua URL hay log. Không đặt HashSecret trong JavaScript hoặc HTML.

## 5. Kiểm tra VNPay Sandbox

- Tạo giao dịch mới, xác minh website chuyển đến cổng Sandbox và Return URL quay về domain hosting.
- Dùng thông tin thẻ test do VNPay công bố cho tài khoản Sandbox. Không dùng thẻ hoặc thông tin thanh toán thật.
- Xác minh IPN từ phía VNPay và xem log máy chủ. Máy chủ VNPay phải truy cập endpoint server-to-server; thử thách JavaScript/anti-bot có thể chặn IPN.
- Nếu IPN không đến, dùng nút kiểm tra trạng thái để kiểm tra QueryDR. Endpoint QueryDR đang đặt theo tài liệu giới thiệu VNPay là `https://sandbox.vnpayment.vn/merchant_webapi/merchant.html` (API truy vấn dùng cùng URL API hoàn trả). Yêu cầu HTTPS giữ xác minh chứng chỉ TLS bật.
- Return đã ký hợp lệ có thể cập nhật giao dịch khi VNPay trả mã phản hồi và trạng thái `00`; giao dịch Sandbox chưa được xác nhận sau 15 phút sẽ hết hạn và lần thử lại tạo mã giao dịch mới. Đây chỉ là môi trường thử nghiệm, không ghi nhận doanh thu thực.
- [Tài liệu giới thiệu VNPay Sandbox](https://sandbox.vnpaytest.vn/apis/docs/gioi-thieu/) hiện nêu URL thanh toán `https://sandbox.vnpayment.vn/paymentv2/vpcpay.html`, còn cấu hình dự án giữ URL từ email Merchant mà chủ dự án cung cấp: `https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html`. Nếu cổng từ chối yêu cầu, xác nhận URL chính xác với VNPay cho Merchant này trước khi thay đổi cấu hình.
- Nếu InfinityFree chặn IPN hoặc không cho PHP gửi HTTPS QueryDR, liên hệ nhà cung cấp. Nếu không hỗ trợ, triển khai trên hosting cho phép webhook server-to-server và outbound cURL; không bỏ xác minh chữ ký hoặc tự ép trạng thái thành công.

Lần kiểm tra public endpoint trước đây nhận được thử thách JavaScript của InfinityFree. Vì VNPay IPN không chạy JavaScript trong trình duyệt, khả năng nhận IPN trên hosting hiện vẫn phải được xác minh thực tế.

## 6. Kiểm tra thanh toán QR

Thực hiện một giao dịch trình diễn có kiểm soát. Bệnh nhân gửi yêu cầu xác nhận; Admin kiểm tra giao dịch ngân hàng và xác nhận hoặc từ chối. Chỉ sau khi Admin xác nhận, thanh toán QR mới được tính vào doanh thu thực tế. VNPay Sandbox luôn được thống kê riêng và không phải doanh thu thật.

Hóa đơn có thể in hoặc lưu PDF từ hộp thoại in của trình duyệt. Không phát hành trạng thái “đã thanh toán” cho giao dịch chưa được xác minh.

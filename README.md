# MedBook – Hệ thống đặt lịch khám bệnh

Đồ án chuyên ngành của **Nguyễn Văn Hoàng Thiên** · DA23TTD  
Liên hệ [hoangthien0343145069@gmail.com](mailto:hoangthien0343145069@gmail.com)

Bệnh nhân có thể tìm bác sĩ, đặt lịch, thanh toán thử nghiệm và xem hồ sơ khám. Bác sĩ quản lý khung giờ, lịch hẹn và đơn thuốc. Quản trị viên quản lý chuyên khoa, tài khoản và doanh thu.

## Chạy trên XAMPP

1. Đặt toàn bộ kho tại `C:\xampp\htdocs\CN`. Bật Apache với mod_rewrite và AllowOverride All, sau đó bật MySQL.
2. Trong phpMyAdmin, tạo cơ sở dữ liệu trống `kham_benh` dùng utf8mb4 và nhập [schema.sql](scr/database/schema.sql). Nếu đã có dữ liệu, sao lưu và xem [hướng dẫn nâng cấp](setup/DEPLOYMENT.md).
3. Sao chép `scr/.env.example` thành `scr/.env` nếu chưa có. Chọn `APP_ENV=local` và chỉnh các biến `DB_*_LOCAL` cho khớp với MySQL. Để thử VNPay, cấu hình thông tin Sandbox trong tệp này.
4. Mở [đăng ký](http://localhost/CN/register.html). Làm theo mục 1 của [hướng dẫn triển khai](setup/DEPLOYMENT.md) để cấp quyền quản trị cho tài khoản đầu tiên, rồi tạo chuyên khoa và bác sĩ.
5. Mở [trang chủ](http://localhost/CN/) để đăng nhập và kiểm tra lịch khám.

## Thư mục

- [scr](scr/) chứa mã nguồn PHP MVC, tài nguyên và các tập lệnh SQL. Khi triển khai lên hosting, dùng nội dung bên trong thư mục này.
- [setup](setup/) chứa hướng dẫn triển khai. Các đường dẫn trong hướng dẫn tính từ `scr/`.
- [progress-report](progress-report/) lưu báo cáo tiến độ.
- [thesis](thesis/) dành cho báo cáo Word, PDF, HTML và bài thuyết trình.
- [refs](refs/) dành cho tài liệu tham khảo.

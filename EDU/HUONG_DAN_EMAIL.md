# EduFlow — tích hợp email Gmail SMTP

## Cập nhật bản EDU đang dùng
1. Sao lưu thư mục EDU và database (phpMyAdmin Export hoặc Admin > Cài đặt > Sao lưu).
2. Giải nén ZIP, chép các file trong thư mục EDU đè vào thư mục website đang dùng. Giữ `config.php` đang sử dụng nếu đã sửa cấu hình DB; giữ các tệp tải lên và `storage/email_config.php` nếu đã cấu hình email từ trước.
3. Bật Apache, MySQL. Nhấp đúp `CAP_NHAT_EMAIL.bat` hoặc chạy PowerShell tại thư mục EDU:
   ```powershell
   & "D:\Xampp control\php\php.exe" update_email.php
   ```
   Script chỉ thêm ba bảng email, không nạp lại khóa học, tài khoản hay đơn hàng. Có thể chạy lại. Nếu cài từ đầu, `install.php` cũng tạo các bảng email.
4. Đăng nhập lại (phiên cũ bị vô hiệu một lần để hỗ trợ thu hồi phiên sau đổi mật khẩu).

## Cấu hình Gmail
1. Chọn một Gmail riêng dành cho hệ thống. Bật xác minh hai bước: https://myaccount.google.com/security
2. Tạo mật khẩu ứng dụng: https://myaccount.google.com/apppasswords (16 ký tự). Một số loại tài khoản Google không cung cấp lựa chọn này. Không nhập mật khẩu Gmail thông thường.
3. Đăng nhập Admin > Cài đặt hệ thống > Email & Gmail SMTP. Nhập địa chỉ Gmail, mật khẩu ứng dụng, chọn 465 TLS (hoặc 587 STARTTLS), bật gửi email và xác nhận bằng mật khẩu Admin. Nhấn lưu.
4. Nhấn Gửi email kiểm tra đến Gmail gửi thư. Kiểm tra Hộp thư đến và Spam. Sau khi thành công, có thể bật yêu cầu xác minh OTP cho đăng ký mới. Tài khoản cũ không bị bắt xác minh lại.
5. Thử bằng tài khoản học viên dùng email thật do bạn kiểm soát. Các địa chỉ .test, .invalid, .example, localhost hoặc example.com/net/org không được gửi thư.

Gmail nhận và chuyển email qua SMTP, không cần cài Gmail plugin hay Composer. Bản này sử dụng SMTP client PHP thuần có kiểm tra chứng chỉ TLS; không dùng PHPMailer. PHP cần `openssl` và `pdo_mysql`, Internet và cổng SMTP ra ngoài. Nếu lỗi CA, dùng CA bundle hợp lệ trong php.ini, không tắt kiểm tra chứng chỉ.

## Các sự kiện
- Chào mừng đăng ký; xác minh email đăng ký mới nếu bật tùy chọn OTP; quên mật khẩu bằng OTP 8 chữ số, 10 phút, 5 lần nhập sai tối đa mỗi mã.
- Đăng ký khóa miễn phí, xác nhận/từ chối thanh toán, minh chứng thanh toán mới gửi Admin, duyệt khóa học và kích hoạt tài khoản, cấp chứng chỉ, phản hồi hỗ trợ, phản hồi hội đàm (theo thông báo nội bộ hiện có).
- Giảng viên thêm chương, bài học, câu hỏi vào khóa đã công khai: thông báo cho học viên đang đăng ký và bật cập nhật khóa học. Tùy chọn nhận email phải bật để gửi email thông thường. OTP bảo mật không phụ thuộc tùy chọn này.
- Mỗi request tự xử lý một email mới sau khi transaction kết thúc. Nhiều email còn lại nằm trong hàng đợi. Để gửi hết, dùng nút Gửi/Gửi lại trong Admin hoặc chạy GUI_EMAIL.bat; worker mặc định xử lý 20 email/lần (tối đa 50). Có thể cấu hình Windows Task Scheduler chạy `php.exe email_worker.php 20` mỗi phút, đặt Start in là thư mục EDU. Không gửi lại thông báo lịch sử; không tự gửi lại email thất bại để tránh gửi trùng. Trạng thái Đã gửi = SMTP chấp nhận, không bảo đảm hộp thư đến. Nếu worker dừng bất ngờ ở Đang gửi, kiểm tra Gmail trước khi thao tác thủ công.

## Bảo mật và vận hành
- Mật khẩu ứng dụng chỉ lưu tại `storage/email_config.php`, không hiện lại trong giao diện, không đưa vào backup JSON. Tệp lưu dưới dạng PHP có quyền truy cập hạn chế, không mã hóa tại chỗ; bảo vệ thư mục và sao lưu riêng, không chia sẻ tệp này. Apache cần cho phép .htaccess; nếu dùng máy chủ khác, cấm truy cập HTTP tới storage và includes.
- Không lưu nội dung OTP vào lịch sử; lưu hash OTP, thời hạn và bộ đếm. OTP không dùng lại. Tùy chọn quên mật khẩu chỉ bật khi SMTP được cấu hình. Sau đổi mật khẩu, phiên đăng nhập khác bị vô hiệu khi truy cập tiếp.
- Nếu đưa website ra Internet, dùng HTTPS, cấu hình quyền file, tài khoản DB riêng, quản lý bí mật ngoài webroot, kiểm tra giới hạn gửi Gmail và triển khai queue worker định kỳ. Không dùng Gmail cá nhân để gửi số lượng lớn. Cần kiểm thử bảo mật, chống spam và kiểm thử đầy đủ trước khi triển khai công khai.
- Sao lưu JSON giữ trạng thái xác minh email, không sao lưu mã OTP, hàng đợi hay thông tin SMTP. Phục hồi sẽ xóa hàng đợi và mã đang tồn tại để tránh gửi thư cũ.
- Đã kiểm tra cú pháp 85 file PHP và kiểm thử giao thức SMTP giả lập qua socket cục bộ (địa chỉ, MIME tiếng Việt, phản hồi chấp nhận, lỗi xác thực 535). Chưa thử gửi qua Gmail thật hay chạy tích hợp MySQL/XAMPP vì môi trường kiểm tra không có PDO MySQL và không có thông tin Gmail. Không có email nào được gửi khi tạo bản ZIP.

# EduFlow LMS — PHP thuần + MySQL (Server-rendered)

Đây là bản chuyển đổi website EduFlow từ HTML/JavaScript sang **ứng dụng PHP thuần**. Toàn bộ trang website đã có đuôi `.php`; không còn trang `.html`, không dùng `localStorage`, không dùng JavaScript `fetch` để xử lý nghiệp vụ. PHP đọc/ghi MySQL và xử lý các form POST ở phía máy chủ. JavaScript còn lại chỉ phục vụ menu di động và hộp xác nhận thao tác.

## 1. Công nghệ

- PHP 8.1+ (khuyến nghị PHP 8.2+)
- MySQL 8+ hoặc MariaDB 10.5+
- PDO MySQL (`pdo_mysql`), Fileinfo
- Apache (XAMPP/Laragon)
- HTML/CSS và JavaScript thuần cho phần hiển thị
- Không dùng Laravel, Symfony, WordPress hay framework PHP.

## 2. Chạy trên XAMPP (Windows)

1. Cài XAMPP có PHP 8.1+ và MySQL.
2. Mở XAMPP Control Panel, bật **Apache** và **MySQL**.
3. Chép toàn bộ nội dung thư mục `EduFlow_LMS_PHP_NATIVE` vào `C:\xampp\htdocs\` để `portal.php` nằm trực tiếp trong `htdocs`. Nếu muốn dùng thư mục con, hãy cấu hình VirtualHost có DocumentRoot trỏ thẳng vào thư mục dự án vì đường dẫn nội bộ hiện dùng `/`.
4. Mở `config.php`. Mặc định phù hợp XAMPP mới:

   ```php
   'db_host' => '127.0.0.1',
   'db_port' => '3306',
   'db_name' => 'eduflow_lms_native',
   'db_user' => 'root',
   'db_pass' => '',
   ```

5. Mở CMD trong `C:\xampp\htdocs\` và chạy:

   ```bat
   C:\xampp\php\php.exe install.php
   C:\xampp\php\php.exe create_admin.php
   ```

   Lệnh đầu tạo database, bảng và dữ liệu khóa học mẫu. Lệnh thứ hai yêu cầu nhập tên, email và mật khẩu Admin.
6. Mở website tại **http://localhost/portal.php**.

Nếu PHP báo thiếu `pdo_mysql` hoặc `fileinfo`, bật extension tương ứng trong `php.ini` của XAMPP rồi khởi động lại Apache.

## 3. Cấu trúc trang PHP

- **Cổng chung:** `portal.php`, `auth.php`, `courses.php`, `course_detail.php`.
- **Học viên:** `index.php`, `my_courses.php`, `favorites.php`, `lecture.php`, `quiz.php`, `certificates.php`, `checkout.php`, `checkout_success.php`, `checkout_failed.php`, `review.php`, `notifications.php`, `profile.php`, `support.php`.
- **Giảng viên:** `instructor/instructor_dashboard.php`, `course_create.php`, `course_manage.php`, `lecture_manage.php`, `students_list.php`, `instructor_profile.php`.
- **Admin:** `admin/admin_dashboard.php`, `admin_courses.php`, `admin_orders.php`, `admin_users.php`, `admin_instructors.php`, `admin_reviews.php`, `admin_support.php`, `admin_settings.php`, `admin_logs.php`.

`includes/pages/` chứa giao diện PHP của từng trang; `includes/functions.php` chứa các hàm dùng chung; `includes/bootstrap.php` kết nối MySQL, khởi tạo session và xác định người dùng; `action.php` xử lý toàn bộ form và nghiệp vụ.

## 4. Chức năng đã chuyển sang PHP/MySQL

### Học viên

- Đăng ký/đăng nhập/đăng xuất; đổi mật khẩu; phân quyền theo tài khoản.
- Duyệt, tìm kiếm, lọc khóa học theo từ khóa, danh mục, trình độ và mức giá.
- Đăng ký khóa học miễn phí; gửi đơn khóa học trả phí và theo dõi trạng thái.
- Học bài, xem video minh họa hoặc video YouTube, lưu tiến độ trên database.
- Lưu khóa học yêu thích, lưu ghi chú cá nhân, đánh dấu bài học đã lưu.
- Làm trắc nghiệm, chấm điểm ở phía PHP; chứng chỉ tự cấp khi hoàn thành toàn bộ bài học và đạt bài kiểm tra nếu khóa học có câu hỏi.
- Đánh giá khóa học, xem thông báo, gửi yêu cầu hỗ trợ và câu hỏi cho giảng viên.
- Tham gia Hội đàm học viên: tạo chủ đề, tìm kiếm, lọc danh mục, phản hồi và báo cáo nội dung.
- Cập nhật hồ sơ gồm ngày sinh, giới tính, địa chỉ, ảnh đại diện và tùy chọn thông báo.

### Giảng viên

- Tạo/chỉnh sửa khóa học; tải ảnh bìa lên máy chủ.
- Tạo chương, bài học dạng đọc/video và câu hỏi trắc nghiệm.
- Theo dõi trạng thái duyệt, danh sách học viên và tiến độ.
- Cập nhật hồ sơ và mật khẩu.
- Tham gia Cộng đồng giảng viên riêng biệt để trao đổi chuyên môn, chia sẻ học liệu và phản hồi chủ đề.

### Admin

- Dashboard thống kê từ database.
- Tạo, chỉnh sửa, duyệt, ẩn, từ chối và xóa khóa học (chỉ xóa khi chưa có học viên đăng ký).
- Tạo tài khoản, đổi vai trò, duyệt giảng viên, khóa/mở tài khoản.
- Xác nhận/từ chối đơn thanh toán thủ công; chỉ mở khóa học sau khi Admin xác nhận.
- Kiểm duyệt đánh giá, phản hồi yêu cầu hỗ trợ.
- Quản lý hai không gian hội đàm, ghim/ẩn/hiện chủ đề và xử lý báo cáo nội dung.
- Cấu hình tên website, mô tả, hướng dẫn thanh toán, danh mục và logo.
- Xem nhật ký quản trị; xuất và phục hồi bản sao lưu JSON.

## 5. Hội đàm cộng đồng (mới)

- **Hội đàm học viên** (`community.php?space=students`): chỉ tài khoản học viên đang hoạt động được xem, tạo chủ đề và phản hồi.
- **Cộng đồng giảng viên** (`community.php?space=instructors`): chỉ tài khoản giảng viên đang hoạt động được xem, tạo chủ đề và phản hồi.
- Hai không gian được tách riêng ở cả giao diện lẫn kiểm tra quyền phía PHP; học viên không thể đọc hoặc đăng vào khu vực giảng viên và ngược lại.
- Thành viên có thể tạo chủ đề theo danh mục, tìm kiếm, lọc danh mục, phản hồi, ẩn nội dung do mình tạo và báo cáo nội dung không phù hợp.
- Admin có trang `/admin/admin_community.php` để xem hai cộng đồng, ẩn/hiện chủ đề và phản hồi, ghim chủ đề và xử lý báo cáo.
- Khi có người phản hồi chủ đề, tác giả chủ đề nhận thông báo trong hệ thống.
- Đây là **diễn đàn trao đổi theo chủ đề (không phải chat trực tiếp thời gian thực)**; nội dung được lưu vào MySQL và tải lại khi mở trang.

Bảng mới: `community_topics`, `community_replies`, `community_reports`. Chạy lại `php install.php` sau khi cập nhật để tạo các bảng này; lệnh `CREATE TABLE IF NOT EXISTS` không xóa dữ liệu đang có. Sao lưu và phục hồi JSON đã được cập nhật để bao gồm dữ liệu hội đàm; backup cũ không có các bảng mới vẫn được chấp nhận và khôi phục các bảng hội đàm ở trạng thái rỗng.

## 6. Dữ liệu khóa học mẫu

Installer nạp 12 khóa học từ danh mục gốc của dự án HTML và một khóa học miễn phí “Bắt đầu cùng EduFlow”. Các chương/bài học trong 12 khóa học là **nội dung minh họa** để kiểm thử luồng. Trước khi mở website cho học viên thật, Admin/giảng viên cần thay bằng giáo trình, video, tài liệu và nội dung do đơn vị sở hữu.

Các số lượng học viên/đánh giá mẫu trong catalog gốc không được nạp thành dữ liệu thống kê thật. Số học viên và điểm đánh giá trên website sẽ được tính từ lượt ghi danh/đánh giá thực trong database.

## 7. Thanh toán

Website có quy trình đơn hàng trả phí và Admin xác nhận thủ công. **Chưa tích hợp cổng thanh toán, ngân hàng, webhook hoặc tự động đối soát**. Không nhập thông tin thẻ/OTP vào website này. Muốn thu tiền tự động cần tích hợp cổng thanh toán thật và xác minh webhook phía máy chủ.

## 8. Bảo mật và vận hành

- Mật khẩu lưu bằng `password_hash()` và xác minh bằng `password_verify()`.
- Truy vấn database dùng PDO prepared statements.
- Kiểm tra session và vai trò ở phía máy chủ; form POST có CSRF token.
- Có giới hạn số lần đăng nhập; upload ảnh kiểm tra MIME và dung lượng; thư mục upload chặn thực thi PHP.
- Admin có thể xuất/khôi phục JSON. File backup có chứa dữ liệu người dùng và hash mật khẩu; phải giữ riêng tư. Phục hồi sẽ ghi đè dữ liệu hiện tại.
- Trước khi triển khai Internet: bật HTTPS, đổi mật khẩu MySQL, dùng database user riêng (không dùng root), giới hạn upload, cấu hình backup định kỳ và kiểm thử bảo mật.

## 9. Kiểm thử trong môi trường tạo mã

Đã chạy `php -l` cho toàn bộ tệp PHP và rà soát để xác nhận không còn trang `.html`, không còn `localStorage` hoặc `fetch()` trong luồng website. Môi trường tạo gói hiện không có extension `pdo_mysql` và không chạy MySQL, nên **chưa thể xác nhận kết nối database/luồng trình duyệt trên XAMPP ngay tại đây**. Cần chạy `install.php`, tạo Admin và kiểm thử trên XAMPP/Laragon theo các bước trên.

## Nâng cấp học liệu và dashboard
Xem [NANG_CAP_EDUFLOW.md](NANG_CAP_EDUFLOW.md). Chạy lại `php install.php` sau khi sao lưu database.

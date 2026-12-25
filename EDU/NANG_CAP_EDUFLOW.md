# EduFlow — Nâng cấp học liệu và dashboard Admin

## Cài đặt / nâng cấp trên XAMPP
1. Sao lưu thư mục dự án và xuất database `eduflow_lms_native` trong phpMyAdmin trước khi thay đổi. Không xóa database cũ.
2. Giải nén ZIP, chép đè mã nguồn vào thư mục `EduFlow` hiện tại. Giữ cấu hình `config.php` của bạn nếu đã sửa thông tin kết nối. Không ghi đè ảnh upload hoặc minh chứng thanh toán mới của bạn.
3. Bật MySQL và Apache trong XAMPP. Mở CMD trong thư mục dự án (ví dụ `C:\xampp\htdocs\EduFlow`).
4. Chạy `C:\xampp\php\php.exe install.php` (hoặc đường dẫn PHP XAMPP thực tế). Bước này bắt buộc vì bổ sung cột chapter_id và nạp học liệu. Không cần tạo admin lần nữa nếu đã có tài khoản.
5. Nếu cài lần đầu, chạy thêm `C:\xampp\php\php.exe create_admin.php`.
6. Mở `http://localhost/EduFlow/portal.php` (điều chỉnh theo đường dẫn đang sử dụng), đăng nhập Admin và mở Tổng quan.

## Học liệu
- 15 khóa trong danh mục mẫu: 12 khóa gốc, khóa hướng dẫn EduFlow, HTML cho người mới bắt đầu và Python.
- 43 chương, 215 bài học mẫu, 645 câu trắc nghiệm (15/chương), bốn đáp án và chấm điểm PHP. Mỗi khóa chuyên môn gồm 3 chương, mỗi chương 5 bài học. Khóa hướng dẫn có 1 chương.
- Mỗi bài học có kiến thức cốt lõi, ví dụ/bài tập thực hành và tự kiểm tra. Đây là học liệu tóm tắt mới biên soạn, không phải bản sao các khóa học có bản quyền.
- Video YouTube tham khảo theo chương, hiển thị trực tiếp ở bài đầu chương và liên kết ở các bài còn lại. Một video dài có thể dùng chung cho nhiều bài/chương. Video chủ yếu tiếng Anh; một số đường dẫn được lấy từ trang giới thiệu khóa học. Chưa kiểm tra phát thực tế từng video trên trình duyệt, quyền nhúng có thể thay đổi. Có nút xem trên YouTube. Khóa hướng dẫn EduFlow dùng nội dung nội bộ, không có video giả về nền tảng.
- Các nguồn video: freeCodeCamp (JavaScript, Figma, Python, React, HTML, Pandas, Prompt Engineering), Simplilearn (Digital Marketing, Content Marketing), Alex The Analyst (SQL, Power BI), Oxford Online English (Business English), Product Management 101 (video được dẫn từ Anupam Decoded), Edinburgh Photographic Society (video nhiếp ảnh), Adobe Live (Lightroom), ExcelIsFun (Excel). ID video nằm trong `curriculum/topics.txt`.
- Câu hỏi được chia theo chapter_id; câu hỏi do giảng viên tạo trước đây được giữ ở mục tổng hợp. Chứng chỉ mới yêu cầu hoàn thành bài học và đạt ít nhất 60% ở mọi nhóm kiểm tra. Chứng chỉ đã cấp không bị thu hồi.
- Installer tái sử dụng ID bài học mẫu cũ và giữ các bài đã chỉnh sửa, tài khoản, đơn hàng, tiến độ. Việc thêm bài học có thể làm thay đổi tỷ lệ hoàn thành. Dữ liệu tự tạo ngoài danh mục không được ghi đè; nếu HTML/Python tồn tại với đúng tên, chương mới được bổ sung vào khóa hiện có. Chạy lại installer không nhân bản bản ghi seed. Nếu đã sửa hoặc xóa riêng các mục seed, hãy kiểm tra lại danh mục sau khi chạy.

## Dashboard Admin
- Chọn ngày/tháng/năm và ngày thuộc kỳ, đi tới kỳ trước/sau hoặc trở về hiện tại.
- KPI người dùng mới, khóa học mới, đăng ký mới, doanh thu đơn approved. So sánh với kỳ trước; biểu đồ cột theo giờ/ngày/tháng; bảng số liệu; top 5 khóa học theo đăng ký.
- Doanh thu theo ngày xác nhận `verified_at`, thay thế bằng `decided_at` hoặc `created_at` nếu dữ liệu cũ thiếu. Các mục chờ xử lý là số hiện tại toàn hệ thống, không chịu bộ lọc.
- Không sinh dữ liệu doanh thu/học viên ảo; kỳ chưa có giao dịch hiển thị 0.

## Kiểm tra
- Kiểm tra cú pháp toàn bộ tệp PHP bằng `php -l`.
- Kiểm tra logic sinh seed bằng PDO giả lập: 43 chương, 215 bài, 645 câu hỏi với 4 phương án không trùng, đáp án hợp lệ, ID không trùng.
- Môi trường tạo bản nâng cấp không có MySQL/PDO MySQL, nên chưa chạy thử tích hợp MySQL/XAMPP và chưa kiểm tra trực quan giao diện trong trình duyệt. Hãy chạy installer và thử trên database đã sao lưu.

## Sửa lỗi Unknown column chapter_id
Sao lưu database, bật MySQL, chạy CAP_NHAT_DATABASE.bat hoặc chạy install.php với PHP CLI đúng cấu hình config.php. FIX_CHAPTER_ID.sql là tùy chọn sửa nhanh cấu trúc trong phpMyAdmin (chọn đúng database trước); vẫn cần chạy installer để nạp chương, bài giảng và câu hỏi. Không xóa database.

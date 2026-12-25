# EduFlow – thông báo và ưu đãi học viên

## Cập nhật website đang chạy
1. Sao lưu thư mục EDU và database trong phpMyAdmin.
2. Giải nén bản mới vào thư mục htdocs/EDU, thay thế mã nguồn (giữ cấu hình config.php và các dữ liệu tải lên/SMTP đang dùng nếu khác bản ZIP).
3. Bật Apache và MySQL trong XAMPP. Chạy CAP_NHAT_UU_DAI.bat. Script chỉ bổ sung bảng/cột và đánh dấu các khóa đã công khai hiện tại, không nạp lại dữ liệu.
4. Mở http://localhost/EDU/ và đăng nhập. Nếu cài thư mục khác, thay EDU bằng tên thư mục tương ứng.

## Chính sách mặc định (có thể chỉnh trong includes/engagement.php)
- Học viên tạo tài khoản mới: mã giảm 10%, hạn 7 ngày; nếu bật xác minh email, cấp sau xác minh.
- Học viên có tài khoản từ 90 ngày trở lên: mã tri ân 15%, hạn 14 ngày kể từ khi nhận; cấp lần đầu khi truy cập website sau khi đủ điều kiện. Mỗi loại mã cấp một lần/tài khoản.
- Mã dành riêng cho tài khoản, chỉ áp dụng một mã/đơn mới, một khóa trả phí; mã được giữ khi đơn chờ duyệt và được trả lại nếu Admin từ chối (nếu còn hạn). Đơn đã tạo giữ nguyên giá. QR lấy số tiền đã giảm từ đơn hàng phía máy chủ.
- Khóa học mới được công khai lần đầu: thông báo trong ứng dụng đến học viên đang hoạt động, không gửi lại nếu ẩn rồi duyệt lại. Khóa đã công khai trước khi cập nhật không được thông báo hàng loạt.
- Chuông và menu Thông báo hiển thị số đỏ, ẩn khi bằng 0, kiểm tra lại mỗi 15 giây khi trang đang hiển thị. Danh sách ưu tiên chưa đọc và nền đỏ nhạt. Khi có thông báo đến trong lúc đang mở danh sách, tải lại trang để xem nội dung mới.
- Gmail chỉ gửi nếu đã bật SMTP và người dùng bật tùy chọn email/cập nhật khóa học. Hàng đợi nhiều email cần chạy GUI_EMAIL.bat hoặc cấu hình Windows Task Scheduler chạy email_worker.php định kỳ.

## Kiểm thử trên XAMPP
- Đăng ký học viên mới và xác minh email (nếu bật): xem mã WELCOME và chuông đỏ.
- Dùng tài khoản học viên đã tạo hơn 90 ngày: xem mã LOYAL, đăng nhập lại không tạo thêm mã.
- Giảng viên tạo khóa mới, Admin duyệt: học viên nhận thông báo; duyệt lại không gửi trùng.
- Đánh dấu một thông báo, đánh dấu tất cả, xóa: kiểm tra số đỏ giảm đúng, ẩn khi hết.
- Mua khóa trả phí: chọn mã, đối chiếu số tiền sau giảm trên đơn/QR; thử mã đã dùng hoặc của người khác phải bị từ chối nếu gửi yêu cầu tạo đơn mới.
- Admin từ chối đơn: mã còn hạn được dùng lại. Admin xác nhận: mã không dùng lại được.

Đã kiểm tra cú pháp PHP và JavaScript; chưa chạy kiểm thử MySQL/XAMPP thực tế vì môi trường đóng gói không có MySQL/PDO MySQL.

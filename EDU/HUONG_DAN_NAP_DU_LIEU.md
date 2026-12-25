# EduFlow — nạp dữ liệu trình diễn cho 3 vai trò

**Chỉ sử dụng trên localhost hoặc cơ sở dữ liệu thử nghiệm.** Dữ liệu mô phỏng được xác định là dữ liệu mẫu và không đại diện cho thanh toán ngân hàng, đánh giá hay người học thực tế. Dashboard cộng cả dữ liệu mẫu và dữ liệu hiện có, có cảnh báo trên giao diện. Không sử dụng báo cáo này để đối soát thực tế.

## Cập nhật
1. Sao lưu thư mục và xuất database hiện tại bằng phpMyAdmin. Không xóa database.
2. Giải nén, chép đè các file vào thư mục EduFlow hiện tại. Giữ `config.php` nếu đã tùy chỉnh.
3. Bật MySQL và Apache. Nhấp đúp `NAP_DU_LIEU.bat`, xác nhận sau khi đã sao lưu. Script chạy `install.php` để nâng cấp cấu trúc và học liệu trước khi chạy `seed_data.php`.
4. Lưu mật khẩu mẫu được tạo ngẫu nhiên và in trong cửa sổ Terminal. Đăng xuất tài khoản đang dùng trước khi đăng nhập tài khoản khác.

Hoặc chạy từ PowerShell trong thư mục dự án:

```powershell
& 'D:\Xampp control\php\php.exe' install.php
& 'D:\Xampp control\php\php.exe' seed_data.php
```

## Tài khoản mẫu
| Vai trò | Email |
|---|---|
| Admin | admin@eduflow.test |
| Giảng viên JavaScript/React | gv01@eduflow.test |
| Học viên có tiến độ và chứng chỉ | hv001@eduflow.test |
| Các học viên khác | hv002@eduflow.test đến hv096@eduflow.test |

Mật khẩu chung cho tài khoản mẫu được sinh ngẫu nhiên ở lần nạp đầu tiên (không có mật khẩu cố định trong mã nguồn). Nếu quên mật khẩu, dùng `& 'D:\Xampp control\php\php.exe' seed_data.php --reset-passwords` để chỉ đổi mật khẩu của tài khoản mẫu và đăng xuất các phiên mẫu. Không thay đổi mật khẩu tài khoản thông thường.

## Phạm vi dữ liệu
- 96 học viên hoạt động + 1 học viên bị khóa, 12 giảng viên hoạt động + 1 chờ duyệt, 1 admin mẫu.
- Gán giảng viên cho các khóa học mẫu chưa có chủ sở hữu; không thay thế giảng viên đã gán. Khóa cũ giữ nguyên trạng thái, thêm 3 khóa mẫu riêng ở các trạng thái chờ duyệt, ẩn và từ chối.
- Đăng ký khóa học, đơn hàng thanh toán mô phỏng, tiến độ bài giảng, điểm kiểm tra đạt/chưa đạt, chứng chỉ đủ điều kiện, đánh giá, yêu thích, ghi chú, đánh dấu bài học, thông báo, phiếu hỗ trợ, chủ đề và phản hồi cộng đồng, báo cáo kiểm duyệt và nhật ký.
- Các đơn mẫu không có biên lai hay mã giao dịch ngân hàng thực. Không giả tạo minh chứng thanh toán và không thay đổi quy trình duyệt đơn thực.
- Thời gian được tính theo thời điểm chạy, với tài khoản trải trong khoảng 12 tháng, đăng ký không sớm hơn ngày tạo tài khoản hoặc khóa học. Các ngày/tháng không có hoạt động hợp lệ vẫn bằng 0.
- Nạp dữ liệu bằng transaction và marker định danh nội bộ giữ nguyên từ phiên bản trước để tránh nạp trùng. Chạy lại không khôi phục bản ghi mẫu đã xóa; không xóa marker để ép nạp lại. Nếu cần bộ dữ liệu mới sạch, dùng database thử nghiệm riêng.
- Cấu trúc và nội dung bài giảng gốc từ bản Fix ChapterID được giữ lại. Cài đặt lại có thể cập nhật nội dung mẫu cũ theo installer hiện có.

## Cập nhật từ bản trước
Chạy `NAP_DU_LIEU.bat` để chuẩn hóa tên, nội dung và email của tài khoản đã nạp. Mật khẩu cũ vẫn giữ nguyên. Mã giao dịch đã cấp được giữ nguyên để tránh thay đổi thông tin chuyển khoản đã cấp.

# Cập nhật thanh toán EduFlow – đối soát chuyển khoản ngân hàng

## Cách hoạt động
1. Admin vào **Cài đặt** và cấu hình mã ngân hàng VietQR, số tài khoản, tên chủ tài khoản.
2. Học viên tạo đơn. EduFlow sinh mã chuyển khoản duy nhất dạng `EFyymmddXXXXXX`.
3. Trang thanh toán hiển thị QR VietQR với đúng số tiền và nội dung mã đơn.
4. Học viên chuyển khoản, nhập tên người chuyển, mã giao dịch trên biên lai, thời gian (nếu có) và tải biên lai JPG/PNG/WEBP/PDF (tối đa 5 MB).
5. Admin vào **Đơn thanh toán**, mở biên lai, tự kiểm tra giao dịch tiền vào trong ứng dụng ngân hàng/sao kê, rồi nhập mã giao dịch thực tế trên sao kê để xác nhận.
6. Chỉ khi có biên lai + mã giao dịch học viên cung cấp + mã giao dịch Admin đối chiếu, hệ thống mới cho phép duyệt và tự động ghi danh học viên.

**Quan trọng:** Biên lai tải lên có thể bị chỉnh sửa. Nó không chứng minh chắc chắn tiền đã vào tài khoản. Admin phải đối chiếu giao dịch thực nhận, số tiền và nội dung chuyển khoản trên ngân hàng. Đây là quy trình bán thủ công, chưa có webhook ngân hàng tự động.

## Cập nhật vào dự án đang chạy (giữ nguyên dữ liệu)
1. Sao lưu database trước khi cập nhật: Admin > Cài đặt > Tải bản sao lưu JSON, hoặc export database bằng phpMyAdmin.
2. Giải nén gói update và copy các tệp/thư mục bên trong vào `D:\Xampp control\htdocs\EduFlow`, chọn ghi đè khi được hỏi.
3. Không ghi đè `config.php`, không xóa thư mục `uploads`, không xóa database.
4. Bật MySQL và Apache. Mở PowerShell tại thư mục dự án và chạy:

```powershell
& "D:\Xampp control\php\php.exe" install.php
```

Lệnh này tạo các cột thanh toán còn thiếu bằng `ALTER TABLE` không phá dữ liệu cũ. Không cần chạy `create_admin.php` lại.
5. Đăng nhập Admin > Cài đặt, nhập thông tin ngân hàng và lưu.
6. Thử bằng một tài khoản học viên khác, tạo đơn khóa học trả phí, chuyển thử khoản tiền nhỏ hoặc dùng môi trường test riêng; không tự xác nhận một giao dịch chưa nhận được.

## Các cột mới trong orders
- `transfer_code`: mã nội dung chuyển khoản duy nhất.
- `payer_name`, `bank_transaction_id`, `paid_at`: thông tin học viên khai báo.
- `payment_proof_path`, `proof_uploaded_at`: tệp minh chứng và thời điểm tải.
- `verified_transaction_id`, `verified_at`, `verified_by`: dấu vết đối soát của Admin.

Tệp biên lai lưu trong `storage/payment_proofs/`, chặn truy cập trực tiếp bằng `.htaccess`; chỉ Admin đã đăng nhập mới xem được qua `payment_proof.php`.

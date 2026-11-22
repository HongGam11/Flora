# Flora

Website bán thời trang nữ bằng PHP MVC, MySQLi, HTML, CSS và JavaScript. Website có cửa hàng, quản trị và trang dành cho nhân viên vận chuyển.

## Cập nhật trang đang chạy

Sao lưu mã nguồn và cơ sở dữ liệu hiện tại. Chép mã nguồn mới vào thư mục Flora đang chạy. Giữ bản `database.php`, cấu hình SePay riêng sau khi thay khóa cũ và ảnh đã tải lên trong thư mục `uploads/` của máy đang chạy. Không nhập lại SQL mẫu trên cơ sở dữ liệu đang sử dụng. Nếu chưa có bảng `shipments` và `shipment_events`, chọn database `flora` rồi chạy `scripts/shipping_migration.sql`.

Trên database Flora đang sử dụng, nhập thêm `scripts/login_throttle_migration.sql` trước khi đăng nhập với mã nguồn mới. Dữ liệu nam từ các bản cũ vẫn ở DB để giữ tham chiếu đơn hàng, còn danh sách và biểu mẫu quản lý danh mục/sản phẩm áp dụng cho nhóm Thời trang nữ.

## Cài trên XAMPP từ đầu

1. Đặt thư mục `flora` vào `C:\xampp\htdocs\flora`. Bật Apache và MySQL trong XAMPP. Dùng PHP 8.2 trở lên với MySQLi, mbstring và DOM.
2. Với máy chưa có cơ sở dữ liệu Flora, nhập duy nhất `Flora_database.sql` bằng phpMyAdmin. File này chứa dữ liệu sản phẩm mẫu, bảng vận chuyển và bảng `login_throttle` (18 bảng tất cả).
3. Đối chiếu host, tên cơ sở dữ liệu và thông tin MySQL trong `database.php` với máy đang cài.
4. Mở `http://localhost/flora/index.php`. Tài khoản mẫu và mật khẩu dùng khi demo tại máy local được ghi trong phần SEED của file SQL. Admin vào mục **Tài khoản** để tạo một tài khoản riêng và đổi vai trò thành **Nhân viên vận chuyển**.
5. Để tự hủy đơn online quá hạn, đặt Windows Task Scheduler chạy lệnh dưới đây mỗi phút. Có thể chạy trực tiếp một lượt trong CMD để kiểm tra số đơn được xử lý.

```cmd
"C:\xampp\php\php.exe" "C:\xampp\htdocs\flora\scripts\expire_orders.php"
```

## Cấu hình QR SePay

Trên máy vận hành, sao chép `app/config.local.example.php` thành `app/config.local.php` và điền thông tin SePay. Dùng địa chỉ HTTPS của website đang chạy để cấu hình webhook POST tới `index.php?route=sepay_webhook`. Cấu hình riêng của máy chủ nằm ngoài bản chia sẻ. Nếu cấu hình cũ từng được chia sẻ, thay khóa ngay trong webhook SePay và đặt lại cùng khóa mới trong cấu hình riêng trên máy chạy. Nếu giao diện không cho đổi khóa, tạo webhook HMAC mới với cùng URL và tắt webhook cũ sau khi xác nhận webhook mới hoạt động. Đối chiếu các đơn đã ghi nhận thanh toán với giao dịch ngân hàng trước khi giao hàng.

Chuyển khoản QR có thể nhận tiền thật. Ví trả sau và thao tác hoàn tiền của admin là mô phỏng. Giao dịch QR đến sau khi đơn bị hủy hiện cần được đối soát riêng.

## Đăng nhập và ảnh demo

- Giới hạn đăng nhập là 8 lần mỗi email và 60 lần mỗi địa chỉ IP trong 15 phút. Đăng nhập đúng xóa bộ đếm email, còn bộ đếm IP vẫn giới hạn tổng lượng yêu cầu. Mật khẩu mới cần ít nhất 8 ký tự, có chữ cái, chữ số (0–9) và ký tự đặc biệt, tối đa 72 byte. Đổi mật khẩu tài khoản mẫu trước khi đưa website lên mạng.
- Các ảnh sản phẩm mẫu dùng URL ngoài. Khi ảnh tải lỗi, cửa hàng và trang quản trị hiển thị ảnh dự phòng. Để demo offline, dùng trang quản lý ảnh để tải ảnh nhóm sở hữu hoặc được phép sử dụng và đặt lại ảnh chính.

## Kịch bản demo

| Luồng | Thao tác và kết quả cần thấy |
|---|---|
| Quản trị hàng hóa | Tạo danh mục con, sản phẩm, biến thể và ảnh chính. Mở bán rồi xóa mềm. Kiểm tra sản phẩm biến mất ở cửa hàng và có thể mở bán lại. |
| Định dạng mô tả | Bôi đen đoạn văn và chọn In đậm, In nghiêng hoặc Danh sách. Mở Xem trước, lưu rồi kiểm tra trang chi tiết sản phẩm. |
| COD | Đặt đơn, xác nhận trong quản trị, tạo vận đơn, nhận hàng và xác nhận đã thu COD khi giao thành công. |
| Ví trả sau | Chọn kỳ hạn và xác nhận mô phỏng. Kiểm tra trạng thái thanh toán trong chi tiết đơn. |
| Hoàn hàng | Nhân viên vận chuyển đánh dấu Hoàn hàng. Cửa hàng vào Quản lý vận chuyển và xác nhận đã nhận kiện. Kiểm tra đơn Đã hủy, tồn kho được cộng một lần. |
| Hoàn tiền mô phỏng | Với đơn đã trả tiền và đã hủy, admin mở chi tiết và ghi nhận hoàn tiền mô phỏng. Khách thấy kết quả trong đơn hàng. |
| Báo cáo | Mở Tổng quan và Báo cáo để đối chiếu số đơn hoàn tất, khách đã mua và doanh thu tiền hàng. |

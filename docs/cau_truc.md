# Cấu trúc mã nguồn Flora

| Vị trí | Trách nhiệm |
|---|---|
| `index.php`, `app/bootstrap.php`, `app/core/Router.php` | Khởi tạo ứng dụng, điều hướng và kiểm tra vai trò. |
| `app/controllers/` | Cửa hàng, tài khoản, giỏ hàng, đặt đơn, thanh toán, đơn của khách và vận chuyển. |
| `app/controllers/admin/` | Tổng quan, danh mục, sản phẩm, biến thể và kho, đơn, mã giảm giá, tài khoản và báo cáo. |
| `app/models/` | Truy vấn sản phẩm, dữ liệu giỏ, đơn, giao dịch thanh toán, tài khoản và báo cáo. |
| `app/services/` | Giá, tạo đơn, SePay, tự hủy đơn, hủy và hoàn kho, vận chuyển và hoàn tiền mô phỏng. |
| `app/views/storefront/page.php` | Trang chủ, danh sách và chi tiết sản phẩm. |
| `app/views/checkout/`, `app/views/orders/` | Đặt hàng, chuyển khoản QR, Ví trả sau mô phỏng và theo dõi đơn. |
| `app/views/admin/`, `app/views/shipping/` | Giao diện quản trị, xác nhận nhận hàng hoàn và vận chuyển. |
| `assets/`, `uploads/products/` | CSS, JS, ảnh giao diện và ảnh sản phẩm tải lên. |
| `flora_database (2).sql` | 15 bảng lõi và dữ liệu mẫu. |
| `scripts/shipping_migration.sql` | Thêm hai bảng vận chuyển và vai trò vận chuyển. |
| `scripts/expire_orders.php` | Tác vụ PHP dòng lệnh để hủy đơn online hết hạn. |
| `docs/Flora_Database.md`, `docs/Flora_ERD.png` | Thiết kế dữ liệu và ERD lõi. |
| `README.md` | Cài đặt mới, cập nhật và kịch bản demo. |

Cấu hình riêng của SePay đặt ở `app/config.local.php` trên máy vận hành. Bản chia sẻ cung cấp `app/config.local.example.php`.

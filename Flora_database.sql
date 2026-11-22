-- Flora: cai dat moi tren may chua co database flora.
-- =====================================================================
-- FLORA - Website bán quần áo 
-- Triển khai SQL theo Flora_Database.md (18 bảng, MariaDB 10.4.32 / XAMPP)

-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE DATABASE flora
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE flora;

-- ---------------------------------------------------------------------
-- 3.1 users - Tài khoản
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(255) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  phone         VARCHAR(20)  NULL,
  address       VARCHAR(500) NULL,
  role          VARCHAR(20)  NOT NULL DEFAULT 'customer',
  status        VARCHAR(20)  NOT NULL DEFAULT 'active',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT chk_users_role   CHECK (role   IN ('admin', 'staff', 'customer')),
  CONSTRAINT chk_users_status CHECK (status IN ('active', 'disabled'))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.2 categories - Danh mục (nhóm gốc + danh mục con)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id  INT UNSIGNED NULL,                     -- NULL với nhóm gốc
  name       VARCHAR(100) NOT NULL,
  status     VARCHAR(20)  NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  -- Lưu ý: parent_id NULL thì UNIQUE không chặn trùng tên nhóm gốc.
  -- Hai nhóm gốc cố định được tạo bằng seed; PHP không cho thêm/xóa nhóm gốc.
  UNIQUE KEY uq_categories_parent_name (parent_id, name),
  CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id)
    REFERENCES categories (id) ON DELETE RESTRICT,
  CONSTRAINT chk_categories_status CHECK (status IN ('active', 'inactive'))
  -- Không tự tham chiếu / không tạo cấp ba: PHP kiểm tra (MySQL không cho CHECK
  -- dùng cột AUTO_INCREMENT nên không thể viết parent_id <> id).
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.5 sizes / 3.6 colors  (tạo trước products/variants)
-- ---------------------------------------------------------------------
CREATE TABLE sizes (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(20) NOT NULL,                  -- S, M, L, XL, 28, 29...
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sizes_name (name)
) ENGINE=InnoDB;

CREATE TABLE colors (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name     VARCHAR(50) NOT NULL,
  hex_code CHAR(7) NULL,                            -- ví dụ #FFFFFF
  PRIMARY KEY (id),
  UNIQUE KEY uq_colors_name (name)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.3 products - Sản phẩm (không lưu giá và tồn kho)
-- ---------------------------------------------------------------------
CREATE TABLE products (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id       INT UNSIGNED NOT NULL,          -- phải là danh mục con (PHP kiểm tra)
  name              VARCHAR(200) NOT NULL,
  description       TEXT NULL,
  discount_percent  DECIMAL(5,2) NOT NULL DEFAULT 0,
  discount_start_at DATETIME NULL,
  discount_end_at   DATETIME NULL,
  is_featured       BOOLEAN NOT NULL DEFAULT 0,
  status            VARCHAR(20) NOT NULL DEFAULT 'inactive',
  published_at      DATETIME NULL,                  -- ngày mở bán lần đầu
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_category_status (category_id, status),
  KEY idx_products_status_featured (status, is_featured),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON DELETE RESTRICT,
  CONSTRAINT chk_products_status   CHECK (status IN ('active', 'inactive')),
  CONSTRAINT chk_products_discount CHECK (discount_percent BETWEEN 0 AND 100),
  -- Có giảm giá thì phải có khoảng thời gian hợp lệ: bắt đầu < kết thúc
  CONSTRAINT chk_products_discount_time CHECK (
    discount_percent = 0
    OR (discount_start_at IS NOT NULL AND discount_end_at IS NOT NULL
        AND discount_start_at < discount_end_at)
  )
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.4 product_images - Ảnh sản phẩm
-- ---------------------------------------------------------------------
CREATE TABLE product_images (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  color_id   INT UNSIGNED NULL,                     -- NULL với ảnh chung
  image_path VARCHAR(500) NOT NULL,
  is_main    BOOLEAN NOT NULL DEFAULT 0,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  -- Cột sinh: bằng product_id chỉ ở ảnh chính, NULL ở ảnh khác.
  -- UNIQUE bên dưới => tối đa một ảnh chính mỗi sản phẩm.
  main_product_id INT UNSIGNED
    GENERATED ALWAYS AS (IF(is_main = 1, product_id, NULL)) VIRTUAL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_product_images_one_main (main_product_id),
  KEY idx_product_images_product_sort (product_id, sort_order),
  KEY idx_product_images_color (color_id),
  CONSTRAINT fk_product_images_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE CASCADE,
  CONSTRAINT fk_product_images_color FOREIGN KEY (color_id)
    REFERENCES colors (id) ON DELETE RESTRICT
  -- color_id phải là màu của ít nhất một biến thể cùng product_id:
  -- FK không đủ bảo đảm, PHP kiểm tra trong transaction khóa sản phẩm.
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.7 product_variants - Biến thể, giá và tồn kho
-- ---------------------------------------------------------------------
CREATE TABLE product_variants (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id     INT UNSIGNED NOT NULL,
  size_id        INT UNSIGNED NOT NULL,
  color_id       INT UNSIGNED NOT NULL,
  original_price DECIMAL(12,0) NOT NULL,            -- giá bán trước giảm
  stock          INT UNSIGNED NOT NULL DEFAULT 0,
  status         VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_variants_product_size_color (product_id, size_id, color_id),
  KEY idx_variants_product_status_price (product_id, status, original_price),
  KEY idx_variants_size (size_id),
  KEY idx_variants_color (color_id),
  CONSTRAINT fk_variants_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE RESTRICT,
  CONSTRAINT fk_variants_size FOREIGN KEY (size_id)
    REFERENCES sizes (id) ON DELETE RESTRICT,
  CONSTRAINT fk_variants_color FOREIGN KEY (color_id)
    REFERENCES colors (id) ON DELETE RESTRICT,
  CONSTRAINT chk_variants_price  CHECK (original_price > 0),
  CONSTRAINT chk_variants_status CHECK (status IN ('active', 'inactive'))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.8 carts / 3.9 cart_items - Giỏ hàng
-- ---------------------------------------------------------------------
CREATE TABLE carts (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_carts_user (user_id),               -- mỗi tài khoản tối đa một giỏ
  CONSTRAINT fk_carts_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id    INT UNSIGNED NOT NULL,
  variant_id INT UNSIGNED NOT NULL,
  quantity   INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cart_items_cart_variant (cart_id, variant_id),
  KEY idx_cart_items_variant (variant_id),
  CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id)
    REFERENCES carts (id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_variant FOREIGN KEY (variant_id)
    REFERENCES product_variants (id) ON DELETE CASCADE,
  CONSTRAINT chk_cart_items_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.10 coupons - Mã giảm giá
-- ---------------------------------------------------------------------
CREATE TABLE coupons (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code                VARCHAR(50) NOT NULL,         -- chuẩn hóa viết hoa ở PHP
  description         VARCHAR(255) NULL,
  discount_type       VARCHAR(20) NOT NULL,         -- percent / fixed
  discount_value      DECIMAL(12,2) NOT NULL,
  max_discount_amount DECIMAL(12,0) NULL,           -- bắt buộc với percent, NULL với fixed
  min_order_amount    DECIMAL(12,0) NOT NULL DEFAULT 0,
  start_at            DATETIME NOT NULL,
  end_at              DATETIME NOT NULL,
  usage_limit         INT UNSIGNED NULL,
  per_user_limit      INT UNSIGNED NULL,
  status              VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_coupons_code (code),
  CONSTRAINT chk_coupons_type   CHECK (discount_type IN ('percent', 'fixed')),
  CONSTRAINT chk_coupons_status CHECK (status IN ('active', 'inactive')),
  CONSTRAINT chk_coupons_value  CHECK (discount_value > 0),
  CONSTRAINT chk_coupons_percent CHECK (discount_type <> 'percent' OR discount_value <= 100),
  CONSTRAINT chk_coupons_fixed_int CHECK (discount_type <> 'fixed' OR discount_value = FLOOR(discount_value)),
  CONSTRAINT chk_coupons_max CHECK (
    (discount_type = 'percent' AND max_discount_amount IS NOT NULL AND max_discount_amount > 0)
    OR (discount_type = 'fixed' AND max_discount_amount IS NULL)
  ),
  CONSTRAINT chk_coupons_min   CHECK (min_order_amount >= 0),
  CONSTRAINT chk_coupons_time  CHECK (end_at > start_at),
  CONSTRAINT chk_coupons_usage CHECK (usage_limit IS NULL OR usage_limit > 0),
  CONSTRAINT chk_coupons_per_user CHECK (per_user_limit IS NULL OR per_user_limit > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.11 orders - Đơn hàng (chứa snapshot tại lúc đặt)
-- ---------------------------------------------------------------------
CREATE TABLE orders (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_code         VARCHAR(40) NOT NULL,          -- tiền tố Flora + chuỗi ngẫu nhiên
  checkout_token     CHAR(64)    NOT NULL,          -- chống tạo đơn trùng
  user_id            INT UNSIGNED NOT NULL,
  recipient_name     VARCHAR(100) NOT NULL,
  recipient_phone    VARCHAR(20)  NOT NULL,
  shipping_address   VARCHAR(500) NOT NULL,
  note               TEXT NULL,
  subtotal           DECIMAL(12,0) NOT NULL,        -- tiền hàng sau giảm sản phẩm
  coupon_id          INT UNSIGNED NULL,
  coupon_code        VARCHAR(50) NULL,
  coupon_discount    DECIMAL(12,0) NOT NULL DEFAULT 0,
  shipping_fee       DECIMAL(12,0) NOT NULL,
  total_amount       DECIMAL(12,0) NOT NULL,
  payment_method     VARCHAR(20) NOT NULL,
  payment_status     VARCHAR(20) NOT NULL DEFAULT 'unpaid',
  status             VARCHAR(20) NOT NULL DEFAULT 'pending',
  payment_expires_at DATETIME NULL,
  cancel_reason      VARCHAR(500) NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  completed_at       DATETIME NULL,
  cancelled_at       DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_code  (order_code),
  UNIQUE KEY uq_orders_token (checkout_token),
  KEY idx_orders_user_created       (user_id, created_at, id),
  KEY idx_orders_status_created     (status, created_at, id),
  KEY idx_orders_status_pay_done    (status, payment_status, completed_at),
  KEY idx_orders_status_pay_expires (status, payment_status, payment_expires_at),
  KEY idx_orders_coupon_status_user (coupon_id, status, user_id),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id)
    REFERENCES coupons (id) ON DELETE RESTRICT,
  CONSTRAINT chk_orders_amounts CHECK (
    subtotal >= 0 AND shipping_fee >= 0 AND total_amount >= 0
    AND coupon_discount >= 0 AND coupon_discount <= subtotal
  ),
  -- total = subtotal - coupon_discount + shipping_fee
  CONSTRAINT chk_orders_total CHECK (total_amount = subtotal - coupon_discount + shipping_fee),
  -- Không dùng mã: coupon_id/coupon_code NULL và coupon_discount = 0
  CONSTRAINT chk_orders_coupon CHECK (
    (coupon_id IS NULL AND coupon_code IS NULL AND coupon_discount = 0)
    OR (coupon_id IS NOT NULL AND coupon_code IS NOT NULL)
  ),
  CONSTRAINT chk_orders_pay_method CHECK (payment_method IN ('cod', 'ewallet', 'paylater')),
  CONSTRAINT chk_orders_pay_status CHECK (payment_status IN ('unpaid', 'paid', 'refunded', 'not_required')),
  CONSTRAINT chk_orders_status CHECK (status IN ('pending', 'confirmed', 'shipping', 'completed', 'cancelled')),
  -- Đơn 0đ <=> not_required (mục 5.1)
  CONSTRAINT chk_orders_zero_total CHECK (
    (total_amount = 0 AND payment_status = 'not_required')
    OR (total_amount > 0 AND payment_status <> 'not_required')
  ),
  -- Hạn thanh toán chỉ có với online và tổng > 0
  CONSTRAINT chk_orders_expires CHECK (
    (payment_expires_at IS NOT NULL) = (payment_method <> 'cod' AND total_amount > 0)
  ),
  CONSTRAINT chk_orders_cancel CHECK (
    (status = 'cancelled') = (cancelled_at IS NOT NULL)
    AND (cancel_reason IS NULL OR status = 'cancelled')
  ),
  CONSTRAINT chk_orders_completed CHECK ((status = 'completed') = (completed_at IS NOT NULL))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.12 order_items - Chi tiết đơn (snapshot)
-- ---------------------------------------------------------------------
CREATE TABLE order_items (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id            INT UNSIGNED NOT NULL,
  variant_id          INT UNSIGNED NOT NULL,
  product_name        VARCHAR(200) NOT NULL,
  size_name           VARCHAR(20)  NOT NULL,
  color_name          VARCHAR(50)  NOT NULL,
  quantity            INT UNSIGNED NOT NULL,
  original_unit_price DECIMAL(12,0) NOT NULL,
  unit_price          DECIMAL(12,0) NOT NULL,       -- giá sau giảm sản phẩm, trước mã
  PRIMARY KEY (id),
  UNIQUE KEY uq_order_items_order_variant (order_id, variant_id),
  KEY idx_order_items_variant (variant_id),
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
    REFERENCES orders (id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_items_variant FOREIGN KEY (variant_id)
    REFERENCES product_variants (id) ON DELETE RESTRICT,
  CONSTRAINT chk_order_items_qty   CHECK (quantity > 0),
  CONSTRAINT chk_order_items_price CHECK (
    original_unit_price > 0 AND unit_price >= 0 AND unit_price <= original_unit_price
  )
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.13 payment_transactions - Thanh toán và hoàn tiền
-- ---------------------------------------------------------------------
CREATE TABLE payment_transactions (
  id                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id                INT UNSIGNED NOT NULL,
  transaction_code        VARCHAR(64)  NOT NULL,
  transaction_type        VARCHAR(20)  NOT NULL,    -- payment / refund
  original_transaction_id INT UNSIGNED NULL,        -- NULL với payment
  payment_method          VARCHAR(20)  NOT NULL,
  amount                  DECIMAL(12,0) NOT NULL,
  status                  VARCHAR(20)  NOT NULL,    -- pending / success / failed
  is_simulated            BOOLEAN NOT NULL DEFAULT 1,
  created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at            DATETIME NULL,
  processed_by            INT UNSIGNED NULL,        -- NULL khi hệ thống xử lý
  result_message          VARCHAR(500) NULL,
  -- Cột sinh: loại giao dịch chỉ khi success, ngược lại NULL.
  -- UNIQUE (order_id, success_type) => tối đa 1 payment success và
  -- 1 refund success mỗi đơn (mục 3.13).
  success_type            VARCHAR(20)
    GENERATED ALWAYS AS (IF(status = 'success', transaction_type, NULL)) VIRTUAL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payment_code (transaction_code),
  UNIQUE KEY uq_payment_one_success (order_id, success_type),
  KEY idx_payment_order_created (order_id, created_at, id),
  KEY idx_payment_original (original_transaction_id),
  KEY idx_payment_processed_by (processed_by),
  CONSTRAINT fk_payment_order FOREIGN KEY (order_id)
    REFERENCES orders (id) ON DELETE RESTRICT,
  CONSTRAINT fk_payment_original FOREIGN KEY (original_transaction_id)
    REFERENCES payment_transactions (id) ON DELETE RESTRICT,
  CONSTRAINT fk_payment_processed_by FOREIGN KEY (processed_by)
    REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT chk_payment_type   CHECK (transaction_type IN ('payment', 'refund')),
  CONSTRAINT chk_payment_method CHECK (payment_method IN ('cod', 'ewallet', 'paylater')),
  CONSTRAINT chk_payment_status CHECK (status IN ('pending', 'success', 'failed')),
  CONSTRAINT chk_payment_amount CHECK (amount > 0),
  -- payment không có giao dịch gốc; refund phải có
  CONSTRAINT chk_payment_original CHECK (
    (transaction_type = 'payment' AND original_transaction_id IS NULL)
    OR (transaction_type = 'refund' AND original_transaction_id IS NOT NULL)
  ),
  -- pending <=> processed_at NULL; success/failed phải có processed_at
  CONSTRAINT chk_payment_processed CHECK ((status = 'pending') = (processed_at IS NULL))
  -- Refund phải trỏ đúng payment success cùng đơn, cùng phương thức và không
  -- tự tham chiếu: FK/CHECK không kiểm tra được, PHP kiểm tra (mục 11).
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.14 order_status_history - Lịch sử đơn (chỉ thêm, không sửa/xóa)
-- ---------------------------------------------------------------------
CREATE TABLE order_status_history (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id   INT UNSIGNED NOT NULL,
  changed_by INT UNSIGNED NULL,                     -- NULL nếu hệ thống
  old_status VARCHAR(20) NULL,                      -- NULL ở lần tạo
  new_status VARCHAR(20) NOT NULL,
  note       VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_history_order_created (order_id, created_at, id),
  KEY idx_history_changed_by (changed_by),
  CONSTRAINT fk_history_order FOREIGN KEY (order_id)
    REFERENCES orders (id) ON DELETE RESTRICT,
  CONSTRAINT fk_history_changed_by FOREIGN KEY (changed_by)
    REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT chk_history_new CHECK (new_status IN ('pending', 'confirmed', 'shipping', 'completed', 'cancelled')),
  CONSTRAINT chk_history_old CHECK (
    old_status IS NULL OR old_status IN ('pending', 'confirmed', 'shipping', 'completed', 'cancelled')
  )
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3.15 user_events - Hành vi người dùng
-- ---------------------------------------------------------------------
CREATE TABLE user_events (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NULL,                 -- NULL nếu chưa đăng nhập
  session_key    VARCHAR(64) NOT NULL,              -- mã phiên theo dõi, không phải token xác thực
  event_type     VARCHAR(20) NOT NULL,
  product_id     INT UNSIGNED NULL,
  search_keyword VARCHAR(255) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_events_user (user_id),
  KEY idx_events_type_created (event_type, created_at),
  KEY idx_events_product_type_created (product_id, event_type, created_at),
  CONSTRAINT fk_events_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_events_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE RESTRICT,
  CONSTRAINT chk_events_type CHECK (event_type IN ('view_product', 'search', 'add_to_cart')),
  -- view_product / add_to_cart: có product_id, không có từ khóa.
  -- search: có từ khóa, không có product_id.
  CONSTRAINT chk_events_shape CHECK (
    (event_type IN ('view_product', 'add_to_cart') AND product_id IS NOT NULL AND search_keyword IS NULL)
    OR (event_type = 'search' AND search_keyword IS NOT NULL AND product_id IS NULL)
  )
  -- Quy tắc "add_to_cart bắt buộc có user_id" do PHP kiểm tra: MySQL không cho
  -- CHECK trên cột user_id vì cột này có FK ON DELETE SET NULL.
) ENGINE=InnoDB;

-- =====================================================================
-- SEED DỮ LIỆU (mục 13, bước 4)
-- =====================================================================

-- Tài khoản demo (mật khẩu: Flora@123)
INSERT INTO users (full_name, email, password_hash, phone, address, role) VALUES
  ('Quản trị Flora', 'admin@flora.local',    '$2y$10$G71dAn4JjpWe0Xo/wEFmj.hgdMk2PLex97yY.GiH0KK53ouD8kIO6', '0900000001', 'TP. Hồ Chí Minh', 'admin'),
  ('Nhân viên Flora','staff@flora.local',    '$2y$10$G71dAn4JjpWe0Xo/wEFmj.hgdMk2PLex97yY.GiH0KK53ouD8kIO6', '0900000002', 'TP. Hồ Chí Minh', 'staff'),
  ('Khách hàng Demo','customer@flora.local', '$2y$10$G71dAn4JjpWe0Xo/wEFmj.hgdMk2PLex97yY.GiH0KK53ouD8kIO6', '0900000003', '1 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'customer');

-- Hai nhóm gốc cố định
INSERT INTO categories (parent_id, name) VALUES
  (NULL, 'Thời trang nam'),
  (NULL, 'Thời trang nữ');

-- Danh mục con ban đầu theo tài liệu
INSERT INTO categories (parent_id, name)
SELECT r.id, c.child_name
FROM (
  SELECT 'Thời trang nam' AS root_name, 'Áo thun'   AS child_name UNION ALL
  SELECT 'Thời trang nam', 'Áo sơ mi'  UNION ALL
  SELECT 'Thời trang nam', 'Áo khoác'  UNION ALL
  SELECT 'Thời trang nam', 'Quần jean' UNION ALL
  SELECT 'Thời trang nam', 'Quần short' UNION ALL
  SELECT 'Thời trang nữ',  'Áo thun'   UNION ALL
  SELECT 'Thời trang nữ',  'Áo kiểu'   UNION ALL
  SELECT 'Thời trang nữ',  'Quần đùi'  UNION ALL
  SELECT 'Thời trang nữ',  'Chân váy'  UNION ALL
  SELECT 'Thời trang nữ',  'Áo sơ mi'  UNION ALL
  SELECT 'Thời trang nữ',  'Đầm'       UNION ALL
  -- Bổ sung (ngoài danh sách ban đầu): shop có ảnh quần jean nữ
  SELECT 'Thời trang nữ',  'Quần jean'
) AS c
JOIN categories r ON r.name = c.root_name AND r.parent_id IS NULL;

INSERT INTO sizes (name, sort_order) VALUES
  ('S', 1), ('M', 2), ('L', 3), ('XL', 4), ('XXL', 5),
  ('28', 10), ('29', 11), ('30', 12), ('31', 13), ('32', 14);

INSERT INTO colors (name, hex_code) VALUES
  ('Đen',       '#000000'),
  ('Trắng',     '#FFFFFF'),
  ('Xanh',      '#1F4E9C'),
  ('Xanh nhạt', '#A9C7E8'),
  ('Xanh đậm',  '#1B3A6B'),
  ('Xanh đen',  '#1C2B3A'),
  ('Xám',       '#808080'),
  ('Xám đen',   '#3A3A3A'),
  ('Vàng',      '#F2C94C'),
  ('Hồng',      '#F4A6C0'),
  ('Be',        '#D8C3A5');

-- ---------------------------------------------------------------------
-- Mã giảm giá mẫu
INSERT INTO coupons
  (code, description, discount_type, discount_value, max_discount_amount,
   min_order_amount, start_at, end_at, usage_limit, per_user_limit)
VALUES
  ('FLORA10', 'Giảm 10% tối đa 50.000đ cho đơn từ 200.000đ',
   'percent', 10, 50000, 200000,
   UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 90 DAY), 100, 1),
  ('GIAM30K', 'Giảm 30.000đ cho đơn từ 300.000đ',
   'fixed', 30000, NULL, 300000,
   UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 90 DAY), NULL, 2);

-- =====================================================================
-- VIEW HỖ TRỢ (không có trong tài liệu - tiện xem chi tiết sản phẩm)
-- Giá hiện hành = làm tròn(original_price x (1 - giảm%/100)) nếu chương
-- trình giảm đang hiệu lực (bắt đầu <= hiện tại < kết thúc), ngược lại
-- bằng original_price. Server PHP vẫn tự tính lại khi đặt hàng.
-- =====================================================================
CREATE VIEW v_product_details AS
SELECT  p.id              AS product_id,
        root.name         AS nhom,
        cat.name          AS danh_muc,
        p.name            AS san_pham,
        p.status          AS trang_thai_sp,
        c.name            AS mau,
        sz.name           AS size,
        v.id              AS variant_id,
        v.original_price  AS gia_goc,
        CASE
          WHEN p.discount_percent > 0
           AND p.discount_start_at <= UTC_TIMESTAMP()
           AND UTC_TIMESTAMP() < p.discount_end_at
          THEN ROUND(v.original_price * (1 - p.discount_percent / 100), 0)
          ELSE v.original_price
        END               AS gia_hien_hanh,
        v.stock           AS ton_kho,
        v.status          AS trang_thai_bien_the,
        img.image_path    AS anh_mau
FROM products p
JOIN categories cat  ON cat.id  = p.category_id
JOIN categories root ON root.id = cat.parent_id
JOIN product_variants v ON v.product_id = p.id
JOIN colors c  ON c.id  = v.color_id
JOIN sizes  sz ON sz.id = v.size_id
LEFT JOIN product_images img
       ON img.product_id = p.id AND img.color_id = v.color_id;


-- Chạy trên database flora hiện tại, không import lại SQL mẫu.
ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_role;
ALTER TABLE users ADD CONSTRAINT chk_users_role CHECK (role IN ('admin','staff','customer','carrier'));
CREATE TABLE IF NOT EXISTS shipments (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 order_id INT UNSIGNED NOT NULL UNIQUE,
 tracking_code VARCHAR(40) NOT NULL UNIQUE,
 status VARCHAR(20) NOT NULL DEFAULT 'waiting',
 carrier_id INT UNSIGNED NULL,
 sender_name VARCHAR(100) NOT NULL,
 sender_phone VARCHAR(20) NOT NULL,
 sender_address VARCHAR(500) NOT NULL,
 print_opened_at DATETIME NULL,
 picked_up_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(order_id) REFERENCES orders(id),
 FOREIGN KEY(carrier_id) REFERENCES users(id),
 CHECK(status IN ('waiting','shipping','delivered','failed','returned','cancelled'))
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS shipment_events (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 shipment_id INT UNSIGNED NOT NULL,
 status VARCHAR(20) NOT NULL,
 note VARCHAR(500) NOT NULL,
 actor_id INT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(shipment_id) REFERENCES shipments(id),
 FOREIGN KEY(actor_id) REFERENCES users(id)
) ENGINE=InnoDB;


-- Flora: nạp bổ sung dữ liệu sản phẩm vào database đang chọn.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
START TRANSACTION;
SET @flora_root = (
  SELECT CASE WHEN COUNT(*) = 1 THEN MAX(id) ELSE NULL END
  FROM categories WHERE parent_id IS NULL AND name = 'Thời trang nữ'
    AND status = 'active'
);
SET @flora_added = 0;

INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0x42e1bb992067e1baa56d USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x42e1bb992067e1baa56d USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0x56c3a179 USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x56c3a179 USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0x59e1babf6d USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x59e1babf6d USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0xc3816f USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0xc3816f206b69e1bb8375 USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b69e1bb8375 USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0xc490e1baa76d USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc490e1baa76d USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO sizes (name, sort_order) SELECT CONVERT(0x4c USING utf8mb4), 30 FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sizes WHERE name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO sizes (name, sort_order) SELECT CONVERT(0x4d USING utf8mb4), 20 FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sizes WHERE name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO sizes (name, sort_order) SELECT CONVERT(0x53 USING utf8mb4), 10 FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sizes WHERE name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x48e1bb936e67 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x48e1bb936e67206b656d USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x48e1bb936e67206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x4b656d USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x4b656d2078616e68 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x4b656d2078616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x4ec3a275 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x4ec3a275206d6f636861 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x4ec3a275206d6f636861 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x5472e1baaf6e67 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x54c3ad6d USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x54c3ad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x56c3a06e67 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x56c3a06e6720c491e1bb8f USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x56c3a06e6720c491e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e68 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e682064c6b0c6a16e67 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e682064c6b0c6a16e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e68206b656d USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e68206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e68206d696e USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e68206d696e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e68206d696e74 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e68206d696e74 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e68206e617679 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e68206e617679 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e6820c491656e USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e6820c491656e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e6820c491e1baad6d USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e6820c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58c3a16d USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0xc490656e USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0xc490e1bb8f USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0xc490e1bb8f206be1babb USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0xc490e1bb8f206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0xc490e1bb8f20c491e1baad6d USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0xc490e1bb8f20c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci);

-- Áo hoodie in hình có mặt trái chải xù mềm
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f20686f6f64696520696e2068c3ac6e682063c3b3206de1bab774207472c3a169206368e1baa3692078c3b9206de1bb816d USING utf8mb4), CONVERT(0xc3a16f20686f6f646965207461792064c3a0692076e1baa3206de1bb816d0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a204c656e2064e1bb8774206b696d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f20686f6f64696520696e2068c3ac6e682063c3b3206de1bab774207472c3a169206368e1baa3692078c3b9206de1bb816d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 290000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 310000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f353034322f6c617267655f312e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f353034322f6c617267655f322e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo hoodie có mặt trái chải xù
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f20686f6f6469652063c3b3206de1bab774207472c3a169206368e1baa3692078c3b9 USING utf8mb4), CONVERT(0xc3a16f20686f6f646965207461792064c3a0692076e1baa369206de1bb816d0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a204c656e2064e1bb8774206b696d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f20686f6f6469652063c3b3206de1bab774207472c3a169206368e1baa3692078c3b9 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f30372f38612f303738616536336361633232316165633535623166353863333761353133373164373062316334652e6a70673f696d77696474683d32313630 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f63332f39342f633339346562363139653733653237623162386532613765376238323732333639306562643639342e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f37332f65632f373365633863373833373664326662343936303931623331316461646136396361366331646531362e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f35622f36372f356236373535353435386332613239626335366164656630636136326534343937386564656466392e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo hoodie kéo khoá dáng ngắn
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f20686f6f646965206bc3a96f206b686fc3a12064c3a16e67206e67e1baaf6e USING utf8mb4), CONVERT(0xc3a16f20686f6f646965207461792064c3a0692076e1baa369206de1bb816d0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a2076e1baa369207468e1bba56e670a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f20686f6f646965206bc3a96f206b686fc3a12064c3a16e67206e67e1baaf6e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f20c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 9
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f20c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f34382f34382f343834386237363935366661636364373933363831323365366435353637663064383463613662372e6a70673f696d77696474683d32313630 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f66372f66372f663766373065356135336635373862646633346466373339336435376363313363303033363931372e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f64382f39662f643839663133613033353634623263393566336430383532346266376230363938323637373838642e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f20c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f35362f36362f353636363061633235333937616630666138386635353330333132326661323865336330323962632e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f20c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo polo có dây rút
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f20706f6c6f2063c3b32064c3a2792072c3ba74 USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a2076e1baa369207468756e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f20706f6c6f2063c3b32064c3a2792072c3ba74 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 349000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 349000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 349000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 349000, 9
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f66622f33332f666233336534656138383665666634633865656536383939373630656435646531323932656630302e6a70673f696d77696474683d32313630 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f63622f35642f636235646338623335333230326634656137666530386665336263376561303564363733353032362e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f34302f39362f343039363232363265323337396363366266613565376139303365386262316164306465616136342e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f61612f61332f616161336535346664346137663938303263643233643231313939393764396132626463396339352e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo polo len kiểu
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f20706f6c6f206c656e206b69e1bb8375 USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a2076e1baa369207468756e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f20706f6c6f206c656e206b69e1bb8375 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 429000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e6820c491656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 429000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e6820c491656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f62697a7765622e646b7463646e2e6e65742f7468756d622f3130323478313032342f3130302f3535322f3233382f70726f64756374732f303930342d636f70792d31322e6a70673f763d31373930343831333632363137 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e6820c491656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f62697a7765622e646b7463646e2e6e65742f7468756d622f3130323478313032342f3130302f3535322f3233382f70726f64756374732f68656e6c65796e617679362e6a70673f763d31373930343831333632363137 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e6820c491656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo Khoác Kéo Khóa Dáng Ngắn
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f204b686fc3a163204bc3a96f204b68c3b3612044c3a16e67204e67e1baaf6e USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a204368e1baa574206c69e1bb877520636f74746f6e207068612063686f2062e1bb81206de1bab774206b68c3b42072c3a16f2c20436869207469e1babf74206e68756e672074c4836d20c491c6b0e1bba363207068e1bb91692074e1baa1692063e1bb9520c3a16f2076c3a02063e1bb95207461790a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a069207468c3a26e203531636d202c2072e1bb996e67207468616e203534636d0a2d204d3a2064c3a069207468c3a26e20353220636d202c2072e1bb996e67207468616e203536636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f204b686fc3a163204bc3a96f204b68c3b3612044c3a16e67204e67e1baaf6e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 9
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e756e69716c6f2e636f6d2f55512f5354332f766e2f696d61676573676f6f64732f3438373531362f6974656d2f766e676f6f64735f33385f3438373531365f3378342e6a7067 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e756e69716c6f2e636f6d2f55512f5354332f766e2f696d61676573676f6f64732f3438373531362f7375622f766e676f6f64735f3438373531365f737562355f3378342e6a70673f77696474683d343030 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e756e69716c6f2e636f6d2f55512f5354332f766e2f696d61676573676f6f64732f3438373531362f6974656d2f766e676f6f64735f33305f3438373531365f3378342e6a706778 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo Khoác Blouson Cản Gió
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f204b686fc3a16320426c6f75736f6e2043e1baa36e204769c3b3 USING utf8mb4), CONVERT(0x73e1baa36e207068e1baa96d20c491c6b0e1bba363206cc3a06d2074e1bbab2076e1baad74206c69e1bb87752074c3a169206368e1babf0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a204368e1baa574206c69e1bb877520636f74746f6e207068612063686f2062e1bb81206de1bab774206b68c3b42072c3a16f2c20436869207469e1babf74206e68756e672074c4836d20c491c6b0e1bba363207068e1bb91692074e1baa1692063e1bb9520c3a16f2076c3a02063e1bb95207461790a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a069207468c3a26e203531636d202c2072e1bb996e67207468c3a26e203534636d0a2d204d3a2064c3a069207468c3a26e20353220636d202c2072e1bb996e67207468c3a26e203536636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f204b686fc3a16320426c6f75736f6e2043e1baa36e204769c3b3 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 439000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 449000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e756e69716c6f2e636f6d2f55512f5354332f766e2f696d61676573676f6f64732f3438373833322f6974656d2f766e676f6f64735f30315f3438373833325f3378342e6a70673f77696474683d343030 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e756e69716c6f2e636f6d2f55512f5354332f766e2f696d61676573676f6f64732f3438373833322f7375622f766e676f6f64735f3438373833325f737562345f3378342e6a70673f77696474683d343030 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Bộ gấm tơ nữ Lam Chi
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x42e1bb992067e1baa56d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0x42e1bb992067e1baa56d2074c6a1206ee1bbaf204c616d20436869 USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2047e1baa56d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a06920c3a16f203632636d2c2064c3a06920746179203532636d2c2076c3b26e67206e67e1bbb163203930636d2c2076c3b26e6720656f203935636d0a2d4d3a2064c3a06920c3a16f2036322c35636d2c2064c3a06920746179203533636d2c2076c3b26e67206e67e1bbb163203934636d2c2076c3b26e6720656f203939636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0x42e1bb992067e1baa56d2074c6a1206ee1bbaf204c616d20436869 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f34365f62363565313032636164386134333265383332373935386237656564626233335f3130323478313032342e706e67 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f65636f6e6963655f32303438345f3735305f38303762613738363132353134363137613861616232393333376664656330645f3130323478313032342e706e67 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Bộ gấm tơ nữ Hạ Điệp
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x42e1bb992067e1baa56d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0x42e1bb992067e1baa56d2074c6a1206ee1bbaf2048e1baa120c49069e1bb8770 USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2047e1baa56d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a06920c3a16f203632636d2c2064c3a06920746179203532636d2c2076c3b26e67206e67e1bbb163203930636d2c2076c3b26e6720656f203935636d0a2d4d3a2064c3a06920c3a16f2036322c35636d2c2064c3a06920746179203533636d2c2076c3b26e67206e67e1bbb163203934636d2c2076c3b26e6720656f203939636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0x42e1bb992067e1baa56d2074c6a1206ee1bbaf2048e1baa120c49069e1bb8770 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f33375f65646232373761366164636234666334616561386330356334363739663033385f3130323478313032342e706e67 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f33385f65326662333863366261656334653530393434383265343365613733653635625f3130323478313032342e706e67 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67206b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Bộ gấm tơ nữ Hoài Dao
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x42e1bb992067e1baa56d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0x42e1bb992067e1baa56d2074c6a1206ee1bbaf20486fc3a0692044616f USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2047e1baa56d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a06920c3a16f203632636d2c2064c3a06920746179203532636d2c2076c3b26e67206e67e1bbb163203930636d2c2076c3b26e6720656f203935636d0a2d4d3a2064c3a06920c3a16f2036322c35636d2c2064c3a06920746179203533636d2c2076c3b26e67206e67e1bbb163203934636d2c2076c3b26e6720656f203939636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0x42e1bb992067e1baa56d2074c6a1206ee1bbaf20486fc3a0692044616f USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e6720c491e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e6720c491e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f33375f65646232373761366164636234666334616561386330356334363739663033385f3130323478313032342e706e67 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e6720c491e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f65636f6e6963653230343039305f3735305f66386539326437303230373534376131613936306165393362303333636130625f3130323478313032342e706e67 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e6720c491e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Yếm dạ tweed đính kim sa
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x59e1babf6d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0x59e1babf6d2064e1baa120747765656420c491c3ad6e68206b696d207361 USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2053e1bba3692064e1bb87740a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a202076c3b26e67206e67e1bbb163203830636d2c2076c3b26e6720656f203636636d0a2d4d3a202c2076c3b26e67206e67e1bbb163203832636d2c2076c3b26e6720656f203730636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0x59e1babf6d2064e1baa120747765656420c491c3ad6e68206b696d207361 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d2078616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d2078616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275206d6f636861 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275206d6f636861 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d6b3569716f326b3575797663382e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d2078616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d6b35696e7032706630393063392e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d2078616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d3832306c342d6d6a793165676c6431396d7064642e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275206d6f636861 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d6b3569716f326c6b66657035622e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275206d6f636861 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo yếm , áo dáng bí phồng , cổ tròn nổi
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x59e1babf6d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f2079e1babf6d202c20c3a16f2064c3a16e672062c3ad207068e1bb936e67202c2063e1bb95207472c3b26e206ee1bb9569 USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2053e1bba3692064e1bb87740a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a202076c3b26e67206e67e1bbb163203830636d2c2076c3b26e6720656f203636636d0a2d4d3a202c2076c3b26e67206e67e1bbb163203832636d2c2076c3b26e6720656f203730636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f2079e1babf6d202c20c3a16f2064c3a16e672062c3ad207068e1bb936e67202c2063e1bb95207472c3b26e206ee1bb9569 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 605000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 605000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 605000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x54c3ad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 605000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x54c3ad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d707870343477667977693330362e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x54c3ad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d707870343477667868786e373140726573697a655f773930305f6e6c2e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x54c3ad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d7078703434776b646d6f6464652e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d707870343477667168336a38362e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo Yếm Cách Tân Xuân Mai
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x59e1babf6d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f2059e1babf6d2043c3a163682054c3a26e205875c3a26e204d6169 USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2053e1bba3692064e1bb87740a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a202076c3b26e67206e67e1bbb163203830636d2c2076c3b26e6720656f203636636d0a2d4d3a202c2076c3b26e67206e67e1bbb163203832636d2c2076c3b26e6720656f203730636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f2059e1babf6d2043c3a163682054c3a26e205875c3a26e204d6169 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 388000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206d696e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 388000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206d696e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d3832306c342d6d6a786c306371646732797037642e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206d696e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d3832306c342d6d6a786c31666f313673717266332e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206d696e USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo thun cổ thuyền Nini Tee
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f207468756e2063e1bb952074687579e1bb816e204e696e6920546565 USING utf8mb4), CONVERT(0xc3a16f207468756e20746179206ce1bba12063e1bb952074687579e1bb816e206d616e672070686f6e672063c3a163682074e1bb9169206769e1baa36e2c207472e1babb207472756e672076c3a0207468616e68206ce1bb8b63680a4368e1baa574206c69e1bb87753a20526962204ce1bba5610a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f207468756e2063e1bb952074687579e1bb816e204e696e6920546565 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2350000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2350000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2350000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2350000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532467334354c4932513959716e667835623446384650536c763170764647657350706c594e5666664e4e2e706e6726773d3130383026713d3735 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532466c58586a6f726f3539394a456b4d687459586f46577678625a6a4457784a4662484253445766576d2e706e6726773d3130383026713d3735 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532467953777945787765553248566e61396e38314b58644d63544376666167354b4d504453484d7937392e6a706726773d3130383026713d3735 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo babytee cotton tay ngắn Miala Tee
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f206261627974656520636f74746f6e20746179206e67e1baaf6e204d69616c6120546565 USING utf8mb4), CONVERT(0xc3a16f20626162792074656520746179206e67e1baaf6e2070686f6d20c3b46d206d616e672070686f6e672063c3a16368206e67e1bb8d74206e67c3a06f202d207472e1babb207472756e67202d206ec4836e6720c491e1bb996e672e0a4368e1baa574206c69e1bb87753a205269620a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f206261627974656520636f74746f6e20746179206e67e1baaf6e204d69616c6120546565 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2550000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2550000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532465443444f624f336f36366c765750566c72324d797a626936694e47316f4479523944757a464f68392e706e6726773d3130383026713d3735 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532463637665843387967707762575864394766536e786b6f71626e64456f48685158655957746a7a756f2e706e6726773d3130383026713d3735 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo baby tee Rena Baby Tee
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f2062616279207465652052656e61204261627920546565 USING utf8mb4), CONVERT(0xc3a16f20626162792074656520746179206e67e1baaf6e2070686f6d206d616e672070686f6e672063c3a16368206e67e1bb8d74206e67c3a06f202d207472e1babb207472756e67202d206ec4836e6720c491e1bb996e672e0a4368e1baa574206c69e1bb87753a20436f74746f6e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f2062616279207465652052656e61204261627920546565 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2650000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2650000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2650000, 8
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2650000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2650000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206d696e74 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2650000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206d696e74 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532466f6e326569715430477638774e79596939325468696b53556b7a31306b6b537541687851344132502e6a706726773d3130383026713d3735 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532466471495a6c554169435a796653644c39443533455861695168746a6a73415444716476446b48337a2e6a706726773d3130383026713d3735 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532463443516d41666f443177387a6e304966305a5067374234466f4f4342334b616a473875306665646b2e6a706726773d3130383026713d3735 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532466e743864396e466e53484a444634664f7032346144525a3643626d74503951345a4d6446557831682e6a706726773d3130383026713d3735 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d61676573253246445753476b364b44535574575445386158387a48426655334544494c434662765847366e323749612e6a706726773d3130383026713d3735 USING utf8mb4), 0, 4
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206d696e74 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532465832364f6d57764e436b443432524d6557414b356a307739785852424f34613169697536697852332e6a706726773d3130383026713d3735 USING utf8mb4), 0, 5
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206d696e74 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo thun baby tee Bambi Tee tay ngắn ôm body tôn dáng
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f207468756e2062616279207465652042616d62692054656520746179206e67e1baaf6e20c3b46d20626f64792074c3b46e2064c3a16e67 USING utf8mb4), CONVERT(0xc3a16f207468756e20626162792074656520746179206e67e1baaf6e206d616e672070686f6e672063c3a16368207472e1babb207472756e672c206ec4836e6720c491e1bb996e672076c3a0206ee1bbaf2074c3ad6e680a4368e1baa574206c69e1bb87753a207468756e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f207468756e2062616279207465652042616d62692054656520746179206e67e1baaf6e20c3b46d20626f64792074c3b46e2064c3a16e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2750000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2750000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532464b3072796242734b68316c58525a6a4950344c467032794c4148334169786f6150595a6332457a772e6a706726773d3130383026713d3735 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532465955394c6a374c64646d5746614155565033444a693758355a79627a7a39535874613543717a32592e6a706726773d3338343026713d3735 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo thun dài tay raglan kẻ sọc Gavin Long Sleeve Tee
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f207468756e2064c3a06920746179207261676c616e206be1babb2073e1bb8d6320476176696e204c6f6e6720536c6565766520546565 USING utf8mb4), CONVERT(0xc3a16f207468756e2064c3a06920746179206be1babb2073e1bb8d63207068e1bb9169207261676c616e206d616e672070686f6e672063c3a16368206ec4836e6720c491e1bb996e67202d7472e1babb207472756e67202d636875e1baa96e2067750a4368e1baa574206c69e1bb87753a207468756e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f207468756e2064c3a06920746179207261676c616e206be1babb2073e1bb8d6320476176696e204c6f6e6720536c6565766520546565 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2950000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2950000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2950000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2950000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2950000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 2950000, 8
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d6167657325324678454a35424f5237446e63756e556b4356577a3164654a786a717553514d78785a684d796c4d766a2e6a706726773d3130383026713d3735 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532466c6c6d446e726f53384b557152684d41465a384471444d6f687571667a5053577875504f767577772e6a706726773d3130383026713d3735 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532467257384267714758424b6e4b3277794f376b516253645a4c63696d36615a346855534359666c43732e706e6726773d3130383026713d3735 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo babytee Irene Tee
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f2062616279746565204972656e6520546565 USING utf8mb4), CONVERT(0xc3a16f207468756e206d616e672070686f6e672063c3a16368206ec4836e6720c491e1bb996e67202d7472e1babb207472756e67202e0a4368e1baa574206c69e1bb87753a20636f74746f6e2064c3a0790a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f2062616279746565204972656e6520546565 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 355000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 355000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 355000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d61676573253246776f48374f52463442414b5a427a4a506a56734a6d50327a4a466d32764335743739336f576769482e6a706726773d3130383026713d3735 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d61676573253246664f3242484c3873734e49636469423368514c42544b556a724967394b30626f736c6c4b624e37532e6a706726773d3130383026713d3735 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo thun Vanny
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f207468756e2056616e6e79 USING utf8mb4), CONVERT(0xc3a16f207468756e206d616e672070686f6e672063c3a16368206ec4836e6720c491e1bb996e67202d7472e1babb207472756e67202e0a4368e1baa574206c69e1bb87753a205468756e2032430a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f207468756e2056616e6e79 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 199000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 199000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 199000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e63617261636c75622e636f6d2f70726f647563742f3635382f6c617267655f76616e6e792d746f702d677265792d732d74736b6e2e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e63617261636c75622e636f6d2f70726f647563742f3635382f6c617267655f76616e6e792d746f702d677265792d732d6c3561772e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58c3a16d USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo kiểu Cynie
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b69e1bb8375 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f206b69e1bb83752043796e6965 USING utf8mb4), CONVERT(0xc3a16f2063e1bb95207472c3b26e20746179206e67e1baaf6e207068e1bb9169206ec3ba74207472c6b0e1bb9b632064c3a16e6720c3b46d206e68e1bab92063c3b96e672068e1bb8d61207469e1babf742073e1bb8d632068e1bb936e67207468616e682074686fc3a1740a4368e1baa574206c69e1bb87753a206b6174650a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f206b69e1bb83752043796e6965 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 299000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 299000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 299000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e63617261636c75622e636f6d2f70726f647563742f3532312f6c617267655f312e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e63617261636c75622e636f6d2f70726f647563742f3532312f6c617267655f322e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo kiểu Chord Top
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b69e1bb8375 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f206b69e1bb83752043686f726420546f70 USING utf8mb4), CONVERT(0xc3a16f2043e1bb95207472c3b26e207068e1bb91692072656e2063c3b96e6720746179207669e1bb816e2072656e206ee1bbaf2074c3ad6e680a4368e1baa574206c69e1bb87753a2074c6a10a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f206b69e1bb83752043686f726420546f70 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 299000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 299000, 11
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 299000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532466c6b4f463748546b4157625150696e5636393461714438343233614b674674506431376f463837622e6a706726773d3130383026713d3735 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d6167657325324669734b474d507470326277734e584f416244364d30714167575142494c7967504e7268777a526d512e6a706726773d3130383026713d3735 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo kiểu babydoll , áo voan màu trắng cổ V viền ren bo lai phồng
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b69e1bb8375 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f206b69e1bb83752062616279646f6c6c202c20c3a16f20766f616e206dc3a075207472e1baaf6e672063e1bb952056207669e1bb816e2072656e20626f206c6169207068e1bb936e67 USING utf8mb4), CONVERT(0x6cc3a0206de1baab7520c3a16f206b69e1bb83752064c3a16e672062616279646f6c6c202c746869e1babf74206be1babf2068c6b0e1bb9b6e6720c491e1babf6e2070686f6e672063c3a16368206ee1bbaf2074c3ad6e682c207068c3b92068e1bba3702063686f206e68752063e1baa7752068e1bab16e67206e67c3a0792e0a4368e1baa574206c69e1bb87753a20566f616e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f206b69e1bb83752062616279646f6c6c202c20c3a16f20766f616e206dc3a075207472e1baaf6e672063e1bb952056207669e1bb816e2072656e20626f206c6169207068e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 285000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 285000, 11
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 285000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f73672d31313133343230312d38323539372d6d7637623473397038347875363740726573697a655f773930305f6e6c2e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f73672d31313133343230312d38323539642d6d766c3772736a66716c316439312e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo kiểu nữ cổ yếm phối ren thắt nơ nhún eo Samel Top
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b69e1bb8375 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f206b69e1bb8375206ee1bbaf2063e1bb952079e1babf6d207068e1bb91692072656e207468e1baaf74206ec6a1206e68c3ba6e20656f2053616d656c20546f70 USING utf8mb4), CONVERT(0xc3816f2063e1bb9520562076e1bb9b6920746869e1babf74206be1babf20c3b46d206e68e1bab92074c3b46e2064c3a16e672c2074e1baa16f2063e1baa36d206769c3a163207468616e682074686fc3a1742076c3a0206ee1bbaf2074c3ad6e68206b6869206de1bab7630a4368e1baa574206c69e1bb87753a207468756e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f206b69e1bb8375206ee1bbaf2063e1bb952079e1babf6d207068e1bb91692072656e207468e1baaf74206ec6a1206e68c3ba6e20656f2053616d656c20546f70 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 289000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 289000, 8
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 289000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 289000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 289000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 289000, 9
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d7370616371713935717464333040726573697a655f773930305f6e6c2e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d706332386871676d73356361642e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d6f676c6c366b62796e743962362e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d6f676c6c3573626762397130382e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo kiểu nữ Ren
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b69e1bb8375 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f206b69e1bb8375206ee1bbaf2052656e USING utf8mb4), CONVERT(0xc3816f20746869e1babf74206be1babf2064c3a279206275e1bb99632c2076e1baa36920636f206769c3a36e206e68e1bab92c206de1bb816d206de1baa1692e0a4368e1baa574206c69e1bb87753a2072656e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2076c3b26e67206e67e1bbb1632038302c2076c3b26e6720656f203634636d0a2d204d3a2076c3b26e67206e67e1bbb1632038342c2076c3b26e6720656f203638636d0a2d204c3a2076c3b26e67206e67e1bbb1632038382c2076c3b26e6720656f203731636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f206b69e1bb8375206ee1bbaf2052656e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 369000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 369000, 8
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 369000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d7036376266346b776c633133362e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d703637626634683979697a35392e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- đầm ngắn rainy
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc490e1baa76d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc491e1baa76d206e67e1baaf6e207261696e79 USING utf8mb4), CONVERT(0xc490e1baa76d206e67e1baaf6e2063e1bb952079e1babf6e2c206368c3a26e2076c3a17920786fc3a80a4368e1baa574206c69e1bb87753a2056e1baa369206de1bb816d206de1bb8b6e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67e1bbb1632038342c20656f2036342c206dc3b46e672039300a2d204d3a206e67e1bbb1632038382c20656f2036382c206dc3b46e672039340a2d204c3a206e67e1bbb1632039322c20656f2037322c206dc3b46e67203938 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc491e1baa76d206e67e1baaf6e207261696e79 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 590000, 8
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 690000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 590000, 11
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 590000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 690000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 590000, 15
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313733372f6c617267655f7261696e792d64726573732d637265616d2d732d6a7530312e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313733372f6c617267655f7261696e792d64726573732d637265616d2d732d6b7577782e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313733322f6c617267655f7261696e792d64726573732d62726f776e2d732d72646b672e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313733322f6c617267655f7261696e792d64726573732d62726f776e2d732d733765652e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- đầm ngắn Antony
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc490e1baa76d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc491e1baa76d206e67e1baaf6e20416e746f6e79 USING utf8mb4), CONVERT(0xc490e1baa76d206e67e1baaf6e202c63e1bb95207675c3b46e67207472c3b26e2c206368c3a26e2076c3a17920786fc3a82c20c3b46d20656f0a4368e1baa574206c69e1bb87753a20636f74746f6e2073e1bb9b206b616b690a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67e1bbb1632038342c20656f2036342c206dc3b46e672039300a2d204d3a206e67e1bbb1632038382c20656f2036382c206dc3b46e672039340a2d204c3a206e67e1bbb1632039322c20656f2037322c206dc3b46e67203938 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc491e1baa76d206e67e1baaf6e20416e746f6e79 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 8
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e682064c6b0c6a16e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 590000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e682064c6b0c6a16e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 18
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e682064c6b0c6a16e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e617679 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 590000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e617679 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 11
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e617679 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31303037372f6c617267655f312e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e682064c6b0c6a16e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31303037372f6c617267655f322e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e682064c6b0c6a16e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f353131392f6c617267655f332e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206e617679 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f353131392f6c617267655f322e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206e617679 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- đầm ngắn Zane
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc490e1baa76d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc491e1baa76d206e67e1baaf6e205a616e65 USING utf8mb4), CONVERT(0x54686fc3a16e67206dc3a1742c666f726d2063e1bba96e672c2062e1bb81206de1bab7742076e1baa3692074e1bbb1206e6869c3aa6e0a4368e1baa574206c69e1bb87753a206c696e656e2063616f2063e1baa5700a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67e1bbb1632038342c20656f2036342c206dc3b46e672039300a2d204d3a206e67e1bbb1632038382c20656f2036382c206dc3b46e672039340a2d204c3a206e67e1bbb1632039322c20656f2037322c206dc3b46e67203938 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc491e1baa76d206e67e1baaf6e205a616e65 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 8
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 490000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 490000, 1
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 1
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313830372f6c617267655f7a616e652d64726573732d626c61636b2d732d7974656f2e776562703f763d31373935313937343636 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313830372f6c617267655f7a616e652d64726573732d626c61636b2d732d656773612e776562703f763d31373935313937343636 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313831312f6c617267655f312e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313831312f6c617267655f322e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- đầm dài Chaos
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc490e1baa76d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc491e1baa76d2064c3a069204368616f73 USING utf8mb4), CONVERT(0x54686fc3a16e67206dc3a1742c2062e1bb81206de1bab774206de1bb816d206dc3a1740a4368e1baa574206c69e1bb87753a206ce1bba5610a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67e1bbb1632038342c20656f2036342c206dc3b46e672039300a2d204d3a206e67e1bbb1632038382c20656f2036382c206dc3b46e672039340a2d204c3a206e67e1bbb1632039322c20656f2037322c206dc3b46e67203938 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc491e1baa76d2064c3a069204368616f73 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 599000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 690000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 599000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 599000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 690000, 1
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 599000, 9
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31333131382f6c617267655f6368616f732d64726573732d626c61636b2d732d6d7135342e776562703f763d31373935313937363432 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31333131382f6c617267655f6368616f732d64726573732d626c61636b2d732d71656e662e776562703f763d31373935313937363432 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31333132322f6c617267655f6368616f732d64726573732d616e676f7261253230637265616d2d732d7a657a392e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31333132322f6c617267655f6368616f732d64726573732d616e676f7261253230637265616d2d732d69706d712e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- đầm ngắn Zentaki
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc490e1baa76d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc491e1baa76d206e67e1baaf6e205a656e74616b69 USING utf8mb4), CONVERT(0x6de1bb816d206de1baa1692c206e68e1bab9206e68c3a06e670a4368e1baa574206c69e1bb87753a2054c6a1206ce1bba5610a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67e1bbb1632038342c20656f2036342c206dc3b46e672039300a2d204d3a206e67e1bbb1632038382c20656f2036382c206dc3b46e672039340a2d204c3a206e67e1bbb1632039322c20656f2037322c206dc3b46e67203938 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc491e1baa76d206e67e1baaf6e205a656e74616b69 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 390000, 0
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 0
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 390000, 1
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 9
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f393332342f6c617267655f332e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f393332342f6c617267655f342e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f393332332f6c617267655f7a656e6572792d6d696e692d64726573732d6337696f2e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f393332332f6c617267655f7a656e6572792d6d696e692d64726573732d6c6a68672e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- chân váy Jean
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x56c3a179 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0x6368c3a26e2076c3a179204a65616e USING utf8mb4), CONVERT(0x6de1bb816d206de1baa1692c0a4368e1baa574206c69e1bb87753a206a65616e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a20656f2036342c206dc3b46e672039300a2d204d3a2c20656f2036382c206dc3b46e67203934 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0x6368c3a26e2076c3a179204a65616e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 390000, 0
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31303938372f6c617267655f6c756666692d736b6972742d6e7474622e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31303938382f6c617267655f312e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- chân váy Whiten
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x56c3a179 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0x6368c3a26e2076c3a1792057686974656e USING utf8mb4), CONVERT(0x6de1bb816d206de1baa1692c0a4368e1baa574206c69e1bb87753a2047e1baa56d206b69e1bb837520686f610a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2020656f2036342c206dc3b46e672039300a2d204d3a2020656f2036382c206dc3b46e672039340a2d204c3a2020656f2037322c206dc3b46e67203938 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0x6368c3a26e2076c3a1792057686974656e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 299000, 9
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 290000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 299000, 11
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 290000, 14
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313532302f6c617267655f736561736f6e2d746f702d767478612e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313532332f6c617267655f776869746e65792d736b6972742d397339732e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313532302f6c617267655f736561736f6e2d746f702d3137666d2e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313532332f6c617267655f776869746e65792d736b6972742d783764662e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- chân váy Kilan
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0x56c3a179 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0x6368c3a26e2076c3a179204b696c616e USING utf8mb4), CONVERT(0x6de1bb816d206de1baa1690a4368e1baa574206c69e1bb87753a206ce1bba5610a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2020656f2036342c206dc3b46e672039300a2d204d3a2020656f2036382c206dc3b46e672039340a2d204c3a2020656f2037322c206dc3b46e67203938 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0x6368c3a26e2076c3a179204b696c616e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 12
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 490000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 499000, 21
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e6820c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 490000, 1
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e6820c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313234322f6c617267655f312e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313234322f6c617267655f322e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313233342f6c617267655f312e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e6820c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f31313233342f6c617267655f322e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e6820c491e1baad6d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
COMMIT;
SELECT @flora_added AS so_san_pham_moi,
       IF(@flora_root IS NULL, 'Kiểm tra danh mục gốc Thời trang nữ', 'OK') AS danh_muc_goc;


-- Flora: nạp bổ sung dữ liệu sản phẩm vào database đang chọn.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
START TRANSACTION;
SET @flora_root = (
  SELECT CASE WHEN COUNT(*) = 1 THEN MAX(id) ELSE NULL END
  FROM categories WHERE parent_id IS NULL AND name = 'Thời trang nữ'
    AND status = 'active'
);
SET @flora_added = 0;

INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0xc3816f USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0xc3816f2064c3a069 USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f2064c3a069 USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO categories (parent_id, name)
SELECT @flora_root, CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) FROM DUAL
WHERE @flora_root IS NOT NULL AND NOT EXISTS (
  SELECT 1 FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci
);
INSERT INTO sizes (name, sort_order) SELECT CONVERT(0x4c USING utf8mb4), 30 FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sizes WHERE name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO sizes (name, sort_order) SELECT CONVERT(0x4d USING utf8mb4), 20 FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sizes WHERE name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO sizes (name, sort_order) SELECT CONVERT(0x53 USING utf8mb4), 10 FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sizes WHERE name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x48e1bb936e67 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x4b656d206be1babb USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x4b656d206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x4ec3a275 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x5472e1baaf6e67 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x54c3ad6d2068e1bb936e67 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x54c3ad6d2068e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x56c3a06e67 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0x58c3a16d206e68e1baa17420c491e1bb916d USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0x58c3a16d206e68e1baa17420c491e1bb916d USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0xc490656e USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
INSERT INTO colors (name) SELECT CONVERT(0xc490e1bb8f USING utf8mb4) FROM DUAL WHERE @flora_root IS NOT NULL AND NOT EXISTS (SELECT 1 FROM colors WHERE name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci);

-- Áo cardigan len cổ tròn
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f20636172646967616e206c656e2063e1bb95207472c3b26e USING utf8mb4), CONVERT(0xc3816f20636172646967616e2064c3a16e672072e1bb996e672c2063e1bb95207472c3b26e2c2063c3a069206ec3ba74207068c3ad61207472c6b0e1bb9b632e0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a204c656e2064e1bb8774206b696d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f20636172646967616e206c656e2063e1bb95207472c3b26e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 290000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 310000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 290000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 310000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f353034322f6c617267655f312e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f353034322f6c617267655f322e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f353034352f6c617267655f332e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e7265636869636272616e642e636f6d2f70726f647563742f353034352f6c617267655f322e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490656e USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo khoác Cardigan SIMPLE
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f206b686fc3a16320436172646967616e2053494d504c45 USING utf8mb4), CONVERT(0xc3816f20636172646967616e2064c3a16e672072e1bb996e672c2063e1bb95207472c3b26e2c2063c3a069206ec3ba74207068c3ad61207472c6b0e1bb9b632e0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a204c656e2064e1bb8774206b696d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f206b686fc3a16320436172646967616e2053494d504c45 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 246000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 254000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 246000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 254000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d766e30366369623877376234362e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d766e306b336b366137306e34382e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d766d7a647672666e7a743463632e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo Cardigan COZY
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f20436172646967616e20434f5a59 USING utf8mb4), CONVERT(0xc3816f20636172646967616e2064c3a16e672072e1bb996e672c2063e1bb952056202c2063c3a069206ec3ba74207068c3ad61207472c6b0e1bb9b632e0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a204c656e2064e1bb8774206b696d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f20436172646967616e20434f5a59 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 308000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 319000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d73786f6364333864306a6f31302e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d7232766231796e3436627164382e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo Cardigan Len Chấm Bi
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f20436172646967616e204c656e204368e1baa56d204269 USING utf8mb4), CONVERT(0xc3816f20636172646967616e2064c3a16e672072e1bb996e672c2063e1bb95207472c3b26e202c2063c3a069206ec3ba74207068c3ad61207472c6b0e1bb9b632e0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a204c656e2064e1bb8774206b696d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f20436172646967616e204c656e204368e1baa56d204269 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 308000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 319000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 308000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 319000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d746f78346e666b6864733865622e77656270 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d74336f396f61317638787a31362e77656270 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d74336f38783570746b337337362e77656270 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f646f776e2d766e2e696d672e7375736572636f6e74656e742e636f6d2f66696c652f766e2d31313133343230372d38317a74632d6d74336f386470696933677035352e77656270 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo polo cotton
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f20706f6c6f20636f74746f6e USING utf8mb4), CONVERT(0x42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a2076e1baa369207468756e0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a206e67616e67206e67e1bbb16320343820636d2c2064c3a06920c3a16f20353420636d0a2d204d3a206e67616e67206e67e1bbb16320353020636d2c2064c3a06920c3a16f20353620636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f20706f6c6f20636f74746f6e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58c3a16d206e68e1baa17420c491e1bb916d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58c3a16d206e68e1baa17420c491e1bb916d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 399000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4b656d206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f33322f33382f333233386633376538363738386161636432383335383562316335613335336439633235383961322e6a70673f696d77696474683d32313630 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58c3a16d206e68e1baa17420c491e1bb916d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f31612f66372f316166376430396462316664376339376566366533356561663931366335323465363031333636622e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58c3a16d206e68e1baa17420c491e1bb916d USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f66322f63302f663263306163643734353530306637363334336265326233363865363939333136633936663362382e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 2
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e686d2e636f6d2f6173736574732f686d2f62392f65642f623965643737333063666437373830653833386466656437313931666666343861646364313662362e6a70673f696d77696474683d32313630 USING utf8mb4), 0, 3
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4b656d206be1babb USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo Khoác Giả Lông Cừu Loại Dày Kéo Khóa
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f204b686fc3a163204769e1baa3204cc3b46e672043e1bbab75204c6fe1baa1692044c3a079204bc3a96f204b68c3b361 USING utf8mb4), CONVERT(0x73e1baa36e207068e1baa96d20c491c6b0e1bba363206cc3a06d2074e1bbab2076e1baad74206c69e1bb87752074c3a169206368e1babf0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a2053e1bbad2044e1bba56e672053e1bba36920506f6c79657374652054c3a169204368e1babf0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a069207468c3a26e203631636d202c2072e1bb996e67207468c3a26e203531636d0a2d204d3a2064c3a069207468c3a26e2036332c3520636d202c2072e1bb996e67207468c3a26e2035332c35636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f204b686fc3a163204769e1baa3204cc3b46e672043e1bbab75204c6fe1baa1692044c3a079204bc3a96f204b68c3b361 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 489000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 498000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 489000, 10
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 498000, 6
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e756e69716c6f2e636f6d2f55512f5354332f766e2f696d61676573676f6f64732f3434393735332f6974656d2f766e676f6f64735f34325f3434393735335f3378342e6a70673f77696474683d343030 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x56c3a06e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f696d6167652e756e69716c6f2e636f6d2f55512f5354332f766e2f696d61676573676f6f64732f3434393735332f6974656d2f766e676f6f64735f36315f3434393735335f3378342e6a7067 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x58616e68206e68e1baa174 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo khoác blazer Habi Jacket
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f206b686fc3a163 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f206b686fc3a16320626c617a65722048616269204a61636b6574 USING utf8mb4), CONVERT(0x6de1baab7520c3a16f206b686fc3a16320626c617a6572206ce1bbad6e67207461792064c3a069206d616e672070686f6e672063c3a16368207468616e68206ce1bb8b63682c206e67e1bb8d74206e67c3a06f0a42e1bb992073c6b0752074e1baad703a2054687520c490c3b46e670a4368e1baa574206c69e1bb87753a2053756974696e672064e1bb8774206368c3a96f0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a069207468c3a26e203631636d202c2072e1bb996e67207468c3a26e203531636d0a2d204d3a2064c3a069207468c3a26e2036332c3520636d202c2072e1bb996e67207468c3a26e2035332c35636d USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f206b686fc3a16320626c617a65722048616269204a61636b6574 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 535000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d6167657325324644394e43356f6a6933664b497a62424952444f79436d4456434c6f7244335267673447535164356a2e706e6726773d3130383026713d3735 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f7468656369752e766e2f5f6e6578742f696d6167653f75726c3d68747470732533412532462532466d696e696f2e7468656369752e766e2532467468656369752d6265746125324631303030253246696d616765732532464277757a6e436d4c4c6f49316b463449586a374e7a394f466f6d4c3371705a766d534e5245336d562e706e6726773d3130383026713d3735 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x4ec3a275 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- áo dài cách tân nữ Trúc Uyên
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f2064c3a069 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3a16f2064c3a0692063c3a163682074c3a26e206ee1bbaf205472c3ba63205579c3aa6e USING utf8mb4), CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e2063e1bb95207472c3b26e2c20746179206ce1bba12c207468c3aa7520686f6120e1bb9f207468c3a26e207472c6b0e1bb9b632e0a42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2047e1baa56d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a06920c3a16f2031333320636d2c2064c3a06920746179203630636d2c2076c3b26e67206e67e1bbb1632038362c2076c3b26e6720656f2038300a2d4d3a2064c3a06920c3a16f2031333420636d2c2064c3a069207461792036312e35636d2c2076c3b26e67206e67e1bbb1632039302c2076c3b26e6720656f203834 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3a16f2064c3a0692063c3a163682074c3a26e206ee1bbaf205472c3ba63205579c3aa6e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 689000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 689000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 699000, 2
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f38385f66656135643732326266343534353739393836633837656331623234646332345f3130323478313032342e706e67 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f65636f6e6963655f323138393735365f3735305f636c5f63626261646630306437356634366234623830303535633935336131646231365f3130323478313032342e706e67 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0xc490e1bb8f USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo dài cách tân nữ Econice Thư Uyển
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f2064c3a069 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e206ee1bbaf2045636f6e696365205468c6b0205579e1bb836e USING utf8mb4), CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e2063e1bb95207472c3b26e2c20746179206ce1bba12c207468c3aa7520686f6120e1bb9f207468c3a26e207472c6b0e1bb9b632e0a42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2047e1baa56d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a06920c3a16f2031333320636d2c2064c3a06920746179203630636d2c2076c3b26e67206e67e1bbb1632038362c2076c3b26e6720656f2038300a2d4d3a2064c3a06920c3a16f2031333420636d2c2064c3a069207461792036312e35636d2c2076c3b26e67206e67e1bbb1632039302c2076c3b26e6720656f203834 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e206ee1bbaf2045636f6e696365205468c6b0205579e1bb836e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 689000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 689000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 699000, 2
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f5f6f5f645f692d385f34343064393664396336333534643763386637636461393230396234313737385f3130323478313032342e706e67 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f65636f6e6963655f323138393233365f3735305f66383233623266313362613934396333616431646635376631643433343963325f3130323478313032342e706e67 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x5472e1baaf6e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo dài cách tân nữ Uyển Hương
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f2064c3a069 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e206ee1bbaf205579e1bb836e2048c6b0c6a16e67 USING utf8mb4), CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e2063e1bb95207472c3b26e2c20746179206ce1bba12c207468c3aa7520686f6120e1bb9f207468c3a26e207472c6b0e1bb9b632e0a42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2047e1baa56d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a06920c3a16f2031333320636d2c2064c3a06920746179203630636d2c2076c3b26e67206e67e1bbb1632038362c2076c3b26e6720656f2038300a2d4d3a2064c3a06920c3a16f2031333420636d2c2064c3a069207461792036312e35636d2c2076c3b26e67206e67e1bbb1632039302c2076c3b26e6720656f203834 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e206ee1bbaf205579e1bb836e2048c6b0c6a16e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 769000, 5
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x54c3ad6d2068e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 789000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x54c3ad6d2068e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 699000, 2
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x54c3ad6d2068e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f33355f65636132393037326261333334383563396465343265613737396664363961345f3130323478313032342e706e67 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x54c3ad6d2068e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f33375f37353734643637616235616634306232393263366566356530393335653866615f3130323478313032342e706e67 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x54c3ad6d2068e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- Áo dài cách tân nữ Tố Uyên
SET @flora_cat = (SELECT id FROM categories WHERE parent_id = @flora_root AND name = CONVERT(0xc3816f2064c3a069 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND status = 'active');
INSERT INTO products (category_id, name, description, status, published_at)
SELECT @flora_cat, CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e206ee1bbaf2054e1bb91205579c3aa6e USING utf8mb4), CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e2063e1bb95207472c3b26e2c0a42e1bb992073c6b0752074e1baad703a205875c3a26e204e6869c3aa6e0a4368e1baa574206c69e1bb87753a2047e1baa56d0a4ec6a1692073e1baa36e207875e1baa5743a205669e1bb8774204e616d0a42e1baa36e672073697a653a0a2d20533a2064c3a06920c3a16f2031333320636d2c2064c3a06920746179203630636d2c2076c3b26e67206e67e1bbb1632038362c2076c3b26e6720656f2038300a2d4d3a2064c3a06920c3a16f2031333420636d2c2064c3a069207461792036312e35636d2c2076c3b26e67206e67e1bbb1632039302c2076c3b26e6720656f203834 USING utf8mb4), 'active', NOW() FROM DUAL
WHERE @flora_cat IS NOT NULL AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = @flora_cat AND name = CONVERT(0xc3816f2064c3a0692063c3a163682074c3a26e206ee1bbaf2054e1bb91205579c3aa6e USING utf8mb4) COLLATE utf8mb4_unicode_ci);
SET @flora_product = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);
SET @flora_added = @flora_added + (@flora_product IS NOT NULL);

INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 7
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x53 USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 549000, 4
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4d USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_variants (product_id, size_id, color_id, original_price, stock)
SELECT @flora_product, s.id, c.id, 569000, 3
FROM sizes s CROSS JOIN colors c
WHERE @flora_product IS NOT NULL AND s.name = CONVERT(0x4c USING utf8mb4) COLLATE utf8mb4_unicode_ci AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f652e373435355f3735305f33613731663431363133323734633632613839306138313764666663356534615f3130323478313032342e706e67 USING utf8mb4), 1, 0
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO product_images (product_id, color_id, image_path, is_main, sort_order)
SELECT @flora_product, c.id, CONVERT(0x68747470733a2f2f63646e2e687374617469632e6e65742f70726f64756374732f313030303335343038322f745f5f75795f6e5f34303966346536313661363934393539616462316533386437373636666163312e706e67 USING utf8mb4), 0, 1
FROM colors c WHERE @flora_product IS NOT NULL AND c.name = CONVERT(0x48e1bb936e67 USING utf8mb4) COLLATE utf8mb4_unicode_ci;
COMMIT;
SELECT @flora_added AS so_san_pham_moi,
       IF(@flora_root IS NULL, 'Kiểm tra danh mục gốc Thời trang nữ', 'OK') AS danh_muc_goc;

-- tạo thêm bảng login_throttle_migration
CREATE TABLE IF NOT EXISTS login_throttle (
    bucket_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    KEY idx_login_throttle_expiry (expires_at)
) ENGINE=InnoDB;


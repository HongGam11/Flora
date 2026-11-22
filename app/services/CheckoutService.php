<?php
declare(strict_types=1);
require_once APP_ROOT . '/app/models/OrderModel.php';
require_once APP_ROOT . '/app/models/OrderStatusHistoryModel.php';
require_once APP_ROOT . '/app/models/CartModel.php';
require_once APP_ROOT . '/app/models/CouponModel.php';
require_once APP_ROOT . '/app/services/PricingService.php';

/**
 * Phụ trách: TV5.
 * Xem trước checkout và tạo đơn trong một transaction (mục 7.1, 7.2).
 *
 * E1 – dùng chung với TV4, cùng một kết nối $conn:
 *   - Dòng giỏ:        CartModel::getCartItemsByUserId()      (xem trước)
 *   - Công thức tiền:  PricingService::calculateSummary(),
 *                      calculateProductUnitPrice(), calculateShippingFee()
 *   - Mã giảm giá:     CouponModel::findByCode(..., true) để khóa đúng thứ tự,
 *                      CouponModel::validateAndLockForOrder() để kiểm tra hiệu lực/lượt
 *   - Xóa dòng đã mua: CartModel::removePurchasedVariants()
 * TV5 chỉ giữ thứ tự khóa và transaction; không viết lại công thức của TV4.
 */
final class CheckoutService
{
    /** Phương thức thanh toán được nhận (khớp CHECK chk_orders_pay_method). */
    public const PAYMENT_METHODS = [
        'cod'      => 'Thanh toán khi nhận hàng (COD)',
        'ewallet'  => 'Chuyển khoản QR qua SePay',
        'paylater' => 'Ví trả sau (mô phỏng)',
    ];
    public const ONLINE_PAYMENT_TTL_MINUTES = 30;
    public const PAYLATER_TERMS = [2, 3, 6, 9, 12];
    public const PAYLATER_DEFAULT_TERM = 6;
    private const MAX_DEADLOCK_RETRIES = 3;

    private mysqli $conn;
    private OrderModel $orderModel;
    private CartModel $cartModel;
    private CouponModel $couponModel;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
        $this->orderModel = new OrderModel($conn);
        $this->cartModel = new CartModel($conn);
        $this->couponModel = new CouponModel($conn);
    }

    public static function isOnlineMethod(string $method): bool
    {
        return $method !== 'cod' && isset(self::PAYMENT_METHODS[$method]);
    }

    public static function paymentMethodLabel(string $method): string
    {
        return self::PAYMENT_METHODS[$method] ?? $method;
    }

    /**
     * Trạng thái thanh toán phía khách của một dòng orders (dùng cho success, danh sách, chi tiết).
     * Hạn thanh toán do TV5 ghi lúc tạo đơn; TV6 xử lý thanh toán và hủy khi hết hạn.
     */
    public static function paymentState(array $order, ?DateTimeImmutable $nowUtc = null): array
    {
        $nowUtc ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $method = (string) $order['payment_method'];
        $isOnline = $method !== 'cod';
        $deadline = !empty($order['payment_expires_at'])
            ? new DateTimeImmutable((string) $order['payment_expires_at'], new DateTimeZone('UTC'))
            : null;
        $needsPayment = $isOnline && $order['status'] === 'pending' && $order['payment_status'] === 'unpaid';
        $isExpired = $needsPayment && $deadline !== null && $nowUtc >= $deadline;

        return [
            'method_label'    => self::paymentMethodLabel($method),
            'is_online'       => $isOnline,
            'deadline_utc'    => $deadline?->format('Y-m-d H:i:s'),
            'needs_payment'   => $needsPayment,
            'is_expired'      => $isExpired,
            'can_pay'         => $needsPayment && !$isExpired && $deadline !== null,
            'seconds_left'    => ($needsPayment && !$isExpired && $deadline !== null) ? $deadline->getTimestamp() - $nowUtc->getTimestamp() : 0,
            'awaiting_refund' => self::isAwaitingRefund($order),
            'refund_recorded' => $order['status'] === 'cancelled' && $order['payment_status'] === 'refunded',
        ];
    }

    public static function isAwaitingRefund(array $order): bool
    {
        return $order['status'] === 'cancelled' && $order['payment_status'] === 'paid'
            && (int) $order['total_amount'] > 0;
    }

    public static function payLaterTerm(mixed $value): int
    {
        foreach (self::PAYLATER_TERMS as $term) {
            if ($value === $term || $value === (string) $term) {
                return $term;
            }
        }
        throw new DomainException('Vui lòng chọn kỳ hạn trả góp hợp lệ.');
    }

    /** Chia đều theo đồng nguyên, dồn phần dư vào kỳ cuối. */
    public static function payLaterSchedule(int $total, int $term): array
    {
        self::payLaterTerm($term);
        $monthly = intdiv($total, $term);
        $schedule = array_fill(0, $term, $monthly);
        $schedule[$term - 1] += $total % $term;
        return $schedule;
    }

    /** Ghi nhận giao dịch thử nghiệm, dùng số tiền đã chốt của đơn. */
    public function confirmPayLaterSimulation(int $orderId, int $userId, int $term): void
    {
        self::payLaterTerm($term);
        $this->conn->begin_transaction();
        try {
            // Cùng thứ tự khóa với tác vụ hủy đơn quá hạn: người dùng rồi đến đơn.
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE id = ? AND status = 'active' FOR UPDATE");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $activeUser = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$activeUser) {
                throw new DomainException('Tài khoản của bạn không hoạt động hoặc đã bị khóa.');
            }

            $stmt = $this->conn->prepare('SELECT payment_method, payment_status, status, total_amount,
                payment_expires_at FROM orders WHERE id = ? AND user_id = ? FOR UPDATE');
            $stmt->bind_param('ii', $orderId, $userId);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$order || $order['payment_method'] !== 'paylater') {
                throw new DomainException('Đơn hàng không dùng Ví trả sau.');
            }
            if ($order['payment_status'] === 'paid' && $order['status'] !== 'cancelled') {
                $this->conn->commit();
                return;
            }
            $amount = (int) $order['total_amount'];
            if ($amount <= 0 || !self::paymentState($order)['can_pay']) {
                throw new DomainException('Đơn hàng đã hết hạn hoặc không còn chờ thanh toán.');
            }

            $code = 'PAYLATER-DEMO-' . $orderId;
            $message = "Ví trả sau mô phỏng, kỳ hạn {$term} tháng, phí 0₫. Không phát sinh khoản nợ.";
            $stmt = $this->conn->prepare("INSERT INTO payment_transactions
                (order_id, transaction_code, transaction_type, payment_method, amount, status,
                 is_simulated, processed_at, processed_by, result_message)
                VALUES (?, ?, 'payment', 'paylater', ?, 'success', 1, UTC_TIMESTAMP(), ?, ?)");
            $stmt->bind_param('isiis', $orderId, $code, $amount, $userId, $message);
            $stmt->execute();
            $stmt->close();

            $stmt = $this->conn->prepare("UPDATE orders SET payment_status = 'paid'
                WHERE id = ? AND payment_status = 'unpaid' AND status = 'pending'
                  AND payment_expires_at > UTC_TIMESTAMP()");
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            if ($stmt->affected_rows !== 1) {
                throw new DomainException('Đơn hàng đã hết hạn thanh toán.');
            }
            $stmt->close();
            $this->conn->commit();
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    /**
     * Snapshot dòng hàng dùng để so sánh giữa lần xem và lần đặt (E11).
     * Preview và transaction cùng gọi hàm này nên cấu trúc luôn giống nhau.
     */
    public static function snapshotLines(array $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            $lines[(int) $item['variant_id']] = [
                (int) $item['quantity'], (int) $item['original_unit_price'], (int) $item['unit_price'],
                (int) $item['product_id'], (string) $item['product_name'],
                (string) $item['size_name'], (string) $item['color_name'],
            ];
        }
        ksort($lines);
        return $lines;
    }

    /**
     * Dữ liệu màn hình checkout: đọc mới nhất, không khóa.
     * Số tiền tính bằng đúng hàm của trang giỏ (TV4) nên hai trang luôn khớp.
     */
    public function buildCheckoutPreview(int $userId, ?string $couponCode = null): array
    {
        $userStmt = $this->conn->prepare('SELECT id, full_name, email, phone, address, status FROM users WHERE id = ? LIMIT 1');
        $userStmt->bind_param('i', $userId);
        $userStmt->execute();
        $user = $userStmt->get_result()->fetch_assoc();
        if (!$user || $user['status'] !== 'active') {
            throw new RuntimeException('Tài khoản không tồn tại hoặc đã bị khóa.');
        }

        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $cartItems = $this->cartModel->getCartItemsByUserId($userId, false);
        $base = PricingService::calculateSummary($cartItems, null, $nowUtc);

        $coupon = null;
        $couponError = null;
        $couponCode = $couponCode !== null ? trim($couponCode) : '';
        if ($couponCode !== '' && $cartItems) {
            try {
                $coupon = $this->couponModel->validateAndLockForOrder($couponCode, $userId, $base['subtotal'], false, $nowUtc)['coupon'];
            } catch (RuntimeException $error) {
                $couponError = $error->getMessage();
            }
        }
        $summary = $coupon ? PricingService::calculateSummary($cartItems, $coupon, $nowUtc) : $base;

        $items = [];
        $issues = [];
        foreach ($summary['items'] as $row) {
            if (!$row['is_purchasable']) {
                $issues[] = sprintf('Sản phẩm "%s" (%s / %s): %s', $row['product_name'], $row['size_name'], $row['color_name'], $row['unavailable_reason']);
            }
            $items[] = [
                'cart_item_id'        => (int) $row['cart_item_id'],
                'variant_id'          => (int) $row['variant_id'],
                'product_id'          => (int) $row['product_id'],
                'product_name'        => $row['product_name'],
                'size_name'           => $row['size_name'],
                'color_name'          => $row['color_name'],
                'image_path'          => $row['image_path'],
                'quantity'            => (int) $row['quantity'],
                'stock'               => (int) $row['stock'],
                'original_unit_price' => (int) $row['original_price'],
                'unit_price'          => (int) $row['unit_price'],
                'line_total'          => (int) $row['line_total'],
                'is_available'        => (bool) $row['is_purchasable'],
            ];
        }
        if (!$items) {
            $issues[] = 'Giỏ hàng của bạn đang trống.';
        }
        if ($couponError !== null) {
            $issues[] = 'Mã giảm giá không còn hợp lệ: ' . $couponError . ' Quay lại giỏ để gỡ hoặc đổi mã.';
        }

        return [
            'user'    => $user,
            'items'   => $items,
            'issues'  => $issues,
            'pricing' => [
                'subtotal'            => (int) $summary['subtotal'],
                'coupon'              => $coupon,
                'coupon_code'         => $couponCode !== '' ? CouponModel::normalizeCode($couponCode) : null,
                'coupon_error'        => $couponError,
                'coupon_discount'     => (int) $summary['coupon_discount'],
                'shipping_fee'        => (int) $summary['shipping_fee'],
                'total_amount'        => (int) $summary['total_amount'],
                'amount_to_free_ship' => (int) $summary['amount_to_free_ship'],
            ],
        ];
    }

    /**
     * Đặt hàng trong transaction. Trả về ['order' => array, 'idempotent' => bool].
     */
    public function placeOrder(int $userId, array $input): array
    {
        foreach (['checkout_token', 'recipient_name', 'recipient_phone', 'shipping_address', 'note', 'payment_method', 'coupon_code', 'expected_subtotal', 'expected_total'] as $key) {
            if (isset($input[$key]) && !is_string($input[$key]) && !is_int($input[$key])) {
                throw new InvalidArgumentException('Dữ liệu đặt hàng không hợp lệ.');
            }
        }
        $checkoutToken = trim((string) ($input['checkout_token'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/D', $checkoutToken)) {
            throw new InvalidArgumentException('Mã phiên đặt hàng (checkout_token) không hợp lệ.');
        }

        // Gửi lại cùng token: trả đơn cũ của đúng chủ, không tạo thêm (E3).
        $existingOrder = $this->orderModel->findByCheckoutTokenAndUser($checkoutToken, $userId);
        if ($existingOrder !== null) {
            return ['order' => $existingOrder, 'idempotent' => true];
        }

        $recipientName = trim((string) ($input['recipient_name'] ?? ''));
        $recipientPhone = trim((string) ($input['recipient_phone'] ?? ''));
        $shippingAddress = trim((string) ($input['shipping_address'] ?? ''));
        $note = trim((string) ($input['note'] ?? ''));
        $paymentMethod = trim((string) ($input['payment_method'] ?? ''));
        $couponCode = CouponModel::normalizeCode((string) ($input['coupon_code'] ?? ''));

        if ($recipientName === '' || !self::textFits($recipientName, 100)) {
            throw new InvalidArgumentException('Vui lòng nhập họ tên người nhận hợp lệ (tối đa 100 ký tự).');
        }
        $phoneDigits = preg_replace('/\D+/', '', $recipientPhone);
        if (!preg_match('/^[0-9+ ().-]{8,20}$/D', $recipientPhone) || strlen($phoneDigits) < 8 || strlen($phoneDigits) > 15) {
            throw new InvalidArgumentException('Số điện thoại người nhận không hợp lệ (cần từ 8 đến 15 chữ số).');
        }
        if ($shippingAddress === '' || !self::textFits($shippingAddress, 500)) {
            throw new InvalidArgumentException('Vui lòng nhập địa chỉ giao hàng hợp lệ (tối đa 500 ký tự).');
        }
        if (!self::textFits($note, 1000)) {
            throw new InvalidArgumentException('Ghi chú tối đa 1000 ký tự.');
        }
        if (!isset(self::PAYMENT_METHODS[$paymentMethod])) {
            throw new InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
        }

        $data = [
            'user_id'           => $userId,
            'checkout_token'    => $checkoutToken,
            'recipient_name'    => $recipientName,
            'recipient_phone'   => $recipientPhone,
            'shipping_address'  => $shippingAddress,
            'note'              => $note === '' ? null : $note,
            'payment_method'    => $paymentMethod,
            'coupon_code'       => $couponCode === '' ? null : $couponCode,
            'expected_subtotal' => self::optionalInt($input['expected_subtotal'] ?? null),
            'expected_total'    => self::optionalInt($input['expected_total'] ?? null),
            'expected_lines'    => is_array($input['_expected_lines'] ?? null) ? $input['_expected_lines'] : null,
        ];

        $attempt = 0;
        while (true) {
            $attempt++;
            try {
                return $this->executePlaceOrderTransaction($data);
            } catch (Throwable $error) {
                $this->rollbackQuietly();
                if ($error instanceof mysqli_sql_exception) {
                    $code = (int) $error->getCode();
                    // 1062: trùng checkout_token do yêu cầu song song đã ghi trước.
                    if ($code === 1062) {
                        $duplicate = $this->orderModel->findByCheckoutTokenAndUser($checkoutToken, $userId);
                        if ($duplicate !== null) {
                            return ['order' => $duplicate, 'idempotent' => true];
                        }
                        throw new RuntimeException('Yêu cầu đặt hàng bị trùng hoặc xung đột dữ liệu. Vui lòng thử lại.');
                    }
                    // 1213 deadlock, 1205 hết thời gian chờ khóa: rollback toàn bộ rồi thử lại tối đa 3 lần.
                    if (in_array($code, [1213, 1205], true) && $attempt < self::MAX_DEADLOCK_RETRIES) {
                        usleep(50000 * $attempt);
                        continue;
                    }
                }
                throw $error;
            }
        }
    }

    /**
     * Một lần chạy transaction. Thứ tự khóa theo thiết kế:
     * users → carts → cart_items → coupons → (orders) → categories → products → product_variants
     * → dòng phụ thuộc (orders, order_items, lịch sử, xóa cart_items).
     */
    private function executePlaceOrderTransaction(array $data): array
    {
        $userId = (int) $data['user_id'];
        $this->conn->query('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->conn->begin_transaction();

        // 1. users
        $stmt = $this->conn->prepare('SELECT id, status FROM users WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();
        if (!$userRow || $userRow['status'] !== 'active') {
            throw new RuntimeException('Tài khoản của bạn không hoạt động hoặc đã bị khóa.');
        }
        // Đọc lại sau khi giữ khóa user: yêu cầu song song cùng token đã ghi thì trả đơn đó.
        $existingOrder = $this->orderModel->findByCheckoutTokenAndUser($data['checkout_token'], $userId);
        if ($existingOrder !== null) {
            $this->conn->commit();
            return ['order' => $existingOrder, 'idempotent' => true];
        }

        // 2. carts → cart_items
        $stmt = $this->conn->prepare('SELECT id FROM carts WHERE user_id = ? FOR UPDATE');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $cartRow = $stmt->get_result()->fetch_assoc();
        if (!$cartRow) {
            throw new RuntimeException('Giỏ hàng của bạn đang trống.');
        }
        $cartId = (int) $cartRow['id'];
        $stmt = $this->conn->prepare('SELECT variant_id, quantity FROM cart_items WHERE cart_id = ? ORDER BY variant_id ASC FOR UPDATE');
        $stmt->bind_param('i', $cartId);
        $stmt->execute();
        $qtyByVariant = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $line) {
            $qty = (int) $line['quantity'];
            if ($qty <= 0) {
                throw new RuntimeException('Số lượng sản phẩm trong giỏ không hợp lệ.');
            }
            $qtyByVariant[(int) $line['variant_id']] = $qty;
        }
        if (!$qtyByVariant) {
            throw new RuntimeException('Giỏ hàng của bạn đang trống.');
        }

        // 3. coupons: chỉ khóa ở bước này; kiểm tra hiệu lực/lượt ở bước 6 khi đã có subtotal.
        if ($data['coupon_code'] !== null && $this->couponModel->findByCode($data['coupon_code'], true) === null) {
            throw new RuntimeException('Mã giảm giá không tồn tại.');
        }

        // 4. categories → products → product_variants theo id tăng dần
        $variantIds = array_keys($qtyByVariant);
        sort($variantIds, SORT_NUMERIC);
        $metaRows = $this->selectByIds(
            'SELECT pv.id AS variant_id, p.id AS product_id, p.category_id, c.parent_id
               FROM product_variants pv JOIN products p ON p.id = pv.product_id
               JOIN categories c ON c.id = p.category_id WHERE pv.id IN (%s)',
            $variantIds
        );
        if (count($metaRows) !== count($variantIds)) {
            throw new RuntimeException('Một số sản phẩm trong giỏ không còn tồn tại.');
        }
        $categoryIds = [];
        $productIds = [];
        foreach ($metaRows as $meta) {
            $categoryIds[] = (int) $meta['category_id'];
            if ($meta['parent_id'] !== null) {
                $categoryIds[] = (int) $meta['parent_id'];
            }
            $productIds[] = (int) $meta['product_id'];
        }
        $categoryIds = array_values(array_unique($categoryIds));
        $productIds = array_values(array_unique($productIds));
        sort($categoryIds, SORT_NUMERIC);
        sort($productIds, SORT_NUMERIC);

        $lockedCats = array_column($this->selectByIds('SELECT id, parent_id, status, name FROM categories WHERE id IN (%s) ORDER BY id FOR UPDATE', $categoryIds), null, 'id');
        $lockedProds = array_column($this->selectByIds('SELECT id, category_id, name, discount_percent, discount_start_at, discount_end_at, status FROM products WHERE id IN (%s) ORDER BY id FOR UPDATE', $productIds), null, 'id');
        $lockedVariants = $this->selectByIds('SELECT id, product_id, size_id, color_id, original_price, stock, status FROM product_variants WHERE id IN (%s) ORDER BY id FOR UPDATE', $variantIds);
        if (count($lockedVariants) !== count($variantIds)) {
            throw new RuntimeException('Dữ liệu biến thể sản phẩm không khớp.');
        }
        $sizeNames = array_column($this->selectByIds('SELECT id, name FROM sizes WHERE id IN (%s)', array_values(array_unique(array_map(static fn($v) => (int) $v['size_id'], $lockedVariants)))), 'name', 'id');
        $colorNames = array_column($this->selectByIds('SELECT id, name FROM colors WHERE id IN (%s)', array_values(array_unique(array_map(static fn($v) => (int) $v['color_id'], $lockedVariants)))), 'name', 'id');

        // 5. Điều kiện bán và đơn giá tại thời điểm đặt (UTC), công thức của TV4.
        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $nowUtcStr = $nowUtc->format('Y-m-d H:i:s');
        $subtotal = 0;
        $snapshots = [];
        foreach ($lockedVariants as $variant) {
            $variantId = (int) $variant['id'];
            $qty = $qtyByVariant[$variantId];
            $product = $lockedProds[(int) $variant['product_id']] ?? null;
            $category = $product ? ($lockedCats[(int) $product['category_id']] ?? null) : null;
            $root = ($category && $category['parent_id'] !== null) ? ($lockedCats[(int) $category['parent_id']] ?? null) : null;
            $sizeName = (string) ($sizeNames[(int) $variant['size_id']] ?? '');
            $colorName = (string) ($colorNames[(int) $variant['color_id']] ?? '');
            $label = ($product['name'] ?? '#' . $variantId) . " ({$sizeName} / {$colorName})";

            $sellable = $product && $category && $root
                && $root['parent_id'] === null && $root['status'] === 'active'
                && $root['name'] === CategoryModel::STOREFRONT_ROOT
                && $category['status'] === 'active' && $product['status'] === 'active' && $variant['status'] === 'active';
            if (!$sellable) {
                throw new RuntimeException("Sản phẩm \"{$label}\" hiện đã ngừng kinh doanh.");
            }
            if ((int) $variant['stock'] < $qty) {
                throw new RuntimeException("Sản phẩm \"{$label}\" không đủ tồn kho (còn {$variant['stock']}).");
            }

            $originalPrice = (int) $variant['original_price'];
            $unitPrice = PricingService::calculateProductUnitPrice(
                $originalPrice, $product['discount_percent'], $product['discount_start_at'], $product['discount_end_at'], $nowUtc
            )['unit_price'];
            $subtotal += $qty * $unitPrice;
            $snapshots[] = [
                'variant_id' => $variantId, 'product_id' => (int) $product['id'], 'product_name' => $product['name'],
                'size_name' => $sizeName, 'color_name' => $colorName, 'quantity' => $qty,
                'original_unit_price' => $originalPrice, 'unit_price' => $unitPrice,
            ];
        }

        // E11: giỏ/giá/tên khác lần xem → rollback, yêu cầu xem lại.
        if ($data['expected_lines'] !== null) {
            $expected = $data['expected_lines'];
            ksort($expected);
            if (self::snapshotLines($snapshots) !== $expected) {
                throw new DomainException('Giỏ hàng hoặc giá sản phẩm đã thay đổi. Vui lòng xem lại và xác nhận lần nữa.');
            }
        }

        // 6. Mã giảm giá: hàm của TV4, chạy trong transaction này và đang giữ khóa coupon (E10).
        $couponId = null;
        $couponCode = null;
        $couponDiscount = 0;
        if ($data['coupon_code'] !== null) {
            $validated = $this->couponModel->validateAndLockForOrder($data['coupon_code'], $userId, $subtotal, true, $nowUtc);
            $couponId = (int) $validated['coupon']['id'];
            $couponCode = (string) $validated['coupon']['code'];
            $couponDiscount = (int) $validated['discount_amount'];
        }
        $shippingFee = PricingService::calculateShippingFee($subtotal, true);
        $totalAmount = $subtotal - $couponDiscount + $shippingFee;

        // 7. Tổng khác màn hình xác nhận → không tự đặt theo tổng mới.
        if ($data['expected_subtotal'] !== null && $data['expected_subtotal'] !== $subtotal) {
            throw new DomainException('Giá sản phẩm vừa được cập nhật. Vui lòng kiểm tra lại giỏ hàng và tổng thanh toán mới trước khi đặt.');
        }
        if ($data['expected_total'] !== null && $data['expected_total'] !== $totalAmount) {
            throw new DomainException('Tổng tiền thanh toán đã thay đổi so với màn hình xác nhận trước đó. Vui lòng kiểm tra lại và xác nhận đặt hàng.');
        }

        // 8. Trạng thái thanh toán (E12, E13) khớp CHECK chk_orders_zero_total và chk_orders_expires:
        //    tổng 0đ → not_required, không có hạn; online > 0đ → unpaid, hạn = created_at + 30 phút.
        if ($totalAmount === 0) {
            $paymentStatus = 'not_required';
            $paymentExpiresAt = null;
        } else {
            $paymentStatus = 'unpaid';
            $paymentExpiresAt = self::isOnlineMethod($data['payment_method'])
                ? $nowUtc->modify('+' . self::ONLINE_PAYMENT_TTL_MINUTES . ' minutes')->format('Y-m-d H:i:s')
                : null;
        }

        $orderId = $this->orderModel->createOrder([
            'order_code' => $this->generateUniqueOrderCode(),
            'checkout_token' => $data['checkout_token'],
            'user_id' => $userId,
            'recipient_name' => $data['recipient_name'],
            'recipient_phone' => $data['recipient_phone'],
            'shipping_address' => $data['shipping_address'],
            'note' => $data['note'],
            'subtotal' => $subtotal,
            'coupon_id' => $couponId,
            'coupon_code' => $couponCode,
            'coupon_discount' => $couponDiscount,
            'shipping_fee' => $shippingFee,
            'total_amount' => $totalAmount,
            'payment_method' => $data['payment_method'],
            'payment_status' => $paymentStatus,
            'status' => 'pending',
            'payment_expires_at' => $paymentExpiresAt,
            'created_at' => $nowUtcStr,
            'updated_at' => $nowUtcStr,
        ]);

        // Snapshot + trừ kho có điều kiện; một dòng không đủ thì rollback toàn bộ (E6).
        $deduct = $this->conn->prepare('UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?');
        foreach ($snapshots as $snapshot) {
            $this->orderModel->createOrderItem($snapshot + ['order_id' => $orderId]);
            $qty = $snapshot['quantity'];
            $variantId = $snapshot['variant_id'];
            $deduct->bind_param('iii', $qty, $variantId, $qty);
            $deduct->execute();
            if ($deduct->affected_rows !== 1) {
                throw new RuntimeException("Sản phẩm \"{$snapshot['product_name']}\" vừa hết hàng. Vui lòng thử lại.");
            }
        }

        $historyNote = 'Khách hàng tạo đơn, phương thức: ' . self::paymentMethodLabel($data['payment_method'])
            . ($paymentStatus === 'not_required' ? ' (đơn 0đ, không cần thanh toán).' : '.');
        (new OrderStatusHistoryModel($this->conn))->addHistory($orderId, 'pending', $historyNote, $userId);

        // Xóa đúng các dòng giỏ đã đặt, hàm của TV4, cùng transaction.
        $this->cartModel->removePurchasedVariants($userId, $variantIds);

        $this->conn->commit();
        return ['order' => $this->orderModel->findByIdAndUser($orderId, $userId), 'idempotent' => false];
    }

    /** Chạy câu SELECT có danh sách id (prepared). %s được thay bằng các dấu ?. */
    private function selectByIds(string $sqlTemplate, array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $stmt = $this->conn->prepare(sprintf($sqlTemplate, implode(',', array_fill(0, count($ids), '?'))));
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    private function rollbackQuietly(): void
    {
        try {
            $this->conn->rollback();
        } catch (Throwable) {
            // Không có transaction đang mở: bỏ qua.
        }
    }

    private static function textFits(string $value, int $maxChars): bool
    {
        // Đếm theo ký tự UTF-8 (không cần extension mbstring).
        return preg_match('//u', $value) === 1 && preg_match_all('/./us', $value) <= $maxChars;
    }

    private static function optionalInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        return (int) $value;
    }

    /** Mã đơn FLORA + YYMMDD + 6 ký tự hex hoa; trùng thì UNIQUE uq_orders_code chặn. */
    private function generateUniqueOrderCode(): string
    {
        for ($i = 0; $i < 5; $i++) {
            $code = 'FLORA' . gmdate('ymd') . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $this->conn->prepare('SELECT id FROM orders WHERE order_code = ? LIMIT 1');
            $stmt->bind_param('s', $code);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) {
                return $code;
            }
        }
        return 'FLORA' . gmdate('ymdHis') . strtoupper(bin2hex(random_bytes(2)));
    }
}

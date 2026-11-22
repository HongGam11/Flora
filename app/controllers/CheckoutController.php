<?php
require_once APP_ROOT . '/app/models/OrderModel.php';
require_once APP_ROOT . '/app/services/CheckoutService.php';
require_once APP_ROOT . '/app/controllers/OrderController.php';

/** Phụ trách: TV5. Xác nhận đặt hàng, tạo đơn và trang đặt thành công. */
final class CheckoutController
{
    /** Thời gian một lần xem xác nhận còn hiệu lực để bấm đặt (giây). */
    private const PREVIEW_TTL = 1800;
    private const MAX_PREVIEWS = 20;
    private const FORM_FIELDS = ['recipient_name', 'recipient_phone', 'shipping_address', 'note', 'payment_method', 'paylater_term'];

    private mysqli $conn;
    private CheckoutService $checkoutService;
    private OrderModel $orderModel;

    public function __construct()
    {
        Auth::requireLogin();
        require APP_ROOT . '/database.php';
        $this->conn = $conn;
        $this->checkoutService = new CheckoutService($conn);
        $this->orderModel = new OrderModel($conn);
    }

    public function index(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->submit();
            return;
        }
        $userId = (int) Auth::user()['id'];

        // Mỗi lần xem có token và snapshot riêng: tab mới không ghi đè giá của tab cũ (E3, E11).
        $checkoutToken = bin2hex(random_bytes(32));
        $previews = array_filter(
            $_SESSION['checkout_previews'][$userId] ?? [],
            static fn($item) => is_array($item) && ($item['issued_at'] ?? 0) >= time() - self::PREVIEW_TTL
        );
        if (count($previews) >= self::MAX_PREVIEWS) {
            $previews = array_slice($previews, -(self::MAX_PREVIEWS - 1), null, true);
        }

        $couponCode = $_SESSION['applied_coupon_code'] ?? null;
        $preview = $this->checkoutService->buildCheckoutPreview($userId, is_string($couponCode) ? $couponCode : null);
        $availableCoupons = $preview['items']
            ? (new CouponModel($this->conn))->getAvailableCouponsForUser($userId, $preview['pricing']['subtotal'])
            : [];
        $previews[$checkoutToken] = [
            'issued_at' => time(),
            'lines'     => CheckoutService::snapshotLines($preview['items']),
            'subtotal'  => $preview['pricing']['subtotal'],
            'total'     => $preview['pricing']['total_amount'],
            'coupon'    => $preview['pricing']['coupon_code'],
            'issues'    => $preview['issues'],
        ];
        $_SESSION['checkout_previews'][$userId] = $previews;

        $oldInput = $_SESSION['checkout_old_input'] ?? [];
        unset($_SESSION['checkout_old_input']);
        $paymentMethods = CheckoutService::PAYMENT_METHODS;
        $selectedMethod = isset($paymentMethods[$oldInput['payment_method'] ?? '']) ? $oldInput['payment_method'] : 'cod';
        $paymentTtlMinutes = CheckoutService::ONLINE_PAYMENT_TTL_MINUTES;

        $csrfToken = Csrf::token();
        $title = 'Xác nhận đặt hàng | Flora';
        $cartCount = ProductModel::cartCount($this->conn, $userId);
        require APP_ROOT . '/app/views/layouts/header.php';
        require APP_ROOT . '/app/views/checkout/index.php';
        require APP_ROOT . '/app/views/layouts/footer.php';
    }

    public function submit(): void
    {
        flora_catalog_post(); // POST + CSRF
        $userId = (int) Auth::user()['id'];
        $token = $_POST['checkout_token'] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            http_response_code(403);
            exit('Mã xác nhận đơn không hợp lệ.');
        }

        // Gửi lại token đã đặt thành công: chuyển tới đúng đơn cũ của chính người này (E3).
        $existing = $this->orderModel->findByCheckoutTokenAndUser($token, $userId);
        if ($existing) {
            unset($_SESSION['checkout_previews'][$userId][$token]);
            $term = null;
            if ($existing['payment_method'] === 'paylater' && isset($_POST['paylater_term'])) {
                try {
                    $term = CheckoutService::payLaterTerm($_POST['paylater_term']);
                } catch (DomainException) {
                    // Giữ đường dẫn đơn đã tạo nếu kỳ hạn gửi lại không hợp lệ.
                }
            }
            $this->finish($existing, true, $term);
        }

        $preview = $_SESSION['checkout_previews'][$userId][$token] ?? null;
        if (!is_array($preview)) {
            http_response_code(403);
            exit('Mã xác nhận không thuộc phiên đặt hàng của bạn.');
        }
        if (($preview['issued_at'] ?? 0) < time() - self::PREVIEW_TTL) {
            unset($_SESSION['checkout_previews'][$userId][$token]);
            $_SESSION['flash_message'] = ['type' => 'warning', 'text' => 'Màn hình xác nhận đã mở quá 30 phút. Vui lòng kiểm tra lại giá và đặt hàng lần nữa.'];
            flora_catalog_redirect('checkout');
        }

        $input = [];
        foreach (self::FORM_FIELDS as $key) {
            $value = $_POST[$key] ?? '';
            if (!is_string($value)) {
                http_response_code(400);
                exit('Dữ liệu biểu mẫu không hợp lệ.');
            }
            $input[$key] = trim($value);
        }
        $_SESSION['checkout_old_input'] = $input; // chỉ giữ lại dữ liệu khách nhập để điền lại form

        try {
            if (!empty($preview['issues'])) {
                throw new DomainException('Giỏ hàng có vấn đề. Vui lòng kiểm tra lại trước khi đặt.');
            }
            $term = $input['payment_method'] === 'paylater'
                ? CheckoutService::payLaterTerm($input['paylater_term'] === ''
                    ? CheckoutService::PAYLATER_DEFAULT_TERM : $input['paylater_term'])
                : null;
            $result = $this->checkoutService->placeOrder($userId, $input + [
                'checkout_token'    => $token,
                'coupon_code'       => is_string($preview['coupon'] ?? null) ? $preview['coupon'] : '',
                'expected_subtotal' => $preview['subtotal'],
                'expected_total'    => $preview['total'],
                '_expected_lines'   => $preview['lines'],
            ]);
            unset($_SESSION['checkout_previews'][$userId][$token], $_SESSION['checkout_old_input']);
            if (!$result['idempotent']) {
                unset($_SESSION['applied_coupon_code']);
            }
            $this->finish($result['order'], $result['idempotent'], $term);
        } catch (DomainException | InvalidArgumentException $error) {
            $_SESSION['flash_message'] = ['type' => 'warning', 'text' => $error->getMessage()];
        } catch (mysqli_sql_exception $error) {
            error_log('Flora checkout SQL code ' . $error->getCode());
            $_SESSION['flash_message'] = ['type' => 'error', 'text' => 'Chưa tạo được đơn. Vui lòng thử lại.'];
        } catch (RuntimeException $error) {
            $_SESSION['flash_message'] = ['type' => 'error', 'text' => $error->getMessage()];
        }
        flora_catalog_redirect('checkout');
    }

    public function success(): void
    {
        $userId = (int) Auth::user()['id'];
        $code = $_GET['order_code'] ?? '';
        if (!is_string($code) || $code === '' || strlen($code) > 40) {
            flora_catalog_notFound();
        }
        $order = $this->orderModel->findByCodeAndUser($code, $userId);
        if (!$order) {
            flora_catalog_notFound();
        }
        $items = $this->orderModel->getOrderItems((int) $order['id']);
        $payment = CheckoutService::paymentState($order);
        $paymentUrl = $payment['can_pay'] ? OrderController::paymentScreenUrl((int) $order['id'], $order['payment_method']) : null;

        $title = 'Đã ghi nhận đơn | Flora';
        $cartCount = ProductModel::cartCount($this->conn, $userId);
        require APP_ROOT . '/app/views/layouts/header.php';
        require APP_ROOT . '/app/views/checkout/success.php';
        require APP_ROOT . '/app/views/layouts/footer.php';
    }

    /**
     * Sau khi có đơn (mới hoặc gửi lặp):
     *  - online còn hạn thanh toán → màn hình thanh toán mô phỏng của TV6 (E12);
     *  - còn lại (COD, 0đ, đã trả) → trang đặt thành công.
     */
    private function finish(array $order, bool $idempotent, ?int $term = null): never
    {
        $payment = CheckoutService::paymentState($order);
        if ($payment['can_pay']) {
            $deadline = OrderModel::formatVnTime($payment['deadline_utc'], 'H:i d/m/Y');
            $_SESSION['flash_message'] = ['type' => 'info', 'text' => ($idempotent ? 'Đơn này đã được ghi nhận trước đó. ' : 'Đã tạo đơn. ')
                . "Vui lòng thanh toán trước {$deadline} (giờ Việt Nam)."];
            $paymentUrl = OrderController::paymentScreenUrl((int) $order['id'], $order['payment_method'], $term);
            if ($paymentUrl !== null) {
                header('Location: ' . $paymentUrl, true, 303);
                exit;
            }
        } elseif ($idempotent) {
            $_SESSION['flash_message'] = ['type' => 'info', 'text' => 'Đơn này đã được ghi nhận trước đó.'];
        } else {
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => $order['payment_status'] === 'not_required'
                ? 'Đã tạo đơn 0đ thành công, không cần thanh toán.'
                : 'Đã tạo đơn thành công. Bạn thanh toán khi nhận hàng.'];
        }
        flora_catalog_redirect('checkout_success', ['order_code' => $order['order_code']]);
    }
}

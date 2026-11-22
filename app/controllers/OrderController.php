<?php
require_once APP_ROOT . '/app/models/OrderModel.php';
require_once APP_ROOT . '/app/models/PaymentTransactionModel.php';
require_once APP_ROOT . '/app/services/OrderService.php';
require_once APP_ROOT . '/app/services/CheckoutService.php';

/** Phụ trách: TV5. Danh sách, chi tiết và hủy đơn phía khách. */
final class OrderController
{
    private mysqli $conn;
    private OrderModel $orders;

    public function __construct()
    {
        Auth::requireLogin();
        require APP_ROOT . '/database.php';
        $this->conn = $conn;
        $this->orders = new OrderModel($conn);
    }

    /**
     * Chọn màn hình thanh toán theo phương thức của đơn.
     * GET index.php?route=payment_simulate&order_id={id} → PaymentController::simulate().
     * Mỗi màn hình kiểm tra lại chủ đơn, trạng thái và hạn ở server.
     * Khi PaymentController::simulate chưa có, trả null để không đưa khách tới trang 404.
     */
    public static function paymentScreenUrl(int $orderId, string $method, ?int $term = null): ?string
    {
        if ($method === 'paylater') {
            $params = ['route' => 'order_paylater', 'id' => $orderId];
            if ($term !== null) {
                $params['term'] = $term;
            }
            return '/flora/index.php?' . http_build_query($params);
        }
        if ($method !== 'ewallet' || !class_exists('PaymentController', false) || !method_exists('PaymentController', 'simulate')) {
            return null;
        }
        return '/flora/index.php?' . http_build_query(['route' => 'payment_simulate', 'order_id' => $orderId]);
    }

    public function payLater(): void
    {
        header('Cache-Control: no-store');
        $orderId = flora_catalog_queryId('id');
        $userId = (int) Auth::user()['id'];
        $order = $this->orders->findByIdAndUser($orderId, $userId);
        if (!$order || $order['payment_method'] !== 'paylater') {
            flora_catalog_notFound();
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            flora_catalog_post();
            try {
                $term = CheckoutService::payLaterTerm($_POST['paylater_term'] ?? null);
                (new CheckoutService($this->conn))->confirmPayLaterSimulation($orderId, $userId, $term);
                flora_catalog_success('Đã ghi nhận thanh toán Ví trả sau mô phỏng.');
                flora_catalog_redirect('order_detail', ['id' => $orderId]);
            } catch (DomainException $error) {
                $_SESSION['flash_message'] = ['type' => 'warning', 'text' => $error->getMessage()];
            } catch (mysqli_sql_exception $error) {
                error_log('Flora paylater SQL code ' . $error->getCode());
                $_SESSION['flash_message'] = ['type' => 'error', 'text' => 'Chưa ghi nhận được giao dịch mô phỏng. Vui lòng thử lại.'];
            }
            flora_catalog_redirect('order_paylater', ['id' => $orderId] + (isset($term) ? ['term' => $term] : []));
        }

        $payment = CheckoutService::paymentState($order);
        if (!$payment['can_pay']) {
            flora_catalog_redirect('order_detail', ['id' => $orderId]);
        }
        $term = CheckoutService::PAYLATER_DEFAULT_TERM;
        try {
            $term = CheckoutService::payLaterTerm($_GET['term'] ?? $term);
        } catch (DomainException) {
            // Dùng kỳ hạn mặc định khi URL không hợp lệ.
        }

        $csrfToken = Csrf::token();
        $title = 'Ví trả sau mô phỏng | Flora';
        $cartCount = ProductModel::cartCount($this->conn, $userId);
        require APP_ROOT . '/app/views/layouts/header.php';
        require APP_ROOT . '/app/views/checkout/paylater.php';
        require APP_ROOT . '/app/views/layouts/footer.php';
    }

    public function index(): void
    {
        $userId = (int) Auth::user()['id'];
        $status = $_GET['status'] ?? '';
        $status = is_string($status) && isset(OrderModel::STATUS_LABELS[$status]) ? $status : '';
        $pagination = $this->orders->getOrdersByUser($userId, $status !== '' ? $status : null);
        $orders = $pagination['items'];
        foreach ($orders as &$order) {
            $order['payment'] = CheckoutService::paymentState($order);
        }
        unset($order);

        $statusLabels = OrderModel::STATUS_LABELS;
        $title = 'Đơn hàng của tôi | Flora';
        $cartCount = ProductModel::cartCount($this->conn, $userId);
        require APP_ROOT . '/app/views/layouts/header.php';
        require APP_ROOT . '/app/views/orders/index.php';
        require APP_ROOT . '/app/views/layouts/footer.php';
    }

    public function detail(): void
    {
        $userId = (int) Auth::user()['id'];
        $id = $_GET['id'] ?? null;
        if (!is_string($id) || !ctype_digit($id) || (int) $id < 1) {
            flora_catalog_notFound();
        }
        $order = $this->orders->findByIdAndUser((int) $id, $userId);
        if (!$order) {
            flora_catalog_notFound();
        }
        $orderId = (int) $order['id'];
        $items = $this->orders->getOrderItems($orderId);
        $history = $this->orders->getOrderStatusHistory($orderId);
        $cancelOldInput = $_SESSION['cancel_old_input'][(int)$order['id']] ?? [];
        unset($_SESSION['cancel_old_input'][(int)$order['id']]);
        $recipientOldInput = $_SESSION['recipient_old_input'][(int)$order['id']] ?? null;
        unset($_SESSION['recipient_old_input'][(int)$order['id']]);
        $recipientUpdated = false;
        foreach ($history as $event) if (($event['note']??'')===OrderService::RECIPIENT_UPDATE_NOTE) $recipientUpdated=true;
        $cancelReasonOptions = self::cancellationReasons();
        $transactions = (new PaymentTransactionModel($this->conn))->getTransactionsByOrder($orderId);

        // E14: nút và thông tin theo trạng thái, quyền và hạn. Server của TV6 vẫn kiểm tra lại khi bấm.
        $payment = CheckoutService::paymentState($order);
        $paymentUrl = $payment['can_pay'] ? self::paymentScreenUrl($orderId, $order['payment_method']) : null;
        $hasFailedAttempt = (bool) array_filter($transactions, static fn($t) => $t['transaction_type'] === 'payment' && $t['status'] === 'failed');

        $statusLabels = OrderModel::STATUS_LABELS;
        $paymentStatusLabels = OrderModel::PAYMENT_STATUS_LABELS;
        $csrfToken = Csrf::token();
        $title = 'Đơn ' . $order['order_code'] . ' | Flora';
        $cartCount = ProductModel::cartCount($this->conn, $userId);
        require APP_ROOT . '/app/views/layouts/header.php';
        require APP_ROOT . '/app/views/orders/detail.php';
        require APP_ROOT . '/app/views/layouts/footer.php';
    }

    public function cancel(): void
    {
        flora_catalog_post();
        try { $id=flora_catalog_id('order_id'); } catch (DomainException) { http_response_code(400); exit('Mã đơn không hợp lệ.'); } $actor=Auth::user();
        // Che mã đơn người khác ở đường dẫn phía khách.
        if (!$this->orders->findByIdAndUser($id,(int)$actor['id'])) flora_catalog_notFound();
        flora_catalog_handle(function () use ($id,$actor) {
            $choice = flora_catalog_text('cancel_reason');
            $other = flora_catalog_text('cancel_reason_other');
            $_SESSION['cancel_old_input'][$id] = ['choice'=>$choice, 'other'=>$other];
            $labels = self::cancellationReasons();
            if ($choice === 'other') {
                if ($other === '' || preg_match('//u', $other)!==1 || preg_match_all('/./us', $other)>500) {
                    throw new DomainException('Vui lòng nhập lý do khác từ 1 đến 500 ký tự.');
                }
                $reason = $other;
            } elseif (isset($labels[$choice])) {
                $reason = $labels[$choice];
            } else {
                throw new DomainException('Vui lòng chọn một lý do hủy đơn hợp lệ.');
            }
            $result=(new OrderService($this->conn))->cancelOrder($id,(int)$actor['id'],$actor['role'],$reason);
            unset($_SESSION['cancel_old_input'][$id]);
            flora_catalog_success($result['message']);
            flora_catalog_redirect('order_detail',['id'=>$id]);
        },'order_detail',['id'=>$id]);
    }
    public static function cancellationReasons(): array
    {
        return [
            'address'=>'Tôi muốn cập nhật địa chỉ/số điện thoại nhận hàng',
            'coupon'=>'Tôi muốn thêm/thay đổi mã giảm giá',
            'size'=>'Tôi muốn thay đổi sản phẩm (kích thước, màu sắc, số lượng...)',
            'payment'=>'Thủ tục thanh toán rắc rối',
            'better'=>'Tôi tìm thấy chỗ mua khác tốt hơn',
            'no_need'=>'Tôi không có nhu cầu mua nữa',
            'other'=>'Tôi không tìm thấy lý do hủy phù hợp',
        ];
    }
    public function updateRecipient(): void
    {
        flora_catalog_post();
        try { $id=flora_catalog_id('order_id'); } catch (DomainException) { http_response_code(400); exit('Mã đơn không hợp lệ.'); }
        $actor=Auth::user();
        if (!$this->orders->findByIdAndUser($id,(int)$actor['id'])) flora_catalog_notFound();
        flora_catalog_handle(function () use ($id,$actor) {
            $name=flora_catalog_text('recipient_name'); $phone=flora_catalog_text('recipient_phone'); $address=flora_catalog_text('shipping_address');
            $_SESSION['recipient_old_input'][$id]=['recipient_name'=>$name,'recipient_phone'=>$phone,'shipping_address'=>$address];
            $result=(new OrderService($this->conn))->updateRecipient($id,(int)$actor['id'],$name,$phone,$address);
            unset($_SESSION['recipient_old_input'][$id]);
            flora_catalog_success($result['message']);
            flora_catalog_redirect('order_detail',['id'=>$id]);
        },'order_detail',['id'=>$id]);
    }
}

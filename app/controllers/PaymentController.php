<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/PaymentService.php';

final class PaymentController
{
    /** Trang QR và trạng thái thanh toán chỉ dành cho chủ đơn. */
    public function simulate(): void
    {
        Auth::requireLogin();
        header('Cache-Control: no-store');
        $id = $_GET['order_id'] ?? '';
        if (!is_string($id) || !ctype_digit($id) || (int) $id < 1) {
            flora_catalog_notFound();
        }

        require APP_ROOT . '/database.php';
        $userId = (int) Auth::user()['id'];
        $order = (new OrderModel($conn))->findByIdAndUser((int) $id, $userId);
        if (!$order || $order['payment_method'] !== 'ewallet') {
            flora_catalog_notFound();
        }

        $payment = CheckoutService::paymentState($order);
        $detailUrl = 'index.php?' . http_build_query(['route' => 'order_detail', 'id' => $order['id']]);
        $paid = $order['payment_status'] === 'paid' && $order['status'] !== 'cancelled';

        if (($_GET['format'] ?? '') === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'paid' => $paid,
                'canPay' => $payment['can_pay'],
                'secondsLeft' => $payment['seconds_left'],
            ]);
            return;
        }

        if ($paid) {
            header('Location: ' . $detailUrl, true, 303);
            return;
        }

        $account = trim((string) self::env('SEPAY_ACCOUNT_NUMBER'));
        $bank = trim((string) self::env('SEPAY_QR_BANK'));
        $recipient = trim((string) self::env('SEPAY_ACCOUNT_NAME'));
        $ready = $account !== '' && $bank !== '' && $recipient !== '';
        $qrUrl = $ready && $payment['can_pay']
            ? 'https://vietqr.app/img?' . http_build_query([
                'acc' => $account,
                'bank' => $bank,
                'amount' => $order['total_amount'],
                'des' => $order['order_code'],
            ], '', '&', PHP_QUERY_RFC3986)
            : null;
        $statusUrl = 'index.php?' . http_build_query([
            'route' => 'payment_simulate', 'order_id' => $order['id'], 'format' => 'json',
        ]);
        $title = 'Thanh toán chuyển khoản | Flora';
        $cartCount = ProductModel::cartCount($conn, $userId);
        require APP_ROOT . '/app/views/layouts/header.php';
        require APP_ROOT . '/app/views/checkout/qr.php';
        require APP_ROOT . '/app/views/layouts/footer.php';
    }

    public function sepayWebhook(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $secret = self::env('SEPAY_WEBHOOK_SECRET');
        $account = self::env('SEPAY_ACCOUNT_NUMBER');
        $gateway = self::env('SEPAY_GATEWAY');
        $body = file_get_contents('php://input', false, null, 0, 65537);

        if (!$secret || str_starts_with($secret, 'THAY_')) {
            $status = 503;
        } elseif ($body === false || strlen($body) > 65536
            || !self::webhookAuthorized($body, $secret)) {
            $status = 401;
        } elseif (!$account || !$gateway) {
            $status = 503;
        } else {
            try {
                $event = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
                if (!is_array($event)) {
                    throw new UnexpectedValueException();
                }
                require APP_ROOT . '/database.php';
                (new PaymentService($conn))->reconcile($event, $account, $gateway);
                $status = 200;
            } catch (JsonException | UnexpectedValueException $error) {
                error_log('Flora SePay 422: ' . $error->getMessage());
                $status = 422;
            } catch (Throwable $error) {
                error_log('Flora SePay error: ' . $error->getCode());
                $status = 503;
            }
        }

        http_response_code($status);
        echo json_encode(['success' => $status === 200]);
    }

    /**
     * Đọc cấu hình SePay do config.local.php đặt bằng putenv().
     * getenv($name, true) chỉ đọc biến của tiến trình PHP; getenv($name) dưới Apache lại ưu tiên biến của Apache
     * (SetEnv trong httpd.conf/.htaccess) nên có thể trả về khóa cũ và bỏ qua giá trị trong config.local.php.
     */
    private static function env(string $name): string|false
    {
        $local = getenv($name, true);
        return $local !== false ? $local : getenv($name);
    }

    /**
     * Xác thực webhook SePay bằng HMAC-SHA256 (X-SePay-Timestamp, X-SePay-Signature = sha256=hex(HMAC(timestamp.body))).
     * Khi từ chối chỉ ghi lý do vào error log (không ghi chữ ký hay secret) để dễ tìm nguyên nhân.
     */
    private static function webhookAuthorized(string $body, string $secret): bool
    {
        $timestamp = $_SERVER['HTTP_X_SEPAY_TIMESTAMP'] ?? '';
        $signature = $_SERVER['HTTP_X_SEPAY_SIGNATURE'] ?? '';

        if ($timestamp === '' || $signature === '') {
            error_log('Flora SePay 401: thieu header X-SePay-Timestamp/X-SePay-Signature (webhook dang dung HMAC-SHA256?)');
            return false;
        }
        if (!preg_match('/^[0-9]{10}$/D', $timestamp)) {
            error_log('Flora SePay 401: timestamp khong phai 10 chu so (giay)');
            return false;
        }
        $skew = time() - (int) $timestamp;
        if (abs($skew) > 300) {
            error_log('Flora SePay 401: timestamp lech ' . $skew . 's so voi gio may chu (toi da 300s), hay dong bo gio Windows');
            return false;
        }
        $expected = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $body, $secret);
        if (!hash_equals($expected, $signature)) {
            error_log('Flora SePay 401: chu ky khong khop. body=' . strlen($body) . ' byte, secret=' . strlen($secret)
                . ' ky tu, ket thuc "' . substr($secret, -4) . '" (doi chieu voi 4 ky tu cuoi Secret Key tren SePay)'
                . '; getenv() cua Apache tra ve ' . strlen((string) getenv('SEPAY_WEBHOOK_SECRET')) . ' ky tu');
            return false;
        }
        return true;
    }
}

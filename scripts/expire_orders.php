<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Tác vụ này chỉ chạy bằng PHP CLI.');
}

$root = dirname(__DIR__);

try {
    require_once $root . '/database.php';
    require_once $root . '/app/services/OrderService.php';
    $result = (new OrderService($conn))->cancelExpired();

    printf(
        "[%s UTC] Đã hủy %d đơn, bỏ qua %d đơn, lỗi %d đơn.\n",
        gmdate('Y-m-d H:i:s'),
        $result['cancelled'],
        $result['skipped'],
        count($result['failed'])
    );
    foreach ($result['failed'] as $orderId => $message) {
        fprintf(STDERR, "Đơn #%d: %s\n", $orderId, $message);
    }
    exit($result['failed'] ? 1 : 0);
} catch (Throwable $error) {
    fprintf(STDERR, "Tác vụ hủy đơn thất bại: %s\n", $error->getMessage());
    exit(1);
}


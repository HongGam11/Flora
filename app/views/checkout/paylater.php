<?php
/** @var array $order @var array $payment @var string $csrfToken @var int $term */
$payLaterTotal = (int) $order['total_amount'];
$action = 'index.php?' . http_build_query(['route' => 'order_paylater', 'id' => $order['id']]);
$detailUrl = 'index.php?' . http_build_query(['route' => 'order_detail', 'id' => $order['id']]);
?>
<link rel="stylesheet" href="assets/css/checkout.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/checkout.css') ?>">
<div class="flora-paylater-page">
    <nav class="flora-checkout-path" aria-label="Vị trí trang">
        <a href="<?= e($detailUrl) ?>">← Chi tiết đơn hàng</a>
    </nav>
    <p class="flora-paylater-order">
        Đơn <strong><?= e($order['order_code']) ?></strong>
        · Còn <span class="pay-countdown" data-seconds-left="<?= (int) $payment['seconds_left'] ?>"><?= (int) ceil($payment['seconds_left'] / 60) ?> phút</span>
    </p>
    <form action="<?= e($action) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <?php
        $payLaterPage = true;
        require APP_ROOT . '/app/views/checkout/paylater_panel.php';
        ?>
        <button class="flora-paylater-confirm pay-now" type="submit">Xác nhận thanh toán mô phỏng</button>
    </form>
</div>
<script src="assets/js/checkout.js?v=<?= (int) filemtime(APP_ROOT . '/assets/js/checkout.js') ?>" defer></script>

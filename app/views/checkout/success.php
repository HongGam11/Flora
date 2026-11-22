<?php
/** @var array $order @var array $items @var array $payment @var string|null $paymentUrl */
$statusLabels = OrderModel::STATUS_LABELS;
$paymentStatusLabels = OrderModel::PAYMENT_STATUS_LABELS;
?>
<section class="c flora-checkout flora-order-page order-success">
    <div class="checkout-panel">
        <h1><?= $payment['needs_payment'] ? 'Đã ghi nhận đơn, chờ thanh toán' : 'Đặt hàng thành công!' ?></h1>
        <p>Cảm ơn bạn đã đặt hàng tại <strong>Flora</strong>. Mã đơn hàng của bạn là:</p>
        <p class="order-code"><?= e($order['order_code']) ?></p>

        <?php if ($payment['can_pay']): ?>
            <div class="pay-box">
                <p>Hạn thanh toán: <strong><?= e(OrderModel::formatVnTime($payment['deadline_utc'], 'H:i d/m/Y')) ?></strong> (giờ Việt Nam)
                    · còn <span class="pay-countdown" data-seconds-left="<?= (int) $payment['seconds_left'] ?>"><?= (int) ceil($payment['seconds_left'] / 60) ?> phút</span></p>
                <?php if ($paymentUrl): ?>
                    <a class="btn pri pay-now" href="<?= e($paymentUrl) ?>">Thanh toán ngay</a>
                <?php else: ?>
                    <p class="note">Bạn có thể mở trang chi tiết đơn để kiểm tra phương thức thanh toán và thời hạn.</p>
                <?php endif; ?>
            </div>
        <?php elseif ($payment['is_expired']): ?>
            <div class="flora-alert flora-alert--warning">Đơn đã quá hạn thanh toán.</div>
        <?php endif; ?>

        <dl class="order-totals order-summary">
            <dt>Thời gian đặt (giờ VN)</dt><dd><?= e(OrderModel::formatVnTime($order['created_at'], 'd/m/Y H:i:s')) ?></dd>
            <dt>Người nhận</dt><dd><?= e($order['recipient_name']) ?> — <?= e($order['recipient_phone']) ?></dd>
            <dt>Địa chỉ giao hàng</dt><dd><?= e($order['shipping_address']) ?></dd>
            <dt>Số sản phẩm</dt><dd><?= array_sum(array_map(static fn($it) => (int) $it['quantity'], $items)) ?></dd>
            <dt>Phương thức thanh toán</dt><dd><?= e($payment['method_label']) ?></dd>
            <dt>Trạng thái thanh toán</dt><dd><?= e($paymentStatusLabels[$order['payment_status']] ?? $order['payment_status']) ?></dd>
            <dt><strong>Tổng thanh toán</strong></dt><dd><strong><?= flora_money($order['total_amount']) ?></strong></dd>
        </dl>

        <div class="order-actions">
            <a class="btn" href="/flora/index.php?route=order_detail&amp;id=<?= (int) $order['id'] ?>">Theo dõi chi tiết đơn hàng</a>
            <a class="btn" href="/flora/index.php?route=orders">Danh sách đơn của tôi</a>
            <a href="/flora/index.php?route=products">Tiếp tục mua sắm</a>
        </div>
    </div>
</section>
<script src="/flora/assets/js/checkout.js" defer></script>

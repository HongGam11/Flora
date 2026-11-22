<?php $escape = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<link rel="stylesheet" href="/flora/assets/css/payment-qr.css">
<div class="flora-qr"
      data-status-url="<?= $escape($statusUrl) ?>"
      data-detail-url="<?= $escape($detailUrl) ?>"
      data-seconds="<?= (int) $payment['seconds_left'] ?>">
    <h1>Thanh toán chuyển khoản</h1>
    <div class="flora-qr-grid">
        <div class="flora-qr-card">
            <h2>Đơn hàng của bạn</h2>
            <dl>
                <dt>Mã đơn</dt><dd><?= $escape($order['order_code']) ?></dd>
                <dt>Tiền hàng</dt><dd><?= number_format((float) $order['subtotal'], 0, ',', '.') ?>đ</dd>
                <dt>Ưu đãi</dt><dd>−<?= number_format((float) $order['coupon_discount'], 0, ',', '.') ?>đ</dd>
                <dt>Phí giao hàng</dt><dd><?= number_format((float) $order['shipping_fee'], 0, ',', '.') ?>đ</dd>
                <dt>Cần thanh toán</dt><dd><strong><?= number_format((float) $order['total_amount'], 0, ',', '.') ?>đ</strong></dd>
                <dt>Trạng thái thanh toán</dt>
                <dd><strong data-payment-status role="status"><?php
                    if ($payment['is_expired']) {
                        echo 'Đã hết hạn thanh toán.';
                    } elseif (!$payment['can_pay']) {
                        echo 'Đơn này hiện không thể thanh toán.';
                    } else {
                        echo 'Đang chờ thanh toán…';
                    }
                ?></strong></dd>
            </dl>
            <a href="<?= $escape($detailUrl) ?>">Xem chi tiết đơn</a>
        </div>
        <div class="flora-qr-card">
            <h2>Quét mã QR</h2>
            <?php if ($qrUrl): ?>
                <div data-qr-instructions>
                    <p>Thời gian còn lại <strong data-countdown></strong></p>
                    <img class="flora-qr-image" src="<?= $escape($qrUrl) ?>" alt="Mã QR chuyển khoản" width="300" height="300">
                    <dl>
                        <dt>Ngân hàng</dt><dd><?= $escape($bank) ?></dd>
                        <dt>Số tài khoản</dt><dd><?= $escape($account) ?></dd>
                        <dt>Chủ tài khoản</dt><dd><?= $escape($recipient) ?></dd>
                        <dt>Nội dung</dt><dd><strong><?= $escape($order['order_code']) ?></strong></dd>
                    </dl>
                    <p>Mở ứng dụng ngân hàng và giữ nguyên số tiền, nội dung chuyển khoản.</p>
                </div>
            <?php elseif (!$payment['can_pay']): ?>
                <p><?= $payment['is_expired'] ? 'Đã hết hạn thanh toán.' : 'Đơn này hiện không thể thanh toán.' ?></p>
            <?php else: ?>
                <p>Chuyển khoản QR chưa được cấu hình. Bạn có thể quay lại chi tiết đơn.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="assets/js/payment-qr.js?v=<?= (int) filemtime(APP_ROOT . '/assets/js/payment-qr.js') ?>" defer></script>

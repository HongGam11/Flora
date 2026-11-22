<?php /** @var array $orders @var string $status @var array $statusLabels */ ?>
<section class="c flora-order-page">
    <h1>Đơn hàng của tôi</h1>
    <form method="get" action="/flora/index.php" class="order-filter">
        <input type="hidden" name="route" value="orders">
        <label for="order-status">Trạng thái</label>
        <select class="fc" name="status" id="order-status"><option value="">Tất cả</option>
            <?php foreach ($statusLabels as $key => $label): ?><option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select><button class="btn" type="submit">Lọc</button>
    </form>
    <?php if (!$orders): ?>
        <p class="empty"><?= $status !== '' ? 'Không có đơn ở trạng thái này.' : 'Bạn chưa có đơn hàng nào.' ?></p>
    <?php else: ?>
        <div class="tw"><table class="order-table">
            <thead><tr><th>Mã đơn</th><th>Ngày đặt (VN)</th><th>Số SP</th><th>Tổng thanh toán</th><th>Trạng thái</th><th>Thanh toán</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): $pay = $order['payment']; ?>
                <tr>
                    <td data-label="Mã đơn"><?= e($order['order_code']) ?></td>
                    <td data-label="Ngày đặt"><?= e(OrderModel::formatVnTime($order['created_at'])) ?></td>
                    <td data-label="Số SP"><?= (int) $order['total_items'] ?></td>
                    <td data-label="Tổng thanh toán"><?= flora_money($order['total_amount']) ?></td>
                    <td data-label="Trạng thái"><span class="order-badge order-badge--<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                    <td data-label="Thanh toán"><div class="pay-cell">
                        <?= e($pay['method_label']) ?><br>
                        <?php if ($pay['can_pay']): ?>
                            <span class="pay-flag pay-flag--due">Chờ thanh toán đến <?= e(OrderModel::formatVnTime($pay['deadline_utc'], 'H:i d/m')) ?></span>
                        <?php elseif ($pay['is_expired']): ?>
                            <span class="pay-flag pay-flag--late">Quá hạn thanh toán</span>
                        <?php elseif ($pay['awaiting_refund']): ?>
                            <span class="pay-flag pay-flag--due">Chờ hoàn tiền mô phỏng</span>
                        <?php elseif ($pay['refund_recorded']): ?>
                            <span class="pay-flag">Đã hoàn tiền mô phỏng</span>
                        <?php else: ?>
                            <span class="pay-flag"><?= e(OrderModel::PAYMENT_STATUS_LABELS[$order['payment_status']] ?? $order['payment_status']) ?></span>
                        <?php endif; ?>
                    </div></td>
                    <td><a class="btn" href="/flora/index.php?route=order_detail&amp;id=<?= (int) $order['id'] ?>">Xem chi tiết</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <p><a href="/flora/index.php?route=products">Tiếp tục mua sắm</a></p>
    <?php flora_list_pagination($pagination, 'orders', ['status' => $status]); ?>
</section>

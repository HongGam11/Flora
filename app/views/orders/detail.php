<?php
/** @var array $order @var array $items @var array $history @var array $transactions @var array $payment
 *  @var string|null $paymentUrl @var bool $hasFailedAttempt
 *  @var array $statusLabels @var array $paymentStatusLabels @var string $csrfToken */
$txTypeLabels = ['payment' => 'Thanh toán', 'refund' => 'Hoàn tiền'];
$canEditRecipient = $order['payment_method'] === 'cod' && !$recipientUpdated;
$txStatusLabels = ['pending' => 'Đang xử lý', 'success' => 'Thành công', 'failed' => 'Thất bại'];
$actorLabel = static function (array $h) use ($order): string {
    if ($h['changed_by'] === null) return 'Hệ thống';
    if ((int) $h['changed_by'] === (int) $order['user_id']) return 'Bạn';
    return in_array($h['actor_role'] ?? '', ['admin', 'staff'], true) ? 'Nhân viên Flora' : 'Người dùng';
};
?>
<section class="c flora-checkout flora-order-page order-detail">
    <p><a href="/flora/index.php?route=orders">← Quay lại danh sách đơn hàng</a></p>
    <div class="order-head">
        <h1>Đơn hàng <?= e($order['order_code']) ?></h1>
        <span class="order-badge order-badge--<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span>
    </div>

<?php
require APP_ROOT.'/database.php';
$deliveryService=new ShippingService($conn);
$delivery=$deliveryService->forOrder((int)$order['id']);
if($delivery): ?>
<section class="checkout-panel"><h2>Thông tin vận chuyển</h2>
<p>Flora Delivery — mô phỏng · Mã vận đơn: <strong><?=e($delivery['tracking_code'])?></strong></p>
<p>Trạng thái: <?=e(ShippingService::LABELS[$delivery['status']])?></p><ul>
<?php foreach($deliveryService->history((int)$delivery['id']) as $event): ?><li><?=e($event['created_at'])?> UTC · <?=e($event['note'])?></li><?php endforeach; ?></ul></section>
<?php endif; ?>

    <div class="checkout-grid">
        <div class="checkout-panel">
            <h2>Thanh toán</h2>
            <dl class="order-totals order-summary">
                <dt>Phương thức</dt><dd><?= e($payment['method_label']) ?></dd>
                <dt>Trạng thái thanh toán</dt><dd><?= $payment['refund_recorded'] ? 'Đã hoàn tiền mô phỏng' : e($paymentStatusLabels[$order['payment_status']] ?? $order['payment_status']) ?></dd>
                <dt>Ngày đặt (giờ VN)</dt><dd><?= e(OrderModel::formatVnTime($order['created_at'], 'd/m/Y H:i:s')) ?></dd>
                <?php if ($payment['deadline_utc'] && $order['payment_status'] === 'unpaid'): ?>
                    <dt>Hạn thanh toán (giờ VN)</dt><dd><?= e(OrderModel::formatVnTime($payment['deadline_utc'], 'd/m/Y H:i:s')) ?></dd>
                <?php endif; ?>
                <?php if ($order['completed_at']): ?>
                    <dt>Hoàn tất lúc (giờ VN)</dt><dd><?= e(OrderModel::formatVnTime($order['completed_at'], 'd/m/Y H:i:s')) ?></dd>
                <?php endif; ?>
            </dl>

            <?php if ($payment['can_pay']): ?>
                <div class="pay-box">
                    <p>Đơn chờ thanh toán · còn <span class="pay-countdown" data-seconds-left="<?= (int) $payment['seconds_left'] ?>"><?= (int) ceil($payment['seconds_left'] / 60) ?> phút</span>.
                        Thanh toán lại không gia hạn thời gian.</p>
                    <?php if ($paymentUrl): ?>
                        <a class="btn pri pay-now" href="<?= e($paymentUrl) ?>"><?= $hasFailedAttempt ? 'Thanh toán lại' : 'Thanh toán ngay' ?></a>
                    <?php else: ?>
                        <p class="note">Phương thức thanh toán này hiện không mở được.</p>
                    <?php endif; ?>
                </div>
            <?php elseif ($payment['is_expired']): ?>
                <div class="flora-alert flora-alert--warning">Đơn đã quá hạn thanh toán.</div>
            <?php elseif ($payment['awaiting_refund']): ?>
                <div class="flora-alert flora-alert--info">Đơn đã hủy và đang chờ quản trị viên ghi nhận hoàn tiền toàn bộ theo hình thức mô phỏng.</div>
            <?php elseif ($payment['refund_recorded']): ?>
                <div class="flora-alert flora-alert--success">Đã ghi nhận hoàn tiền toàn bộ trong mô phỏng. Không có tiền được chuyển về tài khoản.</div>
            <?php elseif ($order['payment_status'] === 'not_required'): ?>
                <p class="note">Đơn 0đ, không cần thanh toán.</p>
            <?php endif; ?>

            <?php if ($order['status'] === 'cancelled'): ?>
                <p class="note out"><strong>Đã hủy</strong> lúc <?= e(OrderModel::formatVnTime($order['cancelled_at'], 'd/m/Y H:i')) ?>. Lý do: <?= e($order['cancel_reason'] ?? 'Không có') ?></p>
            <?php endif; ?>
        </div>

        <div class="checkout-panel">
            <h2>Thông tin nhận hàng (lúc đặt)</h2>
            <dl class="order-totals order-summary">
                <dt>Người nhận</dt><dd><?= e($order['recipient_name']) ?></dd>
                <dt>Số điện thoại</dt><dd><?= e($order['recipient_phone']) ?></dd>
                <dt>Địa chỉ</dt><dd><?= e($order['shipping_address']) ?></dd>
                <?php if (!empty($order['note'])): ?><dt>Ghi chú</dt><dd><?= e($order['note']) ?></dd><?php endif; ?>
            </dl>
        </div>
    </div>

    <div class="checkout-panel order-section">
        <h2>Sản phẩm đã đặt</h2>
        <div class="tw"><table class="order-table">
            <thead><tr><th>Sản phẩm</th><th>Phân loại</th><th>Đơn giá</th><th>SL</th><th>Thành tiền</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td data-label="Sản phẩm"><strong><?= e($it['product_name']) ?></strong></td>
                    <td data-label="Phân loại"><?= e($it['size_name']) ?> / <?= e($it['color_name']) ?></td>
                    <td data-label="Đơn giá">
                        <?php if ((int) $it['unit_price'] < (int) $it['original_unit_price']): ?><del><?= flora_money($it['original_unit_price']) ?></del><br><?php endif; ?>
                        <?= flora_money($it['unit_price']) ?>
                    </td>
                    <td data-label="SL"><?= (int) $it['quantity'] ?></td>
                    <td data-label="Thành tiền"><?= flora_money($it['line_total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <dl class="order-totals">
            <dt>Tiền hàng sau giảm sản phẩm</dt><dd><?= flora_money($order['subtotal']) ?></dd>
            <?php if (!empty($order['coupon_code'])): ?><dt>Mã giảm <?= e($order['coupon_code']) ?></dt><dd>−<?= flora_money($order['coupon_discount']) ?></dd><?php endif; ?>
            <dt>Phí vận chuyển</dt><dd><?= flora_money($order['shipping_fee']) ?></dd>
            <dt><strong>Tổng thanh toán</strong></dt><dd><strong><?= flora_money($order['total_amount']) ?></strong></dd>
        </dl>
    </div>

    <?php if ($transactions): ?>
        <div class="checkout-panel order-section">
            <h2>Lịch sử thanh toán</h2>
            <div class="tw"><table class="order-table">
                <thead><tr><th>Thời gian (VN)</th><th>Loại</th><th>Số tiền</th><th>Kết quả</th><th>Ghi chú</th></tr></thead>
                <tbody>
                <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td data-label="Thời gian"><?= e(OrderModel::formatVnTime($tx['processed_at'] ?: $tx['created_at'], 'd/m/Y H:i')) ?></td>
                        <td data-label="Loại"><?= e($txTypeLabels[$tx['transaction_type']] ?? $tx['transaction_type']) ?><?= $tx['transaction_type'] === 'refund' && (int) $tx['is_simulated'] === 1 ? ' mô phỏng' : '' ?></td>
                        <td data-label="Số tiền"><?= flora_money($tx['amount']) ?></td>
                        <td data-label="Kết quả"><?= e($txStatusLabels[$tx['status']] ?? $tx['status']) ?></td>
                        <td data-label="Ghi chú"><?= e($tx['result_message'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
    <?php endif; ?>

    <div class="checkout-panel order-section">
        <h2>Lịch sử trạng thái đơn hàng</h2>
        <?php if (!$history): ?>
            <p class="empty">Chưa có dữ liệu lịch sử.</p>
        <?php else: ?>
            <ol class="order-history">
                <?php foreach ($history as $h): ?>
                    <li>
                        <time><?= e(OrderModel::formatVnTime($h['created_at'], 'd/m/Y H:i')) ?></time>
                        <span>
                            <?= $h['old_status'] !== null ? e($statusLabels[$h['old_status']] ?? $h['old_status']) . ' → ' : '' ?>
                            <strong><?= e($statusLabels[$h['new_status']] ?? $h['new_status']) ?></strong>
                            · <?= e($actorLabel($h)) ?>
                            <?php if (!empty($h['note'])): ?><br><em><?= e($h['note']) ?></em><?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>

    <?php if (OrderService::canCancel($order, false)):
        $cancelChoice = is_string($cancelOldInput['choice'] ?? null) ? $cancelOldInput['choice'] : '';
        $cancelOther = is_string($cancelOldInput['other'] ?? null) ? $cancelOldInput['other'] : '';
    ?>
    <div class="flora-order-actions">
        <?php if ($canEditRecipient): ?><button class="btn" type="button" data-open-recipient>Cập nhật thông tin nhận hàng</button><?php endif; ?>
        <button class="btn" type="button" data-open-cancel>Hủy đơn hàng</button>
    </div>
    <dialog class="flora-order-dialog" id="flora-cancel-dialog" aria-labelledby="flora-cancel-title" data-auto-open="<?= $cancelChoice!==''?'true':'false' ?>">
        <div class="flora-dialog-heading"><h2 id="flora-cancel-title">Lý do hủy</h2><button type="button" data-close-dialog aria-label="Đóng lý do hủy">×</button></div>
        <form class="flora-cancel-form" data-cancel-order method="post" action="/flora/index.php?route=order_cancel">
            <input type="hidden" name="csrf_token" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
            <p class="flora-dialog-notice">Toàn bộ sản phẩm trong đơn sẽ bị hủy.
                <?php if ($order['payment_status'] === 'paid'): ?>
                    Quản trị viên sẽ ghi nhận hoàn tiền mô phỏng. Không có tiền được chuyển về tài khoản.
                <?php endif; ?>
            </p>
            <fieldset class="flora-cancel-reasons">
                <legend class="flora-visually-hidden">Chọn một lý do</legend>
                <?php foreach ($cancelReasonOptions as $key=>$label): ?>
                <label class="flora-cancel-option"><input type="radio" name="cancel_reason" value="<?= e($key) ?>" required <?= $cancelChoice===$key?'checked':'' ?>><span><?= e($label) ?></span></label>
                <?php if ($key === 'address' && $order['payment_method'] === 'cod'): ?>
                <div class="flora-address-suggestion" data-cancel-address hidden>
                    <?php if ($canEditRecipient): ?>
                    <p>Bạn có thể sửa địa chỉ/số điện thoại mà vẫn giữ nguyên đơn hàng. Thông tin nhận hàng chỉ được cập nhật một lần.</p>
                    <button class="btn" type="button" data-open-recipient>Cập nhật</button>
                    <?php else: ?><p>Bạn đã cập nhật thông tin nhận hàng một lần. Nếu cần thay đổi tiếp, bạn có thể hủy và đặt lại đơn.</p><?php endif; ?>
                </div>
                <?php endif; endforeach; ?>
            </fieldset>
            <div class="flora-cancel-other" data-cancel-other>
                <label for="cancel-reason-other">Lý do khác</label>
                <textarea class="fc" id="cancel-reason-other" name="cancel_reason_other" maxlength="500" rows="3" aria-describedby="cancel-reason-help"><?= e($cancelOther) ?></textarea>
                <small id="cancel-reason-help">Chỉ cần nhập khi không tìm thấy lý do phù hợp, tối đa 500 ký tự.</small>
            </div>
            <button class="btn" type="submit" data-confirm-cancel>Xác nhận hủy đơn</button>
        </form>
    </dialog>
    <?php if ($canEditRecipient): $recipientValues=is_array($recipientOldInput)?$recipientOldInput:$order; ?>
    <dialog class="flora-order-dialog" id="flora-recipient-dialog" aria-labelledby="flora-recipient-title" data-auto-open="<?= is_array($recipientOldInput)?'true':'false' ?>">
        <div class="flora-dialog-heading"><h2 id="flora-recipient-title">Cập nhật thông tin nhận hàng</h2><button type="button" data-close-dialog aria-label="Đóng cập nhật thông tin">×</button></div>
        <form class="flora-recipient-form" method="post" action="/flora/index.php?route=order_update_recipient">
            <input type="hidden" name="csrf_token" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
            <p class="flora-dialog-notice">Bạn được cập nhật một lần khi đơn đang chờ xác nhận. Cập nhật sẽ giữ nguyên đơn hàng.</p>
            <label for="recipient-update-name">Họ và tên người nhận</label>
            <input class="fc" id="recipient-update-name" name="recipient_name" maxlength="100" required autocomplete="shipping name" value="<?= e($recipientValues['recipient_name']) ?>">
            <label for="recipient-update-phone">Số điện thoại nhận hàng</label>
            <input class="fc" type="tel" id="recipient-update-phone" name="recipient_phone" maxlength="20" required autocomplete="shipping tel" value="<?= e($recipientValues['recipient_phone']) ?>">
            <label for="recipient-update-address">Địa chỉ nhận hàng</label>
            <textarea class="fc" id="recipient-update-address" name="shipping_address" maxlength="500" rows="3" required autocomplete="shipping street-address"><?= e($recipientValues['shipping_address']) ?></textarea>
            <button class="btn" type="submit">Lưu cập nhật</button>
        </form>
    </dialog>
    <?php endif; ?>
    <noscript><p>Vui lòng bật JavaScript để mở bảng lý do hủy và cập nhật thông tin nhận hàng.</p></noscript>
    <?php endif; ?>


</section>
<script src="/flora/assets/js/checkout.js" defer></script>

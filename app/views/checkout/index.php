<?php
/** @var array $preview @var string $csrfToken @var string $checkoutToken @var array $oldInput
 *  @var array $paymentMethods @var string $selectedMethod @var int $paymentTtlMinutes */
$user = $preview['user'];
$items = $preview['items'];
$issues = $preview['issues'];
$pricing = $preview['pricing'];
$blocked = $issues || !$items;
$itemCount = array_sum(array_column($items, 'quantity'));
$availableCoupons ??= [];
$appliedCode = (string) ($pricing['coupon_code'] ?? '');
$checkoutUrl = 'index.php?route=checkout';
?>
<link rel="stylesheet" href="assets/css/checkout.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/checkout.css') ?>">
<section class="flora-checkout-split" aria-labelledby="flora-checkout-title">
    <div class="flora-checkout-receiving">
        <div class="flora-checkout-inner">
            <nav class="flora-checkout-path" aria-label="Vị trí trang">
                <a href="index.php?route=cart">Giỏ hàng</a><span aria-hidden="true">›</span>
                <span aria-current="page">Thanh toán</span>
            </nav>
            <h1 id="flora-checkout-title">Thông tin nhận hàng</h1>
            <?php if ($issues): ?>
                <div class="flora-alert flora-alert--warning" role="alert"><ul>
                    <?php foreach ($issues as $issue): ?><li><?= e($issue) ?></li><?php endforeach; ?>
                </ul></div>
            <?php endif; ?>
            <form id="checkout-form" class="flora-checkout-form" method="post" action="<?= e($checkoutUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="checkout_token" value="<?= e($checkoutToken) ?>">
                <label for="recipient_name">Họ và tên</label>
                <input class="fc" id="recipient_name" name="recipient_name" maxlength="100" autocomplete="shipping name" required value="<?= e($oldInput['recipient_name'] ?? $user['full_name'] ?? '') ?>">
                <label for="recipient_phone">Số điện thoại</label>
                <input class="fc" id="recipient_phone" name="recipient_phone" type="tel" maxlength="20" autocomplete="shipping tel" required value="<?= e($oldInput['recipient_phone'] ?? $user['phone'] ?? '') ?>">
                <label for="shipping_address">Địa chỉ giao hàng</label>
                <textarea class="fc" id="shipping_address" name="shipping_address" rows="3" maxlength="500" autocomplete="shipping street-address" required><?= e($oldInput['shipping_address'] ?? $user['address'] ?? '') ?></textarea>
                <label for="checkout_note">Ghi chú (không bắt buộc)</label>
                <textarea class="fc" id="checkout_note" name="note" rows="2" maxlength="1000"><?= e($oldInput['note'] ?? '') ?></textarea>

                <fieldset class="pay-methods">
                    <legend>Phương thức thanh toán</legend>
                    <?php foreach ($paymentMethods as $method => $label): ?>
                        <label class="pay-method">
                            <input type="radio" name="payment_method" value="<?= e($method) ?>" <?= $method === $selectedMethod ? 'checked' : '' ?>
                                   data-button="<?= match ($method) { 'cod' => 'Đặt hàng, thanh toán khi nhận', 'paylater' => 'Đặt hàng và tiếp tục mô phỏng', default => 'Đặt hàng và thanh toán' } ?>">
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <?php if (!$blocked && (int) $pricing['total_amount'] > 0): ?>
                        <?php
                        $payLaterTotal = (int) $pricing['total_amount'];
                        try {
                            $term = CheckoutService::payLaterTerm($oldInput['paylater_term'] ?? CheckoutService::PAYLATER_DEFAULT_TERM);
                        } catch (DomainException) {
                            $term = CheckoutService::PAYLATER_DEFAULT_TERM;
                        }
                        require APP_ROOT . '/app/views/checkout/paylater_panel.php';
                        ?>
                    <?php endif; ?>
                    <p class="note" id="online-note">
                        Chuyển khoản QR dùng tiền thật. Ví trả sau là phương thức mô phỏng.
                        Đơn online cần thanh toán trong <?= (int) $paymentTtlMinutes ?> phút kể từ lúc đặt. Quá hạn, đơn sẽ tự hủy.
                        Đơn 0đ không cần thanh toán.
                    </p>
                </fieldset>
            </form>
        </div>
    </div>
    <aside class="flora-checkout-summary" aria-labelledby="flora-checkout-summary-title">
        <div class="flora-checkout-inner">
            <h2 id="flora-checkout-summary-title">Đơn hàng <span>(<?= (int) $itemCount ?> sản phẩm)</span></h2>
            <?php foreach ($items as $item): ?>
                <article class="flora-checkout-item">
                    <div class="flora-checkout-image">
                        <img src="<?= e($item['image_path']) ?>" alt="" loading="lazy" width="58" height="66">
                        <span aria-label="Số lượng"><?= (int) $item['quantity'] ?></span>
                    </div>
                    <div>
                        <strong><?= e($item['product_name']) ?></strong>
                        <small><?= e($item['size_name']) ?> · <?= e($item['color_name']) ?></small>
                        <?php if ($item['unit_price'] < $item['original_unit_price']): ?>
                            <small><del><?= flora_money($item['original_unit_price']) ?></del> → <?= flora_money($item['unit_price']) ?> / sản phẩm</small>
                        <?php endif; ?>
                    </div>
                    <strong><?= flora_money($item['line_total']) ?></strong>
                </article>
            <?php endforeach; ?>

            <?php if ($items): ?>
                <div class="flora-checkout-promos">
                    <button class="flora-checkout-choose" type="button" data-checkout-dialog="flora-checkout-choose" aria-haspopup="dialog" aria-controls="flora-checkout-choose" hidden>
                        Chọn mã <span aria-hidden="true">›</span>
                    </button>
                    <form class="flora-checkout-coupon-form" method="post" action="index.php?route=cart_apply_coupon" data-checkout-coupon>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="redirect_to" value="<?= e($checkoutUrl) ?>">
                        <input name="coupon_code" aria-label="Mã giảm giá" placeholder="Nhập mã giảm giá" maxlength="50" required>
                        <button class="flora-checkout-button" type="submit">Áp dụng</button>
                    </form>
                    <?php if ($appliedCode !== ''): ?>
                        <form class="flora-checkout-applied" method="post" action="index.php?route=cart_remove_coupon" data-checkout-coupon>
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="redirect_to" value="<?= e($checkoutUrl) ?>">
                            <span><?= e($appliedCode) ?></span>
                            <button class="flora-checkout-text-button" type="submit">Gỡ mã</button>
                        </form>
                    <?php endif; ?>
                    <button class="flora-checkout-text-button" type="button" data-checkout-dialog="flora-checkout-offers" aria-haspopup="dialog" aria-controls="flora-checkout-offers" hidden>
                        Xem thêm mã giảm giá
                    </button>
                </div>
            <?php endif; ?>

            <dl class="flora-checkout-totals">
                <dt>Tạm tính</dt><dd><?= flora_money($pricing['subtotal']) ?></dd>
                <?php if ($pricing['coupon']): ?>
                    <dt>Mã giảm <?= e($pricing['coupon']['code']) ?></dt><dd>−<?= flora_money($pricing['coupon_discount']) ?></dd>
                <?php endif; ?>
                <dt>Phí vận chuyển</dt><dd><?= $items && $pricing['shipping_fee'] === 0 ? 'Miễn phí' : flora_money($pricing['shipping_fee']) ?></dd>
                <dt class="flora-checkout-total">Tổng cộng</dt><dd class="flora-checkout-total"><?= flora_money($pricing['total_amount']) ?></dd>
            </dl>
            <?php if ($items && $pricing['amount_to_free_ship'] > 0): ?>
                <p class="flora-checkout-note">Mua thêm <?= flora_money($pricing['amount_to_free_ship']) ?> tiền hàng để được miễn phí vận chuyển.</p>
            <?php endif; ?>
        </div>
    </aside>
    <div class="flora-checkout-submit">
        <a href="index.php?route=cart">← Giỏ hàng</a>
        <button class="flora-checkout-button" id="btn-submit-order" form="checkout-form" type="submit" <?= $blocked ? 'disabled' : '' ?>>Đặt hàng</button>
    </div>
</section>

<?php if ($items): ?>
    <?php require APP_ROOT . '/app/views/checkout/coupons.php'; ?>
<?php endif; ?>
<script src="/flora/assets/js/checkout.js?v=<?= (int) filemtime(APP_ROOT . '/assets/js/checkout.js') ?>" defer></script>

<?php
$couponDialogs = [
    'flora-checkout-choose' => 'Chọn mã giảm giá',
    'flora-checkout-offers' => 'Ưu đãi của bạn',
];
?>
<?php foreach ($couponDialogs as $dialogId => $dialogTitle): ?>
    <dialog id="<?= e($dialogId) ?>" class="flora-coupon-dialog" aria-labelledby="<?= e($dialogId) ?>-title">
        <div class="flora-coupon-heading">
            <h2 id="<?= e($dialogId) ?>-title"><?= e($dialogTitle) ?></h2>
            <form method="dialog"><button type="submit" aria-label="Đóng" autofocus>×</button></form>
        </div>
        <div class="flora-coupon-list">
            <?php if (!$availableCoupons): ?>
                <p>Chưa có mã giảm giá khả dụng.</p>
            <?php endif; ?>
            <?php foreach ($availableCoupons as $coupon): ?>
                <?php
                $code = (string) $coupon['code'];
                $isApplied = $appliedCode !== '' && $code === $appliedCode;
                $isEligible = !empty($coupon['is_eligible']);
                $discount = $coupon['discount_type'] === 'percent'
                    ? rtrim(rtrim(number_format((float) $coupon['discount_value'], 2, ',', ''), '0'), ',') . '%'
                    : flora_money((int) $coupon['discount_value']);
                $expiration = new DateTimeImmutable($coupon['end_at'], new DateTimeZone('UTC'));
                $localExpiration = $expiration->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
                ?>
                <article class="flora-coupon-ticket">
                    <div class="flora-coupon-mark" aria-hidden="true">%</div>
                    <div class="flora-coupon-copy">
                        <h3><?= $dialogId === 'flora-checkout-choose' ? e($code) : 'Giảm ' . e($discount) ?></h3>
                        <p>HSD <time datetime="<?= e($localExpiration->format(DATE_ATOM)) ?>"><?= e($localExpiration->format('d/m/Y, H:i')) ?></time></p>
                        <p><?= !empty($coupon['description']) ? e($coupon['description']) : 'Giảm ' . e($discount) . ' tiền hàng' ?></p>
                        <?php if ($dialogId === 'flora-checkout-offers'): ?>
                            <p>Mã <strong><?= e($code) ?></strong></p>
                            <p>Đơn tối thiểu <?= flora_money((int) $coupon['min_order_amount']) ?></p>
                        <?php else: ?>
                            <details>
                                <summary>Xem chi tiết</summary>
                                <p>Đơn tối thiểu <?= flora_money((int) $coupon['min_order_amount']) ?></p>
                                <?php if (!empty($coupon['max_discount_amount'])): ?>
                                    <p>Giảm tối đa <?= flora_money((int) $coupon['max_discount_amount']) ?></p>
                                <?php endif; ?>
                            </details>
                        <?php endif; ?>
                    </div>
                    <?php if ($isApplied): ?>
                        <span class="flora-coupon-current">Đã áp dụng</span>
                    <?php elseif ($isEligible): ?>
                        <form method="post" action="index.php?route=cart_apply_coupon" data-checkout-coupon>
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="redirect_to" value="<?= e($checkoutUrl) ?>">
                            <input type="hidden" name="coupon_code" value="<?= e($code) ?>">
                            <button class="flora-checkout-button" type="submit" aria-label="Áp dụng mã <?= e($code) ?>">Áp dụng</button>
                        </form>
                    <?php endif; ?>
                    <?php if (!$isEligible): ?>
                        <p class="flora-coupon-missing">Mua thêm <?= flora_money((int) $coupon['missing_amount']) ?> để áp dụng mã này.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </dialog>
<?php endforeach; ?>

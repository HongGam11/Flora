<?php
/** @var array $summary */
/** @var array $availableCoupons */
/** @var bool $hasInvalid */
/** @var string $csrfToken */
$itemCount = array_sum(array_column($summary['items'], 'quantity'));
?>
<link rel="stylesheet" href="assets/css/cart.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/cart.css') ?>">

<section class="flora-cart-page" aria-labelledby="flora-cart-title">
    <div class="flora-cart-shell">
        <a class="flora-cart-button flora-cart-back" href="index.php?route=products">
            <span aria-hidden="true">←</span> Tiếp tục mua sắm
        </a>

        <div class="flora-cart-panel">
            <div class="flora-cart-heading">
                <h1 id="flora-cart-title">Giỏ hàng</h1>
                <?php if ($summary['has_items']): ?>
                    <p>Có <strong><?= (int) $itemCount ?></strong> sản phẩm trong giỏ hàng</p>
                <?php endif; ?>
            </div>

            <?php if (!$summary['has_items']): ?>
                <div class="flora-cart-empty">
                    <p>Giỏ hàng của bạn hiện đang trống.</p>
                    <a class="flora-cart-button flora-cart-primary" href="index.php?route=products">Khám phá sản phẩm</a>
                </div>
            <?php else: ?>
                <p class="flora-cart-shipping">
                    <?php if ($summary['is_free_ship']): ?>
                        Giỏ hàng của bạn được <strong>miễn phí vận chuyển</strong>.
                    <?php else: ?>
                        Mua thêm <strong><?= e(PricingService::formatVnd($summary['amount_to_free_ship'])) ?></strong>
                        tiền hàng sau giảm giá sản phẩm để được <strong>miễn phí vận chuyển</strong>.
                    <?php endif; ?>
                </p>

                <ul class="flora-cart-items">
                    <?php foreach ($summary['items'] as $item): ?>
                        <?php $itemId = (int) $item['cart_item_id']; ?>
                        <li class="flora-cart-item<?= empty($item['is_purchasable']) ? ' flora-cart-item-unavailable' : '' ?>">
                            <a class="flora-cart-photo" href="index.php?route=product-detail&amp;id=<?= (int) $item['product_id'] ?>">
                                <img src="<?= e($item['image_path']) ?>" alt="<?= e($item['product_name']) ?>" width="80" height="96">
                            </a>

                            <div class="flora-cart-product">
                                <a class="flora-cart-product-name" href="index.php?route=product-detail&amp;id=<?= (int) $item['product_id'] ?>">
                                    <?= e($item['product_name']) ?>
                                </a>
                                <div class="flora-cart-variants">
                                    <span>Màu <strong><?= e($item['color_name']) ?></strong></span>
                                    <span>Size <strong><?= e($item['size_name']) ?></strong></span>
                                </div>
                                <div class="flora-cart-unit-price">
                                    <span>Đơn giá</span>
                                    <?php if (!empty($item['is_discounted'])): ?>
                                        <del><?= e(PricingService::formatVnd($item['original_price'])) ?></del>
                                    <?php endif; ?>
                                    <strong><?= e(PricingService::formatVnd($item['unit_price'])) ?></strong>
                                </div>
                                <?php if (!empty($item['unavailable_reason'])): ?>
                                    <small class="flora-cart-error"><?= e($item['unavailable_reason']) ?></small>
                                <?php else: ?>
                                    <small>Còn lại <?= (int) $item['stock'] ?> sản phẩm</small>
                                <?php endif; ?>
                            </div>

                            <form method="post" action="index.php?route=cart_update" class="flora-cart-quantity js-cart-qty-form">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="cart_item_id" value="<?= $itemId ?>">
                                <button type="button" class="js-qty-dec" aria-label="Giảm số lượng">−</button>
                                <input type="number" name="quantity" class="js-qty-input" aria-label="Số lượng <?= e($item['product_name']) ?>"
                                    value="<?= (int) $item['quantity'] ?>" min="1" max="<?= max(1, (int) $item['stock']) ?>" required>
                                <button type="button" class="js-qty-inc" aria-label="Tăng số lượng">+</button>
                                <button type="submit" class="flora-cart-save">Lưu</button>
                            </form>

                            <strong class="flora-cart-line-total">
                                <?= e(PricingService::formatVnd($item['line_total'])) ?>
                            </strong>

                            <form method="post" action="index.php?route=cart_remove" class="flora-cart-remove js-cart-remove-form">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="cart_item_id" value="<?= $itemId ?>">
                                <button type="submit" aria-label="Xóa <?= e($item['product_name']) ?> khỏi giỏ" title="Xóa sản phẩm">×</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="flora-cart-review">
                    <div class="flora-cart-review-box">
                        <h2>Mã giảm giá</h2>
                        <?php if (!empty($summary['coupon'])): ?>
                            <div class="flora-cart-coupon-row">
                                <div>
                                    <strong><?= e($summary['coupon']['code']) ?></strong>
                                    <?php if (!empty($summary['coupon']['description'])): ?>
                                        <small><?= e($summary['coupon']['description']) ?></small>
                                    <?php endif; ?>
                                </div>
                                <form method="post" action="index.php?route=cart_remove_coupon">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="redirect_to" value="index.php?route=cart">
                                    <button type="submit" class="flora-cart-button">Gỡ mã</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <form method="post" action="index.php?route=cart_apply_coupon" class="flora-cart-coupon-form">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="redirect_to" value="index.php?route=cart">
                                <input type="text" name="coupon_code" class="js-coupon-input" aria-label="Mã giảm giá"
                                    placeholder="Nhập mã giảm giá" maxlength="50" required>
                                <button type="submit" class="flora-cart-button">Áp dụng</button>
                            </form>

                            <?php if (!empty($availableCoupons)): ?>
                                <details class="flora-cart-coupons">
                                    <summary>Mã giảm giá hiện có</summary>
                                    <ul>
                                        <?php foreach ($availableCoupons as $ac): ?>
                                            <li class="flora-cart-coupon-row">
                                                <div>
                                                    <strong><?= e($ac['code']) ?></strong>
                                                    <?php if (!empty($ac['description'])): ?>
                                                        <small><?= e($ac['description']) ?></small>
                                                    <?php endif; ?>
                                                    <?php if (empty($ac['is_eligible'])): ?>
                                                        <small>Mua thêm <?= e(PricingService::formatVnd((int) $ac['missing_amount'])) ?> để dùng mã.</small>
                                                    <?php else: ?>
                                                        <small>Ước tính giảm <?= e(PricingService::formatVnd((int) $ac['estimated_discount'])) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!empty($ac['is_eligible'])): ?>
                                                    <form method="post" action="index.php?route=cart_apply_coupon">
                                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                        <input type="hidden" name="redirect_to" value="index.php?route=cart">
                                                        <input type="hidden" name="coupon_code" value="<?= e($ac['code']) ?>">
                                                        <button type="submit" class="flora-cart-button">Dùng mã</button>
                                                    </form>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <div class="flora-cart-review-box">
                        <h2>Tóm tắt đơn hàng</h2>
                        <dl class="flora-cart-totals">
                            <div>
                                <dt>Tạm tính</dt>
                                <dd><?= e(PricingService::formatVnd($summary['subtotal'])) ?></dd>
                            </div>
                            <div>
                                <dt>Giảm giá từ mã<?= !empty($summary['coupon']) ? ' (' . e($summary['coupon']['code']) . ')' : '' ?></dt>
                                <dd><?= e(PricingService::formatVnd(-$summary['coupon_discount'])) ?></dd>
                            </div>
                            <div>
                                <dt>Phí vận chuyển</dt>
                                <dd><?= $summary['shipping_fee'] === 0 ? 'Miễn phí' : e(PricingService::formatVnd($summary['shipping_fee'])) ?></dd>
                            </div>
                            <div class="flora-cart-grand-total">
                                <dt>Tổng thanh toán</dt>
                                <dd><?= e(PricingService::formatVnd($summary['total_amount'])) ?></dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="flora-cart-actions">
                    <?php if ($hasInvalid): ?>
                        <p class="flora-cart-error">Vui lòng xóa hoặc điều chỉnh sản phẩm không hợp lệ trước khi đặt hàng.</p>
                        <button class="flora-cart-button flora-cart-primary" type="button" disabled>Thanh toán</button>
                    <?php else: ?>
                        <a class="flora-cart-button flora-cart-primary" href="index.php?route=checkout">Thanh toán</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<script src="assets/js/cart.js"></script>

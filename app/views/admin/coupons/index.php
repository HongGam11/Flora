<?php
$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
?>
<section class="admin-management admin-coupons-page">
    <header class="admin-page-head">
        <div>
            <p class="admin-page-eyebrow">ƯU ĐÃI &amp; CHĂM SÓC KHÁCH HÀNG</p>
            <h1>Mã giảm giá</h1>
            <p>Thiết lập khuyến mãi, giới hạn lượt sử dụng và theo dõi hiệu quả từng mã.</p>
        </div>
        <a class="admin-primary-action" href="index.php?route=admin_coupons_create">+ Tạo mã giảm giá</a>
    </header>

    <div class="admin-summary-grid">
        <article><span>Tổng mã giảm giá</span><strong><?= number_format((int) $summary['total'], 0, ',', '.') ?></strong><small>Tất cả chiến dịch đã tạo</small></article>
        <article class="is-success"><span>Đang bật</span><strong><?= number_format((int) $summary['enabled'], 0, ',', '.') ?></strong><small>Có thể áp dụng theo thời hạn</small></article>
        <article><span>Còn thời hạn</span><strong><?= number_format((int) $summary['currently_applicable'], 0, ',', '.') ?></strong><small>Đang bật và trong khung hiệu lực</small></article>
        <article class="is-muted"><span>Tạm ngưng</span><strong><?= number_format((int) $summary['inactive'], 0, ',', '.') ?></strong><small>Đang tắt khỏi cửa hàng</small></article>
    </div>

    <div class="admin-management-panel">
        <div class="admin-list-toolbar">
            <div><h2>Danh sách chiến dịch</h2><p><?= number_format($pagination['total'], 0, ',', '.') ?> mã phù hợp với bộ lọc</p></div>
        </div>
        <form class="admin-filter-bar" method="get" action="index.php">
            <input type="hidden" name="route" value="admin_coupons">
            <label class="admin-filter-search">Tìm mã giảm giá<input type="search" name="q" value="<?= e($keyword) ?>" maxlength="100" placeholder="Mã hoặc mô tả chương trình"></label>
            <label>Trạng thái<select name="status">
                <option value="">Tất cả trạng thái</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang bật</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
            </select></label>
            <button type="submit">Lọc mã</button>
            <?php if ($keyword !== '' || $status !== ''): ?><a href="index.php?route=admin_coupons">Xóa lọc</a><?php endif; ?>
        </form>

        <div class="admin-data-scroll">
            <table class="admin-data-table admin-coupon-table">
                <thead><tr><th>Mã / chiến dịch</th><th>Mức ưu đãi</th><th>Điều kiện đơn hàng</th><th>Thời hạn (giờ VN)</th><th>Lượt sử dụng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($coupons as $coupon): ?>
                    <?php
                    $isPercent = $coupon['discount_type'] === 'percent';
                    $discountValue = rtrim(rtrim(number_format((float) $coupon['discount_value'], 2, '.', ''), '0'), '.');
                    $usedCount = (int) $coupon['used_count'];
                    $usageLimit = $coupon['usage_limit'] !== null ? (int) $coupon['usage_limit'] : null;
                    $usagePercent = $usageLimit !== null ? min(100, (int) round($usedCount / max(1, $usageLimit) * 100)) : 0;
                    $hasOrders = (int) $coupon['attached_orders_count'] > 0;
                    $startAt = new DateTimeImmutable((string) $coupon['start_at'], new DateTimeZone('UTC'));
                    $endAt = new DateTimeImmutable((string) $coupon['end_at'], new DateTimeZone('UTC'));
                    if ($coupon['status'] === 'inactive') {
                        $stateLabel = 'Tạm ngưng';
                        $stateClass = 'is-inactive';
                    } elseif ($startAt > $nowUtc) {
                        $stateLabel = 'Sắp áp dụng';
                        $stateClass = 'is-scheduled';
                    } elseif ($endAt <= $nowUtc) {
                        $stateLabel = 'Đã hết hạn';
                        $stateClass = 'is-expired';
                    } elseif ($usageLimit !== null && $usedCount >= $usageLimit) {
                        $stateLabel = 'Hết lượt';
                        $stateClass = 'is-expired';
                    } else {
                        $stateLabel = 'Đang áp dụng';
                        $stateClass = 'is-active';
                    }
                    ?>
                    <tr>
                        <td><div class="admin-coupon-code"><strong><?= e($coupon['code']) ?></strong><small><?= e($coupon['description'] ?: 'Chưa có mô tả') ?></small></div></td>
                        <td><strong class="admin-coupon-discount"><?= $isPercent ? e($discountValue) . '%' : e(PricingService::formatVnd((float) $coupon['discount_value'])) ?></strong>
                            <?php if ($isPercent): ?><small class="admin-cell-note">Tối đa <?= e(PricingService::formatVnd((int) $coupon['max_discount_amount'])) ?></small><?php endif; ?>
                        </td>
                        <td><strong>Đơn từ <?= e(PricingService::formatVnd((int) $coupon['min_order_amount'])) ?></strong><small class="admin-cell-note">Tối đa <?= $coupon['per_user_limit'] !== null ? number_format((int) $coupon['per_user_limit'], 0, ',', '.') . ' lần / khách' : 'không giới hạn / khách' ?></small></td>
                        <td><span class="admin-coupon-date">Từ <?= e(AdminCouponController::formatUtcToVnDisplay((string) $coupon['start_at'])) ?></span><span class="admin-coupon-date">Đến <?= e(AdminCouponController::formatUtcToVnDisplay((string) $coupon['end_at'])) ?></span></td>
                        <td>
                            <strong><?= number_format($usedCount, 0, ',', '.') ?> / <?= $usageLimit !== null ? number_format($usageLimit, 0, ',', '.') : '∞' ?></strong>
                            <?php if ($usageLimit !== null): ?><span class="admin-usage-track"><i style="width: <?= $usagePercent ?>%"></i></span><?php endif; ?>
                        </td>
                        <td><span class="admin-state <?= $stateClass ?>"><?= e($stateLabel) ?></span><small class="admin-cell-note"><?= $coupon['status'] === 'active' ? 'Đang bật' : 'Đang tắt' ?></small></td>
                        <td><div class="admin-row-actions">
                            <a href="index.php?route=admin_coupons_edit&amp;id=<?= (int) $coupon['id'] ?>">Sửa</a>
                            <form method="post" action="index.php?route=admin_coupons_toggle">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $coupon['id'] ?>">
                                <button class="is-subtle" type="submit"><?= $coupon['status'] === 'active' ? 'Tắt' : 'Bật' ?></button>
                            </form>
                            <?php if (!$hasOrders): ?>
                                <form method="post" action="index.php?route=admin_coupons_delete" onsubmit="return confirm('Xác nhận xóa mã giảm giá này?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $coupon['id'] ?>">
                                    <button class="is-danger" type="submit">Xóa</button>
                                </form>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$coupons): ?><tr><td class="admin-empty-cell" colspan="7">Không tìm thấy mã giảm giá phù hợp. Hãy điều chỉnh bộ lọc hoặc tạo mã mới.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="admin-list-footnote">Mã đã gắn với đơn hàng không thể xóa để bảo toàn lịch sử; hãy tạm ngưng nếu không muốn tiếp tục áp dụng.</p>
    </div>
    <?php flora_list_pagination($pagination, 'admin_coupons', ['q' => $keyword, 'status' => $status]); ?>
</section>

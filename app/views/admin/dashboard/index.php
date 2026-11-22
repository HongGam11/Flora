<?php
$statusLabels = OrderModel::STATUS_LABELS;
$paymentLabels = [
    'cod' => 'Thanh toán khi nhận',
    'ewallet' => 'Ví điện tử',
    'paylater' => 'Thanh toán sau',
];
$formatMoneyShort = static function (float $value): string {
    if ($value >= 1000000) return number_format($value / 1000000, 1, ',', '.') . 'M';
    if ($value >= 1000) return number_format($value / 1000, 0, ',', '.') . 'K';
    return number_format($value, 0, ',', '.');
};
$periodLabels = ['today' => 'Hôm nay', 'week' => 'Tuần', 'month' => 'Tháng', 'year' => 'Năm'];
$icon = static fn(string $name): string => match ($name) {
    'dashboard' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>',
    'package' => '<svg viewBox="0 0 24 24"><path d="M16.5 9.4 7.5 4.2M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/></svg>',
    'folder' => '<svg viewBox="0 0 24 24"><path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg>',
    'cart' => '<svg viewBox="0 0 24 24"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L21 8H6"/></svg>',
    'users' => '<svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'warehouse' => '<svg viewBox="0 0 24 24"><path d="M3 21V8l9-5 9 5v13M3 21h18M7 21v-8h10v8M9 13v8M15 13v8"/></svg>',
    'chart' => '<svg viewBox="0 0 24 24"><path d="M3 3v18h18M7 16l4-5 4 3 5-7"/></svg>',
    'wallet' => '<svg viewBox="0 0 24 24"><path d="M20 7V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h15v10H5a3 3 0 0 1-3-3V6"/><path d="M16 13h4"/></svg>',
    'tag' => '<svg viewBox="0 0 24 24"><path d="M20.5 13.5 13 21l-9-9V3h9Z"/><circle cx="7" cy="7" r="1"/></svg>',
    'star' => '<svg viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9Z"/></svg>',
    'message' => '<svg viewBox="0 0 24 24"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"/></svg>',
    'settings' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.8 1.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-2.6V20a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L7.6 17l.1-.1a1.7 1.7 0 0 0 .3-1.9A1.7 1.7 0 0 0 6.4 14H6v-2.6h.4A1.7 1.7 0 0 0 8 10.4a1.7 1.7 0 0 0-.3-1.9L7.6 8l1.8-1.8.1.1a1.7 1.7 0 0 0 1.9.3A1.7 1.7 0 0 0 12.4 5V4.8H15V5a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 8l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1H21V14h-.2a1.7 1.7 0 0 0-1.4 1Z"/></svg>',
    'bell' => '<svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>',
    'logout' => '<svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/></svg>',
    default => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/></svg>',
};
$chartRows = $dailySales;
if (count($chartRows) > 12) {
    $step = (int) ceil(count($chartRows) / 12);
    $chartRows = array_values(array_filter($chartRows, static fn($row, $i) => $i % $step === 0, ARRAY_FILTER_USE_BOTH));
}
$chartMax = 1;
foreach ($chartRows as $chartRow) {
    $chartValue = (float) $chartRow['merchandise_revenue'];
    if ($chartValue > $chartMax) {
        $chartMax = $chartValue;
    }
}
?>
<section class="flora-dashboard">
    <div class="dashboard-heading">
        <div>
            <p class="dashboard-eyebrow">TRUNG TÂM QUẢN TRỊ</p>
            <h1>Chào mừng trở lại!</h1>
            <p>Tổng quan hoạt động kinh doanh của Flora.</p>
        </div>
        <div class="dashboard-heading-actions">
            <a class="dashboard-icon-button" href="index.php?route=admin_orders&amp;status=pending" aria-label="Thông báo"><?= $icon('bell') ?><span><?= (int) $pendingOrders ?></span></a>
            <div class="dashboard-period">
                <span>Khoảng thời gian</span>
                <form method="get">
                    <input type="hidden" name="route" value="admin_dashboard">
                    <select name="period" aria-label="Bộ lọc thời gian" onchange="this.form.submit()">
                        <?php foreach ($periodLabels as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $period === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="dashboard-avatar" aria-hidden="true"><?= strtoupper(substr((string) ($_SESSION['full_name'] ?? 'A'), 0, 1)) ?></div>
            <div class="dashboard-account"><strong><?= e((string) ($_SESSION['full_name'] ?? 'Quản trị viên')) ?></strong><small>Administrator</small></div>
        </div>
    </div>

    <div class="dashboard-stat-grid">
        <article class="dashboard-stat dashboard-stat-primary">
            <div class="dashboard-stat-head"><span class="dashboard-stat-icon"><?= $icon('wallet') ?></span><span>Doanh thu</span></div>
            <strong><?= flora_money($summary['merchandise_revenue']) ?></strong>
            <div class="dashboard-stat-foot"><span class="dashboard-growth <?= $revenueGrowth >= 0 ? '' : 'is-down' ?>"><?= $revenueGrowth >= 0 ? '↗' : '↘' ?> <?= number_format(abs($revenueGrowth), 1, ',', '.') ?>%</span><span>So với kỳ trước</span></div>
        </article>
        <article class="dashboard-stat">
            <div class="dashboard-stat-head"><span class="dashboard-stat-icon"><?= $icon('cart') ?></span><span>Tổng đơn hàng</span></div>
            <strong><?= number_format($totalOrders, 0, ',', '.') ?></strong>
            <div class="dashboard-status-grid">
                <?php foreach ([['pending','Chờ xác nhận'], ['shipping','Đang giao'], ['completed','Hoàn tất']] as [$key,$label]): ?>
                    <span><small><?= e($label) ?></small><b><?= number_format((int) ($orderStatusMap[$key] ?? 0), 0, ',', '.') ?></b></span>
                <?php endforeach; ?>
            </div>
        </article>
        <article class="dashboard-stat">
            <div class="dashboard-stat-head"><span class="dashboard-stat-icon"><?= $icon('users') ?></span><span>Khách hàng</span></div>
            <strong><?= number_format($totalCustomers, 0, ',', '.') ?></strong>
            <div class="dashboard-stat-foot"><span><b><?= number_format($newCustomers, 0, ',', '.') ?></b> khách mới</span><span>Tài khoản hoạt động</span></div>
        </article>
        <article class="dashboard-stat">
            <div class="dashboard-stat-head"><span class="dashboard-stat-icon"><?= $icon('package') ?></span><span>Sản phẩm</span></div>
            <strong><?= number_format($totalProducts, 0, ',', '.') ?></strong>
            <div class="dashboard-product-stats"><span><b><?= number_format($activeProducts, 0, ',', '.') ?></b><small>Đang bán</small></span><span><b><?= number_format($lowStockVariants, 0, ',', '.') ?></b><small>Sắp hết</small></span><span><b><?= number_format($outOfStock, 0, ',', '.') ?></b><small>Hết hàng</small></span></div>
        </article>
        <article class="dashboard-stat dashboard-aov">
            <div class="dashboard-stat-head"><span class="dashboard-stat-icon"><?= $icon('chart') ?></span><span>Giá trị đơn TB</span></div>
            <strong><?= flora_money($averageOrderValue) ?></strong>
            <p>Theo <?= e($periodLabels[$period]) ?> hiện tại</p>
        </article>
    </div>

    <div class="dashboard-main-grid">
        <article class="dashboard-panel dashboard-revenue">
            <div class="dashboard-panel-heading">
                <div><span class="dashboard-panel-kicker"><?= $icon('chart') ?> Doanh thu theo thời gian</span><h2><?= flora_money($summary['merchandise_revenue']) ?></h2></div>
                <div class="dashboard-tabs" aria-label="Chọn khoảng thời gian">
                    <?php foreach ($periodLabels as $key => $label): ?>
                        <a class="<?= $period === $key ? 'is-active' : '' ?>" href="index.php?route=admin_dashboard&amp;period=<?= e($key) ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="dashboard-growth-line"><span class="<?= $revenueGrowth >= 0 ? '' : 'is-down' ?>"><?= $revenueGrowth >= 0 ? '↗' : '↘' ?> <?= number_format(abs($revenueGrowth), 1, ',', '.') ?>%</span><span>so với kỳ trước</span></div>
            <?php if ($chartRows): ?>
                <div class="dashboard-chart" aria-label="Biểu đồ doanh thu">
                    <?php foreach ($chartRows as $row): ?>
                        <?php $height = round(((float) $row['merchandise_revenue'] / $chartMax) * 100); ?>
                        <div class="dashboard-chart-column" data-value="<?= e($formatMoneyShort((float) $row['merchandise_revenue'])) ?>">
                            <span class="dashboard-chart-tooltip"><?= flora_money($row['merchandise_revenue']) ?></span>
                            <i style="--bar-height: <?= max(4, $height) ?>%"></i>
                            <small><?= e((new DateTimeImmutable($row['report_date']))->format('d/m')) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty-chart">Chưa có doanh thu trong kỳ</div>
            <?php endif; ?>
        </article>

        <aside class="dashboard-panel dashboard-top-products">
            <div class="dashboard-panel-heading"><span class="dashboard-panel-kicker"><?= $icon('star') ?> Sản phẩm bán chạy</span><a href="index.php?route=admin_products">Xem tất cả</a></div>
            <div class="dashboard-product-list">
                <?php foreach (array_slice($topProducts, 0, 5) as $product): ?>
                    <a href="index.php?route=admin_products" class="dashboard-product-row">
                        <img src="<?= e($product['main_image'] ?: 'assets/images/no-image.svg') ?>" alt="">
                        <div><strong><?= e($product['name']) ?></strong><span><?= flora_money((float) ($product['merchandise_revenue'] / max(1, (int) $product['units_sold']))) ?></span></div>
                        <small><b><?= number_format((int) $product['units_sold'], 0, ',', '.') ?> đã bán</b></small>
                    </a>
                <?php endforeach; ?>
                <?php if (!$topProducts): ?><p class="dashboard-empty">Chưa có sản phẩm bán chạy</p><?php endif; ?>
            </div>
        </aside>
    </div>

    <div class="dashboard-analysis-grid">
        <article class="dashboard-panel dashboard-category">
            <div class="dashboard-panel-heading"><span class="dashboard-panel-kicker"><?= $icon('folder') ?> Doanh thu theo danh mục</span></div>
            <?php
            $categoryMax = 1;
            foreach ($categorySales as $categoryRow) {
                $categoryValue = (float) $categoryRow['merchandise_revenue'];
                if ($categoryValue > $categoryMax) {
                    $categoryMax = $categoryValue;
                }
            }
            ?>
            <div class="dashboard-category-list">
                <?php foreach (array_slice($categorySales, 0, 5) as $row): ?>
                    <div><span><b><?= e($row['category_name']) ?></b><small><?= flora_money($row['merchandise_revenue']) ?></small></span><i><em style="width: <?= round(((float) $row['merchandise_revenue'] / $categoryMax) * 100) ?>%"></em></i></div>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="dashboard-panel dashboard-order-status">
            <div class="dashboard-panel-heading"><span class="dashboard-panel-kicker"><?= $icon('cart') ?> Trạng thái đơn hàng</span></div>
            <?php
            $statusColors = ['pending' => '#d4a24c', 'confirmed' => '#b08457', 'shipping' => '#3f5f7a', 'completed' => '#2e7d4f', 'cancelled' => '#b8b1ae'];
            $pieParts = [];
            $piePosition = 0;
            foreach ($statusColors as $statusKey => $statusColor) {
                $statusCount = (int) ($orderStatusMap[$statusKey] ?? 0);
                if ($statusCount === 0 || $totalOrders === 0) continue;
                $nextPosition = $piePosition + ($statusCount / $totalOrders * 100);
                $pieParts[] = $statusColor . ' ' . number_format($piePosition, 2, '.', '') . '% ' . number_format($nextPosition, 2, '.', '') . '%';
                $piePosition = $nextPosition;
            }
            $pieBackground = $pieParts ? 'conic-gradient(' . implode(', ', $pieParts) . ')' : '#eee8e5';
            ?>
            <div class="dashboard-donut" style="background: <?= e($pieBackground) ?>">
                <span><b><?= number_format($totalOrders, 0, ',', '.') ?></b><small>Đơn</small></span>
            </div>
            <div class="dashboard-status-legend">
                <?php foreach ($statusLabels as $key => $label): ?>
                    <?php if (isset($orderStatusMap[$key])): ?><span><i style="background: <?= $statusColors[$key] ?>"></i><b><?= e($label) ?></b><small><?= number_format((int) $orderStatusMap[$key], 0, ',', '.') ?></small></span><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="dashboard-panel dashboard-payment">
            <div class="dashboard-panel-heading"><span class="dashboard-panel-kicker"><?= $icon('wallet') ?> Phương thức thanh toán</span></div>
            <?php
            $paymentMax = 1;
            foreach ($paymentMethods as $paymentRow) {
                $paymentValue = (int) $paymentRow['order_count'];
                if ($paymentValue > $paymentMax) {
                    $paymentMax = $paymentValue;
                }
            }
            ?>
            <div class="dashboard-payment-list">
                <?php foreach ($paymentMethods as $row): ?>
                    <div><span><b><?= e($paymentLabels[$row['payment_method']] ?? $row['payment_method']) ?></b><small><?= number_format((int) $row['order_count'], 0, ',', '.') ?> đơn</small></span><i><em style="width: <?= round(((int) $row['order_count'] / $paymentMax) * 100) ?>%"></em></i></div>
                <?php endforeach; ?>
            </div>
        </article>
    </div>

    <div class="dashboard-action-grid">
        <article class="dashboard-panel dashboard-transaction-widget">
            <div class="dashboard-panel-heading">
                <span class="dashboard-panel-kicker"><?= $icon('wallet') ?> Giao dịch gần đây</span>
                <a href="index.php?route=admin_transactions">Xem tất cả</a>
            </div>
            <?php if ($pendingRefunds > 0): ?>
                <a class="dashboard-refund-alert" href="index.php?route=admin_orders&amp;refund=pending">
                    <?= number_format($pendingRefunds, 0, ',', '.') ?> đơn chờ xử lý hoàn tiền mô phỏng
                </a>
            <?php endif; ?>
            <div class="dashboard-transaction-list">
                <?php foreach ($recentTransactions as $transaction): ?>
                    <a href="index.php?route=admin_orders_detail&amp;id=<?= (int) $transaction['order_id'] ?>" class="dashboard-transaction-row">
                        <span class="dashboard-transaction-icon <?= $transaction['transaction_type'] === 'refund' ? 'is-refund' : '' ?>"><?= $transaction['transaction_type'] === 'refund' ? '↗' : '↙' ?></span>
                        <span class="dashboard-transaction-info"><strong><?= e($transaction['order_code']) ?> · <?= e($transaction['customer_name']) ?></strong><small><?= e($transaction['transaction_code']) ?></small></span>
                        <span class="dashboard-transaction-amount"><strong><?= flora_money($transaction['amount']) ?></strong><small class="is-<?= e($transaction['status']) ?>"><?= $transaction['status'] === 'success' ? 'Thành công' : ($transaction['status'] === 'pending' ? 'Đang chờ' : 'Thất bại') ?></small></span>
                    </a>
                <?php endforeach; ?>
                <?php if (!$recentTransactions): ?><p class="dashboard-empty">Chưa có giao dịch được ghi nhận.</p><?php endif; ?>
            </div>
        </article>
        <article class="dashboard-panel dashboard-stock-widget">
            <div class="dashboard-panel-heading">
                <span class="dashboard-panel-kicker"><?= $icon('warehouse') ?> Cảnh báo tồn kho</span>
                <a href="index.php?route=admin_variants">Quản lý kho</a>
            </div>
            <div class="dashboard-stock-list">
                <?php foreach (array_slice($lowStock, 0, 5) as $stockRow): ?>
                    <a href="index.php?route=admin_variants&amp;product_id=<?= (int) $stockRow['product_id'] ?>" class="dashboard-stock-row">
                        <span><strong><?= e($stockRow['product_name']) ?></strong><small><?= e($stockRow['color_name']) ?> · <?= e($stockRow['size_name']) ?></small></span>
                        <b class="<?= (int) $stockRow['stock'] === 0 ? 'is-out' : '' ?>"><?= (int) $stockRow['stock'] === 0 ? 'Hết hàng' : 'Còn ' . number_format((int) $stockRow['stock'], 0, ',', '.') ?></b>
                    </a>
                <?php endforeach; ?>
                <?php if (!$lowStock): ?><p class="dashboard-empty">Tồn kho đang ở mức an toàn.</p><?php endif; ?>
            </div>
        </article>
    </div>

    <article class="dashboard-panel dashboard-orders">
        <div class="dashboard-panel-heading dashboard-orders-heading">
            <span class="dashboard-panel-kicker"><?= $icon('cart') ?> Đơn hàng gần đây</span>
            <div class="dashboard-table-actions">
                <label><input id="dashboard-order-search" type="search" placeholder="Tìm mã hoặc khách hàng"></label>
                <a href="index.php?route=admin_orders">Xem tất cả</a>
            </div>
        </div>
        <?php if ($recentOrders): ?>
            <div class="dashboard-table-wrap">
                <table>
                    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Sản phẩm</th><th>SL</th><th>Ngày đặt</th><th>Trạng thái</th><th>Thanh toán</th><th>Tổng tiền</th><th></th></tr></thead>
                    <tbody id="dashboard-order-table">
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><a href="index.php?route=admin_orders_detail&amp;id=<?= (int) $order['id'] ?>"><strong><?= e($order['order_code']) ?></strong></a></td>
                            <td><?= e($order['customer_name'] ?: $order['recipient_name']) ?></td>
                            <td><div class="dashboard-order-product"><img src="<?= e($order['product_image'] ?: 'assets/images/no-image.svg') ?>" alt=""><span><?= e($order['product_name'] ?: 'Sản phẩm Flora') ?></span></div></td>
                            <td><?= number_format((int) ($order['total_quantity'] ?? 0), 0, ',', '.') ?></td>
                            <td><?= e(OrderModel::formatVnTime($order['created_at'], 'd/m/Y')) ?></td>
                            <td><span class="dashboard-status-badge status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                            <td><?= e($paymentLabels[$order['payment_method']] ?? $order['payment_method']) ?></td>
                            <td><strong><?= flora_money($order['total_amount']) ?></strong></td>
                            <td><a class="dashboard-detail-link" href="index.php?route=admin_orders_detail&amp;id=<?= (int) $order['id'] ?>">Chi tiết</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="dashboard-empty">Chưa có đơn hàng.</p>
        <?php endif; ?>
    </article>
</section>

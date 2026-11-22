<?php
$labels = OrderModel::STATUS_LABELS;
$orderTotal = array_sum($statusCounts);
?>
<section class="admin-management">
    <header class="admin-page-head">
        <div>
            <p class="admin-page-eyebrow">THEO DÕI VÀ XỬ LÝ</p>
            <h1>Đơn hàng</h1>
            <p>Kiểm tra tình trạng đơn và xử lý các yêu cầu của khách hàng.</p>
        </div>
        <a class="admin-primary-action is-light" href="index.php?route=admin_shipping">Quản lý vận chuyển</a>
    </header>

    <div class="admin-summary-grid admin-order-summary">
        <article><span>Tổng đơn hàng</span><strong><?= number_format($orderTotal, 0, ',', '.') ?></strong><small>Toàn bộ đơn trong hệ thống</small></article>
        <article class="is-warning"><span>Chờ xác nhận</span><strong><?= number_format($statusCounts['pending'], 0, ',', '.') ?></strong><small>Cần xử lý sớm</small></article>
        <article><span>Đang giao</span><strong><?= number_format($statusCounts['shipping'], 0, ',', '.') ?></strong><small>Đang trong quá trình vận chuyển</small></article>
        <article class="is-success"><span>Hoàn tất</span><strong><?= number_format($statusCounts['completed'], 0, ',', '.') ?></strong><small>Đơn đã giao thành công</small></article>
    </div>

    <div class="admin-management-panel">
        <div class="admin-list-toolbar">
            <div><h2>Danh sách đơn hàng</h2><p><?= number_format($pagination['total'], 0, ',', '.') ?> đơn phù hợp với bộ lọc</p></div>
        </div>
        <form class="admin-filter-bar" method="get" action="index.php">
            <input type="hidden" name="route" value="admin_orders">
            <label class="admin-filter-search">Tìm kiếm<input name="q" maxlength="100" value="<?= e($q) ?>" placeholder="Mã đơn, tên hoặc điện thoại"></label>
            <label>Trạng thái<select name="status"><option value="">Tất cả trạng thái</option>
                <?php foreach ($labels as $value => $label): ?><option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></label>
            <label class="admin-filter-check"><input type="checkbox" name="refund" value="pending" <?= $refundOnly ? 'checked' : '' ?>> Chờ hoàn tiền mô phỏng</label>
            <button type="submit">Lọc đơn</button>
            <?php if ($q !== '' || $status !== '' || $refundOnly): ?><a href="index.php?route=admin_orders">Xóa lọc</a><?php endif; ?>
        </form>

        <?php if (!$orders): ?>
            <div class="admin-empty-state"><strong>Không tìm thấy đơn hàng</strong><span>Thử thay đổi từ khóa hoặc trạng thái lọc.</span></div>
        <?php else: ?>
            <form method="post" action="index.php?route=admin_shipping_batch" data-selection-form>
                <input type="hidden" name="csrf_token" value="<?= e(Csrf::token()) ?>">
                <div class="admin-bulk-toolbar">
                    <span>Chọn các đơn đang hiển thị để xác nhận hoặc gửi yêu cầu lấy hàng.</span>
                    <button name="action" value="confirm">Xác nhận đơn đã chọn</button>
                    <details>
                        <summary>Thông tin lấy hàng</summary>
                        <div class="admin-bulk-fields">
                            <label>Tên người gửi<input name="sender_name" maxlength="100" placeholder="Tên shop/người gửi"></label>
                            <label>Điện thoại<input name="sender_phone" maxlength="20"></label>
                            <label>Địa chỉ lấy hàng<input name="sender_address" maxlength="500"></label>
                            <button name="action" value="request">Yêu cầu đơn vị vận chuyển đến lấy hàng</button>
                        </div>
                    </details>
                </div>
                <div class="admin-data-scroll">
                    <table class="admin-data-table">
                        <thead><tr><th><input type="checkbox" data-select-all aria-label="Chọn tất cả đơn đang hiển thị"></th><th>Mã đơn</th><th>Khách hàng nhận</th><th>Ngày đặt</th><th>Thanh toán</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="<?= (int) $order['id'] ?>" data-select-row aria-label="Chọn <?= e($order['order_code']) ?>"></td>
                                <td><a class="admin-strong-link" href="index.php?route=admin_orders_detail&amp;id=<?= (int) $order['id'] ?>"><?= e($order['order_code']) ?></a></td>
                                <td><strong><?= e($order['recipient_name']) ?></strong><small class="admin-cell-note"><?= e($order['recipient_phone']) ?></small></td>
                                <td><?= e(OrderModel::formatVnTime($order['created_at'], 'd/m/Y H:i')) ?></td>
                                <td><strong><?= e($order['payment_method']) ?></strong><small class="admin-cell-note"><?= e(OrderModel::PAYMENT_STATUS_LABELS[$order['payment_status']] ?? $order['payment_status']) ?></small></td>
                                <td><strong><?= flora_money($order['total_amount']) ?></strong></td>
                                <td><span class="admin-state <?= e($order['status']) ?>"><?= e($labels[$order['status']] ?? $order['status']) ?></span></td>
                                <td><a class="admin-row-link" href="index.php?route=admin_orders_detail&amp;id=<?= (int) $order['id'] ?>">Chi tiết</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php flora_list_pagination($pagination, 'admin_orders', ['status' => $status, 'q' => $q, 'refund' => $refundOnly ? 'pending' : '']); ?>
</section>
<script src="assets/js/shipping.js" defer></script>

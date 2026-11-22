<?php
$typeLabels = ['payment' => 'Thanh toán', 'refund' => 'Hoàn tiền'];
$statusLabels = ['pending' => 'Đang chờ', 'success' => 'Thành công', 'failed' => 'Thất bại'];
$methodLabels = ['cod' => 'COD', 'ewallet' => 'Chuyển khoản', 'paylater' => 'Trả sau'];
?>
<section class="admin-management">
    <header class="admin-page-head">
        <div>
            <p class="admin-page-eyebrow">ĐỐI SOÁT DÒNG TIỀN</p>
            <h1>Giao dịch thanh toán</h1>
            <p>Lịch sử thanh toán và hoàn tiền được ghi nhận theo từng đơn hàng.</p>
        </div>
        <a class="admin-primary-action is-light" href="index.php?route=admin_orders">Xem đơn hàng</a>
    </header>

    <div class="admin-summary-grid">
        <article><span>Tổng giao dịch</span><strong><?= number_format((int) $summary['total'], 0, ',', '.') ?></strong><small>Gồm thanh toán và hoàn tiền</small></article>
        <article class="is-success"><span>Thành công</span><strong><?= number_format((int) $summary['successful'], 0, ',', '.') ?></strong><small>Đã xử lý thành công</small></article>
        <article class="is-warning"><span>Đang chờ</span><strong><?= number_format((int) $summary['pending'], 0, ',', '.') ?></strong><small>Cần tiếp tục theo dõi</small></article>
        <article class="is-muted"><span>Thanh toán thành công</span><strong><?= flora_money($summary['paid_amount']) ?></strong><small>Không bao gồm hoàn tiền</small></article>
    </div>

    <div class="admin-management-panel">
        <div class="admin-list-toolbar">
            <div><h2>Lịch sử giao dịch</h2><p><?= number_format($total, 0, ',', '.') ?> kết quả · Trang <?= (int) $page ?>/<?= (int) $pages ?></p></div>
        </div>
        <form class="admin-filter-bar" method="get" action="index.php">
            <input type="hidden" name="route" value="admin_transactions">
            <label class="admin-filter-search">Tìm giao dịch<input name="q" value="<?= e($query) ?>" maxlength="100" placeholder="Mã giao dịch, đơn hàng, khách"></label>
            <label>Loại<select name="type"><option value="">Tất cả</option><?php foreach ($typeLabels as $value => $label): ?><option value="<?= e($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
            <label>Trạng thái<select name="status"><option value="">Tất cả</option><?php foreach ($statusLabels as $value => $label): ?><option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
            <button type="submit">Lọc giao dịch</button>
            <?php if ($query !== '' || $type !== '' || $status !== ''): ?><a href="index.php?route=admin_transactions">Xóa lọc</a><?php endif; ?>
        </form>

        <div class="admin-data-scroll">
            <table class="admin-data-table">
                <thead><tr><th>Mã giao dịch</th><th>Đơn hàng / Khách</th><th>Loại</th><th>Phương thức</th><th>Số tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead>
                <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><strong class="admin-transaction-code"><?= e($transaction['transaction_code']) ?></strong><small class="admin-cell-note"><?= (int) $transaction['is_simulated'] === 1 ? 'Giao dịch mô phỏng' : 'Giao dịch thật' ?></small></td>
                        <td><a class="admin-strong-link" href="index.php?route=admin_orders_detail&amp;id=<?= (int) $transaction['order_id'] ?>"><?= e($transaction['order_code']) ?></a><small class="admin-cell-note"><?= e($transaction['customer_name'] ?: $transaction['recipient_name']) ?></small></td>
                        <td><span class="admin-state <?= $transaction['transaction_type'] === 'refund' ? 'is-refund' : 'is-payment' ?>"><?= e($typeLabels[$transaction['transaction_type']] ?? $transaction['transaction_type']) ?></span></td>
                        <td><?= e($methodLabels[$transaction['payment_method']] ?? $transaction['payment_method']) ?></td>
                        <td><strong><?= flora_money($transaction['amount']) ?></strong></td>
                        <td><span class="admin-state <?= e($transaction['status']) ?>"><?= e($statusLabels[$transaction['status']] ?? $transaction['status']) ?></span></td>
                        <td><?= e(OrderModel::formatVnTime($transaction['created_at'], 'd/m/Y H:i')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$transactions): ?><tr><td class="admin-empty-cell" colspan="7">Chưa có giao dịch phù hợp với bộ lọc.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="admin-pagination" aria-label="Phân trang giao dịch">
                <?php foreach ([-1 => '← Trước', 1 => 'Sau →'] as $delta => $label): $next = $page + $delta; if ($next < 1 || $next > $pages) continue; ?>
                    <a href="index.php?<?= e(http_build_query(['route' => 'admin_transactions', 'q' => $query, 'type' => $type, 'status' => $status, 'page' => $next])) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <p class="admin-list-footnote">Các giao dịch mô phỏng chỉ được ghi nhận trong Flora, không có tiền thực tế được chuyển.</p>
    </div>
</section>

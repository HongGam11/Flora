<section class="admin-management">
    <header class="admin-page-head">
        <div>
            <p class="admin-page-eyebrow">QUAN HỆ KHÁCH HÀNG</p>
            <h1>Khách hàng &amp; tài khoản</h1>
            <p>Tra cứu khách hàng, quản lý trạng thái tài khoản và phân quyền nhân viên.</p>
        </div>
    </header>

    <?php if ($error !== ''): ?><p class="admin-inline-error" role="alert"><?= e($error) ?></p><?php endif; ?>

    <div class="admin-summary-grid">
        <article><span>Tổng khách hàng</span><strong><?= number_format((int) $summary['customers'], 0, ',', '.') ?></strong><small>Khách đăng ký cửa hàng</small></article>
        <article class="is-success"><span>Đang hoạt động</span><strong><?= number_format((int) $summary['active_customers'], 0, ',', '.') ?></strong><small>Có thể đăng nhập và mua hàng</small></article>
        <article class="is-muted"><span>Đã khóa</span><strong><?= number_format((int) $summary['disabled_customers'], 0, ',', '.') ?></strong><small>Lịch sử mua hàng vẫn được giữ</small></article>
        <article><span>Tài khoản quản trị</span><strong><?= number_format(max(0, (int) $summary['total'] - (int) $summary['customers']), 0, ',', '.') ?></strong><small>Nhân viên và quản trị viên</small></article>
    </div>

    <div class="admin-management-panel">
        <div class="admin-list-toolbar">
            <div><h2>Danh sách tài khoản</h2><p><?= number_format((int) $result['count'], 0, ',', '.') ?> kết quả · Trang <?= (int) $result['page'] ?>/<?= (int) $result['pages'] ?></p></div>
        </div>
        <form method="get" action="index.php" class="admin-filter-bar">
            <input type="hidden" name="route" value="admin_users">
            <label class="admin-filter-search">Tìm kiếm<input name="q" value="<?= e($q) ?>" maxlength="255" placeholder="Họ tên, email, số điện thoại"></label>
            <label>Vai trò<select name="role"><option value="">Tất cả</option><?php foreach ($labels as $value => $label): ?><option value="<?= e($value) ?>" <?= $role === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
            <label>Trạng thái<select name="status"><option value="">Tất cả</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Hoạt động</option><option value="disabled" <?= $status === 'disabled' ? 'selected' : '' ?>>Đã khóa</option></select></label>
            <button type="submit">Tìm tài khoản</button>
            <?php if ($q !== '' || $role !== '' || $status !== ''): ?><a href="index.php?route=admin_users">Xóa lọc</a><?php endif; ?>
        </form>

        <div class="admin-data-scroll">
            <table class="admin-data-table">
                <thead><tr><th>Tài khoản</th><th>Vai trò</th><th>Trạng thái</th><th>Ngày tạo</th></tr></thead>
                <tbody>
                <?php foreach ($result['rows'] as $row): ?>
                    <tr>
                        <td><div class="admin-customer-cell"><span><?= e(strtoupper(substr((string) $row['full_name'], 0, 1))) ?></span><div><strong><?= e($row['full_name']) ?><?= (int) $row['id'] === (int) Auth::user()['id'] ? ' (bạn)' : '' ?></strong><small><?= e($row['email']) ?><?= $row['phone'] ? ' · ' . e($row['phone']) : '' ?></small></div></div></td>
                        <td><form method="post" action="index.php?route=admin_users" class="admin-inline-form">
                            <input type="hidden" name="csrf_token" value="<?= e(Csrf::token()) ?>"><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <select name="value" aria-label="Vai trò của <?= e($row['email']) ?>"><?php foreach ($labels as $value => $label): ?><option value="<?= e($value) ?>" <?= $row['role'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
                            <button type="submit">Lưu</button>
                        </form></td>
                        <td><div class="admin-account-state"><span class="admin-state <?= $row['status'] === 'active' ? 'is-active' : 'is-inactive' ?>"><?= $row['status'] === 'active' ? 'Hoạt động' : 'Đã khóa' ?></span>
                            <form method="post" action="index.php?route=admin_users">
                                <input type="hidden" name="csrf_token" value="<?= e(Csrf::token()) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><input type="hidden" name="value" value="<?= $row['status'] === 'active' ? 'disabled' : 'active' ?>">
                                <button class="admin-text-button" type="submit"><?= $row['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?></button>
                            </form>
                        </div></td>
                        <td><?= e(OrderModel::formatVnTime($row['created_at'], 'd/m/Y')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$result['rows']): ?><tr><td class="admin-empty-cell" colspan="4">Không tìm thấy tài khoản phù hợp.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['pages'] > 1): ?>
            <nav class="admin-pagination" aria-label="Phân trang">
                <?php foreach ([-1 => '← Trang trước', 1 => 'Trang sau →'] as $delta => $label): $next = $result['page'] + $delta; if ($next < 1 || $next > $result['pages']) continue; ?>
                    <a href="index.php?<?= e(http_build_query(['route' => 'admin_users', 'q' => $q, 'role' => $role, 'status' => $status, 'page' => $next])) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php require APP_ROOT . '/app/views/admin/users/form.php'; ?>
</section>

<section class="admin-management">
    <header class="admin-page-head">
        <div>
            <p class="admin-page-eyebrow">SẮP XẾP HÀNG HÓA</p>
            <h1>Danh mục</h1>
            <p>Quản lý nhóm sản phẩm và theo dõi số mặt hàng trong từng danh mục.</p>
        </div>
        <a class="admin-primary-action" href="index.php?route=admin_categories_form">+ Thêm danh mục</a>
    </header>

    <div class="admin-summary-grid">
        <article><span>Nhóm gốc</span><strong><?= number_format($categoryStats['roots'], 0, ',', '.') ?></strong><small>Nhóm hàng chính</small></article>
        <article><span>Danh mục con</span><strong><?= number_format($categoryStats['children'], 0, ',', '.') ?></strong><small>Đang được quản lý</small></article>
        <article><span>Đang hiển thị</span><strong><?= number_format($categoryStats['active'], 0, ',', '.') ?></strong><small>Khách có thể xem</small></article>
        <article><span>Sản phẩm liên quan</span><strong><?= number_format($categoryStats['products'], 0, ',', '.') ?></strong><small>Gồm cả sản phẩm đã ẩn</small></article>
    </div>

    <div class="admin-management-panel">
        <div class="admin-list-toolbar">
            <div><h2>Cấu trúc danh mục</h2><p><?= number_format($pagination['total'], 0, ',', '.') ?> kết quả</p></div>
            <form method="get" class="admin-search">
                <input type="hidden" name="route" value="admin_categories">
                <label>Tìm danh mục<input type="search" name="q" maxlength="100" value="<?= e($keyword) ?>"></label>
                <button class="admin-text-button" type="submit">Tìm</button>
            </form>
        </div>
        <div class="admin-data-scroll">
            <table class="admin-data-table">
                <thead><tr><th>Danh mục</th><th>Nhóm gốc</th><th>Sản phẩm</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody data-admin-table="categories">
                <?php foreach ($rows as $row): $isRoot = $row['parent_id'] === null; $active = $row['status'] === 'active'; ?>
                    <tr data-admin-row class="<?= $isRoot ? 'is-root-category' : '' ?>">
                        <td><strong><?= $isRoot ? '▰ ' : '↳ ' ?><?= e($row['name']) ?></strong><?= $isRoot ? '<small class="admin-cell-note">Nhóm gốc</small>' : '' ?></td>
                        <td><?= e($isRoot ? '—' : ($row['parent_name'] ?? '—')) ?></td>
                        <td><strong><?= number_format((int) $row['product_count'], 0, ',', '.') ?></strong><small class="admin-cell-note"><?= number_format((int) $row['active_products'], 0, ',', '.') ?> đang bán</small></td>
                        <td><span class="admin-state <?= $active ? 'is-active' : 'is-inactive' ?>"><?= $active ? 'Đang hiển thị' : 'Đã ẩn' ?></span></td>
                        <td>
                            <?php if (!$isRoot): ?>
                                <div class="admin-row-actions">
                                    <a href="index.php?route=admin_categories_form&amp;id=<?= (int) $row['id'] ?>">Sửa</a>
                                    <form method="post" action="index.php?route=admin_categories_visibility">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button class="<?= $active ? 'is-subtle' : '' ?>" name="status" value="<?= $active ? 'inactive' : 'active' ?>"><?= $active ? 'Ẩn' : 'Khôi phục' ?></button>
                                    </form>
                                </div>
                            <?php else: ?><span class="admin-cell-note">Không thể sửa nhóm gốc</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?><tr><td class="admin-empty-cell" colspan="5">Chưa có danh mục nào.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="admin-list-footnote">Ẩn danh mục sẽ đồng thời ẩn các sản phẩm thuộc danh mục đó khỏi cửa hàng.</p>
    </div>
    <?php flora_list_pagination($pagination, 'admin_categories', ['q' => $keyword]); ?>
</section>

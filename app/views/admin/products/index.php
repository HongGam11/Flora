<section class="admin-management">
    <header class="admin-page-head">
        <div>
            <p class="admin-page-eyebrow">QUẢN LÝ DANH MỤC HÀNG HÓA</p>
            <h1>Sản phẩm</h1>
            <p>Theo dõi sản phẩm, trạng thái kinh doanh và tồn kho khả dụng.</p>
        </div>
        <a class="admin-primary-action" href="index.php?route=admin_products_form">+ Thêm sản phẩm</a>
    </header>

    <div class="admin-summary-grid">
        <article><span>Tổng sản phẩm</span><strong><?= number_format($productStats['total'], 0, ',', '.') ?></strong><small>Trong danh mục cửa hàng</small></article>
        <article><span>Đang kinh doanh</span><strong><?= number_format($productStats['active'], 0, ',', '.') ?></strong><small>Sản phẩm đang mở bán</small></article>
        <article class="is-warning"><span>Sắp hết hàng</span><strong><?= number_format($productStats['low'], 0, ',', '.') ?></strong><small>Còn tối đa 5 sản phẩm</small></article>
        <article class="is-muted"><span>Hết hàng</span><strong><?= number_format($productStats['out'], 0, ',', '.') ?></strong><small>Cần kiểm tra biến thể</small></article>
    </div>

    <div class="admin-management-panel">
        <div class="admin-list-toolbar">
            <div><h2>Danh sách sản phẩm</h2><p><?= number_format($pagination['total'], 0, ',', '.') ?> sản phẩm</p></div>
            <form method="get" class="admin-search">
                <input type="hidden" name="route" value="admin_products">
                <label>Tìm sản phẩm<input type="search" name="q" maxlength="100" value="<?= e($keyword) ?>"></label>
                <button class="admin-text-button" type="submit">Tìm</button>
            </form>
        </div>
        <div class="admin-data-scroll">
            <table class="admin-data-table">
                <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Giá &amp; biến thể</th><th>Tồn kho</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody data-admin-table="products">
                <?php foreach ($rows as $row): $active = $row['status'] === 'active'; ?>
                    <tr data-admin-row>
                        <td><div class="admin-product-cell"><img src="<?= e($row['main_image'] ?: 'assets/images/no-image.svg') ?>" alt="" loading="lazy"><div><strong><?= e($row['name']) ?></strong><small>Mã sản phẩm #<?= (int) $row['id'] ?></small></div></div></td>
                        <td><?= e($row['category_name']) ?></td>
                        <td><strong><?= number_format((int) $row['variant_count'], 0, ',', '.') ?> biến thể</strong><small class="admin-cell-note">Giá được quản lý theo size</small></td>
                        <td><strong><?= number_format((int) $row['active_stock'], 0, ',', '.') ?></strong><small class="admin-cell-note">Sản phẩm còn trong kho</small></td>
                        <td><span class="admin-state <?= $active ? 'is-active' : 'is-inactive' ?>"><?= $active ? 'Đang bán' : 'Chưa mở bán' ?></span></td>
                        <td><div class="admin-row-actions">
                            <a href="index.php?route=admin_products_form&amp;id=<?= (int) $row['id'] ?>">Sửa</a>
                            <a href="index.php?route=admin_variants&amp;product_id=<?= (int) $row['id'] ?>">Kho hàng</a>
                            <a href="index.php?route=admin_products_images&amp;id=<?= (int) $row['id'] ?>">Ảnh</a>
                            <form method="post" action="index.php?route=admin_products_publish">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button class="<?= $active ? 'is-subtle' : '' ?>" name="status" value="<?= $active ? 'inactive' : 'active' ?>"><?= $active ? 'Ẩn' : 'Mở bán' ?></button>
                            </form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?><tr><td class="admin-empty-cell" colspan="6">Chưa có sản phẩm. Hãy thêm sản phẩm đầu tiên để bắt đầu kinh doanh.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="admin-list-footnote">Xóa mềm sẽ ẩn sản phẩm khỏi cửa hàng và giữ nguyên lịch sử đơn hàng.</p>
    </div>
    <?php flora_list_pagination($pagination, 'admin_products', ['q' => $keyword]); ?>
</section>

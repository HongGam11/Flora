<?php
$inventoryMode = $product === null;
?>
<?php if ($inventoryMode): ?>
<section class="admin-management">
    <header class="admin-page-head">
        <div>
            <p class="admin-page-eyebrow">KIỂM SOÁT TỒN KHO</p>
            <h1>Kho hàng</h1>
            <p>Quản lý tồn theo từng size, màu và cập nhật số lượng nhanh chóng.</p>
        </div>
        <a class="admin-primary-action is-light" href="index.php?route=admin_products">Danh sách sản phẩm</a>
    </header>
    <div class="admin-summary-grid">
        <article><span>Biến thể đang quản lý</span><strong><?= number_format((int) $inventorySummary['variants'], 0, ',', '.') ?></strong><small>Size và màu đang hoạt động</small></article>
        <article><span>Tổng hàng tồn</span><strong><?= number_format((int) $inventorySummary['total_stock'], 0, ',', '.') ?></strong><small>Tổng số lượng khả dụng</small></article>
        <article class="is-warning"><span>Sắp hết hàng</span><strong><?= number_format((int) $inventorySummary['low_stock'], 0, ',', '.') ?></strong><small>Còn từ 1 đến 5 sản phẩm</small></article>
        <article class="is-muted"><span>Hết hàng</span><strong><?= number_format((int) $inventorySummary['out_of_stock'], 0, ',', '.') ?></strong><small>Cần nhập hoặc ẩn biến thể</small></article>
    </div>
    <div class="admin-management-panel">
        <div class="admin-list-toolbar">
            <div><h2>Tồn kho theo biến thể</h2><p><?= number_format((int) $inventory['total'], 0, ',', '.') ?> biến thể phù hợp</p></div>
        </div>
        <form class="admin-filter-bar" method="get" action="index.php">
            <input type="hidden" name="route" value="admin_variants">
            <label class="admin-filter-search">Tìm hàng hóa<input name="q" value="<?= e($query) ?>" maxlength="100" placeholder="Tên sản phẩm, size hoặc màu"></label>
            <label>Tình trạng tồn<select name="stock"><option value="">Tất cả tồn kho</option><option value="out" <?= $stockFilter === 'out' ? 'selected' : '' ?>>Hết hàng</option><option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Sắp hết (1–5)</option><option value="available" <?= $stockFilter === 'available' ? 'selected' : '' ?>>Còn hàng</option></select></label>
            <button type="submit">Lọc kho</button>
            <?php if ($query !== '' || $stockFilter !== ''): ?><a href="index.php?route=admin_variants">Xóa lọc</a><?php endif; ?>
        </form>
<?php else: ?>
<section class="admin-management">
    <header class="admin-page-head">
        <div>
            <p class="admin-page-eyebrow">CHI TIẾT BIẾN THỂ</p>
            <h1><?= e($product['name']) ?></h1>
            <p>Quản lý size, màu, giá bán và số lượng tồn kho của sản phẩm.</p>
        </div>
        <a class="admin-primary-action" href="index.php?route=admin_variants_form&amp;product_id=<?= (int) $product['id'] ?>">+ Thêm biến thể</a>
    </header>
    <div class="admin-management-panel">
        <div class="admin-list-toolbar">
            <div><h2>Danh sách biến thể</h2><p><?= number_format(count($rows), 0, ',', '.') ?> biến thể của sản phẩm</p></div>
            <a class="admin-row-link" href="index.php?route=admin_variants">Tất cả kho hàng</a>
        </div>
<?php endif; ?>
        <div class="admin-data-scroll">
            <table class="admin-data-table">
                <thead><tr><?php if ($inventoryMode): ?><th>Sản phẩm</th><?php endif; ?><th>Size &amp; màu</th><th>Giá bán</th><th>Tồn kho</th><th>Trạng thái</th><th>Điều chỉnh</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): $active = $row['status'] === 'active'; $variantId = (int) ($row['variant_id'] ?? $row['id']); ?>
                    <tr>
                        <?php if ($inventoryMode): ?>
                            <td><div class="admin-product-cell"><img src="<?= e($row['main_image'] ?: 'assets/images/no-image.svg') ?>" alt="" loading="lazy"><div><a class="admin-strong-link" href="index.php?route=admin_variants&amp;product_id=<?= (int) $row['product_id'] ?>"><?= e($row['product_name']) ?></a><small>SKU #<?= $variantId ?></small></div></div></td>
                        <?php endif; ?>
                        <td><strong><?= e($row['size_name']) ?></strong><small class="admin-cell-note"><?= e($row['color_name']) ?></small></td>
                        <td><?= flora_money($row['original_price']) ?></td>
                        <td><span class="admin-stock-value <?= (int) $row['stock'] === 0 ? 'is-out' : ((int) $row['stock'] <= 5 ? 'is-low' : '') ?>"><?= number_format((int) $row['stock'], 0, ',', '.') ?></span><small class="admin-cell-note">sản phẩm</small></td>
                        <td><span class="admin-state <?= $active ? 'is-active' : 'is-inactive' ?>"><?= $active ? 'Đang hoạt động' : 'Đã ẩn' ?></span></td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="index.php?route=admin_variants_form&amp;product_id=<?= (int) $row['product_id'] ?>&amp;id=<?= $variantId ?>">Sửa</a>
                                <form method="post" action="index.php?route=admin_variants_stock">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="product_id" value="<?= (int) $row['product_id'] ?>">
                                    <input type="hidden" name="variant_id" value="<?= $variantId ?>">
                                    <input type="number" name="delta" required placeholder="+10 / -3" aria-label="Điều chỉnh tồn <?= e($row['product_name'] ?? $product['name']) ?>" min="-1000000" max="1000000">
                                    <button>Điều chỉnh</button>
                                </form>
                                <form method="post" action="index.php?route=admin_variants_visibility">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="product_id" value="<?= (int) $row['product_id'] ?>">
                                    <input type="hidden" name="variant_id" value="<?= $variantId ?>">
                                    <button class="is-subtle" name="status" value="<?= $active ? 'inactive' : 'active' ?>"><?= $active ? 'Ẩn' : 'Khôi phục' ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?><tr><td class="admin-empty-cell" colspan="<?= $inventoryMode ? 6 : 5 ?>">Không tìm thấy biến thể phù hợp.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
<?php if ($inventoryMode): ?>
        <?php if ($inventory['pages'] > 1): ?>
            <nav class="admin-pagination" aria-label="Phân trang kho hàng">
                <?php foreach ([-1 => '← Trước', 1 => 'Sau →'] as $delta => $label): $next = $inventory['page'] + $delta; if ($next < 1 || $next > $inventory['pages']) continue; ?>
                    <a href="index.php?<?= e(http_build_query(['route' => 'admin_variants', 'q' => $query, 'stock' => $stockFilter, 'page' => $next])) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
<?php endif; ?>
    </div>
</section>

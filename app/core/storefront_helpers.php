<?php

function flora_catalog_groups(): array
{
    return [
        '' => ['label' => 'Tất cả'],
        'ao' => ['label' => 'Áo', 'categories' => ['Áo', 'Áo thun', 'Áo sơ mi']],
        'ao-kieu' => ['label' => 'Áo kiểu', 'categories' => ['Áo kiểu']],
        'dam' => ['label' => 'Đầm', 'categories' => ['Đầm']],
        'vay' => ['label' => 'Váy', 'categories' => ['Váy', 'Chân váy']],
        'ao-dai' => ['label' => 'Áo dài', 'categories' => ['Áo dài']],
    ];
}

function flora_catalog_group_url(string $group): string
{
    $query = ['route' => 'products'];
    if ($group !== '') {
        $query['group'] = $group;
    }
    return 'index.php?' . http_build_query($query) . ($group === 'sale' ? '' : '#products');
}

function flora_sale_options(): array
{
    return [
        'price_asc' => ['label' => 'Giá thấp nhất'],
        'from_99k' => ['label' => 'Sale từ 99k', 'minimum_price' => 99000],
        'sale_10' => ['label' => 'Sale 10%', 'percent' => 10],
        'sale_20' => ['label' => 'Sale 20%', 'percent' => 20],
        'sale_30' => ['label' => 'Sale 30%', 'percent' => 30],
        'discount_amount' => ['label' => 'Giảm giá nhiều nhất'],
        'discount_percent' => ['label' => 'Giảm giá % nhiều nhất'],
        'best_selling' => ['label' => 'Bán chạy nhất'],
    ];
}

function flora_sale_percent(float $percent): string
{
    return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.');
}

function flora_render_price(float $price, float $original, float $percent, bool $badge = false): void
{
    $onSale = $price < $original;
    ?>
    <span class="<?= $onSale ? 'flora-sale-current' : 'flora-regular-price' ?>"><?= flora_money($price) ?></span>
    <?php if ($onSale): ?>
        <del class="old-price flora-sale-original"><?= flora_money($original) ?></del>
        <?php if ($badge): ?><span class="flora-sale-inline">-<?= flora_e(flora_sale_percent($percent)) ?>%</span><?php endif; ?>
    <?php endif;
}

function flora_render_card(array $product, bool $featuredSection = false, ?array $quickVariants = null): void
{
    $isNew = !empty($product['published_at'])
        && strtotime($product['published_at']) >= time() - 7 * 86400;
    $hasDiscount = (float) $product['price'] < (float) $product['original_price'];
    $image = $product['main_image'] ?: 'assets/images/no-image.svg';
    $detailUrl = 'index.php?route=product-detail&id=' . (int) $product['id'];
    $sizes = [];
    foreach ($quickVariants ?? [] as $variant) {
        $size = $variant['size_name'];
        $sizes[$size] = ($sizes[$size] ?? false) || (int) $variant['stock'] > 0;
    }
    ?>
    <article class="card product-card flora-store-card<?= $quickVariants !== null ? ' flora-quick-card' : '' ?>">
        <?php if ($quickVariants !== null): ?><div class="flora-quick-media"><?php endif; ?>
        <a class="product-link" href="<?= flora_e($detailUrl) ?>">
            <div class="ph">
                <img src="<?= flora_e($image) ?>" alt="<?= flora_e($product['name']) ?>" loading="lazy">
                <?php if (!$featuredSection && (int) $product['is_featured'] === 1): ?>
                    <span class="tag">Nổi bật</span>
                <?php elseif (!$featuredSection && $isNew): ?>
                    <span class="tag">Mới</span>

                <?php endif; ?>
                <?php if ($hasDiscount): ?>
                    <span class="flora-sale-badge">-<?= flora_e(flora_sale_percent((float)$product['discount_percent'])) ?>%</span>
                <?php endif; ?>
            </div>
        <?php if ($quickVariants !== null): ?>
        </a>
        <div class="flora-quick-overlay">
            <?php if ($sizes): ?>
                <div class="flora-quick-sizes" aria-label="Kích thước">
                    <?php foreach ($sizes as $size => $available): ?>
                        <?php if ($available): ?>
                            <span><?= flora_e($size) ?></span>
                        <?php else: ?>
                            <del aria-label="<?= flora_e($size . ' hết hàng') ?>"><?= flora_e($size) ?></del>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (in_array(true, $sizes, true)): ?>
                <div class="flora-quick-actions">
                    <a class="flora-quick-buy" data-quick-action="buy_now" href="<?= flora_e($detailUrl . '#add-to-cart-form') ?>">Mua ngay</a>
                    <a class="flora-quick-add" data-quick-action="add" href="<?= flora_e($detailUrl . '#add-to-cart-form') ?>" aria-label="Thêm <?= flora_e($product['name']) ?> vào giỏ">+</a>
                </div>
                <template data-quick-variants>
                    <?php foreach ($quickVariants as $variant): ?>
                        <option value="<?= (int) $variant['id'] ?>" data-stock="<?= (int) $variant['stock'] ?>"
                            <?= (int) $variant['stock'] <= 0 ? 'disabled' : '' ?>>
                            <?= flora_e($variant['color_name'] . ' · ' . $variant['size_name']) ?>
                            · <?= flora_money($variant['price']) ?><?= (int) $variant['stock'] <= 0 ? ' · Hết hàng' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </template>
            <?php else: ?>
                <span class="flora-quick-sold-out">Hết hàng</span>
            <?php endif; ?>
        </div>
        </div>
        <a class="product-link flora-quick-copy" href="<?= flora_e($detailUrl) ?>">
        <?php endif; ?>
            <div class="nm"><?= flora_e($product['name']) ?></div>
            <div class="pr">
                <?php flora_render_price((float)$product['price'], (float)$product['original_price'], (float)$product['discount_percent']); ?>
            </div>
            <div class="product-category"><?= flora_e($product['root_name']) ?> · <?= flora_e($product['category_name']) ?></div>
        </a>
    </article>
    <?php
}


/** Hiển thị chữ đậm, chữ nghiêng và danh sách từ editor. Nội dung được thoát HTML trước khi định dạng. */
function flora_product_description(string $description): string
{
    $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $description));
    $html = '';
    $inList = false;

    foreach ($lines as $line) {
        $isBullet = str_starts_with($line, '- ');
        $escaped = flora_e($isBullet ? substr($line, 2) : $line);
        $content = preg_replace_callback('/\*\*([^*]+)\*\*|_([^_]+)_/u', static function (array $match): string {
            return isset($match[2]) ? '<em>' . $match[2] . '</em>' : '<strong>' . $match[1] . '</strong>';
        }, $escaped) ?? $escaped;
        if ($isBullet) {
            if (!$inList) {
                $html .= '<ul>';
                $inList = true;
            }
            $html .= '<li>' . $content . '</li>';
            continue;
        }
        if ($inList) {
            $html .= '</ul>';
            $inList = false;
        }
        $html .= trim($line) === '' ? '<br>' : '<div>' . $content . '</div>';
    }

    return $html . ($inList ? '</ul>' : '');
}

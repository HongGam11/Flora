 <?php
 $detail ??= null;
 $relatedProducts ??= [];
 $images ??= [];
 $variants ??= [];
 $currentUser ??= null;
 $productId ??= null;
 $view ??= 'home';
 $featured ??= [];
 $quickVariants ??= [];
 $quickBuyEnabled ??= !in_array($currentUser['role'] ?? '', ['admin', 'carrier'], true);
 $renderProductCard = static function (array $product, bool $featuredSection = false) use ($quickVariants, $quickBuyEnabled): void {
     flora_render_card($product, $featuredSection, $quickBuyEnabled ? ($quickVariants[$product['id']] ?? []) : null);
 };
 $newest ??= [];
 $search ??= '';
 $catalog ??= ['total' => 0, 'products' => []];
 $group ??= '';
 $saleCategory ??= '';
 $category ??= '';
 $initialBanner ??= 1;
 $collectionName ??= null;
 $collectionProducts ??= [];
 $categoryId ??= null;
 $minPrice ??= null;
 $maxPrice ??= null;
 $sort ??= $group === 'sale' ? 'price_asc' : 'new';
 $pageCount ??= 1;
 $queryParams ??= [];
 $page ??= 1;

 $catalogTitle = match ($group) {
     '' => 'Tất cả sản phẩm',
     'sale' => 'Sản phẩm đang giảm giá',
     default => flora_catalog_groups()[$group]['label'],
 };

 require APP_ROOT . '/app/views/layouts/header.php';
 ?>
        <?php if ($detail !== null): ?>
            <?php $previewOnly = in_array($currentUser['role'] ?? '', ['admin', 'carrier'], true); ?>
            <section id="product-detail">
                <div class="c">
                    <a href="index.php?route=home#home">← Quay lại trang chủ</a>
                    <div class="det">
                        <?php $mainImage = $images[0]['image_path'] ?? ($detail['main_image'] ?: 'assets/images/no-image.svg'); ?>
                        <div class="flora-gallery">
                            <div class="ph detail-image">
                                <img id="detail-image" src="<?= flora_e($mainImage) ?>"
                                     alt="<?= flora_e($detail['name']) ?>">
                            </div>
                            <?php if (count($images) > 1): ?>
                                <div class="flora-gallery-strip">
                                    <button type="button" class="flora-gallery-arrow" data-gallery-scroll="-1"
                                            aria-label="Cuộn về ảnh trước" hidden>‹</button>
                                    <div class="flora-thumbnails" aria-label="Ảnh sản phẩm">
                                        <?php foreach ($images as $index => $image): ?>
                                            <button type="button" class="flora-thumbnail"
                                                    data-gallery-src="<?= flora_e($image['image_path']) ?>"
                                                    aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                                                    aria-label="Xem ảnh <?= $index + 1 ?>">
                                                <img src="<?= flora_e($image['image_path']) ?>" alt="" loading="lazy">
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="flora-gallery-arrow" data-gallery-scroll="1"
                                            aria-label="Cuộn tới ảnh tiếp theo" hidden>›</button>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="detail-copy">
                            <p class="product-category"><?= flora_e($detail['root_name']) ?> · <?= flora_e($detail['category_name']) ?></p>
                            <h1><?= flora_e($detail['name']) ?></h1>
                            <div class="pr detail-price" id="variant-price"
                                 data-default-price="<?= flora_e($detail['price']) ?>"
                                 data-default-original="<?= flora_e($detail['original_price']) ?>"
                                 data-discount-percent="<?= flora_e($detail['discount_percent']) ?>">
                                <?php $isDiscounted = (float) $detail['price'] < (float) $detail['original_price']; ?>
                                <del data-detail-original <?= $isDiscounted ? '' : 'hidden' ?>><?= flora_money($detail['original_price']) ?></del>
                                <span data-detail-price><?= flora_money($detail['price']) ?></span>
                                <span class="flora-detail-discount" data-detail-discount <?= $isDiscounted ? '' : 'hidden' ?>>−<?= flora_e(flora_sale_percent((float) $detail['discount_percent'])) ?>%</span>
                            </div>
                            <p class="flora-detail-code">Mã sản phẩm <strong>#<?= (int) $detail['id'] ?></strong></p>
                            <?php if ($variants): ?>
                            <?php if ($previewOnly): ?>
                            <div id="add-to-cart-form" data-product-preview>
                            <?php else: ?>
                            <form id="add-to-cart-form" action="index.php?route=cart_add" method="post">
                                <input type="hidden" name="csrf_token" value="<?= flora_e(Csrf::token()) ?>">
                                <input type="hidden" name="return_url"
                                    value="<?= flora_e('index.php?route=product-detail&id=' . (int) $detail['id']) ?>">
                            <?php endif; ?>

                                <label class="variant-label" data-variant-fallback for="variant">
                                    Màu và kích thước
                                </label>

                                <select
                                    class="fc variant-select"
                                    data-variant-fallback
                                    id="variant"
                                    name="variant_id"
                                    required
                                >
                                    <option value="">Chọn màu và kích thước</option>

                                    <?php foreach ($variants as $variant): ?>
                                        <option
                                            value="<?= (int) $variant['id'] ?>"
                                            data-stock="<?= (int) $variant['stock'] ?>"
                                            data-color-id="<?= (int) $variant['color_id'] ?>"
                                            data-color-name="<?= flora_e($variant['color_name']) ?>"
                                            data-color-hex="<?= flora_e($variant['color_hex'] ?? '') ?>"
                                            data-size-id="<?= (int) $variant['size_id'] ?>"
                                            data-size-name="<?= flora_e($variant['size_name']) ?>"
                                            data-price="<?= (int) $variant['price'] ?>"
                                            data-original-price="<?= (int) $variant['original_price'] ?>"
                                            data-image="<?= flora_e(
                                                $variant['image_path']
                                                    ?: ($detail['shared_image'] ?: ($detail['main_image'] ?: 'assets/images/no-image.svg'))
                                            ) ?>"
                                            <?= (int) $variant['stock'] <= 0 ? 'disabled' : '' ?>
                                        >
                                            <?= flora_e($variant['color_name']) ?>
                                            · <?= flora_e($variant['size_name']) ?>
                                            <?= (int) $variant['stock'] <= 0 ? ' — Hết hàng' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <div class="flora-variant-picker" hidden>
                                    <fieldset>
                                        <legend>Màu sắc</legend>
                                        <div class="flora-variant-options" data-variant-colors></div>
                                    </fieldset>
                                    <fieldset>
                                        <legend>Kích thước</legend>
                                        <div class="flora-variant-options" data-variant-sizes></div>
                                    </fieldset>
                                </div>

                                <p class="note" id="variant-stock" aria-live="polite">
                                    Chọn màu và kích thước để xem tồn kho.
                                </p>

                                <label class="variant-label" for="cart-quantity">
                                    Số lượng
                                </label>

                                <div class="flora-detail-quantity">
                                    <button type="button" data-quantity-step="-1" aria-label="Giảm số lượng" disabled>−</button>
                                    <input class="fc" id="cart-quantity" name="quantity" type="number"
                                        min="1" step="1" value="1" required>
                                    <button type="button" data-quantity-step="1" aria-label="Tăng số lượng" disabled>+</button>
                                </div>

                            <?php if (!empty($detail['description'])): ?>
                                <details class="flora-description">
                                    <summary>Mô tả sản phẩm</summary>
                                    <div class="flora-product-description"><?= flora_product_description($detail['description']) ?></div>
                                </details>
                            <?php endif; ?>
                            <?php if ($previewOnly): ?>
                            </div>
                            <?php else: ?>
                                <div class="product-actions detail-actions flora-detail-actions">
                                    <button class="product-action-btn product-action-buy" type="submit"
                                        name="purchase_action" value="buy_now" data-buy-now>
                                        Mua ngay
                                    </button>
                                    <button class="product-action-btn product-action-cart" id="add-to-cart-button" type="submit">
                                        Thêm vào giỏ hàng
                                    </button>
                                </div>
                            </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="note out">
                                Sản phẩm hiện chưa có biến thể đang bán.
                            </p>
                        <?php endif; ?>

                        <?php if (!$variants): ?>
                            <?php if (!empty($detail['description'])): ?>
                                <details class="flora-description">
                                    <summary>Mô tả sản phẩm</summary>
                                    <div class="flora-product-description"><?= flora_product_description($detail['description']) ?></div>
                                </details>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($previewOnly): ?>
                            <a class="btn" href="index.php?route=<?= $currentUser['role'] === 'carrier' ? 'carrier_shipping' : 'admin_products' ?>">Trang quản lý</a>
                        <?php elseif ($currentUser === null): ?>
                            <p class="note"><a href="index.php?route=login">Đăng nhập</a> để thêm sản phẩm vào giỏ hàng.</p>
                        <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
            <?php if ($relatedProducts): ?>
                <section class="flora-related-products" aria-labelledby="flora-related-title">
                    <div class="c">
                        <h2 id="flora-related-title">Có thể bạn sẽ thích</h2>
                        <div class="grid flora-related-grid">
                            <?php foreach ($relatedProducts as $relatedProduct): ?>
                                <?php $renderProductCard($relatedProduct); ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        <?php elseif ($productId !== null): ?>
            <section><div class="c empty"><h1>Không tìm thấy sản phẩm</h1><a class="btn" href="index.php?route=products#products">Quay lại cửa hàng</a></div></section>
        <?php elseif ($view !== 'shop'): ?>
            <section class="flora-banner" id="home" aria-label="Bộ sưu tập Flora" <?= $collectionName === null ? 'data-flora-banner' : '' ?>>
                <?php
                $banners = [
                    1 => ['Dream’s Me', 3697, 1542],
                    2 => ['Thu Đông', 1920, 775],
                    3 => ['Xuân Nhiên', 1921, 891],
                ];
                ?>
                <h1 class="flora-visually-hidden">Flora · Thời trang nữ</h1>
                <div class="flora-banner-stage" id="flora-banner-stage">
                    <?php foreach ($banners as $number => [$name, $width, $height]): ?>
                        <?php if ($collectionName !== null && $number !== $initialBanner) continue; ?>
                        <div class="flora-banner-frame<?= $number === $initialBanner ? ' is-active' : '' ?>"
                             data-banner-frame <?= $number !== $initialBanner ? 'hidden' : '' ?>>
                            <img src="assets/images/trang_chu<?= $number ?>.jpg"
                                alt="<?= flora_e($name) ?>" width="<?= $width ?>" height="<?= $height ?>"
                                <?= $number === $initialBanner ? 'fetchpriority="high"' : 'decoding="async"' ?>>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($collectionName === null): ?>
                <div class="flora-banner-controls" data-banner-controls hidden>
                    <button class="flora-banner-arrow flora-banner-prev" type="button" data-banner-step="-1"
                        aria-label="Ảnh trước" aria-controls="flora-banner-stage"></button>
                    <div class="flora-banner-dots" aria-label="Chọn slide">
                        <?php foreach ($banners as $number => [$name]): ?>
                            <button type="button" data-banner-slide="<?= $number - 1 ?>"
                                aria-label="Hiển thị <?= flora_e($name) ?>" aria-controls="flora-banner-stage"
                                <?= $number === $initialBanner ? 'aria-current="true"' : '' ?>></button>
                        <?php endforeach; ?>
                    </div>
                    <button class="flora-banner-arrow flora-banner-next" type="button" data-banner-step="1"
                        aria-label="Ảnh tiếp theo" aria-controls="flora-banner-stage"></button>
                </div>
                <?php endif; ?>
            </section>

            <?php if ($collectionName !== null): ?>
                <section id="collection-products" aria-labelledby="collection-title">
                    <div class="c">
                        <div class="hd"><h1 id="collection-title">Bộ sưu tập <?= flora_e($collectionName) ?></h1></div>
                        <?php if ($collectionProducts): ?>
                            <div class="grid">
                                <?php foreach ($collectionProducts as $product): ?>
                                    <?php $renderProductCard($product); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="empty">Bộ sưu tập này chưa có sản phẩm đang mở bán.</p>
                        <?php endif; ?>
                    </div>
                </section>
            <?php else: ?>
            <section class="flora-featured reveal-on-scroll" aria-labelledby="flora-featured-title">
                <h2 id="flora-featured-title">Sản phẩm nổi bật</h2>
                <?php if ($featured): ?>
                    <div class="flora-featured-cards">
                        <?php foreach ($featured as $product): ?>
                            <?php $renderProductCard($product, featuredSection: true); ?>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty">Chưa có sản phẩm nổi bật.</p>
                <?php endif; ?>
                <a class="flora-featured-more" href="index.php?route=products#products">Xem thêm sản phẩm <span aria-hidden="true">→</span></a>
            </section>

            <section class="reveal-on-scroll">
                <div class="c">
                    <div class="hd"><h2>Sản phẩm mới</h2><a href="index.php?route=products#products">Khám phá cửa hàng -></a></div>
                    <?php if ($newest): ?>
                        <div class="grid">
                            <?php foreach ($newest as $product): ?>
                                <?php $renderProductCard($product); ?>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="empty">Chưa có sản phẩm mới</p>
                    <?php endif; ?>
                </div>
            </section>

            <section id="gioi-thieu" class="flora-story reveal-on-scroll" aria-labelledby="flora-story-title">
                <div class="flora-story-heading c">
                    <div class="flora-story-heading-main">
                        <p class="flora-story-eyebrow">FLORA · CÂU CHUYỆN PHONG CÁCH</p>
                        <h2 id="flora-story-title">Dịu dàng, tự do, là chính bạn.</h2>
                    </div>
                    <div class="flora-story-heading-side">
                        <p>Ba khoảnh khắc, một tinh thần: hãy mặc điều khiến bạn cảm thấy thật sự là mình.</p>
                        <span class="flora-story-hint">Vuốt để khám phá <span aria-hidden="true">→</span></span>
                    </div>
                </div>

                <div class="flora-story-strip" role="region" aria-label="Câu chuyện phong cách Flora" tabindex="0">
                    <div class="flora-story-track">
                        <div class="flora-story-group">
                            <figure class="flora-story-image">
                                <img src="assets/images/flora-story-01.png" alt="Người mẫu diện thiết kế trắng dịu dàng trong ánh nắng" loading="lazy" decoding="async">
                            </figure>
                            <article class="flora-story-copy">
                                <p class="flora-story-number">01 · NÉT DỊU DÀNG</p>
                                <h3>Mềm mại trong từng khoảnh khắc.</h3>
                                <p>Những phom dáng nhẹ nhàng tôn lên vẻ đẹp tự nhiên và nữ tính riêng của bạn.</p>
                                <a href="index.php?route=products&amp;category=nu#products">Khám phá thời trang nữ <span aria-hidden="true">→</span></a>
                            </article>
                            <figure class="flora-story-image">
                                <img src="assets/images/flora-story-02.png" alt="Người mẫu trong trang phục sáng màu, tận hưởng ánh nắng ấm" loading="lazy" decoding="async">
                            </figure>
                            <article class="flora-story-copy flora-story-copy-alt">
                                <p class="flora-story-number">02 · CHẤT RIÊNG</p>
                                <h3>Tự do là món đồ đẹp nhất.</h3>
                                <p>Flora đồng hành cùng bạn trong từng lựa chọn thoải mái, tự tin và rất riêng.</p>
                                <a href="index.php?route=products#products">Tìm cảm hứng cho bạn <span aria-hidden="true">→</span></a>
                            </article>
                            <figure class="flora-story-image">
                                <img src="assets/images/flora-story-03.png" alt="Người mẫu phối áo trắng cùng quần tối màu theo phong cách hiện đại" loading="lazy" decoding="async">
                            </figure>
                            <article class="flora-story-copy">
                                <p class="flora-story-number">03 · PHONG CÁCH RIÊNG</p>
                                <h3>Tự tin theo cách của bạn.</h3>
                                <p>Một chút phóng khoáng, một chút tinh giản — đủ để mỗi ngày mang dấu ấn riêng.</p>
                                <a href="index.php?route=products#products">Khám phá phong cách Flora <span aria-hidden="true">→</span></a>
                            </article>
                        </div>

                        <div class="flora-story-group" aria-hidden="true">
                            <figure class="flora-story-image">
                                <img src="assets/images/flora-story-01.png" alt="" loading="lazy" decoding="async">
                            </figure>
                            <article class="flora-story-copy">
                                <p class="flora-story-number">01 · NÉT DỊU DÀNG</p>
                                <h3>Mềm mại trong từng khoảnh khắc.</h3>
                                <p>Những phom dáng nhẹ nhàng tôn lên vẻ đẹp tự nhiên và nữ tính riêng của bạn.</p>
                                <span class="flora-story-link">Khám phá thời trang nữ <span aria-hidden="true">→</span></span>
                            </article>
                            <figure class="flora-story-image">
                                <img src="assets/images/flora-story-02.png" alt="" loading="lazy" decoding="async">
                            </figure>
                            <article class="flora-story-copy flora-story-copy-alt">
                                <p class="flora-story-number">02 · CHẤT RIÊNG</p>
                                <h3>Tự do là món đồ đẹp nhất.</h3>
                                <p>Flora đồng hành cùng bạn trong từng lựa chọn thoải mái, tự tin và rất riêng.</p>
                                <span class="flora-story-link">Tìm cảm hứng cho bạn <span aria-hidden="true">→</span></span>
                            </article>
                            <figure class="flora-story-image">
                                <img src="assets/images/flora-story-03.png" alt="" loading="lazy" decoding="async">
                            </figure>
                            <article class="flora-story-copy">
                                <p class="flora-story-number">03 · PHONG CÁCH RIÊNG</p>
                                <h3>Tự tin theo cách của bạn.</h3>
                                <p>Một chút phóng khoáng, một chút tinh giản — đủ để mỗi ngày mang dấu ấn riêng.</p>
                                <span class="flora-story-link">Khám phá phong cách Flora <span aria-hidden="true">→</span></span>
                            </article>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($detail === null && $view === 'shop'): ?>
            <?php if ($group === 'sale' && is_file(APP_ROOT . '/assets/images/trang_chu_sale.jpg')): ?>
                <div class="flora-sale-banner">
                    <img src="assets/images/trang_chu_sale.jpg" alt="Season Sale – Ưu đãi theo mùa"
                        width="2048" height="910" fetchpriority="high">
                </div>
            <?php endif; ?>
            <section class="reveal-on-scroll" id="products">
                <div class="c">
                    <?php
                    $isSale = $group === 'sale';
                    $groups = flora_catalog_groups();
                    $activeGroup = $isSale ? $saleCategory : $group;
                    $sortOptions = $isSale ? flora_sale_options() : [
                        'new' => ['label' => 'Mới nhất'],
                        'price_asc' => ['label' => 'Giá thấp nhất'],
                        'price_desc' => ['label' => 'Giá cao nhất'],
                    ];
                    $catalogLink = static function (string $categoryKey, string $optionKey, bool $changeCategory = false) use ($queryParams, $isSale): string {
                        $params = array_replace($queryParams, [
                            'route' => 'products',
                            'group' => $isSale ? 'sale' : $categoryKey,
                            'sale_category' => $isSale ? $categoryKey : '',
                            'sort' => $optionKey,
                        ]);
                        if ($isSale) {
                            unset($params['min_price'], $params['max_price']);
                        }
                        if ($isSale || $changeCategory) {
                            unset($params['category_id']);
                        }
                        return 'index.php?' . http_build_query(array_filter($params, static fn ($value) => $value !== '')) . '#products';
                    };
                    $baseLabel = $isSale ? 'Sale' : 'Tất cả sản phẩm';
                    $currentLabel = $search !== '' ? 'Kết quả tìm kiếm' : ($groups[$activeGroup]['label'] ?? $catalogTitle);
                    ?>
                    <nav class="flora-sale-path" aria-label="Vị trí trang">
                        <a href="index.php?route=home">Trang chủ</a>
                        <span aria-hidden="true">›</span>
                        <?php if ($activeGroup !== '' || $search !== ''): ?>
                            <a href="<?= flora_e(flora_catalog_group_url($isSale ? 'sale' : '')) ?>"><?= $baseLabel ?></a>
                            <span aria-hidden="true">›</span>
                            <span aria-current="page"><?= flora_e($currentLabel) ?></span>
                        <?php else: ?>
                            <span aria-current="page"><?= $baseLabel ?></span>
                        <?php endif; ?>
                    </nav>
                    <?php if ($search !== ''): ?>
                        <p class="search-summary">Từ khóa: “<?= flora_e($search) ?>”</p>
                    <?php endif; ?>
                    <nav class="flora-sale-tabs" aria-label="Danh mục sản phẩm">
                        <?php foreach ($groups as $categoryKey => $item): ?>
                            <?php $selected = $categoryKey === $activeGroup && ($isSale || $categoryId === null); ?>
                            <?php $categoryUrl = $catalogLink($categoryKey, $sort, true); ?>
                            <a href="<?= flora_e($categoryUrl) ?>" <?= $selected ? 'aria-current="page"' : '' ?>><?= flora_e($item['label']) ?></a>
                        <?php endforeach; ?>
                    </nav>
                    <div class="flora-sale-toolbar">
                        <div class="flora-sale-sort">
                            <span id="flora-sale-sort-label">Sắp xếp theo</span>
                            <details class="flora-sale-select">
                                <summary aria-describedby="flora-sale-sort-label">
                                    <?= flora_e($sortOptions[$sort]['label'] ?? reset($sortOptions)['label']) ?>
                                </summary>
                                <ul>
                                    <?php foreach ($sortOptions as $optionKey => $option): ?>
                                        <li><a href="<?= flora_e($catalogLink($activeGroup, $optionKey)) ?>"
                                            <?= $sort === $optionKey ? 'aria-current="page"' : '' ?>><?= flora_e($option['label']) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                            <?php if (!$isSale): ?>
                                <details class="flora-sale-select flora-catalog-price">
                                    <summary>Khoảng giá</summary>
                                    <form method="get" action="index.php#products">
                                        <input type="hidden" name="route" value="products">
                                        <?php foreach (array_intersect_key($queryParams, array_flip(['category', 'category_id', 'group', 'q', 'sort'])) as $key => $value): ?>
                                            <input type="hidden" name="<?= flora_e($key) ?>" value="<?= flora_e($value) ?>">
                                        <?php endforeach; ?>
                                        <label for="min-price">Giá từ</label>
                                        <input class="fc" id="min-price" name="min_price" type="number" min="0" value="<?= flora_e($minPrice ?? '') ?>">
                                        <label for="max-price">Đến</label>
                                        <input class="fc" id="max-price" name="max_price" type="number" min="0" value="<?= flora_e($maxPrice ?? '') ?>">
                                        <button class="btn" type="submit">Áp dụng</button>
                                        <?php if ($minPrice !== null || $maxPrice !== null): ?>
                                            <?php $resetPrice = array_diff_key($queryParams, ['min_price' => true, 'max_price' => true]); ?>
                                            <a href="<?= flora_e('index.php?' . http_build_query($resetPrice) . '#products') ?>">Xóa lọc giá</a>
                                        <?php endif; ?>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </div>
                        <span class="result-count"><?= (int) $catalog['total'] ?> sản phẩm</span>
                    </div>
                    <?php if ($catalog['products']): ?>
                        <div class="grid">
                            <?php foreach ($catalog['products'] as $product): ?>
                                <?php $renderProductCard($product); ?>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($pageCount > 1): ?>
                            <nav class="pg" aria-label="Phân trang sản phẩm">
                                <?php for ($number = 1; $number <= $pageCount; $number++): ?>
                                    <?php $pageUrl = 'index.php?' . http_build_query($queryParams + ['page' => $number]) . '#products'; ?>
                                    <a class="btn <?= $number === $page ? 'on' : '' ?>" href="<?= flora_e($pageUrl) ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                                <?php endfor; ?>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty"><h3>Không tìm thấy sản phẩm</h3><?php if ($search !== '' || $minPrice !== null || $maxPrice !== null): ?><p>Thử từ khóa khác hoặc xóa bộ lọc giá.</p><?php endif; ?></div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
<?php if ($quickVariants): ?>
    <dialog class="flora-quick-dialog" data-quick-dialog aria-labelledby="flora-quick-title">
        <button class="flora-quick-close" type="button" data-quick-close aria-label="Đóng">×</button>
        <h2 id="flora-quick-title">Mua ngay</h2>
        <p data-quick-product></p>
        <form method="post" action="index.php?route=cart_add">
            <input type="hidden" name="csrf_token" value="<?= flora_e(Csrf::token()) ?>">
            <input type="hidden" name="return_url">
            <input type="hidden" name="purchase_action">
            <label for="flora-quick-variant">Màu và kích thước</label>
            <select class="fc" id="flora-quick-variant" name="variant_id" required autofocus>
                <option value="">Chọn màu và kích thước</option>
            </select>
            <label for="flora-quick-quantity">Số lượng</label>
            <input class="fc" id="flora-quick-quantity" name="quantity" type="number" min="1" value="1" required>
            <button class="flora-quick-buy" type="submit">Mua ngay</button>
        </form>
    </dialog>
<?php endif; ?>
<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>

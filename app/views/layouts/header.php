<?php
$headerIsAdmin = in_array(Auth::user()['role'] ?? '', ['admin','carrier'], true);
$headerSearch = isset($search) && is_string($search)
    ? $search
    : '';

$headerTitle = isset($title) && is_string($title)
    ? $title
    : (
        isset($detail['name'])
            ? $detail['name'] . ' | Flora'
            : 'Flora | Thời trang nữ'
    );

$headerUserId = (int) (
    $_SESSION['user_id']
    ?? $_SESSION['user']['id']
    ?? 0
);

$headerFullName = (string) (
    $_SESSION['full_name']
    ?? $_SESSION['user']['full_name']
    ?? ''
);

$headerIsHome = ($view ?? '') === 'home';
$headerBanner = $headerIsHome ? ($initialBanner ?? 1) : 1;
$headerIsShop = ($view ?? '') === 'shop';
$headerGroup = $group ?? '';
$headerIsSale = $headerIsShop && $headerGroup === 'sale';
$headerHasCollection = in_array($headerBanner, [2, 3], true);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= flora_e($headerTitle) ?></title>
    <link rel="stylesheet" href="assets/css/fonts.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/fonts.css') ?>">
    <link rel="stylesheet" href="assets/css/common.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/common.css') ?>">
    <link rel="stylesheet" href="assets/css/customer.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/customer.css') ?>">
    <link rel="stylesheet" href="assets/css/storefront.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/storefront.css') ?>">
    <link rel="stylesheet" href="assets/css/auth-footer.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/auth-footer.css') ?>">
    <link rel="stylesheet" href="assets/css/motion.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/motion.css') ?>">
    <script src="assets/js/image-fallback.js"></script>
</head>
<body>
    <div class="topbar flora-store-topbar"><div class="c">
        <span>Giao hàng toàn quốc</span><span>Hỗ trợ khách hàng</span>
        <?php if ($headerUserId > 0 && $headerFullName !== ''): ?>
            <span>Xin chào, <?= flora_e($headerFullName) ?></span>
        <?php endif; ?>
    </div></div>
    <header class="flora-store-header">
        <div class="c flora-header-inner">
            <a class="flora-header-brand" href="index.php?route=home#home" aria-label="Flora – Trang chủ">
                <img src="assets/images/flora-brand-logo.png" width="1941" height="768" alt="Flora">
            </a>
            <nav class="flora-header-nav" aria-label="Điều hướng chính">
                <a href="index.php?route=home#home" data-nav-home
                    <?= $headerIsHome && !$headerHasCollection ? 'aria-current="page"' : '' ?>>Trang chủ</a>
                <details class="flora-header-menu<?= $headerHasCollection ? ' is-current' : '' ?>">
                    <summary>Bộ sưu tập</summary>
                    <div class="flora-header-panel">
                        <a href="index.php?route=home&amp;banner=2#home" <?= $headerBanner === 2 ? 'aria-current="page"' : '' ?>>Thu Đông</a>
                        <a href="index.php?route=home&amp;banner=3#home" <?= $headerBanner === 3 ? 'aria-current="page"' : '' ?>>Xuân Nhiên</a>
                    </div>
                </details>
                <details class="flora-header-menu<?= $headerIsShop && !$headerIsSale ? ' is-current' : '' ?>">
                    <summary>Sản phẩm</summary>
                    <div class="flora-header-panel">
                        <?php foreach (flora_catalog_groups() as $menuGroup => $menuItem): ?>
                            <a href="<?= flora_e(flora_catalog_group_url($menuGroup)) ?>"
                                <?= $headerIsShop && $headerGroup === $menuGroup && empty($detail) && empty($categoryId) ? 'aria-current="page"' : '' ?>
                            ><?= flora_e($menuItem['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>
                <a class="flora-header-sale" href="<?= flora_e(flora_catalog_group_url('sale')) ?>"
                    <?= $headerIsSale ? 'aria-current="page"' : '' ?>>Sale</a>
                <a href="index.php?route=home#gioi-thieu" data-nav-about>Giới thiệu</a>
            </nav>
            <div class="sp">
                <a href="<?= flora_e(flora_catalog_group_url('')) ?>" class="search-submit" data-open-product-search
                    aria-label="Tìm kiếm sản phẩm" aria-haspopup="dialog" aria-controls="flora-product-search">
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24">
                        <circle cx="10.8" cy="10.8" r="6.8"></circle>
                        <path d="m16 16 4.5 4.5"></path>
                    </svg>
                </a>
                <?php if (!$headerIsAdmin): ?>
                <a class="cart-link" href="index.php?route=cart" aria-label="Giỏ hàng">
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24">
                        <path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.5L21 8H6"></path>
                        <circle cx="10" cy="19" r="1"></circle>
                        <circle cx="18" cy="19" r="1"></circle>
                    </svg>
                    <span>Giỏ</span>

                    <?php if (isset($cartCount)): ?>
                        <span class="cnt" id="cart-count">
                            <?= max(0, (int) $cartCount) ?>
                        </span>
                    <?php endif; ?>
                </a>

                <?php endif; ?>
                <a
                    class="flora-account-icon"
                    href="index.php?route=login"
                    aria-label="Tài khoản"
                    title="Tài khoản"
                >
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <circle cx="12" cy="8" r="3.5"></circle>
                        <path d="M5 20a7 7 0 0 1 14 0"></path>
                    </svg>
                </a>
            </div>
        </div>
    </header>

    <dialog class="flora-product-search" id="flora-product-search" aria-labelledby="flora-search-title">
        <div class="flora-search-content">
            <div class="flora-search-heading">
                <button class="flora-search-back" type="button" data-close-product-search aria-label="Quay lại">←</button>
                <h2 id="flora-search-title">Tìm sản phẩm</h2>
            </div>
            <form class="flora-search-form" action="index.php#products" method="get" role="search">
                <input type="hidden" name="route" value="products">
                <div class="flora-search-field">
                    <svg class="flora-search-field-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24">
                        <circle cx="10.8" cy="10.8" r="6.8"></circle>
                        <path d="m16 16 4.5 4.5"></path>
                    </svg>
                    <input type="search" name="q" value="<?= flora_e($headerSearch) ?>" placeholder="Bạn đang tìm gì?"
                        aria-label="Từ khóa tìm kiếm" maxlength="100" autocomplete="off" required autofocus>
                    <button class="flora-search-clear" type="button" data-clear-product-search aria-label="Xóa từ khóa" hidden>×</button>
                </div>
                <p class="flora-search-status" role="status"></p>
                <ul class="flora-search-results"></ul>
                <button class="flora-search-more" type="submit" hidden>Xem thêm</button>
            </form>
        </div>
    </dialog>

    <main>
        <?php require APP_ROOT . '/app/views/layouts/messages.php'; ?>
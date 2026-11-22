<?php
$adminCurrentRoute = isset($_GET['route']) && is_string($_GET['route'])
    ? $_GET['route']
    : '';

$adminMenuItems = [
    'CHUNG' => [
        'admin_dashboard'  => ['label' => 'Tổng quan', 'icon' => 'dashboard'],
        'admin_products'   => ['label' => 'Sản phẩm', 'icon' => 'package'],
        'admin_categories' => ['label' => 'Danh mục', 'icon' => 'folder'],
        'admin_orders'     => ['label' => 'Đơn hàng', 'icon' => 'cart'],
        'admin_users'      => ['label' => 'Khách hàng', 'icon' => 'users'],
        'admin_variants'   => ['label' => 'Kho hàng', 'icon' => 'warehouse'],
    ],
    'BÁN HÀNG & PHÂN TÍCH' => [
        'admin_reports'    => ['label' => 'Báo cáo bán hàng', 'icon' => 'chart'],
        'admin_transactions' => ['label' => 'Giao dịch', 'icon' => 'wallet'],
        'admin_shipping'   => ['label' => 'Vận chuyển', 'icon' => 'package'],
        'admin_coupons'    => ['label' => 'Mã giảm giá', 'icon' => 'tag'],
    ],
];
?>

<aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
        <img src="assets/images/flora-brand-logo.png" alt="Flora Fashion">
        <button class="admin-sidebar-collapse" type="button" aria-label="Thu gọn menu" aria-expanded="true">
            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16M6 8l-2 4 2 4"/></svg>
        </button>
    </div>
    <nav aria-label="Menu quản trị">
        <?php foreach ($adminMenuItems as $groupName => $menuItems): ?>
            <div class="admin-menu-group">
                <p class="admin-sidebar-label"><?= e($groupName) ?></p>
                <?php foreach ($menuItems as $menuRoute => $menuItem): ?>
                    <?php $menuActive = $adminCurrentRoute === $menuRoute || str_starts_with($adminCurrentRoute, $menuRoute . '_'); ?>
                    <a class="admin-menu-link<?= $menuActive ? ' is-active' : '' ?>" href="index.php?route=<?= e($menuRoute) ?>" <?= $menuActive ? 'aria-current="page"' : '' ?> title="<?= e($menuItem['label']) ?>">
                        <span class="admin-menu-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24">
                                <?php if ($menuItem['icon'] === 'dashboard'): ?><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>
                                <?php elseif ($menuItem['icon'] === 'package'): ?><path d="M16.5 9.4 7.5 4.2M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16ZM3.3 7 12 12l8.7-5M12 22V12"/>
                                <?php elseif ($menuItem['icon'] === 'folder'): ?><path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>
                                <?php elseif ($menuItem['icon'] === 'cart'): ?><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L21 8H6"/>
                                <?php elseif ($menuItem['icon'] === 'users'): ?><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                <?php elseif ($menuItem['icon'] === 'warehouse'): ?><path d="M3 21V8l9-5 9 5v13M3 21h18M7 21v-8h10v8"/>
                                <?php elseif ($menuItem['icon'] === 'chart'): ?><path d="M3 3v18h18M7 16l4-5 4 3 5-7"/>
                                <?php elseif ($menuItem['icon'] === 'wallet'): ?><path d="M20 7V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h15v10H5a3 3 0 0 1-3-3V6"/><path d="M16 13h4"/>
                                <?php else: ?><path d="M20.5 13.5 13 21l-9-9V3h9Z"/><circle cx="7" cy="7" r="1"/><?php endif; ?>
                            </svg>
                        </span>
                        <span class="admin-menu-text"><?= e($menuItem['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>
    <div class="admin-sidebar-footer">
<a class="admin-menu-link" href="index.php?route=home" aria-label="Quay lại trang chủ">
    <span class="admin-menu-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-7h6v7"/>
        </svg>
    </span>
    <span class="admin-menu-text">Quay lại trang chủ</span>
</a>        <form class="admin-sidebar-logout" action="index.php?route=logout" method="post">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <button class="admin-menu-link" type="submit"><span class="admin-menu-icon"><svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/></svg></span><span class="admin-menu-text">Đăng xuất</span></button>
        </form>
    </div>
</aside>

<main class="admin-content">
    <?php require APP_ROOT . '/app/views/layouts/messages.php'; ?>
<?php
$accountIsCarrier = $accountUser['role'] === 'carrier';
$accountIsAdmin = in_array($accountUser['role'], ['admin','carrier'], true);
$accountRoles = [
    'customer' => 'Khách hàng',
    'staff' => 'Nhân viên',
    'admin' => 'Quản trị viên',
    'carrier' => 'Nhân viên vận chuyển',
];

$accountRoleLabel = $accountRoles[$accountUser['role']]
    ?? 'Tài khoản';
?>

<section class="flora-account-page">
    <div class="flora-account-grid">
        <a
            class="flora-account-shopping"
            href="/flora/index.php?route=<?= $accountIsCarrier ? 'carrier_shipping' : ($accountIsAdmin ? 'admin_dashboard' : 'products') ?>"
        >
            <?= $accountIsCarrier ? 'Vào trang vận chuyển' : ($accountIsAdmin ? 'Vào trang quản trị →' : 'Tiếp tục mua sắm →') ?>
        </a>

        <div class="flora-account-intro">
            <p class="flora-account-eyebrow">
                Không gian cá nhân
            </p>

            <h1>
                Xin chào,
                <span><?= e($accountUser['full_name']) ?>.</span>
            </h1>
        </div>

        <div class="flora-account-details">
            <h2>Thông tin tài khoản</h2>

            <dl>
                <div class="flora-account-row">
                    <dt>Họ và tên</dt>
                    <dd><?= e($accountUser['full_name']) ?></dd>
                </div>

                <div class="flora-account-row">
                    <dt>Email</dt>
                    <dd><?= e($accountUser['email']) ?></dd>
                </div>

                <div class="flora-account-row">
                    <dt>Vai trò</dt>
                    <dd><?= e($accountRoleLabel) ?></dd>
                </div>
            </dl>

            <div class="flora-account-actions">
                <?php if (!$accountIsAdmin): ?>
                    <a class="flora-account-action flora-account-orders" href="/flora/index.php?route=orders">Đơn hàng của tôi</a>
                    <a class="flora-account-action" href="/flora/index.php?route=profile">Sửa hồ sơ</a>
                <?php endif; ?>
                <a class="flora-account-action" href="/flora/index.php?route=change_password">Đổi mật khẩu</a>
            </div>

            <form
                class="flora-account-signout"
                action="/flora/index.php?route=logout"
                method="post"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(Csrf::token()) ?>"
                >

                <button class="flora-account-logout" type="submit">
                    Đăng xuất
                </button>
            </form>
        </div>
    </div>
</section>

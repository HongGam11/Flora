<section class="flora-account-editor" aria-labelledby="flora-profile-title">
    <a class="flora-account-editor-back" href="/flora/index.php?route=login">← Về tài khoản</a>
    <h1 id="flora-profile-title">Sửa hồ sơ</h1>

    <?php if ($error !== ''): ?>
        <p class="flora-account-editor-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="/flora/index.php?route=profile" class="flora-account-editor-form">
        <input type="hidden" name="csrf_token" value="<?= e(Csrf::token()) ?>">
        <div class="flora-account-editor-pair">
            <div class="flora-account-editor-field">
                <label for="flora-profile-name">Họ và tên</label>
                <input id="flora-profile-name" name="full_name" value="<?= e($profile['full_name']) ?>"
                    maxlength="100" required autocomplete="name">
            </div>
            <div class="flora-account-editor-field">
                <label for="flora-profile-phone">Số điện thoại</label>
                <input id="flora-profile-phone" type="tel" name="phone" value="<?= e($profile['phone'] ?? '') ?>"
                    maxlength="10" pattern="0[0-9]{9}" autocomplete="tel" placeholder="Ví dụ: 0912345678">
            </div>
        </div>
        <div class="flora-account-editor-field">
            <label for="flora-profile-email">Email đăng nhập</label>
            <input id="flora-profile-email" type="email" value="<?= e($profile['email']) ?>"
                readonly aria-describedby="flora-profile-email-note">
            <small id="flora-profile-email-note">Email đăng nhập được giữ cố định.</small>
        </div>
        <div class="flora-account-editor-field">
            <label for="flora-profile-address">Địa chỉ mặc định</label>
            <textarea id="flora-profile-address" name="address" maxlength="500" rows="3"
                autocomplete="street-address"><?= e($profile['address'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="flora-account-editor-save">Lưu thay đổi</button>
    </form>
</section>

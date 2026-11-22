<?php
$passwordFields = [
    'current_password' => 'Mật khẩu hiện tại',
    'new_password' => 'Mật khẩu mới',
    'password_confirmation' => 'Nhập lại mật khẩu mới',
];
?>
<section class="flora-account-editor" aria-labelledby="flora-password-title">
    <a class="flora-account-editor-back" href="/flora/index.php?route=login">← Về tài khoản</a>
    <h1 id="flora-password-title">Đổi mật khẩu</h1>

    <?php if ($error !== ''): ?>
        <p class="flora-account-editor-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="/flora/index.php?route=change_password" class="flora-account-editor-form">
        <input type="hidden" name="csrf_token" value="<?= e(Csrf::token()) ?>">
        <?php foreach ($passwordFields as $field => $label): ?>
            <?php
            $inputId = 'flora-password-' . $field;
            $isCurrent = $field === 'current_password';
            ?>
            <div class="flora-account-editor-field">
                <label for="<?= e($inputId) ?>"><?= e($label) ?></label>
                <div class="flora-account-password-control">
                    <input id="<?= e($inputId) ?>" type="password" name="<?= e($field) ?>" required
                        autocomplete="<?= $isCurrent ? 'current-password' : 'new-password' ?>"
                        maxlength="<?= $isCurrent ? 1024 : 72 ?>"
                        <?= $field === 'new_password' ? 'minlength="8" aria-describedby="flora-password-rule" data-new-password' : '' ?>
                        <?= $field === 'password_confirmation' ? 'data-password-confirm' : '' ?>>
                    <button type="button" class="flora-account-password-toggle" data-account-password-toggle
                        aria-controls="<?= e($inputId) ?>" aria-pressed="false"
                        aria-label="<?= e('Hiện hoặc ẩn ' . lcfirst($label)) ?>" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"></path>
                            <circle cx="12" cy="12" r="2.5"></circle>
                            <path class="flora-account-password-slash" d="M4 4l16 16"></path>
                        </svg>
                    </button>
                </div>
                <?php if ($field === 'new_password'): ?>
                    <?php require APP_ROOT . '/app/views/partials/password_requirements.php'; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <small>Sau khi đổi mật khẩu, bạn cần đăng nhập lại.</small>
        <button type="submit" class="flora-account-editor-save">Đổi mật khẩu</button>
    </form>
</section>

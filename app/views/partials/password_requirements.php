<div id="flora-password-rule" class="flora-password-rules" data-password-rules>
    <p>Mật khẩu cần đáp ứng tất cả các yêu cầu sau</p>
    <ul>
        <li data-password-rule="length"><span aria-hidden="true">○</span> Ít nhất 8 ký tự</li>
        <li data-password-rule="letter"><span aria-hidden="true">○</span> Có ít nhất một chữ cái</li>
        <li data-password-rule="number"><span aria-hidden="true">○</span> Có ít nhất một chữ số (0–9)</li>
        <li data-password-rule="special"><span aria-hidden="true">○</span> Có ít nhất một ký tự đặc biệt (ví dụ !, @ hoặc #)</li>
    </ul>
    <p class="flora-password-status" data-password-status aria-live="polite"></p>
</div>
<script src="assets/js/password-requirements.js?v=<?= (int) filemtime(APP_ROOT . '/assets/js/password-requirements.js') ?>" defer></script>

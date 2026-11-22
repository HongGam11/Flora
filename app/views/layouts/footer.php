    </main>

    <footer class="flora-site-footer">
        <div class="flora-footer-grid">
            <div class="flora-footer-brand-block">
                <a class="flora-footer-brand" href="index.php?route=home">FLORA</a>
                <p>Thời trang nữ tinh giản, dễ phối và phù hợp cho phong cách mỗi ngày.</p>
            </div>

            <nav class="flora-footer-column" aria-label="Khám phá Flora">
                <h2>Khám phá</h2>
                <a href="index.php?route=products">Tất cả sản phẩm</a>
                <a href="<?= flora_e(flora_catalog_group_url('sale')) ?>">Sale</a>
                <a href="index.php?route=login">Tài khoản</a>
            </nav>

            <div class="flora-footer-column">
                <h2>Quản trị cửa hàng</h2>
                <a class="flora-footer-admin" href="index.php?route=admin_dashboard">
                    Mở trang Admin <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>
        <div class="flora-footer-bottom">
            © <?= date('Y') ?> Flora cửa hàng thời trang.
        </div>
    </footer>

    <script src="assets/js/common.js?v=<?= (int) filemtime(APP_ROOT . '/assets/js/common.js') ?>" defer></script>
    <script src="assets/js/storefront.js?v=<?= (int) filemtime(APP_ROOT . '/assets/js/storefront.js') ?>" defer></script>

    <?php if ((Auth::user()['role'] ?? '') !== 'admin'): ?>
    <link rel="stylesheet" href="assets/css/chatbot.css?v=<?= (int) filemtime(APP_ROOT . '/assets/css/chatbot.css') ?>">
    <div class="flora-chat" id="flora-chat">
        <section class="flora-chat-panel" id="flora-chat-panel" aria-labelledby="flora-chat-title" hidden>
            <div class="flora-chat-header">
                <div><h2 id="flora-chat-title">Flora hỗ trợ bạn</h2><p>Trả lời tự động · Câu hỏi thường gặp</p></div>
                <button type="button" class="flora-chat-close" data-chat-close aria-label="Đóng khung hỗ trợ">×</button>
            </div>
            <div class="flora-chat-messages" data-chat-messages role="log" aria-label="Nội dung trò chuyện" aria-live="polite" aria-relevant="additions"></div>
            <div class="flora-chat-suggestions" data-chat-suggestions aria-label="Câu hỏi thường gặp"></div>
            <form class="flora-chat-form" data-chat-form>
                <label class="flora-chat-sr" for="flora-chat-input">Nhập câu hỏi cho Flora</label>
                <input id="flora-chat-input" name="question" maxlength="300" placeholder="Nhập câu hỏi của bạn…" autocomplete="off" required>
                <button type="submit" aria-label="Gửi câu hỏi">Gửi</button>
            </form>
        </section>
        <button type="button" class="flora-chat-launch" data-chat-launch aria-label="Mở hỗ trợ Flora" aria-expanded="false" aria-controls="flora-chat-panel">
            <span class="flora-chat-icon-slot" aria-hidden="true">
                <span class="flora-chat-bubble" data-chat-icon-fallback></span>
                <img data-chat-icon src="assets/images/chatbot-icon.png" alt="" hidden>
            </span>
            <span class="flora-chat-dots" aria-hidden="true"><i></i><i></i><i></i></span>
        </button>
    </div>
    <script src="assets/js/chatbot.js?v=<?= (int) filemtime(APP_ROOT . '/assets/js/chatbot.js') ?>" defer></script>
    <?php endif; ?>
</body>
</html>

<?php
/** @var bool $isEdit */
/** @var array $formData */
/** @var array $errors */
/** @var string $csrfToken */
?>
<section class="admin-management admin-coupon-form-page">
    <header class="admin-page-head">
        <div>
            <p class="admin-page-eyebrow">ƯU ĐÃI &amp; CHĂM SÓC KHÁCH HÀNG</p>
            <h1><?= $isEdit ? 'Chỉnh sửa mã giảm giá' : 'Tạo mã giảm giá' ?></h1>
            <p>Thiết lập mức ưu đãi, thời hạn và giới hạn sử dụng cho khách hàng.</p>
        </div>
        <a class="admin-primary-action is-light" href="index.php?route=admin_coupons">← Danh sách mã</a>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="admin-inline-error" role="alert">
            <strong>Vui lòng kiểm tra lại thông tin:</strong>
            <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" action="index.php?route=<?= $isEdit ? 'admin_coupons_update' : 'admin_coupons_store' ?>" class="admin-management-panel admin-coupon-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $formData['id'] ?>"><?php endif; ?>

        <div class="admin-form-section">
            <h2>Thông tin chương trình</h2>
            <div class="admin-form-grid">
                <label class="admin-form-field">
                    <span class="admin-coupon-field-label">Mã giảm giá <abbr class="admin-coupon-required" title="Bắt buộc" aria-label="Bắt buộc">*</abbr></span>
                    <input type="text" name="code" value="<?= e($formData['code']) ?>" maxlength="50" required placeholder="VD: FLORA10, GIAM30K" autocomplete="off">
                    <small>Chỉ dùng chữ in hoa không dấu, số, gạch ngang hoặc gạch dưới.</small>
                </label>
                <label class="admin-form-field">
                    <span class="admin-coupon-field-label">Mô tả</span>
                    <input type="text" name="description" value="<?= e($formData['description']) ?>" maxlength="255" placeholder="Ví dụ: Ưu đãi cho khách hàng mới">
                    <small>Mô tả sẽ giúp quản trị viên nhận biết mục đích của mã.</small>
                </label>
            </div>
        </div>

        <div class="admin-form-section">
            <h2>Mức ưu đãi &amp; điều kiện đơn hàng</h2>
            <div class="admin-form-grid">
                <label class="admin-form-field">
                    <span class="admin-coupon-field-label">Loại giảm giá <abbr class="admin-coupon-required" title="Bắt buộc" aria-label="Bắt buộc">*</abbr></span>
                    <select name="discount_type" id="js-discount-type">
                        <option value="percent" <?= $formData['discount_type'] === 'percent' ? 'selected' : '' ?>>Theo phần trăm (%)</option>
                        <option value="fixed" <?= $formData['discount_type'] === 'fixed' ? 'selected' : '' ?>>Số tiền cố định (VNĐ)</option>
                    </select>
                </label>
                <label class="admin-form-field">
                    <span class="admin-coupon-field-label">Giá trị giảm <abbr class="admin-coupon-required" title="Bắt buộc" aria-label="Bắt buộc">*</abbr></span>
                    <input type="number" name="discount_value" value="<?= e($formData['discount_value']) ?>" step="any" min="0.01" required>
                    <small>Phần trăm tối đa 100%; giảm tiền cố định tính theo đồng.</small>
                </label>
                <label class="admin-form-field" id="js-max-discount-wrap">
                    <span class="admin-coupon-field-label">Mức giảm tối đa (VNĐ) <abbr class="admin-coupon-required" title="Bắt buộc" aria-label="Bắt buộc">*</abbr></span>
                    <input type="number" name="max_discount_amount" id="js-max-discount-input" value="<?= e($formData['max_discount_amount']) ?>" min="1" step="1">
                    <small>Bắt buộc với mã giảm theo phần trăm.</small>
                </label>
                <label class="admin-form-field">
                    <span class="admin-coupon-field-label">Đơn hàng tối thiểu (VNĐ) <abbr class="admin-coupon-required" title="Bắt buộc" aria-label="Bắt buộc">*</abbr></span>
                    <input type="number" name="min_order_amount" value="<?= e($formData['min_order_amount']) ?>" min="0" step="1" required>
                    <small>Đặt 0 nếu không yêu cầu giá trị đơn tối thiểu.</small>
                </label>
            </div>
        </div>

        <div class="admin-form-section">
            <h2>Thời hạn &amp; lượt sử dụng</h2>
            <p class="admin-coupon-section-hint">Thời gian áp dụng tính theo giờ Việt Nam.</p>
            <div class="admin-form-grid">
                <label class="admin-form-field">
                    <span class="admin-coupon-field-label">Bắt đầu áp dụng <abbr class="admin-coupon-required" title="Bắt buộc" aria-label="Bắt buộc">*</abbr></span>
                    <input type="datetime-local" name="start_at" value="<?= e($formData['start_at_vn']) ?>" required>
                </label>
                <label class="admin-form-field">
                    <span class="admin-coupon-field-label">Kết thúc áp dụng <abbr class="admin-coupon-required" title="Bắt buộc" aria-label="Bắt buộc">*</abbr></span>
                    <input type="datetime-local" name="end_at" value="<?= e($formData['end_at_vn']) ?>" required>
                </label>
                <label class="admin-form-field">
                    <span class="admin-coupon-field-label">Tổng lượt sử dụng</span>
                    <input type="number" name="usage_limit" value="<?= e($formData['usage_limit']) ?>" min="1" step="1" placeholder="Để trống nếu không giới hạn">
                </label>
                <label class="admin-form-field">
                    <span class="admin-coupon-field-label">Lượt tối đa mỗi khách</span>
                    <input type="number" name="per_user_limit" value="<?= e($formData['per_user_limit']) ?>" min="1" step="1" placeholder="Để trống nếu không giới hạn">
                </label>
            </div>
        </div>

        <div class="admin-form-section">
            <h2>Trạng thái</h2>
            <label class="admin-form-field admin-form-status">
                <span class="admin-coupon-field-label">Trạng thái hiển thị</span>
                <select name="status">
                    <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Bật mã giảm giá</option>
                    <option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
                </select>
                <small>Mã chỉ sử dụng được khi đang bật và trong thời gian hiệu lực.</small>
            </label>
        </div>

        <div class="admin-form-actions">
            <a class="admin-primary-action is-light" href="index.php?route=admin_coupons">Hủy</a>
            <button type="submit" class="admin-primary-action"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo mã giảm giá' ?></button>
        </div>
    </form>
</section>

<script>
"use strict";
(function () {
    const typeSelect = document.getElementById("js-discount-type");
    const maxWrap = document.getElementById("js-max-discount-wrap");
    const maxInput = document.getElementById("js-max-discount-input");
    if (!typeSelect || !maxWrap || !maxInput) return;

    function syncMaxDiscountField() {
        const isPercent = typeSelect.value === "percent";
        maxWrap.classList.toggle("is-disabled", !isPercent);
        maxInput.disabled = !isPercent;
        maxInput.required = isPercent;
        if (!isPercent) maxInput.value = "";
    }

    typeSelect.addEventListener("change", syncMaxDiscountField);
    syncMaxDiscountField();
})();
</script>

"use strict";

document.querySelectorAll("[data-password-rules]").forEach((container) => {
    const form = container.closest("form");
    const input = form.querySelector("[data-new-password]");
    const confirmation = form.querySelector("[data-password-confirm]");
    const status = container.querySelector("[data-password-status]");
    const encoder = new TextEncoder();
    const rules = [
        ["length", "ít nhất 8 ký tự", (value) => Array.from(value).length >= 8],
        ["letter", "một chữ cái", (value) => /\p{L}/u.test(value)],
        ["number", "một chữ số (0–9)", (value) => /[0-9]/.test(value)],
        ["special", "một ký tự đặc biệt", (value) => /[\p{P}\p{S}]/u.test(value)],
    ].map(([key, label, check]) => ({
        label, check, row: container.querySelector('[data-password-rule="' + key + '"]'),
    }));

    function update() {
        const value = input.value;
        const missing = [];

        rules.forEach(({ label, check, row }) => {
            const passed = check(value);
            row.classList.toggle("is-met", passed);
            row.firstElementChild.textContent = passed ? "✓" : "○";
            if (!passed) missing.push(label);
        });

        let message = "";
        if (value === "") {
            message = "Vui lòng nhập mật khẩu.";
        } else if (encoder.encode(value).length > 72) {
            message = "Mật khẩu vượt quá 72 byte. Hãy rút ngắn mật khẩu.";
        } else if (missing.length > 0) {
            message = "Cần có " + missing.join(", ") + ".";
        }

        input.setCustomValidity(message);
        const summary = value === "" ? "" : (message || "Mật khẩu đã đáp ứng đủ yêu cầu.");
        if (status.textContent !== summary) status.textContent = summary;
        confirmation.setCustomValidity(confirmation.value === ""
            ? "Vui lòng nhập lại mật khẩu."
            : (confirmation.value === value ? "" : "Mật khẩu nhập lại chưa khớp."));
    }

    form.addEventListener("input", update);
    form.addEventListener("change", update);
    form.addEventListener("invalid", update, true);
    window.addEventListener("pageshow", update);
    update();
});

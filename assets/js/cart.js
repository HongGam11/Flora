"use strict";

document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".js-cart-qty-form").forEach(function (form) {
        const input = form.querySelector(".js-qty-input");
        const decBtn = form.querySelector(".js-qty-dec");
        const incBtn = form.querySelector(".js-qty-inc");
        if (!input) return;

        const minVal = parseInt(input.getAttribute("min") || "1", 10);
        const maxVal = parseInt(input.getAttribute("max") || "9999", 10);

        if (decBtn) {
            decBtn.addEventListener("click", function () {
                const current = parseInt(input.value || "1", 10);
                if (current > minVal) {
                    input.value = String(current - 1);
                    form.submit();
                }
            });
        }

        if (incBtn) {
            incBtn.addEventListener("click", function () {
                const current = parseInt(input.value || "1", 10);
                if (current < maxVal) {
                    input.value = String(current + 1);
                    form.submit();
                } else {
                    alert("Số lượng đã đạt mức tồn kho tối đa (" + maxVal + ").");
                }
            });
        }
    });

    document.querySelectorAll(".js-cart-remove-form").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm("Bạn có chắc muốn xóa sản phẩm này khỏi giỏ hàng?")) {
                event.preventDefault();
                return;
            }
            const item = form.closest(".flora-cart-item");
            if (item && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
                item.classList.add("is-removing");
                event.preventDefault();
                window.setTimeout(function () {
                    form.submit();
                }, 220);
            }
        });
    });

    document.querySelectorAll(".js-coupon-input").forEach(function (input) {
        input.addEventListener("input", function () {
            input.value = input.value.toUpperCase().trimStart();
        });
    });
});
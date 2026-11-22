"use strict";

document.addEventListener("DOMContentLoaded", function () {
    document.body.classList.add("flora-motion-ready");
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    document.querySelectorAll("[data-account-password-toggle]").forEach(function (button) {
        const input = document.getElementById(button.getAttribute("aria-controls"));
        if (!input) return;

        button.hidden = false;
        button.addEventListener("click", function () {
            const showPassword = input.type === "password";
            input.type = showPassword ? "text" : "password";
            button.setAttribute("aria-pressed", String(showPassword));
        });
    });

    const dropdowns = Array.from(document.querySelectorAll(".flora-nav-dropdown"));
    const supportsHover = window.matchMedia("(hover: hover) and (pointer: fine)").matches;

    function setDropdownOpen(dropdown, isOpen) {
        const toggle = dropdown.querySelector(".flora-nav-toggle");
        dropdown.classList.toggle("is-open", isOpen);
        if (toggle) toggle.setAttribute("aria-expanded", String(isOpen));
    }

    dropdowns.forEach(function (dropdown) {
        const toggle = dropdown.querySelector(".flora-nav-toggle");

        if (supportsHover) {
            dropdown.addEventListener("pointerenter", function () {
                setDropdownOpen(dropdown, true);
            });
            dropdown.addEventListener("pointerleave", function () {
                if (!dropdown.matches(":focus-within")) setDropdownOpen(dropdown, false);
            });
        }

        dropdown.addEventListener("focusin", function () {
            setDropdownOpen(dropdown, true);
        });
        dropdown.addEventListener("focusout", function () {
            window.setTimeout(function () {
                if (!dropdown.matches(":focus-within") && !dropdown.matches(":hover")) {
                    setDropdownOpen(dropdown, false);
                }
            }, 0);
        });

        if (toggle) {
            toggle.addEventListener("click", function () {
                setDropdownOpen(
                    dropdown,
                    supportsHover || !dropdown.classList.contains("is-open")
                );
            });
        }
    });

    document.addEventListener("pointerdown", function (event) {
        dropdowns.forEach(function (dropdown) {
            if (
                !dropdown.contains(event.target) &&
                (dropdown.classList.contains("is-open") || dropdown.contains(document.activeElement))
            ) {
                if (dropdown.contains(document.activeElement)) {
                    document.activeElement.blur();
                }
                setDropdownOpen(dropdown, false);
            }
        });
    });

    if (!reduceMotion && "IntersectionObserver" in window) {
        const targets = document.querySelectorAll(
            ".flora-reveal, .reveal-on-scroll, .flora-site-footer, " +
            "main > section:not(.hero), main > article, " +
            ".admin-content > .admin-card, .admin-page-footer"
        );
        if (targets.length) {
            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("is-visible");
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });

            targets.forEach(function (target) {
                target.classList.add("reveal-pending");
                observer.observe(target);
            });
        }
    }

    const successMessage = document.querySelector(".flora-alert--success");
    const cartCount = document.getElementById("cart-count");
    if (successMessage && cartCount && successMessage.textContent.toLowerCase().includes("giỏ hàng")) {
        cartCount.classList.add("is-updated");
    }

    const storeHeader = document.querySelector(".flora-store-header");
    if (storeHeader) {
        let headerTick = 0;
        function syncHeader() {
            headerTick = 0;
            storeHeader.classList.toggle("is-scrolled", window.scrollY > 12);
        }
        window.addEventListener("scroll", function () {
            if (!headerTick) headerTick = window.requestAnimationFrame(syncHeader);
        }, { passive: true });
        syncHeader();
    }

    const backToTop = document.createElement("button");
    backToTop.type = "button";
    backToTop.className = "flora-back-to-top";
    backToTop.setAttribute("aria-label", "Lên đầu trang");
    backToTop.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    document.body.appendChild(backToTop);

    let topTick = 0;
    function syncBackToTop() {
        topTick = 0;
        backToTop.classList.toggle("is-visible", window.scrollY > 520);
    }
    window.addEventListener("scroll", function () {
        if (!topTick) topTick = window.requestAnimationFrame(syncBackToTop);
    }, { passive: true });
    backToTop.addEventListener("click", function () {
        window.scrollTo({ top: 0, behavior: reduceMotion ? "auto" : "smooth" });
    });
    syncBackToTop();

    document.querySelectorAll("dialog").forEach(function (dialog) {
        dialog.addEventListener("close", function () {
            if (dialog.open) return;
            dialog.style.animation = "none";
        });
    });

    document.querySelectorAll("img").forEach(function (image) {
        if (image.complete) return;
        const parent = image.closest(".ph, .hero-image, .flora-cart-photo, .flora-checkout-image");
        if (parent) parent.classList.add("flora-skeleton");
        image.addEventListener("load", function () {
            if (parent) parent.classList.remove("flora-skeleton");
        }, { once: true });
        image.addEventListener("error", function () {
            if (parent) parent.classList.remove("flora-skeleton");
        }, { once: true });
    });
});

"use strict";

// Chọn một lý do hủy đơn; chỉ yêu cầu nội dung khi chọn lý do khác.
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-cancel-order]").forEach(function (form) {
        const addressGroup = form.querySelector("[data-cancel-address]");
        const confirmButton = form.querySelector("[data-confirm-cancel]");
        const radios = form.querySelectorAll('input[name="cancel_reason"]');
        const otherGroup = form.querySelector("[data-cancel-other]");
        const otherInput = form.querySelector('[name="cancel_reason_other"]');
        if (!otherGroup || !otherInput) return;
        function updateReason() {
            const selected = form.querySelector('input[name="cancel_reason"]:checked');
            const isOther = selected && selected.value === "other";
            if (addressGroup) addressGroup.hidden = !(selected && selected.value === "address");
            if (confirmButton) confirmButton.disabled = !selected;
            otherGroup.hidden = !isOther;
            otherInput.disabled = !isOther;
            otherInput.required = Boolean(isOther);
            otherInput.setCustomValidity("");
        }
        radios.forEach(function (radio) { radio.addEventListener("change", updateReason); });
        otherInput.addEventListener("input", function () { otherInput.setCustomValidity(""); });
        form.addEventListener("submit", function (event) {
            const selected = form.querySelector('input[name="cancel_reason"]:checked');
            if (selected && selected.value === "other" && !otherInput.value.trim()) {
                event.preventDefault();
                otherInput.setCustomValidity("Vui lòng nhập lý do hủy đơn.");
                otherInput.reportValidity();
            }
        });
        window.addEventListener("pageshow", updateReason);
        updateReason();
    });
});

document.addEventListener("DOMContentLoaded", function () {
    const cancel = document.getElementById("flora-cancel-dialog");
    const recipient = document.getElementById("flora-recipient-dialog");
    function openDialog(dialog) {
        if (!dialog) return;
        if (cancel && cancel.open && cancel !== dialog) cancel.close();
        if (recipient && recipient.open && recipient !== dialog) recipient.close();
        if (!dialog.open) dialog.showModal();
    }
    document.querySelectorAll("[data-open-cancel]").forEach(function (button) {
        button.addEventListener("click", function () { openDialog(cancel); });
    });
    document.querySelectorAll("[data-open-recipient]").forEach(function (button) {
        button.addEventListener("click", function () { openDialog(recipient); });
    });
    [cancel, recipient].forEach(function (dialog) {
        if (!dialog) return;
        dialog.querySelectorAll("[data-close-dialog]").forEach(function (button) {
            button.addEventListener("click", function () { dialog.close(); });
        });
        dialog.addEventListener("click", function (event) { if (event.target === dialog) {
            const rect=dialog.getBoundingClientRect();
            if (event.clientX<rect.left || event.clientX>rect.right || event.clientY<rect.top || event.clientY>rect.bottom) dialog.close();
        }});
    });
    if (recipient && recipient.dataset.autoOpen === "true") openDialog(recipient);
    else if (cancel && cancel.dataset.autoOpen === "true") openDialog(cancel);
});

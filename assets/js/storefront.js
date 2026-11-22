"use strict";

document.addEventListener("DOMContentLoaded", function () {
    const fallbackImage = "assets/images/no-image.svg";
    document.querySelectorAll(".ph img, .hero-image img, .flora-thumbnail img").forEach(function (image) {
        function useFallback() {
            if (image.dataset.fallbackApplied) return;
            image.dataset.fallbackApplied = "1";
            image.src = fallbackImage;
        }
        image.addEventListener("error", useFallback);
        if (image.complete && image.naturalWidth === 0) useFallback();
    });

    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    const floraMenus = Array.from(document.querySelectorAll(".flora-header-menu"));
    document.addEventListener("click", (event) => {
        for (const menu of floraMenus) {
            if (!menu.contains(event.target)) {
                menu.open = false;
            }
        }
    });
    document.addEventListener("keydown", (event) => {
        if (event.key !== "Escape") return;
        for (const menu of floraMenus) {
            if (menu.open && menu.contains(document.activeElement)) {
                menu.open = false;
                menu.querySelector("summary").focus();
            }
        }
    });

    const homeNav = document.querySelector("[data-nav-home][aria-current]");
    if (homeNav) {
        const aboutNav = document.querySelector("[data-nav-about]");
        function syncHomeNav() {
            if (window.location.hash === "#gioi-thieu") {
                homeNav.removeAttribute("aria-current");
                aboutNav.setAttribute("aria-current", "location");
            } else {
                aboutNav.removeAttribute("aria-current");
                homeNav.setAttribute("aria-current", "page");
            }
        }
        window.addEventListener("hashchange", syncHomeNav);
        syncHomeNav();
    }

    const searchDialog = document.getElementById("flora-product-search");
    if (searchDialog && typeof searchDialog.showModal === "function") {
        const searchTrigger = document.querySelector("[data-open-product-search]");
        const searchForm = searchDialog.querySelector(".flora-search-form");
        const searchInput = searchForm.elements.q;
        const clearSearch = searchDialog.querySelector("[data-clear-product-search]");
        const searchStatus = searchDialog.querySelector(".flora-search-status");
        const searchResults = searchDialog.querySelector(".flora-search-results");
        const searchMore = searchDialog.querySelector(".flora-search-more");
        let searchTimer;
        let searchRequest;

        function addSearchResult(product) {
            const row = document.createElement("li");
            const link = document.createElement("a");
            link.href = "index.php?route=product-detail&id=" + encodeURIComponent(product.id);

            const image = document.createElement("img");
            image.src = fallbackImage;
            try {
                const source = new URL(product.image, document.baseURI);
                if (["http:", "https:"].includes(source.protocol)) image.src = source.href;
            } catch {
                // Giữ ảnh mặc định nếu đường dẫn ảnh đã lưu không hợp lệ.
            }
            image.alt = "";
            image.addEventListener("error", () => { image.src = fallbackImage; }, { once: true });

            const details = document.createElement("div");
            const name = document.createElement("span");
            name.textContent = product.name;
            const price = document.createElement("strong");
            price.textContent = product.price;
            details.append(name, price);
            link.append(image, details);
            row.append(link);
            searchResults.append(row);
        }

        function cancelSearch() {
            window.clearTimeout(searchTimer);
            searchRequest?.abort();
        }

        function queueSearch() {
            cancelSearch();
            const term = searchInput.value.trim();
            clearSearch.hidden = searchInput.value === "";
            searchResults.replaceChildren();
            searchMore.hidden = true;
            searchStatus.textContent = term ? "Đang tìm sản phẩm…" : "";
            if (!term) return;

            searchTimer = window.setTimeout(async () => {
                const request = new AbortController();
                searchRequest = request;
                const url = new URL(searchForm.action);
                url.hash = "";
                url.search = new URLSearchParams({ route: "product-search", q: term });

                try {
                    const response = await fetch(url, { signal: request.signal });
                    if (!response.ok) throw new Error();
                    const products = await response.json();
                    if (request.signal.aborted) return;

                    products.forEach(addSearchResult);
                    searchStatus.textContent = products.length ? "" : "Không tìm thấy sản phẩm phù hợp.";
                    searchMore.hidden = products.length === 0;
                } catch {
                    if (request.signal.aborted) return;
                    searchStatus.textContent = "Chưa tải được gợi ý. Bạn vẫn có thể xem trang kết quả.";
                    searchMore.hidden = false;
                }
            }, 260);
        }

        searchTrigger.addEventListener("click", (event) => {
            event.preventDefault();
            searchDialog.showModal();
            queueSearch();
        });
        searchDialog.querySelector("[data-close-product-search]").addEventListener("click", () => searchDialog.close());
        searchDialog.addEventListener("click", (event) => {
            if (event.target === searchDialog) searchDialog.close();
        });
        searchDialog.addEventListener("close", () => {
            cancelSearch();
            searchTrigger.focus();
        });
        searchInput.addEventListener("compositionstart", cancelSearch);
        searchInput.addEventListener("input", (event) => {
            if (!event.isComposing) queueSearch();
        });
        searchInput.addEventListener("compositionend", queueSearch);
        clearSearch.addEventListener("click", () => {
            searchInput.value = "";
            queueSearch();
            searchInput.focus();
        });
    }

    const floraBanner = document.querySelector("[data-flora-banner]");
    if (floraBanner) {
        const frames = Array.from(floraBanner.querySelectorAll("[data-banner-frame]"));
        const controls = floraBanner.querySelector("[data-banner-controls]");
        const stage = floraBanner.querySelector(".flora-banner-stage");
        let current = Math.max(0, frames.findIndex((frame) => !frame.hidden));
        let timer;
        let transitionTimer;

        function showBanner(index) {
            const next = (index + frames.length) % frames.length;
            if (next === current || !frames[next]) return;

            window.clearTimeout(transitionTimer);
            const oldFrame = frames[current];
            const nextFrame = frames[next];
            const direction = next > current || (current === frames.length - 1 && next === 0) ? "next" : "prev";

            frames.forEach((frame) => {
                frame.classList.remove("is-active", "is-leaving", "is-entering-prev", "is-entering-next");
            });
            oldFrame.classList.add("is-leaving");
            nextFrame.hidden = false;
            nextFrame.classList.add(direction === "next" ? "is-entering-next" : "is-entering-prev");
            void nextFrame.offsetWidth;
            nextFrame.classList.remove("is-entering-next", "is-entering-prev");
            nextFrame.classList.add("is-active");

            current = next;
            controls.querySelectorAll("[data-banner-slide]").forEach((dot, dotIndex) => {
                if (dotIndex === current) dot.setAttribute("aria-current", "true");
                else dot.removeAttribute("aria-current");
            });

            transitionTimer = window.setTimeout(() => {
                frames.forEach((frame, frameIndex) => {
                    if (frameIndex !== current) {
                        frame.hidden = true;
                        frame.classList.remove("is-leaving", "is-entering-prev", "is-entering-next");
                    }
                });
                oldFrame.classList.remove("is-leaving");
            }, reduceMotion ? 20 : 620);
        }

        frames.forEach((frame, frameIndex) => {
            frame.classList.toggle("is-active", frameIndex === current);
            if (frameIndex !== current) frame.hidden = true;
        });

        function scheduleBanner() {
            window.clearTimeout(timer);
            const hasFocus = Boolean(controls.querySelector(":focus-visible"));
            stage.setAttribute("aria-live", hasFocus || reduceMotion ? "polite" : "off");
            if (!reduceMotion && !document.hidden && !hasFocus && !pausedByHover) {
                timer = window.setTimeout(() => {
                    showBanner(current + 1);
                    scheduleBanner();
                }, 5000);
            }
        }

        for (const button of controls.querySelectorAll("[data-banner-step]")) {
            button.addEventListener("click", () => {
                showBanner(current + Number(button.dataset.bannerStep));
                scheduleBanner();
            });
        }
        controls.querySelectorAll("[data-banner-slide]").forEach((dot) => {
            dot.addEventListener("click", () => {
                showBanner(Number(dot.dataset.bannerSlide));
                scheduleBanner();
            });
        });

        let pausedByHover = false;
        floraBanner.addEventListener("pointerenter", () => {
            pausedByHover = true;
            window.clearTimeout(timer);
        });
        floraBanner.addEventListener("pointerleave", () => {
            pausedByHover = false;
            scheduleBanner();
        });

        let touchStartX = 0;
        stage.addEventListener("touchstart", (event) => {
            touchStartX = event.changedTouches[0]?.clientX ?? 0;
        }, { passive: true });
        stage.addEventListener("touchend", (event) => {
            const touchEndX = event.changedTouches[0]?.clientX ?? touchStartX;
            const distance = touchEndX - touchStartX;
            if (Math.abs(distance) < 45) return;
            showBanner(current + (distance < 0 ? 1 : -1));
            scheduleBanner();
        }, { passive: true });

        frames.forEach((frame) => {
            const image = frame.querySelector("img");
            if (image && !image.complete) {
                image.loading = "eager";
            } else if (image) {
                image.decoding = "async";
            }
        });

        controls.addEventListener("focusin", scheduleBanner);
        controls.addEventListener("focusout", () => window.queueMicrotask(scheduleBanner));
        document.addEventListener("visibilitychange", scheduleBanner);
        controls.hidden = false;
        scheduleBanner();
    }

    const supportsHover = window.matchMedia("(hover: hover) and (pointer: fine)").matches;
    if (!reduceMotion && supportsHover) {
        document.querySelectorAll(".grid > .product-card:not(.flora-quick-card)").forEach(function (card) {
            let frame = 0;
            let bounds = null;
            card.addEventListener("pointerenter", function () {
                bounds = card.getBoundingClientRect();
            });

            card.addEventListener("pointermove", function (event) {
                if (!bounds || !bounds.width || !bounds.height) return;
                const x = Math.max(0, Math.min(1, (event.clientX - bounds.left) / bounds.width));
                const y = Math.max(0, Math.min(1, (event.clientY - bounds.top) / bounds.height));

                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(function () {
                    card.style.setProperty("--tilt-x", ((0.5 - y) * 8).toFixed(2) + "deg");
                    card.style.setProperty("--tilt-y", ((x - 0.5) * 10).toFixed(2) + "deg");
                    card.style.setProperty("--glare-x", (x * 100).toFixed(2) + "%");
                    card.style.setProperty("--glare-y", (y * 100).toFixed(2) + "%");
                });
            });

            card.addEventListener("pointerleave", function () {
                cancelAnimationFrame(frame);
                bounds = null;
                card.style.removeProperty("--tilt-x");
                card.style.removeProperty("--tilt-y");
                card.style.removeProperty("--glare-x");
                card.style.removeProperty("--glare-y");
            });
        });
    }

    const detailImage = document.getElementById("detail-image");
    const gallery = detailImage?.closest(".flora-gallery");
    const thumbnails = gallery?.querySelector(".flora-thumbnails");
    const galleryButtons = Array.from(thumbnails?.querySelectorAll("[data-gallery-src]") ?? []);
    const galleryArrows = gallery?.querySelectorAll("[data-gallery-scroll]") ?? [];

    function setDetailImage(source) {
        if (!detailImage || !source) return;
        const nextSource = new URL(source, window.location.href).href;
        if (detailImage.src !== nextSource) {
            delete detailImage.dataset.fallbackApplied;
            detailImage.src = nextSource;
        }
        for (const thumbnail of galleryButtons) {
            const selected = new URL(thumbnail.dataset.gallerySrc, window.location.href).href === nextSource;
            thumbnail.setAttribute("aria-pressed", String(selected));
            if (selected && thumbnails.clientWidth) {
                const thumbBounds = thumbnail.getBoundingClientRect();
                const stripBounds = thumbnails.getBoundingClientRect();
                const offset = Math.min(0, thumbBounds.left - stripBounds.left)
                    + Math.max(0, thumbBounds.right - stripBounds.right);
                if (offset) thumbnails.scrollBy({ left: offset });
            }
        }
    }

    for (const thumbnail of galleryButtons) {
        thumbnail.addEventListener("click", () => setDetailImage(thumbnail.dataset.gallerySrc));
    }

    if (thumbnails) {
        function syncGalleryArrows() {
            const maxScroll = thumbnails.scrollWidth - thumbnails.clientWidth;
            for (const arrow of galleryArrows) {
                arrow.hidden = maxScroll <= 1;
                arrow.disabled = arrow.dataset.galleryScroll === "-1"
                    ? thumbnails.scrollLeft <= 1 : thumbnails.scrollLeft >= maxScroll - 1;
            }
        }
        for (const arrow of galleryArrows) {
            arrow.addEventListener("click", () => {
                thumbnails.scrollBy({
                    left: Number(arrow.dataset.galleryScroll) * thumbnails.clientWidth,
                    behavior: reduceMotion ? "auto" : "smooth"
                });
            });
        }
        thumbnails.addEventListener("scroll", syncGalleryArrows, { passive: true });
        window.addEventListener("resize", syncGalleryArrows);
        syncGalleryArrows();
    }

    const quickDialog = document.querySelector("[data-quick-dialog]");
    if (quickDialog && typeof quickDialog.showModal === "function") {
        const quickForm = quickDialog.querySelector("form");
        const variant = quickForm.elements.variant_id;
        const quantity = quickForm.elements.quantity;
        const submit = quickForm.querySelector("[type=submit]");
        const placeholder = variant.options[0];

        document.querySelectorAll("[data-quick-action]").forEach(link => {
            link.addEventListener("click", event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                const card = link.closest(".flora-quick-card");
                const variants = card.querySelector("[data-quick-variants]");
                const action = link.dataset.quickAction;
                const label = action === "buy_now" ? "Mua ngay" : "Thêm vào giỏ hàng";
                event.preventDefault();
                quickDialog.querySelector("h2").textContent = label;
                quickDialog.querySelector("[data-quick-product]").textContent = card.querySelector(".nm").textContent;
                quickForm.elements.return_url.value = link.getAttribute("href");
                quickForm.elements.purchase_action.value = action;
                variant.replaceChildren(placeholder, variants.content.cloneNode(true));
                variant.value = "";
                quantity.value = "1";
                quantity.removeAttribute("max");
                submit.textContent = label;
                submit.disabled = true;
                quickDialog.showModal();
            });
        });
        variant.addEventListener("change", () => {
            const stock = Number(variant.selectedOptions[0]?.dataset.stock ?? 0);
            submit.disabled = stock < 1;
            if (stock > 0) {
                quantity.max = String(stock);
                if (Number(quantity.value) > stock) quantity.value = String(stock);
            } else {
                quantity.removeAttribute("max");
            }
        });
        quickDialog.querySelector("[data-quick-close]").addEventListener("click", () => quickDialog.close());
    }

    const form = document.getElementById("add-to-cart-form");
    const select = document.getElementById("variant");
    const quantity = document.getElementById("cart-quantity");
    const button = document.getElementById("add-to-cart-button");
    const stockMessage = document.getElementById("variant-stock");
    const priceElement = document.getElementById("variant-price");
    if (!form || !select || !quantity) return;
    const formatter = new Intl.NumberFormat("vi-VN");
    const picker = form.querySelector(".flora-variant-picker");
    const buyButton = form.querySelector("[data-buy-now]");
    const stepButtons = form.querySelectorAll("[data-quantity-step]");
    const options = Array.from(select.options).filter(option => option.value);
    let color = "";
    let size = "";
    const colorButtons = new Map();
    const sizeButtons = new Map();

    function makeOptions(container, buttons, idKey, nameKey, isColor) {
        for (const option of options) {
            const id = option.dataset[idKey];
            if (buttons.has(id)) continue;

            const choice = document.createElement("button");
            choice.type = "button";
            choice.className = "flora-variant-choice";
            choice.setAttribute("aria-pressed", "false");
            if (isColor && /^#[0-9a-f]{6}$/i.test(option.dataset.colorHex)) {
                const swatch = document.createElement("span");
                swatch.className = "flora-variant-swatch";
                swatch.style.backgroundColor = option.dataset.colorHex;
                choice.append(swatch);
            }
            choice.append(option.dataset[nameKey]);
            choice.addEventListener("click", () => {
                if (isColor) {
                    color = id;
                    if (!options.some(option => option.dataset.colorId === color
                        && option.dataset.sizeId === size && !option.disabled)) {
                        size = "";
                    }
                } else {
                    size = id;
                }
                updateSelection();
            });
            buttons.set(id, choice);
            container.append(choice);
        }
    }

    function updateSelection() {
        for (const [id, choice] of colorButtons) {
            choice.disabled = !options.some(option => option.dataset.colorId === id && !option.disabled);
            choice.setAttribute("aria-pressed", String(id === color));
        }
        for (const [id, choice] of sizeButtons) {
            choice.disabled = !color || !options.some(option => option.dataset.colorId === color
                && option.dataset.sizeId === id && !option.disabled);
            choice.setAttribute("aria-pressed", String(id === size));
        }
        const option = options.find(option => option.dataset.colorId === color
            && option.dataset.sizeId === size && !option.disabled);
        select.value = option?.value ?? "";
        const preview = option ?? options.find(option => option.dataset.colorId === color && !option.disabled);
        if (preview?.dataset.image && detailImage) {
            delete detailImage.dataset.fallbackApplied;
            setDetailImage(preview.dataset.image);
        }
        updateControls();
    }

    function updateQuantityButtons() {
        const value = Number(quantity.value);
        const max = Number(quantity.max);
        for (const stepButton of stepButtons) {
            stepButton.disabled = quantity.disabled || (Number(stepButton.dataset.quantityStep) < 0
                ? value <= 1 : value >= max);
        }
    }

    function updateControls() {
        const option = select.selectedOptions[0];
        const stock = Number(option?.dataset.stock || 0);
        const canAdd = Boolean(option?.value) && stock > 0 && !option.disabled;
        if (button) button.disabled = !canAdd;
        if (buyButton) buyButton.disabled = !canAdd;
        quantity.disabled = !canAdd;
        if (canAdd) {
            quantity.max = String(stock);
            const value = Number(quantity.value);
            quantity.value = String(Math.max(1, Math.min(stock, Number.isInteger(value) ? value : 1)));
        } else {
            quantity.removeAttribute("max");
        }
        updateQuantityButtons();

        stockMessage.textContent = canAdd ? (stock <= 5 ? "Chỉ còn " + stock + " sản phẩm." : "Còn hàng")
            : color ? "Chọn kích thước để xem tồn kho." : "Chọn màu sắc và kích thước.";
        const price = Number(option?.dataset.price ?? priceElement.dataset.defaultPrice);
        const original = Number(option?.dataset.originalPrice ?? priceElement.dataset.defaultOriginal);
        const originalPrice = priceElement.querySelector("[data-detail-original]");
        priceElement.querySelector("[data-detail-price]").textContent = formatter.format(price) + "₫";
        originalPrice.textContent = formatter.format(original) + "₫";
        originalPrice.hidden = price >= original;
        priceElement.querySelector("[data-detail-discount]").hidden = price >= original;
    }

    makeOptions(picker.querySelector("[data-variant-colors]"), colorButtons, "colorId", "colorName", true);
    makeOptions(picker.querySelector("[data-variant-sizes]"), sizeButtons, "sizeId", "sizeName", false);
    picker.hidden = false;
    form.querySelectorAll("[data-variant-fallback]").forEach(element => { element.hidden = true; });
    for (const stepButton of stepButtons) {
        stepButton.addEventListener("click", () => {
            quantity.value = String((Number(quantity.value) || 1) + Number(stepButton.dataset.quantityStep));
            updateControls();
        });
    }
    quantity.addEventListener("input", updateQuantityButtons);
    form.addEventListener("submit", event => {
        const option = select.selectedOptions[0];
        const amount = Number(quantity.value);
        if (!option?.value || option.disabled || !Number.isInteger(amount) || amount < 1 || amount > Number(option.dataset.stock)) {
            event.preventDefault();
            stockMessage.textContent = "Vui lòng chọn màu, kích thước và số lượng còn hàng.";
        }
    });
    updateSelection();
});

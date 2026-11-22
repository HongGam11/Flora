"use strict";

document.addEventListener("error", (event) => {
    const image = event.target;
    if (!(image instanceof HTMLImageElement)) return;
    const source = image.currentSrc || image.src;
    const url = new URL(source, document.baseURI);
    if (url.origin === location.origin && !url.pathname.includes("/uploads/products/")) return;

    image.removeAttribute("srcset");
    image.src = "assets/images/no-image.svg";
}, true);

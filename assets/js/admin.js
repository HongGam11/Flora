"use strict";

document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.querySelector(".admin-sidebar");
    const collapseButton = document.querySelector(".admin-sidebar-collapse");
    const mobileButton = document.querySelector(".admin-mobile-menu");

    if (collapseButton && sidebar) {
        collapseButton.addEventListener("click", function () {
            const collapsed = sidebar.classList.toggle("is-collapsed");
            collapseButton.setAttribute("aria-expanded", String(!collapsed));
            collapseButton.setAttribute("aria-label", collapsed ? "Mở rộng menu" : "Thu gọn menu");
        });
    }

    if (mobileButton && sidebar) {
        mobileButton.addEventListener("click", function () {
            const open = sidebar.classList.toggle("is-mobile-open");
            mobileButton.setAttribute("aria-expanded", String(open));
        });
        document.addEventListener("pointerdown", function (event) {
            if (window.innerWidth > 980) return;
            if (!sidebar.contains(event.target) && !mobileButton.contains(event.target)) {
                sidebar.classList.remove("is-mobile-open");
                mobileButton.setAttribute("aria-expanded", "false");
            }
        });
    }

    const search = document.getElementById("dashboard-order-search");
    const rows = document.querySelectorAll("#dashboard-order-table tr");
    if (search) {
        search.addEventListener("input", function () {
            const keyword = search.value.trim().toLowerCase();
            rows.forEach(function (row) {
                row.hidden = keyword !== "" && !row.textContent.toLowerCase().includes(keyword);
            });
        });
    }

    document.querySelectorAll("[data-admin-table-search]").forEach(function (input) {
        const tableName = input.getAttribute("data-admin-table-search");
        const body = document.querySelector('[data-admin-table="' + tableName + '"]');
        if (!body) return;
        const tableRows = body.querySelectorAll("[data-admin-row]");
        input.addEventListener("input", function () {
            const keyword = input.value.trim().toLocaleLowerCase();
            tableRows.forEach(function (row) {
                row.hidden = keyword !== "" && !row.textContent.toLocaleLowerCase().includes(keyword);
            });
        });
    });
});

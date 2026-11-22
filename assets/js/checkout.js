"use strict";
/* Phụ trách: TV5. Chỉ hỗ trợ trải nghiệm; server luôn kiểm tra lại toàn bộ. */

document.addEventListener("DOMContentLoaded", function () {
  initCheckoutForm();
  initCheckoutCoupons();
  initPayLaterPreview();
  initPaymentCountdown();
});

function initCheckoutForm() {
  const form = document.getElementById("checkout-form");
  const submitBtn = document.getElementById("btn-submit-order");
  if (!form || !submitBtn) {
    return;
  }
  let isSubmitting = false;
  const orderBlocked = submitBtn.disabled;
  const methodInputs = form.querySelectorAll('input[name="payment_method"]');

  function selectedMethod() {
    const checked = form.querySelector('input[name="payment_method"]:checked');
    return checked || null;
  }

  function syncButtonText() {
    const checked = selectedMethod();
    submitBtn.textContent = checked && checked.dataset.button ? checked.dataset.button : "Đặt hàng";
  }

  methodInputs.forEach(function (input) {
    input.addEventListener("change", syncButtonText);
  });
  syncButtonText();

  // Bấm Back (bfcache) thì mở lại nút.
  window.addEventListener("pageshow", function (event) {
    if (event.persisted) {
      isSubmitting = false;
      submitBtn.disabled = orderBlocked;
      syncButtonText();
    }
  });

  form.addEventListener("submit", function (event) {
    if (orderBlocked || isSubmitting) {
      event.preventDefault();
      return;
    }
    const value = function (id) {
      const el = document.getElementById(id);
      return el ? el.value.trim() : "";
    };
    if (!value("recipient_name") || !value("recipient_phone") || !value("shipping_address")) {
      event.preventDefault();
      alert("Vui lòng điền đầy đủ họ tên, số điện thoại và địa chỉ giao hàng.");
      return;
    }
    const digitCount = value("recipient_phone").replace(/\D/g, "").length;
    if (digitCount < 8 || digitCount > 15) {
      event.preventDefault();
      alert("Số điện thoại người nhận không hợp lệ (cần từ 8 đến 15 chữ số).");
      return;
    }
    if (methodInputs.length && !selectedMethod()) {
      event.preventDefault();
      alert("Vui lòng chọn phương thức thanh toán.");
      return;
    }
    // Chống bấm đặt hai lần; server vẫn chống trùng bằng checkout_token.
    isSubmitting = true;
    submitBtn.disabled = true;
    submitBtn.classList.add("is-loading");
    submitBtn.textContent = "Đang xử lý đơn hàng...";
  });
}

function initCheckoutCoupons() {
  const orderForm = document.getElementById("checkout-form");
  if (!orderForm) return;

  document.querySelectorAll("[data-checkout-dialog]").forEach(function (button) {
    const dialog = document.getElementById(button.dataset.checkoutDialog);
    if (!dialog || typeof dialog.showModal !== "function") return;

    button.hidden = false;
    button.addEventListener("click", function () {
      dialog.showModal();
    });
  });

  const draftFields = ["recipient_name", "recipient_phone", "shipping_address", "note", "payment_method", "paylater_term"];
  document.querySelectorAll("[data-checkout-coupon]").forEach(function (form) {
    form.addEventListener("formdata", function (event) {
      const orderData = new FormData(orderForm);
      draftFields.forEach(function (name) {
        const value = orderData.get(name);
        if (typeof value === "string") event.formData.set("checkout_draft[" + name + "]", value);
      });
    });
  });
}

/* Đếm ngược hạn thanh toán online. Hết giờ thì khóa nút; trang tải lại sẽ lấy trạng thái thật từ server. */
function initPaymentCountdown() {
  const counters = document.querySelectorAll(".pay-countdown[data-seconds-left]");
  if (!counters.length) {
    return;
  }
  const endAt = Date.now() + parseInt(counters[0].dataset.secondsLeft, 10) * 1000;

  function tick() {
    const left = Math.max(0, Math.round((endAt - Date.now()) / 1000));
    const text = left > 0
      ? Math.floor(left / 60) + " phút " + String(left % 60).padStart(2, "0") + " giây"
      : "0 giây (đã hết hạn)";
    counters.forEach(function (el) { el.textContent = text; });
    if (left === 0) {
      document.querySelectorAll(".pay-now").forEach(function (btn) {
        if (btn instanceof HTMLButtonElement) btn.disabled = true;
        btn.setAttribute("aria-disabled", "true");
        btn.classList.add("is-disabled");
        btn.addEventListener("click", function (e) { e.preventDefault(); });
      });
      return;
    }
    setTimeout(tick, 1000);
  }
  tick();
}

function initPayLaterPreview() {
  const panel = document.querySelector(".flora-paylater");
  if (!panel) return;

  const total = Number(panel.dataset.total);
  const money = new Intl.NumberFormat("vi-VN");
  const monthly = panel.querySelector(".flora-paylater-monthly");
  const schedule = panel.querySelector(".flora-paylater-schedule ol");

  function update() {
    const term = Number(panel.querySelector('input[name="paylater_term"]:checked').value);
    const installment = Math.floor(total / term);
    monthly.textContent = money.format(installment) + "₫";
    const rows = Array.from({ length: term }, function (_, index) {
      const row = document.createElement("li");
      const value = document.createElement("strong");
      const extra = index === term - 1 ? total % term : 0;
      value.textContent = money.format(installment + extra) + "₫";
      row.append("Kỳ " + (index + 1), value);
      return row;
    });
    schedule.replaceChildren(...rows);
  }

  panel.querySelectorAll('input[name="paylater_term"]').forEach(function (input) {
    input.addEventListener("change", update);
  });
  window.addEventListener("pageshow", update);
}

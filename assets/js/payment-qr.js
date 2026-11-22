(() => {
    const page = document.querySelector('.flora-qr');
    const status = page?.querySelector('[data-payment-status]');
    const countdown = page?.querySelector('[data-countdown]');
    const instructions = page?.querySelector('[data-qr-instructions]');
    if (!status || !countdown || !instructions) return;

    let deadline = Date.now() + Number(page.dataset.seconds) * 1000;

    function updateCountdown() {
        const seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        countdown.textContent = [
            Math.floor(seconds / 60), seconds % 60
        ].map(value => String(value).padStart(2, '0')).join(':');
        if (seconds === 0) {
            instructions.hidden = true;
            status.textContent = 'Đã hết hạn thanh toán.';
        }
    }

    async function checkPayment() {
        try {
            const response = await fetch(page.dataset.statusUrl, { cache: 'no-store' });
            if (response.redirected) {
                window.clearInterval(timer);
                window.location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (result.paid) {
                window.clearInterval(timer);
                instructions.hidden = true;
                status.textContent = 'Đã thanh toán. Đang mở chi tiết đơn…';
                window.location.replace(page.dataset.detailUrl);
                return;
            }
            if (!result.canPay) {
                instructions.hidden = true;
                status.textContent = 'Đơn đã hết hạn hoặc không còn chờ thanh toán.';
                window.clearInterval(timer);
                return;
            }
            deadline = Date.now() + result.secondsLeft * 1000;
            instructions.hidden = false;
            status.textContent = 'Đang chờ thanh toán…';
            updateCountdown();
        } catch {
            if (!instructions.hidden) status.textContent = 'Đang thử kết nối lại…';
        }
        window.setTimeout(checkPayment, 3000);
    }

    updateCountdown();
    const timer = window.setInterval(updateCountdown, 1000);
    checkPayment();
})();

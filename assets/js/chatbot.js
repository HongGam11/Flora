"use strict";
(function (root) {
    const FEATURES = { online: true, sizeGuide: false };
    // 14 câu trả lời đã được chủ cửa hàng chốt. Không dùng dịch vụ AI bên ngoài.
    const FAQ = [
        { id: "shipping", question: "Phí giao hàng bao nhiêu?", answer: "Phí giao hàng là 30.000đ. Miễn phí với tiền hàng từ 500.000đ sau giảm giá sản phẩm, trước khi áp mã giảm giá.", keywords: ["phi giao hang", "phi ship", "ship bao nhieu", "ship", "tien ship", "mien phi", "mien ship", "van chuyen", "giao hang bao nhieu"] },
        { id: "buy", question: "Làm sao mua hàng?", answer: "Chọn sản phẩm → chọn màu và size → đăng nhập → thêm vào giỏ → kiểm tra thông tin và đặt hàng. Nếu chọn thanh toán online, bạn tiếp tục đến màn hình thanh toán.", keywords: ["cach mua", "mua hang", "cach dat", "dat hang", "them vao gio", "huong dan mua"] },
        { id: "payment", feature: "online", question: "Shop có phương thức thanh toán nào?", answer: "Flora hỗ trợ thanh toán khi nhận hàng (COD), chuyển khoản QR qua SePay và Ví trả sau mô phỏng.", keywords: ["phuong thuc thanh toan", "cach thanh toan", "thanh toan", "cod", "vi dien tu", "vi tra sau"] },
        { id: "deadline", feature: "online", question: "Thanh toán online trong bao lâu?", answer: "Bạn cần hoàn tất thanh toán trong 30 phút kể từ khi tạo đơn. Khi hết hạn, bạn không thể tiếp tục thanh toán cho đơn.", keywords: ["thanh toan online trong bao lau", "han thanh toan", "qua han", "30 phut", "het han", "thoi han thanh toan", "thanh toan bao lau"] },
        { id: "failed", feature: "online", question: "Thanh toán thất bại thì làm sao?", answer: "Mở “Đơn hàng của tôi” → chọn đơn → chọn “Thanh toán lại”. Bạn có thể thử lại trong thời hạn 30 phút ban đầu; thử lại không kéo dài thời hạn.", keywords: ["thanh toan that bai", "thanh toan lai", "loi thanh toan", "tra tien khong duoc", "thu lai", "thanh toan khong duoc"] },
        { id: "coupon", question: "Dùng mã giảm giá ở đâu?", answer: "Bạn nhập hoặc chọn mã giảm giá tại giỏ hàng. Hệ thống kiểm tra điều kiện và cập nhật tổng tiền. Mã giảm giá không áp dụng cho phí giao hàng.", keywords: ["ma giam gia", "voucher", "coupon", "nhap ma", "go ma", "dung ma"] },
        { id: "orders", question: "Xem đơn hàng ở đâu?", answer: "Đăng nhập → mở Tài khoản → chọn “Đơn hàng của tôi” → chọn đơn cần xem.", keywords: ["xem don", "don hang cua toi", "tra cuu don", "theo doi don", "kiem tra don", "don o dau"] },
        { id: "cancel", question: "Tôi có thể hủy đơn không?", answer: "Bạn có thể yêu cầu hủy khi đơn còn “Chờ xác nhận”. Mở chi tiết đơn, chọn “Hủy đơn” và chọn lý do phù hợp.", keywords: ["huy don", "cach huy", "muon huy", "huy hang"] },
        { id: "refund", feature: "online", question: "Hủy đơn đã thanh toán thì sao?", answer: "Nếu đơn được hủy thành công và đã thanh toán online, quản trị viên có thể ghi nhận hoàn tiền mô phỏng. Bạn xem kết quả trong chi tiết đơn. Với chuyển khoản thật, hãy liên hệ cửa hàng để đối soát.", keywords: ["huy don da thanh toan", "hoan tien", "tra lai tien", "huy don da tra tien", "huy online"] },
        { id: "address", question: "Tôi muốn sửa địa chỉ nhận hàng?", answer: "Với đơn COD còn “Chờ xác nhận”, bạn có thể cập nhật thông tin nhận hàng trong chi tiết đơn. Mỗi đơn được cập nhật một lần.", keywords: ["sua dia chi", "doi dia chi", "cap nhat dia chi", "thong tin nhan hang", "dia chi", "doi so dien thoai", "sua sdt", "sdt nhan hang"] },
        { id: "size", feature: "sizeGuide", question: "Làm sao chọn size?", answer: "Mở trang chi tiết sản phẩm → chọn “Hướng dẫn chọn size” → đối chiếu số đo của bạn với bảng size dành cho sản phẩm đó.", keywords: ["chon size", "bang size", "huong dan size", "so do", "kich thuoc", "tu van size", "size"] },
        { id: "sizeShared", feature: "sizeGuide", question: "Các sản phẩm có dùng chung bảng size không?", answer: "Bảng size có thể khác theo loại sản phẩm và từng mẫu. Bạn nên xem bảng size ngay trên sản phẩm muốn mua.", keywords: ["dung chung bang size", "bang size khac", "size tung mau", "size theo loai", "chung size"] },
        { id: "stock", question: "Làm sao biết size hoặc màu còn hàng?", answer: "Chọn màu và size trên trang chi tiết sản phẩm để xem tồn kho. Phân loại hết hàng sẽ không thể thêm vào giỏ.", keywords: ["con hang", "het hang", "ton kho", "size nao con", "mau nao con", "kiem tra size"] },
        { id: "changeVariant", question: "Tôi muốn đổi size/màu sau khi đặt?", answer: "Nếu đơn còn được phép hủy, bạn có thể hủy đơn rồi đặt lại đúng size/màu mong muốn. Hệ thống sẽ kiểm tra lại giá và tồn kho khi đặt lại.", keywords: ["doi size sau khi dat", "doi mau sau khi dat", "doi size", "doi mau", "sua size", "sua mau", "thay doi san pham", "doi kich thuoc", "doi phan loai"] }
    ];
    function normalize(value) {
        return String(value || "").normalize("NFD").replace(/[\u0300-\u036f]/g, "")
            .replace(/đ/g, "d").replace(/Đ/g, "D").toLowerCase()
            .replace(/[^a-z0-9 ]/g, " ").replace(/\s+/g, " ").trim();
    }
    function enabled(item, flags) { return !item.feature || flags[item.feature] === true; }
    function findQuestion(text) {
        const query = normalize(text).slice(0, 600);
        if (!query) return null;
        const exact = FAQ.find(function (item) { return normalize(item.question) === query; });
        if (exact) return exact;
        let best = null, bestScore = 0;
        FAQ.forEach(function (item) {
            item.keywords.forEach(function (phrase) {
                if ((" " + query + " ").includes(" " + phrase + " ")) {
                    const priority = { refund: 25, failed: 20, deadline: 15, address: 15, changeVariant: 20, sizeShared: 15 };
                    const score = phrase.split(" ").length * 10 + phrase.length + (priority[item.id] || 0);
                    if (score > bestScore) { bestScore = score; best = item; }
                }
            });
        });
        return best;
    }
    function replyFor(item, flags) {
        if (!item) return "Flora chưa tìm được câu trả lời phù hợp. Bạn hãy chọn một câu hỏi gợi ý bên dưới hoặc thử hỏi ngắn gọn hơn nhé.";
        if (item.feature === "online" && !enabled(item, flags)) {
            if (item.id === "payment") return "Hiện Flora hỗ trợ thanh toán khi nhận hàng (COD).";
            return "Thanh toán online đang được bổ sung. Hiện Flora hỗ trợ thanh toán khi nhận hàng (COD).";
        }
        if (!enabled(item, flags)) return "Bảng hướng dẫn chọn size đang được bổ sung. Hiện bạn có thể xem các size đang bán trong trang chi tiết sản phẩm.";
        return item.answer;
    }
    if (typeof module !== "undefined" && module.exports) module.exports = { FAQ: FAQ, FEATURES: FEATURES, normalize: normalize, findQuestion: findQuestion, replyFor: replyFor, enabled: enabled };
    if (!root.document) return;
    const doc = root.document;
    function init() {
        const widget = doc.getElementById("flora-chat");
        if (!widget || widget.dataset.ready) return;
        widget.dataset.ready = "true";
        const launch = widget.querySelector("[data-chat-launch]");
        const panel = doc.getElementById("flora-chat-panel");
        const close = widget.querySelector("[data-chat-close]");
        const messages = widget.querySelector("[data-chat-messages]");
        const suggestions = widget.querySelector("[data-chat-suggestions]");
        const form = widget.querySelector("[data-chat-form]");
        const input = doc.getElementById("flora-chat-input");
        const image = widget.querySelector("[data-chat-icon]");
        const fallback = widget.querySelector("[data-chat-icon-fallback]");
        function showIcon(ok) { image.hidden = !ok; fallback.hidden = ok; launch.classList.toggle("has-user-icon", ok); }
        image.addEventListener("load", function () { showIcon(true); });
        image.addEventListener("error", function () { showIcon(false); });
        showIcon(image.complete && image.naturalWidth > 0);
        let greeted = false;
        function message(text, isUser) {
            const node = doc.createElement("p");
            node.className = "flora-chat-message" + (isUser ? " is-user" : "");
            node.textContent = text; // Never interpret user content as HTML.
            messages.appendChild(node);
            while (messages.children.length > 60) messages.removeChild(messages.firstElementChild);
            messages.scrollTop = messages.scrollHeight;
        }
        function setOpen(open) {
            panel.hidden = !open;
            launch.setAttribute("aria-expanded", String(open));
            launch.setAttribute("aria-label", open ? "Đóng hỗ trợ Flora" : "Mở hỗ trợ Flora");
            if (open) {
                if (!greeted) { message("Chào bạn! Flora có thể hướng dẫn mua hàng, mã giảm giá và theo dõi đơn. Bạn chọn câu hỏi bên dưới hoặc nhập câu hỏi nhé.", false); greeted = true; }
                input.focus();
            } else launch.focus();
        }
        function ask(text, item) { message(text, true); message(replyFor(item || findQuestion(text), FEATURES), false); }
        // Các chủ đề gợi ý trong khung hỗ trợ.
        const suggestedIds = ["shipping", "buy", "coupon", "orders", "cancel"];
        const shortLabels = {
            shipping: "Phí giao hàng?",
            buy: "Mua hàng thế nào?",
            coupon: "Dùng mã giảm giá?",
            orders: "Xem đơn ở đâu?",
            cancel: "Hủy đơn thế nào?"
        };
        FAQ.filter(function (item) {
            return suggestedIds.includes(item.id) && enabled(item, FEATURES);
        }).forEach(function (item) {
            const button = doc.createElement("button");
            button.type = "button"; button.className = "flora-chat-question"; button.textContent = shortLabels[item.id] || item.question;
            button.setAttribute("aria-label", item.question);
            button.setAttribute("title", item.question);
            button.addEventListener("click", function () { ask(item.question, item); });
            suggestions.appendChild(button);
        });
        launch.addEventListener("click", function () { setOpen(panel.hidden); });
        close.addEventListener("click", function () { setOpen(false); });
        widget.addEventListener("keydown", function (event) { if (event.key === "Escape" && !panel.hidden) { event.preventDefault(); setOpen(false); } });
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            const text = input.value.trim().slice(0, 300);
            if (!text) return;
            input.value = ""; ask(text);
        });
    }
    if (doc.readyState === "loading") doc.addEventListener("DOMContentLoaded", init); else init();
})(typeof window !== "undefined" ? window : globalThis);

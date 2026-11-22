"use strict";

const editor = document.querySelector("[data-description-editor]");
if (editor) {
    const input = editor.querySelector("textarea");
    const preview = editor.querySelector("[data-description-preview]");

    function appendInline(element, text) {
        const formatting = /\*\*([^*]+)\*\*|_([^_]+)_/g;
        let from = 0;
        for (const match of text.matchAll(formatting)) {
            element.append(text.slice(from, match.index));
            const formatted = document.createElement(match[1] === undefined ? "em" : "strong");
            formatted.textContent = match[1] ?? match[2];
            element.append(formatted);
            from = match.index + match[0].length;
        }
        element.append(text.slice(from));
    }

    function renderPreview() {
        const content = document.createDocumentFragment();
        let list = null;
        for (const line of input.value.split(/\r\n?|\n/)) {
            if (line.startsWith("- ")) {
                if (!list) {
                    list = document.createElement("ul");
                    content.append(list);
                }
                const item = document.createElement("li");
                appendInline(item, line.slice(2));
                list.append(item);
            } else {
                list = null;
                const block = document.createElement(line.trim() ? "div" : "br");
                if (line.trim()) appendInline(block, line);
                content.append(block);
            }
        }
        preview.replaceChildren(content);
    }

    editor.querySelectorAll("[data-description-format]").forEach((button) => {
        button.addEventListener("click", () => {
            const { value, selectionStart, selectionEnd } = input;
            input.focus();

            if (button.dataset.descriptionFormat !== "list") {
                if (selectionStart === selectionEnd) return;
                const marker = button.dataset.descriptionFormat === "bold" ? "**" : "_";
                const replacement = value.slice(selectionStart, selectionEnd).split("\n")
                    .map(line => line.trim() ? marker + line + marker : line).join("\n");
                input.setRangeText(replacement, selectionStart, selectionEnd, "select");
            } else {
                const start = selectionStart === 0 ? 0 : value.lastIndexOf("\n", selectionStart - 1) + 1;
                const nextBreak = value.indexOf("\n", Math.max(selectionStart, selectionEnd - 1));
                const end = nextBreak === -1 ? value.length : nextBreak;
                const replacement = value.slice(start, end).split("\n")
                    .map(line => line.trim() && !line.startsWith("- ") ? "- " + line : line).join("\n");
                input.setRangeText(replacement, start, end, "select");
            }
            renderPreview();
        });
    });
    input.addEventListener("input", renderPreview);
    renderPreview();
}

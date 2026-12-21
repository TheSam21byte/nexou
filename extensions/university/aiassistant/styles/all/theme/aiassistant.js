(function () {
    "use strict";

    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text == null ? "" : String(text);
        return div.innerHTML;
    }

    function formatInlineMarkdown(escapedLine) {
        return escapedLine
            .replace(/`([^`]+)`/g, "<code>$1</code>")
            .replace(/\*\*([^*]+)\*\*/g, "<strong>$1</strong>")
            .replace(/\*([^*\n]+)\*/g, "<em>$1</em>");
    }

    /**
     * Convierte Markdown básico (párrafos, negritas, cursivas, código inline,
     * listas numeradas y con viñetas) en HTML limpio y seguro contra XSS.
     */
    function renderSafeMarkdown(rawText) {
        const lines = String(rawText == null ? "" : rawText).replace(/\r\n/g, "\n").split("\n");
        const html = [];
        let listType = null;
        let paragraphLines = [];

        function flushParagraph() {
            if (paragraphLines.length > 0) {
                html.push("<p>" + paragraphLines.map(formatInlineMarkdown).join("<br>") + "</p>");
                paragraphLines = [];
            }
        }

        function closeList() {
            if (listType) {
                html.push("</" + listType + ">");
                listType = null;
            }
        }

        for (let i = 0; i < lines.length; i++) {
            const trimmed = lines[i].trim();

            if (trimmed === "") {
                flushParagraph();
                closeList();
                continue;
            }

            const olMatch = trimmed.match(/^\d+\.\s+(.+)$/);
            if (olMatch) {
                flushParagraph();
                if (listType !== "ol") {
                    closeList();
                    html.push("<ol>");
                    listType = "ol";
                }
                html.push("<li>" + formatInlineMarkdown(escapeHtml(olMatch[1])) + "</li>");
                continue;
            }

            const ulMatch = trimmed.match(/^[-*•]\s+(.+)$/);
            if (ulMatch) {
                flushParagraph();
                if (listType !== "ul") {
                    closeList();
                    html.push("<ul>");
                    listType = "ul";
                }
                html.push("<li>" + formatInlineMarkdown(escapeHtml(ulMatch[1])) + "</li>");
                continue;
            }

            const headingMatch = trimmed.match(/^#{1,3}\s+(.+)$/);
            if (headingMatch) {
                flushParagraph();
                closeList();
                html.push("<h4>" + formatInlineMarkdown(escapeHtml(headingMatch[1])) + "</h4>");
                continue;
            }

            closeList();
            paragraphLines.push(escapeHtml(trimmed));
        }

        flushParagraph();
        closeList();
        return html.join("");
    }

    function initChat() {
        const form = document.getElementById("nexou-ai-chat-form");
        const thread = document.getElementById("nexou-ai-chat-thread");
        const textarea = document.getElementById("ai_message");
        const submitBtn = document.getElementById("nexou-ai-chat-submit");
        const errorBox = document.getElementById("nexou-ai-chat-error");
        const remainingEl = document.getElementById("nexou-ai-remaining");

        if (!form || !thread || !textarea || !submitBtn) {
            return;
        }

        // Formatear respuesta server-rendered si existiera (fallback sin JS)
        thread.querySelectorAll("[data-raw-markdown='1']").forEach(function (el) {
            el.innerHTML = renderSafeMarkdown(el.textContent || "");
            el.removeAttribute("data-raw-markdown");
        });

        function appendMessage(role, htmlContent, provider) {
            const wrapper = document.createElement("div");
            wrapper.className = "nexou-ai-msg nexou-ai-msg--" + role;

            const badge = provider
                ? ' <span class="nexou-ai-badge">' + escapeHtml(provider) + "</span>"
                : "";
            const author = role === "user" ? "Tú" : "Asistente NexoU";

            wrapper.innerHTML =
                '<div class="nexou-ai-msg-meta"><strong>' + author + "</strong>" + badge + "</div>" +
                '<div class="nexou-ai-msg-body">' + htmlContent + "</div>";

            thread.appendChild(wrapper);
            thread.scrollTop = thread.scrollHeight;
            return wrapper;
        }

        textarea.addEventListener("keydown", function (e) {
            if (e.key === "Enter" && !e.shiftKey) {
                e.preventDefault();
                form.requestSubmit();
            }
        });

        form.addEventListener("submit", async function (e) {
            const endpoint = form.dataset.sendEndpoint;
            if (!endpoint) {
                return;
            }
            e.preventDefault();

            const message = textarea.value.trim();
            if (!message) {
                return;
            }

            if (errorBox) {
                errorBox.hidden = true;
                errorBox.textContent = "";
            }

            const creationInput = form.querySelector('input[name="creation_time"]');
            const tokenInput = form.querySelector('input[name="form_token"]');

            appendMessage("user", "<p>" + escapeHtml(message).replace(/\n/g, "<br>") + "</p>", "");
            textarea.value = "";
            textarea.disabled = true;
            submitBtn.disabled = true;
            const prevLabel = submitBtn.textContent;
            submitBtn.textContent = "Consultando...";

            const typingNode = appendMessage(
                "assistant",
                '<div class="nexou-ai-typing"><span></span><span></span><span></span> Pensando respuesta...</div>',
                ""
            );

            const body = new URLSearchParams();
            body.set("ai_message", message);
            body.set("creation_time", creationInput ? creationInput.value : "");
            body.set("form_token", tokenInput ? tokenInput.value : "");

            try {
                const resp = await fetch(endpoint, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: body.toString(),
                });
                const data = await resp.json();
                typingNode.remove();

                if (!resp.ok || !data.ok) {
                    if (errorBox) {
                        errorBox.textContent = data.error || "No se pudo obtener respuesta del asistente.";
                        errorBox.hidden = false;
                    }
                    return;
                }

                appendMessage("assistant", renderSafeMarkdown(data.answer || ""), data.provider || "ia");
                if (remainingEl && typeof data.remaining === "number") {
                    remainingEl.textContent = "Consultas restantes esta hora: " + data.remaining;
                }
            } catch (_err) {
                typingNode.remove();
                if (errorBox) {
                    errorBox.textContent = "El servicio de IA no respondió. El foro continúa funcionando normalmente.";
                    errorBox.hidden = false;
                }
            } finally {
                textarea.disabled = false;
                submitBtn.disabled = false;
                submitBtn.textContent = prevLabel;
                textarea.focus();
            }
        });
    }

    function initSummarize() {
        const btn = document.getElementById("nexou-ai-summarize-btn");
        const out = document.getElementById("nexou-ai-summary-output");
        if (!btn || !out) {
            return;
        }

        btn.addEventListener("click", async function () {
            btn.disabled = true;
            btn.textContent = btn.dataset.labelLoading || "Generando resumen...";
            out.hidden = false;
            out.innerHTML = "<p>" + escapeHtml(btn.dataset.labelLoading || "Generando resumen...") + "</p>";

            const form = new URLSearchParams();
            form.set("creation_time", btn.dataset.creationTime || "");
            form.set("form_token", btn.dataset.formToken || "");

            try {
                const resp = await fetch(btn.dataset.endpoint, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: form.toString(),
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) {
                    out.innerHTML = '<div class="nexou-ai-error">' + escapeHtml(data.error || "No se pudo generar el resumen.") + "</div>";
                    return;
                }

                const pointsHtml = Array.isArray(data.key_points)
                    ? "<ul>" + data.key_points.map(function (p) { return "<li>" + formatInlineMarkdown(escapeHtml(p)) + "</li>"; }).join("") + "</ul>"
                    : "";
                const cacheBadge = data.cached
                    ? ' <span class="nexou-ai-badge">' + escapeHtml(btn.dataset.cachedLabel || "caché") + "</span>"
                    : "";

                out.innerHTML =
                    '<div class="nexou-ai-result-header">' +
                    "<strong>" + escapeHtml(btn.dataset.heading || "Resumen IA") + "</strong>" +
                    '<span><span class="nexou-ai-badge">' + escapeHtml(data.provider || "ai") + "</span>" + cacheBadge + "</span>" +
                    "</div>" +
                    '<div class="nexou-ai-msg-body">' + renderSafeMarkdown(data.summary || "") + "</div>" +
                    (pointsHtml ? "<strong>" + escapeHtml(btn.dataset.keypointsLabel || "Puntos clave") + ":</strong>" + pointsHtml : "");
            } catch (_err) {
                out.innerHTML = '<div class="nexou-ai-error">El servicio de IA no respondió. El foro continúa funcionando normalmente.</div>';
            } finally {
                btn.disabled = false;
                btn.textContent = btn.dataset.labelDefault || "Resumir hilo (IA)";
            }
        });
    }

    function initSuggest() {
        const btn = document.getElementById("nexou-ai-suggest-btn");
        const out = document.getElementById("nexou-ai-suggest-output");
        if (!btn || !out) {
            return;
        }

        btn.addEventListener("click", async function () {
            const toneEl = document.getElementById("nexou-ai-suggest-tone");
            const goalEl = document.getElementById("nexou-ai-suggest-goal");

            btn.disabled = true;
            btn.textContent = btn.dataset.labelLoading || "Generando borrador...";
            out.hidden = false;
            out.innerHTML = "<p>" + escapeHtml(btn.dataset.labelLoading || "Generando borrador...") + "</p>";

            const form = new URLSearchParams();
            form.set("creation_time", btn.dataset.creationTime || "");
            form.set("form_token", btn.dataset.formToken || "");
            form.set("tone", toneEl ? toneEl.value : "helpful");
            form.set("user_goal", goalEl ? goalEl.value : "");

            try {
                const resp = await fetch(btn.dataset.endpoint, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: form.toString(),
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) {
                    out.innerHTML = '<div class="nexou-ai-error">' + escapeHtml(data.error || "No se pudo generar el borrador.") + "</div>";
                    return;
                }

                out.innerHTML =
                    '<div class="nexou-ai-result-header">' +
                    "<strong>Borrador sugerido</strong>" +
                    '<span class="nexou-ai-badge">' + escapeHtml(data.provider || "ai") + "</span>" +
                    "</div>" +
                    '<div class="nexou-ai-msg-body">' + renderSafeMarkdown(data.draft || "") + "</div>" +
                    '<p class="nexou-ai-disclaimer">' + escapeHtml(data.disclaimer || "") + "</p>" +
                    '<button type="button" class="button1" id="nexou-ai-insert-draft-btn">' +
                    escapeHtml(btn.dataset.insertLabel || "Insertar en el editor") +
                    "</button>";

                const insertBtn = document.getElementById("nexou-ai-insert-draft-btn");
                if (insertBtn) {
                    insertBtn.addEventListener("click", function () {
                        const textarea = document.getElementById("message");
                        if (textarea) {
                            const prefix = textarea.value.trim() ? textarea.value + "\n\n" : "";
                            textarea.value = prefix + (data.draft || "");
                            textarea.focus();
                        }
                    });
                }
            } catch (_err) {
                out.innerHTML = '<div class="nexou-ai-error">El servicio de IA no respondió. Puedes escribir y publicar tu respuesta normalmente.</div>';
            } finally {
                btn.disabled = false;
                btn.textContent = btn.dataset.labelDefault || "Sugerir borrador";
            }
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        initChat();
        initSummarize();
        initSuggest();
    });
})();

(function () {
    "use strict";

    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text == null ? "" : String(text);
        return div.innerHTML;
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
                    ? "<ul>" + data.key_points.map(function (p) { return "<li>" + escapeHtml(p) + "</li>"; }).join("") + "</ul>"
                    : "";
                const cacheBadge = data.cached
                    ? ' <span class="nexou-ai-badge">' + escapeHtml(btn.dataset.cachedLabel || "cache") + "</span>"
                    : "";

                out.innerHTML =
                    '<div class="nexou-ai-result-header">' +
                    "<strong>" + escapeHtml(btn.dataset.heading || "Resumen IA") + "</strong>" +
                    '<span><span class="nexou-ai-badge">' + escapeHtml(data.provider || "ai") + "</span>" + cacheBadge + "</span>" +
                    "</div>" +
                    "<p>" + escapeHtml(data.summary || "") + "</p>" +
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
                    '<strong>Borrador sugerido</strong>' +
                    '<span class="nexou-ai-badge">' + escapeHtml(data.provider || "ai") + "</span>" +
                    "</div>" +
                    '<div class="nexou-ai-draft-text">' + escapeHtml(data.draft || "") + "</div>" +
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
        initSummarize();
        initSuggest();
    });
})();

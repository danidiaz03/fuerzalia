/* =====================================================================
   Fuerzalia - Chat con el asistente de nutrición.

   Mejora progresiva: sin JavaScript el formulario hace POST normal y
   la página se recarga con el hilo actualizado. Con JS enviamos por
   fetch y añadimos los mensajes al vuelo.

   La clave de la API nunca está aquí: hablamos con /ia/chat, que es
   nuestro propio PHP.
   ===================================================================== */

(function () {
    'use strict';

    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
    }

    /**
     * Escapa texto para meterlo en HTML.
     *
     * No sirve usar textContent + innerHTML: el serializador NO escapa
     * las comillas en nodos de texto, así que un valor con " se saldría
     * de un atributo. Aquí se escapan los cinco caracteres a mano.
     */
    function escapeHtml(value) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return map[c];
        });
    }

    /** Añade un mensaje al hilo y baja el scroll. */
    function appendMessage(log, role, text, pending) {
        // La primera vez hay un bloque de sugerencias que sobra.
        const empty = log.querySelector('.chat__empty');
        if (empty) {
            empty.remove();
        }

        const article = document.createElement('article');
        article.className = 'chat__msg chat__msg--' + role + (pending ? ' chat__msg--pending' : '');
        article.innerHTML =
            '<span class="chat__author">' + (role === 'user' ? 'Tú' : 'Asistente') + '</span>' +
            '<div class="chat__body">' + escapeHtml(text).replace(/\n/g, '<br>') + '</div>';

        log.appendChild(article);
        article.scrollIntoView({ block: 'nearest', behavior: 'smooth' });

        return article;
    }

    function setupChat() {
        const form = document.querySelector('[data-chat-form]');
        const log = document.querySelector('[data-chat-log]');

        if (!form || !log || !hasApi()) {
            return;
        }

        const textarea = form.querySelector('textarea[name="message"]');
        const threadField = form.querySelector('[data-chat-thread]');
        const button = form.querySelector('button[type="submit"]');
        const errorBox = form.querySelector('[data-chat-error]');
        const quotaBox = document.querySelector('[data-chat-quota]');

        function showError(message) {
            if (!errorBox) {
                window.alert(message);
                return;
            }
            errorBox.textContent = message;
            errorBox.hidden = false;
        }

        form.addEventListener('submit', function (event) {
            const message = (textarea.value || '').trim();

            if (!message) {
                return; // Que el navegador muestre su propia validación.
            }

            event.preventDefault();

            if (errorBox) {
                errorBox.hidden = true;
            }

            appendMessage(log, 'user', message, false);
            const pending = appendMessage(log, 'assistant', 'Pensando…', true);

            textarea.value = '';
            textarea.disabled = true;
            if (button) {
                button.disabled = true;
            }

            window.Fuerzalia.apiFetch('/ia/chat', {
                method: 'POST',
                body: {
                    message: message,
                    thread_id: threadField ? threadField.value : ''
                }
            }).then(function (data) {
                pending.classList.remove('chat__msg--pending');
                pending.querySelector('.chat__body').innerHTML =
                    escapeHtml(data.reply).replace(/\n/g, '<br>');

                // Guardamos el hilo para que los siguientes mensajes continúen aquí.
                if (threadField && data.thread_id) {
                    threadField.value = data.thread_id;
                }

                if (quotaBox && data.quota) {
                    quotaBox.textContent = data.quota.left + ' de ' + data.quota.limit + ' consultas hoy';

                    if (data.quota.left <= 0) {
                        textarea.disabled = true;
                        if (button) {
                            button.disabled = true;
                        }
                        showError('Has agotado las consultas de hoy.');
                        return;
                    }
                }

                textarea.disabled = false;
                if (button) {
                    button.disabled = false;
                }
                textarea.focus();
            }).catch(function (error) {
                pending.remove();
                showError(error.message);
                textarea.value = message; // No perdemos lo escrito.
                textarea.disabled = false;
                if (button) {
                    button.disabled = false;
                }
            });
        });

        // Ctrl+Enter (o Cmd+Enter) envía.
        textarea.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                form.requestSubmit ? form.requestSubmit() : form.submit();
            }
        });

        // Al abrir un hilo largo, empezamos por el final.
        log.scrollTop = log.scrollHeight;
    }

    function init() {
        // El aviso de "generando…" en el formulario de planes lo gestiona
        // app.js a través del atributo data-submit-text del formulario.
        setupChat();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

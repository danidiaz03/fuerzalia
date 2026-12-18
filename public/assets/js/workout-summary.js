/* =====================================================================
   Fuerzalia - Resumen del entreno: confeti al terminar (rediseño «Patio»).

   Adorno y nada más: la página se entiende igual sin JavaScript. Son
   papelitos <span> que caen una vez detrás de la medalla, cada uno con
   su retraso (animación sum-caer de patio-entreno.css), sin librerías ni
   imágenes. Colores: el acento y los de estado, tomados de los tokens.

   Se respeta prefers-reduced-motion: si el sistema pide menos
   movimiento, no se pinta ni un papelito.
   ===================================================================== */

(function () {
    'use strict';

    /** Cuántos papelitos. Los justos para que se note sin marear. */
    const PIECES = 28;

    const COLORS = ['var(--acc)', 'var(--acc-ink-dark)', 'var(--ok-fill)', 'var(--warn)', 'var(--acc-ink)', 'var(--danger)'];

    function reducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function launch(container) {
        const width = container.clientWidth || 360;
        const middle = width / 2;

        for (let i = 0; i < PIECES; i++) {
            const piece = document.createElement('span');
            const round = Math.random() > 0.7;
            const big = Math.random() > 0.5;
            let x = Math.random() * (width - 12);
            let y = 20 + Math.random() * 250;

            // Que no tapen la medalla ni el título.
            if (Math.abs(x - middle) < 70 && y > 40 && y < 180) {
                y += 120;
            }

            piece.className = 'sum-confetti__piece';
            piece.style.left = Math.round(x) + 'px';
            piece.style.top = Math.round(y) + 'px';
            piece.style.width = (round ? 8 : big ? 7 : 5) + 'px';
            piece.style.height = (round ? 8 : big ? 14 : 10) + 'px';
            piece.style.borderRadius = round ? '50%' : '2px';
            piece.style.background = COLORS[i % COLORS.length];
            piece.style.transform = 'rotate(' + Math.round(Math.random() * 180) + 'deg)';
            piece.style.animationDelay = Math.round(Math.random() * 400) + 'ms';

            container.appendChild(piece);
        }

        // Se quedan quietos un rato y se van.
        window.setTimeout(function () {
            container.textContent = '';
        }, 6000);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const card = document.querySelector('[data-summary-card]');
        const container = document.querySelector('[data-confetti]');

        // Confeti al terminar el entreno de hoy (y siempre que haya récord).
        if (!card || !container ||
            (card.getAttribute('data-has-records') !== '1' && card.getAttribute('data-celebrate') !== '1')) {
            return;
        }

        if (reducedMotion()) {
            return;
        }

        launch(container);
    });

    /* -----------------------------------------------------------------
       «¿Cómo te has sentido?»: se guarda sin recargar. Sin JavaScript
       cada opción envía el formulario y la página vuelve aquí.
       ----------------------------------------------------------------- */
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('[data-feeling-form]');
        const api = window.Fuerzalia;
        if (!form || !api || typeof api.apiFetch !== 'function') {
            return;
        }

        const buttons = Array.prototype.slice.call(form.querySelectorAll('button[name="feeling"]'));
        const status = form.querySelector('[data-feeling-status]');
        const text = form.querySelector('[data-feeling-text]');
        const path = (form.getAttribute('action') || '').replace(api.baseUrl || '', '');
        let saved = (buttons.filter(function (b) { return b.getAttribute('aria-pressed') === 'true'; })[0] || {}).value || '';
        let pending = 0;

        function mark(value) {
            buttons.forEach(function (b) {
                b.setAttribute('aria-pressed', b.value === value ? 'true' : 'false');
            });
        }

        function say(message, isError) {
            if (!status || !text) {
                return;
            }
            text.textContent = message;
            status.classList.toggle('is-error', !!isError);
            status.hidden = message === '';
        }

        form.addEventListener('submit', function (event) {
            const button = event.submitter;
            if (!button || button.name !== 'feeling') {
                return;
            }
            event.preventDefault();

            const value = button.value;
            const ticket = ++pending;
            mark(value);
            say('Guardando…', false);

            api.apiFetch(path, { method: 'POST', body: { feeling: value } }).then(function () {
                saved = value;
                if (ticket === pending) {
                    say('Guardado con el entreno.', false);
                }
            }).catch(function (error) {
                if (ticket !== pending) {
                    return;
                }
                // Sin conexión, offline.js lo deja en la cola y lo manda luego.
                if (error && error.pendiente) {
                    saved = value;
                    say('Sin conexión: se guardará al volver la red.', false);
                    return;
                }
                mark(saved);
                say((error && error.message) || 'No se ha podido guardar.', true);
            });
        });
    });
})();

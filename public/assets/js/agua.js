/* =====================================================================
   Fuerzalia - Tarjeta «Agua» (inicio y diario de nutrición): un vaso
   por cada 250 ml.

   Mejora progresiva: los tres formularios (+250 ml, +500 ml, deshacer)
   son POST normales; si hay JS y el cliente fetch de app.js está listo,
   se interceptan y se actualiza la tarjeta sin recargar la página.
   ===================================================================== */

(function () {
    'use strict';

    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
    }

    function api(path, options) {
        return window.Fuerzalia.apiFetch(path, options);
    }

    function toPath(url) {
        const base = (window.Fuerzalia && window.Fuerzalia.baseUrl) || '';
        return base && url.indexOf(base) === 0 ? url.slice(base.length) : url;
    }

    /** Actualiza los vasos, los litros y el estado del botón «Deshacer». */
    function renderWater(card, water) {
        const litres = card.querySelector('[data-water-l]');
        const text = card.querySelector('[data-water-ml]');
        const undo = card.querySelector('[data-water-undo-btn]');
        const glassesBox = card.querySelector('[data-water-glasses]');

        if (litres) {
            litres.textContent = (water.ml / 1000).toLocaleString('es-ES', {
                minimumFractionDigits: 1,
                maximumFractionDigits: 1
            });
        }
        if (text) {
            text.textContent = String(water.ml);
        }
        if (glassesBox) {
            const glasses = glassesBox.querySelectorAll('.water-glass');
            const full = Math.min(glasses.length, Math.floor(water.ml / 250));
            glasses.forEach(function (glass, i) {
                glass.classList.toggle('is-full', i < full);
            });
            glassesBox.setAttribute('aria-label', full + (full === 1 ? ' vaso' : ' vasos') + ' de ' + glasses.length);
        }
        if (undo) {
            undo.disabled = !water.has_entries;
        }
    }

    function setupForm(form) {
        form.addEventListener('submit', function (event) {
            if (!hasApi()) {
                return; // Sin apiFetch, el navegador envía el formulario tal cual.
            }

            event.preventDefault();

            const card = form.closest('[data-water-card]');
            const button = form.querySelector('button[type="submit"]');
            const data = new FormData(form);
            const ml = data.get('ml');

            if (button) {
                button.disabled = true;
            }

            api(toPath(form.getAttribute('action')), {
                method: 'POST',
                body: ml !== null ? { ml: ml } : {}
            }).then(function (response) {
                if (card && response.water) {
                    renderWater(card, response.water);
                }
            }).catch(function (error) {
                window.alert(error.message);
            }).finally(function () {
                if (button) {
                    button.disabled = false;
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-water-add], [data-water-undo]').forEach(setupForm);
    });
})();

/* =====================================================================
   Fuerzalia - Peso, cuerpo y fotos de progreso.

   Mejora progresiva: todo funciona sin JavaScript (formularios normales,
   las dos fotos lado a lado). Esto solo añade:
     - los botones − / + de «Apuntar peso» (de 100 en 100 gramos),
     - el modo «Deslizando» de Comparar (una foto encima de la otra con
       una cortina que se arrastra), que va oculto con hidden hasta que
       este archivo lo destapa, para que nadie vea un control muerto.

   Nada de JS en línea: la CSP del proyecto no lo permite.
   ===================================================================== */

(function () {
    'use strict';

    /** «77,6» o «77.6» → 77.6 */
    function parseKg(text) {
        const value = parseFloat(String(text).replace(',', '.'));
        return isNaN(value) ? null : value;
    }

    function formatKg(value) {
        return value.toFixed(1).replace('.', ',');
    }

    function initSteppers() {
        document.querySelectorAll('[data-stepper]').forEach(function (stepper) {
            const input = stepper.querySelector('input');
            if (!input) { return; }

            stepper.querySelectorAll('[data-step]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const step = parseFloat(btn.getAttribute('data-step'));
                    const current = parseKg(input.value);
                    // Sin valor todavía, se parte del que sugiere el campo.
                    const base = current === null ? (parseKg(input.placeholder) || 70) : current;
                    const next = Math.min(400, Math.max(25, Math.round((base + step) * 10) / 10));
                    input.value = formatKg(next);
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                });
            });
        });
    }

    /* Comparar: «Una al lado de otra» / «Deslizando». */
    function initCompare() {
        const block = document.querySelector('[data-compare-slide]');
        const range = document.querySelector('[data-compare-range]');
        const mode = document.querySelector('[data-compare-mode]');

        if (!block || !range) {
            return;
        }

        // A partir de aquí el modo deslizante ya es usable: se destapa el selector.
        if (mode) { mode.hidden = false; }

        function apply() {
            const value = Number(range.value);
            block.style.setProperty('--cut', (isNaN(value) ? 50 : value) + '%');
        }

        range.addEventListener('input', apply);
        apply();

        if (!mode) { return; }

        const sideBySide = document.querySelector('[data-compare-side]');
        mode.querySelectorAll('input[type="radio"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const slide = radio.value === 'deslizar' && radio.checked;
                if (!radio.checked) { return; }
                block.hidden = !slide;
                if (sideBySide) { sideBySide.hidden = slide; }
            });
        });
    }

    function init() {
        initSteppers();
        initCompare();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

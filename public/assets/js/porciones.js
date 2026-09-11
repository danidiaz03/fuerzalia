/* =====================================================================
   Fuerzalia - Porciones reales en el diario.

   Nadie pesa un huevo. Cuando se elige un alimento en el buscador del
   diario, aquí se piden sus porciones («1 huevo M» = 60 g) y aparece un
   selector «Gramos | Porción» con multiplicadores rápidos (×0,5, ×1,
   ×2). Por dentro se sigue enviando SIEMPRE la cantidad en gramos: la
   porción solo viaja como referencia para poder repetirla igual.

   Sin JavaScript el diario no cambia: el campo de gramos de siempre.
   ===================================================================== */

(function () {
    'use strict';

    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
    }

    function num(value, decimals) {
        return Number(value).toLocaleString('es-ES', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    /**
     * Conecta el selector de porciones de un formulario del diario.
     *
     * @param {HTMLElement} picker bloque .food-picker
     */
    function setupPortions(picker) {
        const box = picker.querySelector('[data-portion-box]');
        const form = picker.querySelector('.food-picker__form');

        if (!box || !form) {
            return;
        }

        const idField = form.querySelector('.food-picker__id');
        const gramsField = form.querySelector('.food-picker__grams');
        const select = box.querySelector('[data-portion-select]');
        const units = box.querySelector('[data-portion-units]');
        const hint = box.querySelector('[data-portion-hint]');
        const pickerBox = box.querySelector('[data-portion-picker]');
        const modes = box.querySelectorAll('[data-portion-mode]');
        const multipliers = box.querySelectorAll('[data-portion-mult]');

        if (!idField || !gramsField || !select || !units || !pickerBox) {
            return;
        }

        let portions = [];
        let lastFoodId = '';

        /** Gramos de la porción elegida, o 0 si no hay ninguna. */
        function portionGrams() {
            const chosen = portions.find(function (portion) {
                return String(portion.id) === select.value;
            });

            return chosen ? Number(chosen.grams) : 0;
        }

        /** Pasa la porción y el multiplicador a gramos, que es lo que se guarda. */
        function refresh() {
            const grams = portionGrams();
            const multiplier = Number(String(units.value).replace(',', '.')) || 0;

            if (grams <= 0 || multiplier <= 0) {
                hint.textContent = '';
                return;
            }

            const total = Math.round(grams * multiplier * 100) / 100;

            gramsField.value = total;
            hint.textContent = 'Son ' + num(total, total % 1 === 0 ? 0 : 1) + ' g.';
        }

        /** Cambia entre «Gramos» y «Porción». */
        function setMode(mode) {
            const isPortion = mode === 'portion';

            modes.forEach(function (button) {
                button.classList.toggle('is-active', button.getAttribute('data-portion-mode') === mode);
                button.setAttribute('aria-pressed', String(button.getAttribute('data-portion-mode') === mode));
            });

            pickerBox.hidden = !isPortion;

            // Fuera del modo porción no se manda ninguna: el servidor se
            // queda solo con los gramos.
            select.disabled = !isPortion;
            units.disabled = !isPortion;

            if (isPortion) {
                refresh();
            }
        }

        /** Pide las porciones del alimento elegido y monta el desplegable. */
        function load(foodId) {
            if (!foodId || foodId === lastFoodId) {
                return;
            }

            lastFoodId = foodId;

            window.Fuerzalia.apiFetch('/api/nutricion/porciones?alimento=' + encodeURIComponent(foodId))
                .then(function (data) {
                    portions = data.portions || [];

                    if (!portions.length) {
                        box.hidden = true;
                        setMode('grams');
                        return;
                    }

                    select.replaceChildren();

                    portions.forEach(function (portion) {
                        const option = document.createElement('option');
                        option.value = String(portion.id);
                        option.textContent = portion.label + ' (' + num(portion.grams, 0) + ' g)';
                        option.selected = !!portion.is_default;
                        select.appendChild(option);
                    });

                    box.hidden = false;
                    setMode('grams');
                })
                .catch(function () {
                    box.hidden = true;
                });
        }

        modes.forEach(function (button) {
            button.addEventListener('click', function () {
                setMode(button.getAttribute('data-portion-mode'));
            });
        });

        multipliers.forEach(function (button) {
            button.addEventListener('click', function () {
                units.value = button.getAttribute('data-portion-mult');
                refresh();
            });
        });

        select.addEventListener('change', refresh);
        units.addEventListener('input', refresh);

        // El buscador de nutrition.js rellena el campo oculto sin lanzar
        // ningún evento, así que se vigila con un observador de cambios.
        const observer = new MutationObserver(function () {
            load(idField.value);
        });

        observer.observe(idField, { attributes: true, attributeFilter: ['value'] });

        // Y, por si acaso, también al pinchar un resultado.
        picker.addEventListener('click', function () {
            window.setTimeout(function () { load(idField.value); }, 0);
        });

        setMode('grams');
    }

    function init() {
        if (!hasApi()) {
            return;
        }

        document.querySelectorAll('.food-picker').forEach(setupPortions);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

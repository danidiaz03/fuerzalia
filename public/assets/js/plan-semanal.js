/* =====================================================================
   Fuerzalia - Planificador semanal: arrastrar y soltar.

   Es un extra de escritorio. Toda la pantalla funciona sin esto: para
   mover algo en el móvil se quita de una casilla y se añade en otra con
   «Añadir aquí». Aquí solo se usa el arrastrar y soltar nativo del
   navegador (sin librerías) y, al soltar, se llama a la MISMA ruta que
   usaría el formulario.
   ===================================================================== */

(function () {
    'use strict';

    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
    }

    /**
     * En el móvil, un día cada vez: pestañas L M X J V S D. Empieza por el
     * día de la casilla que se está rellenando, por hoy o por el lunes.
     * En escritorio (≥ 900 px) se ven los siete y las pestañas se ocultan.
     */
    function setupTabs() {
        const tabs = document.querySelector('[data-plan-tabs]');
        const days = document.querySelectorAll('[data-plan-day]');
        if (!tabs || !days.length) {
            return;
        }
        const buttons = tabs.querySelectorAll('[data-plan-tab]');
        tabs.hidden = false;
        document.documentElement.classList.add('has-plan-tabs');

        function show(date) {
            buttons.forEach(function (button) {
                const on = button.getAttribute('data-plan-tab') === date;
                button.setAttribute('aria-selected', on ? 'true' : 'false');
                button.tabIndex = on ? 0 : -1;
            });
            days.forEach(function (day) {
                day.classList.toggle('is-current', day.getAttribute('data-plan-day') === date);
            });
        }

        buttons.forEach(function (button, i) {
            button.addEventListener('click', function () { show(button.getAttribute('data-plan-tab')); });
            button.addEventListener('keydown', function (event) {
                if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                    return;
                }
                const next = buttons[(i + (event.key === 'ArrowRight' ? 1 : buttons.length - 1)) % buttons.length];
                next.focus();
                show(next.getAttribute('data-plan-tab'));
            });
        });

        const params = new URLSearchParams(window.location.search);
        const today = document.querySelector('.plan-day--today');
        let start = params.get('dia');
        if (!start || !document.querySelector('[data-plan-day="' + start + '"]')) {
            start = today ? today.getAttribute('data-plan-day') : days[0].getAttribute('data-plan-day');
        }
        show(start);
    }

    function init() {
        setupTabs();

        const grid = document.querySelector('[data-plan-grid]');

        if (!grid || !hasApi()) {
            return;
        }

        let dragged = null;

        grid.addEventListener('dragstart', function (event) {
            const chip = event.target.closest('[data-plan-slot]');

            if (!chip) {
                return;
            }

            dragged = chip;
            chip.classList.add('is-dragging');

            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                // Firefox necesita que se escriba algo para empezar a arrastrar.
                event.dataTransfer.setData('text/plain', chip.getAttribute('data-plan-slot'));
            }
        });

        grid.addEventListener('dragend', function () {
            if (dragged) {
                dragged.classList.remove('is-dragging');
            }

            grid.querySelectorAll('.is-drop-target').forEach(function (cell) {
                cell.classList.remove('is-drop-target');
            });

            dragged = null;
        });

        grid.addEventListener('dragover', function (event) {
            const cell = event.target.closest('[data-plan-cell]');

            if (!cell || !dragged) {
                return;
            }

            event.preventDefault();

            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }

            cell.classList.add('is-drop-target');
        });

        grid.addEventListener('dragleave', function (event) {
            const cell = event.target.closest('[data-plan-cell]');

            if (cell) {
                cell.classList.remove('is-drop-target');
            }
        });

        grid.addEventListener('drop', function (event) {
            const cell = event.target.closest('[data-plan-cell]');

            if (!cell || !dragged) {
                return;
            }

            event.preventDefault();
            cell.classList.remove('is-drop-target');

            const slotId = dragged.getAttribute('data-plan-slot');
            const date = cell.getAttribute('data-date');
            const meal = cell.getAttribute('data-meal');

            // Soltar en la misma casilla no es mover nada.
            const origin = dragged.closest('[data-plan-cell]');

            if (origin === cell) {
                return;
            }

            // Se mueve en la pantalla al momento y se confirma con el
            // servidor; si falla, se recarga y vuelve a su sitio.
            const list = cell.querySelector('.plan-cell__list');

            if (list) {
                list.appendChild(dragged);
            } else {
                const fresh = document.createElement('ul');
                fresh.className = 'plan-cell__list';
                fresh.appendChild(dragged);
                const empty = cell.querySelector('.plan-cell__empty');

                if (empty) {
                    empty.replaceWith(fresh);
                } else {
                    cell.insertBefore(fresh, cell.querySelector('.plan-cell__add'));
                }
            }

            window.Fuerzalia.apiFetch('/nutricion/plan-semanal/casillas/' + slotId + '/mover', {
                method: 'POST',
                body: { plan_date: date, meal_type: meal }
            }).catch(function () {
                window.location.reload();
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

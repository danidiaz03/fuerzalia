/* =====================================================================
   Fuerzalia · «Patio» · pequeños comportamientos de las pantallas del
   gimnasio. Todo es mejora progresiva: sin JavaScript se ve la lista
   entera, todos los días de la rutina y el formulario tal cual.
   ===================================================================== */
(function () {
    'use strict';

    // -----------------------------------------------------------------
    // Fichas de filtro del historial (por día de rutina).
    // -----------------------------------------------------------------
    function setupFilters() {
        const bar = document.querySelector('[data-gy-filters]');
        if (!bar) { return; }
        const scope = bar.closest('[data-gy-filter-scope]') || document;
        const empty = scope.querySelector('[data-gy-filter-empty]');
        bar.hidden = false;

        bar.addEventListener('click', function (event) {
            const chip = event.target.closest('[data-gy-filter]');
            if (!chip) { return; }
            const want = chip.getAttribute('data-gy-filter');

            bar.querySelectorAll('[data-gy-filter]').forEach(function (c) {
                c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
            });

            let shown = 0;
            scope.querySelectorAll('[data-gy-group]').forEach(function (group) {
                let inGroup = 0;
                group.querySelectorAll('[data-gy-kind]').forEach(function (row) {
                    const ok = want === '' || row.getAttribute('data-gy-kind') === want;
                    row.hidden = !ok;
                    if (ok) { inGroup++; }
                });
                group.hidden = inGroup === 0;
                shown += inGroup;
            });
            if (empty) { empty.hidden = shown > 0; }
        });
    }

    // -----------------------------------------------------------------
    // Calendario del año: en el móvil se ven los últimos meses.
    // -----------------------------------------------------------------
    function setupHeatmap() {
        document.querySelectorAll('[data-gy-scroll-end]').forEach(function (box) {
            box.scrollLeft = box.scrollWidth;
        });
    }

    // -----------------------------------------------------------------
    // Pestañas de días del editor de rutina.
    // -----------------------------------------------------------------
    function setupDayTabs() {
        const tabs = document.querySelector('[data-gy-tabs]');
        if (!tabs) { return; }
        const buttons = Array.prototype.slice.call(tabs.querySelectorAll('[role="tab"]'));
        const panels = buttons.map(function (b) { return document.getElementById(b.getAttribute('aria-controls')); });
        if (!buttons.length) { return; }

        tabs.hidden = false;
        document.documentElement.classList.add('gy-has-tabs');

        function select(index, focus, remember) {
            buttons.forEach(function (b, i) {
                const on = i === index;
                b.setAttribute('aria-selected', on ? 'true' : 'false');
                b.tabIndex = on ? 0 : -1;
                if (panels[i]) { panels[i].hidden = !on; }
            });
            if (focus) { buttons[index].focus(); }
            const id = panels[index] ? panels[index].id : '';
            if (remember && id && window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#' + id);
            }
        }

        // La pestaña inicial: la del #dia-N de la dirección (al volver de
        // guardar) o la primera.
        let start = 0;
        const hash = window.location.hash.replace('#', '');
        panels.forEach(function (p, i) { if (p && p.id === hash) { start = i; } });
        select(start, false);
        // Con #dia-N el navegador salta al panel; mejor dejar a la vista las
        // pestañas, justo encima.
        if (hash && panels[start] && panels[start].id === hash) {
            const toTabs = function () {
                const top = tabs.getBoundingClientRect().top + window.pageYOffset - 16;
                window.scrollTo(0, Math.max(0, top));
            };
            window.addEventListener('load', function () { window.setTimeout(toTabs, 0); });
        }

        buttons.forEach(function (b, i) {
            b.addEventListener('click', function () { select(i, false, true); });
            b.addEventListener('keydown', function (event) {
                let next = null;
                if (event.key === 'ArrowRight') { next = (i + 1) % buttons.length; }
                if (event.key === 'ArrowLeft') { next = (i - 1 + buttons.length) % buttons.length; }
                if (event.key === 'Home') { next = 0; }
                if (event.key === 'End') { next = buttons.length - 1; }
                if (next !== null) { event.preventDefault(); select(next, true, true); }
            });
        });
    }

    // -----------------------------------------------------------------
    // Hoja «Añadir ejercicios»: buscar, filtrar por músculo y contar los
    // elegidos en el botón.
    // -----------------------------------------------------------------
    function normalize(text) {
        return String(text || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }

    function setupPickers() {
        document.querySelectorAll('[data-gy-picker]').forEach(function (picker) {
            const search = picker.querySelector('[data-gy-picker-search]');
            const chips = picker.querySelector('[data-gy-picker-groups]');
            const submit = picker.querySelector('[data-gy-picker-submit]');
            const list = picker.querySelector('[data-pick-list]');
            const empty = picker.querySelector('[data-gy-picker-empty]');
            let group = '';

            if (chips) { chips.hidden = false; }

            function apply() {
                const q = normalize(search ? search.value : '');
                let shown = 0;
                list.querySelectorAll('[data-pick-item]').forEach(function (item) {
                    const okText = q === '' || normalize(item.getAttribute('data-name')).indexOf(q) !== -1;
                    const okGroup = group === '' || item.getAttribute('data-group') === group;
                    item.hidden = !(okText && okGroup);
                    if (!item.hidden) { shown++; }
                });
                if (empty) { empty.hidden = shown > 0; }
            }

            function count() {
                if (!submit) { return; }
                const n = list.querySelectorAll('input[type="checkbox"]:checked').length;
                const label = submit.querySelector('[data-gy-picker-label]');
                submit.disabled = n === 0;
                if (label) {
                    label.textContent = n === 0
                        ? submit.getAttribute('data-empty')
                        : submit.getAttribute('data-template').replace('%n', String(n));
                }
            }

            if (search) { search.addEventListener('input', apply); }
            if (chips) {
                chips.addEventListener('click', function (event) {
                    const chip = event.target.closest('[data-group]');
                    if (!chip) { return; }
                    group = chip.getAttribute('data-group');
                    chips.querySelectorAll('[data-group]').forEach(function (c) {
                        c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
                    });
                    apply();
                });
            }
            list.addEventListener('change', count);
            // exercises.js mete aquí el ejercicio recién creado.
            list.addEventListener('gy:added', function () { apply(); count(); });
            count();
        });
    }

    // -----------------------------------------------------------------
    // Botones que imprimen la página (rutina en papel o en PDF).
    // -----------------------------------------------------------------
    function setupPrint() {
        document.querySelectorAll('[data-gy-print]').forEach(function (btn) {
            btn.hidden = false;
            btn.addEventListener('click', function () {
                const sheet = btn.closest('details');
                if (sheet) { sheet.open = false; }
                window.setTimeout(function () { window.print(); }, 50);
            });
        });
    }

    // -----------------------------------------------------------------
    // Cuadros de tiempo/cantidad con − y + (descanso del editor).
    // -----------------------------------------------------------------
    function setupSteppers() {
        document.querySelectorAll('[data-gy-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.getAttribute('aria-controls'));
                if (!input) { return; }
                const step = Number(btn.getAttribute('data-gy-step')) || 0;
                const min = input.min === '' ? -Infinity : Number(input.min);
                const max = input.max === '' ? Infinity : Number(input.max);
                const value = Math.min(max, Math.max(min, (Number(input.value) || 0) + step));
                input.value = String(value);
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
        document.querySelectorAll('[data-gy-preset]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.getAttribute('aria-controls'));
                if (!input) { return; }
                input.value = btn.getAttribute('data-gy-preset');
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    }

    // -----------------------------------------------------------------
    // «Guardar» que solo aparece cuando has cambiado algo del formulario.
    // -----------------------------------------------------------------
    function setupDirty() {
        document.querySelectorAll('form[data-gy-dirty]').forEach(function (form) {
            const save = form.querySelector('[data-gy-save]');
            if (!save) { return; }
            save.hidden = true;
            const show = function () { save.hidden = false; };
            form.addEventListener('input', show);
            form.addEventListener('change', show);
        });
    }

    function init() {
        setupDirty();
        setupFilters();
        setupHeatmap();
        setupDayTabs();
        setupPickers();
        setupPrint();
        setupSteppers();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

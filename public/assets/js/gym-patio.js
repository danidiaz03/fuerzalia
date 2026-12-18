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

    // -----------------------------------------------------------------
    // Ordenar los ejercicios de un día en el editor de rutina.
    //
    // - Arrastrando el asa (pointer events: dedo y ratón).
    // - Con el teclado: foco en el asa y flechas arriba/abajo.
    // - Con «Subir un puesto»/«Bajar un puesto» de la hoja del ejercicio,
    //   que sin JavaScript siguen siendo formularios normales.
    // El orden se guarda en POST /gym/dias/{id}/orden (con el token CSRF)
    // y el puesto nuevo se anuncia en una región aria-live.
    // -----------------------------------------------------------------
    function setupSortable() {
        const lists = document.querySelectorAll('[data-gy-sortable]');
        if (!lists.length) { return; }
        const live = document.querySelector('[data-gy-sort-live]');
        const F = window.Fuerzalia || {};
        const token = F.csrfToken || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

        function announce(text) {
            if (!live) { return; }
            live.textContent = '';
            window.setTimeout(function () { live.textContent = text; }, 30);
        }

        lists.forEach(function (list) {
            const url = list.getAttribute('data-url');
            let committed = null;   // último orden que el servidor ha aceptado
            let timer = null;

            function items() {
                return Array.prototype.filter.call(list.children, function (el) {
                    return el.hasAttribute('data-gy-sort-item');
                });
            }
            function order() {
                return items().map(function (el) { return el.getAttribute('data-gy-sort-item'); });
            }
            function nameOf(item) { return item.getAttribute('data-name') || ''; }

            function refresh() {
                const all = items();
                all.forEach(function (item, i) {
                    const n = item.querySelector('[data-gy-sort-n]');
                    if (n) { n.textContent = String(i + 1); }
                    const pos = item.querySelector('[data-gy-sort-pos]');
                    if (pos) { pos.textContent = String(i + 1); }
                    const grip = item.querySelector('[data-gy-grip]');
                    if (grip) { grip.setAttribute('aria-label', 'Mover ' + nameOf(item) + ', puesto ' + (i + 1) + ' de ' + all.length); }
                    const up = item.querySelector('[data-gy-move="up"]');
                    const down = item.querySelector('[data-gy-move="down"]');
                    if (up) { up.hidden = i === 0; }
                    if (down) { down.hidden = i === all.length - 1; }
                });
            }

            function placeAs(ids) {
                const byId = {};
                items().forEach(function (el) { byId[el.getAttribute('data-gy-sort-item')] = el; });
                const anchor = items().length ? items()[items().length - 1].nextSibling : null;
                ids.forEach(function (id) { if (byId[id]) { list.insertBefore(byId[id], anchor); } });
                refresh();
            }

            function save() {
                window.clearTimeout(timer);
                timer = window.setTimeout(send, 350);
            }

            function send() {
                const now = order();
                if (committed && now.join(',') === committed.join(',')) { return; }
                const body = new FormData();
                body.append('_token', token);
                now.forEach(function (id) { body.append('orden[]', id); });
                list.setAttribute('aria-busy', 'true');

                fetch(url, {
                    method: 'POST',
                    body: body,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': token }
                }).then(function (response) {
                    return response.json().catch(function () { return { ok: false }; }).then(function (data) {
                        if (!response.ok || !data || data.ok !== true) {
                            throw new Error((data && data.error) || 'No se ha podido guardar el orden.');
                        }
                    });
                }).then(function () {
                    committed = now;
                    list.removeAttribute('aria-busy');
                    // Las superseries dependen de qué ejercicios quedan
                    // seguidos: si las hay, se recarga para pintarlas bien
                    // (salvo que haya cambios sin guardar en las tarjetas).
                    const hasSuperset = items().some(function (el) { return el.getAttribute('data-ss'); });
                    const unsaved = list.querySelector('[data-gy-save]:not([hidden])');
                    if (hasSuperset && !unsaved) { window.location.reload(); }
                }).catch(function (error) {
                    list.removeAttribute('aria-busy');
                    if (committed) { placeAs(committed); }
                    const message = error && error.message && error.message !== 'Failed to fetch'
                        ? error.message
                        : 'Sin conexión: el orden no se ha guardado.';
                    announce(message);
                    if (typeof F.toast === 'function') { F.toast(message, { type: 'error' }); }
                });
            }

            function moved(item, focusGrip) {
                refresh();
                const all = items();
                announce(nameOf(item) + ': puesto ' + (all.indexOf(item) + 1) + ' de ' + all.length + '.');
                if (focusGrip) {
                    const grip = item.querySelector('[data-gy-grip]');
                    if (grip) { grip.focus(); }
                }
                save();
            }

            function step(item, delta) {
                const all = items();
                const i = all.indexOf(item);
                const j = i + delta;
                if (j < 0 || j >= all.length) { return false; }
                // Se mueve la vecina, no el ejercicio: así no pierde el foco
                // (ni la captura del puntero si se está arrastrando).
                if (delta < 0) {
                    list.insertBefore(all[j], item.nextSibling);
                } else {
                    list.insertBefore(all[j], item);
                }
                return true;
            }

            const all = items();
            if (all.length < 2) { return; }
            committed = order();
            list.classList.add('is-sortable');

            all.forEach(function (item) {
                const grip = item.querySelector('[data-gy-grip]');

                // «Subir»/«Bajar» de la hoja del ejercicio.
                item.querySelectorAll('form[data-gy-move]').forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        event.preventDefault();
                        const sheet = form.closest('details');
                        if (sheet) { sheet.open = false; }
                        if (step(item, form.getAttribute('data-gy-move') === 'up' ? -1 : 1)) {
                            moved(item, true);
                            if (!grip) { item.scrollIntoView({ block: 'nearest' }); }
                        }
                    });
                });

                if (!grip) { return; }
                grip.hidden = false;

                grip.addEventListener('keydown', function (event) {
                    let delta = 0;
                    if (event.key === 'ArrowUp') { delta = -1; }
                    if (event.key === 'ArrowDown') { delta = 1; }
                    if (!delta) { return; }
                    event.preventDefault();
                    if (step(item, delta)) { moved(item, true); }
                });

                // Arrastrar: el asa no deja que el navegador desplace la
                // página (touch-action: none en el CSS) y la tarjeta sigue al
                // dedo; al pasar la mitad de la vecina, se cambian de sitio.
                grip.addEventListener('pointerdown', function (event) {
                    if (event.button !== undefined && event.button !== 0) { return; }
                    event.preventDefault();
                    const before = order().join(',');
                    const startRect = item.getBoundingClientRect();
                    const grab = event.clientY - startRect.top;
                    let lastY = event.clientY;
                    let raf = 0;

                    try { grip.setPointerCapture(event.pointerId); } catch (e) { /* algunos navegadores antiguos */ }
                    item.classList.add('is-dragging');
                    list.classList.add('is-dragging');

                    function follow() {
                        item.style.transform = '';
                        const natural = item.getBoundingClientRect();
                        const top = lastY - grab;
                        const prev = item.previousElementSibling;
                        const next = item.nextElementSibling;
                        if (prev && prev.hasAttribute('data-gy-sort-item')) {
                            const r = prev.getBoundingClientRect();
                            if (top < r.top + r.height / 2) { step(item, -1); return follow(); }
                        }
                        if (next && next.hasAttribute('data-gy-sort-item')) {
                            const r = next.getBoundingClientRect();
                            if (top + natural.height > r.top + r.height / 2) { step(item, 1); return follow(); }
                        }
                        item.style.transform = 'translateY(' + Math.round(top - natural.top) + 'px)';
                    }

                    // Cerca del borde de la pantalla, la página se desplaza sola.
                    function edgeScroll() {
                        const edge = 72;
                        const h = window.innerHeight;
                        let dy = 0;
                        if (lastY < edge) { dy = -Math.ceil((edge - lastY) / 6); }
                        if (lastY > h - edge) { dy = Math.ceil((lastY - (h - edge)) / 6); }
                        if (dy) { window.scrollBy(0, dy); follow(); }
                        raf = window.requestAnimationFrame(edgeScroll);
                    }
                    raf = window.requestAnimationFrame(edgeScroll);

                    function onMove(e) { lastY = e.clientY; follow(); }
                    function onEnd() {
                        window.cancelAnimationFrame(raf);
                        window.removeEventListener('pointermove', onMove);
                        window.removeEventListener('pointerup', onEnd);
                        window.removeEventListener('pointercancel', onEnd);
                        item.style.transform = '';
                        item.classList.remove('is-dragging');
                        list.classList.remove('is-dragging');
                        if (order().join(',') !== before) {
                            moved(item, false);
                        }
                    }
                    window.addEventListener('pointermove', onMove);
                    window.addEventListener('pointerup', onEnd);
                    window.addEventListener('pointercancel', onEnd);
                });

                // Un toque sin arrastrar no hace nada: que no se abra nada ni salte el foco.
                grip.addEventListener('click', function (event) { event.preventDefault(); });
            });

            refresh();
        });
    }

    function init() {
        setupSortable();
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

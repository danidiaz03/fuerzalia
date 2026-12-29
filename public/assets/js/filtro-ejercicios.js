/* =====================================================================
   Fuerzalia - Buscar ejercicios por nombre, músculo y material.

   Es el mismo filtro en los tres sitios donde se elige un ejercicio: el
   catálogo (/gym/ejercicios), «Añadir ejercicio» del entreno
   (entreno-foco.js) y el editor de rutinas (gym-patio.js).

   La búsqueda es por palabras sueltas, sin acentos ni plurales, y mira
   también el músculo y el material: «sentadilla barra» o «espalda polea».
   Misma regla que Exercise::matches() en PHP.
   ===================================================================== */

(function () {
    'use strict';

    const SKIP = ['de', 'del', 'con', 'en', 'la', 'el', 'los', 'las', 'a', 'al', 'y', 'para', 'por'];

    function normalize(text) {
        return String(text || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, ' ').trim();
    }

    function words(text) {
        return normalize(text).split(' ').filter(function (w) {
            return w !== '' && SKIP.indexOf(w) < 0;
        }).map(function (w) {
            return w.length > 3 ? w.replace(/s$/, '') : w;
        });
    }

    /** ¿Están todas las palabras buscadas en el texto del ejercicio? */
    function textMatches(haystack, query) {
        const text = normalize(haystack);
        return words(query).every(function (w) { return text.indexOf(w) >= 0; });
    }

    /**
     * Conecta el buscador y las dos filas de fichas.
     *
     * @param {{search: HTMLInputElement, groups: HTMLElement, equipment: HTMLElement,
     *          items: function(): Array<{text:string, group:string, equipment:string}>,
     *          show: function(function(Object): boolean, Object): void}} o
     *        items() da los ejercicios de ahora; show() recibe el filtro y
     *        lo elegido y pinta el resultado.
     */
    function connect(o) {
        const state = { group: '', equipment: '' };

        function chips(row) {
            return row ? Array.prototype.slice.call(row.querySelectorAll('[data-value]')) : [];
        }

        function mark(row, value) {
            chips(row).forEach(function (chip) {
                const on = chip.getAttribute('data-value') === value;
                chip.classList.toggle('is-active', on);
                if (chip.tagName === 'A') {
                    if (on) { chip.setAttribute('aria-current', 'true'); } else { chip.removeAttribute('aria-current'); }
                } else {
                    chip.setAttribute('aria-pressed', on ? 'true' : 'false');
                }
            });
        }

        /** Solo se ofrecen fichas que llevan a algún ejercicio. */
        function offer(row, key, otherKey, items) {
            chips(row).forEach(function (chip) {
                const value = chip.getAttribute('data-value');
                chip.hidden = value !== '' && value !== state[key] && !items.some(function (it) {
                    return it[key] === value && (state[otherKey] === '' || it[otherKey] === state[otherKey]);
                });
            });
        }

        /** La ficha elegida siempre a la vista, aunque la fila se desplace. */
        function reveal(row) {
            const chosen = chips(row).filter(function (c) { return c.classList.contains('is-active'); })[0];
            if (!chosen || row.clientWidth === 0) { return; }
            const a = row.getBoundingClientRect();
            const b = chosen.getBoundingClientRect();
            if (b.left < a.left + 16) {
                row.scrollLeft -= a.left + 16 - b.left;
            } else if (b.right > a.right - 16) {
                row.scrollLeft += b.right - a.right + 16;
            }
        }

        function apply() {
            const query = o.search ? o.search.value : '';
            const items = o.items();
            mark(o.groups, state.group);
            mark(o.equipment, state.equipment);
            offer(o.groups, 'group', 'equipment', items);
            offer(o.equipment, 'equipment', 'group', items);
            reveal(o.groups);
            reveal(o.equipment);
            o.show(function (it) {
                return (state.group === '' || it.group === state.group)
                    && (state.equipment === '' || it.equipment === state.equipment)
                    && textMatches(it.text, query);
            }, { q: query.trim(), group: state.group, equipment: state.equipment });
        }

        function listen(row, key) {
            if (!row) { return; }
            row.addEventListener('click', function (event) {
                const chip = event.target.closest('[data-value]');
                if (!chip || event.metaKey || event.ctrlKey) { return; }
                event.preventDefault();
                const value = chip.getAttribute('data-value');
                // Tocar otra vez la elegida la quita.
                state[key] = state[key] === value ? '' : value;
                apply();
            });
        }

        listen(o.groups, 'group');
        listen(o.equipment, 'equipment');
        if (o.search) { o.search.addEventListener('input', apply); }

        return {
            apply: apply,
            state: state,
            clear: function () {
                state.group = '';
                state.equipment = '';
                if (o.search) { o.search.value = ''; }
                apply();
            }
        };
    }

    window.FuerzaliaFiltro = { connect: connect, textMatches: textMatches };

    // -----------------------------------------------------------------
    // El catálogo
    // -----------------------------------------------------------------
    function setupCatalogue() {
        const page = document.querySelector('[data-ex-catalogue]');
        if (!page) { return; }

        const form = page.querySelector('form');
        const search = form.querySelector('input[name="q"]');
        const count = page.querySelector('[data-ex-count]');
        const clear = page.querySelector('[data-ex-clear]');
        const empty = page.querySelector('[data-ex-empty]');
        const sections = Array.prototype.slice.call(page.querySelectorAll('[data-ex-section]'));
        const items = Array.prototype.slice.call(page.querySelectorAll('[data-ex-item]')).map(function (el) {
            return {
                el: el,
                text: el.getAttribute('data-text'),
                group: el.getAttribute('data-group'),
                equipment: el.getAttribute('data-equipment')
            };
        });

        const filter = connect({
            search: search,
            groups: page.querySelector('[data-ex-groups]'),
            equipment: page.querySelector('[data-ex-equipment]'),
            items: function () { return items; },
            show: function (matches, chosen) {
                let shown = 0;
                items.forEach(function (it) {
                    it.el.hidden = !matches(it);
                    if (!it.el.hidden) { shown += 1; }
                });
                sections.forEach(function (s) {
                    s.hidden = !s.querySelector('[data-ex-item]:not([hidden])');
                });
                count.textContent = shown === 1 ? '1 ejercicio' : shown + ' ejercicios';
                empty.hidden = shown > 0;
                clear.hidden = !(chosen.q || chosen.group || chosen.equipment);

                // La dirección guarda el filtro: vale para volver atrás y recargar.
                const url = new URL(window.location.href);
                [['q', chosen.q], ['grupo', chosen.group], ['material', chosen.equipment]].forEach(function (p) {
                    if (p[1]) { url.searchParams.set(p[0], p[1]); } else { url.searchParams.delete(p[0]); }
                });
                window.history.replaceState(window.history.state, '', url);
            }
        });

        filter.state.group = page.getAttribute('data-group') || '';
        filter.state.equipment = page.getAttribute('data-equipment') || '';
        filter.apply();

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            search.blur(); // cierra el teclado: el resultado ya está en pantalla
        });
        page.querySelectorAll('[data-ex-clear], [data-ex-clear-too]').forEach(function (btn) {
            btn.addEventListener('click', function (event) {
                event.preventDefault();
                filter.clear();
                search.focus({ preventScroll: true });
            });
        });

        // «Crearlo»: abre la hoja con lo que ya habías escrito y elegido.
        const create = page.querySelector('[data-ex-create]');
        const sheet = document.querySelector('[data-ex-create-sheet]');
        if (create && sheet) {
            create.hidden = false;
            create.addEventListener('click', function () {
                const name = sheet.querySelector('input[name="name"]');
                if (name.value === '') { name.value = search.value.trim(); }
                [['muscle_group', filter.state.group], ['equipment', filter.state.equipment]].forEach(function (p) {
                    const radio = p[1] ? sheet.querySelector('input[name="' + p[0] + '"][value="' + p[1] + '"]') : null;
                    if (radio) { radio.checked = true; }
                });
                sheet.open = true;
                name.focus();
            });
        }
    }

    /** Volver de la ficha al catálogo tal como estaba: filtro y altura. */
    function setupBack() {
        const back = document.querySelector('.page-head .back-link');
        if (!document.querySelector('.ext-side') || !back || !document.referrer) { return; }
        const from = new URL(document.referrer);
        const to = new URL(back.href);
        if (from.origin === to.origin && from.pathname === to.pathname && window.history.length > 1) {
            back.addEventListener('click', function (event) {
                event.preventDefault();
                window.history.back();
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        setupCatalogue();
        setupBack();
    });
})();

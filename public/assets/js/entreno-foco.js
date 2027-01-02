/**
 * Fuerzalia - Registrar un entreno «un ejercicio cada vez» (rediseño «Patio»).
 *
 * Encima de la página de siempre (que sin JavaScript sigue funcionando
 * igual) pinta:
 *   - en la cabecera propia del modo foco, el cronómetro y las fichas de
 *     los ejercicios (con ✓ los terminados); en escritorio, además, la
 *     lista de ejercicios a la izquierda;
 *   - del ejercicio que toca, las filas Serie · Antes · kg · Reps · ✓ con
 *     los estados hecha (verde), sin enviar (ámbar), actual (con el
 *     acento, editable) y pendiente. Las que faltan vienen rellenas (plan
 *     de progresión, sugerencia o lo de la última vez) y basta con ✓;
 *   - «Más opciones»: una hoja (<dialog>) con el esfuerzo de la próxima
 *     serie, la nota, cambiar el ejercicio, la técnica, los récords, los
 *     discos, la voz y el calentamiento;
 *   - el buscador de «Añadir ejercicio», el aviso sin conexión, la barra
 *     sobre el teclado del móvil y los atajos de teclado del escritorio.
 *
 * No guarda nada por su cuenta: cada ✓ rellena el formulario de series que
 * ya existe y lo envía, así que el envío por fetch, la cola sin conexión,
 * el temporizador de descanso, las superseries y «Deshacer» son los de
 * workout.js. Cuando workout.js vuelve a pintar la tabla de series, aquí se
 * redibujan las filas.
 */
(function () {
    'use strict';

    const root = document.documentElement;
    const SVG_NS = 'http://www.w3.org/2000/svg';

    /** Trazos de los iconos que se crean aquí (los mismos que icon() en PHP). */
    const PATHS = {
        check: 'M5 12.5l4.5 4.5L19 7.5',
        play: 'M8 5v14l11-7z',
        plus: 'M12 5v14M5 12h14',
        sliders: 'M4 7h10M18 7h2M4 17h2M10 17h10M14 5v4M8 15v4',
        x: 'M6 6l12 12M18 6L6 18',
        up: 'M12 19V5M6 11l6-6 6 6',
        info: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 11v5M12 8h.01',
        wifiOff: 'M3 3l18 18M8 8a5 5 0 0 0-1 0 4.5 4.5 0 0 0 0 9h10M14 6.4A6 6 0 0 1 20 12a4 4 0 0 1-.6 4.6',
        plates: 'M4 12h16M7 8v8M17 8v8M10 6v12M14 6v12',
        mic: 'M9 6a3 3 0 0 1 6 0v5a3 3 0 0 1-6 0zM5 11a7 7 0 0 0 14 0M12 18v3',
        flame: 'M12 21c-4 0-7-2.8-7-6.6 0-3 2-5.1 3.5-6.4.3 1.9 1.4 3 2.5 3 0-3.2 1.2-6.2 4-8 0 4.2 5 6.2 5 11.4 0 3.8-3.1 6.6-8 6.6z',
        chevron: 'M6 9l6 6 6-6'
    };

    function icon(name, size, filled) {
        const svg = document.createElementNS(SVG_NS, 'svg');
        const path = document.createElementNS(SVG_NS, 'path');
        svg.setAttribute('class', 'icon');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', String(size || 20));
        svg.setAttribute('height', String(size || 20));
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        if (filled) {
            svg.setAttribute('fill', 'currentColor');
        } else {
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', name === 'check' ? '2.6' : '1.9');
            svg.setAttribute('stroke-linecap', 'round');
            svg.setAttribute('stroke-linejoin', 'round');
        }
        path.setAttribute('d', PATHS[name] || '');
        svg.appendChild(path);
        return svg;
    }

    function num(value, decimals) {
        const n = Number(value);
        if (!Number.isFinite(n)) {
            return '';
        }
        return n.toLocaleString('es-ES', {
            minimumFractionDigits: 0,
            maximumFractionDigits: decimals === undefined ? 2 : decimals
        });
    }

    /**
     * Número de un texto en español («1.000,5 kg») o de un input («67.5»):
     * con coma, la coma es el decimal y los puntos son miles; sin coma, el
     * punto es el decimal (lo que devuelve un <input type="number">).
     */
    function parseNum(text) {
        let t = String(text || '').replace(/[^\d,.-]/g, '');
        t = t.indexOf(',') >= 0 ? t.replace(/\./g, '').replace(',', '.') : t;
        const n = parseFloat(t);
        return Number.isFinite(n) ? n : 0;
    }

    function inputValue(n) {
        return Number.isFinite(n) && n > 0 ? String(Math.round(n * 100) / 100) : '';
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined && text !== null) {
            node.textContent = text;
        }
        return node;
    }

    function readStore(key) {
        try { return window.sessionStorage.getItem(key); } catch (e) { return null; }
    }

    function writeStore(key, value) {
        try { window.sessionStorage.setItem(key, value); } catch (e) { /* sin almacenamiento */ }
    }

    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

    function scrollBehavior() {
        return reduceMotion ? 'auto' : 'smooth';
    }

    function setValue(input, value) {
        if (!input) {
            return;
        }
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    document.addEventListener('DOMContentLoaded', function () {
        const wk = document.querySelector('[data-wk]');
        if (!wk) {
            return;
        }

        const tools = document.querySelector('[data-workout-tools]');
        const header = document.querySelector('[data-workout-progress]');
        const blocks = Array.prototype.slice.call(document.querySelectorAll('.exercise-block[data-foco]'));
        const sessionId = tools ? (tools.getAttribute('data-session-id') || '0') : '0';
        const storeKey = 'fuerzalia-foco-' + sessionId;

        setupClock();
        setupOffline();
        setupFinish();
        setupAddExercise();

        // La vista «uno cada vez» solo con ejercicios.
        if (!tools || blocks.length === 0) {
            return;
        }

        root.classList.add('foco');

        // Estado por ejercicio: datos del servidor, valores tocados en las
        // filas que faltan, series de más añadidas a mano y lo elegido en
        // «Más opciones» para la próxima serie (esfuerzo, calentamiento).
        const state = new Map();
        blocks.forEach(function (block) {
            let data = {};
            try { data = JSON.parse(block.getAttribute('data-foco')) || {}; } catch (e) { data = {}; }
            state.set(block, { data: data, edits: {}, extra: 0, rpe: null, warm: false });
        });

        let current = 0;
        let justLogged = null;

        // -------------------------------------------------------------
        // Lectura de lo hecho: la tabla que pintan workout.js / PHP
        // -------------------------------------------------------------
        function doneSets(block) {
            const rows = block.querySelectorAll('[data-sets-container] tbody tr');
            const sets = [];

            rows.forEach(function (row) {
                const cells = row.querySelectorAll('td');
                if (cells.length < 3) {
                    return;
                }
                const delBtn = cells[5] ? cells[5].querySelector('[data-delete-set-id]') : null;
                sets.push({
                    row: row,
                    warmup: row.classList.contains('is-warmup'),
                    // Serie en la cola sin conexión (offline.js): id «pend-…».
                    pending: row.classList.contains('is-pending') ||
                        !!(delBtn && String(delBtn.getAttribute('data-delete-set-id')).indexOf('pend-') === 0),
                    w: parseNum(cells[1].textContent),
                    r: parseInt(String(cells[2].textContent).replace(/\D+/g, ''), 10) || 0,
                    del: cells[5] ? (delBtn || cells[5].querySelector('form')) : null
                });
            });

            return sets;
        }

        function workSets(block) {
            return doneSets(block).filter(function (s) { return !s.warmup; });
        }

        function isComplete(block) {
            const target = Number(state.get(block).data.target) || 0;
            return target > 0 && workSets(block).length >= target;
        }

        function blockName(block) {
            return block.getAttribute('data-exercise-name') || 'este ejercicio';
        }

        /** Valores propuestos para la serie de trabajo número «index» (0…). */
        function proposal(block, index) {
            const st = state.get(block);
            const d = st.data;
            const form = block.querySelector('[data-set-form]');
            const work = workSets(block);
            const lastDone = work[work.length - 1];

            if (st.edits[index]) {
                return st.edits[index];
            }
            if (d.plan && d.plan[index]) {
                return { w: d.plan[index].w, r: d.plan[index].r, amrap: !!d.plan[index].amrap };
            }
            // Repetir lo que acabas de hacer es lo más probable a mitad de ejercicio.
            if (lastDone) {
                return { w: lastDone.w, r: lastDone.r };
            }
            if (d.suggest) {
                return { w: d.suggest.w, r: d.suggest.r };
            }
            if (d.last && d.last[index]) {
                return { w: d.last[index].w, r: d.last[index].r };
            }
            if (d.last && d.last.length) {
                return { w: d.last[d.last.length - 1].w, r: d.last[d.last.length - 1].r };
            }

            const w = form ? parseNum(form.querySelector('input[name="weight_kg"]').value) : 0;
            const r = form ? parseInt(form.querySelector('input[name="reps"]').value, 10) || 0 : 0;
            return { w: w, r: r || d.repsMin || 10 };
        }

        // -------------------------------------------------------------
        // Textos del ejercicio
        // -------------------------------------------------------------
        function restText(seconds) {
            const s = Number(seconds) || 0;
            if (s >= 60) {
                const m = Math.floor(s / 60);
                const rest = s % 60;
                return rest === 0 ? m + ' min' : m + ':' + String(rest).padStart(2, '0') + ' min';
            }
            return s + ' s';
        }

        function metaText(d) {
            const parts = [];
            if (d.target) {
                let t = d.target + (d.target === 1 ? ' serie' : ' series');
                if (d.repsMin) {
                    t += ' de ' + (d.repsMax > d.repsMin ? d.repsMin + ' a ' + d.repsMax : d.repsMin);
                }
                parts.push(t);
            }
            if (d.rest) {
                parts.push('descanso de ' + restText(d.rest));
            }
            return parts.join(' · ');
        }

        /** «La última vez hiciste 4 × 8 con 80 kg. Hoy toca 82,5 kg.» */
        function tipText(d) {
            const last = d.last || [];
            const help = d.assisted ? ' de ayuda' : '';
            let lastText = '';
            if (last.length) {
                const same = last.every(function (s) { return s.w === last[0].w && s.r === last[0].r; });
                lastText = same
                    ? 'La última vez hiciste ' + last.length + ' × ' + last[0].r + (last[0].w > 0 ? ' con ' + num(last[0].w, 2) + ' kg' + help : '') + '.'
                    : 'La última vez: ' + last.slice(0, 4).map(function (s) { return num(s.w, 2) + ' × ' + s.r; }).join(', ') + (last.length > 4 ? '…' : '') + '.';
            }

            let today = '';
            let up = false;
            if (d.planText) {
                today = 'Hoy: ' + d.planText + '.';
            } else if (d.suggest) {
                up = d.suggest.action === 'increase';
                today = up
                    ? (d.assisted && d.suggest.w === 0 ? 'Hoy prueba sin ayuda.' : 'Hoy toca ' + num(d.suggest.w, 2) + ' kg' + help + '.')
                    : 'Hoy: ' + num(d.suggest.w, 2) + ' kg' + help + ' × ' + d.suggest.r + '.';
            }

            if (!lastText && !today) {
                return { text: d.assisted
                    ? 'Primera vez con este ejercicio: apunta los kilos de ayuda que pongas en la máquina. Cuanta menos ayuda, más difícil.'
                    : 'Primera vez con este ejercicio: apunta el peso con el que vayas cómodo.', strong: '', up: false };
            }
            return { text: lastText, strong: today, up: up };
        }

        /** «¡Sentadilla hecha! Las 4 series con 2,5 kg más que la última vez.» */
        function doneText(block) {
            const d = state.get(block).data;
            const work = workSets(block);
            if (d.assisted) {
                return doneAssistedText(block, work, d.last || []);
            }
            const best = work.reduce(function (m, s) { return Math.max(m, s.w); }, 0);
            const bestBefore = (d.last || []).reduce(function (m, s) { return Math.max(m, s.w); }, 0);
            let text = '¡' + blockName(block) + ', hecho! ' + (work.length === 1 ? 'La serie' : 'Las ' + work.length + ' series');
            if (bestBefore > 0 && best > bestBefore) {
                text += ' con ' + num(best - bestBefore, 2) + ' kg más que la última vez.';
            } else if (bestBefore > 0 && best === bestBefore) {
                text += ' con el mismo peso que la última vez.';
            } else {
                text += '.';
            }
            return text;
        }

        /** Lo mismo en una máquina asistida, donde mejorar es usar menos ayuda. */
        function doneAssistedText(block, work, last) {
            const least = function (sets) {
                return sets.reduce(function (m, s) { return Math.min(m, s.w); }, Infinity);
            };
            const diff = last.length && work.length ? least(last) - least(work) : -1;
            return '¡' + blockName(block) + ', hecho! ' + (work.length === 1 ? 'La serie' : 'Las ' + work.length + ' series') +
                (diff > 0 ? ' con ' + num(diff, 2) + ' kg menos de ayuda que la última vez.'
                    : (diff === 0 ? ' con la misma ayuda que la última vez.' : '.'));
        }

        // -------------------------------------------------------------
        // Panel de cada ejercicio
        // -------------------------------------------------------------
        function ensurePanel(block) {
            let panel = block.querySelector(':scope > .foco-panel');
            if (panel) {
                return panel;
            }

            const st = state.get(block);
            const d = st.data;
            panel = el('div', 'foco-panel');

            // Botón de la técnica junto al título.
            const head = block.querySelector('.exercise-block__head');
            if (head && !head.querySelector('.wk-techbtn')) {
                const tech = el('button', 'wk-techbtn');
                tech.type = 'button';
                tech.setAttribute('aria-label', 'Ver la técnica de ' + blockName(block));
                tech.appendChild(icon('play', 20, true));
                tech.addEventListener('click', function () { openOptions(block, 'technique'); });
                head.appendChild(tech);
            }

            const meta = metaText(d);
            if (meta) {
                panel.appendChild(el('p', 'foco-meta', meta));
            }
            if (d.superset) {
                panel.appendChild(el('p', 'foco-superset', d.superset));
            }

            const status = el('p', 'foco-done');
            status.setAttribute('role', 'status');
            status.hidden = true;
            panel.appendChild(status);

            const tip = tipText(d);
            const tipBox = el('p', 'foco-tip');
            tipBox.appendChild(icon(tip.up ? 'up' : 'info', 20));
            const tipText_ = el('span', 'foco-tip__text', tip.text + (tip.text && tip.strong ? ' ' : ''));
            if (tip.strong) {
                tipText_.appendChild(el('strong', null, tip.strong));
            }
            tipBox.appendChild(tipText_);
            panel.appendChild(tipBox);

            const table = el('div', 'foco-sets');
            table.setAttribute('role', 'table');
            table.setAttribute('aria-label', 'Series de ' + blockName(block));
            panel.appendChild(table);

            const actions = el('div', 'foco-actions');
            const add = el('button', 'foco-action');
            add.type = 'button';
            add.appendChild(icon('plus', 18));
            add.appendChild(document.createTextNode('Añadir serie'));
            add.addEventListener('click', function () {
                st.extra += 1;
                render(block);
                const inputs = table.querySelectorAll('.foco-row--todo input');
                if (inputs.length >= 2) {
                    inputs[inputs.length - 2].focus();
                }
            });
            const more = el('button', 'foco-action');
            more.type = 'button';
            more.setAttribute('aria-haspopup', 'dialog');
            more.setAttribute('aria-expanded', 'false');
            more.appendChild(icon('sliders', 18));
            more.appendChild(document.createTextNode('Más opciones'));
            more.addEventListener('click', function () { openOptions(block, null, more); });
            actions.appendChild(add);
            actions.appendChild(more);
            panel.appendChild(actions);

            const keys = el('p', 'foco-keys', 'Atajos de teclado: Intro marca la serie, Tab salta al siguiente campo, + y − cambian 2,5 kg (o 1 repetición) y ← → cambian de ejercicio.');
            panel.appendChild(keys);

            if (head && head.nextSibling) {
                head.parentNode.insertBefore(panel, head.nextSibling);
            } else {
                block.insertBefore(panel, block.firstChild);
            }

            return panel;
        }

        function headerRow(assisted) {
            const row = el('div', 'foco-row foco-row--head');
            row.setAttribute('role', 'row');
            ['Serie', 'Antes', assisted ? 'Ayuda' : 'kg', 'Reps', ''].forEach(function (label, i) {
                const cell = el('span', 'foco-cell' + (i === 1 ? ' foco-cell--before' : '') + (i === 2 || i === 3 ? ' foco-cell--c' : ''), label);
                cell.setAttribute('role', 'columnheader');
                if (i === 4) {
                    cell.textContent = '';
                    cell.appendChild(el('span', 'sr-only', 'Hecha'));
                }
                row.appendChild(cell);
            });
            return row;
        }

        function beforeText(block, workIndex) {
            const d = state.get(block).data;
            const prev = d.last && d.last[workIndex];
            return prev ? num(prev.w, 2) + ' × ' + prev.r : '—';
        }

        function cell(className, text, role) {
            const c = el('span', 'foco-cell ' + className, text);
            c.setAttribute('role', role || 'cell');
            return c;
        }

        function tickSvg() {
            return icon('check', 22);
        }

        function render(block) {
            const st = state.get(block);
            const panel = ensurePanel(block);
            const table = panel.querySelector('.foco-sets');
            const sets = doneSets(block);
            const target = Number(st.data.target) || 0;
            const work = sets.filter(function (s) { return !s.warmup; }).length;
            const pending = Math.max(0, target - work) + st.extra;
            const complete = target > 0 && work >= target;

            // Conservar el foco si se estaba escribiendo en una fila.
            const active = document.activeElement;
            const focusInfo = active && table.contains(active) && active.tagName === 'INPUT'
                ? { index: active.getAttribute('data-index'), field: active.getAttribute('data-field') }
                : null;

            table.textContent = '';
            table.appendChild(headerRow(st.data.assisted));

            let workIndex = 0;

            sets.forEach(function (set) {
                const n = set.warmup ? 'C' : String(workIndex + 1);
                const row = el('div', 'foco-row foco-row--done' + (set.warmup ? ' is-warmup' : '') + (set.pending ? ' is-unsent' : ''));
                row.setAttribute('role', 'row');
                const nCell = cell('foco-cell--n', n);
                if (set.pending) {
                    // Sin sitio para «Antes» (320 px): el aviso va junto al número.
                    const mini = el('span', 'foco-unsent-mini');
                    mini.appendChild(icon('wifiOff', 14));
                    mini.appendChild(el('span', 'sr-only', 'sin enviar'));
                    nCell.appendChild(mini);
                }
                row.appendChild(nCell);

                const before = cell('foco-cell--before', '');
                if (set.pending) {
                    before.classList.add('is-unsent');
                    before.appendChild(icon('wifiOff', 15));
                    before.appendChild(document.createTextNode('Sin enviar'));
                } else {
                    before.textContent = set.warmup ? 'Calent.' : beforeText(block, workIndex);
                }
                row.appendChild(before);
                row.appendChild(cell('foco-cell--val', num(set.w, 2)));
                row.appendChild(cell('foco-cell--val', String(set.r)));

                const act = cell('foco-cell--act', '');
                const tick = el('button', 'foco-tick is-done');
                tick.type = 'button';
                tick.appendChild(tickSvg());
                const label = set.warmup ? 'Serie de calentamiento hecha' : 'Serie ' + n + ' hecha';
                tick.setAttribute('aria-label', set.pending
                    ? label + ', pendiente de enviar. Tocar para quitarla'
                    : label + '. Tocar para desmarcar');
                if (set.del) {
                    tick.addEventListener('click', function () {
                        if (set.del.tagName === 'FORM') {
                            if (typeof set.del.requestSubmit === 'function') {
                                set.del.requestSubmit();
                            } else {
                                set.del.submit();
                            }
                        } else {
                            set.del.click();
                        }
                    });
                } else {
                    tick.disabled = true;
                }
                act.appendChild(tick);
                row.appendChild(act);
                table.appendChild(row);

                if (!set.warmup) {
                    workIndex += 1;
                }
            });

            for (let k = 0; k < pending; k++) {
                const index = workIndex + k;
                const p = proposal(block, index);
                const isNext = k === 0;
                const row = el('div', 'foco-row foco-row--todo' + (isNext ? ' is-next' : ''));
                row.setAttribute('role', 'row');
                row.appendChild(cell('foco-cell--n', String(index + 1)));
                row.appendChild(cell('foco-cell--before', beforeText(block, index)));

                const w = el('input', 'foco-input');
                w.type = 'text';
                w.inputMode = 'decimal';
                w.autocomplete = 'off';
                w.setAttribute('enterkeyhint', 'next');
                w.setAttribute('data-field', 'w');
                w.setAttribute('data-index', String(index));
                w.value = num(p.w, 2) === '0' ? '' : num(p.w, 2);
                w.placeholder = '0';
                w.setAttribute('aria-label', (st.data.assisted ? 'Kilos de ayuda de la serie ' : 'Kilos de la serie ') + (index + 1));

                const r = el('input', 'foco-input');
                r.type = 'text';
                r.inputMode = 'numeric';
                r.autocomplete = 'off';
                r.setAttribute('enterkeyhint', 'done');
                r.setAttribute('data-field', 'r');
                r.setAttribute('data-index', String(index));
                r.value = p.r ? String(p.r) : '';
                r.placeholder = '0';
                r.setAttribute('aria-label', 'Repeticiones de la serie ' + (index + 1) + (p.amrap ? ', todas las que puedas' : ''));

                const wCell = cell('foco-cell--in', '');
                wCell.appendChild(w);
                const rCell = cell('foco-cell--in' + (p.amrap ? ' is-amrap' : ''), '');
                rCell.appendChild(r);
                row.appendChild(wCell);
                row.appendChild(rCell);

                const remember = function () {
                    st.edits[index] = { w: parseNum(w.value), r: parseInt(r.value, 10) || 0, amrap: p.amrap };
                };
                w.addEventListener('input', remember);
                r.addEventListener('input', remember);

                const act = cell('foco-cell--act', '');
                const btn = el('button', 'foco-tick');
                btn.type = 'button';
                btn.setAttribute('aria-label', 'Marcar la serie ' + (index + 1) + ' como hecha');
                btn.appendChild(tickSvg());
                btn.addEventListener('click', function () {
                    logSet(block, row, btn, parseNum(w.value), parseInt(r.value, 10));
                });
                act.appendChild(btn);
                row.appendChild(act);

                [w, r].forEach(function (input) {
                    input.addEventListener('keydown', function (event) { onInputKey(event, block, row, btn, w, r); });
                    input.addEventListener('focus', function () {
                        row.classList.add('is-editing');
                        kbbar.show(block, row, input, btn, w, r);
                    });
                    input.addEventListener('blur', function () {
                        row.classList.remove('is-editing');
                        kbbar.hideSoon();
                    });
                });

                table.appendChild(row);
            }

            if (sets.length === 0 && pending === 0) {
                table.appendChild(el('p', 'foco-empty', 'Toca «Añadir serie» para apuntar la primera.'));
            }

            // Ejercicio completo: el aviso en verde y fuera la pista.
            const status = panel.querySelector('.foco-done');
            const tip = panel.querySelector('.foco-tip');
            status.hidden = !complete;
            if (complete) {
                status.textContent = '';
                const badge = el('span', 'foco-done__icon');
                badge.appendChild(icon('check', 16));
                status.appendChild(badge);
                status.appendChild(el('span', null, doneText(block)));
            }
            if (tip) {
                tip.hidden = complete;
            }

            if (focusInfo) {
                const again = table.querySelector('input[data-index="' + focusInfo.index + '"][data-field="' + focusInfo.field + '"]');
                if (again) {
                    again.focus({ preventScroll: true });
                }
            }

            updateChips();
            updateUnsent();
        }

        // -------------------------------------------------------------
        // Guardar una serie: el formulario de siempre, por workout.js
        // -------------------------------------------------------------
        function logSet(block, row, btn, weight, reps) {
            const form = block.querySelector('[data-set-form]');
            if (!form) {
                return;
            }
            if (!Number.isFinite(reps) || reps <= 0) {
                const repsInput = row.querySelectorAll('input')[1];
                if (repsInput) {
                    repsInput.focus();
                }
                return;
            }

            const st = state.get(block);
            syncing = true;
            const set = function (name, value) {
                const input = form.querySelector('[name="' + name + '"]');
                if (input) {
                    input.value = value;
                }
            };
            set('weight_kg', inputValue(weight) || '0');
            set('reps', String(reps));
            set('rpe', st.rpe === null ? '' : String(st.rpe));
            const warm = form.querySelector('[name="is_warmup"]');
            if (warm) {
                warm.checked = !!st.warm;
            }
            syncing = false;

            // Con las series objetivo ya hechas, esta es una de las añadidas a mano.
            const workDone = workSets(block).length;
            if (!st.warm && st.extra > 0 && workDone >= (Number(st.data.target) || 0)) {
                st.extra -= 1;
            }

            row.classList.add('is-saving');
            btn.disabled = true;
            btn.classList.add('is-pressed');
            justLogged = block;
            kbbar.hide();
            if (document.activeElement && row.contains(document.activeElement)) {
                document.activeElement.blur();
            }

            // El formulario está oculto: si el navegador rechaza un valor
            // (antes pasaba con 21,6 kg por el step), no enseña nada y la
            // serie se quedaba «pillada». Se dice aquí y se deja reintentar.
            const invalid = typeof form.checkValidity === 'function' && !form.checkValidity()
                ? form.querySelector(':invalid') : null;
            if (invalid) {
                row.classList.remove('is-saving');
                btn.disabled = false;
                btn.classList.remove('is-pressed');
                justLogged = null;
                if (window.Fuerzalia && typeof window.Fuerzalia.toast === 'function') {
                    window.Fuerzalia.toast('No se ha podido guardar: ' + (invalid.validationMessage || 'revisa los kilos y las repeticiones.'), { type: 'error' });
                }
                return;
            }

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }

            // Si el envío falla, workout.js lo dice bajo el formulario; aquí
            // se deja la fila como estaba para volver a intentarlo.
            window.setTimeout(function () {
                if (row.isConnected) {
                    row.classList.remove('is-saving');
                    btn.disabled = false;
                    const error = form.querySelector('[data-set-error]');
                    if (error && !error.hidden && window.Fuerzalia && typeof window.Fuerzalia.toast === 'function') {
                        window.Fuerzalia.toast(error.textContent, { type: 'error' });
                    }
                }
            }, 8000);
        }

        // workout.js redibuja la tabla al guardar, borrar o deshacer (y
        // offline.js la marca como pendiente): aquí se vuelve a pintar el
        // panel y, si el ejercicio se acaba de completar, se pasa al siguiente.
        blocks.forEach(function (block) {
            const container = block.querySelector('[data-sets-container]');
            if (!container) {
                return;
            }
            new MutationObserver(function () {
                const wasComplete = block.classList.contains('foco-was-complete');
                const logged = justLogged === block;
                if (logged) {
                    justLogged = null;
                    const st = state.get(block);
                    st.rpe = null;
                    st.warm = false;
                    st.edits = {};
                    syncOptions(block);
                }
                render(block);
                const complete = isComplete(block);
                block.classList.toggle('foco-was-complete', complete);

                if (logged) {
                    const fresh = block.querySelectorAll('.foco-row--done');
                    if (fresh.length && !reduceMotion) {
                        fresh[fresh.length - 1].classList.add('is-fresh');
                    }
                    closeOptions(block);
                    // En una superserie manda el encadenado de workout.js; con
                    // el descanso en marcha, su tarjeta «Siguiente ejercicio».
                    if (complete && !wasComplete && !block.hasAttribute('data-superset-group')) {
                        if (!root.classList.contains('has-rest-bar')) {
                            window.setTimeout(function () { showNextIncomplete(blocks.indexOf(block)); }, 900);
                        }
                    } else if (block.hasAttribute('data-superset-last')) {
                        // Vuelta de superserie cerrada: al primero del grupo que falte.
                        const group = block.getAttribute('data-superset-group');
                        const first = blocks.filter(function (b) {
                            return b.getAttribute('data-superset-group') === group && !isComplete(b);
                        })[0];
                        if (first) {
                            window.setTimeout(function () { show(blocks.indexOf(first), false); }, 400);
                        }
                    }
                }
            }).observe(container, { childList: true, subtree: true });
        });

        // Superseries y «Empezar ya» del descanso: workout.js pide ir a un ejercicio.
        document.addEventListener('fuerzalia:goto-block', function (event) {
            const index = blocks.indexOf(event.target);
            if (index >= 0) {
                show(index, true);
            }
        });

        // -------------------------------------------------------------
        // Teclado: Intro marca, + y − cambian el valor, ← → de ejercicio
        // -------------------------------------------------------------
        function bump(input, field, dir) {
            const step = field === 'w' ? 2.5 : 1;
            const value = Math.max(0, Math.round((parseNum(input.value) + dir * step) * 100) / 100);
            input.value = field === 'w' ? num(value, 2) : String(Math.round(value));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }

        function onInputKey(event, block, row, btn, w, r) {
            const field = event.target.getAttribute('data-field');
            if (event.key === 'Enter') {
                event.preventDefault();
                if (field === 'w' && coarse) {
                    r.focus();
                    r.select();
                } else {
                    logSet(block, row, btn, parseNum(w.value), parseInt(r.value, 10));
                }
            } else if (event.key === '+' || event.key === '-' || event.key === '−') {
                event.preventDefault();
                bump(event.target, field, event.key === '+' ? 1 : -1);
            } else if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                event.preventDefault();
                bump(event.target, field, event.key === 'ArrowUp' ? 1 : -1);
            }
        }

        document.addEventListener('keydown', function (event) {
            if (event.defaultPrevented || event.ctrlKey || event.metaKey) {
                return;
            }
            const t = event.target;
            const typing = t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable);
            if (typing && !event.altKey) {
                return;
            }
            if (document.querySelector('dialog[open], details.sheet[open]')) {
                return;
            }
            if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
                const to = current + (event.key === 'ArrowRight' ? 1 : -1);
                if (to >= 0 && to < blocks.length) {
                    event.preventDefault();
                    show(to, true);
                }
            }
        });

        // -------------------------------------------------------------
        // Barra sobre el teclado del móvil: −/+ y «Siguiente»
        // -------------------------------------------------------------
        const kbbar = (function () {
            const bar = document.querySelector('[data-wk-kbbar]');
            let hideTimer = null;
            let ctx = null;

            if (!bar || !coarse) {
                return { show: function () {}, hide: function () {}, hideSoon: function () {} };
            }

            const label = bar.querySelector('[data-wk-kbbar-label]');
            const minus = bar.querySelector('[data-wk-kbbar-step="-1"]');
            const plus = bar.querySelector('[data-wk-kbbar-step="1"]');
            const next = bar.querySelector('[data-wk-kbbar-next]');

            // Los botones no se quedan con el foco: el teclado sigue abierto.
            bar.addEventListener('pointerdown', function (event) {
                if (event.target.closest('button')) {
                    event.preventDefault();
                }
            });
            [minus, plus].forEach(function (b) {
                b.addEventListener('click', function () {
                    if (ctx) {
                        bump(ctx.input, ctx.field, Number(b.getAttribute('data-wk-kbbar-step')));
                    }
                });
            });
            next.addEventListener('click', function () {
                if (!ctx) {
                    return;
                }
                if (ctx.field === 'w') {
                    ctx.r.focus();
                    ctx.r.select();
                } else {
                    logSet(ctx.block, ctx.row, ctx.btn, parseNum(ctx.w.value), parseInt(ctx.r.value, 10));
                }
            });

            function show(block, row, input, btn, w, r) {
                window.clearTimeout(hideTimer);
                const field = input.getAttribute('data-field');
                const n = Number(input.getAttribute('data-index')) + 1;
                ctx = { block: block, row: row, input: input, btn: btn, w: w, r: r, field: field };
                label.textContent = 'Serie ' + n + ' · ' + (field === 'w' ? 'kilos' : 'repeticiones');
                minus.textContent = field === 'w' ? '−2,5' : '−1';
                plus.textContent = field === 'w' ? '+2,5' : '+1';
                minus.setAttribute('aria-label', field === 'w' ? 'Quitar 2,5 kilos' : 'Una repetición menos');
                plus.setAttribute('aria-label', field === 'w' ? 'Sumar 2,5 kilos' : 'Una repetición más');
                next.textContent = field === 'w' ? 'Siguiente' : 'Hecha';
                bar.hidden = false;
                root.classList.add('wk-has-kbbar');
                // La fila que editas sube sola y queda a la vista.
                window.setTimeout(function () {
                    if (row.isConnected) {
                        row.scrollIntoView({ behavior: scrollBehavior(), block: 'center' });
                    }
                }, 320);
            }

            function hide() {
                window.clearTimeout(hideTimer);
                bar.hidden = true;
                root.classList.remove('wk-has-kbbar');
                ctx = null;
            }

            function hideSoon() {
                window.clearTimeout(hideTimer);
                hideTimer = window.setTimeout(hide, 150);
            }

            return { show: show, hide: hide, hideSoon: hideSoon };
        })();

        // -------------------------------------------------------------
        // «Más opciones»: hoja con <dialog> dentro del propio bloque (así
        // workout.js sigue encontrando su ejercicio con closest()).
        // -------------------------------------------------------------
        let syncing = false;

        function optionRow(iconName, title, sub, filled) {
            const summary = el('summary', 'ex-option__summary');
            const ic = el('span', 'ex-option__icon');
            ic.setAttribute('aria-hidden', 'true');
            ic.appendChild(icon(iconName, 20, filled));
            const text = el('span', 'ex-option__text');
            text.appendChild(el('span', 'ex-option__title', title));
            const subEl = el('span', 'ex-option__sub', sub || '');
            subEl.hidden = !sub;
            text.appendChild(subEl);
            summary.appendChild(ic);
            summary.appendChild(text);
            return summary;
        }

        function ensureDialog(block) {
            let dialog = block.querySelector(':scope > dialog.wk-dialog');
            if (dialog) {
                return dialog;
            }

            const st = state.get(block);
            const form = block.querySelector('[data-set-form]');
            const titleId = 'opciones-' + (block.getAttribute('data-exercise-id') || '');

            dialog = el('dialog', 'wk-dialog');
            dialog.setAttribute('aria-labelledby', titleId);

            const panel = el('div', 'wk-dialog__panel');
            const handle = el('span', 'wk-dialog__handle');
            handle.setAttribute('aria-hidden', 'true');
            panel.appendChild(handle);

            const head = el('div', 'wk-sheet__head');
            const h = el('h2', 'wk-sheet__title', blockName(block));
            h.id = titleId;
            const close = el('button', 'wk-sheet__close');
            close.type = 'button';
            close.setAttribute('aria-label', 'Cerrar');
            close.appendChild(icon('x', 20));
            close.addEventListener('click', function () { closeOptions(block); });
            head.appendChild(h);
            head.appendChild(close);
            panel.appendChild(head);

            // Esfuerzo de la próxima serie (RPE), opcional.
            const effort = el('section', 'wk-effort');
            const effortTitle = el('h3', 'wk-effort__title', 'Esfuerzo de la próxima serie');
            effortTitle.id = titleId + '-rpe';
            effort.appendChild(effortTitle);
            const grid = el('div', 'wk-effort__grid');
            grid.setAttribute('role', 'radiogroup');
            grid.setAttribute('aria-labelledby', effortTitle.id);
            for (let i = 1; i <= 10; i++) {
                const b = el('button', 'wk-effort__opt', String(i));
                b.type = 'button';
                b.setAttribute('role', 'radio');
                b.setAttribute('aria-checked', 'false');
                b.setAttribute('data-rpe', String(i));
                b.addEventListener('click', function () {
                    st.rpe = st.rpe === i ? null : i;
                    syncOptions(block);
                });
                grid.appendChild(b);
            }
            effort.appendChild(grid);
            const legend = el('p', 'wk-effort__legend');
            legend.appendChild(el('span', null, '1 · muy fácil'));
            legend.appendChild(el('span', null, '8 · te quedaban 2'));
            legend.appendChild(el('span', null, '10 · al límite'));
            effort.appendChild(legend);
            effort.appendChild(el('p', 'wk-effort__hint', 'Opcional. Se guarda con la serie que marques ahora.'));
            panel.appendChild(effort);

            const list = el('div', 'wk-dialog__list');

            // Nota, cambiar, técnica y récords: los que pinta PHP.
            const options = block.querySelector('[data-ex-options]');
            if (options) {
                list.appendChild(options);
            }

            // Calcular los discos: el panel de workout.js, aquí dentro.
            const plates = form ? form.querySelector('.plates') : null;
            if (plates) {
                const det = el('details', 'tool ex-option ex-option--plates');
                det.appendChild(optionRow('plates', 'Calcular los discos', ''));
                const body = el('div', 'ex-option__body');
                body.appendChild(plates);
                det.appendChild(body);
                det.addEventListener('toggle', function () {
                    plates.hidden = !det.open;
                    if (det.open) {
                        syncFormFromRow(block);
                    }
                });
                list.appendChild(det);
            }

            // Calentamiento: la serie suelta y las aproximaciones propuestas.
            const warmDet = el('details', 'tool ex-option ex-option--warm');
            warmDet.appendChild(optionRow('flame', 'Añadir serie de calentamiento', 'No cuenta para el volumen ni los récords'));
            const warmBody = el('div', 'ex-option__body');
            const sw = el('label', 'switch');
            const swInput = el('input');
            swInput.type = 'checkbox';
            swInput.setAttribute('data-wk-warm', '');
            swInput.addEventListener('change', function () {
                st.warm = swInput.checked;
                syncOptions(block);
            });
            sw.appendChild(swInput);
            sw.appendChild(el('span', null, 'La próxima serie que marques es de calentamiento'));
            warmBody.appendChild(sw);
            const warmToggle = form ? form.querySelector('.warmup-toggle') : null;
            const warmPanel = form ? form.querySelector('.warmup') : null;
            if (warmToggle && warmPanel) {
                warmBody.appendChild(el('p', 'ex-option__note', 'O apunta de golpe las tres series de aproximación (40, 60 y 80 % del peso):'));
                warmBody.appendChild(warmToggle);
                warmBody.appendChild(warmPanel);
                warmDet.addEventListener('toggle', function () {
                    if (warmDet.open) {
                        syncFormFromRow(block);
                    }
                });
            }
            warmDet.appendChild(warmBody);
            list.appendChild(warmDet);

            // «Quitar de este entreno», siempre la última (workout.js la envía).
            const removeForm = options ? options.querySelector('[data-ex-remove]') : null;
            if (removeForm) {
                list.appendChild(removeForm);
            }

            panel.appendChild(list);
            dialog.appendChild(panel);

            // Cerrar tocando el fondo.
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    closeOptions(block);
                }
            });
            dialog.addEventListener('close', function () {
                const opener = block.querySelector('.foco-action[aria-haspopup]');
                if (opener) {
                    opener.setAttribute('aria-expanded', 'false');
                }
                root.classList.remove('wk-dialog-open');
            });

            block.appendChild(dialog);
            return dialog;
        }

        /** La voz (voz.js) llega después: su fila se añade al abrir. */
        function ensureVoiceRow(block, dialog) {
            if (dialog.querySelector('.ex-option--voice')) {
                return;
            }
            const form = block.querySelector('[data-set-form]');
            const slot = form ? form.querySelector('[data-voice-slot]') : null;
            if (!slot || !slot.querySelector('.voice-mic')) {
                return;
            }
            const det = el('details', 'tool ex-option ex-option--voice');
            det.appendChild(optionRow('mic', 'Dictar la serie por voz', '«Ochenta y dos y medio por ocho»'));
            const body = el('div', 'ex-option__body');
            body.appendChild(el('p', 'ex-option__note', 'Toca el micrófono y di el peso y las repeticiones. Revisa lo que ha entendido y toca «Añadir».'));
            body.appendChild(slot);
            det.appendChild(body);
            det.addEventListener('toggle', function () {
                if (det.open) {
                    syncFormFromRow(block);
                }
            });
            const list = dialog.querySelector('.wk-dialog__list');
            const warm = list.querySelector('.ex-option--warm');
            list.insertBefore(det, warm);
        }

        /** Esfuerzo y calentamiento elegidos, pintados en la hoja. */
        function syncOptions(block) {
            const dialog = block.querySelector(':scope > dialog.wk-dialog');
            if (!dialog) {
                return;
            }
            const st = state.get(block);
            dialog.querySelectorAll('[data-rpe]').forEach(function (b) {
                b.setAttribute('aria-checked', Number(b.getAttribute('data-rpe')) === st.rpe ? 'true' : 'false');
            });
            const warm = dialog.querySelector('[data-wk-warm]');
            if (warm) {
                warm.checked = !!st.warm;
            }
        }

        /** Copia al formulario oculto la fila actual (discos, voz, aproximaciones). */
        function syncFormFromRow(block) {
            const form = block.querySelector('[data-set-form]');
            const row = block.querySelector('.foco-row--todo.is-next');
            if (!form || !row) {
                return;
            }
            const inputs = row.querySelectorAll('input');
            syncing = true;
            setValue(form.querySelector('input[name="weight_kg"]'), inputValue(parseNum(inputs[0].value)) || '0');
            setValue(form.querySelector('input[name="reps"]'), String(parseInt(inputs[1].value, 10) || ''));
            syncing = false;
        }

        // Lo que se dicta por voz (u otra herramienta) va a la fila actual.
        blocks.forEach(function (block) {
            const form = block.querySelector('[data-set-form]');
            if (!form) {
                return;
            }
            form.addEventListener('input', function (event) {
                if (syncing || event.isTrusted) {
                    return;
                }
                const name = event.target.getAttribute('name');
                if (name !== 'weight_kg' && name !== 'reps' && name !== 'rpe') {
                    return;
                }
                const st = state.get(block);
                const index = workSets(block).length;
                const p = proposal(block, index);
                const w = parseNum(form.querySelector('input[name="weight_kg"]').value);
                const r = parseInt(form.querySelector('input[name="reps"]').value, 10) || p.r;
                st.edits[index] = { w: w, r: r, amrap: p.amrap };
                if (name === 'rpe') {
                    const rpe = parseNum(event.target.value);
                    st.rpe = rpe >= 1 && rpe <= 10 ? Math.round(rpe) : null;
                    syncOptions(block);
                }
                render(block);
            });
        });

        function openOptions(block, focus, opener) {
            const dialog = ensureDialog(block);
            ensureVoiceRow(block, dialog);
            syncOptions(block);
            syncFormFromRow(block);
            if (opener) {
                opener.setAttribute('aria-expanded', 'true');
            }
            if (typeof dialog.showModal === 'function') {
                if (!dialog.open) {
                    dialog.showModal();
                }
            } else {
                dialog.setAttribute('open', '');
            }
            root.classList.add('wk-dialog-open');
            if (focus === 'technique') {
                const tech = dialog.querySelector('[data-ex-technique]');
                if (tech) {
                    tech.open = true;
                    window.setTimeout(function () {
                        tech.scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
                    }, 60);
                    const summary = tech.querySelector('summary');
                    if (summary) {
                        summary.focus({ preventScroll: true });
                    }
                }
            }
        }

        function closeOptions(block) {
            const dialog = block.querySelector(':scope > dialog.wk-dialog');
            if (dialog && dialog.open) {
                if (typeof dialog.close === 'function') {
                    dialog.close();
                } else {
                    dialog.removeAttribute('open');
                }
            }
        }

        // -------------------------------------------------------------
        // Fichas de ejercicios (cabecera) y lista (escritorio)
        // -------------------------------------------------------------
        const chips = document.querySelector('[data-foco-chips]');
        const list = document.querySelector('[data-foco-list]');
        const chipButtons = [];
        const listButtons = [];

        blocks.forEach(function (block, i) {
            const name = blockName(block);
            if (chips) {
                const chip = el('button', 'foco-chip');
                chip.type = 'button';
                const ok = el('span', 'foco-chip__ok');
                ok.appendChild(icon('check', 16));
                chip.appendChild(ok);
                chip.appendChild(el('span', 'foco-chip__name', name));
                chip.addEventListener('click', function () { show(blocks.indexOf(block), true); });
                chips.appendChild(chip);
                chipButtons.push(chip);
            }
            if (list) {
                const item = el('button', 'wk-list__item');
                item.type = 'button';
                const text = el('span', 'wk-list__text');
                text.appendChild(el('span', 'wk-list__name', name));
                text.appendChild(el('span', 'wk-list__sub', ''));
                item.appendChild(text);
                const ok = el('span', 'wk-list__ok');
                ok.appendChild(icon('check', 18));
                item.appendChild(ok);
                item.addEventListener('click', function () { show(blocks.indexOf(block), true); });
                list.appendChild(item);
                listButtons.push(item);
            }
        });
        if (list) {
            const addBtn = el('button', 'wk-list__add');
            addBtn.type = 'button';
            addBtn.appendChild(icon('plus', 18));
            addBtn.appendChild(document.createTextNode('Añadir otro ejercicio'));
            addBtn.addEventListener('click', openAddSheet);
            list.appendChild(addBtn);
            list.hidden = false;
        }
        if (chips) {
            chips.hidden = false;
        }

        function updateStarted() {
            const any = blocks.some(function (b) { return doneSets(b).length > 0; });
            root.classList.toggle('foco-started', any);
        }

        function updateChips() {
            updateStarted();
            blocks.forEach(function (block, i) {
                const done = isComplete(block);
                const label = (i + 1) + '. ' + blockName(block) + (done ? ', terminado' : '') + (i === current ? ', ahora' : '');
                [chipButtons[i], listButtons[i]].forEach(function (b) {
                    if (!b) {
                        return;
                    }
                    b.classList.toggle('is-current', i === current);
                    b.classList.toggle('is-done', done);
                    b.setAttribute('aria-current', i === current ? 'step' : 'false');
                    b.setAttribute('aria-label', label);
                });
                if (listButtons[i]) {
                    const target = Number(state.get(block).data.target) || 0;
                    const work = workSets(block).length;
                    let sub;
                    if (done) {
                        sub = 'Hecho · ' + work + (work === 1 ? ' serie' : ' series');
                    } else if (target > 0) {
                        sub = work > 0 ? work + ' de ' + target + ' series' : target + (target === 1 ? ' serie' : ' series');
                    } else {
                        sub = work > 0 ? work + (work === 1 ? ' serie' : ' series') : 'Sin series previstas';
                    }
                    listButtons[i].querySelector('.wk-list__sub').textContent = sub;
                }
            });
        }

        // «Ver la técnica» del lateral de escritorio: la del ejercicio actual.
        const techCard = document.querySelector('[data-wk-tech]');
        if (techCard) {
            techCard.hidden = false;
            techCard.addEventListener('click', function () { openOptions(blocks[current], 'technique'); });
        }

        function show(index, scroll) {
            if (index < 0 || index >= blocks.length) {
                if (index >= blocks.length) {
                    openFinish();
                }
                return;
            }
            current = index;
            blocks.forEach(function (block, i) {
                block.classList.toggle('is-shown', i === index);
            });
            writeStore(storeKey, String(index));
            updateChips();

            if (techCard) {
                techCard.querySelector('[data-wk-tech-name]').textContent = blockName(blocks[index]);
            }

            const chip = chipButtons[index];
            if (chip && chips && chips.offsetParent !== null) {
                const left = chip.offsetLeft - (chips.clientWidth - chip.offsetWidth) / 2;
                chips.scrollTo({ left: Math.max(0, left), behavior: scrollBehavior() });
            }
            if (scroll) {
                const top = blocks[index].getBoundingClientRect().top + window.scrollY - (header ? header.offsetHeight : 0) - 12;
                if (window.scrollY > top) {
                    window.scrollTo({ top: Math.max(0, top), behavior: scrollBehavior() });
                }
            }
        }

        // «Quitar de este entreno» sin conexión (workout.js): el ejercicio
        // sale de la pantalla ya, sin esperar a recargar. Con red, la página
        // se recarga y esto no hace falta.
        document.addEventListener('fuerzalia:block-removed', function (event) {
            const block = event.target;
            const index = blocks.indexOf(block);
            if (index < 0) {
                return;
            }
            closeOptions(block);
            blocks.splice(index, 1);
            state.delete(block);
            [chipButtons, listButtons].forEach(function (buttons) {
                if (buttons[index]) {
                    buttons[index].remove();
                    buttons.splice(index, 1);
                }
            });
            block.remove();
            if (blocks.length === 0) {
                root.classList.remove('foco');
                return;
            }
            show(Math.min(index, blocks.length - 1), true);
        });

        function showNextIncomplete(from) {
            for (let i = 1; i <= blocks.length; i++) {
                const j = (from + i) % blocks.length;
                if (!isComplete(blocks[j])) {
                    show(j, true);
                    return;
                }
            }
            // Todo hecho: se queda en el último (workout.js ya avisa con «Terminar»).
        }

        // -------------------------------------------------------------
        // Series sin enviar (cola de offline.js)
        // -------------------------------------------------------------
        function updateUnsent() {
            const box = document.querySelector('[data-wk-unsent]');
            if (!box) {
                return;
            }
            const n = document.querySelectorAll('.exercise-block [data-delete-set-id^="pend-"]').length;
            box.hidden = n === 0;
            box.querySelector('[data-wk-unsent-n]').textContent = String(n);
        }

        // -------------------------------------------------------------
        // Arranque
        // -------------------------------------------------------------
        blocks.forEach(function (block) {
            render(block);
            block.classList.toggle('foco-was-complete', isComplete(block));
        });

        const stored = parseInt(readStore(storeKey), 10);
        let start = Number.isFinite(stored) && stored >= 0 && stored < blocks.length ? stored : -1;
        if (location.hash.indexOf('#ej-') === 0) {
            const target = document.getElementById(location.hash.slice(1));
            if (target && blocks.indexOf(target) >= 0) {
                start = blocks.indexOf(target);
            }
        }
        if (start < 0) {
            start = blocks.findIndex(function (b) { return !isComplete(b); });
            if (start < 0) {
                start = 0;
            }
        }
        show(start, false);
    });

    // -----------------------------------------------------------------
    // Cronómetro del entreno (cabecera)
    // -----------------------------------------------------------------
    function setupClock() {
        const clock = document.querySelector('[data-foco-clock]');
        const header = document.querySelector('[data-workout-progress]');
        const tools = document.querySelector('[data-workout-tools]');
        if (!clock || !header) {
            return;
        }
        const started = Number(header.getAttribute('data-started-at')) || 0;
        if (started <= 0) {
            clock.hidden = true;
            return;
        }
        const serverNow = Number(tools && tools.getAttribute('data-server-now')) || Math.floor(Date.now() / 1000);
        const loaded = Date.now();
        const tick = function () {
            const s = Math.max(0, Math.floor(serverNow - started + (Date.now() - loaded) / 1000));
            const h = Math.floor(s / 3600);
            const m = Math.floor((s % 3600) / 60);
            const sec = s % 60;
            clock.textContent = (h > 0 ? h + ':' : '') + String(m).padStart(2, '0') + ':' + String(sec).padStart(2, '0');
        };
        tick();
        window.setInterval(tick, 1000);
    }

    // -----------------------------------------------------------------
    // Sin conexión: aviso arriba mientras no haya red
    // -----------------------------------------------------------------
    function setupOffline() {
        const box = document.querySelector('[data-wk-offline]');
        if (!box) {
            return;
        }
        const paint = function () {
            box.hidden = navigator.onLine !== false;
            root.classList.toggle('wk-is-offline', navigator.onLine === false);
        };
        window.addEventListener('online', paint);
        window.addEventListener('offline', paint);
        window.addEventListener('online', waitForQueue);
        // La cola ya se ha enviado (también al abrir la página): se ponen
        // las series de verdad en lugar de las «sin enviar».
        document.addEventListener('fuerzalia:cola-enviada', refreshSets);
        paint();
    }

    /**
     * Vuelve la red: offline.js manda la cola, pero las filas que pintó
     * mientras tanto siguen con su id inventado («pend-…»). Cuando la cola
     * ya no tiene esas series, se piden las series de verdad a esta misma
     * página y se ponen en su tabla (entreno-foco.js las vuelve a pintar).
     */
    function waitForQueue() {
        const offline = window.Fuerzalia && window.Fuerzalia.offline;
        if (!offline || typeof offline.cola !== 'function' || !window.fetch || !window.DOMParser) {
            return;
        }
        let tries = 0;
        const check = function () {
            const pend = Array.prototype.map.call(
                document.querySelectorAll('.exercise-block [data-delete-set-id^="pend-"]'),
                function (b) { return b.getAttribute('data-delete-set-id'); }
            );
            if (pend.length === 0 || navigator.onLine === false) {
                return;
            }
            offline.cola().then(function (items) {
                const queued = (items || []).some(function (it) {
                    return pend.indexOf(String(it.id)) >= 0 && !it.rechazada;
                });
                if (queued && ++tries < 20) {
                    window.setTimeout(check, 1500);
                } else if (!queued) {
                    refreshSets();
                }
            }).catch(function () { /* sin cola legible: se queda como está */ });
        };
        window.setTimeout(check, 1200);
    }

    function refreshSets() {
        window.fetch(window.location.pathname, { credentials: 'same-origin', headers: { Accept: 'text/html' } })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(new Error('http')); })
            .then(function (html) {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                document.querySelectorAll('.exercise-block[data-exercise-id]').forEach(function (block) {
                    const id = block.getAttribute('data-exercise-id');
                    const fresh = doc.querySelector('.exercise-block[data-exercise-id="' + id + '"] [data-sets-container]');
                    const mine = block.querySelector('[data-sets-container]');
                    if (!fresh || !mine) {
                        return;
                    }
                    // Los borrados van por fetch (workout.js escucha estos botones).
                    fresh.querySelectorAll('form[data-delete-set]').forEach(function (form) {
                        const m = (form.getAttribute('action') || '').match(/\/gym\/series\/([^/]+)\/borrar/);
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn-link btn-link--danger';
                        btn.setAttribute('aria-label', 'Borrar serie');
                        btn.setAttribute('data-delete-set-id', m ? m[1] : '');
                        btn.textContent = '×';
                        form.replaceWith(btn);
                    });
                    if (mine.innerHTML !== fresh.innerHTML) {
                        mine.innerHTML = fresh.innerHTML;
                    }
                });
            })
            .catch(function () { /* se pondrá al día al recargar */ });
    }

    // -----------------------------------------------------------------
    // Terminar: el botón de la cabecera abre la hoja
    // -----------------------------------------------------------------
    function openFinish() {
        const sheet = document.querySelector('[data-wk-finish-sheet]');
        if (!sheet) {
            return;
        }
        const lead = sheet.querySelector('[data-wk-finish-lead]');
        const header = document.querySelector('[data-workout-progress]');
        if (lead && header) {
            const done = parseInt((header.querySelector('[data-summary="sets"]') || {}).textContent, 10) || 0;
            const planned = parseInt((header.querySelector('[data-progress-planned]') || {}).textContent, 10) || 0;
            const left = Math.max(0, planned - done);
            lead.textContent = left > 0
                ? 'Te ' + (left === 1 ? 'queda 1 serie' : 'quedan ' + left + ' series') + ' de las previstas. Puedes terminar igualmente: al terminar verás el resumen.'
                : (done > 0 ? '¡Todas las series hechas! Al terminar verás el resumen con tus cifras y tus récords.' : 'Aún no has marcado ninguna serie. Si terminas ahora, el entreno se guarda vacío.');
        }
        sheet.open = true;
        if (!window.matchMedia('(max-width: 767px)').matches) {
            sheet.scrollIntoView({ behavior: scrollBehavior(), block: 'center' });
        }
    }

    function setupFinish() {
        document.querySelectorAll('[data-wk-finish]').forEach(function (btn) {
            btn.addEventListener('click', function (event) {
                event.preventDefault();
                openFinish();
            });
        });
        // El aviso «¡Todas las series hechas!» de workout.js también lleva aquí.
        const sheet = document.querySelector('[data-wk-finish-sheet]');
        if (sheet) {
            sheet.addEventListener('toggle', function () {
                if (sheet.open) {
                    const lead = sheet.querySelector('[data-wk-finish-lead]');
                    if (lead && !lead.hasAttribute('data-filled')) {
                        lead.setAttribute('data-filled', '');
                    }
                }
            });
        }
    }

    // -----------------------------------------------------------------
    // Añadir ejercicio: buscador y fichas por músculo sobre el selector
    // -----------------------------------------------------------------
    function openAddSheet() {
        const sheet = document.querySelector('[data-wk-add]');
        if (!sheet) {
            return;
        }
        sheet.open = true;
        if (!window.matchMedia('(max-width: 767px)').matches) {
            sheet.scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
            const q = sheet.querySelector('[data-wk-pick-q]');
            if (q) {
                q.focus({ preventScroll: true });
            }
        }
    }

    function setupAddExercise() {
        const sheet = document.querySelector('[data-wk-add]');
        const pick = sheet ? sheet.querySelector('[data-wk-pick]') : null;
        const form = sheet ? sheet.querySelector('[data-wk-add-form]') : null;
        const select = form ? form.querySelector('select[name="exercise_id"]') : null;
        if (!sheet || !pick || !form || !select) {
            return;
        }

        document.querySelectorAll('[data-wk-add-open]').forEach(function (btn) {
            btn.addEventListener('click', function (event) {
                event.preventDefault();
                openAddSheet();
            });
        });

        const q = pick.querySelector('[data-wk-pick-q]');
        const groupsBox = pick.querySelector('[data-wk-pick-groups]');
        const listBox = pick.querySelector('[data-wk-pick-list]');
        const none = pick.querySelector('[data-wk-pick-none]');
        const chosen = form.querySelector('[data-wk-add-chosen]');
        const selectField = form.querySelector('[data-wk-add-select]');
        const setFields = form.querySelector('[data-wk-add-set]');
        const submit = form.querySelector('[data-wk-add-submit]');
        const equipBox = pick.querySelector('[data-wk-pick-equipment]');

        function items() {
            const out = [];
            select.querySelectorAll('optgroup').forEach(function (g) {
                g.querySelectorAll('option').forEach(function (o) {
                    const material = o.getAttribute('data-equipment-label') || '';
                    const sub = g.label + (material ? ' · ' + material.toLowerCase() : '');
                    out.push({
                        id: o.value,
                        name: o.textContent,
                        sub: sub,
                        text: o.textContent + ' ' + sub,
                        group: g.getAttribute('data-group') || '',
                        equipment: o.getAttribute('data-equipment') || ''
                    });
                });
            });
            return out;
        }

        /** Fichas de una fila, a partir de pares [valor, texto]. */
        function buildChips(box, pairs) {
            box.textContent = '';
            pairs.forEach(function (pair) {
                const b = el('button', 'wk-pick__group', pair[1]);
                b.type = 'button';
                b.setAttribute('data-value', pair[0]);
                box.appendChild(b);
            });
        }

        function buildFilters() {
            const groups = [['', 'Todos los músculos']];
            const materials = [['', 'Todo el material']];
            select.querySelectorAll('optgroup').forEach(function (g) {
                groups.push([g.getAttribute('data-group') || '', g.label]);
            });
            select.querySelectorAll('option[data-equipment]').forEach(function (o) {
                const key = o.getAttribute('data-equipment');
                if (!materials.some(function (m) { return m[0] === key; })) {
                    materials.push([key, o.getAttribute('data-equipment-label')]);
                }
            });
            // Mismo orden que Exercise::EQUIPMENT.
            const order = ['', 'barbell', 'dumbbell', 'machine', 'cable', 'bodyweight', 'kettlebell', 'band', 'other'];
            materials.sort(function (a, b) { return order.indexOf(a[0]) - order.indexOf(b[0]); });
            buildChips(groupsBox, groups);
            buildChips(equipBox, materials);
        }

        function paint(matches) {
            listBox.textContent = '';
            const found = items().filter(matches);
            found.forEach(function (it) {
                const li = el('li', 'wk-pick__item');
                const t = el('span', 'wk-pick__text');
                t.appendChild(el('span', 'wk-pick__name', it.name));
                t.appendChild(el('span', 'wk-pick__sub', it.sub));
                li.appendChild(t);
                const b = el('button', 'wk-pick__add');
                b.type = 'button';
                b.setAttribute('aria-label', 'Añadir ' + it.name);
                b.appendChild(icon('plus', 20));
                b.addEventListener('click', function () { choose(it.id); });
                li.appendChild(b);
                listBox.appendChild(li);
            });
            none.hidden = found.length > 0;
        }

        function setStep(isChosen) {
            pick.hidden = isChosen;
            chosen.hidden = !isChosen;
            setFields.hidden = !isChosen;
            submit.hidden = !isChosen;
            selectField.hidden = true;
            const quick = sheet.querySelector('[data-quick-exercise]');
            if (quick) {
                quick.hidden = isChosen;
            }
        }

        function choose(id) {
            select.value = id;
            const option = select.querySelector('option[value="' + String(id).replace(/"/g, '') + '"]');
            const name = option ? option.textContent : '';
            const kgLabel = form.querySelector('[data-wk-add-kg]');
            if (kgLabel) {
                kgLabel.textContent = option && option.hasAttribute('data-assisted') ? 'Kilos de ayuda' : 'Kilos';
            }
            chosen.textContent = '';
            chosen.appendChild(el('span', 'wk-add__chosen-label', 'Primera serie de'));
            chosen.appendChild(el('strong', 'wk-add__chosen-name', name));
            const change = el('button', 'wk-add__change', 'Elegir otro');
            change.type = 'button';
            change.addEventListener('click', function () {
                setStep(false);
                q.focus();
            });
            chosen.appendChild(change);
            setStep(true);
            const reps = form.querySelector('input[name="reps"]');
            if (reps) {
                window.setTimeout(function () { reps.focus(); reps.select(); }, 50);
            }
        }

        // El ejercicio creado al vuelo (exercises.js) queda elegido.
        select.addEventListener('change', function () {
            if (select.value) {
                choose(select.value);
            }
        });

        buildFilters();
        window.FuerzaliaFiltro.connect({
            search: q, groups: groupsBox, equipment: equipBox, items: items, show: paint
        }).apply();
        setStep(false);
    }
})();

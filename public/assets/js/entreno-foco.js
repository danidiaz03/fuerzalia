/**
 * Fuerzalia - Registrar un entreno «un ejercicio cada vez».
 *
 * Encima de la página de siempre (que sin JavaScript sigue funcionando
 * igual) pinta:
 *   - arriba, el cronómetro del entreno y las fichas de los ejercicios
 *     (con ✓ los terminados) para saltar de uno a otro;
 *   - del ejercicio que toca, una tabla de series como en las apps de
 *     gimnasio: SERIE · ANTES · KG · REP. · ✓. Las que faltan vienen
 *     rellenas (plan de progresión, sugerencia o lo de la última vez) y
 *     basta con tocar ✓;
 *   - «Siguiente ejercicio» y, al completar uno, salto solo al siguiente.
 *
 * No guarda nada por su cuenta: cada ✓ rellena el formulario de series que
 * ya existe y lo envía, así que el envío por fetch, la cola sin conexión,
 * el temporizador de descanso, las superseries y «Deshacer» son los de
 * workout.js. Cuando workout.js vuelve a pintar la tabla de series, aquí se
 * redibuja la tabla nueva.
 *
 * Todo lo demás del ejercicio (nota, cambiar, técnica, discos, esfuerzo,
 * series de aproximación, voz) sigue en «Más».
 */
(function () {
    'use strict';

    const root = document.documentElement;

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
        if (text !== undefined) {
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

    document.addEventListener('DOMContentLoaded', function () {
        const tools = document.querySelector('[data-workout-tools]');
        const blocks = Array.prototype.slice.call(document.querySelectorAll('.exercise-block[data-foco]'));

        // Solo con el entreno abierto y con ejercicios.
        if (!tools || blocks.length === 0) {
            return;
        }

        root.classList.add('foco');

        // El interruptor del temporizador baja junto a «Terminar»: arriba
        // solo queda lo que hace falta entre serie y serie.
        const finishCard = document.getElementById('terminar');
        if (finishCard && tools.parentNode) {
            tools.classList.add('foco-tools');
            finishCard.insertBefore(tools, finishCard.firstChild);
        }

        const sessionId = tools.getAttribute('data-session-id') || '0';
        const storeKey = 'fuerzalia-foco-' + sessionId;
        const progress = document.querySelector('[data-workout-progress]');

        // Estado por ejercicio: datos del servidor, valores tocados en las
        // filas que faltan y series de más añadidas a mano.
        const state = new Map();
        blocks.forEach(function (block) {
            let data = {};
            try { data = JSON.parse(block.getAttribute('data-foco')) || {}; } catch (e) { data = {}; }
            state.set(block, { data: data, edits: {}, extra: 0 });
        });

        let current = 0;

        // -------------------------------------------------------------
        // Lectura de lo hecho: la tabla que pinta workout.js / PHP
        // -------------------------------------------------------------
        function doneSets(block) {
            const rows = block.querySelectorAll('[data-sets-container] tbody tr');
            const sets = [];

            rows.forEach(function (row) {
                const cells = row.querySelectorAll('td');
                if (cells.length < 3) {
                    return;
                }
                sets.push({
                    row: row,
                    warmup: row.classList.contains('is-warmup'),
                    w: parseNum(cells[1].textContent),
                    r: parseInt(String(cells[2].textContent).replace(/\D+/g, ''), 10) || 0,
                    del: cells[5] ? (cells[5].querySelector('[data-delete-set-id]') || cells[5].querySelector('form')) : null
                });
            });

            return sets;
        }

        function isComplete(block) {
            const st = state.get(block);
            const target = Number(st.data.target) || 0;
            const work = doneSets(block).filter(function (s) { return !s.warmup; }).length;
            return target > 0 && work >= target;
        }

        /** Valores propuestos para la serie de trabajo número «index» (0…). */
        function proposal(block, index) {
            const st = state.get(block);
            const d = st.data;
            const form = block.querySelector('[data-set-form]');
            const work = doneSets(block).filter(function (s) { return !s.warmup; });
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
        // Pintado del panel de cada ejercicio
        // -------------------------------------------------------------
        function restLabel(seconds) {
            const s = Number(seconds) || 0;
            if (s >= 60) {
                const m = Math.floor(s / 60);
                const rest = s % 60;
                return m + ':' + String(rest).padStart(2, '0');
            }
            return s + ' s';
        }

        function ensurePanel(block) {
            let panel = block.querySelector(':scope > .foco-panel');
            if (panel) {
                return panel;
            }

            const st = state.get(block);
            const d = st.data;
            panel = el('div', 'foco-panel');

            // Línea del objetivo, corta.
            const meta = el('p', 'foco-meta');
            const parts = [];
            if (d.target) {
                parts.push(d.target + (d.target === 1 ? ' serie' : ' series'));
            }
            if (d.repsMin) {
                parts.push((d.repsMax > d.repsMin ? d.repsMin + ' a ' + d.repsMax : d.repsMin) + ' rep.');
            }
            if (d.rest) {
                parts.push('descansa ' + restLabel(d.rest));
            }
            meta.textContent = parts.join(' · ');
            panel.appendChild(meta);

            if (d.planText) {
                panel.appendChild(el('p', 'foco-plan', d.planText));
            } else if (d.suggest && d.suggest.action === 'increase') {
                panel.appendChild(el('p', 'foco-plan', '↑ Hoy toca subir: ' + num(d.suggest.w, 2) + ' kg'));
            }

            const table = el('div', 'foco-sets');
            table.setAttribute('role', 'table');
            table.setAttribute('aria-label', 'Series de ' + (block.getAttribute('data-exercise-name') || 'este ejercicio'));
            panel.appendChild(table);

            const add = el('button', 'foco-add', '+ Añadir serie');
            add.type = 'button';
            add.addEventListener('click', function () {
                st.extra += 1;
                render(block);
                const inputs = table.querySelectorAll('.foco-row--todo input');
                if (inputs.length) {
                    inputs[inputs.length - 2].focus();
                }
            });
            panel.appendChild(add);

            const nav = el('div', 'foco-nav');
            const prev = el('button', 'btn btn--ghost foco-prev', '← Anterior');
            prev.type = 'button';
            prev.addEventListener('click', function () { show(blocks.indexOf(block) - 1, true); });
            const next = el('button', 'btn btn--secondary foco-next', 'Siguiente ejercicio →');
            next.type = 'button';
            next.addEventListener('click', function () { show(blocks.indexOf(block) + 1, true); });
            nav.appendChild(prev);
            nav.appendChild(next);
            panel.appendChild(nav);

            // «Más»: lo de siempre (nota, cambiar, técnica, plan completo,
            // récords, discos, esfuerzo, aproximaciones, voz).
            const more = el('button', 'foco-more-toggle', 'Más opciones del ejercicio');
            more.type = 'button';
            more.setAttribute('aria-expanded', 'false');
            more.addEventListener('click', function () {
                const open = !block.classList.contains('foco-more');
                block.classList.toggle('foco-more', open);
                more.setAttribute('aria-expanded', open ? 'true' : 'false');
                more.textContent = open ? 'Menos opciones' : 'Más opciones del ejercicio';
            });
            panel.appendChild(more);

            const head = block.querySelector('.exercise-block__head');
            if (head && head.nextSibling) {
                head.parentNode.insertBefore(panel, head.nextSibling);
            } else {
                block.appendChild(panel);
            }

            return panel;
        }

        function headerRow() {
            const row = el('div', 'foco-row foco-row--head');
            row.setAttribute('role', 'row');
            ['Nº', 'Antes', 'kg', 'Rep.', ''].forEach(function (label, i) {
                const cell = el('span', 'foco-cell' + (i === 1 ? ' foco-cell--before' : ''), label);
                cell.setAttribute('role', 'columnheader');
                if (i === 4) {
                    cell.innerHTML = '<span class="sr-only">Hecha</span>';
                }
                row.appendChild(cell);
            });
            return row;
        }

        function beforeText(block, workIndex) {
            const d = state.get(block).data;
            const prev = d.last && d.last[workIndex];
            return prev ? num(prev.w, 1) + '×' + prev.r : '—';
        }

        function render(block) {
            const st = state.get(block);
            const panel = ensurePanel(block);
            const table = panel.querySelector('.foco-sets');
            const sets = doneSets(block);
            const target = Number(st.data.target) || 0;
            const work = sets.filter(function (s) { return !s.warmup; }).length;
            const pending = Math.max(0, target - work) + st.extra;

            table.innerHTML = '';
            table.appendChild(headerRow());

            let workIndex = 0;

            sets.forEach(function (set, i) {
                const row = el('div', 'foco-row foco-row--done' + (set.warmup ? ' is-warmup' : ''));
                row.setAttribute('role', 'row');
                row.appendChild(el('span', 'foco-cell foco-cell--n', set.warmup ? 'C' : String(workIndex + 1)));
                row.appendChild(el('span', 'foco-cell foco-cell--before', set.warmup ? 'calent.' : beforeText(block, workIndex)));
                row.appendChild(el('span', 'foco-cell foco-cell--val', num(set.w, 2)));
                row.appendChild(el('span', 'foco-cell foco-cell--val', String(set.r)));

                const actions = el('span', 'foco-cell foco-cell--act');
                const tick = el('span', 'foco-tick is-done');
                tick.setAttribute('aria-label', 'Serie hecha');
                tick.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                actions.appendChild(tick);

                if (set.del) {
                    const del = el('button', 'foco-del', '×');
                    del.type = 'button';
                    del.setAttribute('aria-label', 'Borrar la serie ' + (i + 1));
                    del.addEventListener('click', function () {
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
                    actions.appendChild(del);
                }
                row.appendChild(actions);
                table.appendChild(row);

                if (!set.warmup) {
                    workIndex += 1;
                }
            });

            for (let k = 0; k < pending; k++) {
                const index = workIndex + k;
                const p = proposal(block, index);
                const row = el('div', 'foco-row foco-row--todo' + (k === 0 ? ' is-next' : ''));
                row.setAttribute('role', 'row');
                row.appendChild(el('span', 'foco-cell foco-cell--n', String(index + 1)));
                row.appendChild(el('span', 'foco-cell foco-cell--before', beforeText(block, index)));

                const w = el('input', 'foco-input');
                w.type = 'number';
                w.inputMode = 'decimal';
                w.step = '0.5';
                w.min = '0';
                w.max = '1000';
                w.value = inputValue(p.w);
                w.placeholder = 'kg';
                w.setAttribute('aria-label', 'Peso de la serie ' + (index + 1) + ', en kilos');

                const r = el('input', 'foco-input');
                r.type = 'number';
                r.inputMode = 'numeric';
                r.step = '1';
                r.min = '0';
                r.max = '1000';
                r.value = p.r ? String(p.r) : '';
                r.placeholder = 'rep.';
                r.setAttribute('aria-label', 'Repeticiones de la serie ' + (index + 1) + (p.amrap ? ', todas las que puedas' : ''));

                const wCell = el('span', 'foco-cell');
                wCell.appendChild(w);
                const rCell = el('span', 'foco-cell' + (p.amrap ? ' is-amrap' : ''));
                rCell.appendChild(r);
                row.appendChild(wCell);
                row.appendChild(rCell);

                const remember = function () {
                    st.edits[index] = { w: parseNum(w.value), r: parseInt(r.value, 10) || 0, amrap: p.amrap };
                };
                w.addEventListener('input', remember);
                r.addEventListener('input', remember);

                const actions = el('span', 'foco-cell foco-cell--act');
                const btn = el('button', 'foco-tick');
                btn.type = 'button';
                btn.setAttribute('aria-label', 'Hecha: serie ' + (index + 1));
                btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                btn.addEventListener('click', function () {
                    logSet(block, row, btn, parseNum(w.value), parseInt(r.value, 10));
                });
                actions.appendChild(btn);
                row.appendChild(actions);

                // Intro en las repeticiones = serie hecha.
                r.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        btn.click();
                    }
                });

                table.appendChild(row);
            }

            if (sets.length === 0 && pending === 0) {
                table.appendChild(el('p', 'foco-empty', 'Toca «Añadir serie» para apuntar la primera.'));
            }

            updateChips();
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

            const set = function (name, value) {
                const input = form.querySelector('[name="' + name + '"]');
                if (input) {
                    input.value = value;
                }
            };
            set('weight_kg', inputValue(weight) || '0');
            set('reps', String(reps));
            set('rpe', '');
            const warm = form.querySelector('[name="is_warmup"]');
            if (warm) {
                warm.checked = false;
            }

            // Con las series objetivo ya hechas, esta es una de las añadidas a mano.
            const st = state.get(block);
            const workDone = doneSets(block).filter(function (s) { return !s.warmup; }).length;
            if (st.extra > 0 && workDone >= (Number(st.data.target) || 0)) {
                st.extra -= 1;
            }

            row.classList.add('is-saving');
            btn.disabled = true;
            justLogged = block;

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

        let justLogged = null;

        // workout.js redibuja la tabla al guardar, borrar o deshacer: aquí
        // se vuelve a pintar el panel y, si el ejercicio se acaba de
        // completar, se pasa al siguiente.
        blocks.forEach(function (block) {
            const container = block.querySelector('[data-sets-container]');
            if (!container) {
                return;
            }
            new MutationObserver(function () {
                const wasComplete = block.classList.contains('foco-was-complete');
                render(block);
                const complete = isComplete(block);
                block.classList.toggle('foco-was-complete', complete);

                if (justLogged === block) {
                    justLogged = null;
                    const fresh = block.querySelector('.foco-row--done:last-of-type');
                    if (fresh && !reduceMotion) {
                        fresh.classList.add('is-fresh');
                    }
                    // En una superserie manda el encadenado de workout.js.
                    if (complete && !wasComplete && !block.hasAttribute('data-superset-group')) {
                        window.setTimeout(function () { showNextIncomplete(blocks.indexOf(block)); }, 900);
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

        // Superseries: workout.js salta al siguiente del grupo.
        document.addEventListener('fuerzalia:goto-block', function (event) {
            const index = blocks.indexOf(event.target);
            if (index >= 0) {
                show(index, false);
            }
        });

        // -------------------------------------------------------------
        // Fichas de ejercicios y navegación
        // -------------------------------------------------------------
        const chips = el('nav', 'foco-chips');
        chips.setAttribute('aria-label', 'Ejercicios del entreno');
        blocks.forEach(function (block, i) {
            const chip = el('button', 'foco-chip');
            chip.type = 'button';
            const name = block.getAttribute('data-exercise-name') || ('Ejercicio ' + (i + 1));
            chip.innerHTML = '<span class="foco-chip__n">' + (i + 1) + '</span><span class="foco-chip__name"></span>';
            chip.querySelector('.foco-chip__name').textContent = name;
            chip.addEventListener('click', function () { show(i, true); });
            chips.appendChild(chip);
        });
        if (progress) {
            progress.appendChild(chips);
        }

        function updateStarted() {
            const any = blocks.some(function (b) { return doneSets(b).length > 0; });
            root.classList.toggle('foco-started', any);
        }

        function updateChips() {
            updateStarted();
            Array.prototype.forEach.call(chips.children, function (chip, i) {
                const block = blocks[i];
                chip.classList.toggle('is-current', i === current);
                chip.classList.toggle('is-done', isComplete(block));
                chip.setAttribute('aria-current', i === current ? 'step' : 'false');
                chip.setAttribute('aria-label', (i + 1) + '. ' + (block.getAttribute('data-exercise-name') || '') +
                    (isComplete(block) ? ', terminado' : '') + (i === current ? ', ahora' : ''));
            });
            blocks.forEach(function (block, i) {
                const panel = block.querySelector(':scope > .foco-panel');
                if (!panel) {
                    return;
                }
                panel.querySelector('.foco-prev').hidden = i === 0;
                const next = panel.querySelector('.foco-next');
                next.hidden = i === blocks.length - 1;
                if (i === blocks.length - 1) {
                    next.hidden = true;
                }
            });
        }

        function show(index, scroll) {
            if (index < 0 || index >= blocks.length) {
                if (index >= blocks.length) {
                    const finish = document.getElementById('terminar');
                    if (finish) {
                        finish.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
                    }
                }
                return;
            }
            current = index;
            blocks.forEach(function (block, i) {
                block.classList.toggle('is-shown', i === index);
            });
            writeStore(storeKey, String(index));
            updateChips();

            const chip = chips.children[index];
            if (chip && chip.scrollIntoView) {
                chip.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'nearest', inline: 'center' });
            }
            if (scroll && progress) {
                const top = blocks[index].getBoundingClientRect().top + window.scrollY - progress.offsetHeight - 70;
                window.scrollTo({ top: Math.max(0, top), behavior: reduceMotion ? 'auto' : 'smooth' });
            }
        }

        function showNextIncomplete(from) {
            for (let i = 1; i <= blocks.length; i++) {
                const j = (from + i) % blocks.length;
                if (!isComplete(blocks[j])) {
                    show(j, true);
                    return;
                }
            }
            // Todo hecho: al botón de terminar (workout.js ya avisa).
            show(blocks.length, true);
        }

        // -------------------------------------------------------------
        // Cronómetro del entreno
        // -------------------------------------------------------------
        if (progress) {
            const started = Number(progress.getAttribute('data-started-at')) || 0;
            const serverNow = Number(tools.getAttribute('data-server-now')) || Math.floor(Date.now() / 1000);
            const loaded = Date.now();

            if (started > 0) {
                const clock = el('span', 'foco-clock');
                clock.setAttribute('aria-label', 'Tiempo de entreno');
                const text = progress.querySelector('.workout-progress__text');
                if (text) {
                    text.appendChild(clock);
                }
                const tick = function () {
                    const s = Math.max(0, Math.floor(serverNow - started + (Date.now() - loaded) / 1000));
                    const h = Math.floor(s / 3600);
                    const m = Math.floor((s % 3600) / 60);
                    const sec = s % 60;
                    clock.textContent = '⏱ ' + (h > 0 ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(sec).padStart(2, '0');
                };
                tick();
                window.setInterval(tick, 1000);
            }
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
})();

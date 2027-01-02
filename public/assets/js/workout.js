/* =====================================================================
   Fuerzalia - Registro de entrenos.

   Mejora progresiva: la página funciona sin JavaScript con formularios
   POST normales. Si hay JS, enviamos por fetch a la MISMA ruta y
   redibujamos solo la tabla de series, sin recargar la página.

   Además, con JS el registro gana lo que no da una libreta:
     - temporizador de descanso en una barra fija inferior,
     - «Usar» la carga sugerida por StrengthCalculator (viene en data-*),
     - modo entreno: controles grandes, ±2,5 kg / ±1 rep, repetir serie,
     - calculadora de discos por lado,
     - superseries: al guardar una serie salta al siguiente ejercicio del
       grupo y solo propone descanso al cerrar la vuelta,
     - calentamiento propuesto (40/60/80 % del peso objetivo) que se
       registra de golpe como series de calentamiento,
     - nota propia del ejercicio, guardada por fetch sin recargar.
   Nada de esto existe sin JS; los datos que necesita los pone la vista
   en atributos data-* (la CSP no permite scripts en línea).
   ===================================================================== */

(function () {
    'use strict';

    /** Claves de localStorage. Todas son preferencias o estado recuperable. */
    const STORAGE = {
        restAuto:      'fuerzalia-rest-auto',      // '1' | '0'  (temporizador automático)
        restTimer:     'fuerzalia-rest-timer',     // JSON con el descanso en marcha
        restDismissed: 'fuerzalia-rest-dismissed', // clave del descanso que el usuario saltó
        trainingMode:  'fuerzalia-training-mode',  // '1' | '0'
        barKg:         'fuerzalia-bar-kg'          // '20' | '15'
    };

    /** Descanso por defecto si el ejercicio no viene de una rutina. */
    const DEFAULT_REST_SEC = 90;

    /** Pasos de los botones del modo entreno. */
    const WEIGHT_STEP = 2.5;
    const REPS_STEP = 1;

    /** Juego estándar de discos, en gramos para no pelearnos con los decimales. */
    const PLATE_SET_G = [25000, 20000, 15000, 10000, 5000, 2500, 1250];

    // -----------------------------------------------------------------
    // Utilidades
    // -----------------------------------------------------------------

    /** Se consulta al vuelo por si app.js aún no se hubiera ejecutado. */
    function api(path, options) {
        return window.Fuerzalia.apiFetch(path, options);
    }

    /** ¿Está disponible el cliente fetch de app.js? */
    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
    }

    /** Prefijo de instalación, para pasar de URL absoluta a ruta interna. */
    function toPath(url) {
        const base = (window.Fuerzalia && window.Fuerzalia.baseUrl) || '';
        return base && url.indexOf(base) === 0 ? url.slice(base.length) : url;
    }

    /** Formatea un número al estilo español. */
    function num(value, decimals) {
        return Number(value).toLocaleString('es-ES', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    /** Número «limpio» para un value de input: 82.5, 80 (nunca 80.00). */
    function inputNumber(value) {
        const n = Math.round(Number(value) * 100) / 100;
        return String(Number.isFinite(n) ? n : 0);
    }

    /** "1.080,5 kg" -> 1080.5 (lee las celdas de la tabla). */
    function textToNumber(text) {
        return parseFloat(String(text).replace(/[^\d.,-]/g, '').replace(/\./g, '').replace(',', '.')) || 0;
    }

    /**
     * Escapa texto para meterlo en HTML.
     *
     * No sirve usar textContent + innerHTML: el serializador NO escapa
     * las comillas en nodos de texto, así que un valor con " se saldría
     * de un atributo. Aquí se escapan los cinco caracteres a mano.
     */
    function escapeHtml(value) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return map[c];
        });
    }

    /** localStorage puede no existir (modo privado, cuota): nunca rompemos por él. */
    function readStore(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (error) {
            return null;
        }
    }

    function writeStore(key, value) {
        try {
            if (value === null) {
                window.localStorage.removeItem(key);
            } else {
                window.localStorage.setItem(key, value);
            }
        } catch (error) {
            /* Sin almacenamiento la preferencia dura lo que dure la página. */
        }
    }

    /** Crea un elemento con clase y texto, sin pasar por innerHTML. */
    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text != null) {
            node.textContent = text;
        }
        return node;
    }

    /**
     * Iconos de los botones que crea este archivo. Son los mismos trazos
     * que icon() en PHP (app/core/helpers.php): aquí hacen falta porque
     * estos botones no existen sin JavaScript y, como el resto de la
     * interfaz, toda acción va con su icono.
     */
    const ICON_PATHS = {
        flame: 'M12 22c4 0 7-3 7-7 0-3-2-5-3-7-1 2-2 3-3 3 0-3-1-6-3-8-1 4-5 6-5 12 0 4 3 7 7 7Z',
        check: 'M5 12.5 10 17l9-10'
    };

    /** SVG de un icono, listo para meter dentro de un botón. */
    function iconSvg(name) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');

        svg.setAttribute('class', 'icon');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', '24');
        svg.setAttribute('height', '24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.9');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        path.setAttribute('d', ICON_PATHS[name] || '');
        svg.appendChild(path);

        return svg;
    }

    function button(className, text, attrs) {
        const btn = el('button', className, text);
        btn.type = 'button';
        Object.keys(attrs || {}).forEach(function (name) {
            btn.setAttribute(name, attrs[name]);
        });
        return btn;
    }

    /** Botón con icono delante del texto. */
    function iconButton(className, iconName, text, attrs) {
        const btn = button(className, null, attrs);
        btn.appendChild(iconSvg(iconName));
        btn.appendChild(document.createTextNode(' ' + text));
        return btn;
    }

    /** Dispara 'input' para que el resto de módulos (discos) se enteren. */
    function setInputValue(input, value) {
        if (!input) {
            return;
        }
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // -----------------------------------------------------------------
    // Tabla de series y resumen (camino JSON)
    // -----------------------------------------------------------------

    /**
     * Redibuja la tabla de series de un ejercicio.
     * @param {HTMLElement} block   contenedor .exercise-block
     * @param {Array} sets          series devueltas por el servidor
     */
    function renderSets(block, sets) {
        const container = block.querySelector('[data-sets-container]');
        if (!container) {
            return;
        }

        if (!sets.length) {
            container.innerHTML = '<p class="empty-state empty-state--sm">Sin series todavía.</p>';
            refreshRepeatButton(block);
            afterSetsChanged(block);
            return;
        }

        const assisted = block.hasAttribute('data-assisted');
        const rows = sets.map(function (set) {
            const isWarmup = Number(set.is_warmup) === 1;
            const rpe = set.rpe === null ? '—' : num(set.rpe, 1);
            const oneRm = set.estimated_1rm === null ? '—' : num(set.estimated_1rm, 1);

            return '<tr class="' + (isWarmup ? 'is-warmup' : '') + '">' +
                '<td><span class="sets-table__tick" aria-hidden="true">' + iconSvg('check').outerHTML + '</span>' +
                    escapeHtml(set.set_number) + (isWarmup ? ' <span class="tag tag--muted">cal.</span>' : '') + '</td>' +
                '<td>' + (assisted ? num(set.assist_kg || 0, 1) + ' kg de ayuda' : num(set.weight_kg, 1) + ' kg') + '</td>' +
                '<td>' + escapeHtml(set.reps) + '</td>' +
                '<td>' + rpe + '</td>' +
                '<td>' + oneRm + '</td>' +
                '<td class="sets-table__actions">' +
                    '<button type="button" class="btn-link btn-link--danger" ' +
                    'data-delete-set-id="' + escapeHtml(set.id) + '" aria-label="Borrar serie">×</button>' +
                '</td>' +
            '</tr>';
        }).join('');

        container.innerHTML =
            '<table class="sets-table sets-table--check"><thead><tr>' +
            '<th scope="col">#</th><th scope="col">' + (assisted ? 'Ayuda' : 'Peso') + '</th><th scope="col">Reps</th>' +
            '<th scope="col">RPE</th><th scope="col">1RM est.</th>' +
            '<th scope="col"><span class="sr-only">Acciones</span></th>' +
            '</tr></thead><tbody>' + rows + '</tbody></table>';

        refreshRepeatButton(block);
        afterSetsChanged(block);
    }

    // -----------------------------------------------------------------
    // Lista de series y progreso del entreno
    //
    // Cada ejercicio con series objetivo enseña las que faltan en gris
    // («Serie 3 · 80 kg × 6») y el botón dice cuál toca («Hecha · serie 2
    // de 3»). Al completar un ejercicio se marca con ✓ y se resalta el
    // siguiente; al completar todas, aviso con «Terminar». Todo se deduce
    // de la tabla pintada, que es el estado que ya leen offline.js y
    // «Repetir última serie».
    // -----------------------------------------------------------------

    function blockCounts(block) {
        let done = 0;
        block.querySelectorAll('[data-sets-container] tbody tr').forEach(function (row) {
            if (!row.classList.contains('is-warmup')) {
                done += 1;
            }
        });
        return { done: done, target: parseInt(block.getAttribute('data-target-sets'), 10) || 0 };
    }

    function updateBlockState(block, celebrate) {
        const counts = blockCounts(block);
        const wasComplete = block.classList.contains('is-complete');
        const complete = counts.target > 0 && counts.done >= counts.target;

        block.classList.toggle('is-complete', complete);

        const form = block.querySelector('[data-set-form]');
        const list = block.querySelector('[data-sets-pending]');

        if (list) {
            const weight = form ? form.querySelector('input[name="weight_kg"]') : null;
            const reps = form ? form.querySelector('input[name="reps"]') : null;
            const w = weight && weight.value !== '' ? num(textToNumber(weight.value), 1) + (block.hasAttribute('data-assisted') ? ' kg de ayuda × ' : ' kg × ') : '';
            const r = reps ? reps.value : '';
            let html = '';

            for (let k = 1; k <= Math.max(0, counts.target - counts.done); k++) {
                html += '<li class="sets-pending__row' + (k === 1 ? ' is-next' : '') + '">' +
                    '<span class="sets-pending__circle" aria-hidden="true"></span>' +
                    '<span>Serie ' + (counts.done + k) + '</span>' +
                    (w || r ? '<span class="sets-pending__plan">' + escapeHtml(w + r) + '</span>' : '') +
                    '</li>';
            }
            list.innerHTML = html;
        }

        const label = block.querySelector('[data-set-label]');
        if (label) {
            label.textContent = counts.target > 0 && counts.done < counts.target
                ? 'Hecha · serie ' + (counts.done + 1) + ' de ' + counts.target
                : 'Guardar serie';
        }

        // Completo: el formulario se pliega y queda «＋ Otra serie».
        const more = block.querySelector('[data-add-more]');
        if (more) {
            if (!complete) {
                block.classList.remove('is-reopened');
            }
            more.hidden = !complete || block.classList.contains('is-reopened');
        }

        if (celebrate && complete && !wasComplete) {
            block.classList.add('just-completed');
            window.setTimeout(function () { block.classList.remove('just-completed'); }, 1400);
            return true;
        }
        return false;
    }

    function updateProgress(celebrate) {
        const blocks = Array.prototype.slice.call(document.querySelectorAll('.exercise-block'));
        const box = document.querySelector('[data-workout-progress]');
        const live = !!document.querySelector('[data-set-form]');
        let done = 0;
        let target = 0;

        blocks.forEach(function (block) {
            const counts = blockCounts(block);
            done += counts.done;
            target += counts.target;
            block.classList.remove('is-current');
        });

        if (live) {
            const current = blocks.filter(function (block) {
                return !block.classList.contains('is-complete') &&
                    (parseInt(block.getAttribute('data-target-sets'), 10) || 0) > 0;
            })[0];
            if (current) {
                current.classList.add('is-current');
            }
        }

        if (!box) {
            return;
        }

        const planned = Math.max(target, done);
        const plannedEl = box.querySelector('[data-progress-planned]');
        const bar = box.querySelector('[data-progress-bar]');

        if (plannedEl) {
            plannedEl.textContent = String(planned);
        }
        if (bar && planned > 0) {
            bar.style.width = Math.min(100, done / planned * 100).toFixed(1) + '%';
        }

        const allDone = target > 0 && done >= target;
        if (celebrate && live && allDone && !box.classList.contains('is-all-done')) {
            const api = window.Fuerzalia || {};
            if (typeof api.toast === 'function') {
                api.toast('¡Todas las series hechas! Ya puedes terminar el entreno.', {
                    type: 'success',
                    actionLabel: 'Terminar',
                    onAction: function () {
                        // La hoja «Terminar» del modo foco (o la tarjeta de siempre).
                        const opener = document.querySelector('[data-wk-finish]');
                        const finish = document.getElementById('terminar');
                        if (opener) {
                            opener.click();
                        } else if (finish) {
                            finish.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }
                });
            }
        }
        box.classList.toggle('is-all-done', allDone);
    }

    function afterSetsChanged(block) {
        const justDone = block ? updateBlockState(block, true) : false;
        updateProgress(true);

        // Ejercicio recién completado: se baja al siguiente que toca (en una
        // superserie ya lo hace el propio encadenado).
        if (justDone && !block.hasAttribute('data-superset-group') &&
            !document.documentElement.classList.contains('foco')) {
            const next = document.querySelector('.exercise-block.is-current');
            if (next && next !== block) {
                window.setTimeout(function () {
                    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    next.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
                }, 700);
            }
        }
    }

    /** Escribe un valor en una de las cifras del resumen. */
    function writeSummary(key, value) {
        const target = document.querySelector('[data-summary="' + key + '"]');
        if (target) {
            target.textContent = value;
        }
    }

    /**
     * Recalcula el resumen de la sesión sumando lo que hay en las tablas.
     *
     * El endpoint devuelve el resumen del ejercicio que se acaba de tocar,
     * no el de la sesión entera, así que aquí se suman todos los bloques.
     * El mejor 1RM se toma de la columna correspondiente.
     */
    function refreshSummary() {
        let sets = 0;
        let reps = 0;
        let volume = 0;
        let best1rm = 0;

        document.querySelectorAll('.exercise-block tbody tr').forEach(function (row) {
            if (row.classList.contains('is-warmup')) {
                return;
            }

            const cells = row.querySelectorAll('td');
            if (cells.length < 5) {
                return;
            }

            // En una máquina asistida esos kilos son ayuda: no suman.
            const weight = row.closest('[data-assisted]') ? 0 : textToNumber(cells[1].textContent);
            const r = parseInt(cells[2].textContent, 10) || 0;
            const oneRm = textToNumber(cells[4].textContent);

            sets += 1;
            reps += r;
            volume += weight * r;
            best1rm = Math.max(best1rm, oneRm);
        });

        writeSummary('sets', String(sets));
        writeSummary('reps', String(reps));
        writeSummary('volume', num(Math.round(volume), 0));
        writeSummary('best_1rm', best1rm > 0 ? num(best1rm, 1) : '—');
    }

    /** Muestra un error debajo del formulario de series. */
    function showError(form, message) {
        const box = form.querySelector('[data-set-error]');
        if (!box) {
            window.alert(message);
            return;
        }
        box.textContent = message;
        box.hidden = false;
        window.setTimeout(function () { box.hidden = true; }, 10000); // más que los 8 s de entreno-foco.js, que lo enseña en un aviso
    }

    /** Envío de una serie por fetch. */
    function setupSetForms() {
        document.querySelectorAll('[data-set-form]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!hasApi()) {
                    return; // Sin apiFetch dejamos el envío normal del navegador.
                }

                event.preventDefault();

                // Estamos dentro de un gesto del usuario: buen momento para
                // desbloquear el audio del aviso de fin de descanso.
                RestTimer.primeAudio();

                const block = form.closest('.exercise-block');
                const button = form.querySelector('button[type="submit"]');
                const data = new FormData(form);

                const payload = {
                    exercise_id: data.get('exercise_id'),
                    weight_kg: data.get('weight_kg') || 0,
                    reps: data.get('reps'),
                    rpe: data.get('rpe') || null,
                    is_warmup: data.get('is_warmup') ? 1 : 0
                };

                if (button) {
                    button.disabled = true;
                }

                api(toPath(form.getAttribute('action')), {
                    method: 'POST',
                    body: payload
                }).then(function (response) {
                    renderSets(block, response.sets);
                    refreshSummary();

                    // Dejamos el peso puesto para la siguiente serie y limpiamos el RPE.
                    const rpeInput = form.querySelector('input[name="rpe"]');
                    if (rpeInput) {
                        rpeInput.value = '';
                    }
                    const warmup = form.querySelector('input[name="is_warmup"]');
                    if (warmup) {
                        warmup.checked = false;
                    }

                    // Serie guardada. En una superserie toca encadenar con
                    // el siguiente ejercicio del grupo; el descanso solo se
                    // propone al cerrar la vuelta.
                    const next = nextSupersetBlock(block);

                    if (next) {
                        goToBlock(next);
                    } else {
                        RestTimer.startFor(block);
                    }
                }).catch(function (error) {
                    showError(form, error.message);
                }).finally(function () {
                    if (button) {
                        button.disabled = false;
                    }
                });
            });
        });
    }

    /**
     * Borrar una serie no pregunta: avisa «Serie borrada» con «Deshacer»
     * (POST /deshacer, ver UndoService), que la devuelve a su sitio.
     */
    function offerUndo(block) {
        // Sin conexión el borrado va a la cola de offline.js: deshacer
        // tendría que ir detrás en la misma cola, así que no se ofrece.
        if (!window.Fuerzalia.toast || navigator.onLine === false) {
            return;
        }

        window.Fuerzalia.toast('Serie borrada.', {
            actionLabel: 'Deshacer',
            onAction: function () {
                return api('/deshacer', { method: 'POST' })
                    .then(function (response) {
                        if (response.sets) {
                            renderSets(block, response.sets);
                            refreshSummary();
                        }
                    })
                    .catch(function (error) {
                        window.Fuerzalia.toast(error.message, { type: 'error' });
                    });
            }
        });
    }

    /** Borrado de series, tanto las pintadas por PHP como las creadas por JS. */
    function setupSetDeletion() {
        document.addEventListener('click', function (event) {
            const button = event.target.closest('[data-delete-set-id]');
            if (!button || !hasApi()) {
                return;
            }

            event.preventDefault();

            const block = button.closest('.exercise-block');
            const id = button.getAttribute('data-delete-set-id');

            api('/gym/series/' + encodeURIComponent(id) + '/borrar', { method: 'POST' })
                .then(function (response) {
                    renderSets(block, response.sets);
                    refreshSummary();
                    offerUndo(block);
                })
                .catch(function (error) {
                    window.alert(error.message);
                });
        });

        // Los formularios de borrado que vienen del servidor pasan a usar fetch.
        document.querySelectorAll('[data-delete-set]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!hasApi()) {
                    return;
                }

                event.preventDefault();

                const block = form.closest('.exercise-block');

                api(toPath(form.getAttribute('action')), { method: 'POST' })
                    .then(function (response) {
                        renderSets(block, response.sets);
                        refreshSummary();
                        offerUndo(block);
                    })
                    .catch(function (error) {
                        window.alert(error.message);
                    });
            });
        });
    }

    // -----------------------------------------------------------------
    // Temporizador de descanso
    // -----------------------------------------------------------------

    /**
     * Descanso: una barra invertida que flota abajo (en escritorio, una
     * tarjeta con anillo en el lateral). Guarda en localStorage la hora de
     * fin, así sobrevive a recargas y a cambiar de pestaña: al volver se
     * recalcula lo que queda a partir del reloj, no de un contador que el
     * navegador haya podido pausar.
     *
     * Si la serie que la arranca cierra el ejercicio, la barra pasa a ser
     * la tarjeta «Siguiente ejercicio» con «Empezar ya»: al acabar el
     * descanso se pasa sola al siguiente (entreno-foco.js lo enseña).
     * «Reiniciar» va en la pulsación larga (o clic derecho) sobre la barra.
     */
    const RestTimer = (function () {
        const DONE_VISIBLE_MS = 10000;
        const RING = 2 * Math.PI * 28;
        const MINI = 2 * Math.PI * 27;

        let bar = null;
        let state = null;        // { key, sessionId, name, exId, initial, total, endsAt, next }
        let tickHandle = null;
        let doneHandle = null;
        let sessionId = '';
        let audioCtx = null;

        function isAuto() {
            return readStore(STORAGE.restAuto) !== '0';
        }

        function setAuto(on) {
            writeStore(STORAGE.restAuto, on ? '1' : '0');
        }

        function clearDoneTimeout() {
            if (doneHandle !== null) {
                window.clearTimeout(doneHandle);
                doneHandle = null;
            }
        }

        function svgEl(tag, attrs) {
            const node = document.createElementNS('http://www.w3.org/2000/svg', tag);
            Object.keys(attrs).forEach(function (name) {
                node.setAttribute(name, attrs[name]);
            });
            return node;
        }

        /** Anillo de cuenta atrás (escritorio y tarjeta «Siguiente»). */
        function ring(className, r, size) {
            const wrap = el('span', className);
            const svg = svgEl('svg', { viewBox: '0 0 64 64', width: String(size), height: String(size), 'aria-hidden': 'true', focusable: 'false' });
            svg.appendChild(svgEl('circle', { cx: '32', cy: '32', r: String(r), class: 'rest-ring__track' }));
            const arc = svgEl('circle', {
                cx: '32', cy: '32', r: String(r), class: 'rest-ring__arc',
                transform: 'rotate(-90 32 32)',
                'stroke-dasharray': String(2 * Math.PI * r),
                'stroke-dashoffset': '0'
            });
            arc.setAttribute('data-rest-ring', String(2 * Math.PI * r));
            svg.appendChild(arc);
            wrap.appendChild(svg);
            const time = el('span', 'rest-ring__time', '0:00');
            time.setAttribute('data-rest-time', '');
            wrap.appendChild(time);
            return wrap;
        }

        /** Construye la barra una sola vez, con nodos y no con HTML. */
        function build() {
            if (bar) {
                return bar;
            }

            bar = el('div', 'rest-bar');
            bar.setAttribute('role', 'timer');
            bar.setAttribute('aria-label', 'Descanso');
            bar.setAttribute('title', 'Mantén pulsado para reiniciar el descanso');
            bar.hidden = true;

            // --- Vista de descanso ---
            const rest = el('div', 'rest-bar__view rest-bar__view--rest');
            const row = el('div', 'rest-bar__row');
            const info = el('div', 'rest-bar__info');
            const label = el('span', 'rest-bar__label', 'Descanso');
            label.setAttribute('data-rest-label', '');
            const time = el('span', 'rest-bar__time', '0:00');
            time.setAttribute('data-rest-time', '');
            info.appendChild(label);
            info.appendChild(time);

            const actions = el('div', 'rest-bar__actions');
            const add = button('rest-bar__btn', '+30 s', { 'data-rest-add': '', 'aria-label': 'Sumar 30 segundos al descanso' });
            const skip = button('rest-bar__btn', 'Saltar', { 'data-rest-skip': '', 'aria-label': 'Saltar el descanso' });
            actions.appendChild(add);
            actions.appendChild(skip);

            row.appendChild(info);
            row.appendChild(ring('rest-bar__ring', 28, 180));
            row.appendChild(actions);

            const track = el('span', 'rest-bar__track');
            const progress = el('span', 'rest-bar__progress');
            progress.setAttribute('data-rest-progress', '');
            track.appendChild(progress);

            const next = el('p', 'rest-bar__next', '');
            next.setAttribute('data-rest-next', '');

            rest.appendChild(row);
            rest.appendChild(track);
            rest.appendChild(next);

            // --- Vista «Siguiente ejercicio» ---
            const up = el('div', 'rest-bar__view rest-bar__view--upnext');
            const upRow = el('div', 'rest-bar__row');
            const upInfo = el('div', 'rest-bar__info');
            const kicker = el('span', 'rest-bar__kicker', '');
            kicker.setAttribute('data-upnext-kicker', '');
            const upName = el('strong', 'rest-bar__upname', '');
            upName.setAttribute('data-upnext-name', '');
            const upSets = el('span', 'rest-bar__upsets', '');
            upSets.setAttribute('data-upnext-sets', '');
            upInfo.appendChild(kicker);
            upInfo.appendChild(upName);
            upInfo.appendChild(upSets);
            upRow.appendChild(upInfo);
            upRow.appendChild(ring('rest-bar__mini', 27, 64));
            const go = button('btn btn--primary btn--block rest-bar__go', null, { 'data-rest-go': '' });
            const play = svgEl('svg', { viewBox: '0 0 24 24', width: '20', height: '20', fill: 'currentColor', 'aria-hidden': 'true', focusable: 'false', class: 'icon' });
            play.appendChild(svgEl('path', { d: 'M8 5v14l11-7z' }));
            go.appendChild(play);
            go.appendChild(document.createTextNode(' Empezar ya'));
            const note = el('p', 'rest-bar__note', 'Si no tocas nada, empieza solo al acabar el descanso.');
            const upSkip = button('rest-bar__link', 'Quedarme en este ejercicio', { 'data-rest-stay': '' });
            up.appendChild(upRow);
            up.appendChild(go);
            up.appendChild(note);
            up.appendChild(upSkip);

            bar.appendChild(rest);
            bar.appendChild(up);

            // En escritorio va en el lateral del entreno; si no, al final.
            const slot = document.querySelector('[data-rest-slot]');
            (slot || document.body).appendChild(bar);

            add.addEventListener('click', function (event) {
                event.stopPropagation();
                extend(30);
            });
            skip.addEventListener('click', function (event) {
                event.stopPropagation();
                dismiss();
            });
            go.addEventListener('click', function (event) {
                event.stopPropagation();
                const target = nextBlock();
                dismiss();
                if (target) {
                    goToBlock(target);
                }
            });
            upSkip.addEventListener('click', function (event) {
                event.stopPropagation();
                if (state) {
                    state.next = null;
                    save();
                    show();
                }
            });
            // Pulsación larga o clic derecho: reiniciar.
            bar.addEventListener('contextmenu', function (event) {
                if (!state || bar.classList.contains('is-done')) {
                    return;
                }
                event.preventDefault();
                restartTimer();
                if (window.Fuerzalia && typeof window.Fuerzalia.toast === 'function') {
                    window.Fuerzalia.toast('Descanso reiniciado.');
                }
            });
            // Terminado, cualquier toque en la barra la cierra.
            bar.addEventListener('click', function () {
                if (bar.classList.contains('is-done')) {
                    close();
                }
            });

            return bar;
        }

        function save() {
            writeStore(STORAGE.restTimer, state ? JSON.stringify(state) : null);
        }

        function formatTime(seconds) {
            const m = Math.floor(seconds / 60);
            const s = seconds % 60;
            return m + ':' + (s < 10 ? '0' : '') + s;
        }

        function spokenTime(seconds) {
            const m = Math.floor(seconds / 60);
            const s = seconds % 60;
            const parts = [];
            if (m > 0) {
                parts.push(m + (m === 1 ? ' minuto' : ' minutos'));
            }
            if (s > 0 || m === 0) {
                parts.push(s + (s === 1 ? ' segundo' : ' segundos'));
            }
            return parts.join(' ');
        }

        function blockById(id) {
            return id ? document.querySelector('.exercise-block[data-exercise-id="' + String(id).replace(/"/g, '') + '"]') : null;
        }

        /** El ejercicio al que lleva la tarjeta «Siguiente», si la hay. */
        function nextBlock() {
            return state && state.next ? blockById(state.next) : null;
        }

        /**
         * Tras completar un ejercicio, el siguiente que falte (en orden, y
         * si no, empezando por arriba). null si no hay ninguno.
         */
        function upcomingAfter(block) {
            const blocks = Array.prototype.slice.call(document.querySelectorAll('.exercise-block'));
            const from = blocks.indexOf(block);
            for (let i = 1; i < blocks.length; i++) {
                const candidate = blocks[(from + i) % blocks.length];
                const target = parseInt(candidate.getAttribute('data-target-sets'), 10) || 0;
                if (!candidate.classList.contains('is-complete') && target > 0) {
                    return candidate;
                }
            }
            return null;
        }

        /** «Después: serie 4 · 82,5 kg × 8», leído de la fila que toca. */
        function nextText() {
            if (!state) {
                return '';
            }
            const block = blockById(state.exId);
            if (block && block.classList.contains('is-complete') && !upcomingAfter(block)) {
                return 'Has hecho todas las series. Termina cuando quieras.';
            }
            const row = block ? block.querySelector('.foco-row--todo.is-next') : null;
            if (!row) {
                return state.name ? state.name : '';
            }
            const inputs = row.querySelectorAll('input');
            const n = inputs[0] ? Number(inputs[0].getAttribute('data-index')) + 1 : 0;
            const w = inputs[0] ? inputs[0].value : '';
            const r = inputs[1] ? inputs[1].value : '';
            return 'Después: serie ' + n + (w ? ' · ' + w + ' kg' : '') + (r ? ' × ' + r : '');
        }

        function paintUpnext() {
            const target = nextBlock();
            bar.classList.toggle('is-upnext', !!target);
            if (!target) {
                return;
            }
            const blocks = Array.prototype.slice.call(document.querySelectorAll('.exercise-block'));
            const sets = parseInt(target.getAttribute('data-target-sets'), 10) || 0;
            bar.querySelector('[data-upnext-kicker]').textContent = 'Siguiente ejercicio · ' + (blocks.indexOf(target) + 1) + ' de ' + blocks.length;
            bar.querySelector('[data-upnext-name]').textContent = target.getAttribute('data-exercise-name') || '';
            bar.querySelector('[data-upnext-sets]').textContent = sets > 0 ? sets + (sets === 1 ? ' serie' : ' series') : '';
        }

        function show() {
            build();
            bar.hidden = false;
            bar.classList.remove('is-done');
            bar.querySelector('[data-rest-label]').textContent = 'Descanso';
            paintUpnext();
            document.documentElement.classList.add('has-rest-bar');
            tick();
            if (tickHandle === null && state) {
                tickHandle = window.setInterval(tick, 250);
            }
        }

        function stopTicking() {
            if (tickHandle !== null) {
                window.clearInterval(tickHandle);
                tickHandle = null;
            }
        }

        function setRings(fraction) {
            bar.querySelectorAll('[data-rest-ring]').forEach(function (arc) {
                const len = Number(arc.getAttribute('data-rest-ring')) || RING;
                arc.setAttribute('stroke-dashoffset', String((len * (1 - fraction)).toFixed(2)));
            });
        }

        function tick() {
            if (!state || !bar) {
                return;
            }

            const remainingMs = state.endsAt - Date.now();
            const remaining = Math.max(0, Math.ceil(remainingMs / 1000));
            const text = formatTime(remaining);

            bar.querySelectorAll('[data-rest-time]').forEach(function (node) {
                if (node.textContent !== text) {
                    node.textContent = text;
                }
            });
            bar.setAttribute('aria-label', 'Descanso, quedan ' + spokenTime(remaining));

            const fraction = state.total > 0 ? Math.max(0, Math.min(1, remainingMs / (state.total * 1000))) : 0;
            bar.querySelector('[data-rest-progress]').style.width = (fraction * 100).toFixed(2) + '%';
            setRings(fraction);

            const next = bar.querySelector('[data-rest-next]');
            const nt = nextText();
            if (next.textContent !== nt) {
                next.textContent = nt;
            }
            next.hidden = nt === '';

            if (remainingMs <= 0) {
                finish(true);
            }
        }

        /** Se acabó el descanso: aviso y mensaje; la barra se cierra sola. */
        function finish(withAlert) {
            stopTicking();
            build();

            const target = nextBlock();

            bar.hidden = false;
            bar.classList.remove('is-upnext');
            bar.classList.add('is-done');
            bar.querySelector('[data-rest-label]').textContent = target ? '¡A por el siguiente!' : '¡A por la siguiente!';
            bar.querySelectorAll('[data-rest-time]').forEach(function (node) { node.textContent = '0:00'; });
            bar.querySelector('[data-rest-progress]').style.width = '0%';
            setRings(0);
            bar.setAttribute('aria-label', 'Descanso terminado');

            if (withAlert) {
                if (navigator.vibrate) {
                    try {
                        navigator.vibrate([200, 100, 200]);
                    } catch (error) {
                        /* Algunos navegadores lo bloquean fuera de un gesto. */
                    }
                }
                beep();
            }

            // Con la tarjeta «Siguiente», al acabar se pasa solo.
            if (target) {
                goToBlock(target);
            }

            // Ya no hay nada que restaurar tras una recarga.
            writeStore(STORAGE.restTimer, null);

            clearDoneTimeout();
            doneHandle = window.setTimeout(close, target ? 2500 : DONE_VISIBLE_MS);
        }

        /** Cierra la barra sin más. */
        function close() {
            stopTicking();
            clearDoneTimeout();
            if (bar) {
                bar.hidden = true;
                bar.classList.remove('is-done', 'is-upnext');
            }
            document.documentElement.classList.remove('has-rest-bar');
            state = null;
            writeStore(STORAGE.restTimer, null);
        }

        /** «Saltar»: cierra y recuerda que este descanso no debe volver tras recargar. */
        function dismiss() {
            if (state) {
                writeStore(STORAGE.restDismissed, state.key);
            }
            close();
        }

        function extend(seconds) {
            if (!state) {
                return;
            }
            // Si ya había terminado, «+30 s» vuelve a poner la cuenta en marcha.
            const base = Math.max(state.endsAt, Date.now());
            state.endsAt = base + seconds * 1000;
            state.total += seconds;
            save();
            clearDoneTimeout();
            show();
        }

        function restartTimer() {
            if (!state) {
                return;
            }
            state.total = state.initial;
            state.endsAt = Date.now() + state.initial * 1000;
            save();
            clearDoneTimeout();
            show();
        }

        /**
         * Pitido corto con WebAudio (sin archivos de audio). El contexto se
         * crea o reanuda en primeAudio(), dentro de un gesto del usuario,
         * porque los navegadores no dejan sonar nada sin él.
         */
        /**
         * El pitido no debe parar Spotify ni otra música: el tipo «ambient»
         * mezcla nuestro sonido con el de otras apps (Safari 17+), y tras
         * sonar suspendemos el contexto para soltar el audio del móvil.
         */
        function audioMezclable() {
            try {
                if (navigator.audioSession) {
                    navigator.audioSession.type = 'ambient';
                }
            } catch (error) { /* navegador sin audioSession */ }
        }

        function soltarAudio(ms) {
            setTimeout(function () {
                if (audioCtx && audioCtx.state === 'running' && audioCtx.suspend) {
                    audioCtx.suspend().catch(function () { /* nada */ });
                }
            }, ms);
        }

        function beep() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) {
                    return;
                }
                audioMezclable();
                if (!audioCtx) {
                    audioCtx = new Ctx();
                }

                const play = function () {
                    const now = audioCtx.currentTime;
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();

                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(880, now);
                    gain.gain.setValueAtTime(0.0001, now);
                    gain.gain.exponentialRampToValueAtTime(0.35, now + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.3);

                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(now);
                    osc.stop(now + 0.32);
                    soltarAudio(450);
                };

                if (audioCtx.state === 'suspended' && audioCtx.resume) {
                    audioCtx.resume().then(play, function () { /* sin permiso de audio */ });
                } else {
                    play();
                }
            } catch (error) {
                /* Sin audio seguimos: la vibración y el mensaje ya avisan. */
            }
        }

        function primeAudio() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) {
                    return;
                }
                audioMezclable();
                if (!audioCtx) {
                    audioCtx = new Ctx();
                }
                // Se reanuda dentro del gesto para desbloquearlo y se vuelve
                // a suspender enseguida: así no se queda con el audio.
                if (audioCtx.state === 'suspended' && audioCtx.resume) {
                    audioCtx.resume().then(function () { soltarAudio(0); }, function () { /* se reintenta al sonar */ });
                } else {
                    soltarAudio(0);
                }
            } catch (error) {
                /* Nada: el pitido es un extra. */
            }
        }

        /**
         * Arranca el descanso de un bloque de ejercicio.
         * @param {HTMLElement} block  .exercise-block con data-rest y data-exercise-name
         * @param {string} [key]       identificador para no repetirlo tras recargar
         * @param {boolean} [force]    ignora la preferencia «automático»
         */
        function startFor(block, key, force) {
            if (!block || (!force && !isAuto())) {
                return;
            }

            const seconds = parseInt(block.getAttribute('data-rest'), 10) || DEFAULT_REST_SEC;
            const name = block.getAttribute('data-exercise-name') || '';

            // Ejercicio recién completado (y fuera de una superserie): la
            // tarjeta propone el siguiente que falte.
            let next = null;
            if (block.classList.contains('is-complete') && !block.hasAttribute('data-superset-group')) {
                const upcoming = upcomingAfter(block);
                next = upcoming ? upcoming.getAttribute('data-exercise-id') : null;
            }

            clearDoneTimeout();

            state = {
                key: key || (sessionId + ':' + (block.getAttribute('data-exercise-id') || '') + ':' + Date.now()),
                sessionId: sessionId,
                name: name,
                exId: block.getAttribute('data-exercise-id') || '',
                initial: seconds,
                total: seconds,
                endsAt: Date.now() + seconds * 1000,
                next: next
            };
            save();
            show();
        }

        /** Al cargar: recupera un descanso en marcha o arranca el de una serie recién guardada. */
        function restore(tools) {
            let saved = null;
            try {
                saved = JSON.parse(readStore(STORAGE.restTimer) || 'null');
            } catch (error) {
                saved = null;
            }

            if (saved && saved.sessionId === sessionId && typeof saved.endsAt === 'number') {
                const left = saved.endsAt - Date.now();
                if (left > 0) {
                    state = saved;
                    show();
                    return;
                }
                if (left > -DONE_VISIBLE_MS) {
                    // Terminó mientras no mirábamos: mostramos el aviso sin pitar.
                    state = saved;
                    build();
                    document.documentElement.classList.add('has-rest-bar');
                    finish(false);
                    return;
                }
                writeStore(STORAGE.restTimer, null);
            }

            // Tras un POST normal la página vuelve con #ej-N. Si la última
            // serie de ese bloque es de hace unos segundos, es que se acaba
            // de guardar: arrancamos el descanso como si hubiera sido por fetch.
            const match = /^#ej-(\d+)$/.exec(window.location.hash || '');
            if (!match) {
                return;
            }

            const block = document.getElementById('ej-' + match[1]);
            const lastSetAt = block ? parseInt(block.getAttribute('data-last-set-at'), 10) : 0;
            const serverNow = parseInt(tools.getAttribute('data-server-now'), 10) || Math.floor(Date.now() / 1000);

            if (!block || !lastSetAt || serverNow - lastSetAt > 20) {
                return;
            }

            const key = sessionId + ':' + match[1] + ':' + lastSetAt;
            if (readStore(STORAGE.restDismissed) === key) {
                return;
            }

            startFor(block, key);

            // Lo que ya ha pasado desde que se guardó cuenta como descanso.
            if (state) {
                state.endsAt -= Math.max(0, serverNow - lastSetAt) * 1000;
                save();
                tick();
            }
        }

        function init(tools) {
            sessionId = tools.getAttribute('data-session-id') || '';

            const auto = tools.querySelector('[data-rest-auto]');
            if (auto) {
                auto.checked = isAuto();
                auto.addEventListener('change', function () {
                    setAuto(auto.checked);
                    if (!auto.checked) {
                        close();
                    }
                });
            }

            // Al volver a la pestaña se recalcula al momento, sin esperar al intervalo.
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden && state) {
                    tick();
                }
            });

            restore(tools);
        }

        return { init: init, startFor: startFor, primeAudio: primeAudio };
    })();

    // -----------------------------------------------------------------
    // Progresión sugerida: botón «Usar»
    // -----------------------------------------------------------------

    /** Añade a cada píldora de sugerencia un botón que rellena el formulario. */
    function setupSuggestions() {
        document.querySelectorAll('[data-suggestion]').forEach(function (pill) {
            const block = pill.closest('.exercise-block');
            const form = block ? block.querySelector('[data-set-form]') : null;
            if (!form) {
                return;
            }

            const use = button('btn-link suggestion__use', 'Usar', { 'data-use-suggestion': '' });
            pill.appendChild(use);

            use.addEventListener('click', function () {
                RestTimer.primeAudio();
                setInputValue(form.querySelector('input[name="weight_kg"]'), inputNumber(pill.getAttribute('data-weight')));
                setInputValue(form.querySelector('input[name="reps"]'), pill.getAttribute('data-reps') || '');
                const rpe = form.querySelector('input[name="rpe"]');
                if (rpe) {
                    rpe.value = '';
                }
                use.textContent = 'Puesto';
                use.classList.add('is-used');
                window.setTimeout(function () {
                    use.textContent = 'Usar';
                    use.classList.remove('is-used');
                }, 1800);
            });
        });
    }

    // -----------------------------------------------------------------
    // Modo entreno
    // -----------------------------------------------------------------

    /**
     * Botón de la cabecera que pone la clase is-training-mode en <html>.
     * El CSS hace el resto: controles grandes, resumen compacto, cosas
     * secundarias ocultas y los botones ±. Se recuerda en localStorage.
     */
    function setupTrainingMode(tools) {
        const toggle = tools.querySelector('[data-training-toggle]');
        if (!toggle) {
            return;
        }

        const root = document.documentElement;
        const label = toggle.querySelector('[data-training-label]');

        function apply(on) {
            root.classList.toggle('is-training-mode', on);
            toggle.setAttribute('aria-pressed', on ? 'true' : 'false');
            toggle.classList.toggle('is-active', on);
            if (label) {
                label.textContent = on ? 'Salir del modo entreno' : 'Modo entreno';
            }
        }

        apply(readStore(STORAGE.trainingMode) === '1');

        toggle.addEventListener('click', function () {
            RestTimer.primeAudio();
            const on = !root.classList.contains('is-training-mode');
            apply(on);
            writeStore(STORAGE.trainingMode, on ? '1' : '0');
        });
    }

    /**
     * Envuelve un input numérico con botones − / +.
     * Solo se ven en modo entreno (CSS), pero se crean siempre para no
     * tocar el DOM al cambiar de modo.
     */
    function wrapWithStepper(input, step, min, labelText) {
        if (!input || input.parentNode.classList.contains('stepper')) {
            return;
        }

        const wrap = el('div', 'stepper');
        const minus = button('stepper__btn', '−' + labelText, { 'aria-label': 'Restar ' + labelText });
        const plus = button('stepper__btn', '+' + labelText, { 'aria-label': 'Sumar ' + labelText });

        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(minus);
        wrap.appendChild(input);
        wrap.appendChild(plus);

        function bump(delta) {
            const current = parseFloat(String(input.value).replace(',', '.')) || 0;
            let next = Math.round((current + delta) * 100) / 100;
            next = Math.max(min, next);
            const max = parseFloat(input.getAttribute('max'));
            if (Number.isFinite(max)) {
                next = Math.min(max, next);
            }
            setInputValue(input, inputNumber(next));
        }

        minus.addEventListener('click', function () { bump(-step); });
        plus.addEventListener('click', function () { bump(step); });
    }

    /** Activa o desactiva «Repetir última serie» según haya filas en la tabla. */
    function refreshRepeatButton(block) {
        const btn = block ? block.querySelector('[data-repeat-last]') : null;
        if (!btn) {
            return;
        }
        btn.disabled = !block.querySelector('[data-sets-container] tbody tr');
    }

    /** Copia peso, reps y RPE de la última fila de la tabla al formulario. */
    function repeatLastSet(block, form) {
        const rows = block.querySelectorAll('[data-sets-container] tbody tr');
        if (!rows.length) {
            return;
        }

        const row = rows[rows.length - 1];
        const cells = row.querySelectorAll('td');
        if (cells.length < 4) {
            return;
        }

        setInputValue(form.querySelector('input[name="weight_kg"]'), inputNumber(textToNumber(cells[1].textContent)));
        setInputValue(form.querySelector('input[name="reps"]'), String(parseInt(cells[2].textContent, 10) || 0));

        const rpeText = cells[3].textContent.trim();
        const rpe = form.querySelector('input[name="rpe"]');
        if (rpe) {
            rpe.value = rpeText === '—' || rpeText === '' ? '' : inputNumber(textToNumber(rpeText));
        }

        const warmup = form.querySelector('input[name="is_warmup"]');
        if (warmup) {
            warmup.checked = row.classList.contains('is-warmup');
        }
    }

    /** Steppers, «Repetir última serie» y calculadora de discos en cada formulario. */
    function setupSetFormExtras() {
        document.querySelectorAll('[data-set-form]').forEach(function (form) {
            const block = form.closest('.exercise-block');
            const weight = form.querySelector('input[name="weight_kg"]');
            const reps = form.querySelector('input[name="reps"]');

            wrapWithStepper(weight, WEIGHT_STEP, 0, num(WEIGHT_STEP, 1));
            wrapWithStepper(reps, REPS_STEP, 0, String(REPS_STEP));

            const actions = form.querySelector('.field--actions');
            if (actions && block) {
                const repeat = button('btn btn--secondary repeat-last', 'Repetir última serie', { 'data-repeat-last': '' });
                actions.insertBefore(repeat, actions.firstChild);
                repeat.addEventListener('click', function () {
                    repeatLastSet(block, form);
                });
                refreshRepeatButton(block);
            }

            // Ni discos ni «% del peso» en una máquina asistida: el peso es ayuda.
            if (!block || !block.hasAttribute('data-assisted')) {
                Plates.attach(form);
                Warmup.attach(form);
            }
        });
    }

    // -----------------------------------------------------------------
    // Calculadora de discos
    // -----------------------------------------------------------------

    /**
     * Discos por lado para un peso total con barra de 20 (o 15) kg.
     * Pura presentación: no toca el servidor. Se trabaja en gramos para
     * que 2,5 + 1,25 no acabe en 3,7499999.
     */
    const Plates = (function () {
        const panels = [];
        let barKg = readStore(STORAGE.barKg) === '15' ? 15 : 20;

        function plateLabel(grams) {
            const decimals = grams % 1000 === 0 ? 0 : (grams % 500 === 0 ? 1 : 2);
            return num(grams / 1000, decimals);
        }

        function plateClass(grams) {
            return 'plate plate--' + String(grams / 1000).replace('.', '-');
        }

        /**
         * @returns {{plates:number[], remainderG:number, perSideG:number}|null} null si el peso no llega a la barra
         */
        function compute(totalKg) {
            const totalG = Math.round(totalKg * 1000);
            const barG = barKg * 1000;

            if (totalG < barG) {
                return null;
            }

            const perSideG = Math.round((totalG - barG) / 2);
            let left = perSideG;
            const plates = [];

            PLATE_SET_G.forEach(function (plate) {
                while (left >= plate) {
                    plates.push(plate);
                    left -= plate;
                }
            });

            return { plates: plates, remainderG: left, perSideG: perSideG };
        }

        function render(panel) {
            const side = panel.querySelector('[data-plates-side]');
            const note = panel.querySelector('[data-plates-note]');
            const input = panel.platesInput;

            panel.querySelectorAll('[data-bar]').forEach(function (btn) {
                btn.setAttribute('aria-pressed', Number(btn.getAttribute('data-bar')) === barKg ? 'true' : 'false');
            });

            side.textContent = '';
            note.classList.remove('is-warning');

            const raw = String(input.value).replace(',', '.').trim();
            const total = parseFloat(raw);

            if (raw === '' || !Number.isFinite(total)) {
                note.textContent = 'Escribe un peso para ver los discos.';
                return;
            }

            const result = compute(total);

            if (result === null) {
                note.textContent = 'El peso (' + num(total, 1) + ' kg) es menor que la barra de ' + barKg + ' kg.';
                note.classList.add('is-warning');
                return;
            }

            if (!result.plates.length && result.remainderG === 0) {
                note.textContent = 'Solo la barra: ' + barKg + ' kg.';
                return;
            }

            result.plates.forEach(function (grams) {
                const chip = el('span', plateClass(grams), plateLabel(grams));
                chip.setAttribute('title', plateLabel(grams) + ' kg');
                side.appendChild(chip);
            });

            const loadedG = result.perSideG - result.remainderG;
            let text = 'Por lado: ' + num(loadedG / 1000, loadedG % 1000 === 0 ? 0 : 2) + ' kg';

            if (result.remainderG > 0) {
                // El resto es por lado; en total falta el doble.
                const missingKg = (result.remainderG * 2) / 1000;
                const reachableKg = (barKg * 1000 + loadedG * 2) / 1000;
                text += ' · con discos llegas a ' + num(reachableKg, 1) + ' kg: faltan '
                    + num(missingKg, missingKg % 1 === 0 ? 0 : 2) + ' kg';
                note.classList.add('is-warning');
            }

            note.textContent = text + '.';
        }

        function renderAll() {
            panels.forEach(render);
        }

        function setBar(kg) {
            barKg = kg === 15 ? 15 : 20;
            writeStore(STORAGE.barKg, String(barKg));
            renderAll();
        }

        /**
         * Botón «Discos» y panel plegable bajo el campo de peso de un formulario.
         *
         * Los dos van dentro de un envoltorio en posición absoluta (fuera del
         * flujo normal): si colgaran directos del campo, ese campo se haría
         * más alto que sus vecinos (reps, RPE) en la misma fila de la rejilla
         * y el formulario se desmontaba con `align-items: end`.
         */
        function attach(form) {
            const field = form.querySelector('[data-weight-field]');
            const input = form.querySelector('input[name="weight_kg"]');
            if (!field || !input) {
                return;
            }

            const wrap = el('div', 'plates-wrap');

            const toggle = button('btn-link plates-toggle', 'Discos', { 'aria-expanded': 'false', 'data-plates-toggle': '' });

            const panel = el('div', 'plates');
            panel.hidden = true;
            panel.platesInput = input;

            const barRow = el('div', 'plates__bar');
            barRow.appendChild(el('span', 'plates__bar-label', 'Barra'));
            const options = el('div', 'plates__bar-options');
            options.setAttribute('role', 'group');
            options.setAttribute('aria-label', 'Peso de la barra');
            [15, 20].forEach(function (kg) {
                const btn = button('plates__bar-btn', kg + ' kg', { 'data-bar': String(kg), 'aria-pressed': 'false' });
                btn.addEventListener('click', function () { setBar(kg); });
                options.appendChild(btn);
            });
            barRow.appendChild(options);

            const side = el('div', 'plates__side');
            side.setAttribute('data-plates-side', '');
            side.setAttribute('aria-label', 'Discos por lado');

            const note = el('p', 'plates__note');
            note.setAttribute('data-plates-note', '');

            panel.appendChild(barRow);
            panel.appendChild(side);
            panel.appendChild(note);

            // El panel va ANTES que el botón en el DOM: el envoltorio se ancla
            // por abajo (justo encima del campo de peso) y crece hacia arriba,
            // así que el panel, cuando se abre, empuja hacia arriba y el botón
            // «Discos» se queda fijo pegado al campo.
            wrap.appendChild(panel);
            field.appendChild(wrap);

            // El botón va en la etiqueta «Peso (kg)», en el flujo normal: si
            // viviera en el envoltorio absoluto se montaría sobre la tabla
            // de series o la caja «Sin series todavía» que hay encima.
            const label = field.querySelector('label');
            if (label) {
                label.classList.add('field__label--with-action');
                label.appendChild(toggle);
            } else {
                wrap.appendChild(toggle);
            }
            panels.push(panel);

            toggle.addEventListener('click', function () {
                const open = panel.hidden;
                panel.hidden = !open;
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.classList.toggle('is-active', open);
                if (open) {
                    render(panel);
                }
            });

            input.addEventListener('input', function () {
                if (!panel.hidden) {
                    render(panel);
                }
            });

            render(panel);
        }

        /**
         * Texto de los discos por lado de un peso, para el calentamiento:
         * «20 + 10 + 2,5 por lado» o el aviso de que no llega a la barra.
         */
        function describe(totalKg) {
            const result = compute(totalKg);

            if (result === null) {
                return 'menos que la barra de ' + barKg + ' kg';
            }

            if (!result.plates.length) {
                return result.remainderG > 0
                    ? 'la barra de ' + barKg + ' kg y algo de lastre'
                    : 'solo la barra de ' + barKg + ' kg';
            }

            const texto = result.plates.map(plateLabel).join(' + ') + ' por lado';

            return result.remainderG > 0 ? texto + ' (no sale exacto)' : texto;
        }

        return { attach: attach, describe: describe };
    })();

    // -----------------------------------------------------------------
    // Calentamiento propuesto
    // -----------------------------------------------------------------

    /**
     * Botón «Calentamiento» junto al formulario de añadir serie.
     *
     * A partir del peso objetivo (el que haya escrito el usuario en el
     * campo de peso o, si está vacío, el sugerido por la progresión)
     * propone la escalera clásica —40 % × 10, 60 % × 6 y 80 % × 3—
     * redondeada a 2,5 kg y con los discos por lado, y las registra todas
     * de una vez marcadas como calentamiento (is_warmup), así que no
     * cuentan para el volumen ni para los récords.
     */
    const Warmup = (function () {
        /** Porcentaje del peso objetivo y repeticiones de cada escalón. */
        const STEPS = [
            { percent: 40, reps: 10 },
            { percent: 60, reps: 6 },
            { percent: 80, reps: 3 }
        ];

        /** Peso objetivo: lo escrito en el campo o, si no hay, lo sugerido. */
        function targetWeight(form, block) {
            const input = form.querySelector('input[name="weight_kg"]');
            const typed = input ? parseFloat(String(input.value).replace(',', '.')) : NaN;

            if (Number.isFinite(typed) && typed > 0) {
                return typed;
            }

            const pill = block ? block.querySelector('[data-suggestion]') : null;
            const suggested = pill ? parseFloat(pill.getAttribute('data-weight')) : NaN;

            return Number.isFinite(suggested) ? suggested : 0;
        }

        /** Redondeo al múltiplo de 2,5 kg, como StrengthCalculator::roundToPlate. */
        function roundToPlate(weight) {
            return Math.round(weight / WEIGHT_STEP) * WEIGHT_STEP;
        }

        /** Las tres series propuestas para un peso objetivo. */
        function plan(target) {
            return STEPS.map(function (step) {
                return {
                    percent: step.percent,
                    reps: step.reps,
                    weight: roundToPlate((target * step.percent) / 100)
                };
            });
        }

        function render(panel) {
            const target = targetWeight(panel.warmupForm, panel.warmupBlock);
            const list = panel.querySelector('[data-warmup-list]');
            const note = panel.querySelector('[data-warmup-note]');
            const save = panel.querySelector('[data-warmup-save]');

            list.textContent = '';
            panel.warmupPlan = [];

            if (!(target > 0)) {
                note.textContent = 'Escribe primero el peso de la serie fuerte y volvemos a calcularlo.';
                save.disabled = true;
                return;
            }

            panel.warmupPlan = plan(target);

            panel.warmupPlan.forEach(function (row) {
                const item = el('li', 'warmup__row');
                item.appendChild(el('span', 'warmup__percent', row.percent + ' %'));
                item.appendChild(el('span', 'warmup__load', num(row.weight, 1) + ' kg × ' + row.reps));
                item.appendChild(el('span', 'warmup__plates', Plates.describe(row.weight)));
                list.appendChild(item);
            });

            note.textContent = 'Calculado sobre ' + num(target, 1) + ' kg. Se guardan como calentamiento, '
                + 'así que no suman volumen ni cuentan para los récords.';
            save.disabled = false;
        }

        /** Registra las tres series, una detrás de otra. */
        function saveAll(panel, form, block) {
            const save = panel.querySelector('[data-warmup-save]');
            const note = panel.querySelector('[data-warmup-note]');
            const exerciseId = form.querySelector('input[name="exercise_id"]');
            const rows = panel.warmupPlan || [];

            if (!rows.length || !exerciseId) {
                return;
            }

            save.disabled = true;
            note.textContent = 'Guardando el calentamiento…';

            let chain = Promise.resolve(null);

            rows.forEach(function (row) {
                chain = chain.then(function () {
                    return api(toPath(form.getAttribute('action')), {
                        method: 'POST',
                        body: {
                            exercise_id: exerciseId.value,
                            weight_kg: row.weight,
                            reps: row.reps,
                            rpe: null,
                            is_warmup: 1
                        }
                    });
                });
            });

            chain.then(function (response) {
                if (response && response.sets) {
                    renderSets(block, response.sets);
                    refreshSummary();
                }
                note.textContent = 'Calentamiento registrado. A por la serie fuerte.';
                panel.hidden = true;
                const toggle = panel.warmupToggle;
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.classList.remove('is-active');
                }
            }).catch(function (error) {
                note.textContent = error.message;
            }).finally(function () {
                save.disabled = false;
            });
        }

        /** Monta el botón y su panel en un formulario de añadir serie. */
        function attach(form) {
            const block = form.closest('.exercise-block');
            const actions = form.querySelector('.field--actions');

            if (!block || !actions) {
                return;
            }

            // «Aproximaciones» y no «Calentamiento»: la casilla de al lado
            // ya se llama así (marca una serie suelta) y se confundían.
            const toggle = iconButton('btn btn--secondary warmup-toggle', 'flame', 'Aproximaciones', {
                'aria-expanded': 'false',
                'data-warmup-toggle': ''
            });

            const panel = el('div', 'warmup');
            panel.hidden = true;
            panel.warmupForm = form;
            panel.warmupBlock = block;
            panel.warmupToggle = toggle;

            panel.appendChild(el('h3', 'warmup__title', 'Series de aproximación propuestas'));

            const list = el('ul', 'warmup__list');
            list.setAttribute('data-warmup-list', '');
            panel.appendChild(list);

            const note = el('p', 'warmup__note');
            note.setAttribute('data-warmup-note', '');
            panel.appendChild(note);

            const save = iconButton('btn btn--primary btn--sm', 'check', 'Registrar las 3 series', { 'data-warmup-save': '' });
            panel.appendChild(save);

            actions.insertBefore(toggle, actions.firstChild);
            form.appendChild(panel);

            toggle.addEventListener('click', function () {
                const open = panel.hidden;
                panel.hidden = !open;
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.classList.toggle('is-active', open);
                if (open) {
                    RestTimer.primeAudio();
                    render(panel);
                }
            });

            const weight = form.querySelector('input[name="weight_kg"]');
            if (weight) {
                weight.addEventListener('input', function () {
                    if (!panel.hidden) {
                        render(panel);
                    }
                });
            }

            save.addEventListener('click', function () {
                saveAll(panel, form, block);
            });
        }

        return { attach: attach };
    })();

    // -----------------------------------------------------------------
    // Superseries
    // -----------------------------------------------------------------

    /**
     * Siguiente ejercicio de la misma superserie, o null si este va suelto
     * o si es el que cierra la vuelta (ahí es donde toca descansar).
     */
    function nextSupersetBlock(block) {
        const group = block ? block.getAttribute('data-superset-group') : null;

        if (!group || block.hasAttribute('data-superset-last')) {
            return null;
        }

        let node = block.nextElementSibling;

        while (node) {
            if (node.classList && node.classList.contains('exercise-block')) {
                return node.getAttribute('data-superset-group') === group ? node : null;
            }
            node = node.nextElementSibling;
        }

        return null;
    }

    /** Lleva la vista (y el foco) al siguiente ejercicio de la superserie. */
    function goToBlock(block) {
        // entreno-foco.js enseña este ejercicio si está en «uno cada vez».
        block.dispatchEvent(new CustomEvent('fuerzalia:goto-block', { bubbles: true }));
        block.classList.add('is-next-up');
        window.setTimeout(function () { block.classList.remove('is-next-up'); }, 2500);

        // En «uno cada vez» ya se encarga entreno-foco.js de enseñarlo.
        if (document.documentElement.classList.contains('foco')) {
            return;
        }

        try {
            block.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (error) {
            block.scrollIntoView();
        }

        const input = block.querySelector('[data-set-form] input[name="weight_kg"]');
        if (input) {
            input.focus({ preventScroll: true });
        }
    }

    // -----------------------------------------------------------------
    // Nota del ejercicio
    // -----------------------------------------------------------------

    /**
     * Guarda la chuleta del ejercicio sin recargar. Sin JS el formulario
     * se envía normal y el controlador devuelve a esta misma página.
     */
    function setupNoteForms() {
        document.querySelectorAll('[data-note-form]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!hasApi()) {
                    return;
                }

                event.preventDefault();

                const box = form.closest('[data-exercise-note]');
                const textarea = form.querySelector('textarea[name="note"]');
                const saved = form.querySelector('[data-note-saved]');
                const submit = form.querySelector('button[type="submit"]');
                const value = textarea ? textarea.value : '';

                if (submit) {
                    submit.disabled = true;
                }

                api(toPath(form.getAttribute('action')), {
                    method: 'POST',
                    body: { note: value }
                }).then(function (response) {
                    const text = box ? box.querySelector('[data-note-text]') : null;
                    const note = String(response.note || '');

                    if (text) {
                        text.textContent = note === ''
                            ? 'Sin nota. Apunta aquí lo que no quieras volver a recordar.'
                            : note;
                        text.classList.toggle('is-empty', note === '');
                    }

                    if (saved) {
                        saved.textContent = note === '' ? 'Nota borrada' : 'Guardada';
                        saved.hidden = false;
                        window.setTimeout(function () { saved.hidden = true; }, 2500);
                    }
                }).catch(function (error) {
                    window.alert(error.message);
                }).finally(function () {
                    if (submit) {
                        submit.disabled = false;
                    }
                });
            });
        });
    }

    // -----------------------------------------------------------------
    // «Quitar de este entreno» (WorkoutRemovalService)
    // -----------------------------------------------------------------

    /** Clave para el aviso que se enseña tras recargar. */
    const NOTICE_KEY = 'fuerzalia-wk-aviso';

    /** Texto de la confirmación, con las series que hay ahora mismo. */
    function removeMessage(block) {
        const name = block.getAttribute('data-exercise-name') || 'este ejercicio';
        const n = block.querySelectorAll('tbody tr').length;
        return '¿Quitar «' + name + '» de este entreno? ' +
            (n === 1 ? 'Se borra su serie de hoy. ' : n > 1 ? 'Se borran sus ' + n + ' series de hoy. ' : '') +
            'La rutina no cambia.';
    }

    /**
     * Saca de la cola sin conexión (offline.js) las series de ese ejercicio
     * que aún no se han enviado: si no, al volver la red reaparecerían.
     * Se abre la misma base de datos que offline.js, con la misma forma.
     */
    function purgeQueuedSets(sessionId, exerciseId) {
        return new Promise(function (resolve) {
            if (!('indexedDB' in window)) {
                resolve(0);
                return;
            }
            let request;
            try {
                request = window.indexedDB.open('fuerzalia-offline', 1);
            } catch (e) {
                resolve(0);
                return;
            }
            request.onupgradeneeded = function () {
                if (!request.result.objectStoreNames.contains('cola')) {
                    request.result.createObjectStore('cola', { keyPath: 'id' });
                }
            };
            request.onerror = function () { resolve(0); };
            request.onsuccess = function () {
                const db = request.result;
                let removed = 0;
                let tx;
                try {
                    tx = db.transaction('cola', 'readwrite');
                } catch (e) {
                    db.close();
                    resolve(0);
                    return;
                }
                const store = tx.objectStore('cola');
                const pattern = new RegExp('/gym/entrenos/' + sessionId + '/series$');
                store.getAll().onsuccess = function (event) {
                    (event.target.result || []).forEach(function (item) {
                        const body = item && item.body ? item.body : {};
                        if (pattern.test(String(item.path || '')) && String(body.exercise_id) === String(exerciseId)) {
                            store.delete(item.id);
                            removed++;
                        }
                    });
                };
                tx.oncomplete = function () { db.close(); resolve(removed); };
                tx.onerror = tx.onabort = function () { db.close(); resolve(removed); };
            };
        });
    }

    function setupExerciseRemoval() {
        document.querySelectorAll('[data-ex-remove]').forEach(function (form) {
            const block = form.closest('.exercise-block');
            const button = form.querySelector('button[type="submit"]');
            if (!block) {
                return;
            }

            // La confirmación (app.js) se lee al enviar: se pone al día al tocar.
            if (button) {
                button.addEventListener('click', function () {
                    form.setAttribute('data-confirm', removeMessage(block));
                });
            }

            if (!hasApi()) {
                return;
            }

            // Solo llega aquí el envío ya confirmado (app.js para el primero).
            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) {
                    return;
                }
                event.preventDefault();

                const action = form.getAttribute('action') || '';
                const match = action.match(/\/gym\/entrenos\/(\d+)\/quitar$/);
                const exerciseId = (form.querySelector('input[name="exercise_id"]') || {}).value || '';
                if (!match || exerciseId === '') {
                    form.submit();
                    return;
                }
                if (button) {
                    button.disabled = true;
                }

                purgeQueuedSets(match[1], exerciseId).then(function () {
                    return api(toPath(action), { method: 'POST', body: { exercise_id: exerciseId } });
                }).then(function (data) {
                    try {
                        window.sessionStorage.setItem(NOTICE_KEY, (data && data.message) || 'Quitado de este entreno.');
                    } catch (e) { /* sin almacenamiento: no pasa nada */ }
                    // Se recarga para que la lista, las superseries y las fichas
                    // salgan ya sin el ejercicio, tal como las calcula el servidor.
                    window.location.replace(action.replace(/\/quitar$/, ''));
                }).catch(function (error) {
                    if (button) {
                        button.disabled = false;
                    }
                    // Sin conexión: offline.js lo ha dejado en la cola. Se quita
                    // ya de la pantalla (entreno-foco.js reordena las fichas).
                    if (error && error.pendiente) {
                        block.dispatchEvent(new CustomEvent('fuerzalia:block-removed', { bubbles: true }));
                        if (block.isConnected) {
                            block.hidden = true;
                        }
                        if (window.Fuerzalia.toast) {
                            window.Fuerzalia.toast('Quitado de este entreno. Se guardará al volver la red.');
                        }
                        return;
                    }
                    if (window.Fuerzalia.toast) {
                        window.Fuerzalia.toast((error && error.message) || 'No se ha podido quitar.', { type: 'error' });
                    }
                });
            });
        });

        // El aviso de la recarga anterior.
        let notice = null;
        try {
            notice = window.sessionStorage.getItem(NOTICE_KEY);
            window.sessionStorage.removeItem(NOTICE_KEY);
        } catch (e) { notice = null; }
        if (notice && window.Fuerzalia && window.Fuerzalia.toast) {
            window.Fuerzalia.toast(notice);
        }
    }

    // -----------------------------------------------------------------
    // Arranque
    // -----------------------------------------------------------------

    document.addEventListener('DOMContentLoaded', function () {
        setupSetForms();
        setupSetDeletion();
        setupNoteForms();
        setupExerciseRemoval();

        // offline.js: series de la cola que hay que volver a enseñar.
        document.addEventListener('fuerzalia:pintar-series', function (event) {
            renderSets(event.target, event.detail || []);
            refreshSummary();
        });

        document.documentElement.classList.add('has-set-list');

        // Estado inicial de la lista de series y de la barra (sin celebrar:
        // es lo que ya estaba hecho al abrir la página).
        document.querySelectorAll('.exercise-block').forEach(function (block) {
            updateBlockState(block, false);

            const more = block.querySelector('[data-add-more]');
            if (more) {
                more.addEventListener('click', function () {
                    block.classList.add('is-reopened');
                    more.hidden = true;
                    const weight = block.querySelector('[data-set-form] input[name="weight_kg"]');
                    if (weight) {
                        weight.focus();
                    }
                });
            }

            // Al tocar peso o repeticiones, las series que faltan lo reflejan.
            const form = block.querySelector('[data-set-form]');
            if (form) {
                const refresh = function () { updateBlockState(block, false); };
                form.addEventListener('input', refresh);
                form.addEventListener('click', function (event) {
                    if (event.target.closest('.stepper__btn, [data-repeat-last], [data-suggestion] button')) {
                        window.setTimeout(refresh, 0);
                    }
                });
            }
        });
        updateProgress(false);

        // Solo en entrenos en curso: la vista pinta las herramientas ocultas.
        const tools = document.querySelector('[data-workout-tools]');
        if (!tools) {
            return;
        }

        tools.hidden = false;
        setupTrainingMode(tools);
        setupSuggestions();
        setupSetFormExtras();
        RestTimer.init(tools);
    });
})();

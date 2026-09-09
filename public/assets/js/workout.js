/* =====================================================================
   Fuerzalia - Registro de entrenos.

   Mejora progresiva: la página funciona sin JavaScript con formularios
   POST normales. Si hay JS, enviamos por fetch a la MISMA ruta y
   redibujamos solo la tabla de series, sin recargar la página.
   ===================================================================== */

(function () {
    'use strict';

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
            return;
        }

        const rows = sets.map(function (set) {
            const isWarmup = Number(set.is_warmup) === 1;
            const rpe = set.rpe === null ? '—' : num(set.rpe, 1);
            const oneRm = set.estimated_1rm === null ? '—' : num(set.estimated_1rm, 1);

            return '<tr class="' + (isWarmup ? 'is-warmup' : '') + '">' +
                '<td>' + escapeHtml(set.set_number) + (isWarmup ? ' <span class="tag tag--muted">cal.</span>' : '') + '</td>' +
                '<td>' + num(set.weight_kg, 1) + ' kg</td>' +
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
            '<table class="sets-table"><thead><tr>' +
            '<th scope="col">#</th><th scope="col">Peso</th><th scope="col">Reps</th>' +
            '<th scope="col">RPE</th><th scope="col">1RM est.</th>' +
            '<th scope="col"><span class="sr-only">Acciones</span></th>' +
            '</tr></thead><tbody>' + rows + '</tbody></table>';
    }

    /** Escribe un valor en una de las cifras del resumen. */
    function writeSummary(key, value) {
        const el = document.querySelector('[data-summary="' + key + '"]');
        if (el) {
            el.textContent = value;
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

            // "1.080,5 kg" -> 1080.5
            const toNumber = function (text) {
                return parseFloat(String(text).replace(/[^\d.,-]/g, '').replace(/\./g, '').replace(',', '.')) || 0;
            };

            const weight = toNumber(cells[1].textContent);
            const r = parseInt(cells[2].textContent, 10) || 0;
            const oneRm = toNumber(cells[4].textContent);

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
        window.setTimeout(function () { box.hidden = true; }, 6000);
    }

    /** Envío de una serie por fetch. */
    function setupSetForms() {
        document.querySelectorAll('[data-set-form]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!hasApi()) {
                    return; // Sin apiFetch dejamos el envío normal del navegador.
                }

                event.preventDefault();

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
                    })
                    .catch(function (error) {
                        window.alert(error.message);
                    });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        setupSetForms();
        setupSetDeletion();
    });
})();

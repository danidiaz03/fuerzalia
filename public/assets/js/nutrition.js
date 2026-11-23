/* =====================================================================
   Fuerzalia - Nutrición.

   Dos cosas:
   1. Buscador de alimentos por fetch contra /api/nutricion/alimentos.
      Sin JavaScript el diario sigue funcionando: hay enlaces a la
      sección de alimentos y atajos con los que más usas.
   2. Gráfica de calorías de la semana.

   La clave de la API nunca está aquí: el navegador solo habla con
   nuestros propios endpoints PHP.
   ===================================================================== */

(function () {
    'use strict';

    const MIN_CHARS = 2;
    const DEBOUNCE_MS = 350;

    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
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

    function num(value, decimals) {
        return Number(value).toLocaleString('es-ES', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    // -----------------------------------------------------------------
    // Buscador de alimentos
    // -----------------------------------------------------------------

    /**
     * Conecta un bloque .food-picker: caja de búsqueda, lista de
     * resultados y formulario oculto con el id del alimento elegido.
     */
    function setupPicker(picker) {
        const input = picker.querySelector('.food-search__input');
        const results = picker.querySelector('.food-search__results');
        const form = picker.querySelector('.food-picker__form');

        if (!input || !results || !form) {
            return;
        }

        const idField = form.querySelector('.food-picker__id');
        const nameField = form.querySelector('.food-picker__name');
        const gramsField = form.querySelector('.food-picker__grams');

        let timer = null;
        let lastQuery = '';

        /** Pinta la lista de resultados. */
        function render(data) {
            if (!data.results.length) {
                results.innerHTML = '<p class="empty-state empty-state--sm">' +
                    escapeHtml(data.notice || 'Sin resultados.') + '</p>';
                results.hidden = false;
                return;
            }

            const items = data.results.map(function (food) {
                const serving = food.serving_g ? food.serving_g : 100;
                // «Tuyo» si lo creaste tú; los de marca ya llevan la marca en el nombre.
                const tag = food.is_own ? '<span class="tag">tuyo</span>' : '';

                return '<li>' +
                    '<button type="button" class="food-result" ' +
                        'data-food-id="' + escapeHtml(food.id) + '" ' +
                        'data-food-name="' + escapeHtml(food.full_name) + '" ' +
                        'data-food-serving="' + escapeHtml(serving) + '" ' +
                        'data-food-has-serving="' + (food.serving_g ? '1' : '0') + '" ' +
                        'data-food-kcal="' + escapeHtml(food.kcal_100g) + '" ' +
                        'data-food-protein="' + escapeHtml(food.protein_100g) + '">' +
                        '<span class="food-result__name">' + escapeHtml(food.full_name) + ' ' + tag + '</span>' +
                        '<span class="food-result__macros">' +
                            num(food.kcal_100g, 0) + ' kcal por 100 g · ' +
                            num(food.protein_100g, 0) + ' g de proteína' +
                        '</span>' +
                    '</button>' +
                '</li>';
            }).join('');

            let html = '<ul class="food-results">' + items + '</ul>';

            if (data.notice) {
                html += '<p class="field__hint">' + escapeHtml(data.notice) + '</p>';
            }

            results.innerHTML = html;
            results.hidden = false;
        }

        /** Lanza la búsqueda. */
        function search(force) {
            const query = input.value.trim();

            if (query.length < MIN_CHARS) {
                results.hidden = true;
                results.innerHTML = '';
                return;
            }

            if (query === lastQuery && !force) {
                return;
            }

            lastQuery = query;

            results.innerHTML = '<p class="empty-state empty-state--sm">Buscando…</p>';
            results.hidden = false;

            window.Fuerzalia.apiFetch(
                '/api/nutricion/alimentos?q=' + encodeURIComponent(query) + (force ? '&remoto=1' : '')
            ).then(render).catch(function (error) {
                results.innerHTML = '<p class="field__error">' + escapeHtml(error.message) + '</p>';
                results.hidden = false;
            });
        }

        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () { search(false); }, DEBOUNCE_MS);
        });

        // Enter busca al momento y no envía ningún formulario.
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                window.clearTimeout(timer);
                search(false);
            }
        });

        // Código leído con la cámara (barcode-scanner.js): el servidor ya
        // trata una cadena de 8 a 14 dígitos como código de barras, así que
        // basta con lanzar la misma búsqueda al momento.
        input.addEventListener('fuerzalia:barcode', function () {
            window.clearTimeout(timer);
            lastQuery = '';
            search(false);
        });

        // Elegir un resultado rellena el formulario real.
        results.addEventListener('click', function (event) {
            const button = event.target.closest('[data-food-id]');
            if (!button) {
                return;
            }

            idField.value = button.getAttribute('data-food-id');
            nameField.value = button.getAttribute('data-food-name');
            form.dataset.kcal100 = button.getAttribute('data-food-kcal') || '';
            form.dataset.protein100 = button.getAttribute('data-food-protein') || '';

            if (gramsField && !gramsField.dataset.touched) {
                gramsField.value = button.getAttribute('data-food-serving');
            }

            buildChips(button.getAttribute('data-food-has-serving') === '1'
                ? Number(button.getAttribute('data-food-serving')) : 0);
            updatePreview();

            results.hidden = true;
            input.value = '';
            lastQuery = '';

            if (gramsField) {
                gramsField.focus();
                gramsField.select();
            }
        });

        // Si el usuario toca los gramos, dejamos de sobrescribirlos.
        if (gramsField) {
            gramsField.addEventListener('input', function () {
                gramsField.dataset.touched = '1';
            });
        }

        // -------------------------------------------------------------
        // Cantidades de un toque y vista previa de lo que se suma
        // («80 g ≈ 288 kcal · 6 g de proteína»). El botón también lo dice.
        // -------------------------------------------------------------
        const chips = form.querySelector('[data-gram-chips]');
        const preview = form.querySelector('[data-food-preview]');
        const addLabel = form.querySelector('[data-add-label]');

        function currentGrams() {
            return gramsField ? Number(String(gramsField.value).replace(',', '.')) || 0 : 0;
        }

        function updatePreview() {
            const kcal100 = Number(form.dataset.kcal100);
            const grams = currentGrams();

            if (!idField.value || !Number.isFinite(kcal100) || grams <= 0) {
                if (preview) { preview.hidden = true; }
                if (addLabel) { addLabel.textContent = 'Añadir'; }
                return;
            }

            const kcal = Math.round(kcal100 * grams / 100);
            const protein = Math.round(Number(form.dataset.protein100 || 0) * grams / 100);

            if (preview) {
                preview.textContent = num(grams, grams % 1 === 0 ? 0 : 1) + ' g ≈ ' + num(kcal, 0) + ' kcal · ' +
                    num(protein, 0) + ' g de proteína';
                preview.hidden = false;
            }
            if (addLabel) {
                addLabel.textContent = 'Añadir · ' + num(kcal, 0) + ' kcal';
            }
            if (chips) {
                chips.querySelectorAll('[data-grams]').forEach(function (chip) {
                    chip.classList.toggle('is-active', Number(chip.getAttribute('data-grams')) === grams);
                });
            }
        }

        function buildChips(serving) {
            if (!chips) {
                return;
            }
            const values = [50, 100, 150, 200];
            if (serving > 0 && values.indexOf(serving) === -1) {
                values.unshift(serving);
            }
            chips.innerHTML = values.map(function (g) {
                return '<button type="button" class="chip gram-chip" data-grams="' + g + '">' +
                    num(g, 0) + ' g' + (g === serving ? ' <small>ración</small>' : '') + '</button>';
            }).join('');
            chips.hidden = false;
        }

        if (chips) {
            chips.addEventListener('click', function (event) {
                const chip = event.target.closest('[data-grams]');
                if (!chip || !gramsField) {
                    return;
                }
                gramsField.value = chip.getAttribute('data-grams');
                gramsField.dataset.touched = '1';
                updatePreview();
            });
        }

        // Los gramos cambian a mano o desde «Porción» (porciones.js escribe
        // en el mismo campo sin evento): se recalcula tras cualquier toque.
        form.addEventListener('input', updatePreview);
        form.addEventListener('change', updatePreview);
        form.addEventListener('click', function () { window.setTimeout(updatePreview, 0); });

        // No dejamos enviar el formulario sin alimento elegido.
        form.addEventListener('submit', function (event) {
            if (!idField.value) {
                event.preventDefault();
                event.stopImmediatePropagation();
                input.focus();
                results.innerHTML = '<p class="field__error">Elige antes un alimento de la lista.</p>';
                results.hidden = false;
            }
        });
    }

    // -----------------------------------------------------------------
    // Gráfica de la semana
    // -----------------------------------------------------------------
    function loadWeekChart() {
        const canvas = document.getElementById('chart-nutrition-week');

        if (!canvas || typeof window.Chart === 'undefined') {
            return;
        }

        window.Fuerzalia.apiFetch('/api/nutricion/stats/semana?dias=14').then(function (data) {
            const target = Number(data.target_kcal) || 0;

            const datasets = [{
                type: 'bar',
                label: 'Calorías',
                data: data.series.kcal,
                backgroundColor: 'rgba(232, 89, 12, .75)',
                borderRadius: 4,
                order: 2
            }];

            if (target > 0) {
                datasets.push({
                    type: 'line',
                    label: 'Objetivo',
                    data: data.labels.map(function () { return target; }),
                    borderColor: '#1c7ed6',
                    borderDash: [6, 4],
                    borderWidth: 2,
                    pointRadius: 0,
                    fill: false,
                    order: 1
                });
            }

            new window.Chart(canvas, {
                data: {
                    labels: data.labels.map(function (iso) {
                        const parts = String(iso).split('-');
                        return parts.length === 3 ? parts[2] + '/' + parts[1] : iso;
                    }),
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: '#52606d', boxWidth: 12, usePointStyle: true } }
                    },
                    scales: {
                        x: { ticks: { color: '#52606d', maxRotation: 0 }, grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            title: { display: true, text: 'kcal', color: '#52606d' },
                            ticks: { color: '#52606d' },
                            grid: { color: 'rgba(31, 41, 51, .08)' }
                        }
                    }
                }
            });
        }).catch(function (error) {
            if (canvas.parentElement) {
                const paragraph = document.createElement('p');
                paragraph.className = 'empty-state';
                paragraph.textContent = error.message;
                canvas.parentElement.replaceChildren(paragraph);
            }
        });
    }

    // -----------------------------------------------------------------
    function init() {
        if (!hasApi()) {
            return;
        }

        document.querySelectorAll('.food-picker').forEach(setupPicker);
        loadWeekChart();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

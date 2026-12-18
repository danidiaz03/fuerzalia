/* =====================================================================
   Fuerzalia - Nutrición.

   Tres cosas:
   1. Buscador de alimentos por fetch contra /api/nutricion/alimentos.
      Sin JavaScript el diario sigue funcionando: hay enlaces a la
      sección de alimentos y atajos con los que más usas.
   2. Estrella de favoritos sin recargar (POST con CSRF por fetch).
   3. Gráfica de calorías de la semana.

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

    // -----------------------------------------------------------------
    // Favoritos: estrella en los resultados, en «¿Cuánto?» y en las
    // listas. Sin JavaScript la estrella es un formulario POST normal.
    // -----------------------------------------------------------------
    const STAR_SVG = '<svg class="icon nd-fav__star" viewBox="0 0 24 24" width="24" height="24" fill="none" ' +
        'stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" aria-hidden="true" focusable="false">' +
        '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>';

    /** Formulario de la estrella, igual que el de _fav-star.php. */
    function favForm(food) {
        const on = !!food.is_favorite;
        const base = (window.Fuerzalia && window.Fuerzalia.baseUrl) || '';
        const token = (window.Fuerzalia && window.Fuerzalia.csrfToken) || '';

        return '<form method="post" action="' + escapeHtml(base + '/nutricion/alimentos/' + food.id + '/favorito') + '" ' +
                'class="inline-form" data-fav-form data-food-id="' + escapeHtml(food.id) + '">' +
            '<input type="hidden" name="_token" value="' + escapeHtml(token) + '">' +
            '<input type="hidden" name="favorito" value="' + (on ? '0' : '1') + '" data-fav-value>' +
            '<button type="submit" class="nd-sq nd-sq--sf nd-fav" aria-pressed="' + (on ? 'true' : 'false') + '" ' +
                'aria-label="Guardar ' + escapeHtml(food.full_name) + ' en favoritos" ' +
                'title="' + (on ? 'Quitar de favoritos' : 'Guardar en favoritos') + '">' + STAR_SVG + '</button>' +
        '</form>';
    }

    /** Pone en toda la página la estrella de un alimento como toca. */
    function paintFavorite(foodId, on) {
        const id = String(foodId);
        const title = on ? 'Quitar de favoritos' : 'Guardar en favoritos';

        document.querySelectorAll('[data-fav-form]').forEach(function (form) {
            if (form.getAttribute('data-food-id') !== id) { return; }
            const value = form.querySelector('[data-fav-value]');
            const button = form.querySelector('button');
            if (value) { value.value = on ? '0' : '1'; }
            if (button) { button.setAttribute('aria-pressed', on ? 'true' : 'false'); button.title = title; }
        });
        document.querySelectorAll('[data-fav-toggle]').forEach(function (button) {
            if (button.getAttribute('data-food-id') !== id) { return; }
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
            button.title = title;
        });
        document.querySelectorAll('[data-food-favorite]').forEach(function (pick) {
            if (pick.getAttribute('data-food-id') === id) {
                pick.setAttribute('data-food-favorite', on ? '1' : '0');
            }
        });
    }

    /** Marca o quita (se pinta al momento y se deshace si el servidor dice que no). */
    function saveFavorite(foodId, on) {
        if (!foodId) {
            return;
        }
        const toast = window.Fuerzalia.toast || function () {};
        paintFavorite(foodId, on);

        window.Fuerzalia.apiFetch('/nutricion/alimentos/' + encodeURIComponent(foodId) + '/favorito', {
            method: 'POST',
            body: { favorito: on ? 1 : 0 }
        }).then(function (data) {
            paintFavorite(foodId, !!data.favorite);
            toast(data.favorite ? 'Guardado en favoritos.' : 'Quitado de favoritos.');
        }).catch(function (error) {
            if (error && error.pendiente) {
                // Sin conexión: se envía al volver la red (manda el estado, no «cambiar»).
                toast(error.message);
                return;
            }
            paintFavorite(foodId, !on);
            toast(error.message, { type: 'error' });
        });
    }

    function setupFavorites() {
        document.addEventListener('submit', function (event) {
            const form = event.target.closest && event.target.closest('[data-fav-form]');
            if (!form) {
                return;
            }
            event.preventDefault();
            const value = form.querySelector('[data-fav-value]');
            saveFavorite(form.getAttribute('data-food-id'), !!value && value.value === '1');
        });
        document.addEventListener('click', function (event) {
            const button = event.target.closest('[data-fav-toggle]');
            if (!button) {
                return;
            }
            saveFavorite(button.getAttribute('data-food-id'), button.getAttribute('aria-pressed') !== 'true');
        });
    }

    function num(value, decimals) {
        return Number(value).toLocaleString('es-ES', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    // -----------------------------------------------------------------
    // Buscador de alimentos (hoja «Añadir a …»)
    // -----------------------------------------------------------------

    /**
     * Conecta un bloque .food-picker: caja de búsqueda, lista de
     * resultados y formulario con el id del alimento elegido. Con
     * JavaScript la hoja va en dos pasos: buscar y, al elegir, la cantidad.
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
        const pickedName = form.querySelector('[data-picked-name]');
        const pickedInfo = form.querySelector('[data-picked-info]');
        const backButton = form.querySelector('[data-picker-back]');
        const favToggle = form.querySelector('[data-fav-toggle]');

        // Dos pasos: se esconde lo que solo sirve sin JavaScript.
        picker.classList.add('is-enhanced');
        form.querySelectorAll('[data-picker-only]').forEach(function (el) { el.hidden = false; });
        form.querySelectorAll('[data-picker-nojs]').forEach(function (el) { el.hidden = true; });

        let timer = null;
        let lastQuery = '';

        function foodButton(food) {
            const serving = food.serving_g ? food.serving_g : 100;
            const tag = food.is_own ? ' <span class="tag">tuyo</span>' : '';

            return '<li class="nd-list__row">' +
                '<button type="button" class="nd-list__main nd-list__pick" ' +
                    'data-food-id="' + escapeHtml(food.id) + '" ' +
                    'data-food-name="' + escapeHtml(food.full_name) + '" ' +
                    'data-food-serving="' + escapeHtml(serving) + '" ' +
                    'data-food-has-serving="' + (food.serving_g ? '1' : '0') + '" ' +
                    'data-food-kcal="' + escapeHtml(food.kcal_100g) + '" ' +
                    'data-food-protein="' + escapeHtml(food.protein_100g) + '" ' +
                    'data-food-carbs="' + escapeHtml(food.carbs_100g || 0) + '" ' +
                    'data-food-fat="' + escapeHtml(food.fat_100g || 0) + '" ' +
                    'data-food-favorite="' + (food.is_favorite ? '1' : '0') + '">' +
                    '<span class="nd-list__t">' + escapeHtml(food.full_name) + tag + '</span>' +
                    '<span class="nd-list__s">100 g · ' + num(food.kcal_100g, 0) + ' kcal · ' +
                        num(food.protein_100g, 0) + ' g de proteína</span>' +
                '</button>' +
                favForm(food) +
            '</li>';
        }

        /** Pinta la lista de resultados. */
        function render(data) {
            if (!data.results.length) {
                results.innerHTML = '<p class="nd-add__empty">' +
                    escapeHtml(data.notice || 'Sin resultados.') + '</p>';
                results.hidden = false;
                return;
            }

            let html = '<ul class="nd-list food-results">' + data.results.map(foodButton).join('') + '</ul>';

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
                picker.classList.remove('is-searching');
                return;
            }

            if (query === lastQuery && !force) {
                return;
            }

            lastQuery = query;
            picker.classList.add('is-searching');

            results.innerHTML = '<p class="nd-add__empty">Buscando…</p>';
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
        // trata una cadena de 8 a 14 dígitos como código de barras.
        input.addEventListener('fuerzalia:barcode', function () {
            window.clearTimeout(timer);
            lastQuery = '';
            search(false);
        });

        /** Paso 2: el alimento elegido y su cantidad. */
        function choose(button) {
            idField.value = button.getAttribute('data-food-id');
            nameField.value = button.getAttribute('data-food-name');
            form.dataset.kcal100 = button.getAttribute('data-food-kcal') || '';
            form.dataset.protein100 = button.getAttribute('data-food-protein') || '';
            form.dataset.carbs100 = button.getAttribute('data-food-carbs') || '';
            form.dataset.fat100 = button.getAttribute('data-food-fat') || '';

            if (pickedName) {
                pickedName.textContent = button.getAttribute('data-food-name');
            }
            if (favToggle) {
                const on = button.getAttribute('data-food-favorite') === '1';
                favToggle.setAttribute('data-food-id', button.getAttribute('data-food-id'));
                favToggle.setAttribute('aria-pressed', on ? 'true' : 'false');
                favToggle.setAttribute('aria-label', 'Guardar ' + button.getAttribute('data-food-name') + ' en favoritos');
                favToggle.title = on ? 'Quitar de favoritos' : 'Guardar en favoritos';
            }
            if (pickedInfo) {
                pickedInfo.textContent = 'Cada 100 g: ' + num(form.dataset.kcal100 || 0, 0) + ' kcal · proteína ' +
                    num(form.dataset.protein100 || 0, 0) + ' g · hidratos ' + num(form.dataset.carbs100 || 0, 0) +
                    ' g · grasa ' + num(form.dataset.fat100 || 0, 0) + ' g';
            }

            const hasServing = button.getAttribute('data-food-has-serving') === '1';
            const serving = Number(button.getAttribute('data-food-serving')) || 100;
            if (gramsField) {
                gramsField.value = hasServing ? serving : 100;
            }

            buildChips(hasServing ? serving : 0);
            updatePreview();

            picker.classList.add('is-picked');
            results.hidden = true;
            input.value = '';
            lastQuery = '';
            picker.classList.remove('is-searching');

            const panel = picker.querySelector('.sheet__panel');
            if (panel) {
                panel.scrollTop = 0;
            }
            if (pickedName) {
                pickedName.focus({ preventScroll: true });
            }
        }

        picker.addEventListener('click', function (event) {
            const button = event.target.closest('button.nd-list__pick[data-food-id]');
            if (button && picker.contains(button)) {
                choose(button);
            }
        });

        if (backButton) {
            backButton.addEventListener('click', function () {
                picker.classList.remove('is-picked');
                input.focus();
            });
        }

        // Al cerrar la hoja se vuelve a empezar por la búsqueda.
        picker.addEventListener('toggle', function () {
            if (!picker.open) {
                picker.classList.remove('is-picked');
            }
        });

        // -------------------------------------------------------------
        // Cantidades de un toque y vista previa de lo que se suma. El
        // botón también lo dice: «Añadir 150 g · 540 kcal».
        // -------------------------------------------------------------
        const chips = form.querySelector('[data-gram-chips]');
        const preview = form.querySelector('[data-food-preview]');
        const addLabel = form.querySelector('[data-add-label]');

        function currentGrams() {
            return gramsField ? Number(String(gramsField.value).replace(',', '.')) || 0 : 0;
        }

        function setPreview(key, text) {
            const el = preview && preview.querySelector('[data-pv="' + key + '"]');
            if (el) {
                el.textContent = text;
            }
        }

        function updatePreview() {
            const kcal100 = Number(form.dataset.kcal100);
            const grams = currentGrams();

            if (!idField.value || !Number.isFinite(kcal100) || grams <= 0) {
                if (preview) { preview.hidden = true; }
                if (addLabel) { addLabel.textContent = 'Añadir'; }
                return;
            }

            const per = function (key) { return Math.round(Number(form.dataset[key] || 0) * grams / 100); };
            const kcal = Math.round(kcal100 * grams / 100);

            if (preview) {
                setPreview('kcal', num(kcal, 0));
                setPreview('protein', num(per('protein100'), 0) + ' g');
                setPreview('carbs', num(per('carbs100'), 0) + ' g');
                setPreview('fat', num(per('fat100'), 0) + ' g');
                preview.hidden = false;
            }
            if (addLabel) {
                addLabel.textContent = 'Añadir ' + num(grams, grams % 1 === 0 ? 0 : 1) + ' g · ' + num(kcal, 0) + ' kcal';
            }
            if (chips) {
                chips.querySelectorAll('[data-grams]').forEach(function (chip) {
                    const on = Number(chip.getAttribute('data-grams')) === grams;
                    chip.classList.toggle('is-active', on);
                    chip.setAttribute('aria-pressed', on ? 'true' : 'false');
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
                return '<button type="button" class="gram-chip" aria-pressed="false" data-grams="' + g + '">' +
                    num(g, 0) + ' g' + (g === serving ? ' <small>ración</small>' : '') + '</button>';
            }).join('');
            chips.hidden = false;
        }

        /** Gramos a mano: fuera del modo «Porción» (porciones.js). */
        function toGramsMode() {
            const mode = form.querySelector('[data-portion-mode="grams"]');
            if (mode && !mode.classList.contains('is-active')) {
                mode.click();
            }
        }

        if (chips) {
            chips.addEventListener('click', function (event) {
                const chip = event.target.closest('[data-grams]');
                if (!chip || !gramsField) {
                    return;
                }
                toGramsMode();
                gramsField.value = chip.getAttribute('data-grams');
                updatePreview();
            });
        }

        form.addEventListener('fuerzalia:step', toGramsMode);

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
                picker.classList.remove('is-picked');
                input.focus();
                results.innerHTML = '<p class="field__error">Elige antes un alimento de la lista.</p>';
                results.hidden = false;
            }
        });
    }

    // -----------------------------------------------------------------
    // Botones − / + de una cantidad ([data-stepper] con [data-step])
    // -----------------------------------------------------------------
    function setupSteppers() {
        document.addEventListener('click', function (event) {
            const button = event.target.closest('[data-stepper] [data-step]');
            if (!button) {
                return;
            }
            const box = button.closest('[data-stepper]');
            const field = box.querySelector('input[type="number"]');
            if (!field) {
                return;
            }
            const step = Number(button.getAttribute('data-step')) || 0;
            const min = Number(field.min) || 0;
            const max = Number(field.max) || Infinity;
            const now = Number(String(field.value).replace(',', '.')) || 0;
            const next = Math.min(max, Math.max(min, Math.round((now + step) * 100) / 100));
            field.value = next;
            if (field.form) {
                field.form.dispatchEvent(new CustomEvent('fuerzalia:step'));
            }
            field.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    // -----------------------------------------------------------------
    // Hoja de editar una entrada: lo que suma la cantidad nueva
    // -----------------------------------------------------------------
    function setupEditPreview(form) {
        const text = form.querySelector('[data-edit-text]');
        const field = form.querySelector('[data-preview-qty]') || form.querySelector('input[name="quantity"]');
        if (!text || !field) {
            return;
        }
        form.addEventListener('input', function () {
            const q = Number(String(field.value).replace(',', '.')) || 0;
            const v = function (key) { return Math.round(Number(form.getAttribute('data-' + key)) * q); };
            // Botón «Añadir al diario · 612 kcal»: solo cambia la cifra.
            if (text.hasAttribute('data-edit-kcal-only')) {
                text.textContent = num(v('kcal'), 0);
                return;
            }
            text.textContent = num(v('kcal'), 0) + ' kcal · proteína ' + num(v('protein'), 0) + ' g · hidratos ' +
                num(v('carbs'), 0) + ' g · grasa ' + num(v('fat'), 0) + ' g';
        });
    }

    // -----------------------------------------------------------------
    // Pestañas de las listas (frecuentes, plantillas, recetas)
    // -----------------------------------------------------------------
    function setupTabs(box) {
        const list = box.querySelector('[data-tabs-list]');
        if (!list) {
            return;
        }
        const tabs = list.querySelectorAll('[data-tab]');
        const panels = box.querySelectorAll('[data-tab-panel]');
        list.hidden = false;
        box.classList.add('is-enhanced');

        function show(name) {
            tabs.forEach(function (tab) {
                const on = tab.getAttribute('data-tab') === name;
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
                tab.tabIndex = on ? 0 : -1;
            });
            panels.forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-tab-panel') !== name;
            });
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { show(tab.getAttribute('data-tab')); });
            tab.addEventListener('keydown', function (event) {
                if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                    return;
                }
                const next = tabs[(i + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
                next.focus();
                show(next.getAttribute('data-tab'));
            });
        });

        // Empieza en la pestaña que trae marcada la vista (Favoritos si hay).
        const first = list.querySelector('[data-tab][aria-selected="true"]') || tabs[0];
        show(first.getAttribute('data-tab'));
    }

    // -----------------------------------------------------------------
    // Detalles del diario
    // -----------------------------------------------------------------
    function setupDiary() {
        // La lupa de la cabecera abre la hoja de añadir de la comida que toca.
        document.querySelectorAll('[data-open-add]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                const sheet = document.getElementById('anadir-' + link.getAttribute('data-open-add'));
                if (!sheet) {
                    return;
                }
                event.preventDefault();
                sheet.open = true;
                const field = sheet.querySelector('.food-search__input');
                if (field) {
                    window.setTimeout(function () { field.focus(); }, 60);
                }
            });
        });

        // «Repetir un menú»: otra fecha cualquiera, además de los tres días.
        document.querySelectorAll('[data-copy-other-wrap]').forEach(function (wrap) {
            const field = wrap.querySelector('[data-copy-other]');
            const form = wrap.closest('form');
            if (!field || !form) {
                return;
            }
            wrap.hidden = false;
            field.addEventListener('change', function () {
                form.querySelectorAll('input[type="radio"][name="from_date"]').forEach(function (radio) {
                    radio.checked = false;
                });
                field.name = field.value ? 'from_date' : '';
            });
            form.addEventListener('change', function (event) {
                if (event.target.type === 'radio') {
                    field.value = '';
                    field.removeAttribute('name');
                }
            });
        });

        // En escritorio las hojas salen centradas: Escape también las cierra.
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }
            const open = document.querySelector('details.nd-sheet[open]');
            if (open) {
                open.open = false;
                const trigger = open.querySelector('.sheet__trigger');
                if (trigger) {
                    trigger.focus();
                }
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
        document.querySelectorAll('[data-edit-preview]').forEach(setupEditPreview);
        document.querySelectorAll('[data-tabs]').forEach(setupTabs);
        setupFavorites();
        setupSteppers();
        setupDiary();
        loadWeekChart();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

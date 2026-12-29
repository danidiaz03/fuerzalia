/* =====================================================================
   Fuerzalia - Crear ejercicios sin salir de la página.

   El parcial exercise-quick-create.php pone un mini formulario junto al
   selector de ejercicios. Aquí se envía por fetch y el ejercicio nuevo
   se mete en el <select> ya elegido, en el grupo muscular que le toca.
   Sin JavaScript el formulario se envía normal y la página se recarga.
   ===================================================================== */

(function () {
    'use strict';

    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
    }

    function toPath(url) {
        const base = (window.Fuerzalia && window.Fuerzalia.baseUrl) || '';
        return base && url.indexOf(base) === 0 ? url.slice(base.length) : url;
    }

    /** Añade el ejercicio al selector, en su optgroup, y lo deja elegido. */
    function addToSelect(select, exercise) {
        const option = document.createElement('option');
        option.value = String(exercise.id);
        option.textContent = exercise.name;
        option.setAttribute('data-equipment', exercise.equipment || '');
        option.setAttribute('data-equipment-label', exercise.equipment_label || '');

        let group = select.querySelector('optgroup[data-group="' + exercise.muscle_group + '"]');

        if (!group) {
            group = document.createElement('optgroup');
            group.label = exercise.group_label;
            group.setAttribute('data-group', exercise.muscle_group);
            select.appendChild(group);
        }

        group.appendChild(option);
        select.value = option.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    /**
     * Rediseño «Patio»: la hoja «Añadir ejercicios» del editor de rutina
     * es una lista de casillas. El ejercicio nuevo entra arriba, marcado.
     */
    function addToList(list, exercise) {
        const item = document.createElement('li');
        item.setAttribute('data-pick-item', '');
        item.setAttribute('data-group', exercise.muscle_group);
        item.setAttribute('data-equipment', exercise.equipment || '');
        item.setAttribute('data-name', [exercise.name, exercise.group_label, exercise.equipment_label].join(' '));

        const label = document.createElement('label');
        label.className = 'gy-pickrow';

        const main = document.createElement('span');
        main.className = 'gy-row__main';
        const title = document.createElement('span');
        title.className = 'gy-row__t';
        title.textContent = exercise.name;
        const sub = document.createElement('span');
        sub.className = 'gy-row__s';
        sub.textContent = (exercise.group_label || '') + ' · creado por ti';
        main.appendChild(title);
        main.appendChild(sub);

        const box = document.createElement('input');
        box.type = 'checkbox';
        box.name = 'exercise_ids[]';
        box.value = String(exercise.id);
        box.checked = true;

        const check = document.createElement('span');
        check.className = 'gy-check';
        check.setAttribute('aria-hidden', 'true');
        check.innerHTML = '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>';

        label.appendChild(main);
        label.appendChild(box);
        label.appendChild(check);
        item.appendChild(label);
        list.insertBefore(item, list.firstChild);
        list.dispatchEvent(new Event('gy:added'));
        box.focus();
    }

    function setup(details) {
        const form = details.querySelector('form');
        const picker = details.closest('[data-exercise-picker]');
        const select = picker ? picker.querySelector('select[name="exercise_id"]') : null;
        const list = picker ? picker.querySelector('[data-pick-list]') : null;
        const errorBox = details.querySelector('[data-quick-error]');

        if (!form || (!select && !list)) {
            return;
        }

        // Lo que ya habías escrito y elegido al buscar no se repite aquí.
        details.addEventListener('toggle', function () {
            const search = picker.querySelector('input[type="search"]');
            const name = form.querySelector('input[name="name"]');
            if (!details.open || !search || !name || name.value !== '') {
                return;
            }
            name.value = search.value.trim();
            [['Músculo', 'muscle_group'], ['Material', 'equipment']].forEach(function (pair) {
                const chip = picker.querySelector('[role="group"][aria-label="' + pair[0] + '"] .is-active');
                const field = form.querySelector('select[name="' + pair[1] + '"]');
                if (chip && field && chip.getAttribute('data-value')) {
                    field.value = chip.getAttribute('data-value');
                }
            });
        });

        form.addEventListener('submit', function (event) {
            if (!hasApi()) {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            const button = form.querySelector('button[type="submit"]');
            const data = new FormData(form);
            const name = String(data.get('name') || '').trim();

            if (errorBox) {
                errorBox.hidden = true;
            }

            if (!name) {
                if (errorBox) {
                    errorBox.textContent = 'Ponle un nombre al ejercicio.';
                    errorBox.hidden = false;
                }
                return;
            }

            if (button) {
                button.disabled = true;
            }

            window.Fuerzalia.apiFetch(toPath(form.getAttribute('action')), {
                method: 'POST',
                body: {
                    name: name,
                    muscle_group: data.get('muscle_group'),
                    equipment: data.get('equipment')
                }
            }).then(function (response) {
                form.reset();
                details.open = false;
                if (list) {
                    addToList(list, response.exercise);
                } else {
                    addToSelect(select, response.exercise);
                    select.focus();
                }
            }).catch(function (error) {
                if (errorBox) {
                    errorBox.textContent = error.message;
                    errorBox.hidden = false;
                } else {
                    window.alert(error.message);
                }
            }).finally(function () {
                if (button) {
                    button.disabled = false;
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-quick-exercise]').forEach(setup);
    });
})();

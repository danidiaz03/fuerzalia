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

    function setup(details) {
        const form = details.querySelector('form');
        const picker = details.closest('[data-exercise-picker]');
        const select = picker ? picker.querySelector('select[name="exercise_id"]') : null;
        const errorBox = details.querySelector('[data-quick-error]');

        if (!form || !select) {
            return;
        }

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
                addToSelect(select, response.exercise);
                form.reset();
                details.open = false;
                select.focus();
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

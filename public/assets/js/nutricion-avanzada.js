/* =====================================================================
   Fuerzalia - Nutrición avanzada.

   Solo una cosa: el buscador «¿Qué tienes en la nevera?». El campo de
   texto sigue siendo el que manda (es lo que viaja en el formulario);
   debajo se pintan los ingredientes como chips para verlos de un vistazo
   y poder quitar uno con un toque.

   Sin JavaScript la página funciona igual: se escribe la lista separada
   por comas y se pulsa «Buscar recetas».
   ===================================================================== */

(function () {
    'use strict';

    var MAX_INGREDIENTS = 20;

    /** Separa «huevo, arroz; pollo» en una lista limpia y sin repetidos. */
    function parse(value) {
        var seen = {};
        var list = [];

        String(value || '').split(/[,;\n]+/).forEach(function (part) {
            var name = part.trim().slice(0, 60);

            if (name === '') {
                return;
            }

            var key = name.toLowerCase();

            if (seen[key] || list.length >= MAX_INGREDIENTS) {
                return;
            }

            seen[key] = true;
            list.push(name);
        });

        return list;
    }

    function setupFridge(form) {
        var input = form.querySelector('[data-fridge-input]');
        var box = form.querySelector('[data-fridge-chips]');

        if (!input || !box) {
            return;
        }

        function render() {
            var list = parse(input.value);

            box.replaceChildren();

            if (list.length === 0) {
                box.hidden = true;
                return;
            }

            list.forEach(function (name) {
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'chip chip--ingredient';
                chip.textContent = name;
                chip.title = 'Quitar «' + name + '»';
                chip.setAttribute('aria-label', 'Quitar ' + name);
                chip.addEventListener('click', function () {
                    input.value = parse(input.value).filter(function (other) {
                        return other !== name;
                    }).join(', ');
                    render();
                    input.focus();
                });
                box.appendChild(chip);
            });

            box.hidden = false;
        }

        input.addEventListener('input', render);
        input.addEventListener('change', render);
        render();
    }

    function init() {
        document.querySelectorAll('[data-fridge]').forEach(setupFridge);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

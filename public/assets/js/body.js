/* =====================================================================
   Fuerzalia - Comparar dos fotos de progreso.

   Mejora progresiva: la página ya enseña las dos fotos lado a lado y el
   formulario de elegirlas funciona sin JavaScript. Esto solo añade el
   bloque de fundido (una foto encima de otra con un deslizador de
   opacidad), que va oculto con el atributo hidden hasta que este archivo
   lo destapa. Así nadie ve un control muerto si el script no carga.

   Nada de JS en línea: la CSP del proyecto no lo permite.
   ===================================================================== */

(function () {
    'use strict';

    function init() {
        const block = document.querySelector('[data-compare-fade]');
        const range = document.querySelector('[data-compare-range]');
        const top = document.querySelector('[data-compare-top]');

        if (!block || !range || !top) {
            return;
        }

        // A partir de aquí el fundido ya es usable: se destapa.
        block.hidden = false;

        function apply() {
            const value = Number(range.value);
            top.style.opacity = String((isNaN(value) ? 50 : value) / 100);
        }

        range.addEventListener('input', apply);
        apply();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

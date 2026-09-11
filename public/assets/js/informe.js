/**
 * Fuerzalia - Botón "Imprimir" del informe mensual (/informes/{aaaa-mm}).
 * Nada más: la ventana de impresión del navegador ya deja guardar como PDF.
 */
(function () {
    'use strict';

    document.querySelectorAll('[data-print-page]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });
})();

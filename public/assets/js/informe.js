/**
 * Fuerzalia - Informe mensual.
 *   - /informes/{aaaa-mm}: botón «Imprimir» (la ventana de impresión ya
 *     deja guardar como PDF).
 *   - /informes: «Compartir» manda el PDF con el menú de compartir del
 *     móvil. Si el navegador no sabe compartir archivos, el botón se
 *     queda oculto (lleva hidden en el HTML) y queda «Descargar PDF».
 */
(function () {
    'use strict';

    document.querySelectorAll('[data-print-page]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });

    const share = document.querySelector('[data-report-share]');
    const pdf = document.querySelector('[data-report-pdf]');

    function canShareFiles() {
        if (typeof navigator.share !== 'function' || typeof navigator.canShare !== 'function') {
            return false;
        }
        try {
            return navigator.canShare({ files: [new File(['x'], 'p.pdf', { type: 'application/pdf' })] });
        } catch (error) {
            return false;
        }
    }

    if (!share || !pdf || !canShareFiles()) {
        return;
    }

    share.hidden = false;
    share.addEventListener('click', function () {
        share.disabled = true;
        fetch(pdf.href, { credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) { throw new Error('pdf'); }
                return response.blob();
            })
            .then(function (blob) {
                const name = pdf.getAttribute('download') || 'fuerzalia-informe.pdf';
                return navigator.share({
                    files: [new File([blob], name, { type: 'application/pdf' })],
                    title: 'Mi informe de Fuerzalia'
                });
            })
            .catch(function () {
                // Cancelar el menú de compartir no es un error que mostrar.
            })
            .finally(function () {
                share.disabled = false;
            });
    });
})();

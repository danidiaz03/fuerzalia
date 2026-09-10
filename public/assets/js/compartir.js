/* =====================================================================
   Fuerzalia - Botón "Compartir" de la tarjeta de progreso semanal.

   El enlace de descarga funciona siempre, sin JavaScript (es un <a
   download>). Este script solo se ocupa de mostrar y activar el botón
   "Compartir" cuando el navegador admite compartir archivos con
   navigator.share(); si no lo admite, el botón se queda oculto (lo
   marca el propio HTML con "hidden") y no aparece para nadie.
   ===================================================================== */

(function () {
    'use strict';

    function canShareFiles() {
        if (typeof navigator.share !== 'function' || typeof navigator.canShare !== 'function') {
            return false;
        }

        try {
            const probe = new File(['x'], 'probe.png', { type: 'image/png' });
            return navigator.canShare({ files: [probe] });
        } catch (error) {
            return false;
        }
    }

    function init() {
        const btn = document.getElementById('btn-compartir');
        const img = document.querySelector('.share-preview');

        if (!btn || !img || !canShareFiles()) {
            return;
        }

        btn.hidden = false;

        btn.addEventListener('click', function () {
            btn.disabled = true;

            fetch(img.src)
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('No se pudo generar la imagen.');
                    }
                    return response.blob();
                })
                .then(function (blob) {
                    const file = new File([blob], 'fuerzalia-semana.png', { type: 'image/png' });

                    if (!navigator.canShare({ files: [file] })) {
                        throw new Error('Este navegador no admite compartir esta imagen.');
                    }

                    return navigator.share({
                        files: [file],
                        title: 'Mi semana en Fuerzalia'
                    });
                })
                .catch(function () {
                    // El usuario puede haber cancelado el diálogo de compartir:
                    // no es un error que haya que mostrar.
                })
                .finally(function () {
                    btn.disabled = false;
                });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

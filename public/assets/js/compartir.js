/* =====================================================================
   Fuerzalia - Compartir tu semana.

   Sin JavaScript todo funciona: las casillas «Qué se ve» se aplican con
   su botón y «Guardar imagen» es un <a download>. Esto añade:
     - la vista previa cambia al momento al marcar o desmarcar,
     - la imagen sale con el color del acento que tengas elegido,
     - «Compartir» (oculto con hidden en el HTML) aparece solo si el
       navegador sabe compartir archivos con navigator.share().
   ===================================================================== */

(function () {
    'use strict';

    const ACCENTS = ['azul', 'naranja', 'verde', 'morado', 'rosa'];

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
        const img = document.querySelector('[data-share-preview]');
        const form = document.querySelector('[data-share-form]');
        const download = document.querySelector('[data-share-download]');
        const btn = document.getElementById('btn-compartir');

        if (!img || !form) {
            return;
        }

        const base = img.getAttribute('src').split('?')[0];
        const accent = document.documentElement.getAttribute('data-accent');

        function currentUrl() {
            const parts = [];
            form.querySelectorAll('input[name="ver[]"]:checked').forEach(function (input) {
                parts.push(input.value);
            });
            let url = base + '?ver=' + encodeURIComponent(parts.join(','));
            if (accent && ACCENTS.indexOf(accent) !== -1 && accent !== 'azul') {
                url += '&acento=' + accent;
            }
            return url;
        }

        function refresh() {
            const url = currentUrl();
            if (img.getAttribute('src') !== url) {
                img.setAttribute('src', url);
            }
            if (download) { download.setAttribute('href', url); }
        }

        // Con JS, el botón «Ver cómo queda» sobra: se aplica al momento.
        const apply = form.querySelector('[data-share-apply]');
        if (apply) { apply.hidden = true; }
        form.addEventListener('change', refresh);
        form.addEventListener('submit', function (event) { event.preventDefault(); refresh(); });
        refresh();

        if (!btn || !canShareFiles()) {
            return;
        }

        btn.hidden = false;

        btn.addEventListener('click', function () {
            btn.disabled = true;

            fetch(currentUrl(), { credentials: 'same-origin' })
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
                    // Cancelar el menú de compartir no es un error que mostrar.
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

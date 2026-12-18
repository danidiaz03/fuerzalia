/* =====================================================================
   Fuerzalia - Ayudas pequeñas de las pantallas de entrenador y social
   (rediseño «Patio»). Todo funciona sin JavaScript; esto solo añade:

   - [data-soc-copy="texto"]: copia al portapapeles y lo anuncia.
   - [data-soc-share]: compartir con el menú del móvil (navigator.share).
     Sin soporte, el botón se queda oculto (lleva «hidden» en el HTML).
   - [data-soc-photo-input]: vista previa de la foto elegida.
   - [data-soc-filter="selector"]: filtra una lista mientras se escribe.
   ===================================================================== */

(function () {
    'use strict';

    function announce(el, text) {
        const scope = el.closest('section, form, .soc') || document;
        const status = scope.querySelector('[data-soc-copy-status]');

        if (status) {
            status.textContent = '';
            window.setTimeout(function () { status.textContent = text; }, 30);
        }
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();

            try {
                document.execCommand('copy') ? resolve() : reject(new Error('copy'));
            } catch (error) {
                reject(error);
            } finally {
                area.remove();
            }
        });
    }

    function initCopy() {
        document.querySelectorAll('[data-soc-copy]').forEach(function (button) {
            button.addEventListener('click', function () {
                const label = button.getAttribute('data-soc-copied') || 'Copiado';

                copyText(button.getAttribute('data-soc-copy') || '').then(function () {
                    button.classList.add('is-done');
                    announce(button, label);
                    window.setTimeout(function () { button.classList.remove('is-done'); }, 1600);
                }).catch(function () {
                    announce(button, 'No se ha podido copiar. Mantén pulsado el enlace para copiarlo.');
                });
            });
        });
    }

    function initShare() {
        if (typeof navigator.share !== 'function') {
            return;
        }

        document.querySelectorAll('[data-soc-share]').forEach(function (button) {
            button.hidden = false;
            button.addEventListener('click', function () {
                navigator.share({
                    title: button.getAttribute('data-share-title') || document.title,
                    text: button.getAttribute('data-share-text') || '',
                    url: button.getAttribute('data-share-url') || location.href
                }).catch(function () { /* cancelado */ });
            });
        });
    }

    function initPhoto() {
        document.querySelectorAll('[data-soc-photo-input]').forEach(function (input) {
            const wrap = input.closest('[data-soc-photo]');
            const preview = wrap ? wrap.querySelector('[data-soc-photo-preview]') : null;

            input.addEventListener('change', function () {
                const file = input.files && input.files[0];

                if (!preview || !file || !/^image\//.test(file.type)) {
                    return;
                }

                const img = document.createElement('img');
                img.alt = '';
                img.src = URL.createObjectURL(file);
                preview.textContent = '';
                preview.appendChild(img);
            });
        });
    }

    function initFilter() {
        document.querySelectorAll('[data-soc-filter]').forEach(function (input) {
            const items = document.querySelectorAll(input.getAttribute('data-soc-filter'));
            const empty = document.querySelector('[data-soc-filter-empty]');

            input.addEventListener('input', function () {
                const q = input.value.trim().toLowerCase();
                let shown = 0;

                items.forEach(function (item) {
                    const match = q === '' || (item.getAttribute('data-name') || item.textContent).toLowerCase().indexOf(q) !== -1;
                    item.hidden = !match;
                    shown += match ? 1 : 0;
                });

                if (empty) {
                    empty.hidden = shown !== 0;
                }
            });
        });
    }

    // [data-soc-open="id"]: abre el <details id="id"> y lleva el foco dentro.
    function initOpen() {
        document.querySelectorAll('[data-soc-open]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                const target = document.getElementById(link.getAttribute('data-soc-open'));

                if (!target) {
                    return;
                }

                event.preventDefault();
                target.open = true;
                target.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });

                const field = target.querySelector('input:not([type=hidden]), textarea');

                if (field) {
                    field.focus({ preventScroll: true });
                }
            });
        });
    }

    function init() {
        initOpen();
        initCopy();
        initShare();
        initPhoto();
        initFilter();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

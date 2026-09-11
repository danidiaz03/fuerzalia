/* =====================================================================
   Fuerzalia - Botones «Copiar» de Conexiones y de la guía de Atajos
   (cardio-y-salud).

   Copia al portapapeles el token recién creado o el JSON de ejemplo.
   Sin JavaScript el texto sigue estando ahí para seleccionarlo a mano:
   el botón es una comodidad, no la única forma.
   ===================================================================== */

(function () {
    'use strict';

    /** Copia un texto usando la API moderna y, si no está, el truco de siempre. */
    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        // Sin HTTPS (o en un navegador viejo) no hay navigator.clipboard:
        // se copia desde un textarea temporal fuera de la pantalla.
        return new Promise(function (resolve, reject) {
            const helper = document.createElement('textarea');
            helper.value = text;
            helper.setAttribute('readonly', 'readonly');
            helper.style.position = 'absolute';
            helper.style.left = '-9999px';
            document.body.appendChild(helper);
            helper.select();

            let ok = false;
            try {
                ok = document.execCommand('copy');
            } catch (error) {
                ok = false;
            }

            document.body.removeChild(helper);

            if (ok) {
                resolve();
            } else {
                reject(new Error('No se ha podido copiar.'));
            }
        });
    }

    /** Cambia el texto del botón un momento para confirmar la copia. */
    function flash(button, message) {
        const original = button.getAttribute('data-original-label') || button.innerHTML;
        button.setAttribute('data-original-label', original);
        button.textContent = message;
        button.disabled = true;

        window.setTimeout(function () {
            button.innerHTML = original;
            button.disabled = false;
        }, 1800);
    }

    function init() {
        const buttons = document.querySelectorAll('[data-copy-button]');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                const targetId = button.getAttribute('data-copy-target');
                const source = targetId ? document.getElementById(targetId) : null;

                if (!source) {
                    return;
                }

                copyText(source.textContent.trim()).then(function () {
                    flash(button, 'Copiado');
                }).catch(function () {
                    flash(button, 'Selecciona y copia a mano');
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

/* =====================================================================
   Fuerzalia - Perfil: apariencia y borrar la cuenta.

   - Tema (Automático / Claro / Oscuro): lo guarda el navegador, igual
     que el botón de la luna de la cabecera (clave «fuerzalia-theme» que
     lee theme.js). Se aplica al momento.
   - Color, letra y contraste: se ven al momento como vista previa; se
     guardan en la cuenta con el botón del formulario.
   - Borrar la cuenta: el botón se activa al escribir BORRAR. Sin
     JavaScript el servidor lo comprueba igual.
   ===================================================================== */

(function () {
    'use strict';

    const root = document.documentElement;
    const CLAVE_TEMA = 'fuerzalia-theme';

    function leerTema() {
        try {
            const t = window.localStorage.getItem(CLAVE_TEMA);
            return t === 'dark' || t === 'light' ? t : 'auto';
        } catch (error) {
            return 'auto';
        }
    }

    function aplicarTema(valor) {
        try {
            if (valor === 'dark' || valor === 'light') {
                root.setAttribute('data-theme', valor);
                window.localStorage.setItem(CLAVE_TEMA, valor);
            } else {
                root.removeAttribute('data-theme');
                window.localStorage.removeItem(CLAVE_TEMA);
            }
        } catch (error) {
            /* Sin almacenamiento: vale para esta página. */
        }
    }

    function setupApariencia() {
        const grupo = document.querySelector('[data-theme-choice]');
        if (grupo) {
            const actual = leerTema();
            grupo.querySelectorAll('input[name="tema"]').forEach(function (radio) {
                radio.checked = radio.value === actual;
                radio.addEventListener('change', function () {
                    if (radio.checked) {
                        aplicarTema(radio.value);
                    }
                });
            });
            grupo.hidden = false;
        }

        const form = document.querySelector('[data-appearance-form]');
        if (!form) {
            return;
        }

        // Vista previa: los mismos atributos que escribe el servidor en <html>.
        form.addEventListener('change', function (event) {
            const campo = event.target;
            if (campo.name === 'accent') {
                if (campo.value === 'azul') {
                    root.removeAttribute('data-accent');
                } else {
                    root.setAttribute('data-accent', campo.value);
                }
            } else if (campo.name === 'font_size') {
                if (campo.value === 'normal') {
                    root.removeAttribute('data-font-size');
                } else {
                    root.setAttribute('data-font-size', campo.value);
                }
            } else if (campo.name === 'contrast') {
                if (campo.checked) {
                    root.setAttribute('data-contrast', 'alto');
                } else {
                    root.removeAttribute('data-contrast');
                }
            }
        });
    }

    function setupBorrar() {
        const form = document.querySelector('[data-delete-account]');
        if (!form) {
            return;
        }
        const campo = form.querySelector('[data-delete-word]');
        const boton = form.querySelector('[data-delete-button]');
        if (!campo || !boton) {
            return;
        }

        function comprobar() {
            boton.disabled = campo.value.trim().toUpperCase() !== 'BORRAR';
        }
        campo.addEventListener('input', comprobar);
        comprobar();
    }

    function init() {
        setupApariencia();
        setupBorrar();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

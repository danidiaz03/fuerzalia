/* =====================================================================
   Fuerzalia - Perfil: apariencia y borrar la cuenta.

   - Tema (Automático / Claro / Oscuro): lo guarda el navegador, igual
     que el botón de la luna de la cabecera (clave «fuerzalia-theme» que
     lee theme.js). Se aplica al momento.
   - Color, letra y contraste: se ven al momento como vista previa; se
     guardan en la cuenta con el botón del formulario.
   - Borrar la cuenta: el botón se activa al escribir BORRAR. Sin
     JavaScript el servidor lo comprueba igual.
   - Foto de perfil: el botón de la cámara abre el selector, la foto se
     reduce aquí (lado mayor 1024 px, JPEG) para que suba rápido y quepa
     en cualquier servidor, se ve al momento y se envía sola. Sin
     JavaScript queda el campo de archivo con «Guardar la foto».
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

    /** Lado mayor de la foto que se sube; el servidor la deja en 256 px. */
    const LADO_FOTO = 1024;
    const TIPOS_FOTO = ['image/jpeg', 'image/png', 'image/webp'];

    /** Reduce una imagen a JPEG. Resuelve con un Blob o con null si no puede. */
    function reducirFoto(archivo) {
        return new Promise(function (resolver) {
            const url = URL.createObjectURL(archivo);
            const img = new Image();
            img.onload = function () {
                const escala = Math.min(1, LADO_FOTO / Math.max(img.naturalWidth, img.naturalHeight));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(img.naturalWidth * escala));
                canvas.height = Math.max(1, Math.round(img.naturalHeight * escala));
                const ctx = canvas.getContext('2d');
                if (!ctx || typeof canvas.toBlob !== 'function') {
                    URL.revokeObjectURL(url);
                    resolver(null);
                    return;
                }
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                URL.revokeObjectURL(url);
                canvas.toBlob(function (blob) { resolver(blob); }, 'image/jpeg', 0.9);
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                resolver(null);
            };
            img.src = url;
        });
    }

    function setupFoto() {
        const form = document.querySelector('[data-avatar-form]');
        if (!form) {
            return;
        }
        const input = form.querySelector('[data-avatar-input]');
        const plano = form.querySelector('[data-avatar-plain]');
        const estado = form.querySelector('[data-avatar-status]');
        const menu = form.querySelector('[data-avatar-menu]');
        const avatar = document.querySelector('.pf-id__avatar');
        if (!input || !plano) {
            return;
        }

        // Con JavaScript: fuera el campo de archivo, dentro la cámara.
        plano.hidden = true;
        if (menu) {
            menu.hidden = false;
        }
        form.querySelectorAll('[data-avatar-pick]').forEach(function (boton) {
            boton.hidden = false;
            boton.addEventListener('click', function () {
                if (menu) {
                    menu.open = false;
                }
                input.click();
            });
        });

        // El menú se cierra al tocar fuera o con Escape.
        if (menu) {
            document.addEventListener('click', function (evento) {
                if (menu.open && !menu.contains(evento.target)) {
                    menu.open = false;
                }
            });
            menu.addEventListener('keydown', function (evento) {
                if (evento.key === 'Escape' && menu.open) {
                    menu.open = false;
                    menu.querySelector('summary').focus();
                }
            });
        }

        function avisar(texto) {
            if (estado) {
                estado.textContent = texto;
            }
        }

        function verPrevia(blob) {
            if (!avatar) {
                return;
            }
            let img = avatar.querySelector('img');
            if (!img) {
                avatar.textContent = '';
                img = document.createElement('img');
                img.alt = '';
                avatar.appendChild(img);
                avatar.classList.add('has-photo');
            }
            img.src = URL.createObjectURL(blob);
        }

        input.addEventListener('change', function () {
            const archivo = input.files && input.files[0];
            if (!archivo) {
                return;
            }
            if (TIPOS_FOTO.indexOf(archivo.type) === -1) {
                avisar('Eso no parece una foto. Usa una JPG, PNG o WebP.');
                input.value = '';
                return;
            }

            avisar('Subiendo la foto…');
            form.setAttribute('aria-busy', 'true');

            reducirFoto(archivo).then(function (blob) {
                if (blob && typeof DataTransfer === 'function') {
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
                        input.files = dt.files;
                    } catch (error) {
                        /* Se sube la original: el servidor la reduce igual. */
                    }
                }
                if (blob) {
                    verPrevia(blob);
                }
                form.submit();
            });
        });
    }

    function init() {
        setupApariencia();
        setupBorrar();
        setupFoto();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

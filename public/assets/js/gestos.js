/* =====================================================================
   Fuerzalia - Gestos táctiles (experiencia): deslizar para borrar.

   Cualquier elemento con data-swipe-delete="<selector>" se puede
   arrastrar hacia la izquierda en el móvil. Al pasar de medio camino se
   queda abierto y deja ver un botón rojo «Borrar» que envía el
   formulario que indica el selector (buscado dentro del propio
   elemento). Ese envío pasa por los mismos sitios de siempre: la
   confirmación de data-confirm y el CSRF del formulario.

   Se activa solo en pantallas táctiles: con ratón el botón de borrar de
   toda la vida ya está a la vista y no hace falta ningún gesto.
   ===================================================================== */

(function () {
    'use strict';

    /** Píxeles que hay que arrastrar para que el gesto cuente. */
    const UMBRAL = 60;
    /** Lo que se aparta la fila como máximo. */
    const APERTURA = 96;

    function esTactil() {
        return window.matchMedia && window.matchMedia('(hover: none) and (pointer: coarse)').matches;
    }

    function preparar(fila) {
        if (fila.dataset.swipeListo === '1') {
            return;
        }

        const selector = fila.getAttribute('data-swipe-delete');
        const formulario = selector ? fila.querySelector(selector) : null;

        if (!formulario) {
            return;
        }

        fila.dataset.swipeListo = '1';
        fila.classList.add('swipe-row');

        const accion = document.createElement('button');
        accion.type = 'button';
        accion.className = 'swipe-row__delete';
        accion.textContent = 'Borrar';
        accion.tabIndex = -1;
        accion.setAttribute('aria-hidden', 'true');
        accion.addEventListener('click', function () {
            cerrar(fila);
            // requestSubmit respeta los oyentes de 'submit' (confirmación
            // y doble envío); submit() se los saltaría.
            if (typeof formulario.requestSubmit === 'function') {
                formulario.requestSubmit();
            } else {
                formulario.submit();
            }
        });

        fila.appendChild(accion);

        let inicioX = 0;
        let inicioY = 0;
        let desplazamiento = 0;
        let arrastrando = false;

        fila.addEventListener('touchstart', function (evento) {
            if (evento.touches.length !== 1) {
                return;
            }
            inicioX = evento.touches[0].clientX;
            inicioY = evento.touches[0].clientY;
            arrastrando = true;
            desplazamiento = 0;
            fila.classList.add('is-dragging');
        }, { passive: true });

        fila.addEventListener('touchmove', function (evento) {
            if (!arrastrando) {
                return;
            }

            const dx = evento.touches[0].clientX - inicioX;
            const dy = evento.touches[0].clientY - inicioY;

            // Si el dedo va más en vertical que en horizontal, es un
            // scroll de la página: no se toca nada.
            if (Math.abs(dy) > Math.abs(dx)) {
                arrastrando = false;
                mover(fila, 0);
                return;
            }

            desplazamiento = Math.max(-APERTURA, Math.min(0, dx));
            mover(fila, desplazamiento);
        }, { passive: true });

        function terminar() {
            if (!arrastrando) {
                return;
            }
            arrastrando = false;
            fila.classList.remove('is-dragging');

            if (desplazamiento <= -UMBRAL) {
                abrir(fila);
            } else {
                cerrar(fila);
            }
        }

        fila.addEventListener('touchend', terminar);
        fila.addEventListener('touchcancel', terminar);
    }

    function mover(fila, px) {
        fila.style.setProperty('--swipe-x', px + 'px');
    }

    function abrir(fila) {
        // Solo una fila abierta a la vez: si no, se llena la pantalla de rojos.
        document.querySelectorAll('.swipe-row.is-open').forEach(function (otra) {
            if (otra !== fila) {
                cerrar(otra);
            }
        });

        fila.classList.add('is-open');
        mover(fila, -APERTURA);
    }

    function cerrar(fila) {
        fila.classList.remove('is-open');
        mover(fila, 0);
    }

    function init() {
        if (!esTactil()) {
            return;
        }

        document.querySelectorAll('[data-swipe-delete]').forEach(preparar);

        // Tocar en cualquier otro sitio cierra la fila abierta.
        document.addEventListener('touchstart', function (evento) {
            document.querySelectorAll('.swipe-row.is-open').forEach(function (fila) {
                if (!fila.contains(evento.target)) {
                    cerrar(fila);
                }
            });
        }, { passive: true });
    }

    /* -----------------------------------------------------------------
       Deslizar para cambiar de día (diario de comidas). Un elemento con
       data-swipe-nav lleva en data-swipe-prev / data-swipe-next las URL
       del día anterior y el siguiente. Un deslizamiento horizontal claro
       (más de 80 px, mucho más de lado que de alto y rápido) navega. No
       cuenta si empieza en algo que ya se arrastra de lado: una fila de
       deslizar para borrar, un campo, una tabla o fila con scroll propio,
       o con un panel inferior abierto.
       ----------------------------------------------------------------- */
    const IGNORAR_NAV = '[data-swipe-delete], input, select, textarea, .subnav, .table-scroll, .sets-table, .chip-row, details.sheet[open], [data-no-swipe]';

    function initCambioDeDia() {
        const nav = document.querySelector('[data-swipe-nav]');
        if (!nav) {
            return;
        }

        let inicio = null;

        document.addEventListener('touchstart', function (evento) {
            const toque = evento.touches[0];
            inicio = evento.touches.length === 1 && !evento.target.closest(IGNORAR_NAV)
                ? { x: toque.clientX, y: toque.clientY, t: Date.now() }
                : null;
        }, { passive: true });

        document.addEventListener('touchend', function (evento) {
            if (!inicio) {
                return;
            }

            const toque = evento.changedTouches[0];
            const dx = toque.clientX - inicio.x;
            const dy = toque.clientY - inicio.y;
            const rapido = Date.now() - inicio.t < 700;
            inicio = null;

            if (!rapido || Math.abs(dx) < 80 || Math.abs(dx) < Math.abs(dy) * 2) {
                return;
            }

            const destino = nav.getAttribute(dx < 0 ? 'data-swipe-next' : 'data-swipe-prev');
            if (!destino) {
                return;
            }

            const main = document.querySelector('main');
            if (main) {
                main.classList.add(dx < 0 ? 'is-leaving-left' : 'is-leaving-right');
            }
            window.location.href = destino;
        }, { passive: true });
    }

    document.addEventListener('DOMContentLoaded', init);
    document.addEventListener('DOMContentLoaded', function () {
        if (esTactil()) {
            initCambioDeDia();
        }
    });

    // Por si alguna vista añade filas sin recargar la página: que anuncie
    // este evento y las nuevas quedan también preparadas.
    document.addEventListener('fuerzalia:sets-updated', function () {
        if (esTactil()) {
            document.querySelectorAll('[data-swipe-delete]').forEach(preparar);
        }
    });
})();

/* =====================================================================
   Fuerzalia - Personalizar el inicio (experiencia).

   Abre la hoja «Tu inicio»: las tarjetas que se ven, que se ordenan
   arrastrando el asa (o con las flechas del teclado), y las ocultas,
   cada una con su interruptor. Rellena además «Lo que sueles tomar».

   El orden se guarda en el perfil (POST /inicio/tarjetas) en cuanto se
   toca algo, así que no hay ningún botón de «Guardar» que se pueda
   olvidar. Sin JavaScript el botón de personalizar ni siquiera aparece y
   el inicio se ve en su orden por defecto.
   ===================================================================== */

(function () {
    'use strict';

    /* Los mismos iconos que el helper icon() de PHP, para que la
       hoja no desentone ni dependa de emoji del sistema. */
    const SVG = {
        asa: 'M9 5h.01M9 12h.01M9 19h.01M15 5h.01M15 12h.01M15 19h.01'
    };

    /** Devuelve el marcado de un icono a partir de su trazo. */
    function svg(d) {
        return '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none"'
            + ' stroke="currentColor" stroke-width="1.9" stroke-linecap="round"'
            + ' stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' + d + '"/></svg>';
    }

    let contenedor = null;
    let boton = null;
    let aviso = null;
    let temporizador = null;

    function init() {
        contenedor = document.querySelector('[data-dash-widgets]');
        boton = document.querySelector('[data-dash-customize]');

        if (!contenedor || !boton) {
            return;
        }

        // Con JavaScript sí tiene sentido enseñar el botón.
        boton.hidden = false;
        boton.addEventListener('click', abrirPanel);

        const listo = document.querySelector('[data-dash-done]');
        if (listo) {
            listo.addEventListener('click', function () {
                listo.closest('dialog').close();
                boton.focus();
            });
        }
    }

    /* -----------------------------------------------------------------
       Tarjeta «Lo que sueles tomar»: se pinta con esqueletos y se
       rellena con GET /api/nutricion/sugerencias.
       ----------------------------------------------------------------- */
    function cargarSugerencias() {
        const tarjeta = document.querySelector('[data-suggestions]');

        if (!tarjeta || !window.Fuerzalia || !window.Fuerzalia.apiFetch) {
            return;
        }

        const lista = tarjeta.querySelector('[data-suggestions-list]');
        const pie = tarjeta.querySelector('[data-suggestions-meal]');

        window.Fuerzalia.apiFetch('/api/nutricion/sugerencias')
            .then(function (datos) {
                const items = datos.items || [];

                if (pie && datos.meal_label) {
                    pie.textContent = 'Lo que más repites a la hora de ' +
                        String(datos.meal_label).toLowerCase() + '.';
                }

                lista.innerHTML = '';

                if (items.length === 0) {
                    const vacio = document.createElement('li');
                    vacio.className = 'empty-state empty-state--sm';
                    vacio.textContent = 'Cuando repitas alimentos en el diario, aparecerán aquí.';
                    lista.appendChild(vacio);
                    return;
                }

                items.forEach(function (item) {
                    const fila = document.createElement('li');
                    fila.className = 'list__item';

                    const nombre = document.createElement('span');
                    nombre.textContent = item.name;
                    fila.appendChild(nombre);

                    const meta = document.createElement('span');
                    meta.className = 'list__meta';
                    meta.textContent = Math.round(item.kcal || 0) + ' kcal · ' +
                        (item.kind === 'recipe'
                            ? item.quantity + ' rac.'
                            : Math.round(item.quantity) + ' g');
                    fila.appendChild(meta);

                    lista.appendChild(fila);
                });
            })
            .catch(function () {
                // Sin datos, la tarjeta no puede quedarse en gris para siempre.
                lista.innerHTML = '';
                const fallo = document.createElement('li');
                fallo.className = 'empty-state empty-state--sm';
                fallo.textContent = 'No hemos podido cargar tus sugerencias.';
                lista.appendChild(fallo);
            });
    }

    function tarjetas() {
        return Array.prototype.slice.call(contenedor.querySelectorAll('.dash-widget'));
    }

    /* -----------------------------------------------------------------
       «Personalizar inicio»: una hoja con dos listas, las tarjetas que
       se ven (se arrastran por el asa para ordenarlas; con el teclado,
       flechas arriba y abajo sobre el asa) y las ocultas. Cada fila
       lleva un interruptor. Se guarda solo en cuanto se toca algo y el
       inicio se reordena debajo, sin recargar.
       ----------------------------------------------------------------- */
    let panel = null;
    let listaOn = null;
    let listaOff = null;

    function abrirPanel() {
        panel = panel || document.querySelector('[data-dash-panel]');

        if (!panel || typeof panel.showModal !== 'function') {
            return;
        }

        listaOn = panel.querySelector('[data-dash-list="on"]');
        listaOff = panel.querySelector('[data-dash-list="off"]');
        listaOn.innerHTML = '';
        listaOff.innerHTML = '';

        tarjetas().forEach(function (tarjeta) {
            const oculta = tarjeta.getAttribute('data-widget-hidden') === '1';
            (oculta ? listaOff : listaOn).appendChild(crearFila(tarjeta, !oculta));
        });

        refrescarVacias();
        aviso = panel.querySelector('[data-dash-status]');
        aviso.textContent = '';
        panel.showModal();
    }

    function crearFila(tarjeta, visible) {
        const clave = tarjeta.getAttribute('data-widget') || '';
        const etiqueta = tarjeta.getAttribute('data-widget-label') || 'Tarjeta';
        const ayuda = tarjeta.getAttribute('data-widget-hint') || '';

        const fila = document.createElement('li');
        fila.className = 'dash-custom__row';
        fila.dataset.key = clave;

        const asa = document.createElement('button');
        asa.type = 'button';
        asa.className = 'dash-custom__grip';
        asa.setAttribute('aria-label', 'Mover «' + etiqueta + '» (flechas arriba y abajo)');
        asa.innerHTML = svg(SVG.asa);
        prepararArrastre(asa, fila);
        fila.appendChild(asa);

        const texto = document.createElement('span');
        texto.className = 'dash-custom__text';
        const nombre = document.createElement('span');
        nombre.className = 'dash-custom__name';
        nombre.textContent = etiqueta;
        texto.appendChild(nombre);
        if (ayuda) {
            const linea = document.createElement('span');
            linea.className = 'dash-custom__hint';
            linea.textContent = ayuda;
            texto.appendChild(linea);
        }
        fila.appendChild(texto);

        const interruptor = document.createElement('button');
        interruptor.type = 'button';
        interruptor.className = 'dash-custom__switch';
        interruptor.setAttribute('role', 'switch');
        interruptor.setAttribute('aria-label', 'Mostrar «' + etiqueta + '»');
        interruptor.setAttribute('aria-checked', visible ? 'true' : 'false');
        interruptor.addEventListener('click', function () {
            const ahora = interruptor.getAttribute('aria-checked') !== 'true';
            interruptor.setAttribute('aria-checked', ahora ? 'true' : 'false');
            (ahora ? listaOn : listaOff).appendChild(fila);
            refrescarVacias();
            interruptor.focus();
            aplicar();
        });
        fila.appendChild(interruptor);

        return fila;
    }

    /** Arrastrar por el asa con el dedo o el ratón (pointer events). */
    function prepararArrastre(asa, fila) {
        let arrastrando = false;

        asa.addEventListener('pointerdown', function (evento) {
            if (!fila.parentNode || fila.parentNode !== listaOn) {
                return;
            }
            arrastrando = true;
            asa.setPointerCapture(evento.pointerId);
            fila.classList.add('is-dragging');
            evento.preventDefault();
        });

        asa.addEventListener('pointermove', function (evento) {
            if (!arrastrando) {
                return;
            }
            const filas = Array.prototype.slice.call(listaOn.children);
            for (let i = 0; i < filas.length; i++) {
                const otra = filas[i];
                if (otra === fila) {
                    continue;
                }
                const caja = otra.getBoundingClientRect();
                if (evento.clientY > caja.top && evento.clientY < caja.bottom) {
                    const despues = evento.clientY > caja.top + caja.height / 2;
                    listaOn.insertBefore(fila, despues ? otra.nextSibling : otra);
                    break;
                }
            }
        });

        function soltar() {
            if (!arrastrando) {
                return;
            }
            arrastrando = false;
            fila.classList.remove('is-dragging');
            aplicar();
        }

        asa.addEventListener('pointerup', soltar);
        asa.addEventListener('pointercancel', soltar);

        asa.addEventListener('keydown', function (evento) {
            const lista = fila.parentNode;
            if (evento.key === 'ArrowUp' && fila.previousElementSibling) {
                lista.insertBefore(fila, fila.previousElementSibling);
            } else if (evento.key === 'ArrowDown' && fila.nextElementSibling) {
                lista.insertBefore(fila, fila.nextElementSibling.nextSibling);
            } else {
                return;
            }
            evento.preventDefault();
            asa.focus();
            aplicar();
        });
    }

    /** Una lista vacía dice que lo está, en vez de quedarse en blanco. */
    function refrescarVacias() {
        [listaOn, listaOff].forEach(function (lista) {
            lista.classList.toggle('is-empty', lista.children.length === 0);
        });
    }

    /** Lleva lo elegido en la hoja a las tarjetas del inicio y lo guarda. */
    function aplicar() {
        const porClave = {};
        tarjetas().forEach(function (tarjeta) {
            porClave[tarjeta.getAttribute('data-widget')] = tarjeta;
        });

        [[listaOn, false], [listaOff, true]].forEach(function (par) {
            Array.prototype.forEach.call(par[0].children, function (fila) {
                const tarjeta = porClave[fila.dataset.key];
                if (!tarjeta) {
                    return;
                }
                if (par[1]) {
                    tarjeta.setAttribute('data-widget-hidden', '1');
                    tarjeta.classList.add('dash-widget--off');
                } else {
                    tarjeta.removeAttribute('data-widget-hidden');
                    tarjeta.classList.remove('dash-widget--off');
                }
                contenedor.appendChild(tarjeta);
            });
        });

        const nota = document.querySelector('[data-dash-hidden-note]');
        if (nota) {
            nota.hidden = true; // ya no dice la verdad; al recargar se recalcula
        }

        guardar();
    }

    /** Guarda con un pequeño retardo, para no llamar a cada clic seguido. */
    function guardar() {
        window.clearTimeout(temporizador);
        temporizador = window.setTimeout(enviar, 400);
    }

    function enviar() {
        if (!window.Fuerzalia || !window.Fuerzalia.apiFetch) {
            return;
        }

        const orden = [];
        const ocultas = [];

        tarjetas().forEach(function (tarjeta) {
            const clave = tarjeta.getAttribute('data-widget');

            if (!clave) {
                return;
            }

            orden.push(clave);

            if (tarjeta.getAttribute('data-widget-hidden') === '1') {
                ocultas.push(clave);
            }
        });

        const destino = contenedor.getAttribute('data-dash-save') || '/inicio/tarjetas';
        const base = (window.Fuerzalia.baseUrl || '');
        const ruta = destino.indexOf(base) === 0 ? destino.slice(base.length) : destino;

        window.Fuerzalia.apiFetch(ruta, {
            method: 'POST',
            body: { order: orden, hidden: ocultas }
        }).then(function () {
            mostrarAviso('Guardado.');
        }).catch(function (error) {
            mostrarAviso(error && error.message ? error.message : 'No se ha podido guardar.');
        });
    }

    function mostrarAviso(texto) {
        if (aviso) {
            aviso.textContent = texto;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        init();
        cargarSugerencias();
    });
})();

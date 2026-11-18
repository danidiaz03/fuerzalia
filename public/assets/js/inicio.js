/* =====================================================================
   Fuerzalia - Personalizar el inicio (experiencia).

   Enciende el modo edición de las tarjetas del inicio: cada una gana una
   barrita con flechas para subirla o bajarla y un ojo para ocultarla, y
   en escritorio se pueden arrastrar con la API nativa de drag & drop.

   El orden se guarda en el perfil (POST /inicio/tarjetas) en cuanto se
   toca algo, así que no hay ningún botón de «Guardar» que se pueda
   olvidar. Sin JavaScript el botón de personalizar ni siquiera aparece y
   el inicio se ve en su orden por defecto.
   ===================================================================== */

(function () {
    'use strict';

    /* Los mismos iconos que el helper icon() de PHP, para que la barra de
       edición no desentone ni dependa de emoji del sistema. */
    const SVG = {
        arriba: 'M12 19V5M6 11l6-6 6 6',
        abajo: 'M12 5v14M6 13l6 6 6-6',
        ojo: 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
        ojoTachado: 'M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M6.1 6.6C3.8 8.2 2 12 2 12s3.6 7 10 7c2 0 3.7-.7 5.1-1.6M9.9 5.2A9.6 9.6 0 0 1 12 5c6.4 0 10 7 10 7a18 18 0 0 1-2.8 3.7',
        asa: 'M9 5h.01M9 12h.01M9 19h.01M15 5h.01M15 12h.01M15 19h.01',
        ajustes: 'M4 6h10M18 6h2M4 12h4M12 12h8M4 18h10M18 18h2M14 4v4M8 10v4M14 16v4',
        hecho: 'M5 12.5 10 17l9-10'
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
    let enEdicion = false;
    let temporizador = null;

    function init() {
        contenedor = document.querySelector('[data-dash-widgets]');
        boton = document.querySelector('[data-dash-customize]');

        if (!contenedor || !boton) {
            return;
        }

        // Con JavaScript sí tiene sentido enseñar el botón.
        boton.hidden = false;
        boton.addEventListener('click', alternarEdicion);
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

    function alternarEdicion() {
        enEdicion = !enEdicion;

        contenedor.classList.toggle('is-editing', enEdicion);
        boton.classList.toggle('btn--primary', enEdicion);
        boton.classList.toggle('btn--secondary', !enEdicion);
        boton.innerHTML = svg(enEdicion ? SVG.hecho : SVG.ajustes);
        boton.appendChild(document.createTextNode(enEdicion ? ' Listo' : ' Personalizar inicio'));

        if (enEdicion) {
            tarjetas().forEach(prepararTarjeta);
            // El botón vive al pie del inicio: al entrar en edición se
            // sube a las tarjetas, que es lo que se va a tocar.
            contenedor.scrollIntoView({ behavior: 'smooth', block: 'start' });
            mostrarAviso('Sube, baja u oculta las tarjetas. Se guarda solo.');
        } else if (aviso) {
            aviso.remove();
            aviso = null;
        }
    }

    /** Añade (una sola vez) la barra de controles a una tarjeta. */
    function prepararTarjeta(tarjeta) {
        if (tarjeta.dataset.dashListo === '1') {
            return;
        }

        tarjeta.dataset.dashListo = '1';

        const etiqueta = tarjeta.getAttribute('data-widget-label') || 'Tarjeta';
        const barra = document.createElement('div');
        barra.className = 'dash-widget__bar';

        const asa = document.createElement('span');
        asa.className = 'dash-widget__grip';
        asa.innerHTML = svg(SVG.asa);
        asa.appendChild(document.createTextNode(etiqueta));
        barra.appendChild(asa);

        barra.appendChild(crearBoton('Subir «' + etiqueta + '»', SVG.arriba, function () {
            moverTarjeta(tarjeta, -1);
        }));

        barra.appendChild(crearBoton('Bajar «' + etiqueta + '»', SVG.abajo, function () {
            moverTarjeta(tarjeta, 1);
        }));

        const ojo = crearBoton('Ocultar', SVG.ojo, function () {
            const oculta = tarjeta.getAttribute('data-widget-hidden') === '1';

            if (oculta) {
                tarjeta.removeAttribute('data-widget-hidden');
                tarjeta.classList.remove('dash-widget--off');
            } else {
                tarjeta.setAttribute('data-widget-hidden', '1');
                tarjeta.classList.add('dash-widget--off');
            }

            refrescarOjo(ojo, tarjeta, etiqueta);
            guardar();
        });
        refrescarOjo(ojo, tarjeta, etiqueta);
        barra.appendChild(ojo);

        tarjeta.insertBefore(barra, tarjeta.firstChild);

        // Arrastrar y soltar (escritorio). En móvil manda el dedo, y ahí
        // las flechas son mucho más fiables que un arrastre.
        tarjeta.addEventListener('dragstart', function (evento) {
            if (!enEdicion) {
                evento.preventDefault();
                return;
            }
            tarjeta.classList.add('is-dragging');
            evento.dataTransfer.effectAllowed = 'move';
            // Firefox no inicia el arrastre sin datos en el portapapeles.
            evento.dataTransfer.setData('text/plain', tarjeta.getAttribute('data-widget') || '');
        });

        tarjeta.addEventListener('dragend', function () {
            tarjeta.classList.remove('is-dragging');
            guardar();
        });

        tarjeta.addEventListener('dragover', function (evento) {
            if (!enEdicion) {
                return;
            }

            const arrastrada = contenedor.querySelector('.dash-widget.is-dragging');

            if (!arrastrada || arrastrada === tarjeta) {
                return;
            }

            evento.preventDefault();

            const caja = tarjeta.getBoundingClientRect();
            const despues = (evento.clientY - caja.top) > (caja.height / 2);

            contenedor.insertBefore(arrastrada, despues ? tarjeta.nextSibling : tarjeta);
        });

        tarjeta.draggable = true;
        // Para poder devolverle el foco tras moverla con las flechas.
        tarjeta.setAttribute('tabindex', '-1');
    }

    function crearBoton(titulo, trazo, alPulsar) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'dash-widget__btn';
        b.innerHTML = svg(trazo);
        b.title = titulo;
        b.setAttribute('aria-label', titulo);
        b.addEventListener('click', alPulsar);
        return b;
    }

    function refrescarOjo(boton, tarjeta, etiqueta) {
        const oculta = tarjeta.getAttribute('data-widget-hidden') === '1';
        boton.innerHTML = svg(oculta ? SVG.ojoTachado : SVG.ojo);
        boton.title = (oculta ? 'Mostrar «' : 'Ocultar «') + etiqueta + '»';
        boton.setAttribute('aria-label', boton.title);
        boton.setAttribute('aria-pressed', oculta ? 'true' : 'false');
    }

    function moverTarjeta(tarjeta, direccion) {
        const lista = tarjetas();
        const posicion = lista.indexOf(tarjeta);
        const destino = posicion + direccion;

        if (destino < 0 || destino >= lista.length) {
            return;
        }

        if (direccion < 0) {
            contenedor.insertBefore(tarjeta, lista[destino]);
        } else {
            contenedor.insertBefore(tarjeta, lista[destino].nextSibling);
        }

        tarjeta.focus({ preventScroll: true });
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
        if (!aviso) {
            aviso = document.createElement('p');
            aviso.className = 'dash-edit-note';
            aviso.setAttribute('role', 'status');
            contenedor.parentNode.insertBefore(aviso, contenedor);
        }

        aviso.textContent = texto;
    }

    document.addEventListener('DOMContentLoaded', function () {
        init();
        cargarSugerencias();
    });
})();

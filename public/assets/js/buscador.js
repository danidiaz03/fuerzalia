/* =====================================================================
   Fuerzalia - Buscador global (experiencia).

   Lo abre la lupa de la cabecera o el atajo Ctrl+K (⌘K en Mac). Busca
   en vivo contra GET /api/buscar y pinta los resultados agrupados por
   tipo: pantallas de la app, ejercicios, alimentos, recetas, rutinas,
   plantillas y amigos.

   Accesibilidad: es un <dialog> nativo, así que el navegador ya atrapa
   el foco y cierra con Escape. Aquí se añade lo demás: mover la
   selección con las flechas, abrir con Intro y anunciar cuántos
   resultados hay con aria-live.

   Sin JavaScript la lupa es un enlace normal al buscador de alimentos.
   ===================================================================== */

(function () {
    'use strict';

    /** Milisegundos de espera antes de buscar, para no llamar a cada tecla. */
    const RETARDO = 220;

    let dialog = null;
    let input = null;
    let results = null;
    let temporizador = null;
    let peticion = 0;
    /** Elementos <a> de resultado, en el orden en que se ven. */
    let opciones = [];
    let seleccion = -1;
    let limpiarBtn = null;

    /** Icono de línea de cada tipo de resultado (mismo trazo que icon() de PHP). */
    const ICONOS = {
        screens: 'M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2zM4 19V5',
        exercises: 'M6.5 6.5v11M17.5 6.5v11M3 9v6M21 9v6M6.5 12h11',
        foods: 'M7 3v8M4 3v5a3 3 0 0 0 6 0V3M7 11v10M17 3c-2 2-3 4-3 7h3v11',
        recipes: 'M4 19h16M6 15a6 6 0 0 1 12 0zM12 7V5',
        routines: 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
        templates: 'M8 4h11v13H8zM5 7v13h11',
        friends: 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M17 11a3 3 0 1 0 0-6M22 21a5 5 0 0 0-5-5'
    };
    const SVG = 'http://www.w3.org/2000/svg';

    function svgIcono(d, clase) {
        const svg = document.createElementNS(SVG, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.9');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('class', 'icon' + (clase ? ' ' + clase : ''));
        const path = document.createElementNS(SVG, 'path');
        path.setAttribute('d', d);
        svg.appendChild(path);
        return svg;
    }

    function init() {
        dialog = document.getElementById('buscador-global');
        input = document.getElementById('buscador-campo');
        results = document.getElementById('buscador-resultados');

        if (!dialog || !input || !results) {
            return;
        }

        // Sin <dialog> (navegador muy viejo) se deja el enlace de la lupa.
        if (typeof dialog.showModal !== 'function') {
            return;
        }

        document.querySelectorAll('[data-search-open]').forEach(function (boton) {
            boton.addEventListener('click', function (evento) {
                evento.preventDefault();
                abrir();
            });
        });

        document.addEventListener('keydown', function (evento) {
            const combinacion = (evento.metaKey || evento.ctrlKey) && evento.key.toLowerCase() === 'k';

            if (combinacion) {
                evento.preventDefault();
                dialog.open ? cerrar() : abrir();
            }
        });

        input.addEventListener('input', alEscribir);

        limpiarBtn = dialog.querySelector('[data-search-clear]');
        if (limpiarBtn) {
            limpiarBtn.addEventListener('click', function () {
                input.value = '';
                alEscribir();
                input.focus();
            });
        }
        input.addEventListener('keydown', alPulsarEnElCampo);
        dialog.addEventListener('close', function () {
            limpiar();
        });

        // Pulsar fuera del cuadro (sobre el fondo oscuro) también cierra.
        dialog.addEventListener('click', function (evento) {
            if (evento.target === dialog) {
                cerrar();
            }
        });
    }

    function abrir() {
        if (!dialog.open) {
            dialog.showModal();
        }
        input.focus();
        input.select();
    }

    function cerrar() {
        if (dialog.open) {
            dialog.close();
        }
    }

    function limpiar() {
        input.value = '';
        opciones = [];
        seleccion = -1;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        if (limpiarBtn) {
            limpiarBtn.hidden = true;
        }
        pintarPista();
    }

    function pintarPista() {
        results.innerHTML = '';
        const pista = document.createElement('p');
        pista.className = 'search-dialog__hint';
        pista.textContent = 'Escribe al menos dos letras. Muévete con las flechas ↑ ↓ y abre con Intro.';
        results.appendChild(pista);
    }

    function alEscribir() {
        window.clearTimeout(temporizador);

        const texto = input.value.trim();

        if (limpiarBtn) {
            limpiarBtn.hidden = input.value === '';
        }

        if (texto.length < 2) {
            pintarPista();
            input.setAttribute('aria-expanded', 'false');
            return;
        }

        pintarEsqueleto();
        temporizador = window.setTimeout(function () { buscar(texto); }, RETARDO);
    }

    /** Bloques grises mientras llega la respuesta: la espera se ve menos. */
    function pintarEsqueleto() {
        results.innerHTML = '';

        for (let i = 0; i < 4; i++) {
            const fila = document.createElement('div');
            fila.className = 'search-result skeleton';
            fila.setAttribute('aria-hidden', 'true');
            results.appendChild(fila);
        }
    }

    function buscar(texto) {
        if (!window.Fuerzalia || !window.Fuerzalia.apiFetch) {
            return;
        }

        const mia = ++peticion;

        window.Fuerzalia.apiFetch('/api/buscar?q=' + encodeURIComponent(texto))
            .then(function (datos) {
                // Una respuesta que llega tarde no puede pisar a otra más nueva.
                if (mia !== peticion) {
                    return;
                }
                pintar(datos.groups || []);
            })
            .catch(function (error) {
                if (mia !== peticion) {
                    return;
                }
                results.innerHTML = '';
                const aviso = document.createElement('p');
                aviso.className = 'search-dialog__hint';
                aviso.textContent = error && error.message ? error.message : 'No se ha podido buscar.';
                results.appendChild(aviso);
            });
    }

    function pintar(grupos) {
        results.innerHTML = '';
        opciones = [];
        seleccion = -1;

        if (grupos.length === 0) {
            const vacio = document.createElement('p');
            vacio.className = 'search-dialog__hint';
            vacio.textContent = 'No hemos encontrado nada con «' + input.value.trim() + '».';
            results.appendChild(vacio);
            input.setAttribute('aria-expanded', 'false');
            return;
        }

        const base = (window.Fuerzalia && window.Fuerzalia.baseUrl) || '';

        grupos.forEach(function (grupo, g) {
            const bloque = document.createElement('div');
            bloque.className = 'search-group-block';
            bloque.setAttribute('role', 'group');

            const titulo = document.createElement('p');
            titulo.className = 'search-group';
            titulo.id = 'buscador-grupo-' + g;
            titulo.textContent = grupo.label;
            bloque.setAttribute('aria-labelledby', titulo.id);
            bloque.appendChild(titulo);

            const lista = document.createElement('div');
            lista.className = 'search-group__list';
            bloque.appendChild(lista);

            (grupo.items || []).forEach(function (item) {
                const enlace = document.createElement('a');
                enlace.className = 'search-result';
                enlace.id = 'buscador-op-' + opciones.length;
                enlace.href = base + item.url;
                enlace.setAttribute('role', 'option');
                enlace.setAttribute('aria-selected', 'false');

                const icono = document.createElement('span');
                icono.className = 'search-result__icon';
                icono.appendChild(svgIcono(ICONOS[grupo.key] || ICONOS.screens));
                enlace.appendChild(icono);

                const texto = document.createElement('span');
                texto.className = 'search-result__text';

                const nombre = document.createElement('span');
                nombre.className = 'search-result__title';
                nombre.textContent = item.title;
                texto.appendChild(nombre);

                if (item.section) {
                    const detalle = document.createElement('span');
                    detalle.className = 'search-result__meta';
                    detalle.textContent = item.section;
                    texto.appendChild(detalle);
                }
                enlace.appendChild(texto);
                enlace.appendChild(svgIcono('M9 6l6 6-6 6', 'search-result__chev'));

                enlace.addEventListener('mouseenter', function () {
                    marcar(opciones.indexOf(enlace));
                });

                lista.appendChild(enlace);
                opciones.push(enlace);
            });

            results.appendChild(bloque);
        });

        input.setAttribute('aria-expanded', opciones.length > 0 ? 'true' : 'false');
        marcar(0);
    }

    function marcar(indice) {
        if (opciones.length === 0) {
            return;
        }

        if (indice < 0) {
            indice = opciones.length - 1;
        } else if (indice >= opciones.length) {
            indice = 0;
        }

        opciones.forEach(function (opcion, i) {
            const activa = i === indice;
            opcion.classList.toggle('is-active', activa);
            opcion.setAttribute('aria-selected', activa ? 'true' : 'false');
        });

        seleccion = indice;
        opciones[indice].scrollIntoView({ block: 'nearest' });
        input.setAttribute('aria-activedescendant', opciones[indice].id);
    }

    function alPulsarEnElCampo(evento) {
        if (evento.key === 'ArrowDown') {
            evento.preventDefault();
            marcar(seleccion + 1);
            return;
        }

        if (evento.key === 'ArrowUp') {
            evento.preventDefault();
            marcar(seleccion - 1);
            return;
        }

        if (evento.key === 'Enter') {
            if (seleccion >= 0 && opciones[seleccion]) {
                evento.preventDefault();
                window.location.href = opciones[seleccion].href;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', init);
})();

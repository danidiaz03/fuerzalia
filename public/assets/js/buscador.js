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
            vacio.textContent = 'No hemos encontrado nada con eso.';
            results.appendChild(vacio);
            input.setAttribute('aria-expanded', 'false');
            return;
        }

        const base = (window.Fuerzalia && window.Fuerzalia.baseUrl) || '';

        grupos.forEach(function (grupo) {
            const titulo = document.createElement('p');
            titulo.className = 'search-group';
            titulo.textContent = grupo.label;
            results.appendChild(titulo);

            (grupo.items || []).forEach(function (item) {
                const enlace = document.createElement('a');
                enlace.className = 'search-result';
                enlace.id = 'buscador-op-' + opciones.length;
                enlace.href = base + item.url;
                enlace.setAttribute('role', 'option');
                enlace.setAttribute('aria-selected', 'false');

                const nombre = document.createElement('span');
                nombre.className = 'search-result__title';
                nombre.textContent = item.title;
                enlace.appendChild(nombre);

                if (item.section) {
                    const detalle = document.createElement('span');
                    detalle.className = 'search-result__meta';
                    detalle.textContent = item.section;
                    enlace.appendChild(detalle);
                }

                enlace.addEventListener('mouseenter', function () {
                    marcar(opciones.indexOf(enlace));
                });

                results.appendChild(enlace);
                opciones.push(enlace);
            });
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

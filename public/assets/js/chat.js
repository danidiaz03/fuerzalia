/* =====================================================================
   Fuerzalia - Chat entrenador–cliente (entrenador-y-grupos)

   Sin este archivo el chat funciona igual: el formulario hace POST y la
   página se recarga. Lo que añade aquí el JavaScript es comodidad:

     - enviar sin recargar (fetch)
     - preguntar por mensajes nuevos cada 15 segundos, y SOLO mientras la
       pestaña está a la vista (nada de sondear una pestaña de fondo)
     - elegir la foto o el entreno que se adjunta

   No hay JS en línea en ninguna vista: la CSP es estricta y todo lo que
   necesita este archivo viaja en atributos data-* del HTML.
   ===================================================================== */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const card = document.querySelector('[data-chat]');

        if (!card) {
            return;
        }

        const log = card.querySelector('[data-chat-log]');
        const form = card.querySelector('[data-chat-form]');
        const input = card.querySelector('[data-chat-input]');
        const error = card.querySelector('[data-chat-error]');
        const kindSelect = card.querySelector('[data-chat-kind]');
        const attachId = card.querySelector('[data-chat-attach-id]');

        const sinceUrl = card.getAttribute('data-chat-since-url') || '';
        const sendUrl = card.getAttribute('data-chat-send-url') || '';
        const cadencia = (parseInt(card.getAttribute('data-chat-poll'), 10) || 15) * 1000;

        let lastId = parseInt(card.getAttribute('data-chat-last'), 10) || 0;
        let pidiendo = false;
        let ultimoDia = ultimoDiaPintado();

        setupAttachPicker();
        scrollAlFinal();
        arrancarSondeo();
        setupEnvio();

        // -------------------------------------------------------------
        // Adjuntos
        // -------------------------------------------------------------

        /** Enseña el desplegable que toque y copia el id al campo oculto. */
        function setupAttachPicker() {
            if (!kindSelect || !attachId) {
                return;
            }

            const bloques = card.querySelectorAll('[data-chat-attach]');

            function refrescar() {
                const elegido = kindSelect.value;
                let valor = '';

                bloques.forEach(function (bloque) {
                    const suyo = bloque.getAttribute('data-chat-attach') === elegido;
                    bloque.hidden = !suyo;

                    const select = bloque.querySelector('[data-chat-attach-select]');

                    if (suyo && select) {
                        valor = select.value;
                    }
                });

                attachId.value = valor;
            }

            kindSelect.addEventListener('change', refrescar);

            card.querySelectorAll('[data-chat-attach-select]').forEach(function (select) {
                select.addEventListener('change', refrescar);
            });

            refrescar();
        }

        // -------------------------------------------------------------
        // Enviar
        // -------------------------------------------------------------

        function setupEnvio() {
            if (!form) {
                return;
            }

            form.addEventListener('submit', function (evento) {
                const texto = input ? input.value.trim() : '';
                const kind = kindSelect ? kindSelect.value : 'none';
                const adjunto = attachId ? attachId.value : '';

                if (texto === '' && (kind === 'none' || adjunto === '')) {
                    return; // Que conteste el servidor, como sin JavaScript.
                }

                evento.preventDefault();
                mostrarError('');

                const boton = form.querySelector('button[type="submit"]');

                if (boton) {
                    boton.disabled = true;
                }

                window.Fuerzalia.apiFetch(rutaRelativa(sendUrl), {
                    method: 'POST',
                    body: {
                        body: texto,
                        attached_kind: kind,
                        attached_id: adjunto,
                        after_id: lastId
                    }
                }).then(function (datos) {
                    pintar(datos.messages || []);

                    if (input) {
                        input.value = '';
                    }

                    if (kindSelect) {
                        kindSelect.value = 'none';
                        kindSelect.dispatchEvent(new Event('change'));
                    }
                }).catch(function (fallo) {
                    mostrarError(fallo.message || 'No se ha podido enviar.');
                }).then(function () {
                    if (boton) {
                        boton.disabled = false;
                    }
                });
            });
        }

        // -------------------------------------------------------------
        // Sondeo
        // -------------------------------------------------------------

        function arrancarSondeo() {
            if (sinceUrl === '') {
                return;
            }

            window.setInterval(function () {
                if (document.visibilityState === 'visible') {
                    pedirNuevos();
                }
            }, cadencia);

            // Al volver a la pestaña, actualiza sin esperar al siguiente turno.
            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'visible') {
                    pedirNuevos();
                }
            });
        }

        function pedirNuevos() {
            if (pidiendo) {
                return;
            }

            pidiendo = true;

            window.Fuerzalia.apiFetch(rutaRelativa(sinceUrl) + lastId).then(function (datos) {
                pintar(datos.messages || []);
                actualizarAvisoDelMenu(datos.unread);
            }).catch(function () {
                /* Sin conexión no pasa nada: en el siguiente turno se reintenta. */
            }).then(function () {
                pidiendo = false;
            });
        }

        // -------------------------------------------------------------
        // Pintar
        // -------------------------------------------------------------

        function pintar(mensajes) {
            if (!log || !mensajes.length) {
                return;
            }

            const vacio = log.querySelector('.empty-state');

            if (vacio) {
                vacio.remove();
            }

            mensajes.forEach(function (mensaje) {
                if (mensaje.id <= lastId) {
                    return;
                }

                if (mensaje.day && mensaje.day !== ultimoDia) {
                    const separador = document.createElement('p');
                    separador.className = 'chat-day';
                    const span = document.createElement('span');
                    span.textContent = mensaje.day;
                    separador.appendChild(span);
                    log.appendChild(separador);
                    ultimoDia = mensaje.day;
                }

                log.appendChild(construir(mensaje));
                lastId = mensaje.id;
            });

            card.setAttribute('data-chat-last', String(lastId));
            scrollAlFinal();
        }

        /** Construye la burbuja de un mensaje con createElement (nada de innerHTML). */
        function construir(mensaje) {
            const article = document.createElement('article');
            article.className = 'chat-msg ' + (mensaje.mine ? 'chat-msg--mine' : 'chat-msg--theirs');

            if (mensaje.card) {
                const caja = document.createElement('div');
                caja.className = 'chat-attach';

                if (mensaje.card.kind === 'photo' && mensaje.card.src) {
                    const img = document.createElement('img');
                    img.className = 'chat-attach__img';
                    img.src = mensaje.card.src;
                    img.alt = 'Foto de progreso: ' + (mensaje.card.meta || '');
                    img.loading = 'lazy';
                    caja.appendChild(img);
                }

                const titulo = document.createElement('p');
                titulo.className = 'chat-attach__title';
                titulo.textContent = mensaje.card.title || '';
                caja.appendChild(titulo);

                const meta = document.createElement('p');
                meta.className = 'chat-attach__meta';
                meta.textContent = mensaje.card.meta || '';
                caja.appendChild(meta);

                article.appendChild(caja);
            }

            if (mensaje.body) {
                const cuerpo = document.createElement('p');
                cuerpo.className = 'chat-msg__body';
                cuerpo.textContent = mensaje.body;
                article.appendChild(cuerpo);
            }

            const pie = document.createElement('p');
            pie.className = 'chat-msg__meta';
            pie.textContent = mensaje.time || '';
            article.appendChild(pie);

            return article;
        }

        function ultimoDiaPintado() {
            const dias = log ? log.querySelectorAll('.chat-day span') : [];

            return dias.length ? dias[dias.length - 1].textContent : null;
        }

        function scrollAlFinal() {
            if (log) {
                log.scrollTop = log.scrollHeight;

                // Rediseño «Patio»: en el móvil la conversación no tiene
                // scroll propio, se desplaza la página entera.
                if (log.scrollHeight <= log.clientHeight + 2) {
                    window.scrollTo(0, document.documentElement.scrollHeight);
                }
            }
        }

        function mostrarError(texto) {
            if (!error) {
                return;
            }

            error.textContent = texto;
            error.hidden = texto === '';
        }

        /** El aviso del menú se actualiza solo mientras lees. */
        function actualizarAvisoDelMenu(sinLeer) {
            const badge = document.querySelector('[data-chat-badge]');

            if (!badge || typeof sinLeer !== 'number') {
                return;
            }

            badge.textContent = sinLeer > 9 ? '9+' : String(sinLeer);
            badge.hidden = sinLeer <= 0;

            // Y el número del icono de la app instalada (ver app.js).
            const nav = document.querySelector('[data-friends-pending]');
            if (nav && window.Fuerzalia.setAppBadge) {
                window.Fuerzalia.setAppBadge((parseInt(nav.getAttribute('data-friends-pending'), 10) || 0) + sinLeer);
            }
        }

        /** apiFetch ya pone el prefijo de instalación: aquí se quita. */
        function rutaRelativa(url) {
            const base = window.Fuerzalia.baseUrl || '';

            return base !== '' && url.indexOf(base) === 0 ? url.slice(base.length) : url;
        }
    });
})();

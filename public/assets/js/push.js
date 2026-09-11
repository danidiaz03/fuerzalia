/* =====================================================================
   Fuerzalia - Avisos en el móvil (Web Push).

   Solo actúa en la sección «Avisos en el móvil» del perfil. El resto de
   páginas cargan este archivo y no hacen nada.

   El reparto de papeles es este: la suscripción la crea el NAVEGADOR
   (pushManager.subscribe) con la clave pública VAPID que PHP deja en un
   <meta>; nosotros solo se la mandamos al servidor para que la guarde.
   La clave privada no pasa nunca por aquí.
   ===================================================================== */

(function () {
    'use strict';

    /* =================================================================
       Utilidades
       ================================================================= */

    /**
     * La clave pública viene en base64url y subscribe() quiere un
     * Uint8Array con los 65 bytes del punto. Hay que deshacer el base64url
     * a mano: atob() solo entiende el base64 clásico.
     */
    function claveAplicacion(base64url) {
        const relleno = '='.repeat((4 - (base64url.length % 4)) % 4);
        const base64 = (base64url + relleno).replace(/-/g, '+').replace(/_/g, '/');
        const binario = window.atob(base64);
        const bytes = new Uint8Array(binario.length);

        for (let i = 0; i < binario.length; i++) {
            bytes[i] = binario.charCodeAt(i);
        }

        return bytes;
    }

    /** ArrayBuffer -> base64url, para mandar p256dh y auth al servidor. */
    function aBase64Url(buffer) {
        const bytes = new Uint8Array(buffer);
        let binario = '';

        for (let i = 0; i < bytes.length; i++) {
            binario += String.fromCharCode(bytes[i]);
        }

        return window.btoa(binario).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    /** ¿Este navegador puede recibir avisos push? */
    function soportado() {
        return 'serviceWorker' in navigator
            && 'PushManager' in window
            && 'Notification' in window;
    }

    /**
     * ¿Estamos en un iPhone o iPad sin instalar en la pantalla de inicio?
     *
     * Es el caso más habitual de «no me aparece el botón»: iOS solo
     * permite los avisos desde una app añadida a la pantalla de inicio,
     * y desde iOS 16.4. Conviene decirlo con todas las letras.
     */
    function iosSinInstalar() {
        const esApple = /iPad|iPhone|iPod/.test(navigator.userAgent)
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const instalada = window.navigator.standalone === true
            || (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches);

        return esApple && !instalada;
    }

    /* =================================================================
       Sección del perfil
       ================================================================= */

    function iniciar() {
        const seccion = document.querySelector('[data-push-section]');

        if (!seccion) {
            return;
        }

        const claveVapid = (window.Fuerzalia && window.Fuerzalia.meta)
            ? window.Fuerzalia.meta('push-public-key')
            : '';

        const estado = seccion.querySelector('[data-push-state]');
        const estadoTexto = seccion.querySelector('[data-push-state-text]');
        const textoDispositivos = seccion.querySelector('[data-push-devices-text]');

        const btnActivar = seccion.querySelector('[data-push-enable]');
        const btnDesactivar = seccion.querySelector('[data-push-disable]');
        const btnProbar = seccion.querySelector('[data-push-test]');

        /** Pinta el recuadro de estado con el tono que corresponda. */
        function mostrar(mensaje, tono) {
            if (!estado) {
                return;
            }

            estado.hidden = false;
            estado.className = 'alert alert--' + (tono || 'info');
            estadoTexto.textContent = mensaje;
        }

        /** Enseña u oculta los botones según la situación. */
        function botones(suscrito) {
            btnActivar.hidden = suscrito;
            btnDesactivar.hidden = !suscrito;
            btnProbar.hidden = !suscrito;
        }

        // --- Casos en los que no se puede activar nada ---------------
        if (claveVapid === '') {
            mostrar('Faltan las claves de los avisos en la configuración del servidor.', 'warning');
            return;
        }

        if (!soportado()) {
            mostrar(
                iosSinInstalar()
                    ? 'Para recibir avisos en el iPhone tienes que añadir Fuerzalia a la pantalla de inicio (Compartir › Añadir a pantalla de inicio) y abrirla desde ahí. Hace falta iOS 16.4 o superior.'
                    : 'Este navegador no admite avisos push. Prueba con Chrome, Edge, Firefox o, en iPhone, con la app añadida a la pantalla de inicio.',
                'warning'
            );
            return;
        }

        if (window.Notification.permission === 'denied') {
            mostrar(
                'Has bloqueado los avisos de este sitio en el navegador. Para activarlos hay que darles permiso otra vez desde los ajustes del navegador.',
                'warning'
            );
            return;
        }

        // --- Estado actual -------------------------------------------
        navigator.serviceWorker.ready.then(function (registro) {
            return registro.pushManager.getSubscription().then(function (suscripcion) {
                botones(!!suscripcion);

                if (suscripcion) {
                    mostrar('Los avisos están activados en este dispositivo.', 'success');
                } else if (iosSinInstalar()) {
                    mostrar(
                        'En el iPhone hay que añadir Fuerzalia a la pantalla de inicio antes de activar los avisos.',
                        'info'
                    );
                } else {
                    estado.hidden = true;
                }

                enganchar(registro);
            });
        }).catch(function () {
            mostrar('No se ha podido comprobar el estado de los avisos en este dispositivo.', 'warning');
        });

        /** Conecta los tres botones. */
        function enganchar(registro) {
            btnActivar.addEventListener('click', function () {
                trabajando(btnActivar, 'Activando…', function () {
                    return activar(registro);
                });
            });

            btnDesactivar.addEventListener('click', function () {
                trabajando(btnDesactivar, 'Desactivando…', function () {
                    return desactivar(registro);
                });
            });

            btnProbar.addEventListener('click', function () {
                trabajando(btnProbar, 'Enviando…', function () {
                    return window.Fuerzalia.apiFetch('/api/push/prueba', { method: 'POST' })
                        .then(function (respuesta) {
                            mostrar(respuesta.mensaje || 'Aviso enviado.', 'success');
                        });
                });
            });
        }

        /** Desactiva el botón mientras dura la operación y pinta el error. */
        function trabajando(boton, texto, tarea) {
            const original = boton.textContent;

            boton.disabled = true;
            boton.textContent = texto;

            tarea().catch(function (error) {
                mostrar(error.message || 'No se ha podido completar la operación.', 'error');
            }).finally(function () {
                boton.disabled = false;
                boton.textContent = original;
            });
        }

        /** Pide permiso, crea la suscripción y la guarda en el servidor. */
        function activar(registro) {
            return window.Notification.requestPermission().then(function (permiso) {
                if (permiso !== 'granted') {
                    throw new Error(permiso === 'denied'
                        ? 'Has denegado el permiso. Para activarlos, dale permiso a este sitio en los ajustes del navegador.'
                        : 'Sin permiso no se pueden enviar avisos.');
                }

                return registro.pushManager.subscribe({
                    // Obligatorio: cada aviso que llegue tiene que mostrar
                    // una notificación visible. Los navegadores no admiten
                    // suscripciones silenciosas.
                    userVisibleOnly: true,
                    applicationServerKey: claveAplicacion(claveVapid)
                });
            }).then(function (suscripcion) {
                return window.Fuerzalia.apiFetch('/api/push/suscribir', {
                    method: 'POST',
                    body: {
                        endpoint: suscripcion.endpoint,
                        keys: {
                            p256dh: aBase64Url(suscripcion.getKey('p256dh')),
                            auth: aBase64Url(suscripcion.getKey('auth'))
                        }
                    }
                }).catch(function (error) {
                    // Si el servidor la rechaza, se deshace la suscripción:
                    // dejarla viva solo serviría para no recibir nada y no
                    // saber por qué.
                    return suscripcion.unsubscribe().then(function () {
                        throw error;
                    });
                });
            }).then(function (respuesta) {
                botones(true);
                actualizarDispositivos(respuesta.dispositivos);
                mostrar('Listo: los avisos están activados en este dispositivo. Prueba con «Enviar aviso de prueba».', 'success');
            });
        }

        /** Da de baja este dispositivo, en el navegador y en el servidor. */
        function desactivar(registro) {
            return registro.pushManager.getSubscription().then(function (suscripcion) {
                const endpoint = suscripcion ? suscripcion.endpoint : '';

                return (suscripcion ? suscripcion.unsubscribe() : Promise.resolve(true))
                    .then(function () {
                        return window.Fuerzalia.apiFetch('/api/push/baja', {
                            method: 'POST',
                            body: { endpoint: endpoint }
                        });
                    });
            }).then(function (respuesta) {
                botones(false);
                actualizarDispositivos(respuesta.dispositivos);
                mostrar('Avisos desactivados en este dispositivo.', 'info');
            });
        }

        /** Refresca la línea de «avisos activos en N dispositivos». */
        function actualizarDispositivos(cuantos) {
            if (!textoDispositivos || typeof cuantos !== 'number') {
                return;
            }

            textoDispositivos.textContent = cuantos === 0
                ? 'No tienes ningún dispositivo con los avisos activados.'
                : 'Avisos activos en ' + cuantos + (cuantos === 1 ? ' dispositivo.' : ' dispositivos.');
        }
    }

    document.addEventListener('DOMContentLoaded', iniciar);
})();

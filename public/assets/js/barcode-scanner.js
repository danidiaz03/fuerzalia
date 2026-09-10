/* =====================================================================
   Fuerzalia - Escáner de códigos de barras con la cámara.

   Mejora progresiva sobre el buscador de alimentos: el botón «Escanear»
   viene oculto en el HTML y solo se destapa si el navegador puede abrir
   la cámara. Sin JavaScript no aparece nada y el buscador manual sigue.

   Cómo lee el código:
   1. BarcodeDetector nativo si existe (Chrome/Edge en Android y escritorio).
   2. Si no (Safari/iOS, Firefox), carga bajo demanda @zxing/library desde
      cdn.jsdelivr.net (permitido por la CSP; versión fijada) y usa su
      BrowserMultiFormatReader. Se descarga solo la primera vez que se
      pulsa «Escanear», así que quien no lo usa no paga los 330 KB.

   Al leer un código: se apaga la cámara, se escribe el código en el campo
   de búsqueda y se lanza la búsqueda existente (data-scan-action):
     - "search": avisa a nutrition.js con el evento fuerzalia:barcode.
     - "submit": envía el formulario del campo (página de alimentos).

   Marcado esperado:
     <button data-barcode-scan data-scan-target="id-del-input" data-scan-action="search|submit" hidden>
     <div class="scanner" data-scanner-panel hidden></div>   (en el mismo bloque)
   ===================================================================== */

(function () {
    'use strict';

    const ZXING_URL = 'https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js';
    const FORMATS = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128'];
    const DETECT_EVERY_MS = 180;

    let zxingPromise = null;
    /** Solo puede haber un escáner abierto a la vez (una cámara). */
    let active = null;

    function escapeHtml(value) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return map[c]; });
    }

    function canUseCamera() {
        if (!(navigator.mediaDevices && typeof navigator.mediaDevices.getUserMedia === 'function')) {
            return false;
        }

        // Si la cabecera Permissions-Policy del servidor prohíbe la cámara
        // (camera=()), getUserMedia fallará siempre: mejor no enseñar el botón.
        const policy = document.permissionsPolicy || document.featurePolicy;
        if (policy && typeof policy.allowsFeature === 'function' && !policy.allowsFeature('camera')) {
            console.warn('Fuerzalia: la cabecera Permissions-Policy no permite la cámara; el escáner queda oculto. ' +
                'En public/.htaccess cambia camera=() por camera=(self).');
            return false;
        }

        return true;
    }

    // -----------------------------------------------------------------
    // Carga bajo demanda de ZXing (solo si no hay BarcodeDetector)
    // -----------------------------------------------------------------
    function loadZXing() {
        if (window.ZXing) {
            return Promise.resolve(window.ZXing);
        }

        if (!zxingPromise) {
            zxingPromise = new Promise(function (resolve, reject) {
                const script = document.createElement('script');
                script.src = ZXING_URL;
                script.async = true;
                script.onload = function () {
                    window.ZXing ? resolve(window.ZXing) : reject(new Error('lib'));
                };
                script.onerror = function () { reject(new Error('lib')); };
                document.head.appendChild(script);
            }).catch(function (error) {
                zxingPromise = null; // Para poder reintentar si vuelve la conexión.
                throw error;
            });
        }

        return zxingPromise;
    }

    /** ¿Hay detector nativo con alguno de los formatos que nos interesan? */
    function nativeDetector() {
        if (typeof window.BarcodeDetector === 'undefined') {
            return Promise.resolve(null);
        }

        const supported = typeof window.BarcodeDetector.getSupportedFormats === 'function'
            ? window.BarcodeDetector.getSupportedFormats()
            : Promise.resolve(FORMATS);

        return supported.then(function (list) {
            const formats = FORMATS.filter(function (f) { return list.indexOf(f) !== -1; });
            return formats.length ? new window.BarcodeDetector({ formats: formats }) : null;
        }).catch(function () { return null; });
    }

    // -----------------------------------------------------------------
    // Mensajes de error en lenguaje de persona
    // -----------------------------------------------------------------
    function cameraErrorMessage(error) {
        const name = error && error.name ? error.name : '';

        if (name === 'NotAllowedError' || name === 'SecurityError' || name === 'PermissionDeniedError') {
            return 'No tenemos permiso para usar la cámara. Actívalo en el navegador (icono del candado) o escribe el código a mano.';
        }
        if (name === 'NotFoundError' || name === 'DevicesNotFoundError' || name === 'OverconstrainedError') {
            return 'No se ha encontrado ninguna cámara en este dispositivo. Escribe el código a mano.';
        }
        if (name === 'NotReadableError' || name === 'TrackStartError' || name === 'AbortError') {
            return 'La cámara está ocupada por otra aplicación. Ciérrala e inténtalo de nuevo, o escribe el código a mano.';
        }
        if (error && error.message === 'lib') {
            return 'No se pudo cargar el lector de códigos (¿sin conexión?). Escribe el código a mano.';
        }

        return 'No se pudo abrir la cámara. Escribe el código a mano.';
    }

    // -----------------------------------------------------------------
    // Panel con la cámara
    // -----------------------------------------------------------------
    function buildPanel(panel) {
        panel.innerHTML =
            '<div class="scanner__stage">' +
                '<video class="scanner__video" playsinline muted autoplay></video>' +
                '<div class="scanner__guide" aria-hidden="true"><span class="scanner__line"></span></div>' +
                '<button type="button" class="scanner__close" aria-label="Cerrar la cámara">&times;</button>' +
            '</div>' +
            '<p class="scanner__status" role="status" aria-live="polite">Abriendo la cámara…</p>';

        return {
            video: panel.querySelector('.scanner__video'),
            close: panel.querySelector('.scanner__close'),
            status: panel.querySelector('.scanner__status')
        };
    }

    /**
     * Abre la cámara en el panel y llama a onCode(código) al leer uno.
     * Devuelve una función para cerrarlo todo.
     */
    function openScanner(panel, onCode) {
        const ui = buildPanel(panel);
        let stream = null;
        let timer = null;
        let reader = null;
        let closed = false;

        panel.hidden = false;
        panel.classList.add('is-open');

        function setStatus(text, isError) {
            ui.status.innerHTML = escapeHtml(text);
            ui.status.classList.toggle('scanner__status--error', !!isError);
        }

        function stop() {
            if (closed) {
                return;
            }
            closed = true;

            window.clearInterval(timer);

            if (reader) {
                try { reader.reset(); } catch (e) { /* ya estaba parado */ }
            }

            if (stream) {
                stream.getTracks().forEach(function (track) { track.stop(); });
            }

            ui.video.srcObject = null;
            panel.classList.remove('is-open');
            panel.hidden = true;
            panel.innerHTML = '';

            if (active === stop) {
                active = null;
            }
        }

        function found(code) {
            if (closed) {
                return;
            }
            if (navigator.vibrate) {
                try { navigator.vibrate(60); } catch (e) { /* sin vibración */ }
            }
            stop();
            onCode(String(code).trim());
        }

        ui.close.addEventListener('click', stop);

        // Escape también cierra.
        panel.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                stop();
            }
        });

        navigator.mediaDevices.getUserMedia({
            audio: false,
            // ideal, no exact: en un portátil sin cámara trasera se usa la que haya.
            video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }
        }).then(function (mediaStream) {
            if (closed) {
                mediaStream.getTracks().forEach(function (track) { track.stop(); });
                return null;
            }

            stream = mediaStream;
            ui.video.srcObject = stream;

            return ui.video.play().catch(function () { /* autoplay ya lo hace */ })
                .then(nativeDetector)
                .then(function (detector) {
                    if (closed) {
                        return;
                    }

                    if (detector) {
                        setStatus('Encuadra el código de barras dentro del marco.');
                        timer = window.setInterval(function () {
                            if (ui.video.readyState < 2) {
                                return;
                            }
                            detector.detect(ui.video).then(function (codes) {
                                if (codes && codes.length && codes[0].rawValue) {
                                    found(codes[0].rawValue);
                                }
                            }).catch(function () { /* un fotograma malo no es un error */ });
                        }, DETECT_EVERY_MS);
                        return;
                    }

                    // Sin detector nativo: ZXing bajo demanda.
                    setStatus('Cargando el lector de códigos…');

                    return loadZXing().then(function (ZXing) {
                        if (closed) {
                            return;
                        }

                        const hints = new Map();
                        hints.set(ZXing.DecodeHintType.POSSIBLE_FORMATS, [
                            ZXing.BarcodeFormat.EAN_13, ZXing.BarcodeFormat.EAN_8,
                            ZXing.BarcodeFormat.UPC_A, ZXing.BarcodeFormat.UPC_E,
                            ZXing.BarcodeFormat.CODE_128
                        ]);
                        hints.set(ZXing.DecodeHintType.TRY_HARDER, true);

                        reader = new ZXing.BrowserMultiFormatReader(hints, DETECT_EVERY_MS);
                        setStatus('Encuadra el código de barras dentro del marco.');

                        // Le pasamos nuestro stream: así el permiso se pide una sola vez.
                        return reader.decodeFromStream(stream, ui.video, function (result, error) {
                            if (result && result.getText) {
                                found(result.getText());
                                return;
                            }
                            // NotFoundException es lo normal en cada fotograma sin código.
                            if (error && !(error instanceof ZXing.NotFoundException) && !closed) {
                                setStatus('No se pudo leer el código. Acércate un poco o escribe el código a mano.', true);
                            }
                        });
                    });
                });
        }).catch(function (error) {
            if (closed) {
                return;
            }
            setStatus(cameraErrorMessage(error), true);
            // La cámara se apaga (si llegó a abrirse) pero el panel se queda con el aviso.
            if (stream) {
                stream.getTracks().forEach(function (track) { track.stop(); });
                stream = null;
            }
            ui.video.hidden = true;
        });

        return stop;
    }

    // -----------------------------------------------------------------
    // Botones «Escanear»
    // -----------------------------------------------------------------
    function setupButton(button) {
        const input = document.getElementById(button.getAttribute('data-scan-target') || '');
        const scope = button.closest('.food-picker') || button.closest('section') || document;
        const panel = scope.querySelector('[data-scanner-panel]');

        if (!input || !panel) {
            return;
        }

        button.hidden = false;

        button.addEventListener('click', function () {
            // Abrir uno cierra el que hubiera abierto.
            if (active) {
                active();
            }

            active = openScanner(panel, function (code) {
                input.value = code;
                input.focus();

                if (button.getAttribute('data-scan-action') === 'submit' && input.form) {
                    if (typeof input.form.requestSubmit === 'function') {
                        input.form.requestSubmit();
                    } else {
                        input.form.submit();
                    }
                    return;
                }

                // Búsqueda en línea del diario: nutrition.js escucha este evento.
                input.dispatchEvent(new CustomEvent('fuerzalia:barcode', { bubbles: true, detail: { code: code } }));
            });
        });
    }

    function init() {
        const buttons = document.querySelectorAll('[data-barcode-scan]');

        if (!buttons.length || !canUseCamera()) {
            return;
        }

        buttons.forEach(setupButton);

        // Al salir de la página, que no se quede la cámara encendida.
        window.addEventListener('pagehide', function () {
            if (active) {
                active();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

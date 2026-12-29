/* =====================================================================
   Fuerzalia - JavaScript común (vanilla, sin dependencias)

   Aquí solo van utilidades compartidas. Cada módulo tendrá su propio
   archivo (workout.js, nutrition.js, charts.js, ai-chat.js) en las
   fases siguientes.
   ===================================================================== */

(function () {
    'use strict';

    /** Lee un valor puesto por PHP en una etiqueta <meta>. */
    function meta(name) {
        const el = document.querySelector('meta[name="' + name + '"]');
        return el ? el.getAttribute('content') || '' : '';
    }

    const csrfToken = meta('csrf-token');
    const baseUrl = meta('base-url');

    /**
     * Llamada a los endpoints JSON propios de /api.
     * Añade siempre el token CSRF: la clave de la API nunca está en el
     * navegador, el frontend solo habla con nuestro propio PHP.
     *
     * @param {string} path   Ruta relativa, por ejemplo '/api/comidas'
     * @param {object} [options]
     * @returns {Promise<object>}
     */
    async function apiFetch(path, options) {
        const opts = options || {};

        let response;

        try {
            response = await fetch(baseUrl + path, {
                method: opts.method || 'GET',
                headers: Object.assign(
                    {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    opts.headers || {}
                ),
                body: opts.body ? JSON.stringify(opts.body) : undefined,
                signal: opts.signal,
                credentials: 'same-origin'
            });
        } catch (error) {
            // fetch() solo rechaza cuando la petición no llega a salir o no
            // vuelve: sin cobertura, servidor caído, DNS que no resuelve...
            // Se marca con .network para que offline.js pueda distinguirlo
            // de un error del servidor y decidir si encola la petición.
            const fallo = new Error('No hay conexión con el servidor.');
            fallo.network = true;
            fallo.cause = error;
            throw fallo;
        }

        let data;
        try {
            data = await response.json();
        } catch (error) {
            throw new Error('El servidor devolvió una respuesta que no se pudo leer.');
        }

        if (!response.ok || data.ok === false) {
            const fallo = new Error(data.error || 'Se ha producido un error.');
            // El código HTTP también lo necesita la cola: un 4xx (por
            // ejemplo un 419 con la sesión caducada) viene del servidor y
            // reintentarlo tal cual no arregla nada.
            fallo.status = response.status;
            throw fallo;
        }

        return data;
    }

    /**
     * Evita el doble envío de un formulario: al enviarlo, el botón se
     * desactiva y cambia de texto.
     */
    /**
     * Doble envío y estado de carga. Se desactiva el botón que se ha
     * pulsado (event.submitter: en un formulario con varios botones, como
     * «Cambiar ejercicio», el primero no tiene por qué ser el bueno) y se
     * le pone una ruedita sin borrar su icono. Los formularios lentos
     * pueden cambiar además el texto con data-submit-text. Si se vuelve
     * atrás con el navegador (página guardada en caché), se restauran.
     */
    function preventDoubleSubmit() {
        document.addEventListener('submit', function (event) {
            const form = event.target;
            const button = event.submitter || form.querySelector('button[type="submit"], button:not([type])');

            // Los <form method="dialog"> solo cierran una ventana: no se
            // envía nada y sus botones tienen que seguir funcionando.
            if ((form.getAttribute('method') || '').toLowerCase() === 'dialog') {
                return;
            }

            if (!button || button.disabled || button.tagName !== 'BUTTON') {
                return;
            }

            // Se retrasa un tick para no bloquear el envío del formulario.
            window.setTimeout(function () {
                // Si otro script canceló el envío (fetch, confirmación
                // rechazada), no bloqueamos el botón.
                if (event.defaultPrevented) {
                    return;
                }
                button.disabled = true;
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');

                if (form.dataset.submitText) {
                    button.dataset.originalHtml = button.innerHTML;
                    button.textContent = form.dataset.submitText;
                }
            }, 0);
        });

        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) {
                return;
            }
            document.querySelectorAll('button.is-loading').forEach(function (button) {
                button.disabled = false;
                button.classList.remove('is-loading');
                button.removeAttribute('aria-busy');
                if (button.dataset.originalHtml) {
                    button.innerHTML = button.dataset.originalHtml;
                    delete button.dataset.originalHtml;
                }
            });
        });
    }

    /**
     * Perfil: activa o desactiva los campos de macros según la casilla
     * "Ajustar mis macros a mano", y muestra la suma en calorías.
     */
    function setupMacrosForm() {
        const toggle = document.getElementById('macros_manual');
        const wrapper = document.getElementById('macros-fields');
        const summary = document.getElementById('macros-sum');

        if (!toggle || !wrapper) {
            return;
        }

        const inputs = wrapper.querySelectorAll('input');

        function refreshState() {
            inputs.forEach(function (input) {
                input.disabled = !toggle.checked;
            });
            refreshSummary();
        }

        function refreshSummary() {
            if (!summary) {
                return;
            }

            const get = function (id) {
                const el = document.getElementById(id);
                return el ? (parseInt(el.value, 10) || 0) : 0;
            };

            const kcalTarget = get('target_kcal');
            const sum = get('target_protein_g') * 4 + get('target_carbs_g') * 4 + get('target_fat_g') * 9;

            if (!toggle.checked || (!kcalTarget && !sum)) {
                summary.textContent = '';
                return;
            }

            const diff = sum - kcalTarget;
            summary.textContent = 'Tus macros suman ' + sum + ' kcal' +
                (kcalTarget ? ' frente a un objetivo de ' + kcalTarget + ' kcal (' +
                    (diff >= 0 ? '+' : '') + diff + ').' : '.');
        }

        toggle.addEventListener('change', refreshState);
        inputs.forEach(function (input) {
            input.addEventListener('input', refreshSummary);
        });

        refreshState();
    }

    /**
     * Pide confirmación antes de enviar los formularios marcados con
     * data-confirm="mensaje". Sin JavaScript el formulario se envía sin
     * preguntar, así que las acciones destructivas siempre son reversibles
     * o están claramente etiquetadas.
     */
    function setupConfirmations() {
        // Ventana propia en lugar de window.confirm (gris, sin estilo y
        // con el nombre del sitio en el móvil). Un solo oyente en captura
        // sobre el documento: cubre también los formularios que se pintan
        // después y corre antes que los oyentes de cada formulario (fetch,
        // doble envío), que solo se enteran si se confirma.
        const supported = typeof HTMLDialogElement === 'function';
        let dialog = null;

        function build() {
            dialog = document.createElement('dialog');
            dialog.className = 'confirm-dialog';
            dialog.setAttribute('aria-labelledby', 'confirm-dialog-text');
            dialog.innerHTML =
                '<form method="dialog" class="confirm-dialog__body">' +
                '<p class="confirm-dialog__text" id="confirm-dialog-text"></p>' +
                '<div class="confirm-dialog__actions">' +
                '<button type="submit" value="cancel" class="btn btn--secondary" data-confirm-cancel>Cancelar</button>' +
                '<button type="submit" value="ok" class="btn" data-confirm-ok></button>' +
                '</div></form>';
            document.body.appendChild(dialog);

            // Tocar fuera de la caja es cancelar.
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) { dialog.close('cancel'); }
            });
        }

        function isDestructive(form) {
            const action = (form.getAttribute('action') || '').toLowerCase();
            return /(borrar|eliminar|quitar|revocar|abandonar|salir|cancelar|despublicar|retirar)/.test(action);
        }

        // El botón dice lo que va a pasar: «Sí, borrar», no «Aceptar».
        function okLabel(form, destructive) {
            const action = (form.getAttribute('action') || '').toLowerCase();
            if (/(borrar|eliminar)/.test(action)) { return 'Sí, borrar'; }
            if (/(quitar|despublicar|retirar|revocar)/.test(action)) { return 'Sí, quitar'; }
            if (/(salir|abandonar)/.test(action)) { return 'Sí, salir'; }
            if (/cancelar/.test(action)) { return 'Sí, cancelar'; }
            return destructive ? 'Sí, continuar' : 'Continuar';
        }

        function ask(form, submitter) {
            if (!dialog) { build(); }

            const destructive = isDestructive(form);
            const ok = dialog.querySelector('[data-confirm-ok]');
            dialog.querySelector('.confirm-dialog__text').textContent = form.getAttribute('data-confirm');
            ok.className = 'btn ' + (destructive ? 'btn--danger-solid' : 'btn--primary');
            ok.textContent = form.getAttribute('data-confirm-ok') || okLabel(form, destructive);

            // Se confirma en el propio clic (no en el evento «close», que
            // llega en una tarea aparte y algunos navegadores lo retrasan).
            ok.onclick = function (event) {
                event.preventDefault();
                dialog.close('ok');
                form.dataset.confirmed = '1';
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
                } else {
                    form.submit();
                }
            };

            dialog.returnValue = '';
            dialog.showModal();
            // El foco, en «Cancelar»: lo seguro si se pulsa Intro sin mirar.
            dialog.querySelector('[data-confirm-cancel]').focus();
        }

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
                return;
            }

            if (form.dataset.confirmed === '1') {
                delete form.dataset.confirmed;
                return;
            }

            if (!supported) {
                if (!window.confirm(form.getAttribute('data-confirm'))) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();
            ask(form, event.submitter);
        }, true);
    }

    /**
     * Interruptor claro/oscuro de la barra superior.
     *
     * theme.js ya aplicó la preferencia guardada antes de pintar. Aquí
     * solo se alterna: el estado de partida es el explícito en <html> o,
     * si no hay, el del sistema. El CSS decide qué icono se ve.
     */
    function setupThemeToggle() {
        const button = document.querySelector('[data-theme-toggle]');
        if (!button) {
            return;
        }

        const root = document.documentElement;

        function current() {
            const explicit = root.getAttribute('data-theme');
            if (explicit === 'dark' || explicit === 'light') {
                return explicit;
            }
            return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }

        button.addEventListener('click', function () {
            const next = current() === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try {
                window.localStorage.setItem('fuerzalia-theme', next);
            } catch (error) {
                /* Sin almacenamiento el cambio dura lo que dure la página. */
            }
        });
    }

    /**
     * Perfil › Asistente de IA: muestra el desplegable de modelos del
     * proveedor elegido y el campo de texto solo si se elige «otro modelo».
     * Sin JavaScript se ven los dos desplegables, etiquetados por proveedor,
     * y el servidor lee el del proveedor marcado.
     */
    function setupAiSettingsForm() {
        const form = document.querySelector('[data-ai-settings]');
        if (!form) {
            return;
        }

        const radios = form.querySelectorAll('input[name="provider"]');
        const groups = form.querySelectorAll('[data-ai-models]');
        const custom = form.querySelector('[data-ai-custom]');

        function refresh() {
            let provider = 'anthropic';
            radios.forEach(function (radio) {
                if (radio.checked) {
                    provider = radio.value;
                }
            });

            let activeSelect = null;
            groups.forEach(function (group) {
                const active = group.getAttribute('data-ai-models') === provider;
                group.hidden = !active;
                if (active) {
                    activeSelect = group.querySelector('select');
                }
            });

            if (custom) {
                custom.hidden = !(activeSelect && activeSelect.value === '__custom');
            }
        }

        radios.forEach(function (radio) { radio.addEventListener('change', refresh); });
        groups.forEach(function (group) {
            const select = group.querySelector('select');
            if (select) {
                select.addEventListener('change', refresh);
            }
        });

        refresh();
    }

    /**
     * Perfil: solo enseña el campo de horas cuando el protocolo de ayuno
     * elegido es «personalizado» (voz-agua-ayuno).
     */
    function setupFastingProtocolForm() {
        const form = document.querySelector('[data-fasting-protocol-form]');
        if (!form) {
            return;
        }

        const radios = form.querySelectorAll('[data-fasting-protocol-option]');
        const customField = form.querySelector('[data-fasting-custom-field]');

        function refresh() {
            let value = 'none';
            radios.forEach(function (radio) {
                if (radio.checked) {
                    value = radio.value;
                }
            });
            if (customField) {
                customField.hidden = value !== 'custom';
            }
        }

        radios.forEach(function (radio) { radio.addEventListener('change', refresh); });
        refresh();
    }

    /**
     * Registra el service worker (public/sw.js).
     *
     * Se sirve desde la raíz de la instalación para que su ámbito cubra
     * toda la aplicación. Como Fuerzalia puede vivir en un subdirectorio,
     * tanto la URL como el scope se construyen con baseUrl y no con '/':
     * un '/sw.js' a secas se saldría de la carpeta y el navegador lo
     * rechazaría.
     *
     * Se espera al evento 'load' para no competir por el ancho de banda
     * con lo que la página necesita para pintarse.
     */
    function registerServiceWorker() {
        if (!('serviceWorker' in navigator)) {
            return;
        }

        // En http:// (salvo localhost) los service workers no están
        // permitidos: se sale sin ruido en lugar de soltar un error.
        if (window.location.protocol !== 'https:' && !esLocal()) {
            return;
        }

        window.addEventListener('load', function () {
            navigator.serviceWorker.register(baseUrl + '/sw.js', { scope: baseUrl + '/' })
                .then(function (registro) {
                    window.Fuerzalia.swRegistration = registro;
                    document.dispatchEvent(new CustomEvent('fuerzalia:sw', { detail: registro }));
                })
                .catch(function (error) {
                    // Sin service worker la aplicación funciona igual, solo
                    // que sin modo sin conexión ni avisos push.
                    window.console && window.console.warn('No se pudo registrar el service worker:', error);
                });
        });
    }

    /** ¿Estamos en localhost? Ahí el navegador sí permite service workers sin HTTPS. */
    function esLocal() {
        const host = window.location.hostname;
        return host === 'localhost' || host === '127.0.0.1' || host === '[::1]' || host === '::1';
    }

    /** Oculta los mensajes flash de éxito pasados unos segundos. */
    // Los avisos de «hecho» se van solos a los 6 s, salvo mientras el
    // ratón o el foco estén encima: quien lo está leyendo despacio (o con
    // lector de pantalla y teclado) no lo pierde a media frase.
    function autoHideAlerts() {
        // Los avisos flotantes se pueden cerrar con su botón (sin
        // JavaScript no hay botón: se quedan donde están).
        document.querySelectorAll('[data-toast-close]').forEach(function (btn) {
            btn.hidden = false;
            btn.addEventListener('click', function () {
                const toast = btn.closest('.toast');
                if (toast) { toast.remove(); }
            });
        });

        document.querySelectorAll('.alert--success').forEach(function (alert) {
            let timer = null;
            const hide = function () {
                alert.style.transition = 'opacity .4s ease';
                alert.style.opacity = '0';
                window.setTimeout(function () { alert.remove(); }, 400);
            };
            const arm = function () { timer = window.setTimeout(hide, 6000); };
            const hold = function () { window.clearTimeout(timer); };

            alert.addEventListener('mouseenter', hold);
            alert.addEventListener('focusin', hold);
            alert.addEventListener('mouseleave', arm);
            alert.addEventListener('focusout', arm);
            arm();
        });
    }

    // Accesibilidad de los formularios, para todas las vistas a la vez:
    // el mensaje de error y la ayuda de cada campo quedan ligados a él
    // (aria-describedby), el campo con error se marca aria-invalid y, si
    // la página vuelve con errores, el foco va al primero. Así el lector
    // de pantalla dice «Email, no válido, Ese email ya está registrado»
    // en vez de dejarlo como un texto suelto debajo.
    let fieldMessageSeq = 0;

    function linkFieldMessages(root) {
        (root || document).querySelectorAll('.field').forEach(function (field) {
            const control = field.querySelector('input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea');
            if (!control) { return; }

            const ids = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);

            field.querySelectorAll(':scope > .field__error, :scope > .field__hint').forEach(function (msg) {
                if (!msg.id) { msg.id = 'campo-msg-' + (++fieldMessageSeq); }
                if (ids.indexOf(msg.id) === -1) { ids.push(msg.id); }
                if (msg.classList.contains('field__error')) { control.setAttribute('aria-invalid', 'true'); }
            });

            if (control.classList.contains('has-error')) { control.setAttribute('aria-invalid', 'true'); }
            if (ids.length) { control.setAttribute('aria-describedby', ids.join(' ')); }
        });
    }

    // Campos que cambian de vista solos al elegir un valor (la fecha del
    // diario): sobra el botón «Ir», que solo queda para quien no tiene JS.
    function setupAutoSubmit() {
        document.querySelectorAll('[data-autosubmit]').forEach(function (input) {
            const form = input.form;
            if (!form) { return; }

            form.querySelectorAll('[data-autosubmit-button]').forEach(function (btn) { btn.hidden = true; });
            input.addEventListener('change', function () {
                if (input.value) { form.submit(); }
            });
        });
    }

    // Paneles inferiores (.sheet, un <details>): en el móvil se abren como
    // hoja que sube desde abajo. Aquí: cerrar tocando el fondo, con su
    // botón o con Escape; el foco al primer campo; y la página quieta
    // detrás mientras está abierto.
    function setupSheets() {
        const sheets = document.querySelectorAll('details.sheet');
        if (!sheets.length) { return; }

        const isPhone = function () { return window.matchMedia('(max-width: 767px)').matches; };
        const syncLock = function () {
            const anyOpen = isPhone() && document.querySelector('details.sheet[open]') !== null;
            document.documentElement.classList.toggle('has-open-sheet', anyOpen);
        };

        sheets.forEach(function (sheet) {
            sheet.addEventListener('toggle', function () {
                if (sheet.open) {
                    // Solo uno abierto a la vez.
                    sheets.forEach(function (other) { if (other !== sheet) { other.open = false; } });
                    if (isPhone()) {
                        const first = sheet.querySelector('.sheet__panel input[type="search"], .sheet__panel input:not([type="hidden"])');
                        if (first) { window.setTimeout(function () { first.focus(); }, 260); }
                    }
                } else {
                    const trigger = sheet.querySelector('.sheet__trigger');
                    if (trigger && isPhone() && sheet.contains(document.activeElement)) { trigger.focus(); }
                }
                syncLock();
            });

            // El fondo oscurecido es el ::before del propio <details>: un
            // toque ahí llega con target === sheet.
            sheet.addEventListener('click', function (event) {
                if (event.target === sheet && sheet.open) { sheet.open = false; }
            });

            sheet.querySelectorAll('[data-sheet-close]').forEach(function (btn) {
                btn.addEventListener('click', function () { sheet.open = false; });
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') { return; }
            const open = document.querySelector('details.sheet[open]');
            if (open && isPhone()) { open.open = false; }
        });
    }

    // Con el teclado del móvil abierto, la barra inferior fija se queda
    // encima del teclado y quita sitio (o tapa el campo). Mientras se
    // escribe en un campo de texto o número se esconde; vuelve al salir.
    // El pequeño retraso evita que parpadee al pasar de un campo a otro.
    function setupTypingMode() {
        if (!window.matchMedia('(hover: none) and (pointer: coarse)').matches) { return; }

        const TYPING = 'input:not([type=checkbox]):not([type=radio]):not([type=button]):not([type=submit]):not([type=range]):not([type=file]):not([type=hidden]), textarea, [contenteditable="true"]';
        const root = document.documentElement;
        let timer = null;

        document.addEventListener('focusin', function (event) {
            if (event.target.matches && event.target.matches(TYPING)) {
                window.clearTimeout(timer);
                root.classList.add('is-typing');
            }
        });
        document.addEventListener('focusout', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                const active = document.activeElement;
                if (!active || !active.matches || !active.matches(TYPING)) {
                    root.classList.remove('is-typing');
                }
            }, 120);
        });
    }

    function focusFirstInvalid() {
        const first = document.querySelector('main [aria-invalid="true"]');
        if (first && !document.querySelector('main [autofocus]')) { first.focus(); }
    }

    // Se expone para los demás módulos (workout.js, nutrition.js,
    // offline.js, push.js...). Se define ANTES del DOMContentLoaded para
    // que offline.js pueda envolver apiFetch nada más cargarse.
    window.Fuerzalia = {
        apiFetch: apiFetch,
        csrfToken: csrfToken,
        baseUrl: baseUrl,
        meta: meta,
        linkFieldMessages: linkFieldMessages,
        // La rellena registerServiceWorker() en cuanto el registro esté listo.
        swRegistration: null
    };

    // El registro del service worker no depende del DOM.
    registerServiceWorker();

    // Inicialización
    /* Hoja «Más» de la barra inferior (revisión de diseño). */
    function initMoreSheet() {
        const sheet = document.querySelector('[data-more-sheet]');
        const opener = document.querySelector('[data-more-open]');
        if (!sheet || !opener) { return; }
        function open() { sheet.hidden = false; document.body.classList.add('has-sheet'); opener.setAttribute('aria-expanded', 'true'); const f = sheet.querySelector('a, button'); if (f) { f.focus(); } }
        function close() { sheet.hidden = true; document.body.classList.remove('has-sheet'); opener.setAttribute('aria-expanded', 'false'); opener.focus(); }
        opener.addEventListener('click', function () { sheet.hidden ? open() : close(); });
        sheet.querySelectorAll('[data-more-close]').forEach(function (el) { el.addEventListener('click', close); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !sheet.hidden) { close(); } });
    }

    /*
     * Número en el icono de la app instalada (Badging API): solicitudes de
     * amistad y mensajes sin leer, los mismos que pinta el menú. Solo lo
     * entienden las PWA instaladas en Chrome, Edge y Safari (iOS 16.4+);
     * en el resto no existe la función y no se hace nada.
     */
    function setAppBadge(total) {
        if (!('setAppBadge' in navigator)) { return; }
        const n = Math.max(0, parseInt(total, 10) || 0);
        (n > 0 ? navigator.setAppBadge(n) : navigator.clearAppBadge()).catch(function () {});
    }

    function initAppBadge() {
        const nav = document.querySelector('[data-app-badge]');
        if (nav) { setAppBadge(nav.getAttribute('data-app-badge')); }
    }

    window.Fuerzalia.setAppBadge = setAppBadge;

    // Aviso flotante desde JavaScript, igual que los de partials/flash.php,
    // para las acciones que no recargan (borrar una serie). Con acción
    // («Deshacer») se queda 10 s; sin ella, 6 s. Pararse encima lo retiene.
    function svgIcon(d) {
        return '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" ' +
            'stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' +
            '<path d="' + d + '"/></svg>';
    }

    function toast(message, options) {
        const opts = options || {};
        let region = document.querySelector('[data-toasts]');
        if (!region) {
            region = document.createElement('div');
            region.className = 'toasts';
            region.setAttribute('data-toasts', '');
            document.body.appendChild(region);
        }

        // Uno a la vez del mismo tipo: borrar tres series seguidas no apila tres avisos.
        region.querySelectorAll('[data-js-toast]').forEach(function (old) { old.remove(); });

        const el = document.createElement('div');
        const isError = opts.type === 'error';
        el.className = 'alert toast ' + (isError ? 'alert--error' : 'alert--success');
        el.setAttribute('role', isError ? 'alert' : 'status');
        el.setAttribute('data-js-toast', '');
        el.innerHTML = '<span class="alert__icon" aria-hidden="true">' + svgIcon(isError ? 'M6 6l12 12M18 6 6 18' : 'M5 12.5 10 17l9-10') + '</span>' +
            '<span class="toast__text"></span>';
        el.querySelector('.toast__text').textContent = message;

        let timer = null;
        const close = function () { window.clearTimeout(timer); el.remove(); };

        if (opts.actionLabel && typeof opts.onAction === 'function') {
            const wrap = document.createElement('span');
            wrap.className = 'toast__undo';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn--secondary btn--sm';
            btn.innerHTML = svgIcon('M19 12H5M11 18l-6-6 6-6') + ' ';
            btn.appendChild(document.createTextNode(opts.actionLabel));
            btn.addEventListener('click', function () {
                btn.disabled = true;
                Promise.resolve(opts.onAction()).finally(close);
            });
            wrap.appendChild(btn);
            el.appendChild(wrap);
        }

        const x = document.createElement('button');
        x.type = 'button';
        x.className = 'toast__close';
        x.setAttribute('aria-label', 'Cerrar aviso');
        x.innerHTML = svgIcon('M6 6l12 12M18 6 6 18');
        x.addEventListener('click', close);
        el.appendChild(x);

        const arm = function () { timer = window.setTimeout(close, opts.actionLabel ? 10000 : 6000); };
        const hold = function () { window.clearTimeout(timer); };
        el.addEventListener('mouseenter', hold);
        el.addEventListener('focusin', hold);
        el.addEventListener('mouseleave', arm);
        el.addEventListener('focusout', arm);

        region.appendChild(el);
        arm();

        return el;
    }

    window.Fuerzalia.toast = toast;

    /**
     * Perfil plegado: cada apartado (section.card con id) se queda en su
     * título, convertido en botón, con una línea de lo que hay dentro. Se
     * abre solo si se llega con su ancla (#ia), si trae un error o un aviso
     * de formulario, o al tocar su ficha del índice de arriba.
     */
    const FOLD_HINTS = {
        datos: 'Peso, altura, actividad y objetivo',
        'gasto-real': 'Lo que gastas de verdad, según tu peso y lo que comes',
        macros: 'Proteína, hidratos y grasa',
        ia: 'Tu clave para el asistente',
        avisos: 'Correos y recordatorios',
        'avisos-push': 'Notificaciones en el móvil',
        ayuno: 'Horarios de ayuno',
        apariencia: 'Tema, color y tamaño de letra',
        privacidad: 'Tu perfil público',
        contrasena: 'Cambiar la contraseña',
        entrenador: 'Trabajar con clientes',
        'privacidad-datos': 'Quién ve qué',
        exportar: 'Descargar todo lo tuyo',
        'objetivo-semanal': 'Calorías por semana en vez de por día',
        salud: 'Sueño y ciclo',
        conexiones: 'Apple Salud y atajos',
        seguridad: 'Dónde has iniciado sesión',
        borrar: 'Para siempre, con todo'
    };

    function setupFoldSections() {
        if (!document.querySelector('[data-fold-sections]')) {
            return;
        }

        const sections = Array.prototype.slice.call(document.querySelectorAll('main section.card[id], main section.card--danger'));

        sections.forEach(function (section, index) {
            const title = section.querySelector(':scope > .card__title, :scope > .card__header .card__title');
            if (!title) {
                return;
            }
            if (!section.id) {
                section.id = 'borrar';
            }

            const body = document.createElement('div');
            body.className = 'fold__body';
            body.id = 'fold-' + section.id;

            // Todo lo que va detrás del título pasa al cuerpo plegable.
            const head = title.closest('.card__header') || title;
            while (head.nextSibling) {
                body.appendChild(head.nextSibling);
            }
            section.appendChild(body);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fold__toggle';
            btn.setAttribute('aria-controls', body.id);
            btn.innerHTML = '<span class="fold__text"><span class="fold__title"></span>' +
                (FOLD_HINTS[section.id] ? '<small></small>' : '') + '</span>' +
                '<span class="fold__chevron" aria-hidden="true">›</span>';
            btn.querySelector('.fold__title').innerHTML = title.innerHTML;
            if (FOLD_HINTS[section.id]) {
                // data-fold-hint en la sección manda sobre la pista fija
                // (p. ej. «Crear una contraseña» en cuentas de Google).
                btn.querySelector('small').textContent = section.dataset.foldHint || FOLD_HINTS[section.id];
            }
            title.textContent = '';
            title.appendChild(btn);
            section.classList.add('fold');

            function set(open) {
                section.classList.toggle('is-open', open);
                body.hidden = !open;
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            const hasMessage = !!body.querySelector('.field__error, .has-error, .alert--error, .alert--success');
            set(hasMessage || location.hash === '#' + section.id);

            btn.addEventListener('click', function () {
                set(body.hidden);
            });
            section._foldSet = set;
        });

        // Índice de fichas o enlaces con ancla: abre el apartado de destino.
        function openFromHash() {
            const id = decodeURIComponent(location.hash.slice(1));
            const target = id ? document.getElementById(id) : null;
            const section = target ? target.closest('section.fold') : null;
            if (section && section._foldSet) {
                section._foldSet(true);
                window.setTimeout(function () { target.scrollIntoView({ block: 'start' }); }, 0);
            }
        }
        window.addEventListener('hashchange', openFromHash);
        openFromHash();
    }

    /**
     * Mostrar algo al pulsar: <button data-reveal="#id"> abre y cierra el
     * elemento con data-reveal-target. Sin JavaScript el contenido se ve
     * siempre (lo oculta este script al arrancar), así nunca se pierde.
     */
    function setupReveal() {
        document.querySelectorAll('[data-reveal]').forEach(function (btn) {
            const target = document.querySelector(btn.getAttribute('data-reveal'));
            if (!target) {
                return;
            }
            // Si vuelve con errores del formulario, se queda abierto.
            const open = !!target.querySelector('.has-error, .field__error');
            target.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            btn.addEventListener('click', function () {
                const show = target.hidden;
                target.hidden = !show;
                btn.setAttribute('aria-expanded', show ? 'true' : 'false');
                if (show) {
                    const first = target.querySelector('input, select, textarea');
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    if (first) {
                        window.setTimeout(function () { first.focus({ preventScroll: true }); }, 350);
                    }
                }
            });
        });
    }

    /**
     * Selector de fecha escondido tras un icono ([data-date-picker]): el
     * campo queda invisible y tocar el calendario abre el selector del
     * sistema. Sin JavaScript se ve el campo con su botón «Ir».
     */
    function setupDatePickers() {
        document.querySelectorAll('[data-date-picker]').forEach(function (form) {
            const input = form.querySelector('input[type="date"]');
            const label = form.querySelector('label');
            if (!input || !label) {
                return;
            }
            form.classList.add('is-enhanced');
            label.addEventListener('click', function (event) {
                event.preventDefault();
                try {
                    input.showPicker();
                } catch (e) {
                    input.style.pointerEvents = 'auto';
                    input.focus();
                    input.click();
                }
            });
        });
    }

    const calmMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /**
     * Las cifras del día (anillos, calorías, macros y [data-count-up])
     * cuentan desde cero cuando aparecen en pantalla, a la vez que se
     * llenan sus anillos y barras. Solo enteros con puntos de miles y,
     * como mucho, un «%» detrás; lo demás se deja tal cual.
     */
    function setupCountUp() {
        if (calmMotion || !('IntersectionObserver' in window)) {
            return;
        }
        const selector = '[data-count-up], .ring__value, .bar-row__value strong, .day-ring__circle > span, .kpi strong';
        const format = function (n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
        const run = function (el) {
            const match = el.textContent.trim().match(/^(\d{1,3}(?:\.\d{3})*|\d+)(%?)$/);
            if (!match) {
                return;
            }
            const target = parseInt(match[1].replace(/\./g, ''), 10);
            if (!target || target > 999999) {
                return;
            }
            const suffix = match[2];
            const start = performance.now();
            const duration = 800;
            el.style.fontVariantNumeric = 'tabular-nums';
            const step = function (now) {
                const t = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - t, 3);
                el.textContent = format(Math.round(target * eased)) + suffix;
                if (t < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        };
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    observer.unobserve(entry.target);
                    run(entry.target);
                }
            });
        }, { threshold: 0.3 });
        document.querySelectorAll(selector).forEach(function (el) { observer.observe(el); });
    }

    /**
     * Un toque de vibración muy corto al pulsar los controles principales
     * (solo en los móviles que lo permiten, como Android). Hace que tocar
     * se sienta como en una app nativa.
     */
    function setupHaptics() {
        if (calmMotion || !navigator.vibrate) {
            return;
        }
        const selector = '.start-day, .hoy__cta, .foco-tick, .quick-row__item, .mainnav__link, .day-strip__day, .btn--primary';
        document.addEventListener('click', function (event) {
            if (event.target.closest && event.target.closest(selector)) {
                try { navigator.vibrate(8); } catch (e) { /* sin vibración */ }
            }
        }, { passive: true });
    }

    /**
     * Rediseño «Patio»: el teclado. Android (Chrome) ya encoge la página
     * con interactive-widget=resizes-content; iOS no, así que con
     * visualViewport se mide lo que tapa el teclado y se deja en --kb.
     * Lo que va fijo abajo (.patio-dock, el botón principal de un
     * formulario) usa bottom: calc(16px + var(--kb)) y sube con él.
     * También marca la cabecera al desplazarse (sombra fina).
     */
    function setupKeyboardAndScroll() {
        const root = document.documentElement;
        const vv = window.visualViewport;
        if (vv) {
            const update = function () {
                const covered = Math.max(0, window.innerHeight - vv.height - vv.offsetTop);
                root.style.setProperty('--kb', (covered > 80 ? covered : 0) + 'px');
                root.classList.toggle('has-keyboard', covered > 80);
            };
            vv.addEventListener('resize', update);
            vv.addEventListener('scroll', update);
            update();
        }
        const topbar = document.querySelector('.topbar');
        if (topbar) {
            const onScroll = function () { topbar.classList.toggle('is-scrolled', window.scrollY > 4); };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        setupKeyboardAndScroll();
        setupCountUp();
        setupHaptics();
        setupDatePickers();
        initAppBadge();
        initMoreSheet();
        setupConfirmations();
        preventDoubleSubmit();
        setupMacrosForm();
        setupThemeToggle();
        setupAiSettingsForm();
        setupFastingProtocolForm();
        autoHideAlerts();
        linkFieldMessages();
        focusFirstInvalid();
        setupAutoSubmit();
        setupSheets();
        setupTypingMode();
        setupReveal();
        setupFoldSections();
    });
})();

/* =====================================================================
   Vídeos de Lía (ficha del ejercicio): se reproducen solos, sin sonido y
   en bucle, mientras se ven en pantalla. Con «reducir movimiento» o
   ahorro de datos no arrancan: queda la imagen fija y el botón de play.
   Si la persona lo para, no se vuelve a poner en marcha solo.
   La explicación solo arranca al elegirla, y se para al salir de ella.
   ===================================================================== */
(function () {
    'use strict';

    function iniciar() {
        document.querySelectorAll('[data-lia-videos]').forEach(function (caja) {
            const explica = caja.querySelector('[data-lia-explica]');

            caja.addEventListener('change', function (event) {
                if (!explica || !event.target.closest('.lia-vid__sel')) {
                    return;
                }
                if (event.target.value !== 'explicacion') {
                    explica.pause();
                    return;
                }
                const intento = explica.play();
                if (intento) {
                    intento.catch(function () { /* El navegador no deja: queda el botón. */ });
                }
            });

            // Al cerrar la hoja del entreno o pasar de largo, se calla.
            if (explica && 'IntersectionObserver' in window) {
                new IntersectionObserver(function (entradas) {
                    if (!entradas[entradas.length - 1].isIntersecting && !document.fullscreenElement) {
                        explica.pause();
                    }
                }).observe(explica);
            }
        });

        const videos = document.querySelectorAll('[data-lia-video]');
        const menosMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const ahorro = !!(navigator.connection && navigator.connection.saveData);

        if (!videos.length || menosMovimiento || ahorro || !('IntersectionObserver' in window)) {
            return;
        }

        videos.forEach(function (video) {
            let visible = false;
            let paradoPorLaPersona = false;

            video.addEventListener('pause', function () {
                if (visible && !document.hidden) {
                    paradoPorLaPersona = true;
                }
            });
            video.addEventListener('play', function () {
                paradoPorLaPersona = false;
            });

            new IntersectionObserver(function (entradas) {
                visible = entradas[entradas.length - 1].isIntersecting;

                if (!visible) {
                    video.pause();
                } else if (!paradoPorLaPersona) {
                    const intento = video.play();
                    if (intento) {
                        intento.catch(function () { /* El navegador no deja: queda el botón. */ });
                    }
                }
            }, { threshold: 0.4 }).observe(video);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
}());

/* =====================================================================
   Fuerzalia - Compartir un entreno con un QR o un enlace.

   [data-wl-open] es un formulario POST normal. Aquí se envía por fetch y
   la hoja que devuelve el servidor se abre en un <dialog>: en el móvil
   sube desde abajo. Sin JavaScript, el formulario lleva a /r/{token}/qr.

   Va con fetch y no con Fuerzalia.apiFetch a propósito: sin red no hay
   enlace que enseñar, así que no tiene sentido dejarlo en la cola.
   ===================================================================== */

(function () {
    'use strict';

    let dialog = null;
    let opener = null;

    function send(form) {
        const token = document.querySelector('meta[name="csrf-token"]');

        return fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-CSRF-Token': token ? token.content : '' }
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (!response.ok || !data.ok) {
                    throw new Error(data.error || 'No se ha podido hacer. Prueba otra vez.');
                }
                return data;
            });
        }, function () {
            throw new Error('Sin conexión. Hace falta internet para compartir el entreno.');
        });
    }

    function select(field) {
        const range = document.createRange();
        range.selectNodeContents(field);
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
    }

    function copyOldWay(field) {
        select(field);
        return document.execCommand('copy') ? Promise.resolve() : Promise.reject(new Error('copy'));
    }

    // Hay navegadores (los de dentro de otras apps) que niegan el portapapeles.
    function copyText(field) {
        return navigator.clipboard && window.isSecureContext
            ? navigator.clipboard.writeText(field.href).catch(function () { return copyOldWay(field); })
            : copyOldWay(field);
    }

    function setUp(sheet) {
        const field  = sheet.querySelector('[data-wl-url]');
        const status = sheet.querySelector('[data-wl-status]');
        const share  = sheet.querySelector('[data-wl-send]');
        const copy   = sheet.querySelector('[data-wl-copy]');
        const close  = sheet.querySelector('[data-wl-close]');

        function say(text) { status.textContent = text; }

        function copyLink() {
            copyText(field).then(function () { say('Enlace copiado'); }, function () {
                select(field);
                say('No se ha podido copiar. Mantén pulsado el enlace para copiarlo.');
            });
        }

        copy.hidden = false;
        share.hidden = false;
        close.hidden = dialog === null;
        copy.addEventListener('click', copyLink);
        close.addEventListener('click', function () { dialog.close(); });

        share.addEventListener('click', function () {
            if (typeof navigator.share !== 'function') { copyLink(); return; }

            navigator.share({ title: share.getAttribute('data-title'), url: field.href }).catch(function (error) {
                // AbortError = ha cerrado el menú sin elegir: no es un fallo.
                if (!error || error.name !== 'AbortError') { copyLink(); }
            });
        });

        const name = sheet.querySelector('[data-wl-name]');
        const show = name.querySelector('input[name="show"]');
        show.addEventListener('change', function () {
            send(name).then(function () {
                say(show.checked ? 'Verá tu nombre' : 'No verá tu nombre');
            }, function (error) {
                show.checked = !show.checked;
                say(error.message);
            });
        });

        // En la página suelta (sin <dialog>) se envía normal y vuelve a Gym.
        if (dialog === null) { return; }

        sheet.querySelector('[data-wl-stop]').addEventListener('submit', function (event) {
            event.preventDefault();
            send(event.target).then(function () {
                dialog.close();
                if (window.Fuerzalia && window.Fuerzalia.toast) {
                    window.Fuerzalia.toast('Has dejado de compartir este entreno. El enlace ya no funciona.');
                }
            }, function (error) { say(error.message); });
        });
    }

    function open(html) {
        if (dialog === null) {
            dialog = document.createElement('dialog');
            dialog.className = 'wl-dialog';
            dialog.setAttribute('aria-labelledby', 'wl-title');
            dialog.addEventListener('click', function (event) { if (event.target === dialog) { dialog.close(); } });
            dialog.addEventListener('close', function () {
                dialog.textContent = '';
                if (opener) { opener.focus(); }
            });
            document.body.appendChild(dialog);
        }

        dialog.innerHTML = html;
        setUp(dialog.querySelector('[data-wl-sheet]'));
        dialog.showModal();
        dialog.scrollTop = 0;
        dialog.querySelector('#wl-title').focus();
    }

    document.querySelectorAll('[data-wl-sheet]').forEach(setUp);

    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-wl-open') || typeof HTMLDialogElement === 'undefined') {
            return;
        }

        event.preventDefault();
        opener = form.querySelector('button[type="submit"]');
        if (opener.disabled) { return; }
        opener.disabled = true;

        send(form).then(function (data) { open(data.html); }, function (error) {
            if (window.Fuerzalia && window.Fuerzalia.toast) { window.Fuerzalia.toast(error.message, { type: 'error' }); }
        }).then(function () { opener.disabled = false; });
    });
}());

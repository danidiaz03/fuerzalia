/* =====================================================================
   Fuerzalia - «Instala Fuerzalia» (tarjeta del inicio).

   Se enseña solo si tiene sentido:
     - en un móvil o tableta (pantalla táctil),
     - a partir de la segunda visita (la primera es para ver qué es),
     - si la app no está ya instalada (display-mode: standalone),
     - si no se ha pulsado «Ahora no» en los últimos 30 días.
   En Android/Chrome el botón abre el diálogo del sistema (se guarda el
   evento beforeinstallprompt); en iPhone/iPad, donde Safari no tiene ese
   diálogo, se explica cómo hacerlo a mano.
   ===================================================================== */

(function () {
    'use strict';

    const VISITS = 'fuerzalia-visitas';
    const LATER = 'fuerzalia-instalar-luego';
    const LATER_DAYS = 30;

    let promptEvent = null;

    function store(key, value) {
        try {
            if (value === undefined) { return window.localStorage.getItem(key); }
            window.localStorage.setItem(key, value);
        } catch (e) { /* sin almacenamiento: se comporta como primera visita */ }
        return null;
    }

    function installed() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    function isIos() {
        const ua = window.navigator.userAgent;
        return /iPhone|iPad|iPod/.test(ua) || (ua.includes('Macintosh') && navigator.maxTouchPoints > 1);
    }

    function isTouch() {
        return window.matchMedia('(hover: none) and (pointer: coarse)').matches;
    }

    function postponed() {
        const until = parseInt(store(LATER) || '0', 10);
        return until > Date.now();
    }

    // El navegador avisa de que se puede instalar; lo guardamos para
    // lanzarlo cuando la persona pulse el botón.
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        promptEvent = event;
        show();
    });

    window.addEventListener('appinstalled', function () {
        const card = document.querySelector('[data-install-card]');
        if (card) { card.hidden = true; }
    });

    function show() {
        const card = document.querySelector('[data-install-card]');
        if (!card || installed() || postponed() || !isTouch()) { return; }
        if (parseInt(store(VISITS) || '0', 10) < 2) { return; }

        const go = card.querySelector('[data-install-go]');
        const ios = card.querySelector('[data-install-ios]');

        if (promptEvent) {
            go.hidden = false;
            ios.hidden = true;
        } else if (isIos()) {
            go.hidden = true;
            ios.hidden = false;
        } else {
            // Ni diálogo ni iPhone: no hay nada útil que ofrecer todavía.
            return;
        }

        card.hidden = false;
    }

    document.addEventListener('DOMContentLoaded', function () {
        store(VISITS, String(parseInt(store(VISITS) || '0', 10) + 1));

        const card = document.querySelector('[data-install-card]');
        if (!card) { return; }

        card.querySelector('[data-install-later]').addEventListener('click', function () {
            store(LATER, String(Date.now() + LATER_DAYS * 86400000));
            card.hidden = true;
        });

        card.querySelector('[data-install-go]').addEventListener('click', function () {
            if (!promptEvent) { return; }
            promptEvent.prompt();
            promptEvent.userChoice.finally(function () {
                promptEvent = null;
                card.hidden = true;
            });
        });

        show();
    });
})();

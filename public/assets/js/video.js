/* Fuerzalia - Vídeos de ejercicios con carga bajo demanda.
 * La fachada (imagen + botón) se sustituye por el iframe del reproductor
 * solo cuando la persona pulsa. Sin JavaScript el botón es un enlace.
 *
 * Soltar el audio: en el iPhone un reproductor en pausa sigue siendo «lo que
 * suena» (pantalla de bloqueo, Centro de control) y le quita el audio a
 * Spotify u otra app. Por eso, cuando el vídeo se pausa o termina, o la app
 * pasa a segundo plano, quitamos el iframe y volvemos a la fachada,
 * recordando por dónde iba para seguir desde ahí. */
(function () {
    'use strict';

    var PAUSA_MS = 1500; // margen por si la pausa es solo un instante
    var vivos = [];      // { facade, iframe, html, provider, time, timer }

    function proveedor(src) {
        return src.indexOf('vimeo.com') !== -1 ? 'vimeo' : 'youtube';
    }

    function conInicio(src, provider, segundos) {
        var s = Math.floor(segundos || 0);
        if (provider === 'youtube') {
            src += '&enablejsapi=1&origin=' + encodeURIComponent(window.location.origin);
            return s > 2 ? src + '&start=' + s : src;
        }
        return s > 2 ? src + '#t=' + s + 's' : src;
    }

    function minutos(segundos) {
        var s = Math.floor(segundos);
        return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
    }

    function enviar(v, datos) {
        try {
            v.iframe.contentWindow.postMessage(JSON.stringify(datos), '*');
        } catch (e) { /* el reproductor aún no está */ }
    }

    function escuchar(v) {
        if (v.provider === 'youtube') {
            enviar(v, { event: 'listening', id: 1, channel: 'widget' });
        } else {
            ['pause', 'ended', 'timeupdate', 'play'].forEach(function (ev) {
                enviar(v, { method: 'addEventListener', value: ev });
            });
        }
    }

    function enPantallaCompleta() {
        return !!(document.fullscreenElement || document.webkitFullscreenElement);
    }

    /** Quita el reproductor y deja la fachada con «Seguir desde m:ss». */
    function soltar(v) {
        clearTimeout(v.timer);
        var i = vivos.indexOf(v);
        if (i === -1) { return; }
        vivos.splice(i, 1);
        var facade = v.facade;
        facade.innerHTML = v.html;
        facade.classList.remove('is-playing');
        if (v.time > 2) {
            facade.setAttribute('data-video-start', String(Math.floor(v.time)));
            var label = facade.querySelector('.video-facade__label');
            if (label) { label.textContent = 'Seguir desde ' + minutos(v.time); }
        }
    }

    function enPausa(v) {
        clearTimeout(v.timer);
        v.timer = setTimeout(function () {
            if (!enPantallaCompleta()) { soltar(v); }
        }, PAUSA_MS);
    }

    function cargar(facade) {
        var src = facade.getAttribute('data-video-embed');
        if (!src) { return; }
        var provider = proveedor(src);
        var inicio = parseInt(facade.getAttribute('data-video-start'), 10) || 0;
        var iframe = document.createElement('iframe');
        iframe.src = conInicio(src, provider, inicio);
        iframe.title = facade.getAttribute('data-video-title') || 'Vídeo';
        iframe.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
        iframe.setAttribute('allowfullscreen', '');
        iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        iframe.loading = 'eager';

        var v = { facade: facade, iframe: iframe, html: facade.innerHTML, provider: provider, time: inicio, timer: null };
        vivos.push(v);
        iframe.addEventListener('load', function () {
            escuchar(v);
            // YouTube a veces no contesta al primer aviso: se repite una vez.
            setTimeout(function () { escuchar(v); }, 1000);
        });

        facade.innerHTML = '';
        facade.classList.add('is-playing');
        facade.appendChild(iframe);
    }

    window.addEventListener('message', function (e) {
        var o = String(e.origin || '');
        if (!/^https:\/\/(www\.)?(youtube-nocookie\.com|youtube\.com|player\.vimeo\.com)$/.test(o)) { return; }
        var v = null;
        for (var i = 0; i < vivos.length; i++) {
            if (vivos[i].iframe.contentWindow === e.source) { v = vivos[i]; break; }
        }
        if (!v) { return; }
        var d = e.data;
        if (typeof d === 'string') {
            try { d = JSON.parse(d); } catch (err) { return; }
        }
        if (!d || typeof d !== 'object') { return; }

        if (v.provider === 'youtube') {
            var estado = null;
            if (d.event === 'onStateChange') { estado = d.info; }
            if (d.event === 'infoDelivery' && d.info) {
                if (typeof d.info.currentTime === 'number') { v.time = d.info.currentTime; }
                if (typeof d.info.playerState === 'number') { estado = d.info.playerState; }
            }
            if (estado === 1) { clearTimeout(v.timer); }   // reproduciendo
            if (estado === 2) { enPausa(v); }              // en pausa
            if (estado === 0) { v.time = 0; soltar(v); }   // terminado
        } else {
            if (d.data && typeof d.data.seconds === 'number') { v.time = d.data.seconds; }
            if (d.event === 'play') { clearTimeout(v.timer); }
            if (d.event === 'pause') { enPausa(v); }
            if (d.event === 'ended') { v.time = 0; soltar(v); }
        }
    });

    // Al salir de la app (p. ej. para abrir Spotify) se suelta todo.
    function soltarTodos() {
        vivos.slice().forEach(soltar);
    }
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') { soltarTodos(); }
    });
    window.addEventListener('pagehide', soltarTodos);

    document.addEventListener('click', function (e) {
        var play = e.target.closest('[data-video-play]');
        if (!play) { return; }
        var facade = play.closest('.video-facade');
        if (!facade) { return; }
        e.preventDefault();
        cargar(facade);
    });
})();

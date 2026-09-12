/* Fuerzalia - Vídeos de ejercicios con carga bajo demanda.
 * La fachada (imagen + botón) se sustituye por el iframe del reproductor
 * solo cuando la persona pulsa. Sin JavaScript el botón es un enlace. */
(function () {
    'use strict';

    function cargar(facade) {
        var src = facade.getAttribute('data-video-embed');
        if (!src) { return; }
        var iframe = document.createElement('iframe');
        iframe.src = src;
        iframe.title = facade.getAttribute('data-video-title') || 'Vídeo';
        iframe.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
        iframe.setAttribute('allowfullscreen', '');
        iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        iframe.loading = 'eager';
        facade.innerHTML = '';
        facade.classList.add('is-playing');
        facade.appendChild(iframe);
    }

    document.addEventListener('click', function (e) {
        var play = e.target.closest('[data-video-play]');
        if (!play) { return; }
        var facade = play.closest('.video-facade');
        if (!facade) { return; }
        e.preventDefault();
        cargar(facade);
    });
})();

/* =====================================================================
   Fuerzalia - Resumen del entreno: confeti cuando cae un récord.

   Adorno y nada más: la página se entiende igual sin JavaScript. Son
   papelitos <span> que cae cada uno con su animación CSS (ver la
   sección 18 de main.css), sin librerías ni imágenes.

   Se respeta prefers-reduced-motion: si el sistema pide menos
   movimiento, no se pinta ni un papelito.
   ===================================================================== */

(function () {
    'use strict';

    /** Cuántos papelitos. Los justos para que se note sin marear. */
    const PIECES = 36;

    /** Colores: los de la marca y los de estado, nada nuevo. */
    const COLORS = [
        'var(--color-primary)',
        'var(--color-success)',
        'var(--color-warning)',
        'var(--color-info)'
    ];

    /** ¿El sistema pide menos movimiento? */
    function reducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function launch(container) {
        for (let i = 0; i < PIECES; i++) {
            const piece = document.createElement('span');

            piece.className = 'confetti__piece';
            piece.style.left = (Math.random() * 100).toFixed(2) + '%';
            piece.style.background = COLORS[i % COLORS.length];
            // Cada papelito sale con su retraso, su duración y su giro,
            // así no caen todos como un bloque.
            piece.style.animationDelay = (Math.random() * 0.9).toFixed(2) + 's';
            piece.style.animationDuration = (2.2 + Math.random() * 1.4).toFixed(2) + 's';
            piece.style.setProperty('--confetti-drift', (Math.random() * 80 - 40).toFixed(1) + 'px');
            piece.style.setProperty('--confetti-turn', Math.round(Math.random() * 540 - 270) + 'deg');

            container.appendChild(piece);
        }

        // Cuando termina la lluvia se limpia el DOM.
        window.setTimeout(function () {
            container.textContent = '';
        }, 5000);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const card = document.querySelector('[data-summary-card]');
        const container = document.querySelector('[data-confetti]');

        // Confeti al terminar el entreno de hoy (y siempre que haya récord).
        if (!card || !container ||
            (card.getAttribute('data-has-records') !== '1' && card.getAttribute('data-celebrate') !== '1')) {
            return;
        }

        if (reducedMotion()) {
            return;
        }

        launch(container);
    });
})();

/* =====================================================================
   Fuerzalia - Ayuno intermitente: temporizador circular.

   Mejora progresiva: la vista ya pinta las horas transcurridas en el
   momento de cargar la página (calculadas en PHP). Este script solo las
   va actualizando cada minuto mientras la pestaña esté abierta, para no
   tener que recargar para ver el avance. Sin JavaScript la página sigue
   siendo útil, solo que hay que refrescar a mano.
   ===================================================================== */

(function () {
    'use strict';

    const UPDATE_MS = 30000;

    function tick(el) {
        const startedAt = parseInt(el.getAttribute('data-started-at'), 10);
        const targetHours = parseFloat(el.getAttribute('data-target-hours'));

        if (!startedAt || !Number.isFinite(targetHours) || targetHours <= 0) {
            return; // No hay ayuno en marcha: nada que animar.
        }

        const elapsedHours = Math.max(0, (Date.now() / 1000 - startedAt) / 3600);
        const percent = Math.min(100, (elapsedHours / targetHours) * 100);

        const circle = el.querySelector('[data-fasting-circle]');
        const value = el.querySelector('[data-fasting-elapsed]');

        if (circle) {
            circle.style.setProperty('--pct', percent.toFixed(1));
        }
        if (value) {
            value.textContent = elapsedHours.toLocaleString('es-ES', {
                minimumFractionDigits: 1,
                maximumFractionDigits: 1
            }) + ' h';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const el = document.querySelector('[data-fasting-timer]');
        if (!el) {
            return;
        }

        tick(el);
        window.setInterval(function () { tick(el); }, UPDATE_MS);
    });
})();

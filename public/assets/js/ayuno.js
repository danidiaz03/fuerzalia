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
            // «11:24»: horas y minutos.
            const h = Math.floor(elapsedHours);
            const m = Math.floor((elapsedHours - h) * 60);
            value.textContent = h + ':' + (m < 10 ? '0' : '') + m;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        // «Otro»: abre el campo de las horas a tu medida.
        const custom = document.querySelector('.nay-proto input[value="custom"]');
        const fold = document.querySelector('.nay-custom');
        if (custom && fold) {
            custom.addEventListener('change', function () {
                fold.hidden = false;
                fold.open = true;
                const field = fold.querySelector('input');
                if (field) { field.focus(); }
            });
        }

        const el = document.querySelector('[data-fasting-timer]');
        if (!el) {
            return;
        }

        tick(el);
        window.setInterval(function () { tick(el); }, UPDATE_MS);
    });
})();

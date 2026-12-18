/* =====================================================================
   Fuerzalia - Lista de la compra de un plan de dieta.

   Mejora progresiva sobre una lista que ya se ve, se lee y se imprime
   sin JavaScript:

   1. Las casillas se recuerdan en localStorage, por plan. Es un estado
      del dispositivo (lo que ya has echado al carro), no del usuario:
      no tiene sentido guardarlo en el servidor ni sincronizarlo.
   2. Un interruptor muestra el desglose por días de cada producto.
   3. «Copiar lista» usa el portapapeles y «Compartir» la API nativa;
      cada botón solo aparece si el navegador lo admite.

   El texto que se copia lo genera PHP (data-text): así el portapapeles
   dice exactamente lo mismo que la pantalla y el papel.
   ===================================================================== */

(function () {
    'use strict';

    const STORAGE_PREFIX = 'fuerzalia.compra.';

    /**
     * localStorage puede fallar (modo privado en Safari antiguo, cuota
     * llena, cookies bloqueadas). Nunca debe romper la página: si no se
     * puede guardar, las casillas siguen funcionando durante la visita.
     */
    function readState(key) {
        try {
            const raw = window.localStorage.getItem(key);
            const parsed = raw ? JSON.parse(raw) : null;
            return parsed && typeof parsed === 'object' ? parsed : {};
        } catch (error) {
            return {};
        }
    }

    function writeState(key, state) {
        try {
            window.localStorage.setItem(key, JSON.stringify(state));
        } catch (error) {
            /* Sin persistencia, pero la sesión actual sigue bien. */
        }
    }

    function setStatus(root, message) {
        const status = root.querySelector('[data-shopping-status]');
        if (!status) {
            return;
        }

        status.textContent = message;

        if (message) {
            window.setTimeout(function () {
                if (status.textContent === message) {
                    status.textContent = '';
                }
            }, 4000);
        }
    }

    // -----------------------------------------------------------------
    // Casillas persistentes
    // -----------------------------------------------------------------

    function initCheckboxes(root) {
        const storageKey = STORAGE_PREFIX + (root.dataset.plan || '0');
        const state = readState(storageKey);
        const boxes = root.querySelectorAll('[data-shopping-item]');
        const counter = root.querySelector('[data-shopping-count]');

        // «5 de 14 cogidos»
        function count() {
            if (!counter) {
                return;
            }
            const done = root.querySelectorAll('[data-shopping-item]:checked').length;
            counter.textContent = ' · ' + done + ' de ' + boxes.length + (done === 1 ? ' cogido' : ' cogidos');
        }

        boxes.forEach(function (box) {
            const name = box.getAttribute('data-shopping-item');
            const item = box.closest('.shopping__item');

            if (state[name]) {
                box.checked = true;
                if (item) {
                    item.classList.add('is-done');
                }
            }

            box.addEventListener('change', function () {
                if (box.checked) {
                    state[name] = 1;
                } else {
                    delete state[name];
                }

                if (item) {
                    item.classList.toggle('is-done', box.checked);
                }

                writeState(storageKey, state);
                count();
            });
        });
        count();
    }

    // -----------------------------------------------------------------
    // Desglose por días
    // -----------------------------------------------------------------

    function initDaysToggle(root) {
        const toggle = root.querySelector('[data-shopping-days]');

        if (!toggle) {
            return;
        }

        toggle.addEventListener('change', function () {
            root.querySelectorAll('[data-shopping-breakdown]').forEach(function (row) {
                row.hidden = !toggle.checked;
            });
        });
    }

    // -----------------------------------------------------------------
    // Copiar y compartir
    // -----------------------------------------------------------------

    function initCopy(root) {
        const button = root.querySelector('[data-shopping-copy]');
        const text = root.dataset.text || '';

        // Sin portapapeles seguro (http, navegador viejo) el botón no
        // aparece: mejor eso que un botón que no hace nada.
        if (!button || !text || !navigator.clipboard || !navigator.clipboard.writeText) {
            return;
        }

        button.hidden = false;

        button.addEventListener('click', function () {
            navigator.clipboard.writeText(text).then(function () {
                setStatus(root, 'Lista copiada al portapapeles.');
            }).catch(function () {
                setStatus(root, 'No se ha podido copiar. Puedes seleccionarla desde «Ver la lista en texto plano».');
            });
        });
    }

    function initShare(root) {
        const button = root.querySelector('[data-shopping-share]');
        const text = root.dataset.text || '';

        if (!button || !text || typeof navigator.share !== 'function') {
            return;
        }

        button.hidden = false;

        button.addEventListener('click', function () {
            navigator.share({
                title: root.dataset.title || 'Lista de la compra',
                text: text
            }).catch(function () {
                /* Cancelar el diálogo del sistema no es un error. */
            });
        });
    }

    // -----------------------------------------------------------------
    // Arranque
    // -----------------------------------------------------------------

    function init() {
        const root = document.querySelector('[data-shopping]');

        if (!root) {
            return;
        }

        initCheckboxes(root);
        initDaysToggle(root);
        initCopy(root);
        initShare(root);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

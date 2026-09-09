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

        const response = await fetch(baseUrl + path, {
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
            credentials: 'same-origin'
        });

        let data;
        try {
            data = await response.json();
        } catch (error) {
            throw new Error('El servidor devolvió una respuesta que no se pudo leer.');
        }

        if (!response.ok || data.ok === false) {
            throw new Error(data.error || 'Se ha producido un error.');
        }

        return data;
    }

    /**
     * Evita el doble envío de un formulario: al enviarlo, el botón se
     * desactiva y cambia de texto.
     */
    function preventDoubleSubmit() {
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const button = form.querySelector('button[type="submit"]');
                if (!button || button.disabled) {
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
                    button.dataset.originalText = button.textContent;
                    // Los formularios lentos (como generar un plan de dieta)
                    // pueden poner su propio texto con data-submit-text.
                    button.textContent = form.dataset.submitText || 'Guardando…';
                }, 0);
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
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.getAttribute('data-confirm'))) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            });
        });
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

    /** Oculta los mensajes flash de éxito pasados unos segundos. */
    function autoHideAlerts() {
        document.querySelectorAll('.alert--success').forEach(function (alert) {
            window.setTimeout(function () {
                alert.style.transition = 'opacity .4s ease';
                alert.style.opacity = '0';
                window.setTimeout(function () { alert.remove(); }, 400);
            }, 6000);
        });
    }

    // Inicialización
    document.addEventListener('DOMContentLoaded', function () {
        setupConfirmations();
        preventDoubleSubmit();
        setupMacrosForm();
        setupThemeToggle();
        setupAiSettingsForm();
        autoHideAlerts();
    });

    // Se expone para los módulos de las fases siguientes.
    window.Fuerzalia = {
        apiFetch: apiFetch,
        csrfToken: csrfToken,
        baseUrl: baseUrl
    };
})();

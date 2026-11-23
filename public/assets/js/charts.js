/* =====================================================================
   Fuerzalia - Gráficas con Chart.js (cargado por CDN).

   Los datos NUNCA se incrustan en el HTML: se piden a los endpoints
   JSON de /api/gym/stats/..., que solo devuelven datos del usuario
   con la sesión iniciada.
   ===================================================================== */

(function () {
    'use strict';

    /**
     * Colores leídos de las variables CSS del tema en el momento de dibujar,
     * así las gráficas siguen la paleta clara u oscura que esté activa.
     */
    function cssVar(name, fallback) {
        const value = window.getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return value || fallback;
    }

    const COLORS = {
        primary: cssVar('--color-primary', '#c2410c'),
        blue: cssVar('--color-protein', '#1c7ed6'),
        amber: cssVar('--color-carbs', '#f59f00'),
        purple: cssVar('--color-fat', '#ae3ec9'),
        green: cssVar('--color-success', '#087346'),
        grid: cssVar('--color-border', 'rgba(31, 41, 51, .08)'),
        text: cssVar('--color-text-muted', '#52606d')
    };

    /** Versión translúcida del color principal para los rellenos. */
    const PRIMARY_FILL = 'color-mix(in srgb, ' + COLORS.primary + ' 15%, transparent)';
    const PRIMARY_BAR = 'color-mix(in srgb, ' + COLORS.primary + ' 80%, transparent)';

    /** Instancias activas, para poder destruirlas al recargar datos. */
    const charts = {};

    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
    }

    /** Opciones comunes a todas las gráficas. */
    function baseOptions(yLabel) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { labels: { color: COLORS.text, boxWidth: 12, usePointStyle: true } },
                tooltip: {
                    callbacks: {
                        label: function (context) {
                            const value = context.parsed.y;
                            if (value === null) {
                                return context.dataset.label + ': sin datos';
                            }
                            return context.dataset.label + ': ' +
                                Number(value).toLocaleString('es-ES', { maximumFractionDigits: 1 });
                        }
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: COLORS.text, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 },
                    grid: { display: false }
                },
                y: {
                    title: { display: !!yLabel, text: yLabel || '', color: COLORS.text },
                    ticks: { color: COLORS.text },
                    grid: { color: COLORS.grid }
                }
            }
        };
    }

    /** Convierte '2026-09-09' en '09/09'. */
    function shortDate(iso) {
        const parts = String(iso).split('-');
        return parts.length === 3 ? parts[2] + '/' + parts[1] : iso;
    }

    /** Crea o reemplaza una gráfica en un canvas. */
    function draw(key, canvasId, config) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || typeof window.Chart === 'undefined') {
            return;
        }

        if (charts[key]) {
            charts[key].destroy();
        }

        charts[key] = new window.Chart(canvas, config);
    }

    /**
     * Mensaje cuando una gráfica no tiene datos.
     * El texto puede venir del servidor, así que se escapa siempre.
     */
    function showEmpty(canvasId, message) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !canvas.parentElement) {
            return;
        }

        const paragraph = document.createElement('p');
        paragraph.className = 'empty-state';
        paragraph.textContent = message == null ? '' : String(message);

        canvas.parentElement.replaceChildren(paragraph);
    }

    // -----------------------------------------------------------------
    // Progreso por ejercicio
    // -----------------------------------------------------------------
    function loadExerciseProgress() {
        const select = document.getElementById('chart-exercise');
        const range = document.getElementById('chart-range');

        if (!select || !document.getElementById('chart-progress')) {
            return;
        }

        const url = '/api/gym/stats/ejercicio?id=' + encodeURIComponent(select.value) +
            '&dias=' + encodeURIComponent(range ? range.value : 365);

        window.Fuerzalia.apiFetch(url).then(function (data) {
            if (!data.labels.length) {
                showEmpty('chart-progress', 'Sin datos para este ejercicio en el periodo elegido.');
                return;
            }

            draw('progress', 'chart-progress', {
                type: 'line',
                data: {
                    labels: data.labels.map(shortDate),
                    datasets: [
                        {
                            label: 'Fuerza estimada (kg)',
                            data: data.series.best_1rm,
                            borderColor: COLORS.primary,
                            backgroundColor: PRIMARY_FILL,
                            tension: .25,
                            spanGaps: true,
                            fill: true,
                            pointRadius: 3
                        },
                        {
                            label: 'Peso máximo (kg)',
                            data: data.series.top_weight,
                            borderColor: COLORS.blue,
                            backgroundColor: 'transparent',
                            borderDash: [5, 4],
                            tension: .25,
                            pointRadius: 2
                        }
                    ]
                },
                options: baseOptions('kg')
            });
        }).catch(function (error) {
            showEmpty('chart-progress', error.message);
        });
    }

    // -----------------------------------------------------------------
    // Volumen semanal
    // -----------------------------------------------------------------
    function loadWeeklyVolume() {
        if (!document.getElementById('chart-volume')) {
            return;
        }

        window.Fuerzalia.apiFetch('/api/gym/stats/volumen?semanas=12').then(function (data) {
            if (!data.labels.length) {
                showEmpty('chart-volume', 'Sin entrenos en las últimas semanas.');
                return;
            }

            draw('volume', 'chart-volume', {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Kilos levantados',
                        data: data.series.volume,
                        backgroundColor: PRIMARY_BAR,
                        borderRadius: 4
                    }]
                },
                options: baseOptions('kg levantados')
            });
        }).catch(function (error) {
            showEmpty('chart-volume', error.message);
        });
    }

    // -----------------------------------------------------------------
    // Reparto por grupo muscular
    // -----------------------------------------------------------------
    function loadMuscleVolume() {
        if (!document.getElementById('chart-muscle')) {
            return;
        }

        window.Fuerzalia.apiFetch('/api/gym/stats/grupos?dias=28').then(function (data) {
            if (!data.labels.length) {
                showEmpty('chart-muscle', 'Sin datos en los últimos 28 días.');
                return;
            }

            draw('muscle', 'chart-muscle', {
                type: 'doughnut',
                data: {
                    labels: data.labels,
                    datasets: [{
                        data: data.series.volume,
                        backgroundColor: [
                            COLORS.primary, COLORS.blue, COLORS.amber, COLORS.purple,
                            COLORS.green, '#7048e8', '#0ca678', '#d6336c',
                            '#5c7cfa', '#f76707', '#37b24d', '#845ef7', '#868e96'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: COLORS.text, boxWidth: 12, usePointStyle: true } }
                    }
                }
            });
        }).catch(function (error) {
            showEmpty('chart-muscle', error.message);
        });
    }

    // -----------------------------------------------------------------
    // Peso corporal
    // -----------------------------------------------------------------
    function loadBodyWeight() {
        if (!document.getElementById('chart-bodyweight')) {
            return;
        }

        window.Fuerzalia.apiFetch('/api/gym/stats/peso?dias=365').then(function (data) {
            if (!data.labels.length) {
                showEmpty('chart-bodyweight', 'Aún no hay suficientes registros.');
                return;
            }

            // Los pesajes reales van atenuados (son ruidosos día a día);
            // la tendencia (media móvil de 7 días, calculada en el
            // servidor) se destaca en línea sólida: es la que de verdad
            // dice hacia dónde vas.
            const datasets = [
                {
                    label: 'Peso (kg)',
                    data: data.series.weight,
                    borderColor: 'color-mix(in srgb, ' + COLORS.primary + ' 45%, transparent)',
                    backgroundColor: 'transparent',
                    borderDash: [3, 3],
                    borderWidth: 1.5,
                    tension: .2,
                    pointRadius: 2,
                    pointBackgroundColor: 'color-mix(in srgb, ' + COLORS.primary + ' 45%, transparent)',
                    order: 2
                },
                {
                    label: 'Tendencia (media 7 días)',
                    data: data.series.trend,
                    borderColor: COLORS.primary,
                    backgroundColor: PRIMARY_FILL,
                    borderWidth: 3,
                    tension: .35,
                    spanGaps: true,
                    fill: true,
                    pointRadius: 0,
                    order: 1
                }
            ];

            // La línea de grasa corporal solo se pinta si hay algún dato.
            let hasFat = false;
            if (data.series.fat.some(function (v) { return v !== null; })) {
                hasFat = true;
                datasets.push({
                    label: 'Grasa (%)',
                    data: data.series.fat,
                    borderColor: COLORS.purple,
                    backgroundColor: 'transparent',
                    tension: .25,
                    spanGaps: true,
                    pointRadius: 2,
                    yAxisID: 'y1'
                });
            }

            const options = baseOptions('kg');
            if (hasFat) {
                options.scales.y1 = {
                    position: 'right',
                    title: { display: true, text: '%', color: COLORS.text },
                    ticks: { color: COLORS.text },
                    grid: { drawOnChartArea: false }
                };
            }

            draw('bodyweight', 'chart-bodyweight', {
                type: 'line',
                data: { labels: data.labels.map(shortDate), datasets: datasets },
                options: options
            });
        }).catch(function (error) {
            showEmpty('chart-bodyweight', error.message);
        });
    }

    // -----------------------------------------------------------------
    // Medidas corporales (/cuerpo)
    //
    // Mismo estilo que la gráfica de peso: una línea gruesa con relleno
    // suave, porque una medida de cinta métrica se lee igual que un peso.
    // Aquí no hay media móvil: nadie se mide la cintura a diario.
    // -----------------------------------------------------------------
    function loadMeasurement() {
        const select = document.getElementById('chart-measure');
        if (!select || !document.getElementById('chart-measure-canvas')) {
            return;
        }

        const url = '/api/cuerpo/medidas?medida=' + encodeURIComponent(select.value) + '&dias=365';

        window.Fuerzalia.apiFetch(url).then(function (data) {
            if (!data.labels.length) {
                showEmpty('chart-measure-canvas', 'Aún no hay registros de esta medida.');
                return;
            }

            draw('measure', 'chart-measure-canvas', {
                type: 'line',
                data: {
                    labels: data.labels.map(shortDate),
                    datasets: [{
                        label: data.label + ' (cm)',
                        data: data.series.value,
                        borderColor: COLORS.primary,
                        backgroundColor: PRIMARY_FILL,
                        borderWidth: 3,
                        tension: .3,
                        spanGaps: true,
                        fill: true,
                        pointRadius: 3
                    }]
                },
                options: baseOptions('cm')
            });
        }).catch(function (error) {
            showEmpty('chart-measure-canvas', error.message);
        });
    }

    // -----------------------------------------------------------------
    // Arranque
    // -----------------------------------------------------------------
    function init() {
        if (!hasApi() || typeof window.Chart === 'undefined') {
            // Chart.js viene de un CDN: si no carga, la página sigue siendo usable.
            return;
        }

        loadExerciseProgress();
        loadWeeklyVolume();
        loadMuscleVolume();
        loadBodyWeight();
        loadMeasurement();

        const measure = document.getElementById('chart-measure');
        if (measure) {
            measure.addEventListener('change', loadMeasurement);
        }

        ['chart-exercise', 'chart-range'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', loadExerciseProgress);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

/* =====================================================================
   experiencia: esqueletos mientras llegan los datos de las gráficas.

   Bloque independiente y al final del archivo a propósito, para no
   entrelazarse con el resto. Marca cada .chart-wrap con la clase
   .skeleton al cargar la página y se la quita en cuanto hay una gráfica
   dibujada dentro (o en cuanto se sustituye el canvas por el mensaje de
   «sin datos»). Si algo saliera mal, un temporizador la quita
   igualmente: más vale un hueco vacío que un bloque gris eterno.
   ===================================================================== */
(function () {
    'use strict';

    const ESPERA_MAXIMA = 8000;
    const INTERVALO = 200;

    function quitar(caja) {
        if (caja) {
            caja.classList.remove('skeleton');
        }
    }

    /** ¿Ya hay una gráfica pintada en esta caja? */
    function lista(caja) {
        const canvas = caja.querySelector('canvas');

        if (!canvas) {
            // showEmpty() ha sustituido el canvas por un mensaje.
            return true;
        }

        return !!(window.Chart && typeof window.Chart.getChart === 'function'
            && window.Chart.getChart(canvas));
    }

    document.addEventListener('DOMContentLoaded', function () {
        const cajas = Array.prototype.slice.call(document.querySelectorAll('.chart-wrap'));

        if (cajas.length === 0) {
            return;
        }

        cajas.forEach(function (caja) { caja.classList.add('skeleton'); });

        const desde = Date.now();

        const reloj = window.setInterval(function () {
            cajas.forEach(function (caja) {
                if (lista(caja)) {
                    quitar(caja);
                }
            });

            if (Date.now() - desde > ESPERA_MAXIMA) {
                cajas.forEach(quitar);
                window.clearInterval(reloj);
            }
        }, INTERVALO);
    });
})();

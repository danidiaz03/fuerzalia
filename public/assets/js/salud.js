/* =====================================================================
   Fuerzalia - Gráficas de cardio y sueño (cardio-y-salud).

   Van aparte de charts.js porque son de otras páginas: así /gym/cardio y
   /salud/sueno no cargan el código de las gráficas del gimnasio ni al
   revés. Los datos se piden a los endpoints JSON, nunca se incrustan en
   el HTML (la CSP no permite scripts en línea).
   ===================================================================== */

(function () {
    'use strict';

    function cssVar(name, fallback) {
        const value = window.getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return value || fallback;
    }

    // Paleta «Patio»: el acento del usuario para lo principal, el texto
    // secundario para las referencias y el verde de «bien» para lo demás.
    const COLORS = {
        primary: cssVar('--acc', '#0284C7'),
        blue: cssVar('--acc', '#0284C7'),
        purple: cssVar('--mu', '#5A5D66'),
        green: cssVar('--ok', '#1E6A2E'),
        grid: cssVar('--ln', '#E2E2E8'),
        text: cssVar('--mu', '#5A5D66')
    };

    const charts = {};

    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
    }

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
                    beginAtZero: true,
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

    /** Una línea horizontal constante, para marcar un objetivo. */
    function constantSeries(length, value) {
        return new Array(length).fill(value);
    }

    // -----------------------------------------------------------------
    // Minutos de cardio por semana (/gym/cardio)
    // -----------------------------------------------------------------
    function loadCardio() {
        if (!document.getElementById('chart-cardio')) {
            return;
        }

        window.Fuerzalia.apiFetch('/api/gym/cardio/semanas?semanas=12').then(function (data) {
            if (!data.labels.length) {
                showEmpty('chart-cardio', 'Todavía no hay actividades anotadas.');
                return;
            }

            const options = baseOptions('minutos');

            draw('cardio', 'chart-cardio', {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Minutos',
                            data: data.series.minutes,
                            backgroundColor: 'color-mix(in srgb, ' + COLORS.primary + ' 80%, transparent)',
                            borderRadius: 4,
                            order: 2
                        },
                        {
                            label: 'Recomendación OMS (' + data.goal + ' min)',
                            data: constantSeries(data.labels.length, data.goal),
                            type: 'line',
                            borderColor: COLORS.green,
                            backgroundColor: 'transparent',
                            borderDash: [6, 4],
                            borderWidth: 2,
                            pointRadius: 0,
                            order: 1
                        }
                    ]
                },
                options: options
            });
        }).catch(function (error) {
            showEmpty('chart-cardio', error.message);
        });
    }

    // -----------------------------------------------------------------
    // Horas de sueño de los últimos 30 días (/salud/sueno)
    // -----------------------------------------------------------------
    function loadSleep() {
        if (!document.getElementById('chart-sleep')) {
            return;
        }

        window.Fuerzalia.apiFetch('/api/salud/sueno?dias=30').then(function (data) {
            if (!data.labels.length) {
                showEmpty('chart-sleep', 'Todavía no hay noches anotadas.');
                return;
            }

            const datasets = [
                {
                    label: 'Horas dormidas',
                    data: data.series.hours,
                    borderColor: COLORS.blue,
                    backgroundColor: 'color-mix(in srgb, ' + COLORS.blue + ' 15%, transparent)',
                    borderWidth: 3,
                    tension: .3,
                    spanGaps: true,
                    fill: true,
                    pointRadius: 2,
                    order: 2
                }
            ];

            if (data.average !== null && data.average !== undefined) {
                datasets.push({
                    label: 'Tu media (' + Number(data.average).toLocaleString('es-ES', { maximumFractionDigits: 1 }) + ' h)',
                    data: constantSeries(data.labels.length, data.average),
                    borderColor: COLORS.purple,
                    backgroundColor: 'transparent',
                    borderDash: [5, 4],
                    borderWidth: 2,
                    pointRadius: 0,
                    order: 1
                });
            }

            const options = baseOptions('horas');
            options.scales.y.suggestedMax = 10;

            draw('sleep', 'chart-sleep', {
                type: 'line',
                data: { labels: data.labels.map(shortDate), datasets: datasets },
                options: options
            });
        }).catch(function (error) {
            showEmpty('chart-sleep', error.message);
        });
    }

    function init() {
        if (!hasApi() || typeof window.Chart === 'undefined') {
            // Chart.js viene de un CDN: si no carga, la página sigue siendo usable.
            return;
        }

        loadCardio();
        loadSleep();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

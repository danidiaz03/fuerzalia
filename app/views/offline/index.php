<?php
/**
 * Página de respaldo sin conexión (rediseño «Patio»).
 *
 * Se sirve sin layout, igual que los errores 404 y 500: el service worker
 * la guarda tal cual en la caché y tiene que valer para cualquiera. Por
 * eso solo usa lo que el service worker precarga (main.css, patio.css,
 * las fuentes, theme.js y offline.js) y su estilo propio va aquí en línea.
 *
 * offline.js le añade al cargarse el estado real de la conexión y cuántas
 * series quedan sin enviar ([data-offline-status]); sin JavaScript se lee
 * igual de bien.
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#111214" media="(prefers-color-scheme: dark)">
    <meta name="base-url" content="<?= e(base_path_uri()) ?>">
    <title>Sin conexión · Fuerzalia</title>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio.css')) ?>">
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
    <script src="<?= e(asset('js/offline.js')) ?>" defer></script>
    <style>
        .off { margin: 0; padding: 0; min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; background: var(--bg); color: var(--tx); }
        .off__main {
            flex: 1 0 auto; width: 100%; max-width: 30rem; margin: 0 auto; box-sizing: border-box;
            padding: 5rem 20px calc(28px + env(safe-area-inset-bottom, 0px));
            display: flex; flex-direction: column; gap: 20px;
        }
        .off__top { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 12px; }
        .off__icon {
            width: 6.5rem; height: 6.5rem; border-radius: 50%;
            background: var(--warn-bg); color: var(--warn);
            display: flex; align-items: center; justify-content: center;
        }
        .off__icon svg { width: 3.25rem; height: 3.25rem; stroke-width: 1.7; }
        .off__title { margin: 8px 0 0; font-family: var(--font-display); font-weight: 800; font-size: 2rem; line-height: 1.1; letter-spacing: -.02em; }
        .off__lead { margin: 0; max-width: 20rem; font-size: 1.0625rem; line-height: 1.5; color: var(--mu); }
        .off__status {
            margin: 0; padding: 14px 16px; border-radius: 18px;
            background: var(--warn-bg); color: var(--warn);
            display: flex; align-items: flex-start; gap: 10px; font-size: 1rem; line-height: 1.45; font-weight: 600;
        }
        .off__status[hidden] { display: none; }
        .off__status svg { width: 20px; height: 20px; flex-shrink: 0; margin-top: 2px; }
        .off__card { padding: 6px 16px 6px; border-radius: var(--r-card); background: var(--sf); }
        .off__card h2 { margin: 10px 0 2px; font-family: var(--font-text); font-size: 1rem; font-weight: 700; }
        .off__card ul { margin: 0; padding: 0; list-style: none; }
        .off__card li { display: flex; align-items: flex-start; gap: 12px; min-height: 60px; padding: 10px 0; box-sizing: border-box; }
        .off__card li + li { border-top: 1px solid var(--ln); }
        .off__card li svg { width: 20px; height: 20px; flex-shrink: 0; margin-top: 2px; color: var(--acc-ink); }
        .off__card li span { display: flex; flex-direction: column; font-size: .9375rem; line-height: 1.4; }
        .off__card li strong { font-weight: 600; font-size: 1rem; }
        .off__card li small { font-size: .875rem; color: var(--mu); }
        .off__actions { margin-top: auto; display: flex; flex-direction: column; gap: 8px; }
        .off__actions .btn { width: 100%; }
        .off__actions .btn--secondary { min-height: 48px; }
        @media (min-width: 900px) { .off__main { padding-top: 7rem; } }
    </style>
</head>
<body class="off">
<main class="off__main">
    <div class="off__top">
        <span class="off__icon" aria-hidden="true"><?= icon('wifi-off') ?></span>
        <h1 class="off__title">Sin conexión</h1>
        <p class="off__lead">No pasa nada. Puedes seguir apuntando series: las enviamos en cuanto vuelva la red.</p>
    </div>

    <p class="off__status" data-offline-status role="status" hidden>
        <?= icon('clock') ?>
        <span data-offline-status-text></span>
    </p>

    <section class="off__card" aria-labelledby="off-que">
        <h2 id="off-que">Mientras tanto</h2>
        <ul>
            <li><?= icon('dumbbell') ?><span><strong>Sigue con tu entreno</strong><small>Si lo tenías abierto, las series se guardan en el móvil y se envían solas.</small></span></li>
            <li><?= icon('check') ?><span><strong>Nada se ha perdido</strong><small>Lo que ya estaba guardado sigue ahí. Ver tus datos necesita red.</small></span></li>
            <li><?= icon('wifi') ?><span><strong>Espera un momento</strong><small>En el gimnasio la cobertura va y viene; la app se pone al día sola.</small></span></li>
        </ul>
    </section>

    <div class="off__actions">
        <button type="button" class="btn btn--primary" data-offline-retry>Volver a intentarlo</button>
        <a class="btn btn--secondary" href="<?= e(url('/')) ?>">Ir al inicio</a>
    </div>
</main>
</body>
</html>

<?php
/**
 * Página de respaldo sin conexión.
 *
 * Se sirve sin layout, igual que los errores 404 y 500: el service worker
 * la guarda tal cual en la caché y tiene que valer para cualquiera.
 *
 * offline.js le añade al cargarse el estado real de la conexión y cuántas
 * series quedan sin enviar; sin JavaScript se lee igual de bien.
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#f4f5f7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0f141b" media="(prefers-color-scheme: dark)">
    <meta name="base-url" content="<?= e(base_path_uri()) ?>">
    <title>Sin conexión · Fuerzalia</title>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
    <script src="<?= e(asset('js/offline.js')) ?>" defer></script>
</head>
<body>
<header class="topbar topbar--guest">
    <span class="brand">
        <span class="brand__mark"><?= icon('dumbbell') ?></span>
        <span class="brand__text">Fuerza<span class="brand__accent">lia</span></span>
    </span>
</header>

<main class="container">
    <div class="auth-card offline-page">
        <p class="offline-page__mark" aria-hidden="true"><?= icon('wifi-off') ?></p>

        <h1 class="auth-card__title">Sin conexión</h1>
        <p class="auth-card__subtitle">
            No hemos podido cargar esta página porque ahora mismo no hay red.
            Tus datos están a salvo: nada se ha perdido.
        </p>

        <div class="alert alert--info" data-offline-status hidden>
            <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
            <span data-offline-status-text></span>
        </div>

        <h2 class="offline-page__subtitle">Qué puedes hacer mientras tanto</h2>
        <ul class="offline-page__list">
            <li>
                <strong>Seguir apuntando series.</strong> Si tenías abierto un entreno,
                las series que añadas se guardan en el móvil y se envían solas en cuanto
                vuelva la cobertura.
            </li>
            <li>
                <strong>Consultar lo que ya estaba cargado.</strong> Las páginas que
                tengas abiertas en otras pestañas siguen funcionando.
            </li>
            <li>
                <strong>Esperar un momento.</strong> En el gimnasio la cobertura suele
                ir y venir; en cuanto vuelva, la aplicación se pone al día sola.
            </li>
        </ul>

        <p class="card__note">
            Las páginas con tus datos nunca se guardan en la caché del navegador,
            así que hace falta red para verlas. Lo que sí funciona sin conexión es
            apuntar series: quedan en cola en tu propio dispositivo.
        </p>

        <button type="button" class="btn btn--primary btn--block" data-offline-retry>
            Reintentar
        </button>

        <p class="auth-card__links">
            <a href="<?= e(url('/')) ?>">Ir al inicio</a>
        </p>
    </div>
</main>
</body>
</html>

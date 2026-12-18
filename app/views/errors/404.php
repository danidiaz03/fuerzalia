<?php
/** Página no encontrada. Se sirve sin layout para no depender de nada. */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>Esta página no existe · Fuerzalia</title>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio-acceso.css')) ?>">
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
</head>
<body class="ac-error-page">
<main class="ac-error">
    <span class="ac-badge" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4a7 7 0 1 1 0 14 7 7 0 0 1 0-14zM20 20l-3.5-3.5M9 9l4 4M13 9l-4 4"/></svg>
    </span>
    <p class="ac-error__code">Error 404</p>
    <h1 class="ac-error__title">Esta página no existe</h1>
    <p class="ac-error__text">Puede que el enlace esté mal escrito o que lo que buscabas ya no esté.</p>
    <div class="ac-error__actions">
        <a class="btn btn--primary" href="<?= e(url('/')) ?>"><?= icon('home') ?> Ir al inicio</a>
        <a class="btn btn--secondary" href="<?= e(url('/')) ?>" data-history-back><?= icon('arrow-left') ?> Volver atrás</a>
    </div>
</main>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>
</body>
</html>

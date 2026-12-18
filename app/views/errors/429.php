<?php
/**
 * Demasiadas peticiones. Se sirve sin layout, igual que 404/500, para no
 * depender de nada que pueda fallar (y porque quien la ve puede que ni
 * siquiera tenga sesión).
 *
 * @var int $retryAfter segundos hasta que se puede volver a intentar
 */
$espera = max(1, (int) ($retryAfter ?? 60));
$esperaTexto = $espera >= 60 && $espera % 60 === 0
    ? plural(intdiv($espera, 60), 'minuto', 'minutos')
    : plural($espera, 'segundo', 'segundos');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>Vas muy rápido · Fuerzalia</title>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio-acceso.css')) ?>">
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
</head>
<body class="ac-error-page">
<main class="ac-error">
    <span class="ac-badge" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4a8 8 0 1 1 0 16 8 8 0 0 1 0-16zM12 8v4l3 2"/></svg>
    </span>
    <p class="ac-error__code">Demasiadas peticiones</p>
    <h1 class="ac-error__title">Vas muy rápido</h1>
    <p class="ac-error__text">
        Hemos recibido muchas acciones seguidas. Espera <?= e($esperaTexto) ?> y vuelve a intentarlo.
        No has perdido nada.
    </p>
    <div class="ac-error__actions">
        <a class="btn btn--primary" href="<?= e(url('/')) ?>" data-history-back><?= icon('undo') ?> Volver a intentarlo</a>
        <a class="btn btn--secondary" href="<?= e(url('/')) ?>"><?= icon('home') ?> Ir al inicio</a>
    </div>
</main>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>
</body>
</html>

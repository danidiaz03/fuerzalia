<?php
/**
 * Error interno. $exception solo llega con app.env = 'development'.
 *
 * @var Throwable|null $exception
 * @var string|null    $errorRef referencia corta del fallo, la misma que en /logs
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>Algo ha fallado · Fuerzalia</title>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio-acceso.css')) ?>">
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
</head>
<body class="ac-error-page">
<main class="ac-error">
    <span class="ac-badge" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4l9 16H3zM12 10v4M12 17h.01"/></svg>
    </span>
    <p class="ac-error__code">Error 500</p>
    <h1 class="ac-error__title">Algo ha fallado</h1>
    <p class="ac-error__text">
        Es cosa nuestra, no tuya. Ya ha quedado registrado. Lo que tenías guardado sigue ahí;
        si vuelve a pasar, no repitas la acción.
    </p>

    <?php if (!empty($errorRef)) : ?>
        <p class="ac-error__ref">Referencia del error: <code><?= e((string) $errorRef) ?></code></p>
    <?php endif; ?>

    <?php if (isset($exception) && $exception instanceof Throwable) : ?>
        <pre class="debug-box"><?= e($exception->getMessage()) ?>

<?= e($exception->getFile()) ?>:<?= e((string) $exception->getLine()) ?>

<?= e($exception->getTraceAsString()) ?></pre>
    <?php endif; ?>

    <div class="ac-error__actions">
        <a class="btn btn--primary" href="<?= e(url('/')) ?>" data-history-back><?= icon('undo') ?> Volver a intentarlo</a>
        <a class="btn btn--secondary" href="<?= e(url('/')) ?>"><?= icon('home') ?> Ir al inicio</a>
    </div>
</main>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>
</body>
</html>

<?php
/**
 * Error interno. $exception solo llega con app.env = 'development'.
 *
 * @var Throwable|null $exception
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Error · Fuerzalia</title>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
</head>
<body>
<main class="container">
    <div class="auth-card">
        <h1 class="auth-card__title">Vaya…</h1>
        <p class="auth-card__subtitle">
            Se ha producido un error inesperado. Ya ha quedado registrado; inténtalo de nuevo en un momento.
        </p>

        <?php if (isset($exception) && $exception instanceof Throwable) : ?>
            <pre class="debug-box"><?= e($exception->getMessage()) ?>

<?= e($exception->getFile()) ?>:<?= e((string) $exception->getLine()) ?>

<?= e($exception->getTraceAsString()) ?></pre>
        <?php endif; ?>

        <a class="btn btn--primary btn--block" href="<?= e(url('/')) ?>">Volver al inicio</a>
    </div>
</main>
</body>
</html>

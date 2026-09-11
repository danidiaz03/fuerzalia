<?php
/**
 * Demasiadas peticiones. Se sirve sin layout, igual que 404/500, para no
 * depender de nada que pueda fallar (y porque quien la ve puede que ni
 * siquiera tenga sesión).
 *
 * @var int $retryAfter segundos hasta que se puede volver a intentar
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demasiadas peticiones · Fuerzalia</title>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
</head>
<body>
<main class="container">
    <div class="auth-card">
        <h1 class="auth-card__title">429</h1>
        <p class="auth-card__subtitle">
            Demasiadas peticiones seguidas desde aquí. Espera un momento y vuelve a intentarlo.
        </p>
        <p class="card__note">
            Puedes volver a probar en <?= e((string) max(1, (int) ($retryAfter ?? 60))) ?> segundos.
        </p>
        <a class="btn btn--primary btn--block" href="<?= e(url('/')) ?>">Volver al inicio</a>
    </div>
</main>
</body>
</html>

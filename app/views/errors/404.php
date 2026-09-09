<?php
/** Página no encontrada. Se sirve sin layout para no depender de nada. */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Página no encontrada · Fuerzalia</title>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
</head>
<body>
<main class="container">
    <div class="auth-card">
        <h1 class="auth-card__title">404</h1>
        <p class="auth-card__subtitle">Esta página no existe o se ha movido.</p>
        <a class="btn btn--primary btn--block" href="<?= e(url('/')) ?>">Volver al inicio</a>
    </div>
</main>
</body>
</html>

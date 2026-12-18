<?php
/**
 * Entrar (rediseño «Patio»). Cabecera tintada con la marca, «Continuar
 * con Google», email y contraseña, y «Probar sin cuenta» al pie.
 */
?>
<div class="ac-screen">
    <header class="ac-hero">
        <span class="ac-hero__mark" aria-hidden="true"><?= icon('dumbbell') ?></span>
        <h1 class="ac-hero__name">Fuerzalia</h1>
        <p class="ac-hero__lead">Apunta tu entreno y lo que comes, y mira cómo avanzas.</p>
    </header>

    <?php require VIEWS_PATH . '/partials/google-boton.php'; ?>

    <form method="post" action="<?= e(url('/login')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" autocomplete="email" required
                   inputmode="email" enterkeyhint="next" placeholder="tu@email.com"
                   value="<?= e(old('email')) ?>"
                   class="<?= has_error('email') ? 'has-error' : '' ?>"
                   <?= has_error('email') ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
            <?php if (has_error('email')) : ?>
                <p class="field__error" id="email-error"><?= icon('alert') ?> <?= e(error_for('email')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <div class="ac-label-row">
                <label for="password">Contraseña</label>
                <a href="<?= e(url('/recuperar')) ?>">La he olvidado</a>
            </div>
            <div class="ac-pass">
                <input type="password" id="password" name="password" autocomplete="current-password" required
                       enterkeyhint="go"
                       class="<?= has_error('password') ? 'has-error' : '' ?>"
                       <?= has_error('password') ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>>
                <button type="button" class="ac-pass__eye" data-pass-toggle="password" aria-pressed="false" aria-label="Mostrar la contraseña"><?= icon('eye') ?><?= icon('eye-off') ?></button>
            </div>
            <?php if (has_error('password')) : ?>
                <p class="field__error" id="password-error"><?= icon('alert') ?> <?= e(error_for('password')) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary">Entrar</button>
    </form>

    <p class="ac-alt">¿Primera vez? <a href="<?= e(url('/registro')) ?>">Crear una cuenta</a></p>

<?php if (GuestAccountService::isEnabled()) : ?>
    <!-- Probar sin cuenta: entra con una cuenta de prueba ya llena. -->
    <div class="ac-try">
        <form method="post" action="<?= e(url('/probar')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--secondary"><?= icon('play') ?> Probar sin cuenta</button>
        </form>
        <p class="ac-note">
            Con una semana de datos de ejemplo. Se borra en
            <?= e(plural(GuestAccountService::lifetimeHours(), 'hora', 'horas')) ?> si no la guardas.
        </p>
    </div>
<?php endif; ?>

    <p class="ac-alt ac-coach">¿Eres entrenador? <a href="<?= e(url('/registro?uso=coach')) ?>">Empieza aquí</a></p>
</div>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>

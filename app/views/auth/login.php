<?php
/** Formulario de acceso. */
?>
<div class="auth-card">
    <h1 class="auth-card__title">Iniciar sesión</h1>
    <p class="auth-card__subtitle">Entra para seguir tus entrenos y tu nutrición.</p>

    <?php require VIEWS_PATH . '/partials/google-boton.php'; ?>

    <form method="post" action="<?= e(url('/login')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" autocomplete="email" required
                   value="<?= e(old('email')) ?>"
                   class="<?= has_error('email') ? 'has-error' : '' ?>">
            <?php if (has_error('email')) : ?>
                <p class="field__error"><?= e(error_for('email')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required
                   class="<?= has_error('password') ? 'has-error' : '' ?>">
            <?php if (has_error('password')) : ?>
                <p class="field__error"><?= e(error_for('password')) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary btn--block">Entrar</button>
    </form>

    <div class="auth-card__links">
        <a href="<?= e(url('/recuperar')) ?>">He olvidado mi contraseña</a>
        <a href="<?= e(url('/registro')) ?>">Crear una cuenta</a>
    </div>

<?php if (GuestAccountService::isEnabled()) : ?>
    <!-- Probar sin cuenta: entra con una cuenta de prueba ya llena. -->
    <div class="auth-card__try">
        <form method="post" action="<?= e(url('/probar')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--secondary btn--block"><?= icon('play') ?> Probar sin cuenta</button>
        </form>
        <p class="field__hint auth-card__try-hint">
            Entras con una semana de entrenos y comidas de ejemplo. Nada de email ni contraseña;
            se borra sola en <?= e(plural(GuestAccountService::lifetimeHours(), 'hora', 'horas')) ?> salvo que la guardes.
        </p>
    </div>
<?php endif; ?>
</div>

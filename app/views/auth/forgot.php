<?php
/** Solicitud de enlace de recuperación. */
?>
<div class="auth-card">
    <h1 class="auth-card__title">Recuperar contraseña</h1>
    <p class="auth-card__subtitle">Te enviamos un enlace para elegir una nueva.</p>

    <form method="post" action="<?= e(url('/recuperar')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">Email de tu cuenta</label>
            <input type="email" id="email" name="email" autocomplete="email" required
                   value="<?= e(old('email')) ?>"
                   class="<?= has_error('email') ? 'has-error' : '' ?>">
            <?php if (has_error('email')) : ?>
                <p class="field__error"><?= e(error_for('email')) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary btn--block">Enviar enlace</button>
    </form>

    <div class="auth-card__links">
        <a href="<?= e(url('/login')) ?>">Volver al acceso</a>
    </div>
</div>

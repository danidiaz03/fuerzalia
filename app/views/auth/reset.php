<?php
/**
 * Elegir contraseña nueva.
 *
 * @var string $token
 */
?>
<div class="auth-card">
    <h1 class="auth-card__title">Nueva contraseña</h1>
    <p class="auth-card__subtitle">Elige una contraseña que no uses en otros sitios.</p>

    <form method="post" action="<?= e(url('/restablecer')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <div class="field">
            <label for="password">Contraseña nueva</label>
            <input type="password" id="password" name="password" autocomplete="new-password" required
                   class="<?= has_error('password') ? 'has-error' : '' ?>">
            <p class="field__hint">Mínimo 8 caracteres, con letras y números.</p>
            <?php if (has_error('password')) : ?>
                <p class="field__error"><?= e(error_for('password')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password_confirm">Repite la contraseña</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required
                   class="<?= has_error('password_confirm') ? 'has-error' : '' ?>">
            <?php if (has_error('password_confirm')) : ?>
                <p class="field__error"><?= e(error_for('password_confirm')) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary btn--block">Guardar contraseña</button>
    </form>
</div>

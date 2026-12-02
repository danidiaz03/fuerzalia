<?php
/** Formulario de registro. */
?>
<div class="auth-card">
    <h1 class="auth-card__title">Crear cuenta</h1>
    <p class="auth-card__subtitle">Un minuto y empiezas a registrar tus entrenos.</p>

    <?php require VIEWS_PATH . '/partials/google-boton.php'; ?>

    <form method="post" action="<?= e(url('/registro')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">Nombre</label>
            <input type="text" id="name" name="name" autocomplete="name" maxlength="100" required
                   value="<?= e(old('name')) ?>"
                   class="<?= has_error('name') ? 'has-error' : '' ?>">
            <?php if (has_error('name')) : ?>
                <p class="field__error"><?= e(error_for('name')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" autocomplete="email" maxlength="190" required
                   value="<?= e(old('email')) ?>"
                   class="<?= has_error('email') ? 'has-error' : '' ?>">
            <?php if (has_error('email')) : ?>
                <p class="field__error"><?= e(error_for('email')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password">Contraseña</label>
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

        <button type="submit" class="btn btn--primary btn--block">Crear cuenta</button>
    </form>

    <div class="auth-card__links">
        <a href="<?= e(url('/login')) ?>">Ya tengo cuenta</a>
    </div>
</div>

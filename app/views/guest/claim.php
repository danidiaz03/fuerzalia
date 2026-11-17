<?php
/**
 * Probar sin cuenta: convertir la cuenta de invitado en una normal.
 *
 * @var int $hoursLeft
 */
?>
<div class="auth-card">
    <h1 class="auth-card__title">Guardar mi cuenta</h1>
    <p class="auth-card__subtitle">
        Ahora mismo es una cuenta de prueba y se borra sola en
        <?= e(plural($hoursLeft, 'hora', 'horas')) ?>. Ponle email y contraseña
        y será tuya para siempre, con todo lo que hayas registrado.
    </p>

    <form method="post" action="<?= e(url('/probar/guardar')) ?>" novalidate>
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

        <label class="switch">
            <input type="checkbox" name="keep_demo" value="1" id="keep_demo">
            <span>Conservar los datos de ejemplo</span>
        </label>
        <p class="field__hint">Si lo dejas apagado, empiezas de cero. Si lo enciendes, podrás borrarlos cuando quieras.</p>

        <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar mi cuenta</button>
    </form>
</div>

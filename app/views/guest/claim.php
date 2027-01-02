<?php
/**
 * Probar sin cuenta: guardar la cuenta de prueba como una normal.
 * El aviso de «Cuenta de prueba: se borra en…» lo pone el layout
 * (partials/invitado-aviso.php) encima de todo.
 *
 * @var int  $hoursLeft
 * @var bool $hasDemo   si hay datos de ejemplo que conservar o borrar
 */
?>
<div class="ac-screen">
    <div class="ac-head">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="ac-title">Guarda tu cuenta</h1>
        <p class="ac-sub">
            Ponle email y contraseña y será tuya, con todo lo que hayas apuntado.
            Si no, se borra sola en <?= e(plural($hoursLeft, 'hora', 'horas')) ?>.
        </p>
    </div>

    <form method="post" action="<?= e(url('/probar/guardar')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">¿Cómo te llamas?</label>
            <input type="text" id="name" name="name" autocomplete="name" maxlength="100" required
                   enterkeyhint="next" autocapitalize="words"
                   value="<?= e(old('name')) ?>"
                   class="<?= has_error('name') ? 'has-error' : '' ?>">
            <?php if (has_error('name')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('name')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" autocomplete="email" maxlength="190" required
                   inputmode="email" enterkeyhint="next" placeholder="tu@email.com"
                   value="<?= e(old('email')) ?>"
                   class="<?= has_error('email') ? 'has-error' : '' ?>">
            <?php if (has_error('email')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('email')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password">Contraseña</label>
            <div class="ac-pass">
                <input type="password" id="password" name="password" autocomplete="new-password" required
                       enterkeyhint="next" aria-describedby="password-reqs"
                       class="<?= has_error('password') ? 'has-error' : '' ?>">
                <button type="button" class="ac-pass__eye" data-pass-toggle="password" aria-pressed="false" aria-label="Mostrar la contraseña"><?= icon('eye') ?><?= icon('eye-off') ?></button>
            </div>
            <?php require VIEWS_PATH . '/partials/acceso-pass-reqs.php'; ?>
            <?php if (has_error('password')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('password')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password_confirm">Repite la contraseña</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required
                   enterkeyhint="done"
                   class="<?= has_error('password_confirm') ? 'has-error' : '' ?>">
            <?php if (has_error('password_confirm')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('password_confirm')) ?></p>
            <?php endif; ?>
        </div>

        <?php if ($hasDemo) : ?>
        <label class="switch ac-switch-row" for="keep_demo">
            <span class="ac-switch-row__text">
                <strong>Conservar los datos de ejemplo</strong>
                <small>Apagado, empiezas de cero. Encendido, los borras cuando quieras.</small>
            </span>
            <input type="checkbox" name="keep_demo" value="1" id="keep_demo">
        </label>
        <?php endif; ?>

        <button type="submit" class="btn btn--primary"><?= icon('check') ?> Guardar mi cuenta</button>
    </form>

    <a class="ac-link-btn" href="<?= e(url('/')) ?>">Seguir probando</a>
</div>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>

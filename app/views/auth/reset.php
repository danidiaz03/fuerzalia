<?php
/**
 * Crea una contraseña nueva (desde el enlace del correo).
 *
 * @var string $token
 */
?>
<div class="ac-screen">
    <div class="ac-head">
        <?= back_link('/login', 'Entrar') ?>
        <span class="ac-badge" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3"/></svg>
        </span>
        <h1 class="ac-title">Crea una contraseña nueva</h1>
        <p class="ac-sub">La anterior deja de valer. Elige una que no uses en otros sitios.</p>
    </div>

    <form method="post" action="<?= e(url('/restablecer')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <div class="field">
            <label for="password">Contraseña nueva</label>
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
            <label for="password_confirm">Repítela</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required
                   enterkeyhint="done"
                   class="<?= has_error('password_confirm') ? 'has-error' : '' ?>">
            <?php if (has_error('password_confirm')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('password_confirm')) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary">Guardar contraseña</button>
    </form>
</div>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>

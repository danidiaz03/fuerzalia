<?php
/**
 * Crear cuenta (rediseño «Patio»). Con ?uso=coach (desde «¿Eres
 * entrenador?» en Entrar) se guarda para qué la va a usar y el paso
 * «¿Para qué vas a usar Fuerzalia?» sale ya marcado.
 */
$uso = (string) old('uso', (string) input('uso', ''));
$uso = in_array($uso, ['self', 'coach', 'both'], true) ? $uso : '';
$googleQuery = $uso !== '' ? '?uso=' . $uso : '';
?>
<div class="ac-screen">
    <div class="ac-head">
        <?= back_link('/login', 'Entrar') ?>
        <h1 class="ac-title">Crea tu cuenta</h1>
        <p class="ac-sub"><?= $uso === 'coach' ? 'Gratis. En dos minutos tienes listo tu espacio de entrenador.' : 'Gratis. En dos minutos estás entrenando.' ?></p>
    </div>

    <?php require VIEWS_PATH . '/partials/google-boton.php'; ?>

    <form method="post" action="<?= e(url('/registro')) ?>" novalidate>
        <?= csrf_field() ?>
        <?php if ($uso !== '') : ?><input type="hidden" name="uso" value="<?= e($uso) ?>"><?php endif; ?>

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
                   enterkeyhint="go"
                   class="<?= has_error('password_confirm') ? 'has-error' : '' ?>">
            <?php if (has_error('password_confirm')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('password_confirm')) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary">Crear cuenta</button>
    </form>

    <p class="ac-note">
        Al crearla aceptas las <a href="<?= e(url('/condiciones')) ?>">condiciones de uso</a>
        y la <a href="<?= e(url('/privacidad')) ?>">privacidad</a>.
    </p>
    <p class="ac-alt">¿Ya tienes cuenta? <a href="<?= e(url('/login')) ?>">Entrar</a></p>
</div>
<script src="<?= e(asset('js/acceso.js')) ?>" defer></script>

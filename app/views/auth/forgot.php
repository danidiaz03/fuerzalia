<?php
/**
 * ¿Has olvidado la contraseña? Pide el enlace por correo. Tras enviarlo
 * se vuelve aquí con ?enviado=1 y se dice en la propia pantalla.
 *
 * @var bool $sent       true si se acaba de pedir el enlace
 * @var int  $ttlMinutes lo que dura el enlace
 */
$sent       = $sent ?? false;
$ttlMinutes = (int) ($ttlMinutes ?? 60);
$ttlText    = $ttlMinutes % 60 === 0
    ? plural(intdiv($ttlMinutes, 60), 'hora', 'horas')
    : plural($ttlMinutes, 'minuto', 'minutos');
?>
<div class="ac-screen">
    <div class="ac-head">
        <?= back_link('/login', 'Entrar') ?>
        <span class="ac-badge" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3"/></svg>
        </span>
        <h1 class="ac-title">¿Has olvidado la contraseña?</h1>
        <p class="ac-sub">Te mandamos un enlace a tu correo para que pongas una nueva.</p>
    </div>

    <form method="post" action="<?= e(url('/recuperar')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" autocomplete="email" required
                   inputmode="email" enterkeyhint="send" placeholder="tu@email.com"
                   value="<?= e(old('email')) ?>"
                   class="<?= has_error('email') ? 'has-error' : '' ?>">
            <?php if (has_error('email')) : ?>
                <p class="field__error"><?= icon('alert') ?> <?= e(error_for('email')) ?></p>
            <?php endif; ?>
        </div>

        <?php if ($sent) : ?>
            <p class="ac-status" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                <span>Enviado. Si ese email tiene cuenta, mira tu correo (y la carpeta de spam). El enlace dura <?= e($ttlText) ?>.</span>
            </p>
        <?php endif; ?>

        <button type="submit" class="btn btn--primary"><?= $sent ? 'Enviar otra vez' : 'Enviar el enlace' ?></button>
    </form>

    <p class="ac-alt">¿Te has acordado? <a href="<?= e(url('/login')) ?>">Entrar</a></p>
</div>

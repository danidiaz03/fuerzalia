<?php
/**
 * Confirmación (o error) de la baja del resumen semanal. Llega desde el
 * enlace del propio correo, sin sesión: aquí solo se confirma; los demás
 * avisos se eligen en Perfil › Avisos.
 *
 * @var bool $valid
 */
?>
<div class="ac-screen ac-mail">
    <?php if ($valid) : ?>
        <p class="alert alert--success" role="status">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
            <span><strong>Hecho.</strong> Ya no recibirás el resumen semanal.</span>
        </p>
    <?php else : ?>
        <p class="alert alert--error" role="alert">
            <?= icon('alert') ?>
            <span><strong>Ese enlace no vale.</strong> Puede que esté incompleto o que sea antiguo. Puedes darte de baja desde tu perfil.</span>
        </p>
    <?php endif; ?>

    <h1 class="ac-title">¿Qué emails quieres recibir?</h1>
    <p class="ac-sub">Lo eliges en tu perfil, en «Avisos». Puedes volver a activar el resumen cuando quieras.</p>

    <ul class="ac-mail__list">
        <li><?= icon('calendar') ?><span><strong>Resumen semanal</strong><small><?= $valid ? 'Desactivado' : 'Los domingos, cómo te ha ido' ?></small></span></li>
        <li><?= icon('shield') ?><span><strong>Emails de tu cuenta</strong><small>Como recuperar la contraseña. Te seguirán llegando.</small></span></li>
    </ul>

    <div class="ac-actions">
        <a class="btn btn--primary" href="<?= e(url('/perfil#avisos')) ?>"><?= icon('bell') ?> Elegir mis avisos</a>
        <a class="btn btn--secondary" href="<?= e(url('/')) ?>">Abrir Fuerzalia</a>
    </div>
</div>

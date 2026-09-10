<?php
/**
 * Confirmación (o error) de la baja del resumen semanal.
 *
 * @var bool $valid
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <h1 class="page-title">Resumen semanal</h1>
    </div>
</div>

<section class="card">
    <?php if ($valid) : ?>
        <div class="alert alert--success">
            <span class="alert__icon" aria-hidden="true"><?= icon('check') ?></span>
            <span>Hecho: ya no recibirás el resumen semanal por correo. Puedes reactivarlo cuando quieras desde tu perfil, en «Avisos».</span>
        </div>
    <?php else : ?>
        <div class="alert alert--error">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span>Ese enlace no es válido. Si quieres darte de baja del resumen semanal, hazlo desde tu perfil, en «Avisos».</span>
        </div>
    <?php endif; ?>

    <p class="card__note">
        <a href="<?= e(url('/')) ?>">Ir a Fuerzalia</a>
    </p>
</section>

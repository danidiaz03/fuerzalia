<?php
/** Enlace retirado, caducado o que nunca ha existido: se ven igual. */
?>
<div class="wl-page wl-gone">
    <span class="wl-gone__icon" aria-hidden="true"><?= icon('link') ?></span>
    <h1 class="wl-title">Este entreno ya no está compartido</h1>
    <p class="wl-text">Los enlaces duran <?= e((string) WorkoutLink::DAYS) ?> días y quien los crea puede quitarlos antes. Pídele a tu compañero que te enseñe otra vez el QR.</p>
    <a class="btn btn--primary btn--block" href="<?= e(url('/')) ?>"><?= empty($user) ? 'Ver Fuerzalia' : 'Ir a Inicio' ?></a>
</div>

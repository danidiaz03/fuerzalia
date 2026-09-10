<?php
/**
 * Parcial: acceso a la tarjeta de progreso compartible, en el dashboard.
 */
?>
<section class="card card--compact">
    <div class="card__header">
        <h2 class="card__title">Comparte tu semana</h2>
    </div>
    <p class="card__note">
        Una tarjeta con tus entrenos, tu volumen y tus calorías de esta semana, lista para descargar o compartir.
    </p>
    <a class="btn btn--secondary btn--sm" href="<?= e(url('/compartir')) ?>"><?= icon('share') ?> Compartir mi semana</a>
</section>

<?php
/**
 * Parcial: acceso a la tarjeta de progreso compartible, en el inicio.
 */
?>
<section class="card home-card">
    <div class="home-card__head">
        <span class="home-card__icon" aria-hidden="true"><?= icon('share') ?></span>
        <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/compartir')) ?>">Comparte tu semana</a></h2>
        <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </div>
    <p class="home-card__detail">
        Una imagen con tus entrenos, tu volumen y tus calorías de esta semana, lista para descargar o compartir.
    </p>
</section>

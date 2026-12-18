<?php
/**
 * experiencia: «Lo que sueles tomar a esta hora».
 *
 * La tarjeta se pinta vacía con esqueletos y la rellena inicio.js con
 * GET /api/nutricion/sugerencias. Como no hay nada que enseñar sin
 * JavaScript, en ese caso se queda un enlace al diario y ya.
 */
?>
<section class="card home-card" data-suggestions>
    <div class="home-card__head">
        <span class="home-card__icon" aria-hidden="true"><?= icon('clock') ?></span>
        <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/nutricion')) ?>">Lo que sueles tomar</a></h2>
        <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </div>

    <p class="home-card__detail" data-suggestions-meal>A esta hora del día.</p>

    <ul class="home-card__list" data-suggestions-list>
        <li class="list__item skeleton" aria-hidden="true">&nbsp;</li>
        <li class="list__item skeleton" aria-hidden="true">&nbsp;</li>
        <li class="list__item skeleton" aria-hidden="true">&nbsp;</li>
    </ul>

    <noscript>
        <p class="home-card__detail">Abre el diario para añadir una comida.</p>
    </noscript>
</section>

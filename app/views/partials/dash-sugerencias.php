<?php
/**
 * experiencia: «Lo que sueles tomar a esta hora».
 *
 * La tarjeta se pinta vacía con esqueletos y la rellena inicio.js con
 * GET /api/nutricion/sugerencias. Como no hay nada que enseñar sin
 * JavaScript, en ese caso se queda un enlace al diario y ya.
 */
?>
<section class="card card--compact" data-suggestions>
    <div class="card__header">
        <h2 class="card__title">Lo que sueles tomar</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/nutricion')) ?>">Diario</a>
    </div>

    <p class="card__note" data-suggestions-meal>A esta hora del día.</p>

    <ul class="list list--compact" data-suggestions-list>
        <li class="list__item skeleton" aria-hidden="true">&nbsp;</li>
        <li class="list__item skeleton" aria-hidden="true">&nbsp;</li>
        <li class="list__item skeleton" aria-hidden="true">&nbsp;</li>
    </ul>

    <noscript>
        <p class="card__note">Abre el <a href="<?= e(url('/nutricion')) ?>">diario</a> para añadir una comida.</p>
    </noscript>
</section>

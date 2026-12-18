<?php
/**
 * Parcial: tarjeta de retos activos, en el inicio.
 *
 * Solo se pinta si el usuario participa en algún reto en marcha. Usa
 * $user, que ya está en el scope de dashboard/index.php.
 */

$challengeSummary = ChallengeService::activeSummaryFor((int) $user['id']);
?>
<?php if ($challengeSummary['count'] > 0) : ?>
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('flag') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/retos')) ?>">Retos</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>
        <p class="home-card__value">
            <?php if ($challengeSummary['myRank'] !== null) : ?>
                <span class="home-card__num">#<?= e((string) $challengeSummary['myRank']) ?></span>
                <span class="home-card__unit">en la clasificación</span>
            <?php else : ?>
                <span class="home-card__num"><?= e((string) $challengeSummary['count']) ?></span>
                <span class="home-card__unit"><?= $challengeSummary['count'] === 1 ? 'reto activo' : 'retos activos' ?></span>
            <?php endif; ?>
        </p>
        <p class="home-card__detail">
            <?= e(plural($challengeSummary['count'], 'reto activo', 'retos activos')) ?><?php if ($challengeSummary['first'] !== null) : ?> · <?= e($challengeSummary['first']['title']) ?><?php endif; ?>
        </p>
    </section>
<?php endif; ?>

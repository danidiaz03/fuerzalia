<?php
/**
 * Parcial: tarjeta compacta de retos activos, en el dashboard.
 *
 * Solo se pinta si el usuario participa en algún reto en marcha. Usa
 * $user, que ya está en el scope de dashboard/index.php.
 */

$challengeSummary = ChallengeService::activeSummaryFor((int) $user['id']);
?>
<?php if ($challengeSummary['count'] > 0) : ?>
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title"><?= icon('trophy') ?> Retos</h2>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/retos')) ?>">Ver todos</a>
        </div>

        <div class="challenge-summary">
            <p class="card__note" style="margin:0">
                <?= e(plural($challengeSummary['count'], 'reto activo', 'retos activos')) ?>
                <?php if ($challengeSummary['first'] !== null) : ?>
                    · <?= e($challengeSummary['first']['title']) ?>
                <?php endif; ?>
            </p>
            <?php if ($challengeSummary['myRank'] !== null) : ?>
                <span class="challenge-summary__rank">#<?= e((string) $challengeSummary['myRank']) ?></span>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

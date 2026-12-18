<?php
/**
 * Parcial: logros, en el inicio.
 *
 * Usa $user, que ya está en el scope de dashboard/index.php (lo inyecta
 * Controller::render()).
 */

$achievements = AchievementService::allWithStatus((int) $user['id']);
$earned       = array_values(array_filter($achievements, static fn (array $a): bool => $a['earned']));
$pending      = array_values(array_filter($achievements, static fn (array $a): bool => !$a['earned']));
?>
<section class="card home-card">
    <div class="home-card__head">
        <span class="home-card__icon" aria-hidden="true"><?= icon('medal') ?></span>
        <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/logros')) ?>">Logros</a></h2>
        <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </div>

    <p class="home-card__value">
        <span class="home-card__num"><?= e((string) count($earned)) ?></span>
        <span class="home-card__unit">de <?= e((string) count($achievements)) ?> conseguidos</span>
    </p>

    <?php if ($earned === []) : ?>
        <p class="home-card__detail">Entrena, apunta comidas o tu peso y aquí irán apareciendo.</p>
    <?php else : ?>
        <?php
        usort($earned, static fn (array $a, array $b): int => strcmp((string) $b['earned_at'], (string) $a['earned_at']));
        $lastEarned = $earned[0];
        ?>
        <p class="home-card__detail">
            El último: <strong><?= e($lastEarned['title']) ?></strong>, <?= e(format_date(substr((string) $lastEarned['earned_at'], 0, 10))) ?>
        </p>
    <?php endif; ?>
</section>

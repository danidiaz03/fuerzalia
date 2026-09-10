<?php
/**
 * Parcial: logros, en el dashboard.
 *
 * Se incluye con un simple `require` justo después de la fila de tarjetas
 * de peso corporal y récords. Usa $user, que ya está en el scope de
 * dashboard/index.php (lo inyecta Controller::render()).
 */

$achievements = AchievementService::allWithStatus((int) $user['id']);
$earned       = array_values(array_filter($achievements, static fn (array $a): bool => $a['earned']));
$pending      = array_values(array_filter($achievements, static fn (array $a): bool => !$a['earned']));
?>
<section class="card card--compact">
    <div class="card__header">
        <h2 class="card__title">Logros</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/logros')) ?>">Ver todos</a>
    </div>

    <?php if ($earned === []) : ?>
        <p class="empty-state empty-state--sm">
            Todavía no tienes ninguno. Entrena, registra comidas o anota tu peso y aquí irán apareciendo.
        </p>
    <?php else : ?>
        <div class="achievement-row">
            <?php foreach (array_slice($earned, 0, 6) as $achievement) : ?>
                <div class="achievement-chip" title="<?= e($achievement['description']) ?>">
                    <span class="achievement-chip__icon"><?= icon($achievement['icon']) ?></span>
                    <span>
                        <strong><?= e($achievement['title']) ?></strong>
                        <small><?= e(format_date(substr((string) $achievement['earned_at'], 0, 10))) ?></small>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($pending !== []) : ?>
        <p class="card__note">Pendientes: <?= e(implode(' · ', array_map(
            static fn (array $a): string => $a['title'],
            array_slice($pending, 0, 3)
        ))) ?><?= count($pending) > 3 ? '…' : '' ?></p>
    <?php endif; ?>
</section>

<?php
/**
 * Parcial: tarjeta de la meta principal, en el dashboard.
 *
 * Si el usuario tiene una meta activa, muestra la más próxima con su
 * progreso, semáforo y, si se está desviando mucho desde hace 2 semanas,
 * un aviso con una sugerencia concreta. Si no tiene ninguna, deja de
 * todos modos un enlace a /metas y a /informes: es la única entrada
 * visible del dashboard hacia esas dos pantallas.
 *
 * Usa $user, ya en el scope de dashboard/index.php.
 */

$mainGoal = GoalService::mainGoalFor((int) $user['id']);
?>
<?php if ($mainGoal === null) : ?>
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title"><?= icon('target') ?> Metas e informes</h2>
        </div>
        <p class="card__note">Ponte una meta (peso, un récord, entrenos por semana...) y consulta el informe de cada mes.</p>
        <div class="list__actions">
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/metas')) ?>"><?= icon('target') ?> Crear una meta</a>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/informes')) ?>"><?= icon('file-text') ?> Informes mensuales</a>
        </div>
    </section>
<?php else : ?>
    <?php $goalProgress = GoalService::progressData($mainGoal); ?>
    <section class="card card--compact goal-card goal-card--<?= e($goalProgress['semaphore']) ?>">
        <div class="card__header">
            <h2 class="card__title"><?= icon('target') ?> Tu meta</h2>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/metas')) ?>">Ver todas</a>
        </div>

        <p class="goal-card__title"><?= e(GoalService::goalTitle($mainGoal)) ?></p>

        <?php if ($goalProgress['current'] !== null) : ?>
            <p class="card__note" style="margin:0 0 .5rem;">
                Ahora: <strong><?= e(format_number($goalProgress['current'], $mainGoal['kind'] === 'streak' || $mainGoal['kind'] === 'workouts_per_week' ? 1 : 1)) ?> <?= e($mainGoal['unit']) ?></strong>
                · Objetivo: <strong><?= e(format_number((float) $mainGoal['target_value'], 1)) ?> <?= e($mainGoal['unit']) ?></strong>
            </p>
        <?php endif; ?>

        <?php if ($goalProgress['percent'] !== null) : ?>
            <div class="goal-progress-bar" role="img" aria-label="Progreso: <?= e((string) round($goalProgress['percent'])) ?>%">
                <span class="goal-progress-bar__fill" style="--pct: <?= e((string) min(100, max(0, round($goalProgress['percent'], 1)))) ?>"></span>
            </div>
        <?php endif; ?>

        <?php if ($goalProgress['projection'] !== null && $mainGoal['target_date'] !== null) : ?>
            <?php $diff = GoalService::diffDays($mainGoal, $goalProgress['projection']); ?>
            <p class="card__note">
                A este ritmo llegas el <?= e(format_date($goalProgress['projection']['date'])) ?>
                <?php if ($diff !== null && $diff > 0) : ?>
                    · <?= e(plural($diff, 'día tarde', 'días tarde', 0)) ?>
                <?php elseif ($diff !== null && $diff < 0) : ?>
                    · <?= e(plural(abs($diff), 'día antes de tiempo', 'días antes de tiempo', 0)) ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <?php if ($goalProgress['deviation'] !== null) : ?>
            <div class="alert alert--warning">
                <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
                <span>
                    Te estás desviando un <?= e((string) $goalProgress['deviation']['percent']) ?>% de esta meta:
                    <?= e($goalProgress['deviation']['suggestion']) ?>
                </span>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

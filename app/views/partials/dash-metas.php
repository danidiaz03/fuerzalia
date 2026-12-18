<?php
/**
 * Parcial: tarjeta de la meta principal, en el inicio.
 *
 * Si el usuario tiene una meta activa, muestra la más próxima con su
 * progreso y, si se está desviando mucho desde hace 2 semanas, un aviso
 * con una sugerencia concreta. Si no tiene ninguna, deja de todos modos
 * un enlace a /metas y a /informes: es la única entrada visible del
 * inicio hacia esas dos pantallas.
 *
 * Usa $user, ya en el scope de dashboard/index.php.
 */

$mainGoal = GoalService::mainGoalFor((int) $user['id']);
?>
<?php if ($mainGoal === null) : ?>
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('target') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/metas')) ?>">Metas e informes</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>
        <p class="home-card__detail">Ponte una meta (peso, un récord, entrenos por semana…) y mira el informe de cada mes.</p>
        <div class="home-card__actions">
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/metas')) ?>"><?= icon('plus') ?> Crear una meta</a>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/informes')) ?>"><?= icon('file-text') ?> Informes</a>
        </div>
    </section>
<?php else : ?>
    <?php $goalProgress = GoalService::progressData($mainGoal); ?>
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('target') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/metas')) ?>">Tu meta</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>

        <?php if ($goalProgress['current'] !== null) : ?>
            <p class="home-card__value">
                <span class="home-card__num"><?= e(format_number($goalProgress['current'], 1)) ?></span>
                <span class="home-card__unit">de <?= e(format_number((float) $mainGoal['target_value'], 1)) ?> <?= e($mainGoal['unit']) ?></span>
            </p>
        <?php endif; ?>

        <?php if ($goalProgress['percent'] !== null) : ?>
            <div class="bar" role="img" aria-label="Progreso: <?= e((string) round($goalProgress['percent'])) ?> %">
                <span class="bar__fill" style="width: <?= e((string) min(100, max(0, round($goalProgress['percent'], 1)))) ?>%"></span>
            </div>
        <?php endif; ?>

        <p class="home-card__detail">
            <?= e(GoalService::goalTitle($mainGoal)) ?>
            <?php if ($goalProgress['projection'] !== null && $mainGoal['target_date'] !== null) : ?>
                <?php $diff = GoalService::diffDays($mainGoal, $goalProgress['projection']); ?>
                · a este ritmo, el <?= e(format_date($goalProgress['projection']['date'])) ?>
                <?php if ($diff !== null && $diff > 0) : ?>(<?= e(plural($diff, 'día tarde', 'días tarde', 0)) ?>)<?php elseif ($diff !== null && $diff < 0) : ?>(<?= e(plural(abs($diff), 'día antes', 'días antes', 0)) ?>)<?php endif; ?>
            <?php endif; ?>
        </p>

        <?php if ($goalProgress['deviation'] !== null) : ?>
            <p class="home-card__warn">
                <?= icon('alert') ?>
                <span>Al ritmo de estas semanas no llegas a tiempo. <?= e($goalProgress['deviation']['suggestion']) ?></span>
            </p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php
/**
 * /metas/{id} - Detalle de una meta: progreso, proyección y gráfica.
 *
 * @var array<string, mixed> $goal
 * @var array<string, mixed> $progress
 * @var string $chart SVG ya generado por GoalService::chartSvg()
 */

$diff = $goal['target_date'] !== null ? GoalService::diffDays($goal, $progress['projection']) : null;
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/metas', 'Tus metas') ?>
        <h1 class="page-title"><?= icon(GoalService::kindIcon($goal['kind'])) ?> <?= e(GoalService::goalTitle($goal)) ?></h1>
    </div>
</div>

<section class="card goal-card goal-card--<?= e($progress['semaphore']) ?>">
    <div class="stats">
        <div class="stat">
            <span class="stat__label">Ahora</span>
            <span class="stat__value"><?= $progress['current'] === null ? '—' : e(format_number($progress['current'], 1)) ?> <small><?= e($goal['unit']) ?></small></span>
        </div>
        <div class="stat">
            <span class="stat__label">Objetivo</span>
            <span class="stat__value"><?= e(format_number((float) $goal['target_value'], 1)) ?> <small><?= e($goal['unit']) ?></small></span>
        </div>
        <?php if ($goal['target_date'] !== null) : ?>
            <div class="stat">
                <span class="stat__label">Para el</span>
                <span class="stat__value" style="font-size:1.1rem"><?= e(format_date($goal['target_date'])) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($progress['percent'] !== null) : ?>
        <div class="goal-progress-bar" role="img" aria-label="Progreso: <?= e((string) round($progress['percent'])) ?>%">
            <span class="goal-progress-bar__fill" style="--pct: <?= e((string) min(100, max(0, round($progress['percent'], 1)))) ?>"></span>
        </div>
    <?php endif; ?>

    <?php if ($goal['status'] === 'active') : ?>
        <?php if ($progress['projection'] !== null) : ?>
            <p class="card__note">
                A este ritmo llegas el <strong><?= e(format_date($progress['projection']['date'])) ?></strong>
                <?php if ($diff !== null && $diff > 0) : ?>
                    · <?= e(plural($diff, 'día tarde', 'días tarde', 0)) ?>
                <?php elseif ($diff !== null && $diff < 0) : ?>
                    · <?= e(plural(abs($diff), 'día antes de tiempo', 'días antes de tiempo', 0)) ?>
                <?php elseif ($diff === 0) : ?>
                    · justo a tiempo
                <?php endif; ?>
            </p>
        <?php else : ?>
            <p class="card__note">Con los datos que hay hasta ahora no se puede proyectar una fecha (necesitas al menos dos registros, y que la tendencia no esté totalmente estancada o en sentido contrario).</p>
        <?php endif; ?>

        <?php if ($progress['deviation'] !== null) : ?>
            <div class="alert alert--warning">
                <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
                <span>
                    Llevas 2 semanas desviándote un <?= e((string) $progress['deviation']['percent']) ?>% de esta meta:
                    <?= e($progress['deviation']['suggestion']) ?>
                </span>
            </div>
        <?php endif; ?>
    <?php elseif ($goal['status'] === 'achieved') : ?>
        <div class="alert alert--success">
            <span class="alert__icon" aria-hidden="true"><?= icon('check-circle') ?></span>
            <span>Meta cumplida el <?= e(format_date($goal['achieved_at'])) ?>.</span>
        </div>
    <?php elseif ($goal['status'] === 'missed') : ?>
        <div class="alert alert--warning">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span>Esta meta no se cumplió antes de la fecha objetivo.</span>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <h2 class="card__title">Evolución</h2>
    <div class="goal-chart-wrap">
        <?= $chart ?>
    </div>
    <p class="goal-chart__legend">
        <span><span class="goal-chart__swatch goal-chart__swatch--actual"></span> Real</span>
        <span><span class="goal-chart__swatch goal-chart__swatch--target"></span> Objetivo</span>
        <span><span class="goal-chart__swatch goal-chart__swatch--projection"></span> Proyección</span>
    </p>
</section>

<?php if ($goal['kind'] === 'custom_number' && $goal['status'] === 'active') : ?>
    <section class="card">
        <h2 class="card__title">Actualizar progreso</h2>
        <form method="post" action="<?= e(url('/metas/' . $goal['id'] . '/progreso')) ?>" class="field-row">
            <?= csrf_field() ?>
            <div class="field">
                <label for="value">Valor de hoy (<?= e($goal['unit']) ?>)</label>
                <input type="number" id="value" name="value" step="0.1" required>
                <?php if (has_error('value')) : ?><p class="field__error"><?= e(error_for('value')) ?></p><?php endif; ?>
            </div>
            <button type="submit" class="btn btn--secondary"><?= icon('check') ?> Guardar</button>
        </form>
    </section>
<?php endif; ?>

<?php if ($goal['status'] === 'active') : ?>
    <form method="post" action="<?= e(url('/metas/' . $goal['id'] . '/abandonar')) ?>"
          data-confirm="¿Abandonar esta meta? No se borra, pero deja de contar para el progreso.">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--ghost btn--sm"><?= icon('x') ?> Abandonar meta</button>
    </form>
<?php endif; ?>

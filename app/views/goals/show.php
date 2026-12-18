<?php
/**
 * /metas/{id} - Detalle de una meta: cómo vas, cuándo llegas y gráfica.
 *
 * @var array<string, mixed> $goal
 * @var array<string, mixed> $progress
 * @var string $chart SVG ya generado por GoalService::chartSvg()
 */

['unit' => $unitOf, 'num' => $num, 'title' => $title, 'when' => $when, 'tip' => $tip, 'longDate' => $longDate] = require VIEWS_PATH . '/goals/_helpers.php';

$pct = $progress['percent'] === null ? null : (int) round(min(100, max(0, $progress['percent'])));
$unit = $unitOf($goal);
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/metas', 'Metas') ?>
        <h1 class="page-title"><?= e($title($goal)) ?></h1>
    </div>
</div>

<div class="cu-layout">
<div class="cu-layout__main">

<section class="cu-hero" aria-label="Cómo vas">
    <span class="cu-hero__label"><?= e(ucfirst($when($goal))) ?></span>
    <span class="cu-hero__value">
        <?= $progress['current'] === null ? 'Sin datos' : e($num((float) $progress['current'])) . ' ' . e($unit) ?>
    </span>
    <span class="cu-hero__text">de <?= e($num((float) $goal['target_value'])) ?> <?= e($unit) ?><?= $pct !== null ? ' · <strong>' . e((string) $pct) . ' %</strong> conseguido' : '' ?></span>
    <?php if ($pct !== null) : ?>
        <span class="cu-bar cu-bar--onhero" role="img" aria-label="<?= e((string) $pct) ?> % conseguido">
            <span class="cu-bar__fill" style="--cu-pct: <?= e((string) $pct) ?>%"></span>
        </span>
    <?php endif; ?>

    <?php if ($goal['status'] === 'active') : ?>
        <p class="cu-hero__text cu-hero__foot"><?= e($tip($goal, $progress)) ?></p>
    <?php elseif ($goal['status'] === 'achieved') : ?>
        <p class="cu-hero__text cu-hero__foot cu-ok"><?= icon('check') ?> Conseguida el <?= e($longDate((string) $goal['achieved_at'])) ?>.</p>
    <?php elseif ($goal['status'] === 'missed') : ?>
        <p class="cu-hero__text cu-hero__foot"><?= icon('alert') ?> No se cumplió antes de la fecha.</p>
    <?php else : ?>
        <p class="cu-hero__text cu-hero__foot">La dejaste. Ya no cuenta.</p>
    <?php endif; ?>
</section>

<?php if ($goal['status'] === 'active' && $progress['deviation'] !== null) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            Llevas dos semanas un <?= e((string) $progress['deviation']['percent']) ?> % por detrás:
            <?= e($progress['deviation']['suggestion']) ?>
        </span>
    </div>
<?php endif; ?>

<section class="card cu-chart" aria-labelledby="evolucion-meta">
    <h2 class="cu-section__title" id="evolucion-meta">Evolución</h2>
    <div class="goal-chart-wrap">
        <?= $chart ?>
    </div>
    <?php if (str_contains($chart, '<svg')) : ?>
    <p class="cu-legend">
        <span><span class="cu-legend__line" aria-hidden="true"></span>Real</span>
        <span><span class="cu-legend__dash" aria-hidden="true"></span>Objetivo</span>
        <span><span class="cu-legend__proj" aria-hidden="true"></span>A este ritmo</span>
    </p>
    <?php endif; ?>
</section>

</div>
<div class="cu-layout__side">

<?php if ($goal['kind'] === 'custom_number' && $goal['status'] === 'active') : ?>
    <section class="card cu-upload" aria-labelledby="actualizar-titulo">
        <h2 class="cu-section__title" id="actualizar-titulo">Apuntar cómo vas</h2>
        <form method="post" action="<?= e(url('/metas/' . $goal['id'] . '/progreso')) ?>" class="cu-weigh">
            <?= csrf_field() ?>
            <div class="field">
                <label for="value">Hoy (<?= e($unit !== '' ? $unit : 'valor') ?>)</label>
                <input type="text" id="value" name="value" inputmode="decimal" enterkeyhint="done" autocomplete="off" required
                       class="<?= has_error('value') ? 'has-error' : '' ?>">
                <?php if (has_error('value')) : ?><p class="field__error"><?= e(error_for('value')) ?></p><?php endif; ?>
            </div>
            <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
        </form>
    </section>
<?php endif; ?>

<dl class="cu-list cu-list--plain cu-dl">
    <div class="cu-list__row"><dt>Empezaste en</dt><dd><?= $goal['start_value'] === null ? '—' : e($num((float) $goal['start_value'])) . ' ' . e($unit) ?></dd></div>
    <div class="cu-list__row"><dt>Desde el</dt><dd><?= e($longDate((string) $goal['start_date'])) ?></dd></div>
    <div class="cu-list__row"><dt>Objetivo</dt><dd><?= e($num((float) $goal['target_value'])) ?> <?= e($unit) ?></dd></div>
    <?php if (!empty($goal['target_date'])) : ?>
        <div class="cu-list__row"><dt>Fecha</dt><dd><?= e($longDate((string) $goal['target_date'])) ?></dd></div>
    <?php endif; ?>
</dl>

<?php if ($goal['status'] === 'active') : ?>
    <form method="post" action="<?= e(url('/metas/' . $goal['id'] . '/abandonar')) ?>"
          data-confirm="¿Dejar esta meta? No se borra, pero deja de contar.">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--ghost btn--block btn--danger-text"><?= icon('x') ?> Dejar esta meta</button>
    </form>
<?php endif; ?>

</div>
</div>

<?php
/**
 * /metas - Metas activas con cómo vas, y las ya terminadas plegadas.
 * Crear una meta está en /metas/nueva.
 *
 * @var array<int, array{goal: array<string, mixed>, progress: array<string, mixed>}> $active
 * @var array<int, array<string, mixed>> $finished
 */

['unit' => $unitOf, 'num' => $num, 'title' => $title, 'when' => $when, 'tip' => $tip, 'longDate' => $longDate] = require VIEWS_PATH . '/goals/_helpers.php';

$achieved = array_values(array_filter($finished, static fn (array $g): bool => $g['status'] === 'achieved'));
?>
<div class="page-head">
    <div class="page-head__main cu-head">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Metas</h1>
        <a class="btn btn--primary btn--sm cu-head__action" href="<?= e(url('/metas/nueva')) ?>"><?= icon('plus') ?> Nueva</a>
    </div>
</div>

<div class="cu-narrow cu-goals">
<?php if ($active === []) : ?>
    <section class="cu-hero">
        <span class="cu-hero__icon" aria-hidden="true"><?= icon('target') ?></span>
        <h2 class="cu-hero__title cu-hero__title--big">Ponte una meta</h2>
        <p class="cu-hero__text">Un número y una fecha: «pesar 75 kg en marzo», «100 kg en sentadilla» o «3 entrenos cada semana». Te decimos cómo vas y si llegas a tiempo.</p>
        <a class="btn btn--primary btn--block cu-hero__btn" href="<?= e(url('/metas/nueva')) ?>"><?= icon('plus') ?> Crear una meta</a>
    </section>
<?php else : ?>
    <ul class="cu-goal-list">
        <?php foreach ($active as $row) :
            $goal = $row['goal'];
            $progress = $row['progress'];
            $pct = $progress['percent'] === null ? null : (int) round(min(100, max(0, $progress['percent'])));
            $unit = $unitOf($goal);
        ?>
            <li>
                <section class="cu-goal" aria-labelledby="meta-<?= e((string) $goal['id']) ?>">
                    <div class="cu-goal__head">
                        <span class="cu-goal__icon" aria-hidden="true"><?= icon(GoalService::kindIcon((string) $goal['kind'])) ?></span>
                        <span class="cu-goal__name">
                            <a class="cu-goal__title" id="meta-<?= e((string) $goal['id']) ?>" href="<?= e(url('/metas/' . $goal['id'])) ?>"><?= e($title($goal)) ?></a>
                            <span class="cu-goal__when"><?= e($when($goal)) ?></span>
                        </span>
                        <a class="icon-btn cu-goal__more" href="<?= e(url('/metas/' . $goal['id'])) ?>" aria-label="Ver la meta «<?= e($title($goal)) ?>»" tabindex="-1">
                            <?= icon('chevron-right') ?>
                        </a>
                    </div>

                    <?php if ($progress['current'] !== null) : ?>
                        <div class="cu-goal__numbers">
                            <span class="cu-goal__now"><?= e($num((float) $progress['current'])) ?> <?= e($unit) ?></span>
                            <span class="cu-goal__of">de <?= e($num((float) $goal['target_value'])) ?> <?= e($unit) ?></span>
                            <?php if ($pct !== null) : ?><span class="cu-goal__pct"><?= e((string) $pct) ?> %</span><?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($pct !== null) : ?>
                        <span class="cu-bar" role="img" aria-label="<?= e((string) $pct) ?> % conseguido">
                            <span class="cu-bar__fill" style="--cu-pct: <?= e((string) $pct) ?>%"></span>
                        </span>
                    <?php endif; ?>

                    <p class="cu-goal__tip"><?= e($tip($goal, $progress)) ?></p>

                    <?php if ($progress['deviation'] !== null) : ?>
                        <div class="alert alert--warning">
                            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
                            <span>Al ritmo de estas semanas no llegas a tiempo. <?= e($progress['deviation']['suggestion']) ?></span>
                        </div>
                    <?php endif; ?>
                </section>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if ($finished !== []) : ?>
    <details class="cu-history cu-done">
        <summary>
            <span class="cu-done__label">
                <?= icon('check') ?>
                <?= $achieved === []
                    ? e(plural(count($finished), 'meta terminada', 'metas terminadas'))
                    : e(plural(count($achieved), 'meta conseguida', 'metas conseguidas')) ?>
            </span>
            <?= icon('chevron-down') ?>
        </summary>
        <ul class="cu-list cu-list--plain">
            <?php foreach ($finished as $goal) : ?>
                <li class="cu-list__row">
                    <span class="cu-list__main">
                        <a class="cu-list__title cu-list__link" href="<?= e(url('/metas/' . $goal['id'])) ?>"><?= e($title($goal)) ?></a>
                        <span class="cu-list__sub">
                            <?php if ($goal['status'] === 'achieved') : ?>
                                Conseguida el <?= e($longDate((string) ($goal['achieved_at'] ?? $goal['target_date']))) ?>
                            <?php elseif ($goal['status'] === 'missed') : ?>
                                No se cumplió a tiempo
                            <?php else : ?>
                                La dejaste
                            <?php endif; ?>
                        </span>
                    </span>
                    <span class="cu-list__delta<?= $goal['status'] === 'achieved' ? ' is-good' : '' ?>">
                        <?= $goal['status'] === 'achieved' ? icon('check') : icon('x') ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </details>
<?php endif; ?>
</div>

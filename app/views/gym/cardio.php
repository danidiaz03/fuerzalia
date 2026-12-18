<?php
/**
 * Cardio (rediseño «Patio»): el anillo de minutos de la semana frente a
 * los 150 recomendados, «Apuntar una sesión» en una hoja, los minutos por
 * semana (barras con la meta en discontinua) y tus sesiones.
 *
 * @var array<int, array<string, mixed>> $activities
 * @var array{sessions:int, minutes:int, km:float, kcal:int} $week
 * @var array{sessions:int, minutes:int, km:float, kcal:int} $month
 * @var int   $weekMinutes
 * @var array<int, array{kind:string, minutes:int, sessions:int}> $byKind
 * @var float|null $weightKg
 * @var array<int, array{week_start:string, minutes:int, sessions:int}> $weeks
 */

require_once __DIR__ . '/_helpers.php';

$meta    = Activity::WHO_WEEKLY_MINUTES;
$percent = min(100, $meta > 0 ? round(($weekMinutes / $meta) * 100, 1) : 0.0);
$done    = $weekMinutes >= $meta;
$weeks   = $weeks ?? [];

// Anillo: circunferencia de r = 34.
$ringLen = 2 * M_PI * 34;

// Barras de minutos por semana con la meta en discontinua.
$maxMin = max($meta, ...array_map(static fn (array $w): int => (int) $w['minutes'], $weeks ?: [['minutes' => 0]]));
$chartH = 120;
$goalY  = round($chartH - ($meta / $maxMin) * ($chartH - 16), 1);

$abrirHoja = has_error('duration_min') || has_error('kind') || has_error('activity_date') || has_error('distance_km') || has_error('kcal') || has_error('avg_hr');
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gym') ?>
        <h1 class="page-title">Cardio</h1>
    </div>
</div>

<div class="gy-page gy-narrow gy-cardio">
    <section class="gy-hero gy-cardio__week" aria-label="Esta semana">
        <div class="gy-ring" role="img" aria-label="<?= e($weekMinutes . ' de ' . $meta . ' minutos esta semana') ?>">
            <svg viewBox="0 0 80 80" aria-hidden="true">
                <circle cx="40" cy="40" r="34" class="gy-ring__track"></circle>
                <circle cx="40" cy="40" r="34" class="gy-ring__fill<?= $done ? ' is-done' : '' ?>"
                        stroke-dasharray="<?= e((string) round($ringLen, 2)) ?>"
                        stroke-dashoffset="<?= e((string) round($ringLen * (1 - $percent / 100), 2)) ?>"></circle>
            </svg>
            <span class="gy-ring__v"><?= $done ? icon('check') : e((string) $weekMinutes) ?></span>
        </div>
        <p class="gy-cardio__text">
            <strong><?= e($weekMinutes . ' de ' . $meta . ' minutos') ?></strong>
            <span>esta semana. Lo recomendado son <?= e((string) $meta) ?> a la semana de actividad moderada: andar deprisa cuenta.</span>
        </p>
    </section>

    <details class="sheet gy-sheet gy-cardio__add"<?= $abrirHoja ? ' open' : '' ?>>
        <summary class="sheet__trigger btn btn--primary btn--block"><?= icon('plus') ?> Apuntar una sesión</summary>
        <div class="sheet__panel" role="dialog" aria-labelledby="gy-cardio-title">
            <div class="sheet__head">
                <h2 class="sheet__title" id="gy-cardio-title">Apuntar cardio</h2>
                <button type="button" class="gy-icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
            </div>

            <form method="post" action="<?= e(url('/gym/cardio')) ?>" class="gy-sheet__body" novalidate>
                <?= csrf_field() ?>

                <fieldset class="gy-pick gy-pick--grid">
                    <legend>Actividad</legend>
                    <?php foreach (MetCalculator::KINDS as $key => $info) : ?>
                        <label>
                            <input type="radio" name="kind" value="<?= e($key) ?>" <?= old('kind', 'run') === $key ? 'checked' : '' ?>>
                            <span><?= e($info['label']) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <?php if (has_error('kind')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('kind')) ?></p><?php endif; ?>
                </fieldset>

                <div class="gy-two">
                    <div class="field">
                        <label for="duration_min">Duración</label>
                        <span class="gy-unit">
                            <input type="number" id="duration_min" name="duration_min" min="1" max="1440" step="1"
                                   inputmode="numeric" enterkeyhint="next" required value="<?= e(old('duration_min')) ?>"
                                   class="<?= has_error('duration_min') ? 'has-error' : '' ?>">
                            <span>min</span>
                        </span>
                        <?php if (has_error('duration_min')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('duration_min')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="distance_km">Distancia (opcional)</label>
                        <span class="gy-unit">
                            <input type="number" id="distance_km" name="distance_km" min="0.01" max="500" step="0.01"
                                   inputmode="decimal" enterkeyhint="done" value="<?= e(old('distance_km')) ?>"
                                   class="<?= has_error('distance_km') ? 'has-error' : '' ?>">
                            <span>km</span>
                        </span>
                        <?php if (has_error('distance_km')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('distance_km')) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="field">
                    <label for="activity_date">Día</label>
                    <input type="date" id="activity_date" name="activity_date" max="<?= e(today()) ?>"
                           value="<?= e(old('activity_date', today())) ?>" class="<?= has_error('activity_date') ? 'has-error' : '' ?>">
                    <?php if (has_error('activity_date')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('activity_date')) ?></p><?php endif; ?>
                </div>

                <details class="gy-sub"<?= has_error('kcal') || has_error('avg_hr') ? ' open' : '' ?>>
                    <summary class="gy-act">
                        <span class="gy-act__icon"><?= icon('heart') ?></span>
                        <span class="gy-act__text"><span class="gy-act__t">Pulso, calorías y nota</span><span class="gy-act__s">Si tu reloj te los da</span></span>
                        <?= icon('chevron-down', 'gy-sub__chev') ?>
                    </summary>
                    <div class="gy-sub__body">
                        <div class="gy-two">
                            <div class="field">
                                <label for="avg_hr">Pulso medio</label>
                                <span class="gy-unit">
                                    <input type="number" id="avg_hr" name="avg_hr" min="30" max="240" step="1" inputmode="numeric"
                                           value="<?= e(old('avg_hr')) ?>" class="<?= has_error('avg_hr') ? 'has-error' : '' ?>">
                                    <span>ppm</span>
                                </span>
                                <?php if (has_error('avg_hr')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('avg_hr')) ?></p><?php endif; ?>
                            </div>
                            <div class="field">
                                <label for="kcal">Calorías</label>
                                <span class="gy-unit">
                                    <input type="number" id="kcal" name="kcal" min="1" max="10000" step="1" inputmode="numeric"
                                           value="<?= e(old('kcal')) ?>" class="<?= has_error('kcal') ? 'has-error' : '' ?>">
                                    <span>kcal</span>
                                </span>
                                <?php if (has_error('kcal')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('kcal')) ?></p><?php endif; ?>
                            </div>
                        </div>
                        <div class="field">
                            <label for="notes">Nota</label>
                            <input type="text" id="notes" name="notes" maxlength="255" enterkeyhint="done" value="<?= e(old('notes')) ?>">
                        </div>
                    </div>
                </details>

                <p class="gy-note">
                    Si no pones calorías, se calculan con tu peso
                    (<?= $weightKg === null ? '70 kg mientras no lo anotes' : e(format_number($weightKg, 1)) . ' kg' ?>),
                    la actividad y el ritmo.
                </p>
                <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
            </form>
        </div>
    </details>

    <?php if ($activities === []) : ?>
        <p class="gy-empty">Todavía no has apuntado ninguna sesión. Vale con el último paseo.</p>
    <?php else : ?>
        <section class="gy-sec" aria-labelledby="gy-cardio-list">
            <h2 class="gy-sec__title" id="gy-cardio-list">Tus sesiones</h2>
            <div class="gy-list">
                <?php foreach ($activities as $i => $activity) : ?>
                    <?php
                    $seconds = (int) $activity['duration_sec'];
                    $meters  = $activity['distance_m'] === null ? null : (int) $activity['distance_m'];
                    $pace    = MetCalculator::paceLabel($seconds, $meters);
                    $bits    = [gy_when((string) $activity['activity_date']), (int) round($seconds / 60) . ' min'];
                    if ($meters !== null) {
                        $bits[] = format_number($meters / 1000, 1) . ' km';
                    }
                    if ($pace !== null) {
                        $bits[] = $pace;
                    }
                    if ($activity['kcal'] !== null) {
                        $bits[] = format_number((float) $activity['kcal'], 0) . ' kcal';
                    }
                    ?>
                    <div class="gy-row">
                        <span class="gy-ico"><?= icon(MetCalculator::iconName((string) $activity['kind'])) ?></span>
                        <span class="gy-row__main">
                            <span class="gy-row__t">
                                <?= e(MetCalculator::label((string) $activity['kind'])) ?>
                                <?php if ((string) $activity['source'] !== 'manual') : ?><span class="gy-flag"><?= icon('smartphone') ?> del móvil</span><?php endif; ?>
                            </span>
                            <span class="gy-row__s"><?= e(implode(' · ', $bits)) ?></span>
                        </span>
                        <form method="post" action="<?= e(url('/gym/cardio/' . $activity['id'] . '/borrar')) ?>"
                              data-confirm="¿Borrar esta sesión de <?= e(mb_strtolower(MetCalculator::label((string) $activity['kind']))) ?>?">
                            <?= csrf_field() ?>
                            <button type="submit" class="gy-icon-btn gy-icon-btn--plain" aria-label="Borrar la sesión de <?= e(format_date((string) $activity['activity_date'])) ?>"><?= icon('trash') ?></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (array_sum(array_map(static fn (array $w): int => (int) $w['minutes'], $weeks)) > 0) : ?>
        <section class="gy-card" aria-labelledby="gy-cardio-weeks">
            <h2 class="gy-card__title" id="gy-cardio-weeks">Minutos por semana</h2>
            <?php
            $n  = count($weeks);
            $bw = 40;
            $gap = (326 - $bw * $n) / max(1, $n - 1);
            $label = implode(', ', array_map(static fn (array $w): string => $w['minutes'] . ' min', $weeks));
            ?>
            <svg class="gy-svg" viewBox="0 0 326 <?= e((string) ($chartH + 20)) ?>" role="img"
                 aria-label="<?= e('Minutos de cardio de las últimas ' . $n . ' semanas, la última es esta: ' . $label . '. La meta son ' . $meta . '.') ?>">
                <?php foreach ($weeks as $i => $w) : ?>
                    <?php
                    $m = (int) $w['minutes'];
                    $h = $m > 0 ? max(4, round($m / $maxMin * ($chartH - 16))) : 2;
                    $x = round($i * ($bw + $gap), 1);
                    $now = $i === $n - 1;
                    ?>
                    <rect class="gy-svg__bar<?= $now ? ' is-now' : '' ?>" x="<?= e((string) $x) ?>" y="<?= e((string) ($chartH - $h)) ?>" width="<?= e((string) $bw) ?>" height="<?= e((string) $h) ?>" rx="8"></rect>
                    <?php if ($m > 0) : ?>
                        <text class="gy-svg__val" x="<?= e((string) ($x + $bw / 2)) ?>" y="<?= e((string) max(10, $chartH - $h - 5)) ?>" text-anchor="middle"><?= e((string) $m) ?></text>
                    <?php endif; ?>
                    <text x="<?= e((string) ($x + $bw / 2)) ?>" y="<?= e((string) ($chartH + 16)) ?>" text-anchor="middle"><?= e($now ? 'esta' : format_date($w['week_start'], 'd/m')) ?></text>
                <?php endforeach; ?>
                <line class="gy-svg__goal" x1="0" x2="326" y1="<?= e((string) $goalY) ?>" y2="<?= e((string) $goalY) ?>"></line>
            </svg>
            <p class="gy-legend">
                <span><i class="is-acc"></i>Esta semana</span>
                <span><i class="is-goal"></i>Meta: <?= e((string) $meta) ?> min</span>
            </p>
        </section>
    <?php endif; ?>

    <?php if ($byKind !== []) : ?>
        <section class="gy-card" aria-labelledby="gy-cardio-kinds">
            <h2 class="gy-card__title" id="gy-cardio-kinds">En qué se te van los minutos</h2>
            <p class="gy-note">Últimas 4 semanas · <?= e(format_number($month['km'], 1)) ?> km y unas <?= e(format_number((float) $month['kcal'], 0)) ?> kcal en 30 días.</p>
            <?php $kindMax = max(1, ...array_map(static fn (array $r): int => (int) $r['minutes'], $byKind)); ?>
            <ul class="gy-bars">
                <?php foreach ($byKind as $row) : ?>
                    <li>
                        <span class="gy-bars__n"><?= e(MetCalculator::label($row['kind'])) ?></span>
                        <span class="gy-bars__track" aria-hidden="true"><span class="gy-bars__fill" style="width: <?= e((string) max(3, (int) round($row['minutes'] / $kindMax * 100))) ?>%"></span></span>
                        <span class="gy-bars__v"><?= e((string) $row['minutes']) ?> min</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <nav class="gy-links" aria-label="Relacionado">
        <a class="gy-link-row" href="<?= e(url('/salud/sueno')) ?>"><?= icon('moon') ?> <span>Sueño</span> <?= icon('chevron-right') ?></a>
        <a class="gy-link-row" href="<?= e(url('/perfil/conexiones')) ?>"><?= icon('smartphone') ?> <span>Traer el cardio del móvil (Salud)</span> <?= icon('chevron-right') ?></a>
    </nav>
</div>

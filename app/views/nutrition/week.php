<?php
/**
 * Tu semana de comida (rediseño «Patio»): de lunes a domingo, con flechas
 * para ir a semanas anteriores. Gráfica de barras de las calorías de cada
 * día con la línea del objetivo, medias, macros y el detalle por día.
 *
 * @var string $from     lunes de la semana
 * @var string $to       domingo, o hoy si la semana está en curso
 * @var string $monday
 * @var int    $offset   0 = esta semana, -1 = la anterior…
 * @var array<int, array<string, mixed>> $rows
 * @var array<string, int> $targets
 * @var array<string, int> $water ml por día
 * @var int    $waterGoal
 */

$months   = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
             'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$weekdays = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$sunday   = date('Y-m-d', strtotime($monday . ' +6 days'));
$monTs    = (int) strtotime($monday);
$sunTs    = (int) strtotime($sunday);
$range    = date('n', $monTs) === date('n', $sunTs)
    ? date('j', $monTs) . ' – ' . date('j', $sunTs) . ' de ' . $months[(int) date('n', $sunTs)]
    : date('j', $monTs) . ' de ' . $months[(int) date('n', $monTs)] . ' – ' . date('j', $sunTs) . ' de ' . $months[(int) date('n', $sunTs)];

$byDate = [];
foreach ($rows as $row) {
    $byDate[(string) $row['entry_date']] = $row;
}

$target   = (float) $targets['kcal'];
$days     = [];
$maxKcal  = $target;
for ($i = 0; $i < 7; $i++) {
    $day  = date('Y-m-d', strtotime($monday . ' +' . $i . ' days'));
    $kcal = isset($byDate[$day]) ? (float) $byDate[$day]['kcal'] : null;
    $days[] = ['date' => $day, 'kcal' => $kcal, 'future' => $day > today(), 'today' => $day === today()];
    $maxKcal = max($maxKcal, (float) $kcal);
}
$maxKcal = $maxKcal > 0 ? $maxKcal * 1.12 : 1;

// Medias de los días apuntados.
$logged     = array_values(array_filter($days, static fn (array $d): bool => $d['kcal'] !== null && $d['kcal'] > 0));
$loggedN    = count($logged);
$elapsed    = count(array_filter($days, static fn (array $d): bool => !$d['future']));
$avgKcal    = $loggedN > 0 ? array_sum(array_column($logged, 'kcal')) / $loggedN : 0;
$avgProtein = $loggedN > 0 ? array_sum(array_map(static fn (array $d): float => (float) $byDate[$d['date']]['protein_g'], $logged)) / $loggedN : 0;
$avgCarbs   = $loggedN > 0 ? array_sum(array_map(static fn (array $d): float => (float) $byDate[$d['date']]['carbs_g'], $logged)) / $loggedN : 0;
$avgFat     = $loggedN > 0 ? array_sum(array_map(static fn (array $d): float => (float) $byDate[$d['date']]['fat_g'], $logged)) / $loggedN : 0;
$proteinOk  = $targets['protein'] > 0
    ? count(array_filter($logged, static fn (array $d): bool => (float) $byDate[$d['date']]['protein_g'] >= $targets['protein']))
    : 0;
$waterDays  = array_filter($water, static fn (int $ml): bool => $ml > 0);
$avgWater   = $waterDays !== [] ? array_sum($waterDays) / count($waterDays) : 0;

// Gráfica: 7 barras en 326 × 210.
$chartH = 150;
$base   = 178;
$bar    = static fn (float $v): int => (int) max(4, round($v / $maxKcal * $chartH));
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Comida') ?>
        <h1 class="page-title">Tu semana</h1>
    </div>
</div>

<div class="nw">
    <nav class="nw-nav" aria-label="Cambiar de semana">
        <a class="nd-sq nd-sq--sf" href="<?= e(url('/nutricion/semana') . '?semana=' . ($offset - 1)) ?>" aria-label="Semana anterior"><?= icon('chevron-left') ?></a>
        <p class="nw-nav__range"><?= e($range) ?></p>
        <?php if ($offset < 0) : ?>
            <a class="nd-sq nd-sq--sf" href="<?= e(url('/nutricion/semana') . ($offset + 1 < 0 ? '?semana=' . ($offset + 1) : '')) ?>" aria-label="Semana siguiente"><?= icon('chevron-right') ?></a>
        <?php else : ?>
            <span class="nd-sq nd-sq--sf is-disabled" aria-hidden="true"><?= icon('chevron-right') ?></span>
        <?php endif; ?>
    </nav>

    <div class="nw-grid">
        <section class="nw-card nw-chart" aria-labelledby="nw-chart-title">
            <h2 class="nd-h2" id="nw-chart-title">Calorías por día</h2>
            <svg class="nw-chart__svg" viewBox="0 0 326 206" role="img"
                 aria-label="<?= e(implode('; ', array_map(static fn (array $d): string => $weekdays[(int) date('w', (int) strtotime($d['date']))] . ': ' . ($d['kcal'] === null ? ($d['future'] ? 'aún no ha llegado' : 'sin comidas') : format_number($d['kcal'], 0) . ' kcal'), $days))) ?>">
                <?php foreach ($days as $i => $d) : ?>
                    <?php
                    $cx = 23 + $i * 46.7;
                    if ($d['kcal'] !== null && $d['kcal'] > 0) {
                        $h = $bar($d['kcal']);
                        $cls = $d['today'] ? 'nw-bar is-today' : 'nw-bar';
                    } elseif ($d['future'] && $target > 0) {
                        $h = $bar($target);
                        $cls = 'nw-bar is-future';
                    } else {
                        $h = 4;
                        $cls = 'nw-bar is-empty';
                    }
                    ?>
                    <rect class="<?= e($cls) ?>" x="<?= e(number_value($cx - 15, 1)) ?>" y="<?= e((string) ($base - $h)) ?>" width="30" height="<?= e((string) $h) ?>" rx="8"/>
                    <?php if ($d['kcal'] !== null && $d['kcal'] > 0) : ?>
                        <text class="nw-chart__v" x="<?= e(number_value($cx, 1)) ?>" y="<?= e((string) ($base - $h - 6)) ?>" text-anchor="middle"><?= e(format_number($d['kcal'], 0)) ?></text>
                    <?php endif; ?>
                    <text class="nw-chart__l" x="<?= e(number_value($cx, 1)) ?>" y="198" text-anchor="middle"><?= e(['L', 'M', 'X', 'J', 'V', 'S', 'D'][$i]) ?></text>
                <?php endforeach; ?>
                <?php if ($target > 0) : ?>
                    <line class="nw-chart__goal" x1="0" x2="326" y1="<?= e((string) ($base - $bar($target))) ?>" y2="<?= e((string) ($base - $bar($target))) ?>"/>
                <?php endif; ?>
            </svg>
            <?php if ($target > 0) : ?>
                <p class="nw-chart__legend"><span class="nw-chart__dash" aria-hidden="true"></span>Tu objetivo: <?= e(format_number($target, 0)) ?> kcal</p>
            <?php endif; ?>
        </section>

        <section class="nw-avgs" aria-label="Medias de la semana">
            <div class="nw-avg">
                <span class="nw-avg__l">Media de calorías</span>
                <span class="nw-avg__v"><?= $loggedN > 0 ? e(format_number($avgKcal, 0)) : '—' ?></span>
                <span class="nw-avg__s"><?= $loggedN > 0 && $target > 0 ? 'el ' . e(format_number($avgKcal / $target * 100, 0)) . ' % de tu objetivo' : 'kcal al día' ?></span>
            </div>
            <div class="nw-avg">
                <span class="nw-avg__l">Media de proteína</span>
                <span class="nw-avg__v"><?= $loggedN > 0 ? e(format_number($avgProtein, 0)) . ' g' : '—' ?></span>
                <span class="nw-avg__s"><?= $targets['protein'] > 0 ? 'objetivo ' . e((string) $targets['protein']) . ' g' : 'al día' ?></span>
            </div>
            <div class="nw-avg">
                <span class="nw-avg__l">Días apuntados</span>
                <span class="nw-avg__v"><?= e((string) $loggedN) ?> de <?= e((string) $elapsed) ?></span>
                <span class="nw-avg__s"><?= $offset === 0 ? 'hasta hoy' : 'de la semana' ?></span>
            </div>
            <div class="nw-avg">
                <span class="nw-avg__l">Agua de media</span>
                <span class="nw-avg__v"><?= $avgWater > 0 ? e(format_number($avgWater / 1000, 1)) . ' L' : '—' ?></span>
                <span class="nw-avg__s">objetivo <?= e(format_number($waterGoal / 1000, 1)) ?> L</span>
            </div>
        </section>

        <?php if ($loggedN > 0 && $targets['protein'] > 0) : ?>
            <p class="nd-tip nd-tip--plain nw-tip">
                <?= $proteinOk === $loggedN ? icon('check') : icon('info') ?>
                <span>
                    <?php if ($proteinOk === $loggedN) : ?>
                        Llegas a la proteína todos los días que has apuntado. Así se cuida el músculo.
                    <?php else : ?>
                        Llegas a la proteína <?= e(plural($proteinOk, 'día', 'días')) ?> de <?= e((string) $loggedN) ?>.
                        Un yogur, huevos o algo de carne o pescado en la cena te acercan.
                    <?php endif; ?>
                </span>
            </p>
        <?php endif; ?>

        <?php if ($loggedN > 0) : ?>
            <section class="nw-card" aria-labelledby="nw-macros">
                <h2 class="nd-h2" id="nw-macros">Media diaria frente a tu objetivo</h2>
                <?php
                $barTotals = ['kcal' => $avgKcal, 'protein_g' => $avgProtein, 'carbs_g' => $avgCarbs, 'fat_g' => $avgFat];
                $barTargets = $targets;
                $macroBarsHideLeft = true;
                require VIEWS_PATH . '/partials/macro-bars.php';
                ?>
                <p class="field__hint">Sobre <?= e(plural($loggedN, 'día apuntado', 'días apuntados')) ?>.</p>
            </section>

            <section class="nw-card" aria-labelledby="nw-days">
                <h2 class="nd-h2" id="nw-days">Día a día</h2>
                <ul class="nd-list">
                    <?php foreach ($days as $d) : ?>
                        <?php if ($d['future']) { continue; } ?>
                        <?php
                        $dKcal = (float) $d['kcal'];
                        $diff  = $target > 0 && $dKcal > 0 ? $dKcal - $target : null;
                        $dRow  = $byDate[$d['date']] ?? null;
                        ?>
                        <li class="nd-list__row">
                            <a class="nd-list__main" href="<?= e(url('/nutricion') . '?fecha=' . $d['date']) ?>">
                                <span class="nd-list__t"><?= e(ucfirst($weekdays[(int) date('w', (int) strtotime($d['date']))]) . ' ' . date('j', (int) strtotime($d['date']))) ?></span>
                                <span class="nd-list__s">
                                    <?php if ($dRow === null) : ?>
                                        Sin comidas apuntadas
                                    <?php else : ?>
                                        <?= e(format_number((float) $dRow['protein_g'], 0)) ?> g de proteína
                                    <?php endif; ?>
                                </span>
                            </a>
                            <span class="nw-day__kcal">
                                <strong><?= $dKcal > 0 ? e(format_number($dKcal, 0)) : '—' ?></strong>
                                <?php if ($diff !== null) : ?>
                                    <small><?= $diff > 0 ? '+' : '−' ?><?= e(format_number(abs($diff), 0)) ?></small>
                                <?php endif; ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php else : ?>
            <section class="nw-card nw-empty">
                <p>No apuntaste nada esta semana.</p>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion')) ?>"><?= icon('utensils') ?> Ir al diario</a>
            </section>
        <?php endif; ?>

        <?php if (($budget ?? null) !== null) : ?>
            <section class="nw-card" aria-labelledby="nw-budget">
                <h2 class="nd-h2" id="nw-budget">Presupuesto de la semana</h2>
                <div class="nw-avgs nw-avgs--in">
                    <div class="nw-avg"><span class="nw-avg__l">De lunes a domingo</span><span class="nw-avg__v"><?= e(format_number((float) $budget['budget'], 0)) ?></span><span class="nw-avg__s">kcal</span></div>
                    <div class="nw-avg"><span class="nw-avg__l">Llevas</span><span class="nw-avg__v"><?= e(format_number((float) $budget['consumed'], 0)) ?></span><span class="nw-avg__s">kcal</span></div>
                    <div class="nw-avg"><span class="nw-avg__l">Te quedan</span><span class="nw-avg__v"><?= e(format_number((float) $budget['remaining'], 0)) ?></span><span class="nw-avg__s">kcal</span></div>
                    <div class="nw-avg"><span class="nw-avg__l">Hoy te tocan</span><span class="nw-avg__v"><?= e(format_number((float) $budget['day_target'], 0)) ?></span><span class="nw-avg__s">kcal</span></div>
                </div>
                <p class="field__hint">
                    <?= e($budget['sentence']) ?>.
                    Quedan <?= e(plural((int) $budget['days_left'], 'día', 'días')) ?> de semana.
                    <a href="<?= e(url('/perfil')) ?>#objetivo-semanal">Cambiar esta opción</a>
                </p>
            </section>
        <?php endif; ?>

        <?php if (($stimulants ?? []) !== []) : ?>
            <section class="nw-card" aria-labelledby="nw-stim">
                <h2 class="nd-h2" id="nw-stim">Cafeína y alcohol</h2>
                <ul class="nd-list">
                    <?php foreach ($stimulants as $day => $row) : ?>
                        <li class="nd-list__row">
                            <span class="nd-list__main">
                                <span class="nd-list__t"><?= e(ucfirst($weekdays[(int) date('w', (int) strtotime((string) $day))]) . ' ' . date('j', (int) strtotime((string) $day))) ?></span>
                                <span class="nd-list__s">
                                    <?= e(format_number((float) $row['caffeine_mg'], 0)) ?> mg de cafeína
                                    · <?= e(format_number((float) $row['alcohol_g'], 0)) ?> g de alcohol
                                </span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="field__hint">
                    Referencia de la EFSA (2015): hasta 400 mg de cafeína al día no plantean problemas de
                    seguridad en una persona adulta sana. El alcohol ya suma sus calorías en el diario.
                    No es consejo médico.
                </p>
            </section>
        <?php endif; ?>
    </div>
</div>

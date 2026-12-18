<?php
/**
 * /informes - El informe de un mes en la app: cifras comparadas con el
 * mes anterior, lo mejor del mes y descargar o compartir el PDF. La
 * versión para imprimir sigue en /informes/{aaaa-mm}.
 *
 * @var array<int, string>        $months   'aaaa-mm', más reciente primero
 * @var string                    $month    el que se ve ('' si no hay datos)
 * @var array<string, mixed>|null $report
 * @var array<string, mixed>|null $previous el del mes anterior
 * @var array<int, array<string, mixed>> $coaches
 */

$index = array_search($month, $months, true);
$older = ($index !== false && isset($months[$index + 1])) ? $months[$index + 1] : null;
$newer = ($index !== false && $index > 0) ? $months[$index - 1] : null;

$duration = static function (int $minutes): string {
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    if ($h === 0) {
        return $m . ' min';
    }

    return $h . ' h' . ($m > 0 ? ' ' . $m . ' min' : '');
};
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Informes</h1>
    </div>
</div>

<div class="cu-narrow cu-report">
<?php if ($report === null) : ?>
    <p class="cu-empty">
        Todavía no hay datos para un informe. Apunta algún entreno, comida o peso y vuelve a final de mes.
    </p>
<?php else :
    $s = $report['summary'];
    $p = $previous['summary'];
    $prevName = explode(' de ', ReportService::monthLabel(date('Y-m', strtotime($month . '-01 -1 month'))))[0];

    /** Diferencia con el mes anterior: [texto, ¿es buena noticia?] */
    $diff = static function (float $now, float $before, string $kind) use ($prevName, $duration): ?array {
        if ($before <= 0 && $now <= 0) {
            return null;
        }
        $delta = $now - $before;
        if (abs($delta) < 0.5) {
            return ['igual que en ' . $prevName, false];
        }
        $sign = $delta > 0 ? '+' : '−';
        $text = match ($kind) {
            'count'   => $sign . format_number(abs($delta), 0) . ' que en ' . $prevName,
            'minutes' => $sign . $duration((int) round(abs($delta))),
            'percent' => $before > 0 ? $sign . format_number(abs($delta) / $before * 100, 0) . ' %' : 'nuevo',
            default   => $sign . format_number(abs($delta), 0),
        };

        return [$text, $delta > 0];
    };

    $stats = [
        ['value' => (string) $s['sessions'], 'label' => $s['sessions'] === 1 ? 'entreno' : 'entrenos', 'diff' => $diff((float) $s['sessions'], (float) $p['sessions'], 'count')],
        ['value' => $duration((int) $s['minutes']), 'label' => 'entrenando', 'diff' => $diff((float) $s['minutes'], (float) $p['minutes'], 'minutes')],
        ['value' => format_number($s['volume'], 0) . ' kg', 'label' => 'levantados', 'diff' => $diff((float) $s['volume'], (float) $p['volume'], 'percent')],
        ['value' => (string) count($report['records']), 'label' => count($report['records']) === 1 ? 'récord' : 'récords', 'diff' => $diff((float) count($report['records']), (float) count($previous['records']), 'count')],
    ];
    if ($report['nutrition']['days_logged'] > 0) {
        $stats[] = ['value' => format_number($report['nutrition']['avg_kcal'], 0) . ' kcal', 'label' => 'de media al día', 'diff' => null];
        $stats[] = ['value' => format_number($report['nutrition']['avg_protein'], 0) . ' g', 'label' => 'de proteína al día', 'diff' => null];
    }

    // Lo mejor del mes, en frases cortas.
    $best = [];
    if ($s['adherence'] !== null) {
        $best[] = $s['adherence'] >= 90
            ? 'Cumpliste tu rutina casi entera (' . $s['adherence'] . ' %).'
            : 'Hiciste el ' . $s['adherence'] . ' % de lo que marcaba tu rutina.';
    }
    if ($report['records'] !== []) {
        $names = array_values(array_unique(array_map(static fn (array $r): string => (string) $r['exercise_name'], $report['records'])));
        $best[] = 'Récords en ' . (count($names) > 2 ? implode(', ', array_slice($names, 0, 2)) . ' y ' . (count($names) - 2) . ' más' : implode(' y ', $names)) . '.';
    }
    if ($report['weight']['first'] !== null && $report['weight']['change'] !== null && abs($report['weight']['change']) >= 0.1) {
        $best[] = 'Tu peso pasó de ' . format_number($report['weight']['first'], 1) . ' a ' . format_number($report['weight']['last'], 1) . ' kg.';
    }
    if ($report['achievements'] !== []) {
        $best[] = 'Conseguiste ' . plural(count($report['achievements']), 'logro nuevo', 'logros nuevos') . '.';
    }
    if ($report['nutrition']['days_logged'] > 0) {
        $best[] = 'Apuntaste lo que comías ' . $report['nutrition']['days_logged'] . ' de ' . $report['nutrition']['total_days'] . ' días.';
    }
    $chevLeft = icon('chevron-left');
    $chevRight = icon('chevron-right');
?>
    <nav class="cu-month" aria-label="Elegir mes">
        <?php if ($older !== null) : ?>
            <a class="cu-month__btn" href="<?= e(url('/informes?mes=' . $older)) ?>" aria-label="Mes anterior: <?= e(ReportService::monthLabel($older)) ?>"><?= $chevLeft ?></a>
        <?php else : ?>
            <span class="cu-month__btn is-off" aria-hidden="true"><?= $chevLeft ?></span>
        <?php endif; ?>
        <h2 class="cu-month__name"><?= e(ucfirst(str_replace(' de ', ' ', ReportService::monthLabel($month)))) ?></h2>
        <?php if ($newer !== null) : ?>
            <a class="cu-month__btn" href="<?= e(url('/informes?mes=' . $newer)) ?>" aria-label="Mes siguiente: <?= e(ReportService::monthLabel($newer)) ?>"><?= $chevRight ?></a>
        <?php else : ?>
            <span class="cu-month__btn is-off" aria-hidden="true"><?= $chevRight ?></span>
        <?php endif; ?>
    </nav>

    <ul class="cu-stats">
        <?php foreach ($stats as $stat) : ?>
            <li class="cu-stat">
                <span class="cu-stat__value"><?= e($stat['value']) ?></span>
                <span class="cu-stat__label"><?= e($stat['label']) ?></span>
                <?php if ($stat['diff'] !== null) : ?>
                    <span class="cu-stat__diff<?= $stat['diff'][1] ? ' is-good' : '' ?>">
                        <?php if ($stat['diff'][1]) : ?><svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 19V5M6 11l6-6 6 6"/></svg><?php endif; ?>
                        <?= e($stat['diff'][0]) ?>
                    </span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <section class="cu-hero cu-hero--soft" aria-labelledby="mejor-mes">
        <h2 class="cu-hero__title" id="mejor-mes">Lo mejor del mes</h2>
        <p class="cu-hero__text">
            <?= $best === [] ? 'Un mes tranquilo: con algún entreno o comida apuntados, aquí verás tus avances.' : e(implode(' ', $best)) ?>
        </p>
    </section>

    <div class="cu-report__actions">
        <a class="btn btn--primary" href="<?= e(url('/informes/' . $month . '/pdf')) ?>" data-report-pdf
           download="fuerzalia-informe-<?= e($month) ?>.pdf"><?= icon('download') ?> Descargar PDF</a>
        <button type="button" class="btn btn--secondary" data-report-share hidden><?= icon('share') ?> Compartir</button>
        <a class="btn btn--secondary" href="<?= e(url('/informes/' . $month)) ?>" data-report-print><?= icon('file-text') ?> Ver para imprimir</a>
    </div>

    <?php if ($coaches !== []) : ?>
        <form method="post" action="<?= e(url('/informes/' . $month . '/entrenador')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--ghost btn--block"><?= icon('share') ?> Enviar a mi entrenador</button>
        </form>
    <?php endif; ?>

    <script src="<?= e(asset('js/informe.js')) ?>" defer></script>
<?php endif; ?>
</div>

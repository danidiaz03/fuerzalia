<?php
/**
 * Peso corporal: la cifra de hoy con su tendencia, la gráfica (1 mes,
 * 3 meses o 1 año, dibujada aquí en SVG con los colores del tema) y las
 * últimas pesadas. «Apuntar peso» abre una hoja inferior en el móvil.
 *
 * @var array<int, array<string, mixed>> $entries  últimas 60, más reciente primero
 * @var array<int, array<string, mixed>> $series   último año, de más antigua a más reciente
 * @var array<int, float|null>           $trend    media de 7 días, alineada con $series
 * @var array<string, mixed>|null        $latest
 * @var float|null $change7
 * @var float|null $change30
 * @var float|null $change90
 * @var float|null $bmi
 * @var float|null $trendChange7
 * @var float|null $trendChange30
 * @var string     $goal
 * @var string|null $savedOn  fecha de la pesada recién guardada
 * @var array<string, mixed>|null $cycle fase del ciclo, o null si no está activado
 */

$today = today();

/** «Hoy», «Ayer», «Lunes 15» (esta semana) o «3 nov» / «3 nov 2025». */
$dayLabel = static function (string $date) use ($today): string {
    $days = (int) round((strtotime($today) - strtotime($date)) / 86400);
    $weekdays = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $months = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $ts = strtotime($date);

    if ($days === 0) {
        return 'Hoy';
    }
    if ($days === 1) {
        return 'Ayer';
    }
    if ($days > 1 && $days < 7) {
        return $weekdays[(int) date('w', $ts)] . ' ' . date('j', $ts);
    }

    return date('j', $ts) . ' ' . $months[(int) date('n', $ts)]
        . (date('Y', $ts) !== date('Y', strtotime($today)) ? ' ' . date('Y', $ts) : '');
};

/** Variación con signo: «+0,4 kg», «−1,2 kg» (signo menos de verdad). */
$signed = static function (float $value, int $decimals = 1): string {
    $text = format_number(abs($value), $decimals);
    if (round($value, $decimals) > 0) {
        return '+' . $text;
    }
    if (round($value, $decimals) < 0) {
        return '−' . $text;
    }

    return $text;
};

/*
 * Frase de la tendencia según el objetivo: en déficit, que la media baje
 * es buena señal; en superávit, que suba poco a poco.
 */
$trendDelta = $trendChange30 ?? $change30 ?? $trendChange7 ?? $change7;
$trendSpan  = ($trendChange30 ?? $change30) !== null ? 30 : 7;
$trendText  = null;
if ($trendDelta !== null) {
    $up = $trendDelta > 0.1;
    $down = $trendDelta < -0.1;
    $trendText = match (true) {
        $goal === 'lose_fat' && $down    => 'vas bajando, que es lo que buscas.',
        $goal === 'lose_fat' && $up      => 'sube un poco: revisa las calorías de esta semana.',
        $goal === 'gain_muscle' && $up && $trendDelta > ($trendSpan === 30 ? 2 : 0.6) => 'sube deprisa: puede ser más grasa que músculo.',
        $goal === 'gain_muscle' && $up   => 'a buen ritmo para ganar músculo.',
        $goal === 'gain_muscle' && $down => 'baja: para ganar músculo te falta comer algo más.',
        !$up && !$down                    => 'estable.',
        default                           => $goal === 'maintain' ? 'se mueve un poco más de lo que buscas para mantenerte.' : '',
    };
}

/* Gráfica: cada pesada es un punto y la tendencia, la línea del acento. */
$plot = require VIEWS_PATH . '/body/_plot.php';
$chart = static function (int $days) use ($series, $trend, $today, $plot): ?array {
    $from = date('Y-m-d', strtotime($today . ' -' . $days . ' days'));
    $points = [];
    foreach ($series as $i => $row) {
        if ((string) $row['measured_on'] >= $from) {
            $points[] = ['date' => (string) $row['measured_on'], 'value' => (float) $row['weight_kg'], 'trend' => $trend[$i] ?? null];
        }
    }
    if (count($points) < 2) {
        return null;
    }
    $values = array_column($points, 'value');

    return ['html' => $plot($points, $from, $today, sprintf(
        '%d pesadas, entre %s y %s kg',
        count($points),
        format_number(min($values), 1),
        format_number(max($values), 1)
    ))];
};

$periods = [30 => '1 mes', 90 => '3 meses', 365 => '1 año'];
$charts = [];
foreach (array_keys($periods) as $days) {
    $charts[$days] = $chart($days);
}
// Se abre por defecto el periodo más corto que ya tenga dos pesadas.
$defaultPeriod = 30;
foreach ($charts as $days => $data) {
    if ($data !== null) {
        $defaultPeriod = $days;
        break;
    }
}
$hasChart = array_filter($charts) !== [];

$latestKg = $latest === null ? null : (float) $latest['weight_kg'];
$openSheet = has_error('weight_kg') || has_error('measured_on') || has_error('body_fat_pct');
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Peso</h1>
    </div>
</div>

<div class="cu-layout">
<div class="cu-layout__main">

<!-- Hoy -->
<section class="cu-hero" aria-labelledby="peso-hoy">
    <span class="cu-hero__label" id="peso-hoy">
        <?= $latest === null ? 'Todavía sin pesadas' : e($dayLabel((string) $latest['measured_on'])) ?>
    </span>
    <span class="cu-hero__value">
        <?php if ($latestKg === null) : ?>
            — kg
        <?php else : ?>
            <span data-count-up><?= e(format_number($latestKg, 1)) ?></span> kg
        <?php endif; ?>
    </span>
    <?php if ($trendText !== null && $trendDelta !== null) : ?>
        <span class="cu-hero__text">
            Tendencia: <strong><?= e($signed($trendDelta)) ?> kg en <?= e((string) $trendSpan) ?> días</strong>, <?= e($trendText) ?>
        </span>
    <?php elseif ($latest === null) : ?>
        <span class="cu-hero__text">Apunta tu peso por la mañana, a la misma hora: con eso calculamos tus calorías.</span>
    <?php else : ?>
        <span class="cu-hero__text">Con unas cuantas pesadas más verás hacia dónde vas.</span>
    <?php endif; ?>

    <details class="sheet cu-sheet" <?= $openSheet ? 'open' : '' ?>>
        <summary class="sheet__trigger btn btn--primary btn--block cu-hero__btn"><?= icon('plus') ?> Apuntar peso</summary>

        <div class="sheet__panel cu-sheet__panel" role="dialog" aria-labelledby="apuntar-peso-titulo">
            <span class="cu-sheet__handle" aria-hidden="true"></span>
            <div class="cu-sheet__head">
                <h2 class="cu-sheet__title" id="apuntar-peso-titulo">Apuntar peso</h2>
                <button type="button" class="icon-btn cu-sheet__close" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
            </div>

            <form method="post" action="<?= e(url('/gym/peso')) ?>" novalidate class="cu-weigh">
                <?= csrf_field() ?>

                <div class="cu-stepper" data-stepper>
                    <button type="button" class="cu-stepper__btn" data-step="-0.1" aria-label="100 gramos menos"><?= icon('minus') ?></button>
                    <label class="cu-stepper__field<?= has_error('weight_kg') ? ' has-error' : '' ?>" for="weight_kg">
                        <span class="sr-only">Peso en kilos</span>
                        <input type="text" id="weight_kg" name="weight_kg" inputmode="decimal" enterkeyhint="done"
                               autocomplete="off" required maxlength="6"
                               value="<?= e(old('weight_kg', $latestKg === null ? '' : format_number($latestKg, 1))) ?>"
                               placeholder="70,0"
                               <?= has_error('weight_kg') ? 'aria-invalid="true" aria-describedby="weight_kg-error"' : '' ?>>
                        <span class="cu-stepper__unit" aria-hidden="true">kg</span>
                    </label>
                    <button type="button" class="cu-stepper__btn" data-step="0.1" aria-label="100 gramos más"><?= icon('plus') ?></button>
                </div>
                <?php if (has_error('weight_kg')) : ?><p class="field__error" id="weight_kg-error"><?= e(error_for('weight_kg')) ?></p><?php endif; ?>

                <label class="cu-when" for="measured_on">
                    <?= icon('calendar') ?>
                    <span class="cu-when__text">Día</span>
                    <input type="date" id="measured_on" name="measured_on" max="<?= e($today) ?>"
                           value="<?= e(old('measured_on', $today)) ?>"
                           class="<?= has_error('measured_on') ? 'has-error' : '' ?>">
                </label>
                <?php if (has_error('measured_on')) : ?><p class="field__error"><?= e(error_for('measured_on')) ?></p><?php endif; ?>

                <p class="cu-note">Para comparar bien: por la mañana, después del baño y antes de desayunar. Si ese día ya tenías un peso, se cambia por este.</p>

                <details class="cu-more" <?= has_error('body_fat_pct') || old('notes') !== '' ? 'open' : '' ?>>
                    <summary class="cu-more__toggle"><?= icon('plus') ?> Añadir grasa corporal o una nota</summary>
                    <div class="cu-two">
                        <div class="field">
                            <label for="body_fat_pct">Grasa corporal (%)</label>
                            <input type="text" id="body_fat_pct" name="body_fat_pct" inputmode="decimal"
                                   enterkeyhint="next" autocomplete="off" maxlength="5"
                                   value="<?= e(old('body_fat_pct')) ?>"
                                   class="<?= has_error('body_fat_pct') ? 'has-error' : '' ?>">
                            <?php if (has_error('body_fat_pct')) : ?><p class="field__error"><?= e(error_for('body_fat_pct')) ?></p><?php endif; ?>
                        </div>
                        <div class="field">
                            <label for="notes">Nota</label>
                            <input type="text" id="notes" name="notes" maxlength="255" enterkeyhint="done" value="<?= e(old('notes')) ?>">
                        </div>
                    </div>
                </details>

                <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
            </form>
        </div>
    </details>
</section>

<?php if (CycleService::affectsWeightTrend($cycle ?? null)) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span><?= e(CycleService::weightTrendNote()) ?></span>
    </div>
<?php endif; ?>

<!-- Gráfica -->
<?php if ($hasChart) : ?>
    <section class="card cu-chart" aria-label="Evolución del peso">
        <div class="cu-seg" role="radiogroup" aria-label="Periodo">
            <?php foreach ($periods as $days => $label) : ?>
                <label class="cu-seg__item">
                    <input type="radio" name="periodo-peso" value="<?= e((string) $days) ?>" data-period="<?= e((string) $days) ?>"
                           <?= $days === $defaultPeriod ? 'checked' : '' ?>>
                    <span><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <?php foreach ($charts as $days => $data) : ?>
            <div class="cu-chart__panel" data-period-panel="<?= e((string) $days) ?>">
                <?php if ($data === null) : ?>
                    <p class="cu-chart__empty">Hacen falta al menos dos pesadas en este periodo para dibujar la gráfica.</p>
                <?php else : ?>
                    <?= $data['html'] ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <p class="cu-legend">
            <span><span class="cu-legend__dot" aria-hidden="true"></span>Cada pesada</span>
            <span><span class="cu-legend__line" aria-hidden="true"></span>Tendencia (media de 7 días)</span>
        </p>
    </section>
<?php endif; ?>

</div>
<div class="cu-layout__side">

<!-- Cifras -->
<?php if ($latest !== null) : ?>
    <section class="cu-facts" aria-label="Más cifras">
        <div class="cu-fact">
            <span class="cu-fact__value"><?= $change7 === null ? '—' : e($signed($change7)) ?></span>
            <span class="cu-fact__label">kg en 7 días</span>
        </div>
        <div class="cu-fact">
            <span class="cu-fact__value"><?= $change90 === null ? '—' : e($signed($change90)) ?></span>
            <span class="cu-fact__label">kg en 90 días</span>
        </div>
        <div class="cu-fact">
            <span class="cu-fact__value"><?= $bmi === null ? '—' : e(format_number($bmi, 1)) ?></span>
            <span class="cu-fact__label">IMC<?= $bmi === null ? '' : ' · ' . e(mb_strtolower(NutritionCalculator::bmiLabel($bmi))) ?></span>
        </div>
    </section>
<?php endif; ?>

<!-- Últimas pesadas -->
<section class="cu-section" aria-labelledby="ultimas-pesadas">
    <h2 class="cu-section__title" id="ultimas-pesadas">Últimas pesadas</h2>

    <?php if ($entries === []) : ?>
        <p class="cu-empty">Todavía no has apuntado ningún peso.</p>
    <?php else : ?>
        <ul class="cu-list">
            <?php foreach (array_slice($entries, 0, 30) as $entry) :
                $isNew = $savedOn !== null && (string) $entry['measured_on'] === $savedOn;
                $extra = array_filter([
                    $entry['body_fat_pct'] === null ? null : format_number((float) $entry['body_fat_pct'], 1) . ' % de grasa',
                    ($entry['notes'] ?? '') === '' ? null : (string) $entry['notes'],
                ]);
            ?>
                <li class="cu-list__row<?= $isNew ? ' is-new' : '' ?>">
                    <span class="cu-list__main">
                        <span class="cu-list__title">
                            <?= e($dayLabel((string) $entry['measured_on'])) ?>
                            <?php if ($isNew) : ?><span class="cu-list__new"><?= icon('check') ?> recién apuntado</span><?php endif; ?>
                        </span>
                        <?php if ($extra !== []) : ?>
                            <span class="cu-list__sub"><?= e(implode(' · ', $extra)) ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="cu-list__value"><?= e(format_number((float) $entry['weight_kg'], 1)) ?> kg</span>
                    <form method="post" action="<?= e(url('/gym/peso/' . $entry['id'] . '/borrar')) ?>" class="cu-list__action">
                        <?= csrf_field() ?>
                        <button type="submit" class="icon-btn cu-del" aria-label="Quitar la pesada de <?= e(mb_strtolower($dayLabel((string) $entry['measured_on']))) ?>">
                            <?= icon('trash') ?>
                        </button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<nav class="cu-links" aria-label="Más sobre tu cuerpo">
    <a class="cu-link" href="<?= e(url('/cuerpo')) ?>">
        <span class="cu-link__icon"><?= icon('body') ?></span>
        <span class="cu-link__text">Medidas y fotos</span>
        <?= icon('chevron-right') ?>
    </a>
    <a class="cu-link" href="<?= e(url('/perfil/importar')) ?>">
        <span class="cu-link__icon"><?= icon('download') ?></span>
        <span class="cu-link__text">Importar pesos de otra app</span>
        <?= icon('chevron-right') ?>
    </a>
</nav>

</div>
</div>

<script src="<?= e(asset('js/body.js')) ?>" defer></script>

<?php
/**
 * Cuerpo: medidas con cinta métrica (la última de cada una y cuánto ha
 * cambiado), grasa estimada, gráfica y fotos de progreso.
 *
 * @var array<int, array<string, mixed>> $entries  más reciente primero
 * @var array<string, mixed>|null        $latest
 * @var array<string, float|null>        $latestValues
 * @var array<int, string>               $fieldsWithData
 * @var string                           $selectedField
 * @var array<int, array{measured_on:string, value:float}> $chartSeries
 * @var float|null                       $bodyFat
 * @var string                           $bodyFatLabel
 * @var array<int, string>               $bodyFatMissing
 * @var float|null                       $waistChange
 * @var string                           $sex
 * @var array<int, array<string, mixed>> $photos
 * @var array<string, mixed>|null        $latestWeight
 */

$months = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$shortDate = static function (string $date) use ($months): string {
    $ts = strtotime($date);

    return date('j', $ts) . ' ' . $months[(int) date('n', $ts)]
        . (date('Y', $ts) !== date('Y') ? ' ' . date('Y', $ts) : '');
};

/*
 * Para cada medida: el último valor y el anterior (de la medición
 * previa en la que se tomó). Qué es «ir bien» depende de la medida: en
 * cintura y cadera, bajar; en brazo, muslo y gemelo, subir.
 */
$goodWhen = ['waist_cm' => -1, 'hips_cm' => -1, 'neck_cm' => -1, 'arm_cm' => 1, 'thigh_cm' => 1, 'calf_cm' => 1];
$rows = [];
foreach (BodyMeasurement::FIELDS as $field => $meta) {
    $last = null;
    $prev = null;
    foreach ($entries as $entry) {
        if ($entry[$field] === null) {
            continue;
        }
        if ($last === null) {
            $last = (float) $entry[$field];
        } else {
            $prev = (float) $entry[$field];
            break;
        }
    }
    if ($last === null) {
        continue;
    }
    $delta = $prev === null ? null : round($last - $prev, 1);
    $rows[] = [
        'field' => $field,
        'label' => $meta['label'],
        'value' => $last,
        'delta' => $delta,
        'good'  => $delta !== null && $delta != 0.0 && isset($goodWhen[$field]) && ($delta <=> 0) === $goodWhen[$field],
    ];
}

$longMonths = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$longDate = static function (string $date) use ($longMonths): string {
    $ts = strtotime($date);

    return date('j', $ts) . ' de ' . $longMonths[(int) date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' de ' . date('Y', $ts) : '');
};
/** 78 o 78,5: sin «,0» al final. */
$cm = static fn (float $v): string => format_number($v, fmod($v, 1.0) === 0.0 ? 0 : 1);

$signed = static function (float $value): string {
    if ($value == 0.0) {
        return 'igual';
    }

    return ($value > 0 ? '+' : '−') . format_number(abs($value), fmod(abs($value), 1.0) === 0.0 ? 0 : 1) . ' cm';
};

$openSheet = has_error('measured_on');
foreach (array_keys(BodyMeasurement::FIELDS) as $field) {
    $openSheet = $openSheet || has_error($field);
}

$plot = require VIEWS_PATH . '/body/_plot.php';
$lockIcon = '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3"/></svg>';
$compareIcon = '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 5h7v14H4zM13 5h7v14h-7z"/></svg>';
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/peso', 'Peso') ?>
        <h1 class="page-title">Cuerpo</h1>
    </div>
</div>

<div class="cu-layout cu-layout--even">
<div class="cu-layout__main">

<!-- Medidas -->
<section class="cu-section" aria-labelledby="medidas-titulo">
    <div class="cu-section__head">
        <h2 class="cu-section__title" id="medidas-titulo">Medidas</h2>
        <?php if ($latest !== null) : ?>
            <span class="cu-section__meta">última vez: <?= e($longDate((string) $latest['measured_on'])) ?></span>
        <?php endif; ?>
    </div>

    <?php if ($rows === []) : ?>
        <p class="cu-empty">Todavía no te has medido. Empieza por la cintura: es la que mejor cuenta el cambio, aunque la báscula no se mueva.</p>
    <?php else : ?>
        <ul class="cu-list cu-list--plain">
            <?php foreach ($rows as $row) : ?>
                <li class="cu-list__row">
                    <span class="cu-list__main"><span class="cu-list__title"><?= e($row['label']) ?></span></span>
                    <span class="cu-list__value"><?= e($cm($row['value'])) ?> cm</span>
                    <span class="cu-list__delta<?= $row['good'] ? ' is-good' : '' ?>">
                        <?php if ($row['delta'] === null) : ?>
                            <span class="sr-only">sin medida anterior</span>
                        <?php else : ?>
                            <?php if ($row['good']) : ?><?= icon('check') ?><?php endif; ?>
                            <span><?= e($signed($row['delta'])) ?></span>
                            <?php if ($row['good']) : ?><span class="sr-only">(va bien)</span><?php endif; ?>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <details class="sheet cu-sheet" <?= $openSheet ? 'open' : '' ?>>
        <summary class="sheet__trigger btn btn--primary btn--block"><?= icon('plus') ?> Apuntar medidas de hoy</summary>

        <div class="sheet__panel cu-sheet__panel" role="dialog" aria-labelledby="apuntar-medidas-titulo">
            <span class="cu-sheet__handle" aria-hidden="true"></span>
            <div class="cu-sheet__head">
                <h2 class="cu-sheet__title" id="apuntar-medidas-titulo">Apuntar medidas</h2>
                <button type="button" class="icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
            </div>

            <form method="post" action="<?= e(url('/cuerpo/medidas')) ?>" novalidate class="cu-weigh">
                <?= csrf_field() ?>

                <p class="cu-note">Rellena solo lo que te midas: lo que dejes en blanco no borra lo que ya tuvieras ese día. Mídete siempre igual, en frío y por la mañana.</p>

                <div class="cu-measure-grid">
                    <?php foreach (BodyMeasurement::FIELDS as $field => $meta) : ?>
                        <div class="field">
                            <label for="<?= e($field) ?>"><?= e($meta['label']) ?> (cm)</label>
                            <input type="text" id="<?= e($field) ?>" name="<?= e($field) ?>"
                                   inputmode="decimal" enterkeyhint="next" autocomplete="off" maxlength="5"
                                   value="<?= e(old($field)) ?>"
                                   aria-describedby="<?= e($field) ?>-hint"
                                   class="<?= has_error($field) ? 'has-error' : '' ?>">
                            <p class="field__hint" id="<?= e($field) ?>-hint"><?= e($meta['hint']) ?></p>
                            <?php if (has_error($field)) : ?><p class="field__error"><?= e(error_for($field)) ?></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <label class="cu-when" for="measured_on">
                    <?= icon('calendar') ?>
                    <span class="cu-when__text">Día</span>
                    <input type="date" id="measured_on" name="measured_on" max="<?= e(today()) ?>"
                           value="<?= e(old('measured_on', today())) ?>"
                           class="<?= has_error('measured_on') ? 'has-error' : '' ?>">
                </label>
                <?php if (has_error('measured_on')) : ?><p class="field__error"><?= e(error_for('measured_on')) ?></p><?php endif; ?>

                <div class="field">
                    <label for="notes">Nota (si quieres)</label>
                    <input type="text" id="notes" name="notes" maxlength="255" enterkeyhint="done" value="<?= e(old('notes')) ?>">
                </div>

                <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar medidas</button>
            </form>
        </div>
    </details>
</section>

<!-- Grasa estimada -->
<section class="cu-facts cu-facts--two" aria-label="Grasa y peso">
    <div class="cu-fact">
        <span class="cu-fact__value"><?= $bodyFat === null ? '—' : e(format_number($bodyFat, 1)) . ' %' ?></span>
        <span class="cu-fact__label">grasa estimada<?= $bodyFat === null ? '' : ' · ' . e(mb_strtolower($bodyFatLabel)) ?></span>
    </div>
    <a class="cu-fact cu-fact--link" href="<?= e(url('/gym/peso')) ?>">
        <span class="cu-fact__value"><?= $latestWeight === null ? '—' : e(format_number((float) $latestWeight['weight_kg'], 1)) . ' kg' ?></span>
        <span class="cu-fact__label">peso · ver evolución</span>
    </a>
</section>
<p class="cu-note cu-note--pad">
    <?php if ($bodyFat !== null) : ?>
        Grasa estimada con la fórmula de la Marina de Estados Unidos (cuello, cintura<?= $sex === 'f' ? ', cadera' : '' ?> y tu altura). <?= e(BodyCompositionService::DISCLAIMER) ?>
    <?php elseif ($bodyFatMissing !== []) : ?>
        Para estimar tu grasa falta <?= e(count($bodyFatMissing) > 1 ? implode(', ', array_slice($bodyFatMissing, 0, -1)) . ' y ' . end($bodyFatMissing) : (string) $bodyFatMissing[0]) ?>. Es una estimación con cinta métrica, no un dato médico.
    <?php endif; ?>
</p>

<!-- Evolución de una medida -->
<?php if ($fieldsWithData !== [] && count($chartSeries) > 1) : ?>
    <section class="card cu-chart" aria-labelledby="evolucion-titulo">
        <h2 class="cu-section__title" id="evolucion-titulo">Evolución</h2>
        <form method="get" action="<?= e(url('/cuerpo')) ?>" class="cu-seg-form">
            <div class="cu-seg cu-seg--wrap" role="radiogroup" aria-label="Medida">
                <?php foreach ($fieldsWithData as $field) : ?>
                    <label class="cu-seg__item">
                        <input type="radio" name="medida" value="<?= e($field) ?>" data-autosubmit <?= $field === $selectedField ? 'checked' : '' ?>>
                        <span><?= e(BodyMeasurement::label($field)) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn--secondary btn--sm" data-autosubmit-button>Ver</button>
        </form>
        <?php
            $points = array_map(static fn (array $r): array => ['date' => $r['measured_on'], 'value' => $r['value']], $chartSeries);
            $values = array_column($points, 'value');
            echo $plot(
                $points,
                (string) $points[0]['date'],
                today(),
                sprintf('%s: %d mediciones, entre %s y %s cm', BodyMeasurement::label($selectedField), count($points), format_number(min($values), 1), format_number(max($values), 1))
            );
        ?>
    </section>
<?php endif; ?>

</div>
<div class="cu-layout__side">

<!-- Fotos de progreso -->
<section class="cu-section" aria-labelledby="fotos-titulo">
    <div class="cu-section__head">
        <h2 class="cu-section__title" id="fotos-titulo">Fotos de progreso</h2>
        <span class="cu-section__meta"><?= $lockIcon ?> Solo las ves tú</span>
    </div>

    <ul class="cu-photos">
        <li>
            <a class="cu-photos__add" href="<?= e(url('/cuerpo/fotos#subir')) ?>">
                <?= icon('camera') ?>
                <span>Hacer foto</span>
            </a>
        </li>
        <?php foreach (array_slice($photos, 0, 5) as $photo) : ?>
            <li class="cu-photos__item">
                <a href="<?= e(url('/cuerpo/fotos')) ?>" class="cu-photos__link">
                    <img class="cu-photos__img" loading="lazy"
                         src="<?= e(url('/cuerpo/fotos/' . $photo['id'] . '/ver')) ?>"
                         alt="Foto de progreso del <?= e(format_date_long((string) $photo['taken_on'], false)) ?>, <?= e(mb_strtolower(ProgressPhoto::poseLabel((string) $photo['pose']))) ?>">
                </a>
                <span class="cu-photos__date"><?= e($shortDate((string) $photo['taken_on'])) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($photos === []) : ?>
        <p class="cu-note cu-note--pad">Una foto cada dos o tres semanas, con la misma luz y la misma postura, cuenta más que cualquier número. Se guardan cerradas: nadie más puede verlas.</p>
    <?php else : ?>
        <div class="cu-actions">
            <?php if (count($photos) > 1) : ?>
                <a class="btn btn--secondary btn--block" href="<?= e(url('/cuerpo/comparar')) ?>"><?= $compareIcon ?> Comparar dos fotos</a>
            <?php endif; ?>
            <a class="btn btn--ghost btn--block" href="<?= e(url('/cuerpo/fotos')) ?>"><?= icon('image') ?> Ver todas (<?= e((string) count($photos)) ?>)</a>
        </div>
    <?php endif; ?>
</section>

<!-- Mediciones anteriores -->
<?php if ($entries !== []) : ?>
    <details class="cu-history">
        <summary class="cu-history__toggle">
            <span>Todas las mediciones (<?= e((string) count($entries)) ?>)</span>
            <?= icon('chevron-down') ?>
        </summary>
        <ul class="cu-list">
            <?php foreach ($entries as $entry) :
                $parts = [];
                foreach (BodyMeasurement::FIELDS as $field => $meta) {
                    if ($entry[$field] !== null) {
                        $parts[] = $meta['label'] . ' ' . $cm((float) $entry[$field]);
                    }
                }
            ?>
                <li class="cu-list__row">
                    <span class="cu-list__main">
                        <span class="cu-list__title"><?= e($longDate((string) $entry['measured_on'])) ?></span>
                        <span class="cu-list__sub"><?= e(implode(' · ', $parts)) ?><?= ($entry['notes'] ?? '') !== '' ? ' · ' . e((string) $entry['notes']) : '' ?></span>
                    </span>
                    <form method="post" action="<?= e(url('/cuerpo/medidas/' . $entry['id'] . '/borrar')) ?>" class="cu-list__action">
                        <?= csrf_field() ?>
                        <button type="submit" class="icon-btn cu-del" aria-label="Borrar las medidas del <?= e(format_date_long((string) $entry['measured_on'], false)) ?>">
                            <?= icon('trash') ?>
                        </button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </details>
<?php endif; ?>

</div>
</div>

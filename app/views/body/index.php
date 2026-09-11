<?php
/**
 * Cuerpo: medidas con cinta métrica, grasa estimada y fotos.
 *
 * @var array<int, array<string, mixed>> $entries
 * @var array<string, mixed>|null        $latest
 * @var array<string, float|null>        $latestValues
 * @var array<int, string>               $fieldsWithData
 * @var string                           $selectedField
 * @var float|null                       $bodyFat
 * @var string                           $bodyFatLabel
 * @var array<int, string>               $bodyFatMissing
 * @var float|null                       $waistChange
 * @var string                           $sex
 * @var array<int, array<string, mixed>> $photos
 * @var array<string, mixed>|null        $latestWeight
 */

/** Pinta una variación de medida con su color y su signo. */
$renderChange = static function (?float $value): string {
    if ($value === null) {
        return '<span class="stat__value">—</span>';
    }

    $class = $value < 0 ? 'trend--down' : ($value > 0 ? 'trend--up' : '');
    $sign  = $value > 0 ? '+' : '';

    return '<span class="stat__value ' . $class . '">' . $sign . e(format_number($value, 1)) . '</span>';
};
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/peso', 'Peso corporal') ?>
        <h1 class="page-title">Cuerpo</h1>
        <p class="page-lead">
            La báscula sola engaña: puedes pesar lo mismo en marzo y en junio y tener otro cuerpo.
            Aquí van las dos cosas que sí lo cuentan: la cinta métrica y las fotos.
        </p>
    </div>
</div>

<div class="actions-row">
    <a class="btn btn--secondary" href="<?= e(url('/cuerpo/fotos')) ?>"><?= icon('camera') ?> Fotos de progreso</a>
    <a class="btn btn--secondary" href="<?= e(url('/cuerpo/comparar')) ?>"><?= icon('image') ?> Comparar fotos</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/peso')) ?>"><?= icon('scale') ?> Anotar peso</a>
</div>

<!-- Resumen -->
<section class="card card--compact">
    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__label">Cintura</span>
            <span class="stat__value">
                <?= $latestValues['waist_cm'] === null ? '—' : e(format_number($latestValues['waist_cm'], 1)) ?>
            </span>
            <span class="stat__unit">cm</span>
        </div>
        <div class="stat">
            <span class="stat__label">Cintura, 90 días</span>
            <?= $renderChange($waistChange) ?>
            <span class="stat__unit">cm</span>
        </div>
        <div class="stat">
            <span class="stat__label">Grasa estimada</span>
            <span class="stat__value"><?= $bodyFat === null ? '—' : e(format_number($bodyFat, 1)) ?></span>
            <span class="stat__unit">% <?= $bodyFat === null ? '' : '· ' . e($bodyFatLabel) ?></span>
        </div>
        <div class="stat">
            <span class="stat__label">Peso</span>
            <span class="stat__value">
                <?= $latestWeight === null ? '—' : e(format_number((float) $latestWeight['weight_kg'], 1)) ?>
            </span>
            <span class="stat__unit">kg</span>
        </div>
        <div class="stat">
            <span class="stat__label">Última medición</span>
            <span class="stat__value stat__value--date">
                <?= $latest === null ? '—' : e(format_date($latest['measured_on'])) ?>
            </span>
        </div>
    </div>

    <?php if ($bodyFat !== null) : ?>
        <p class="card__note">
            <?= icon('info') ?>
            Grasa estimada con la fórmula de la Marina de Estados Unidos (cuello, cintura<?= $sex === 'f' ? ' y cadera' : '' ?> y tu altura).
            <?= e(BodyCompositionService::DISCLAIMER) ?>
        </p>
    <?php elseif ($bodyFatMissing !== []) : ?>
        <p class="card__note">
            <?= icon('info') ?>
            Para estimar tu porcentaje de grasa me falta <?= e(implode(', ', $bodyFatMissing)) ?>.
            Es una estimación con cinta métrica, no un dato médico.
        </p>
    <?php endif; ?>
</section>

<!-- Anotar medidas -->
<section class="card">
    <h2 class="card__title">Anotar medidas</h2>
    <p class="card__note mb-md">
        Rellena solo lo que te midas: lo que dejes en blanco no borra lo que ya tuvieras ese día.
        Mídete siempre igual, en frío y por la mañana.
    </p>

    <form method="post" action="<?= e(url('/cuerpo/medidas')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field-row">
            <div class="field">
                <label for="measured_on">Fecha</label>
                <input type="date" id="measured_on" name="measured_on" max="<?= e(today()) ?>"
                       value="<?= e(old('measured_on', today())) ?>"
                       class="<?= has_error('measured_on') ? 'has-error' : '' ?>">
                <p class="field__hint">Si ya hay medidas de ese día, se actualizan.</p>
                <?php if (has_error('measured_on')) : ?><p class="field__error"><?= e(error_for('measured_on')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="notes">Notas — opcional</label>
                <input type="text" id="notes" name="notes" maxlength="255" value="<?= e(old('notes')) ?>">
            </div>
        </div>

        <div class="measure-grid">
            <?php foreach (BodyMeasurement::FIELDS as $field => $meta) : ?>
                <div class="field">
                    <label for="<?= e($field) ?>"><?= e($meta['label']) ?> (cm)</label>
                    <input type="number" id="<?= e($field) ?>" name="<?= e($field) ?>"
                           min="<?= e((string) (int) BodyMeasurement::MIN_CM) ?>"
                           max="<?= e((string) (int) BodyMeasurement::MAX_CM) ?>" step="0.1"
                           inputmode="decimal"
                           value="<?= e(old($field)) ?>"
                           class="<?= has_error($field) ? 'has-error' : '' ?>">
                    <p class="field__hint"><?= e($meta['hint']) ?></p>
                    <?php if (has_error($field)) : ?><p class="field__error"><?= e(error_for($field)) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('check') ?> Guardar medidas</button>
    </form>
</section>

<!-- Gráfica por medida -->
<?php if ($fieldsWithData !== []) : ?>
    <section class="card">
        <h2 class="card__title">Evolución</h2>

        <div class="field">
            <label for="chart-measure">Medida</label>
            <select id="chart-measure">
                <?php foreach ($fieldsWithData as $field) : ?>
                    <option value="<?= e($field) ?>" <?= $field === $selectedField ? 'selected' : '' ?>>
                        <?= e(BodyMeasurement::label($field)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="chart-wrap">
            <canvas id="chart-measure-canvas" height="240" aria-label="Evolución de la medida elegida"></canvas>
        </div>
        <p class="card__note">La línea gruesa es la medida; los puntos, cada día que te mediste.</p>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script src="<?= e(asset('js/charts.js')) ?>" defer></script>
<?php endif; ?>

<!-- Histórico -->
<section class="card">
    <h2 class="card__title">Registros</h2>

    <?php if ($entries === []) : ?>
        <p class="empty-state">Todavía no has anotado ninguna medida. Empieza por la cintura: es la que mejor refleja el cambio.</p>
    <?php else : ?>
        <div class="table-scroll">
            <table class="sets-table">
                <thead>
                    <tr>
                        <th scope="col">Fecha</th>
                        <?php foreach (BodyMeasurement::FIELDS as $meta) : ?>
                            <th scope="col"><?= e($meta['label']) ?></th>
                        <?php endforeach; ?>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry) : ?>
                        <tr>
                            <td><?= e(format_date($entry['measured_on'])) ?></td>
                            <?php foreach (array_keys(BodyMeasurement::FIELDS) as $field) : ?>
                                <td>
                                    <?= $entry[$field] === null
                                        ? '—'
                                        : e(format_number((float) $entry[$field], 1)) ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="sets-table__actions">
                                <form method="post" action="<?= e(url('/cuerpo/medidas/' . $entry['id'] . '/borrar')) ?>"
                                      class="inline-form" data-confirm="¿Borrar las medidas de este día?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar medidas del <?= e(format_date($entry['measured_on'])) ?>">
                                        <?= icon('trash') ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($entries[0]['notes'] !== null && $entries[0]['notes'] !== '') : ?>
            <p class="card__note">Última nota: <?= e($entries[0]['notes']) ?></p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<!-- Fotos -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Fotos de progreso</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/cuerpo/fotos')) ?>"><?= icon('camera') ?> Gestionar</a>
    </div>

    <?php if ($photos === []) : ?>
        <p class="empty-state">
            Aún no has subido ninguna foto. Son privadas: se guardan en una carpeta cerrada y solo se ven con tu sesión iniciada.
        </p>
    <?php else : ?>
        <ul class="photo-strip">
            <?php foreach (array_slice($photos, 0, 6) as $photo) : ?>
                <li class="photo-strip__item">
                    <img class="photo-strip__img" loading="lazy"
                         src="<?= e(url('/cuerpo/fotos/' . $photo['id'] . '/ver')) ?>"
                         alt="Foto de progreso del <?= e(format_date($photo['taken_on'])) ?>">
                    <span class="photo-strip__caption">
                        <?= e(format_date($photo['taken_on'])) ?><br>
                        <?= e(ProgressPhoto::poseLabel((string) $photo['pose'])) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="actions-row">
            <a class="btn btn--secondary" href="<?= e(url('/cuerpo/comparar')) ?>"><?= icon('image') ?> Comparar dos fotos</a>
        </div>
    <?php endif; ?>
</section>

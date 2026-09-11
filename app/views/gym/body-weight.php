<?php
/**
 * Peso corporal: registro y evolución.
 *
 * @var array<int, array<string, mixed>> $entries
 * @var array<string, mixed>|null        $latest
 * @var float|null $change7
 * @var float|null $change30
 * @var float|null $change90
 * @var float|null $bmi
 * @var float|null $trendChange7
 * @var string     $goal
 * @var array<string, mixed>|null $cycle fase del ciclo, o null si no está activado
 */

/** Pinta una variación de peso con su color y su signo. */
$renderChange = static function (?float $value): string {
    if ($value === null) {
        return '<span class="stat__value">—</span>';
    }

    $class = $value < 0 ? 'trend--down' : ($value > 0 ? 'trend--up' : '');
    $sign  = $value > 0 ? '+' : '';

    return '<span class="stat__value ' . $class . '">' . $sign . e(format_number($value, 2)) . '</span>';
};

/**
 * La tendencia se colorea según el objetivo: en déficit (bajar peso),
 * que la media móvil baje es una buena señal; en superávit (ganar
 * músculo), que suba. En mantenimiento no hay un "bien" claro, así que
 * se deja neutro.
 */
$renderTrend = static function (?float $value, string $goal): string {
    if ($value === null) {
        return '<span class="stat__value">—</span>';
    }

    $class = match (true) {
        $goal === 'lose_fat'    && $value < -0.05 => 'trend--down',
        $goal === 'lose_fat'    && $value > 0.05  => 'trend--up',
        $goal === 'gain_muscle' && $value > 0.05  => 'trend--down', // se reutiliza el verde para "va bien"
        $goal === 'gain_muscle' && $value < -0.05 => 'trend--up',
        default => '',
    };

    $sign = $value > 0 ? '+' : '';

    return '<span class="stat__value ' . $class . '">' . $sign . e(format_number($value, 2)) . '</span>';
};
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Peso corporal</h1>
        <p class="page-lead">Anótalo con regularidad, a la misma hora: el último peso es el que se usa para calcular tus calorías objetivo.</p>
    </div>
</div>

<div class="actions-row">
    <a class="btn btn--secondary" href="<?= e(url('/cuerpo')) ?>"><?= icon('list') ?> Medidas y fotos</a>
    <a class="btn btn--secondary" href="<?= e(url('/perfil/importar')) ?>"><?= icon('cloud-up') ?> Importar peso</a>
</div>

<section class="card card--compact">
    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__label">Actual</span>
            <span class="stat__value">
                <?= $latest === null ? '—' : e(format_number((float) $latest['weight_kg'], 1)) ?>
            </span>
            <span class="stat__unit">kg</span>
        </div>
        <div class="stat">
            <span class="stat__label">7 días</span>
            <?= $renderChange($change7) ?>
            <span class="stat__unit">kg</span>
        </div>
        <div class="stat">
            <span class="stat__label">30 días</span>
            <?= $renderChange($change30) ?>
            <span class="stat__unit">kg</span>
        </div>
        <div class="stat">
            <span class="stat__label">IMC</span>
            <span class="stat__value"><?= $bmi === null ? '—' : e(format_number($bmi, 1)) ?></span>
            <span class="stat__unit"><?= e(NutritionCalculator::bmiLabel($bmi)) ?></span>
        </div>
        <div class="stat">
            <span class="stat__label">Tendencia 7 días</span>
            <?= $renderTrend($trendChange7, $goal) ?>
            <span class="stat__unit">kg (media móvil)</span>
        </div>
    </div>

    <?php if (CycleService::affectsWeightTrend($cycle ?? null)) : ?>
        <p class="card__note">
            <?= icon('info') ?> <?= e(CycleService::weightTrendNote()) ?>
        </p>
    <?php endif; ?>

    <?php if ($change90 !== null) : ?>
        <p class="card__note">
            En los últimos 90 días: <?= $change90 > 0 ? '+' : '' ?><?= e(format_number($change90, 2)) ?> kg.
        </p>
    <?php endif; ?>
</section>

<!-- Registrar -->
<section class="card">
    <h2 class="card__title">Anotar peso</h2>

    <form method="post" action="<?= e(url('/gym/peso')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field-row">
            <div class="field">
                <label for="weight_kg">Peso (kg)</label>
                <input type="number" id="weight_kg" name="weight_kg" min="25" max="400" step="0.1"
                       inputmode="decimal" required
                       value="<?= e(old('weight_kg')) ?>"
                       class="<?= has_error('weight_kg') ? 'has-error' : '' ?>">
                <?php if (has_error('weight_kg')) : ?><p class="field__error"><?= e(error_for('weight_kg')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="measured_on">Fecha</label>
                <input type="date" id="measured_on" name="measured_on" max="<?= e(today()) ?>"
                       value="<?= e(old('measured_on', today())) ?>"
                       class="<?= has_error('measured_on') ? 'has-error' : '' ?>">
                <p class="field__hint">Si ya hay un peso ese día, se sobrescribe.</p>
                <?php if (has_error('measured_on')) : ?><p class="field__error"><?= e(error_for('measured_on')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="body_fat_pct">Grasa corporal (%) — opcional</label>
                <input type="number" id="body_fat_pct" name="body_fat_pct" min="2" max="70" step="0.1"
                       inputmode="decimal" value="<?= e(old('body_fat_pct')) ?>"
                       class="<?= has_error('body_fat_pct') ? 'has-error' : '' ?>">
                <?php if (has_error('body_fat_pct')) : ?><p class="field__error"><?= e(error_for('body_fat_pct')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="notes">Notas — opcional</label>
                <input type="text" id="notes" name="notes" maxlength="255" value="<?= e(old('notes')) ?>">
            </div>
        </div>

        <button type="submit" class="btn btn--primary">Guardar peso</button>
    </form>

    <p class="card__note">
        Al guardar se recalculan tus calorías objetivo, porque el peso entra en la fórmula.
    </p>
</section>

<!-- Gráfica -->
<?php if (count($entries) > 1) : ?>
    <section class="card">
        <h2 class="card__title">Evolución</h2>
        <div class="chart-wrap">
            <canvas id="chart-bodyweight" height="240" aria-label="Evolución del peso corporal"></canvas>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script src="<?= e(asset('js/charts.js')) ?>" defer></script>
<?php endif; ?>

<!-- Histórico -->
<section class="card">
    <h2 class="card__title">Registros</h2>

    <?php if ($entries === []) : ?>
        <p class="empty-state">Todavía no has anotado ningún peso.</p>
    <?php else : ?>
        <table class="sets-table sets-table--wrap">
            <thead>
                <tr>
                    <th scope="col">Fecha</th>
                    <th scope="col">Peso</th>
                    <th scope="col">Grasa</th>
                    <th scope="col">Notas</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($entries as $entry) : ?>
                    <tr>
                        <td><?= e(format_date($entry['measured_on'])) ?></td>
                        <td><strong><?= e(format_number((float) $entry['weight_kg'], 1)) ?> kg</strong></td>
                        <td><?= $entry['body_fat_pct'] === null ? '—' : e(format_number((float) $entry['body_fat_pct'], 1)) . ' %' ?></td>
                        <td><?= e($entry['notes'] ?? '') ?></td>
                        <td class="sets-table__actions">
                            <form method="post" action="<?= e(url('/gym/peso/' . $entry['id'] . '/borrar')) ?>"
                                  class="inline-form" data-confirm="¿Borrar este registro de peso?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar registro">×</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

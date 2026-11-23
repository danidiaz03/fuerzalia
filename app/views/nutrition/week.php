<?php
/**
 * Resumen semanal de nutrición.
 *
 * @var string $from
 * @var string $to
 * @var array<int, array<string, mixed>> $rows
 * @var array{kcal:float, protein_g:float, carbs_g:float, fat_g:float, days:int} $average
 * @var array<string, int> $targets
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Diario') ?>
        <h1 class="page-title">Resumen semanal</h1>
        <p class="page-lead">Del <?= e(format_date($from)) ?> al <?= e(format_date($to)) ?>: media diaria frente a tu objetivo y evolución de las calorías.</p>
    </div>
</div>

<!-- Media diaria -->
<section class="card">
    <h2 class="card__title">Media diaria</h2>

    <?php if ($average['days'] === 0) : ?>
        <div class="empty-state">
            <p>Sin registros esta semana.</p>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion')) ?>"><?= icon('utensils') ?> Ir al diario</a>
        </div>
    <?php else : ?>
        <p class="card__note">
            Calculada sobre <?= $average['days'] === 1 ? 'el único día' : 'los ' . e((string) $average['days']) . ' días' ?> con comidas registradas.
        </p>

        <?php
        $barTotals = [
            'kcal'      => $average['kcal'],
            'protein_g' => $average['protein_g'],
            'carbs_g'   => $average['carbs_g'],
            'fat_g'     => $average['fat_g'],
        ];
        $barTargets = $targets;
        require VIEWS_PATH . '/partials/macro-bars.php';
        ?>
    <?php endif; ?>
</section>

<!-- Gráfica -->
<section class="card">
    <h2 class="card__title">Calorías por día (14 días)</h2>
    <div class="chart-wrap">
        <canvas id="chart-nutrition-week" height="240"
                aria-label="Calorías consumidas por día frente al objetivo"></canvas>
    </div>
    <p class="card__note">La línea horizontal marca tu objetivo diario.</p>
</section>

<!-- Tabla -->
<section class="card">
    <h2 class="card__title">Detalle</h2>

    <?php if ($rows === []) : ?>
        <p class="empty-state">Nada registrado en este periodo.</p>
    <?php else : ?>
        <table class="sets-table">
            <thead>
                <tr>
                    <th scope="col">Día</th>
                    <th scope="col">kcal</th>
                    <th scope="col">Objetivo</th>
                    <th scope="col"><abbr title="Proteína">Prot.</abbr></th>
                    <th scope="col"><abbr title="Hidratos de carbono">Hidr.</abbr></th>
                    <th scope="col">Grasa</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row) : ?>
                    <?php
                    $kcal = (float) $row['kcal'];
                    $diff = $targets['kcal'] > 0 ? $kcal - $targets['kcal'] : null;
                    ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/nutricion') . '?fecha=' . $row['entry_date']) ?>">
                                <?= e(format_date((string) $row['entry_date'])) ?>
                            </a>
                        </td>
                        <td><strong><?= e(format_number($kcal, 0)) ?></strong></td>
                        <td>
                            <?php if ($diff === null) : ?>
                                —
                            <?php else : ?>
                                <span class="<?= $diff > 0 ? 'text-over' : 'text-under' ?>">
                                    <?= $diff > 0 ? '+' : '' ?><?= e(format_number($diff, 0)) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(format_number((float) $row['protein_g'], 0)) ?></td>
                        <td><?= e(format_number((float) $row['carbs_g'], 0)) ?></td>
                        <td><?= e(format_number((float) $row['fat_g'], 0)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<!-- ============================================================ -->
<!-- comer-mejor: presupuesto semanal, cafeína y alcohol          -->
<!-- ============================================================ -->
<?php if (($budget ?? null) !== null) : ?>
    <section class="card">
        <h2 class="card__title"><?= icon('target') ?> Presupuesto de la semana</h2>

        <div class="stats">
            <div class="stat">
                <span class="stat__label">Presupuesto (lun-dom)</span>
                <span class="stat__value"><?= e(format_number((float) $budget['budget'], 0)) ?></span>
                <span class="stat__unit">kcal</span>
            </div>
            <div class="stat">
                <span class="stat__label">Llevas comidas</span>
                <span class="stat__value"><?= e(format_number((float) $budget['consumed'], 0)) ?></span>
                <span class="stat__unit">kcal</span>
            </div>
            <div class="stat stat--highlight">
                <span class="stat__label">Te quedan</span>
                <span class="stat__value"><?= e(format_number((float) $budget['remaining'], 0)) ?></span>
                <span class="stat__unit">kcal</span>
            </div>
            <div class="stat">
                <span class="stat__label">Objetivo de hoy</span>
                <span class="stat__value"><?= e(format_number((float) $budget['day_target'], 0)) ?></span>
                <span class="stat__unit">kcal</span>
            </div>
        </div>

        <p class="card__note">
            <?= e($budget['sentence']) ?>.
            Quedan <?= e(plural((int) $budget['days_left'], 'día', 'días')) ?> de semana.
            <a href="<?= e(url('/perfil')) ?>#objetivo-semanal">Cambiar esta opción</a>
        </p>
    </section>
<?php endif; ?>

<?php if (($stimulants ?? []) !== []) : ?>
    <section class="card">
        <h2 class="card__title"><?= icon('bolt') ?> Cafeína y alcohol</h2>

        <table class="sets-table">
            <thead>
                <tr>
                    <th scope="col">Día</th>
                    <th scope="col">Cafeína (mg)</th>
                    <th scope="col">Alcohol (g)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stimulants as $day => $row) : ?>
                    <tr>
                        <td><?= e(format_date((string) $day)) ?></td>
                        <td><?= e(format_number((float) $row['caffeine_mg'], 0)) ?></td>
                        <td><?= e(format_number((float) $row['alcohol_g'], 0)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p class="field__hint">
            Referencia de la EFSA (2015): hasta 400 mg de cafeína al día no plantean problemas de
            seguridad en una persona adulta sana. El alcohol ya suma sus calorías en el diario.
            No es consejo médico.
        </p>
    </section>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>

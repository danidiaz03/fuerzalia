<?php
/**
 * Barras de progreso de calorías y macros frente al objetivo.
 *
 * Espera dos variables definidas antes del include:
 *   $barTotals  array{kcal, protein_g, carbs_g, fat_g}
 *   $barTargets array{kcal, protein, carbs, fat}
 *
 * @var array<string, float> $barTotals
 * @var array<string, int>   $barTargets
 */

// Ojo: esto es un require, no una función, así que comparte el scope con
// la vista que lo incluye. Las variables llevan prefijo para no pisar
// nada de la vista (week.php, por ejemplo, tiene su propia $rows).
$macroRows = [
    ['label' => 'Calorías', 'value' => $barTotals['kcal'],      'target' => $barTargets['kcal'],    'unit' => 'kcal', 'class' => 'bar--kcal'],
    ['label' => 'Proteína', 'value' => $barTotals['protein_g'], 'target' => $barTargets['protein'], 'unit' => 'g',    'class' => 'bar--protein'],
    ['label' => 'Hidratos', 'value' => $barTotals['carbs_g'],   'target' => $barTargets['carbs'],   'unit' => 'g',    'class' => 'bar--carbs'],
    ['label' => 'Grasa',    'value' => $barTotals['fat_g'],     'target' => $barTargets['fat'],     'unit' => 'g',    'class' => 'bar--fat'],
];
?>
<div class="bars">
    <?php foreach ($macroRows as $macroRow) : ?>
        <?php
        $macroTarget  = (float) $macroRow['target'];
        $macroValue   = (float) $macroRow['value'];
        // Sin objetivo definido no se puede calcular el porcentaje.
        $macroPercent = $macroTarget > 0 ? ($macroValue / $macroTarget) * 100 : 0;
        $macroWidth   = max(0, min(100, $macroPercent));
        $macroOver    = $macroPercent > 100;
        $macroLeft    = $macroTarget > 0 ? $macroTarget - $macroValue : null;
        ?>
        <div class="bar-row">
            <div class="bar-row__head">
                <span class="bar-row__label"><?= e($macroRow['label']) ?></span>
                <span class="bar-row__value">
                    <strong><?= e(format_number($macroValue, 0)) ?></strong>
                    <?php if ($macroTarget > 0) : ?>
                        / <?= e(format_number($macroTarget, 0)) ?>
                    <?php endif; ?>
                    <?= e($macroRow['unit']) ?>
                </span>
            </div>

            <div class="bar" role="img"
                 aria-label="<?= e($macroRow['label']) ?>: <?= e(format_number($macroValue, 0)) ?> de <?= e(format_number($macroTarget, 0)) ?> <?= e($macroRow['unit']) ?>">
                <span class="bar__fill <?= e($macroRow['class']) ?> <?= $macroOver ? 'bar__fill--over' : '' ?>"
                      style="width: <?= e((string) round($macroWidth, 1)) ?>%"></span>
            </div>

            <?php if ($macroLeft !== null) : ?>
                <span class="bar-row__left">
                    <?php if ($macroLeft >= 0) : ?>
                        Quedan <?= e(format_number($macroLeft, 0)) ?> <?= e($macroRow['unit']) ?>
                    <?php else : ?>
                        <span class="text-over"><?= e(format_number(abs($macroLeft), 0)) ?> <?= e($macroRow['unit']) ?> por encima</span>
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

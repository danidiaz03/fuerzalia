<?php
/**
 * Gráfica de línea en SVG, sin librerías, con los colores del tema
 * (patio-cuerpo.css: .cu-plot). La usan Peso y Cuerpo.
 *
 * Devuelve una función:
 *   $plot($points, $from, $to, $ariaLabel)
 * con $points = [['date' => 'aaaa-mm-dd', 'value' => float, 'trend' => ?float], …]
 * en orden cronológico. Cada valor es un punto atenuado; si hay 'trend',
 * la línea del acento la sigue; si no, la línea une los valores.
 *
 * Las etiquetas van en HTML para que no crezcan con el ancho; el SVG se
 * estira sin deformar el trazo (vector-effect) y los puntos son trazos de
 * largo cero con punta redonda, así siguen siendo círculos.
 */

return static function (array $points, string $from, string $to, string $ariaLabel): string {
    if (count($points) < 2) {
        return '';
    }

    $hasTrend = false;
    $values = [];
    foreach ($points as $p) {
        $values[] = (float) $p['value'];
        if (isset($p['trend']) && $p['trend'] !== null) {
            $values[] = (float) $p['trend'];
            $hasTrend = true;
        }
    }
    $min = min($values);
    $max = max($values);

    // Tres líneas (arriba, medio y abajo) en pasos redondos: el más fino
    // en el que caben los datos.
    $step = 0.5;
    $lo = floor($min / $step) * $step;
    foreach ([0.5, 1, 2, 2.5, 5, 10, 20, 50, 100] as $candidate) {
        $step = $candidate;
        $lo = floor($min / $candidate) * $candidate;
        if (ceil($max / $candidate) * $candidate - $lo <= 2 * $candidate + 0.0001) {
            break;
        }
    }
    $hi = $lo + 2 * $step;
    $decimals = (fmod($step, 1.0) !== 0.0 || fmod($lo, 1.0) !== 0.0) ? 1 : 0;

    $startTs = (int) strtotime($from);
    $span = max(1, (int) strtotime($to) - $startTs);
    $x = static fn (string $d): float => round(((int) strtotime($d) - $startTs) / $span * 1000, 1);
    $y = static fn (float $v): float => round(($hi - $v) / max(0.0001, $hi - $lo) * 300, 1);

    $dots = '';
    $line = [];
    foreach ($points as $p) {
        $dots .= 'M' . $x((string) $p['date']) . ' ' . $y((float) $p['value']) . 'h0';
        $lineValue = $hasTrend ? ($p['trend'] ?? null) : $p['value'];
        if ($lineValue !== null) {
            $line[] = $x((string) $p['date']) . ',' . $y((float) $lineValue);
        }
    }

    $months = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $fromTs = (int) strtotime($from);
    $fromLabel = date('j', $fromTs) . ' ' . $months[(int) date('n', $fromTs)];
    $toLabel = $to === today() ? 'hoy' : date('j', (int) strtotime($to)) . ' ' . $months[(int) date('n', (int) strtotime($to))];
    $dense = count($points) > 60;

    ob_start();
    ?>
    <div class="cu-plot">
        <div class="cu-plot__axis" aria-hidden="true">
            <span><?= e(format_number($hi, $decimals)) ?></span>
            <span><?= e(format_number($lo + $step, $decimals)) ?></span>
            <span><?= e(format_number($lo, $decimals)) ?></span>
        </div>
        <div class="cu-plot__area">
            <svg viewBox="-12 -12 1024 324" preserveAspectRatio="none" role="img" aria-label="<?= e($ariaLabel) ?>">
                <path class="cu-plot__grid" d="M-12 0H1012M-12 150H1012M-12 300H1012" vector-effect="non-scaling-stroke"/>
                <path class="cu-plot__dots<?= $dense ? ' is-dense' : '' ?>" d="<?= e($dots) ?>" vector-effect="non-scaling-stroke"/>
                <?php if (count($line) > 1) : ?>
                    <polyline class="cu-plot__trend" points="<?= e(implode(' ', $line)) ?>" vector-effect="non-scaling-stroke"/>
                <?php endif; ?>
            </svg>
            <div class="cu-plot__dates" aria-hidden="true">
                <span><?= e($fromLabel) ?></span>
                <span><?= e($toLabel) ?></span>
            </div>
        </div>
    </div>
    <?php

    return (string) ob_get_clean();
};

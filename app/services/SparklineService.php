<?php
/**
 * Fuerzalia - Mini-gráficas SVG hechas en PHP (entrenar-mejor).
 *
 * La pantalla del entreno enseña, debajo de cada ejercicio, cómo ha ido
 * ese ejercicio en las últimas sesiones. Esa gráfica se dibuja aquí, en el
 * servidor, y llega al navegador como SVG dentro del HTML:
 *
 *   - se ve aunque el JavaScript esté desactivado o falle,
 *   - no hay que cargar ninguna librería ni hacer otra petición,
 *   - se puede probar con un test, porque es una función que devuelve texto.
 *
 * Los colores salen de `currentColor` y de clases CSS, nunca fijos, para
 * que la gráfica funcione igual en modo claro y en modo oscuro.
 */

declare(strict_types=1);

final class SparklineService
{
    /** Tamaño del lienzo en unidades del viewBox. */
    private const WIDTH  = 240;
    private const HEIGHT = 56;

    /** Margen para que el punto más alto y el más bajo no se corten. */
    private const PADDING = 6;

    /**
     * Gráfica de línea con un punto por sesión.
     *
     * @param array<int, array{value:float, label:string}> $points de la más ANTIGUA a la más reciente
     * @param string                                       $title  texto para lectores de pantalla
     */
    public static function svg(array $points, string $title): string
    {
        $points = array_values(array_filter(
            $points,
            static fn (array $p): bool => isset($p['value']) && (float) $p['value'] > 0
        ));

        if (count($points) < 2) {
            return '';
        }

        $values = array_map(static fn (array $p): float => (float) $p['value'], $points);
        $min    = min($values);
        $max    = max($values);

        // Con todos los valores iguales, la línea va por el centro.
        $range  = $max - $min;
        $flat   = $range < 0.0001;

        $width  = self::WIDTH;
        $height = self::HEIGHT;
        $pad    = self::PADDING;
        $usable = $height - ($pad * 2);
        $count  = count($points);
        $step   = $count > 1 ? ($width - ($pad * 2)) / ($count - 1) : 0.0;

        $coords = [];
        foreach ($values as $index => $value) {
            $x = $pad + ($step * $index);
            $y = $flat
                ? $pad + ($usable / 2)
                : $pad + $usable - ((($value - $min) / $range) * $usable);

            $coords[] = [round($x, 2), round($y, 2)];
        }

        $line = implode(' ', array_map(
            static fn (array $c): string => $c[0] . ',' . $c[1],
            $coords
        ));

        // Relleno bajo la línea: la misma polilínea cerrada contra la base.
        $area = $line . ' ' . $coords[$count - 1][0] . ',' . $height . ' ' . $coords[0][0] . ',' . $height;

        $svg = '<svg class="sparkline" viewBox="0 0 ' . $width . ' ' . $height . '" '
            . 'preserveAspectRatio="none" role="img" aria-label="' . e($title) . '">'
            . '<polygon class="sparkline__area" points="' . $area . '"/>'
            . '<polyline class="sparkline__line" points="' . $line . '" fill="none"/>';

        foreach ($coords as $index => [$x, $y]) {
            $esUltimo = $index === $count - 1;

            $svg .= '<circle class="sparkline__dot' . ($esUltimo ? ' sparkline__dot--last' : '') . '" '
                . 'cx="' . $x . '" cy="' . $y . '" r="' . ($esUltimo ? '3.4' : '2.2') . '">'
                . '<title>' . e((string) ($points[$index]['label'] ?? '')) . '</title>'
                . '</circle>';
        }

        return $svg . '</svg>';
    }

    /**
     * Serie de la mejor serie de cada sesión, lista para svg().
     *
     * «Mejor serie» se mide por 1RM estimado cuando se puede (así una
     * serie de 100 × 5 cuenta más que una de 100 × 3, que es lo justo) y,
     * si no hay forma de estimarlo, por peso × repeticiones.
     *
     * @param array<int, array{date:string, sets:array<int, array<string, mixed>>}> $history sesiones de la MÁS RECIENTE a la más antigua
     * @return array<int, array{value:float, label:string, date:string}> de la MÁS ANTIGUA a la más reciente
     */
    public static function seriesFromHistory(array $history): array
    {
        $points = [];

        foreach ($history as $session) {
            $mejorValor = 0.0;
            $mejorPeso  = 0.0;
            $mejorReps  = 0;

            foreach ($session['sets'] ?? [] as $set) {
                if ((int) ($set['is_warmup'] ?? 0) === 1) {
                    continue;
                }

                $weight = (float) ($set['weight_kg'] ?? 0);
                $reps   = (int) ($set['reps'] ?? 0);

                if ($weight <= 0 || $reps <= 0) {
                    continue;
                }

                $valor = StrengthCalculator::epley1rm($weight, $reps) ?? ($weight * $reps / 30);

                if ($valor > $mejorValor) {
                    $mejorValor = (float) $valor;
                    $mejorPeso  = $weight;
                    $mejorReps  = $reps;
                }
            }

            if ($mejorValor <= 0) {
                continue;
            }

            $points[] = [
                'value' => round($mejorValor, 2),
                'date'  => (string) ($session['date'] ?? ''),
                'label' => format_date((string) ($session['date'] ?? '')) . ': '
                    . format_number($mejorPeso, 1) . ' kg × ' . $mejorReps
                    . ' (1RM est. ' . format_number($mejorValor, 1) . ' kg)',
            ];
        }

        return array_reverse($points);
    }
}

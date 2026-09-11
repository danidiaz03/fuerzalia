<?php
/**
 * Fuerzalia - Regresión lineal simple (mínimos cuadrados).
 *
 * Pieza pura, sin base de datos: recibe pares (x, y) — x en días desde el
 * primer punto, y el valor medido ese día — y ajusta la recta que mejor
 * los explica. La usa GoalService para proyectar cuándo se alcanzará una
 * meta ("a este ritmo llegas el 14 de diciembre").
 */

declare(strict_types=1);

final class LinearRegression
{
    /**
     * Ajusta y = slope*x + intercept por mínimos cuadrados.
     *
     * @param array<int, array{0: float, 1: float}> $points pares [x, y]
     * @return array{slope: float, intercept: float}|null null si hay
     *         menos de dos puntos, o si todos comparten la misma x (no
     *         se puede trazar una recta con eso).
     */
    public static function fit(array $points): ?array
    {
        $n = count($points);

        if ($n < 2) {
            return null;
        }

        $sumX = 0.0;
        $sumY = 0.0;
        $sumXY = 0.0;
        $sumXX = 0.0;

        foreach ($points as $point) {
            $x = (float) $point[0];
            $y = (float) $point[1];

            $sumX  += $x;
            $sumY  += $y;
            $sumXY += $x * $y;
            $sumXX += $x * $x;
        }

        $denominator = $n * $sumXX - $sumX * $sumX;

        if (abs($denominator) < 1e-9) {
            return null;
        }

        $slope     = ($n * $sumXY - $sumX * $sumY) / $denominator;
        $intercept = ($sumY - $slope * $sumX) / $n;

        return ['slope' => $slope, 'intercept' => $intercept];
    }

    /**
     * En cuántos días (desde $currentX) la recta alcanzará $target.
     *
     * Devuelve null cuando la meta no se alcanzará nunca a este ritmo:
     * la pendiente es prácticamente cero (estancado) o va en el sentido
     * contrario al que hace falta (retroceso). $increasing indica si
     * hace falta que el valor SUBA para llegar a la meta (por ejemplo,
     * el 1RM) o que BAJE (por ejemplo, perder peso).
     *
     * @param array{slope: float, intercept: float} $fit
     */
    public static function daysToReach(array $fit, float $currentX, float $target, bool $increasing): ?float
    {
        $slope = $fit['slope'];

        // Umbral relativo laxo: menos de esto en valor absoluto se
        // considera "estancado" para cualquier magnitud razonable (kg,
        // repeticiones, cm...).
        if (abs($slope) < 1e-4) {
            return null;
        }

        if ($increasing && $slope < 0) {
            return null;
        }

        if (!$increasing && $slope > 0) {
            return null;
        }

        $x = ($target - $fit['intercept']) / $slope;
        $days = $x - $currentX;

        return $days < 0 ? 0.0 : $days;
    }
}

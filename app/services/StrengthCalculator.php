<?php
/**
 * Fuerzalia - Cálculos de fuerza y volumen.
 *
 * 1RM estimado por la fórmula de Epley (1985):
 *     1RM = peso x (1 + repeticiones / 30)
 *
 * Es fiable hasta 10-12 repeticiones; por encima sobreestima bastante,
 * así que lo limitamos para no inflar los récords.
 */

declare(strict_types=1);

final class StrengthCalculator
{
    /** Por encima de estas repeticiones la fórmula deja de ser fiable. */
    private const MAX_RELIABLE_REPS = 15;

    /**
     * 1RM estimado de una serie. Devuelve null si la serie no sirve
     * para estimarlo (calentamiento, cero repeticiones o peso corporal).
     */
    public static function epley1rm(float $weightKg, int $reps): ?float
    {
        if ($weightKg <= 0 || $reps <= 0 || $reps > self::MAX_RELIABLE_REPS) {
            return null;
        }

        // Con una sola repetición, el 1RM es el propio peso.
        if ($reps === 1) {
            return round($weightKg, 2);
        }

        return round($weightKg * (1 + ($reps / 30)), 2);
    }

    /** Volumen de una serie: peso x repeticiones. */
    public static function setVolume(float $weightKg, int $reps): float
    {
        return round(max(0, $weightKg) * max(0, $reps), 2);
    }

    /**
     * Peso estimado para un número de repeticiones a partir de un 1RM.
     * Útil para sugerir cargas ("para 8 reps, unos 75 kg").
     */
    public static function weightForReps(float $oneRepMax, int $reps): float
    {
        if ($reps <= 0) {
            return 0.0;
        }

        return round($oneRepMax / (1 + ($reps / 30)), 1);
    }

    /**
     * Redondea una carga al múltiplo de disco más práctico (2,5 kg).
     */
    public static function roundToPlate(float $weightKg, float $step = 2.5): float
    {
        if ($step <= 0) {
            return round($weightKg, 1);
        }

        return round(round($weightKg / $step) * $step, 2);
    }

    /**
     * Diferencia porcentual entre dos valores, para mostrar la tendencia.
     */
    public static function percentChange(?float $from, ?float $to): ?float
    {
        if ($from === null || $to === null || $from <= 0.0) {
            return null;
        }

        return round((($to - $from) / $from) * 100, 1);
    }

    /**
     * Resume una lista de series: número, volumen total y mejor 1RM.
     *
     * @param array<int, array<string, mixed>> $sets
     * @return array{sets:int, reps:int, volume:float, best_1rm:float|null, top_weight:float}
     */
    public static function summarize(array $sets): array
    {
        $count      = 0;
        $reps       = 0;
        $volume     = 0.0;
        $best1rm    = null;
        $topWeight  = 0.0;

        foreach ($sets as $set) {
            // Las series de calentamiento no cuentan para el resumen.
            if ((int) ($set['is_warmup'] ?? 0) === 1) {
                continue;
            }

            $weight = (float) ($set['weight_kg'] ?? 0);
            $r      = (int) ($set['reps'] ?? 0);

            $count++;
            $reps      += $r;
            $volume    += self::setVolume($weight, $r);
            $topWeight  = max($topWeight, $weight);

            $oneRm = $set['estimated_1rm'] ?? null;
            if ($oneRm !== null && (float) $oneRm > (float) ($best1rm ?? 0)) {
                $best1rm = (float) $oneRm;
            }
        }

        return [
            'sets'       => $count,
            'reps'       => $reps,
            'volume'     => round($volume, 2),
            'best_1rm'   => $best1rm,
            'top_weight' => $topWeight,
        ];
    }

    /**
     * Texto legible de una serie: "80 kg x 8 @RPE 8".
     */
    public static function describeSet(float $weightKg, int $reps, ?float $rpe = null): string
    {
        $text = rtrim(rtrim(number_format($weightKg, 2, ',', '.'), '0'), ',') . ' kg × ' . $reps;

        if ($rpe !== null && $rpe > 0) {
            $text .= ' @RPE ' . rtrim(rtrim(number_format($rpe, 1, ',', '.'), '0'), ',');
        }

        return $text;
    }
}

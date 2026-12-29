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
     * Salto mínimo de carga al que se redondean las sugerencias: los
     * discos más pequeños habituales son de 1,25 kg por lado (2,5 kg en
     * total). Si tu gimnasio tiene microdiscos, basta con cambiarlo.
     */
    public const LOAD_STEP = 2.5;

    /** Subida de peso sugerida en tren superior y en ejercicios sin grupo claro. */
    public const UPPER_BODY_INCREMENT = 2.5;

    /** Subida de peso sugerida en pierna, glúteo e isquiotibiales: mueven más carga. */
    public const LOWER_BODY_INCREMENT = 5.0;

    /** Cuánta ayuda se quita (o se pone) de una vez en una máquina asistida. */
    public const ASSIST_STEP = 5.0;

    /** Grupos musculares a los que se aplica LOWER_BODY_INCREMENT. */
    private const LOWER_BODY_GROUPS = ['legs', 'glutes', 'hamstrings'];

    /** RPE máximo con el que una serie al tope del rango se considera «cómoda». */
    private const RPE_COMFORTABLE = 8.0;

    /** RPE a partir del cual una serie se considera «al límite», aunque llegara al tope. */
    private const RPE_AT_LIMIT = 9.5;

    /** Rango de repeticiones que se asume cuando el ejercicio no viene de una rutina. */
    private const DEFAULT_REPS_MIN = 8;
    private const DEFAULT_REPS_MAX = 12;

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

    /**
     * Sugiere la carga de hoy a partir de lo que hiciste la última vez en
     * ese ejercicio (progresión de doble factor: primero repeticiones,
     * luego peso). No usa IA: es una regla fija y explicable.
     *
     * Regla, en este orden:
     *   1. Sin sesión anterior con series de trabajo (o con peso 0, como
     *      en ejercicios a peso corporal) -> null: no hay nada que sugerir.
     *   2. El «peso de trabajo» es el mayor de las series de trabajo de la
     *      última sesión (las de calentamiento no cuentan).
     *   3. Si ALGUNA serie no llegó al mínimo del rango -> se repite el
     *      peso («consolida»).
     *   4. Si TODAS las series llegaron al máximo del rango:
     *        - con algún RPE >= 9,5 -> se repite el peso (llegaste, pero al límite);
     *        - con todos los RPE <= 8 (o sin anotar RPE) -> se SUBE el peso:
     *          +2,5 kg en tren superior, +5 kg en pierna, glúteo e isquios;
     *        - con RPE entre 8 y 9,5 -> se repite el peso una sesión más.
     *   5. En cualquier otro caso (dentro del rango pero sin llegar todas al
     *      máximo) -> se repite el peso y se busca el máximo de repeticiones.
     *
     * El rango de repeticiones sale del objetivo de la rutina; si el
     * ejercicio no está en una rutina se asume 8-12. El peso resultante se
     * redondea al múltiplo de LOAD_STEP.
     *
     * @param array<int, array<string, mixed>> $lastSets    series de la última sesión (weight_kg, reps, rpe, is_warmup)
     * @param array<string, mixed>|null        $target      fila de routine_exercises con target_reps_min/max, o null
     * @param string                           $muscleGroup clave de Exercise::MUSCLE_GROUPS
     * En una máquina asistida la regla es la misma, pero progresar es
     * QUITAR ayuda: weight_kg es la ayuda y la sugerencia lleva 'assisted'.
     *
     * @return array{weight_kg: float, reps_min: int, reps_max: int, reason: string, action: string, assisted?: bool}|null
     *         action es 'increase', 'repeat' o 'consolidate'
     */
    public static function suggestNextLoad(array $lastSets, ?array $target, string $muscleGroup): ?array
    {
        $workSets = array_values(array_filter($lastSets, static function (array $set): bool {
            return (int) ($set['is_warmup'] ?? 0) !== 1 && (int) ($set['reps'] ?? 0) > 0;
        }));

        if ($workSets === []) {
            return null;
        }

        $repsMin = max(1, (int) ($target['target_reps_min'] ?? self::DEFAULT_REPS_MIN));
        $repsMax = max($repsMin, (int) ($target['target_reps_max'] ?? self::DEFAULT_REPS_MAX));

        if (isset($workSets[0]['assist_kg'])) {
            return self::suggestNextAssist($workSets, $repsMin, $repsMax);
        }

        $topWeight = 0.0;
        foreach ($workSets as $set) {
            $topWeight = max($topWeight, (float) ($set['weight_kg'] ?? 0));
        }

        // Sin carga externa (peso corporal) la progresión por discos no aplica.
        if ($topWeight <= 0) {
            return null;
        }

        $allReachedMax = true;
        $anyBelowMin   = false;
        $anyAtLimit    = false;
        $allComfortable = true;

        foreach ($workSets as $set) {
            $reps = (int) $set['reps'];
            $rpe  = $set['rpe'] === null || $set['rpe'] === '' ? null : (float) $set['rpe'];

            if ($reps < $repsMin) {
                $anyBelowMin = true;
            }
            if ($reps < $repsMax) {
                $allReachedMax = false;
            }
            if ($rpe !== null && $rpe >= self::RPE_AT_LIMIT) {
                $anyAtLimit = true;
            }
            if ($rpe !== null && $rpe > self::RPE_COMFORTABLE) {
                $allComfortable = false;
            }
        }

        $weight = self::roundToPlate($topWeight, self::LOAD_STEP);

        if ($anyBelowMin) {
            return self::suggestion($weight, $repsMin, $repsMax, 'consolidate',
                'alguna serie se quedó corta: consolida este peso');
        }

        if ($allReachedMax) {
            if ($anyAtLimit) {
                return self::suggestion($weight, $repsMin, $repsMax, 'repeat',
                    'llegaste al máximo pero al límite (RPE ≥ 9,5): repite');
            }

            if ($allComfortable) {
                $increment = in_array($muscleGroup, self::LOWER_BODY_GROUPS, true)
                    ? self::LOWER_BODY_INCREMENT
                    : self::UPPER_BODY_INCREMENT;

                return self::suggestion(
                    self::roundToPlate($topWeight + $increment, self::LOAD_STEP),
                    $repsMin,
                    $repsMax,
                    'increase',
                    'subiste bien la última vez'
                );
            }

            return self::suggestion($weight, $repsMin, $repsMax, 'repeat',
                'llegaste al máximo con esfuerzo: repite y afianza');
        }

        return self::suggestion($weight, $repsMin, $repsMax, 'repeat',
            'estás en el rango: repite el peso y busca el máximo');
    }

    /**
     * La sugerencia en una máquina asistida: con todas las series al tope
     * y sin ir al límite se quita ayuda; si no, se repite. La referencia es
     * la serie con MENOS ayuda, que es la más dura.
     *
     * @param array<int, array<string, mixed>> $workSets
     * @return array<string, mixed>|null null si ya va sin ayuda
     */
    private static function suggestNextAssist(array $workSets, int $repsMin, int $repsMax): ?array
    {
        $assist = min(array_map(static fn (array $s): float => (float) ($s['assist_kg'] ?? 0), $workSets));

        if ($assist <= 0) {
            return null;
        }

        $reps = array_map(static fn (array $s): int => (int) $s['reps'], $workSets);
        $rpe  = max(array_map(static fn (array $s): float => (float) ($s['rpe'] ?? 0), $workSets));

        if (min($reps) < $repsMin) {
            $result = self::suggestion($assist, $repsMin, $repsMax, 'consolidate', 'alguna serie se quedó corta: repite con esta ayuda');
        } elseif (min($reps) >= $repsMax && $rpe <= self::RPE_COMFORTABLE) {
            $result = self::suggestion(max(0.0, $assist - self::ASSIST_STEP), $repsMin, $repsMax, 'increase', 'la última vez te salió bien: quita un poco de ayuda');
        } elseif (min($reps) >= $repsMax) {
            $result = self::suggestion($assist, $repsMin, $repsMax, 'repeat', 'llegaste al máximo con esfuerzo: repite y afianza');
        } else {
            $result = self::suggestion($assist, $repsMin, $repsMax, 'repeat', 'estás en el rango: repite la ayuda y busca el máximo');
        }

        return $result + ['assisted' => true];
    }

    /**
     * Da forma al array de sugerencia.
     *
     * @return array{weight_kg: float, reps_min: int, reps_max: int, reason: string, action: string}
     */
    private static function suggestion(float $weight, int $repsMin, int $repsMax, string $action, string $reason): array
    {
        return [
            'weight_kg' => $weight,
            'reps_min'  => $repsMin,
            'reps_max'  => $repsMax,
            'reason'    => $reason,
            'action'    => $action,
        ];
    }

    // =================================================================
    // cardio-y-salud: la recuperación manda sobre la progresión
    // =================================================================

    /**
     * Ajusta una sugerencia de carga según cómo has llegado hoy
     * (RecoveryService). Si la recuperación es baja:
     *
     *   - una subida se convierte en repetir el peso de la última vez;
     *   - y en cualquier caso se recorta un 5 % la carga sugerida,
     *     redondeando al disco de siempre.
     *
     * El motivo se reescribe para que se lea POR QUÉ («Has dormido 5 h:
     * hoy repite el peso»). Sin sueño anotado no se toca nada: no se
     * penaliza a nadie por no haber rellenado un formulario.
     *
     * @param array{weight_kg: float, reps_min: int, reps_max: int, reason: string, action: string}|null $suggestion
     * @param array<string, mixed> $recovery lo que devuelve RecoveryService::score()
     * @return array{weight_kg: float, reps_min: int, reps_max: int, reason: string, action: string}|null
     */
    public static function applyRecovery(?array $suggestion, array $recovery): ?array
    {
        if ($suggestion === null || empty($recovery['has_data']) || empty($recovery['lower_load'])) {
            return $suggestion;
        }

        // En una máquina asistida, aflojar es poner más ayuda.
        if (!empty($suggestion['assisted'])) {
            $suggestion['weight_kg'] += self::ASSIST_STEP;
            $suggestion['action']     = 'repeat';
            $suggestion['reason']     = str_replace('repite el peso', 'sin quitar ayuda', self::recoveryReason($recovery));
            $suggestion['recovery']   = true;

            return $suggestion;
        }

        $reduced = self::roundToPlate(
            $suggestion['weight_kg'] * (1 - RecoveryService::LOAD_REDUCTION),
            self::LOAD_STEP
        );

        // Nunca por debajo de un disco: si el peso ya era mínimo, se deja.
        $suggestion['weight_kg'] = max(self::LOAD_STEP, $reduced);
        $suggestion['action']    = $suggestion['action'] === 'increase' ? 'repeat' : $suggestion['action'];
        $suggestion['reason']    = self::recoveryReason($recovery);
        $suggestion['recovery']  = true;

        return $suggestion;
    }

    /** El «por qué» de un recorte por recuperación, en una frase. */
    private static function recoveryReason(array $recovery): string
    {
        $hours = $recovery['sleep_hours'] ?? null;

        if ($hours !== null) {
            return 'has dormido ' . format_number((float) $hours, 1) . ' h: hoy repite el peso';
        }

        return 'hoy llegas justo de recuperación: repite el peso';
    }
}

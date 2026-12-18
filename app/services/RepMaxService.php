<?php
/**
 * Fuerzalia - Mejores marcas por número de repeticiones («Mis máximos»).
 *
 * Para cada ejercicio con series apuntadas, el peso más alto levantado a
 * 1, 3, 5, 8, 10 y 12 repeticiones. Sale de las series reales, sin
 * fórmulas: una serie de más repeticiones también cuenta para menos. Si
 * has hecho 100 kg × 5, tu marca a 3 repeticiones es como poco 100 kg
 * (podías hacer 3, porque hiciste 5); a 8 no cuenta.
 *
 * RepRecordService guarda los récords rm1/rm3/rm5/rm10 que se celebran al
 * acabar un entreno; esto es la tabla completa para consultar, y no
 * guarda nada: se calcula al vuelo desde workout_sets.
 *
 * El cálculo (fromSets) es una función pura y se prueba sola.
 */

declare(strict_types=1);

final class RepMaxService
{
    /** Columnas de la tabla: repeticiones. */
    public const REPS = [1, 3, 5, 8, 10, 12];

    /**
     * Mejor serie para cada número de repeticiones.
     *
     * No cuentan las series de calentamiento ni las de peso 0 (a peso
     * corporal el «máximo» sería siempre el mismo y no dice nada). Si dos
     * series empatan en peso, se queda la que llegó antes en la lista; con
     * la lista ordenada por fecha, es la primera vez que lo conseguiste.
     *
     * @param array<int, array<string, mixed>> $sets series con weight_kg, reps,
     *        is_warmup y, si se quiere la fecha, session_date
     * @return array<int, array{weight:float, reps:int, date:string|null}|null>
     *         repeticiones => mejor serie (null si no hay ninguna que llegue)
     */
    public static function fromSets(array $sets): array
    {
        $best = array_fill_keys(self::REPS, null);

        foreach ($sets as $set) {
            if ((int) ($set['is_warmup'] ?? 0) === 1) {
                continue;
            }

            $weight = round((float) ($set['weight_kg'] ?? 0), 2);
            $reps   = (int) ($set['reps'] ?? 0);

            if ($weight <= 0 || $reps <= 0) {
                continue;
            }

            $date = isset($set['session_date']) && $set['session_date'] !== ''
                ? substr((string) $set['session_date'], 0, 10)
                : null;

            foreach (self::REPS as $target) {
                if ($reps < $target) {
                    // REPS va de menos a más: las siguientes tampoco llegan.
                    break;
                }

                if ($best[$target] === null || $weight > $best[$target]['weight']) {
                    $best[$target] = ['weight' => $weight, 'reps' => $reps, 'date' => $date];
                }
            }
        }

        return $best;
    }

    /** ¿Hay al menos una marca en la tabla? */
    public static function hasAny(array $best): bool
    {
        foreach ($best as $mark) {
            if ($mark !== null) {
                return true;
            }
        }

        return false;
    }

    /** «1 vez», «3 veces»… para la cabecera de cada columna. */
    public static function repsLabel(int $reps): string
    {
        return $reps === 1 ? '1 vez' : $reps . ' veces';
    }

    /** Peso sin ceros de sobra: «100 kg», «102,5 kg», «61,25 kg». */
    public static function formatKg(float $weight): string
    {
        $weight = round($weight, 2);

        if (abs($weight - round($weight)) < 0.001) {
            $decimals = 0;
        } elseif (abs($weight * 10 - round($weight * 10)) < 0.001) {
            $decimals = 1;
        } else {
            $decimals = 2;
        }

        return number_format($weight, $decimals, ',', '.') . ' kg';
    }

    // =================================================================
    // Base de datos
    // =================================================================

    /**
     * Tabla de marcas de todos los ejercicios del usuario con datos, del
     * que entrenó más recientemente al que menos.
     *
     * La consulta ya agrupa por (ejercicio, repeticiones, peso) con la
     * primera fecha en que se hizo: así llegan unos cientos de filas como
     * mucho aunque el historial tenga miles de series.
     *
     * @return array<int, array{exercise_id:int, name:string, last_date:string, best:array<int, array{weight:float, reps:int, date:string|null}|null>}>
     */
    public static function forUser(int $userId): array
    {
        $rows = Database::fetchAll(
            "SELECT ws.exercise_id, e.name, ws.reps, ws.weight_kg,
                    MIN(s.session_date) AS session_date,
                    MAX(s.session_date) AS last_date
             FROM workout_sets ws
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             INNER JOIN exercises e        ON e.id = ws.exercise_id
             WHERE ws.user_id = ? AND s.user_id = ?
               AND ws.is_warmup = 0 AND ws.reps > 0 AND ws.weight_kg > 0
               AND s.kind = 'strength'
             GROUP BY ws.exercise_id, e.name, ws.reps, ws.weight_kg
             ORDER BY session_date ASC",
            [$userId, $userId]
        );

        $byExercise = [];

        foreach ($rows as $row) {
            $id = (int) $row['exercise_id'];

            if (!isset($byExercise[$id])) {
                $byExercise[$id] = [
                    'exercise_id' => $id,
                    'name'        => (string) $row['name'],
                    'last_date'   => (string) $row['last_date'],
                    'sets'        => [],
                ];
            }

            if ((string) $row['last_date'] > $byExercise[$id]['last_date']) {
                $byExercise[$id]['last_date'] = (string) $row['last_date'];
            }

            $byExercise[$id]['sets'][] = $row;
        }

        $result = [];

        foreach ($byExercise as $exercise) {
            $best = self::fromSets($exercise['sets']);

            if (!self::hasAny($best)) {
                continue;
            }

            $result[] = [
                'exercise_id' => $exercise['exercise_id'],
                'name'        => $exercise['name'],
                'last_date'   => $exercise['last_date'],
                'best'        => $best,
            ];
        }

        usort($result, static function (array $a, array $b): int {
            return [$b['last_date'], $a['name']] <=> [$a['last_date'], $b['name']];
        });

        return $result;
    }
}

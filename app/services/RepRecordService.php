<?php
/**
 * Fuerzalia - Récords por rango de repeticiones (entrenar-mejor).
 *
 * Además del peso máximo y del 1RM estimado, aquí se calculan los récords
 * REALES por rango: cuál es el peso más alto que has levantado a 1, 3, 5 y
 * 10 repeticiones o más. No hay fórmula de por medio: si has hecho 100 kg
 * × 6, eso cuenta para tu 5RM (porque 6 ≥ 5) y también para el 3RM y el
 * 1RM, pero no para el 10RM.
 *
 * Es la marca que la gente entiende sin explicaciones: «mi cinco de press
 * banca son 90 kg». Se guardan en personal_records con kind rm1, rm3, rm5
 * y rm10 para no tener que recorrer todo el historial cada vez.
 *
 * El cálculo (fromSets) es una función pura y se prueba sola.
 */

declare(strict_types=1);

final class RepRecordService
{
    /** Repeticiones de cada rango => kind con el que se guarda. */
    public const RANGES = [
        1  => 'rm1',
        3  => 'rm3',
        5  => 'rm5',
        10 => 'rm10',
    ];

    /** Etiquetas para la interfaz. */
    public const LABELS = [
        'rm1'  => 'Máximo a 1 repetición',
        'rm3'  => 'Máximo a 3 repeticiones',
        'rm5'  => 'Máximo a 5 repeticiones',
        'rm10' => 'Máximo a 10 repeticiones',
    ];

    /**
     * Mejor peso levantado a N repeticiones o más, por cada rango.
     *
     * No cuentan las series de calentamiento, ni las de peso 0 (ejercicios
     * a peso corporal: ahí el récord sería siempre el mismo y no dice nada).
     *
     * @param array<int, array<string, mixed>> $sets series con weight_kg, reps, is_warmup
     * @return array<string, float> kind => peso, solo con los rangos que tengan marca
     */
    public static function fromSets(array $sets): array
    {
        $best = [];

        foreach ($sets as $set) {
            if ((int) ($set['is_warmup'] ?? 0) === 1) {
                continue;
            }

            $weight = (float) ($set['weight_kg'] ?? 0);
            $reps   = (int) ($set['reps'] ?? 0);

            if ($weight <= 0 || $reps <= 0) {
                continue;
            }

            foreach (self::RANGES as $minReps => $kind) {
                if ($reps < $minReps) {
                    continue;
                }

                if (!isset($best[$kind]) || $weight > $best[$kind]) {
                    $best[$kind] = round($weight, 2);
                }
            }
        }

        return $best;
    }

    /**
     * Rangos en los que las series nuevas superan a las marcas anteriores.
     *
     * @param array<string, float> $current  salida de fromSets() de la sesión
     * @param array<string, float> $previous salida de fromSets() del historial anterior
     * @return array<string, float> kind => peso nuevo
     */
    public static function improvements(array $current, array $previous): array
    {
        $nuevos = [];

        foreach (self::RANGES as $kind) {
            if (!isset($current[$kind])) {
                continue;
            }

            // La primera vez que se hace un ejercicio no es un récord: no
            // había nada con qué compararlo.
            if (!isset($previous[$kind])) {
                continue;
            }

            if ($current[$kind] > $previous[$kind]) {
                $nuevos[$kind] = $current[$kind];
            }
        }

        return $nuevos;
    }

    /** Etiqueta legible de un kind de rango («5RM real»). */
    public static function label(string $kind): string
    {
        return self::LABELS[$kind] ?? $kind;
    }

    /** ¿Este kind es un récord por rango de repeticiones? */
    public static function isRangeKind(string $kind): bool
    {
        return isset(self::LABELS[$kind]);
    }

    // =================================================================
    // Base de datos
    // =================================================================

    /**
     * Detecta y guarda los récords por rango de una sesión ya cerrada.
     * Se puede llamar varias veces: PersonalRecord::clearSession() ya ha
     * borrado antes lo que dejó esta misma sesión.
     *
     * @return array<int, array{exercise_id:int, kind:string, value:float}>
     */
    public static function detectForSession(int $userId, int $sessionId): array
    {
        $session = Database::fetch(
            'SELECT session_date, finished_at FROM workout_sessions WHERE id = ? AND user_id = ? LIMIT 1',
            [$sessionId, $userId]
        );

        if ($session === null) {
            return [];
        }

        $achievedAt = (string) ($session['finished_at'] ?: ($session['session_date'] . ' 12:00:00'));

        $rows = Database::fetchAll(
            'SELECT exercise_id, weight_kg, reps, is_warmup FROM workout_sets
             WHERE session_id = ? AND user_id = ?',
            [$sessionId, $userId]
        );

        $porEjercicio = [];
        foreach ($rows as $row) {
            $porEjercicio[(int) $row['exercise_id']][] = $row;
        }

        $guardados = [];

        foreach ($porEjercicio as $exerciseId => $sets) {
            $actuales  = self::fromSets($sets);
            $anteriores = self::previousBests($userId, $exerciseId, $sessionId);

            foreach (self::improvements($actuales, $anteriores) as $kind => $value) {
                PersonalRecord::add($userId, $exerciseId, $kind, $value, $sessionId, $achievedAt);
                $guardados[] = ['exercise_id' => $exerciseId, 'kind' => $kind, 'value' => $value];
            }
        }

        return $guardados;
    }

    /**
     * Mejores marcas por rango del usuario en un ejercicio, calculadas
     * desde workout_sets (que es la fuente de verdad).
     *
     * @return array<string, float>
     */
    public static function previousBests(int $userId, int $exerciseId, ?int $excludeSessionId = null): array
    {
        $sql = 'SELECT weight_kg, reps, is_warmup FROM workout_sets
                WHERE user_id = ? AND exercise_id = ? AND is_warmup = 0 AND reps > 0';

        $params = [$userId, $exerciseId];

        if ($excludeSessionId !== null) {
            $sql     .= ' AND session_id <> ?';
            $params[] = $excludeSessionId;
        }

        return self::fromSets(Database::fetchAll($sql, $params));
    }

    /**
     * Récords por rango de un ejercicio para enseñarlos en pantalla, con
     * la fecha en que se consiguieron si consta en personal_records.
     *
     * @return array<int, array{kind:string, label:string, reps:int, value:float, achieved_at:string|null}>
     */
    public static function forExercise(int $userId, int $exerciseId): array
    {
        $valores = self::previousBests($userId, $exerciseId);

        if ($valores === []) {
            return [];
        }

        $fechas = [];
        foreach (Database::fetchAll(
            'SELECT kind, MAX(achieved_at) AS achieved_at, MAX(value) AS value
             FROM personal_records
             WHERE user_id = ? AND exercise_id = ? AND kind IN (' . "'rm1','rm3','rm5','rm10'" . ')
             GROUP BY kind',
            [$userId, $exerciseId]
        ) as $row) {
            $fechas[(string) $row['kind']] = (string) $row['achieved_at'];
        }

        $salida = [];

        foreach (self::RANGES as $reps => $kind) {
            if (!isset($valores[$kind])) {
                continue;
            }

            $salida[] = [
                'kind'        => $kind,
                'label'       => self::label($kind),
                'reps'        => $reps,
                'value'       => $valores[$kind],
                'achieved_at' => $fechas[$kind] ?? null,
            ];
        }

        return $salida;
    }

    /**
     * Récords por rango de TODOS los ejercicios del usuario, en una sola
     * consulta. Lo usa el catálogo de ejercicios, que si no tendría que
     * hacer una consulta por fila.
     *
     * @return array<int, array<int, array{kind:string, label:string, reps:int, value:float}>>
     *         exercise_id => lista de récords
     */
    public static function mapForUser(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT exercise_id,
                    MAX(CASE WHEN reps >= 1  THEN weight_kg END) AS rm1,
                    MAX(CASE WHEN reps >= 3  THEN weight_kg END) AS rm3,
                    MAX(CASE WHEN reps >= 5  THEN weight_kg END) AS rm5,
                    MAX(CASE WHEN reps >= 10 THEN weight_kg END) AS rm10
             FROM workout_sets
             WHERE user_id = ? AND is_warmup = 0 AND reps > 0 AND weight_kg > 0
             GROUP BY exercise_id',
            [$userId]
        );

        $mapa = [];

        foreach ($rows as $row) {
            $lista = [];

            foreach (self::RANGES as $reps => $kind) {
                if ($row[$kind] === null) {
                    continue;
                }

                $lista[] = [
                    'kind'  => $kind,
                    'label' => self::label($kind),
                    'reps'  => $reps,
                    'value' => round((float) $row[$kind], 2),
                ];
            }

            if ($lista !== []) {
                $mapa[(int) $row['exercise_id']] = $lista;
            }
        }

        return $mapa;
    }
}

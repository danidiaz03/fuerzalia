<?php
/**
 * Fuerzalia - Series registradas en un entrenamiento.
 *
 * user_id está desnormalizado en esta tabla a propósito: las gráficas
 * y los récords consultan por usuario y ejercicio, y así se resuelven
 * con el índice (user_id, exercise_id, created_at) sin JOIN.
 */

declare(strict_types=1);

final class WorkoutSet extends Model
{
    protected static string $table = 'workout_sets';

    /**
     * Registra una serie. Calcula el 1RM estimado en el momento de guardar.
     *
     * En una máquina asistida (exercises.is_assisted) los kilos que llegan
     * son la ayuda: van a assist_kg y el peso queda a 0, como en un
     * ejercicio a peso corporal. Así no suman volumen ni dan récords.
     *
     * @return int ID de la serie creada
     */
    public static function add(
        int $sessionId,
        int $userId,
        int $exerciseId,
        float $weightKg,
        int $reps,
        ?float $rpe = null,
        bool $isWarmup = false,
        ?string $notes = null
    ): int {
        $setNumber = (int) Database::value(
            'SELECT COALESCE(MAX(set_number), 0) + 1
             FROM workout_sets WHERE session_id = ? AND exercise_id = ?',
            [$sessionId, $exerciseId]
        );

        $assist = null;
        if (Exercise::isAssisted($exerciseId)) {
            $assist   = round(max(0.0, $weightKg), 2);
            $weightKg = 0.0;
        }

        // Las series de calentamiento no generan récord.
        $oneRm = $isWarmup ? null : StrengthCalculator::epley1rm($weightKg, $reps);

        return Database::insert('workout_sets', [
            'session_id'    => $sessionId,
            'exercise_id'   => $exerciseId,
            'user_id'       => $userId,
            'set_number'    => $setNumber,
            'weight_kg'     => round($weightKg, 2),
            'assist_kg'     => $assist,
            'reps'          => $reps,
            'rpe'           => $rpe,
            'is_warmup'     => $isWarmup ? 1 : 0,
            'estimated_1rm' => $oneRm,
            'notes'         => $notes === null ? null : mb_substr($notes, 0, 255),
        ]);
    }

    /**
     * Los kilos que apuntó la persona en la serie: la ayuda si la máquina
     * es asistida; si no, el peso.
     *
     * @param array<string, mixed> $set
     */
    public static function enteredKg(array $set): float
    {
        return (float) ($set['assist_kg'] ?? $set['weight_kg'] ?? 0);
    }

    /**
     * «80 kg», o «20 kg de ayuda» en una máquina asistida.
     *
     * @param array<string, mixed> $set
     */
    public static function loadLabel(array $set): string
    {
        return format_number(self::enteredKg($set), 1) . ' kg' . (isset($set['assist_kg']) ? ' de ayuda' : '');
    }

    /**
     * Series de un ejercicio dentro de una sesión.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forSessionExercise(int $sessionId, int $exerciseId, int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM workout_sets
             WHERE session_id = ? AND exercise_id = ? AND user_id = ?
             ORDER BY set_number ASC, id ASC',
            [$sessionId, $exerciseId, $userId]
        );
    }

    /**
     * Qué hizo el usuario la última vez en ese ejercicio, en una sesión
     * distinta de la actual. Es lo que se muestra al registrar la serie.
     *
     * @return array{date:string, session_id:int, sets:array<int, array<string, mixed>>}|null
     */
    public static function lastPerformance(int $userId, int $exerciseId, ?int $excludeSessionId = null): ?array
    {
        $sql = 'SELECT ws.session_id, s.session_date
                FROM workout_sets ws
                INNER JOIN workout_sessions s ON s.id = ws.session_id
                WHERE ws.user_id = ? AND ws.exercise_id = ? AND ws.is_warmup = 0';

        $params = [$userId, $exerciseId];

        if ($excludeSessionId !== null) {
            $sql     .= ' AND ws.session_id <> ?';
            $params[] = $excludeSessionId;
        }

        $sql .= ' ORDER BY s.session_date DESC, ws.id DESC LIMIT 1';

        $last = Database::fetch($sql, $params);

        if ($last === null) {
            return null;
        }

        $sets = Database::fetchAll(
            'SELECT set_number, weight_kg, assist_kg, reps, rpe, estimated_1rm
             FROM workout_sets
             WHERE session_id = ? AND exercise_id = ? AND is_warmup = 0
             ORDER BY set_number ASC',
            [$last['session_id'], $exerciseId]
        );

        return [
            'date'       => (string) $last['session_date'],
            'session_id' => (int) $last['session_id'],
            'sets'       => $sets,
        ];
    }

    /**
     * Lo que más has mejorado: por ejercicio, la mejor fuerza estimada del
     * primer día que lo hiciste frente a la mejor de siempre. Es lo que
     * enseña «Tu mayor avance» en Progreso.
     *
     * @return array<int, array{exercise_id:int, name:string, from:float, to:float, since:string, percent:float}>
     */
    public static function biggestGains(int $userId, int $limit = 3): array
    {
        $rows = Database::fetchAll(
            'SELECT ws.exercise_id, e.name, MAX(ws.estimated_1rm) AS best, MIN(s.session_date) AS since
             FROM workout_sets ws
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             INNER JOIN exercises e ON e.id = ws.exercise_id
             WHERE ws.user_id = ? AND ws.is_warmup = 0 AND ws.estimated_1rm IS NOT NULL
             GROUP BY ws.exercise_id, e.name',
            [$userId]
        );

        $gains = [];

        foreach ($rows as $row) {
            $first = (float) Database::value(
                'SELECT MAX(ws.estimated_1rm)
                 FROM workout_sets ws INNER JOIN workout_sessions s ON s.id = ws.session_id
                 WHERE ws.user_id = ? AND ws.exercise_id = ? AND ws.is_warmup = 0
                   AND ws.estimated_1rm IS NOT NULL AND s.session_date = ?',
                [$userId, (int) $row['exercise_id'], (string) $row['since']]
            );
            $best = (float) $row['best'];

            if ($first <= 0 || $best - $first < 0.5) {
                continue;
            }

            $gains[] = [
                'exercise_id' => (int) $row['exercise_id'],
                'name'        => (string) $row['name'],
                'from'        => round($first, 1),
                'to'          => round($best, 1),
                'since'       => (string) $row['since'],
                'percent'     => round(($best - $first) / $first * 100, 1),
            ];
        }

        usort($gains, static fn (array $a, array $b): int => $b['percent'] <=> $a['percent']);

        return array_slice($gains, 0, max(1, $limit));
    }

    /**
     * Récords personales: mejor 1RM estimado de cada ejercicio.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function personalRecords(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return Database::fetchAll(
            'SELECT ws.exercise_id,
                    e.name AS exercise_name,
                    e.muscle_group,
                    MAX(ws.estimated_1rm) AS best_1rm,
                    MAX(ws.weight_kg)     AS top_weight,
                    MAX(s.session_date)   AS last_date
             FROM workout_sets ws
             INNER JOIN exercises e        ON e.id = ws.exercise_id
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ? AND ws.is_warmup = 0 AND ws.estimated_1rm IS NOT NULL
             GROUP BY ws.exercise_id, e.name, e.muscle_group
             ORDER BY best_1rm DESC
             LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * Récords conseguidos recientemente (para el dashboard).
     * Un récord "reciente" es aquel cuyo mejor 1RM se logró en los últimos N días.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentRecords(int $userId, int $days = 30, int $limit = 5): array
    {
        $days  = max(1, min(365, $days));
        $limit = max(1, min(50, $limit));

        return Database::fetchAll(
            'SELECT e.name AS exercise_name,
                    ws.estimated_1rm,
                    ws.weight_kg,
                    ws.reps,
                    s.session_date
             FROM workout_sets ws
             INNER JOIN exercises e        ON e.id = ws.exercise_id
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ?
               AND ws.is_warmup = 0
               AND ws.estimated_1rm IS NOT NULL
               AND s.session_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
               AND ws.estimated_1rm = (
                    SELECT MAX(w2.estimated_1rm) FROM workout_sets w2
                    WHERE w2.user_id = ws.user_id AND w2.exercise_id = ws.exercise_id
               )
             GROUP BY e.name, ws.estimated_1rm, ws.weight_kg, ws.reps, s.session_date
             ORDER BY s.session_date DESC
             LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * Evolución de un ejercicio: mejor 1RM y mejor peso por sesión.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function exerciseProgress(int $userId, int $exerciseId, int $days = 365): array
    {
        $days = max(7, min(1825, $days));

        return Database::fetchAll(
            'SELECT s.session_date,
                    MAX(ws.estimated_1rm) AS best_1rm,
                    MAX(ws.weight_kg)     AS top_weight,
                    MIN(ws.assist_kg)     AS least_assist,
                    SUM(ws.weight_kg * ws.reps) AS volume,
                    SUM(ws.reps)          AS total_reps
             FROM workout_sets ws
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ? AND ws.exercise_id = ? AND ws.is_warmup = 0
               AND s.session_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
             GROUP BY s.session_date
             ORDER BY s.session_date ASC',
            [$userId, $exerciseId]
        );
    }

    /**
     * Volumen semanal total (kg levantados por semana ISO).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function weeklyVolume(int $userId, int $weeks = 12): array
    {
        $weeks = max(2, min(104, $weeks));

        return Database::fetchAll(
            'SELECT YEARWEEK(s.session_date, 3) AS year_week,
                    MIN(s.session_date)         AS week_start,
                    SUM(ws.weight_kg * ws.reps) AS volume,
                    COUNT(DISTINCT s.id)        AS sessions,
                    COUNT(*)                    AS total_sets
             FROM workout_sets ws
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ? AND ws.is_warmup = 0
               AND s.session_date >= (CURDATE() - INTERVAL ' . ($weeks * 7) . ' DAY)
             GROUP BY YEARWEEK(s.session_date, 3)
             ORDER BY year_week ASC',
            [$userId]
        );
    }

    /**
     * Volumen por grupo muscular en las últimas semanas.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function volumeByMuscleGroup(int $userId, int $days = 28): array
    {
        $days = max(7, min(365, $days));

        return Database::fetchAll(
            'SELECT e.muscle_group,
                    SUM(ws.weight_kg * ws.reps) AS volume,
                    COUNT(*) AS total_sets
             FROM workout_sets ws
             INNER JOIN exercises e        ON e.id = ws.exercise_id
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ? AND ws.is_warmup = 0
               AND s.session_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
             GROUP BY e.muscle_group
             ORDER BY volume DESC',
            [$userId]
        );
    }

    /**
     * Totales de un periodo, para el coach semanal: sesiones, días
     * distintos, series efectivas y volumen. Las sesiones sin series
     * también cuentan (LEFT JOIN).
     *
     * @return array{sessions:int, days:int, sets:int, volume:float}
     */
    public static function periodTotals(int $userId, int $days = 7): array
    {
        $days = max(1, min(365, $days));

        $row = Database::fetch(
            'SELECT COUNT(DISTINCT s.id)                  AS sessions,
                    COUNT(DISTINCT s.session_date)        AS days,
                    COUNT(ws.id)                          AS `sets`,
                    COALESCE(SUM(ws.weight_kg * ws.reps), 0) AS volume
             FROM workout_sessions s
             LEFT JOIN workout_sets ws ON ws.session_id = s.id AND ws.is_warmup = 0
             WHERE s.user_id = ?
               AND s.session_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)',
            [$userId]
        );

        return [
            'sessions' => (int) ($row['sessions'] ?? 0),
            'days'     => (int) ($row['days'] ?? 0),
            'sets'     => (int) ($row['sets'] ?? 0),
            'volume'   => (float) ($row['volume'] ?? 0),
        ];
    }

    /**
     * Días distintos y series efectivas por grupo muscular en un periodo.
     *
     * @return array<int, array{muscle_group:string, days:int, sets:int}>
     */
    public static function daysByMuscleGroup(int $userId, int $days = 7): array
    {
        $days = max(1, min(365, $days));

        $rows = Database::fetchAll(
            'SELECT e.muscle_group,
                    COUNT(DISTINCT s.session_date) AS days,
                    COUNT(*)                       AS `sets`
             FROM workout_sets ws
             INNER JOIN exercises e        ON e.id = ws.exercise_id
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ? AND ws.is_warmup = 0
               AND s.session_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
             GROUP BY e.muscle_group
             ORDER BY days DESC, `sets` DESC',
            [$userId]
        );

        return array_map(static fn (array $row): array => [
            'muscle_group' => (string) $row['muscle_group'],
            'days'         => (int) $row['days'],
            'sets'         => (int) $row['sets'],
        ], $rows);
    }

    /**
     * Volumen total y número de series de los últimos N días (ventana
     * corrida, no semana de calendario). Lo usa la tarjeta de «Compartir
     * mi semana».
     *
     * @return array{volume: float, sets: int}
     */
    public static function volumeAndSetsLastDays(int $userId, int $days = 7): array
    {
        $days = max(1, min(365, $days));

        $row = Database::fetch(
            'SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0) AS volume,
                    COUNT(*) AS total_sets
             FROM workout_sets ws
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ? AND ws.is_warmup = 0
               AND s.session_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)',
            [$userId]
        );

        return [
            'volume' => (float) ($row['volume'] ?? 0),
            'sets'   => (int) ($row['total_sets'] ?? 0),
        ];
    }

    /**
     * Ejercicios que el usuario ha entrenado alguna vez.
     * Alimenta el desplegable de la pantalla de progreso.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function trainedExercises(int $userId): array
    {
        return Database::fetchAll(
            'SELECT DISTINCT e.id, e.name, e.muscle_group
             FROM workout_sets ws
             INNER JOIN exercises e ON e.id = ws.exercise_id
             WHERE ws.user_id = ?
             ORDER BY e.name ASC',
            [$userId]
        );
    }

    /**
     * Borra una serie propia y renumera las que quedan.
     *
     * Nombre propio en lugar de sobrescribir Model::deleteForUser():
     * el padre devuelve int y PHP no permite estrechar el tipo a bool.
     */
    public static function deleteOwned(int $id, int $userId): bool
    {
        $set = Database::fetch(
            'SELECT * FROM workout_sets WHERE id = ? AND user_id = ? LIMIT 1',
            [$id, $userId]
        );

        if ($set === null) {
            return false;
        }

        Database::transaction(static function () use ($set): void {
            Database::delete('workout_sets', ['id' => $set['id']]);

            // Renumeramos para que no queden huecos (1, 2, 4 -> 1, 2, 3).
            Database::query(
                'UPDATE workout_sets SET set_number = set_number - 1
                 WHERE session_id = ? AND exercise_id = ? AND set_number > ?',
                [$set['session_id'], $set['exercise_id'], $set['set_number']]
            );
        });

        return true;
    }
}

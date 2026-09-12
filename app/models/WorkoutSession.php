<?php
/**
 * Fuerzalia - Sesiones de entrenamiento realizadas.
 */

declare(strict_types=1);

final class WorkoutSession extends Model
{
    protected static string $table = 'workout_sessions';

    /**
     * Crea una sesión. routine_day_id puede ser null (entreno libre).
     */
    public static function start(int $userId, ?int $routineDayId, string $date, ?string $title = null): int
    {
        return Database::insert('workout_sessions', [
            'user_id'        => $userId,
            'routine_day_id' => $routineDayId,
            'session_date'   => $date,
            'started_at'     => date('Y-m-d H:i:s'),
            'title'          => $title === null ? null : mb_substr($title, 0, 120),
        ]);
    }

    /**
     * Sesión abierta de hoy, si la hay (para no crear dos por error).
     *
     * @return array<string, mixed>|null
     */
    public static function openToday(int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM workout_sessions
             WHERE user_id = ? AND session_date = CURDATE() AND finished_at IS NULL
             ORDER BY id DESC LIMIT 1',
            [$userId]
        );
    }

    /**
     * Sesión con sus series ya agrupadas por ejercicio.
     *
     * @return array<string, mixed>|null
     */
    public static function withSets(int $id, int $userId): ?array
    {
        $session = Database::fetch(
            'SELECT s.*, d.name AS day_name, r.name AS routine_name, r.id AS routine_id
             FROM workout_sessions s
             LEFT JOIN routine_days d ON d.id = s.routine_day_id
             LEFT JOIN routines r     ON r.id = d.routine_id
             WHERE s.id = ? AND s.user_id = ?
             LIMIT 1',
            [$id, $userId]
        );

        if ($session === null) {
            return null;
        }

        $sets = Database::fetchAll(
            'SELECT ws.*, e.name AS exercise_name, e.muscle_group, e.equipment, e.media_url
             FROM workout_sets ws
             INNER JOIN exercises e ON e.id = ws.exercise_id
             WHERE ws.session_id = ?
             ORDER BY ws.exercise_id ASC, ws.set_number ASC, ws.id ASC',
            [$id]
        );

        // Agrupamos por ejercicio conservando el orden de aparición.
        $byExercise = [];
        foreach ($sets as $set) {
            $key = (int) $set['exercise_id'];

            if (!isset($byExercise[$key])) {
                $byExercise[$key] = [
                    'exercise_id'   => $key,
                    'exercise_name' => $set['exercise_name'],
                    'muscle_group'  => $set['muscle_group'],
                    'sets'          => [],
                ];
            }

            $byExercise[$key]['sets'][] = $set;
        }

        $session['exercises'] = array_values($byExercise);
        $session['summary']   = StrengthCalculator::summarize($sets);

        return $session;
    }

    /**
     * Historial de sesiones con su resumen (series, volumen).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function history(int $userId, int $limit = 30, int $offset = 0): array
    {
        // Enteros acotados: nunca texto del usuario dentro del SQL.
        $limit  = max(1, min(100, $limit));
        $offset = max(0, min(100000, $offset));

        return Database::fetchAll(
            'SELECT s.*,
                    d.name AS day_name,
                    r.name AS routine_name,
                    (SELECT COUNT(*) FROM workout_sets ws
                      WHERE ws.session_id = s.id AND ws.is_warmup = 0) AS sets_count,
                    (SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0) FROM workout_sets ws
                      WHERE ws.session_id = s.id AND ws.is_warmup = 0) AS volume
             FROM workout_sessions s
             LEFT JOIN routine_days d ON d.id = s.routine_day_id
             LEFT JOIN routines r     ON r.id = d.routine_id
             WHERE s.user_id = ?
             ORDER BY s.session_date DESC, s.id DESC
             LIMIT ' . $limit . ' OFFSET ' . $offset,
            [$userId]
        );
    }

    /** Número total de sesiones del usuario. */
    public static function totalFor(int $userId): int
    {
        // entrenar-mejor: las sesiones de movilidad no cuentan como
        // entrenos de fuerza.
        return (int) Database::value(
            'SELECT COUNT(*) FROM workout_sessions WHERE user_id = ? AND kind = ' . "'strength'",
            [$userId]
        );
    }

    /** Sesiones de los últimos N días. */
    public static function countLastDays(int $userId, int $days = 7): int
    {
        $days = max(1, min(365, $days));

        return (int) Database::value(
            'SELECT COUNT(*) FROM workout_sessions
             WHERE user_id = ? AND kind = ' . "'strength'" . '
               AND session_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)',
            [$userId]
        );
    }

    /** Marca la sesión como terminada. */
    public static function finish(int $id, int $userId, ?string $notes = null): bool
    {
        return Database::update(
            'workout_sessions',
            ['finished_at' => date('Y-m-d H:i:s'), 'notes' => $notes],
            ['id' => $id, 'user_id' => $userId]
        ) > 0;
    }

    /** Reabre una sesión ya finalizada para seguir añadiendo series. */
    public static function reopen(int $id, int $userId): bool
    {
        return Database::update(
            'workout_sessions',
            ['finished_at' => null],
            ['id' => $id, 'user_id' => $userId]
        ) > 0;
    }

    /**
     * Duración en minutos, o null si no ha terminado.
     *
     * @param array<string, mixed> $session
     */
    public static function durationMinutes(array $session): ?int
    {
        if (empty($session['started_at']) || empty($session['finished_at'])) {
            return null;
        }

        $start = strtotime((string) $session['started_at']);
        $end   = strtotime((string) $session['finished_at']);

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        return (int) round(($end - $start) / 60);
    }
}

<?php
/**
 * Fuerzalia - «Hoy»: qué toca hoy y cómo va la semana, en una sola respuesta.
 *
 * Es lo que pinta la tarjeta de arriba del inicio. La idea es que al abrir
 * la aplicación se vea una sola cosa que hacer (el entreno que toca, el que
 * está a medias o, si ya está hecho, la enhorabuena) y, debajo, la semana
 * y los tres objetivos del día (entreno, comida, agua) como anillos.
 *
 * Todo sale de tablas que ya existen; aquí solo se resume.
 */

declare(strict_types=1);

final class TodayService
{
    /** Segundos que se cuentan por serie además del descanso, para estimar la duración. */
    private const SECONDS_PER_SET = 40;

    /** Días de la semana en una letra, de lunes a domingo. */
    private const WEEK_LETTERS = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];

    /**
     * @param array<string, float> $todayTotals totales de comida de hoy (kcal…)
     * @param array{ml:int, goal:int, percent:float, has_entries:bool} $water
     * @return array<string, mixed>
     */
    public static function forUser(int $userId, int $targetKcal, array $todayTotals, array $water): array
    {
        $workout = self::workout($userId);
        $week    = self::week($userId);

        $kcal       = (float) ($todayTotals['kcal'] ?? 0);
        $foodPct    = $targetKcal > 0 ? min(100.0, $kcal / $targetKcal * 100) : ($kcal > 0 ? 100.0 : 0.0);
        $waterPct   = min(100.0, (float) ($water['percent'] ?? 0));
        $trainPct   = match ($workout['state']) {
            'done'        => 100.0,
            'in_progress' => $workout['sets_target'] > 0
                ? min(95.0, $workout['sets_done'] / $workout['sets_target'] * 100)
                : ($workout['sets_done'] > 0 ? 50.0 : 5.0),
            default       => 0.0,
        };

        return [
            'workout' => $workout,
            'week'    => $week,
            'rings'   => [
                ['key' => 'entreno', 'label' => 'Entreno', 'pct' => round($trainPct, 1),
                 'value' => $workout['state'] === 'done' ? 'Hecho' : ($workout['state'] === 'in_progress' ? 'A medias' : 'Pendiente')],
                ['key' => 'comida', 'label' => 'Comida', 'pct' => round($foodPct, 1),
                 'value' => $targetKcal > 0 ? format_number($kcal, 0) . ' / ' . format_number($targetKcal, 0) . ' kcal' : format_number($kcal, 0) . ' kcal'],
                ['key' => 'agua', 'label' => 'Agua', 'pct' => round($waterPct, 1),
                 'value' => format_number(((int) ($water['ml'] ?? 0)) / 1000, 1) . ' / ' . format_number(((int) ($water['goal'] ?? 2000)) / 1000, 1) . ' L'],
            ],
        ];
    }

    /**
     * El entreno de hoy en uno de cuatro estados:
     *   in_progress  hay uno empezado hoy sin cerrar
     *   done         ya hay uno terminado hoy
     *   planned      toca el siguiente día de la rutina activa
     *   none         no hay rutina con días
     *
     * @return array<string, mixed>
     */
    public static function workout(int $userId): array
    {
        $open = Database::fetch(
            "SELECT s.*, d.name AS day_name
             FROM workout_sessions s
             LEFT JOIN routine_days d ON d.id = s.routine_day_id
             WHERE s.user_id = ? AND s.session_date = CURDATE() AND s.finished_at IS NULL
               AND s.kind = 'strength'
             ORDER BY s.id DESC LIMIT 1",
            [$userId]
        );

        if ($open !== null) {
            $progress = self::progress((int) $open['id'], $open['routine_day_id'] !== null ? (int) $open['routine_day_id'] : null);

            return [
                'state' => 'in_progress',
                'session_id' => (int) $open['id'],
                'name' => self::sessionName($open),
            ] + $progress;
        }

        $done = Database::fetch(
            "SELECT s.*, d.name AS day_name
             FROM workout_sessions s
             LEFT JOIN routine_days d ON d.id = s.routine_day_id
             WHERE s.user_id = ? AND s.session_date = CURDATE() AND s.finished_at IS NOT NULL
               AND s.kind = 'strength'
             ORDER BY s.id DESC LIMIT 1",
            [$userId]
        );

        $next = Routine::suggestNextDay($userId);

        if ($done !== null) {
            $progress = self::progress((int) $done['id'], $done['routine_day_id'] !== null ? (int) $done['routine_day_id'] : null);

            return [
                'state' => 'done',
                'session_id' => (int) $done['id'],
                'name' => self::sessionName($done),
                'next_name' => $next !== null ? (string) $next['name'] : null,
            ] + $progress;
        }

        if ($next === null) {
            return ['state' => 'none', 'sets_done' => 0, 'sets_target' => 0];
        }

        $exercises = Database::fetchAll(
            'SELECT e.name, re.target_sets, re.target_rest_sec
             FROM routine_exercises re
             INNER JOIN exercises e ON e.id = re.exercise_id
             WHERE re.routine_day_id = ?
             ORDER BY re.position ASC, re.id ASC',
            [(int) $next['id']]
        );

        $seconds = 0;
        $sets    = 0;

        foreach ($exercises as $exercise) {
            $exerciseSets = max(1, (int) $exercise['target_sets']);
            $sets    += $exerciseSets;
            $seconds += $exerciseSets * (max(30, (int) $exercise['target_rest_sec']) + self::SECONDS_PER_SET);
        }

        // Los demás días de la misma rutina, para cambiar de un toque si hoy
        // apetece otro («tocaba empuje, pero hago tirón»).
        $otherDays = array_map(
            static fn (array $d): array => ['id' => (int) $d['id'], 'name' => (string) $d['name']],
            array_values(array_filter(
                RoutineDay::forRoutine((int) $next['routine_id']),
                static fn (array $d): bool => (int) $d['id'] !== (int) $next['id']
            ))
        );

        return [
            'state'        => 'planned',
            'other_days'   => $otherDays,
            'day_id'       => (int) $next['id'],
            'name'         => (string) $next['name'],
            'routine_name' => (string) $next['routine_name'],
            'exercises'    => array_map(static fn (array $e): string => (string) $e['name'], $exercises),
            'minutes'      => $seconds > 0 ? (int) (ceil($seconds / 60 / 5) * 5) : null,
            'sets_done'    => 0,
            'sets_target'  => $sets,
        ];
    }

    /**
     * Nombre corto de un entreno: el del día de la rutina («Día A · Full
     * body») antes que el título guardado, que repite la rutina delante.
     *
     * @param array<string, mixed> $session
     */
    private static function sessionName(array $session): string
    {
        $day = trim((string) ($session['day_name'] ?? ''));

        if ($day !== '') {
            return $day;
        }

        $title = trim((string) ($session['title'] ?? ''));

        return $title !== '' ? $title : 'Entreno libre';
    }

    /**
     * Series hechas frente a las previstas y ejercicios tocados.
     *
     * @return array{sets_done:int, sets_target:int, exercises_done:int, exercises_total:int}
     */
    private static function progress(int $sessionId, ?int $routineDayId): array
    {
        $done = Database::fetch(
            'SELECT COUNT(*) AS n_sets, COUNT(DISTINCT exercise_id) AS n_exercises
             FROM workout_sets WHERE session_id = ? AND is_warmup = 0',
            [$sessionId]
        );

        $planned = $routineDayId === null ? null : Database::fetch(
            'SELECT COALESCE(SUM(target_sets), 0) AS n_sets, COUNT(*) AS n_exercises
             FROM routine_exercises WHERE routine_day_id = ?',
            [$routineDayId]
        );

        $setsDone      = (int) ($done['n_sets'] ?? 0);
        $exercisesDone = (int) ($done['n_exercises'] ?? 0);

        return [
            'sets_done'       => $setsDone,
            'sets_target'     => max($setsDone, (int) ($planned['n_sets'] ?? 0)),
            'exercises_done'  => $exercisesDone,
            'exercises_total' => max($exercisesDone, (int) ($planned['n_exercises'] ?? 0)),
        ];
    }

    /**
     * La semana de lunes a domingo: qué días se entrenó o se apuntó comida,
     * y cuántos entrenos lleva frente a los que pide la rutina.
     *
     * @return array{days: array<int, array<string, mixed>>, trained:int, goal:int}
     */
    public static function week(int $userId): array
    {
        $monday = date('Y-m-d', strtotime('monday this week', strtotime(today())));
        $sunday = date('Y-m-d', strtotime($monday . ' +6 days'));

        $trained = [];
        foreach (Database::fetchAll(
            // Cuenta como entrenado si se terminó o tiene alguna serie: abrir
            // un entreno y no hacer nada no marca el día.
            "SELECT DISTINCT s.session_date AS d FROM workout_sessions s
             WHERE s.user_id = ? AND s.session_date BETWEEN ? AND ? AND s.kind = 'strength'
               AND (s.finished_at IS NOT NULL
                    OR EXISTS (SELECT 1 FROM workout_sets ws WHERE ws.session_id = s.id))",
            [$userId, $monday, $sunday]
        ) as $row) {
            $trained[(string) $row['d']] = true;
        }

        $ate = [];
        foreach (Database::fetchAll(
            'SELECT DISTINCT entry_date AS d FROM meal_entries
             WHERE user_id = ? AND entry_date BETWEEN ? AND ?',
            [$userId, $monday, $sunday]
        ) as $row) {
            $ate[(string) $row['d']] = true;
        }

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date   = date('Y-m-d', strtotime($monday . ' +' . $i . ' days'));
            $days[] = [
                'date'    => $date,
                'letter'  => self::WEEK_LETTERS[$i],
                'trained' => isset($trained[$date]),
                'ate'     => isset($ate[$date]),
                'today'   => $date === today(),
                'future'  => $date > today(),
            ];
        }

        // Objetivo semanal: los días de la rutina activa (3, 4, 6…), o 3.
        $goalRow = Database::fetch(
            'SELECT COUNT(d.id) AS days
             FROM routines r INNER JOIN routine_days d ON d.routine_id = r.id
             WHERE r.user_id = ? AND r.is_active = 1
             GROUP BY r.id ORDER BY r.updated_at DESC LIMIT 1',
            [$userId]
        );

        $goal = (int) ($goalRow['days'] ?? 0);

        return [
            'days'    => $days,
            'trained' => count($trained),
            'goal'    => $goal > 0 ? min(7, $goal) : 3,
        ];
    }
}

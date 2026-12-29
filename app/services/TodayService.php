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

        $kcal     = (float) ($todayTotals['kcal'] ?? 0);
        $foodPct  = $targetKcal > 0 ? min(100.0, $kcal / $targetKcal * 100) : ($kcal > 0 ? 100.0 : 0.0);
        $waterPct = min(100.0, (float) ($water['percent'] ?? 0));
        // El anillo de entreno es la semana: entrenos hechos frente a los
        // que pide la rutina (como en el diseño, «2 de 3»).
        $trainPct = $week['goal'] > 0 ? min(100.0, $week['trained'] / $week['goal'] * 100) : 0.0;

        $liters = static fn (int $ml): string => format_number($ml / 1000, 1);
        $waterMl   = (int) ($water['ml'] ?? 0);
        $waterGoal = (int) ($water['goal'] ?? 2000);

        return [
            'workout' => $workout,
            'week'    => $week,
            'rings'   => [
                ['key' => 'entreno', 'label' => 'Entreno', 'pct' => round($trainPct, 1),
                 'value' => $week['trained'] . ' de ' . $week['goal'],
                 'aria'  => 'Entreno: ' . $week['trained'] . ' de ' . $week['goal'] . ' esta semana'],
                ['key' => 'comida', 'label' => 'Comida', 'pct' => round($foodPct, 1),
                 'value' => format_number($kcal, 0) . ' kcal',
                 'aria'  => 'Comida: ' . format_number($kcal, 0) . ($targetKcal > 0 ? ' de ' . format_number($targetKcal, 0) : '') . ' kcal'],
                ['key' => 'agua', 'label' => 'Agua', 'pct' => round($waterPct, 1),
                 'value' => $liters($waterMl) . ' de ' . $liters($waterGoal) . ' L',
                 'aria'  => 'Agua: ' . $liters($waterMl) . ' de ' . $liters($waterGoal) . ' litros'],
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
                'minutes' => self::minutesBetween($open['started_at'] ?? null, null),
                'now' => self::nextUp((int) $open['id'], $open['routine_day_id'] !== null ? (int) $open['routine_day_id'] : null),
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

            $records = PersonalRecord::forSession($userId, (int) $done['id']);

            return [
                'state' => 'done',
                'session_id' => (int) $done['id'],
                'name' => self::sessionName($done),
                'next_name' => $next !== null ? (string) $next['name'] : null,
                'minutes' => self::minutesBetween($done['started_at'] ?? null, $done['finished_at'] ?? null),
                'records' => count(array_unique(array_map(static fn (array $r): int => (int) $r['exercise_id'], $records))),
                'best_record' => self::bestRecordLine($records),
            ] + $progress;
        }

        if ($next === null) {
            return ['state' => 'none', 'sets_done' => 0, 'sets_target' => 0];
        }

        $exercises = Database::fetchAll(
            'SELECT e.id AS exercise_id, e.name, e.muscle_group, re.target_sets, re.target_rest_sec,
                    re.target_reps_min, re.target_reps_max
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

        // Cada ejercicio con su pista de progresión: «sube a 82,5 kg» solo
        // cuando la sugerencia de siempre (StrengthCalculator) dice subir.
        $items = [];
        foreach ($exercises as $exercise) {
            $hint = null;

            if (count($items) < 8) {
                $last = WorkoutSet::lastPerformance($userId, (int) $exercise['exercise_id']);
                $suggestion = $last === null ? null : StrengthCalculator::suggestNextLoad(
                    $last['sets'],
                    $exercise,
                    (string) ($exercise['muscle_group'] ?? '')
                );

                if ($suggestion !== null && $suggestion['action'] === 'increase') {
                    $hint = (empty($suggestion['assisted']) ? 'sube a ' : 'baja la ayuda a ') . format_number((float) $suggestion['weight_kg'], fmod((float) $suggestion['weight_kg'], 1.0) === 0.0 ? 0 : 1) . ' kg';
                }
            }

            $repsMin = (int) ($exercise['target_reps_min'] ?? 0);
            $repsMax = (int) ($exercise['target_reps_max'] ?? 0);
            $reps    = $repsMin > 0 ? ($repsMax > $repsMin ? $repsMin . '-' . $repsMax : (string) $repsMin) : '';

            $items[] = [
                'name'   => (string) $exercise['name'],
                'hint'   => $hint,
                'scheme' => max(1, (int) $exercise['target_sets']) . ($reps !== '' ? ' × ' . $reps : ' series'),
            ];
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
            'items'        => $items,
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

    /** Minutos entre dos fechas (o hasta ahora); null si falta el inicio. */
    private static function minutesBetween(mixed $start, mixed $end): ?int
    {
        if ($start === null || $start === '') {
            return null;
        }

        $from = strtotime((string) $start);
        $to   = $end === null || $end === '' ? time() : strtotime((string) $end);

        if ($from === false || $to === false || $to < $from) {
            return null;
        }

        return (int) round(($to - $from) / 60);
    }

    /**
     * Lo que toca ahora en un entreno a medias: el primer ejercicio de la
     * rutina al que le faltan series, con la serie que va.
     *
     * @return array{name:string, set:int, of:int}|null
     */
    private static function nextUp(int $sessionId, ?int $routineDayId): ?array
    {
        if ($routineDayId === null) {
            return null;
        }

        $rows = Database::fetchAll(
            'SELECT e.name, re.target_sets,
                    (SELECT COUNT(*) FROM workout_sets ws
                      WHERE ws.session_id = ? AND ws.exercise_id = re.exercise_id AND ws.is_warmup = 0) AS done
             FROM routine_exercises re
             INNER JOIN exercises e ON e.id = re.exercise_id
             WHERE re.routine_day_id = ?
             ORDER BY re.position ASC, re.id ASC',
            [$sessionId, $routineDayId]
        );

        foreach ($rows as $row) {
            $target = max(1, (int) $row['target_sets']);

            if ((int) $row['done'] < $target) {
                return ['name' => (string) $row['name'], 'set' => (int) $row['done'] + 1, 'of' => $target];
            }
        }

        return null;
    }

    /**
     * «Sentadilla: 82,5 kg, tu mejor marca», del mejor récord de peso de
     * la sesión (o el primero que haya).
     *
     * @param array<int, array<string, mixed>> $records PersonalRecord::forSession()
     */
    private static function bestRecordLine(array $records): ?string
    {
        foreach ($records as $record) {
            if (in_array($record['kind'], ['weight', 'rm1', 'rm3', 'rm5', 'rm10'], true)) {
                $kg = (float) $record['value'];

                return $record['exercise_name'] . ': ' . format_number($kg, fmod($kg, 1.0) === 0.0 ? 0 : 1) . ' kg, tu mejor marca';
            }
        }

        return $records === [] ? null : $records[0]['exercise_name'] . ': récord nuevo';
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
             FROM routine_exercises re
             WHERE re.routine_day_id = ?
               -- Los quitados solo de este entreno no cuentan como pendientes.
               AND NOT EXISTS (SELECT 1 FROM workout_skips s
                               WHERE s.session_id = ? AND s.routine_exercise_id = re.id)',
            [$routineDayId, $sessionId]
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

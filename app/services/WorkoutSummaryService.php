<?php
/**
 * Fuerzalia - Resumen de un entreno al cerrarlo.
 *
 * Hace dos cosas, las dos sin IA y con reglas explicables:
 *
 *   1. detectRecords(): al finalizar la sesión compara lo que se acaba de
 *      hacer en cada ejercicio con TODO el historial anterior del usuario
 *      en ese mismo ejercicio y anota los récords nuevos en
 *      personal_records (peso máximo, mejor 1RM estimado y volumen del
 *      ejercicio en una sesión).
 *
 *   2. build(): arma lo que muestra la pantalla del resumen: duración,
 *      series, volumen y la comparación con el entreno anterior de la
 *      misma rutina y día.
 *
 * Las series de calentamiento no cuentan para nada de esto.
 */

declare(strict_types=1);

final class WorkoutSummaryService
{
    /**
     * Detecta y guarda los récords de una sesión ya terminada.
     *
     * Se puede llamar más de una vez (por ejemplo si se reabre y se
     * vuelve a cerrar el entreno): antes de anotar nada se borran los
     * récords que esa misma sesión hubiera dejado, así no se duplican.
     *
     * @return array<int, array<string, mixed>> los récords guardados
     */
    public static function detectRecords(int $userId, int $sessionId): array
    {
        $session = Database::fetch(
            'SELECT * FROM workout_sessions WHERE id = ? AND user_id = ? LIMIT 1',
            [$sessionId, $userId]
        );

        if ($session === null) {
            return [];
        }

        PersonalRecord::clearSession($userId, $sessionId);

        // Lo mejor de cada ejercicio en esta sesión.
        $current = Database::fetchAll(
            'SELECT exercise_id,
                    MAX(weight_kg)                AS top_weight,
                    MAX(estimated_1rm)            AS best_1rm,
                    MIN(assist_kg)                AS least_assist,
                    SUM(weight_kg * reps)         AS volume
             FROM workout_sets
             WHERE session_id = ? AND user_id = ? AND is_warmup = 0 AND reps > 0
             GROUP BY exercise_id',
            [$sessionId, $userId]
        );

        // El momento del récord: cuándo se cerró el entreno, o su fecha.
        $achievedAt = (string) ($session['finished_at'] ?: ($session['session_date'] . ' 12:00:00'));

        foreach ($current as $row) {
            $exerciseId = (int) $row['exercise_id'];

            $previous = self::previousBests($userId, $exerciseId, $sessionId);

            $topWeight = (float) $row['top_weight'];
            $best1rm   = $row['best_1rm'] === null ? null : (float) $row['best_1rm'];
            $volume    = (float) $row['volume'];

            // Solo hay récord si se supera la marca anterior. La primera
            // vez que se hace un ejercicio no cuenta como récord: no
            // tendría sentido celebrar que no había nada con qué comparar.
            if ($previous === null) {
                continue;
            }

            // Máquina asistida: el récord es necesitar menos ayuda.
            if ($row['least_assist'] !== null && $previous['least_assist'] !== null
                && (float) $row['least_assist'] < $previous['least_assist']) {
                PersonalRecord::add($userId, $exerciseId, 'assist', (float) $row['least_assist'], $sessionId, $achievedAt);
            }

            if ($topWeight > 0 && $topWeight > (float) $previous['top_weight']) {
                PersonalRecord::add($userId, $exerciseId, 'weight', $topWeight, $sessionId, $achievedAt);
            }

            if ($best1rm !== null && $best1rm > (float) $previous['best_1rm']) {
                PersonalRecord::add($userId, $exerciseId, 'e1rm', $best1rm, $sessionId, $achievedAt);
            }

            if ($volume > 0 && $volume > (float) $previous['best_volume']) {
                PersonalRecord::add($userId, $exerciseId, 'volume', $volume, $sessionId, $achievedAt);
            }
        }

        return PersonalRecord::forSession($userId, $sessionId);
    }

    /**
     * Mejores marcas del usuario en un ejercicio ANTES de esta sesión.
     * Devuelve null si nunca lo había entrenado.
     *
     * @return array{top_weight: float, best_1rm: float, best_volume: float, least_assist: float|null}|null
     */
    private static function previousBests(int $userId, int $exerciseId, int $sessionId): ?array
    {
        $row = Database::fetch(
            'SELECT MAX(weight_kg) AS top_weight, MAX(estimated_1rm) AS best_1rm, MIN(assist_kg) AS least_assist
             FROM workout_sets
             WHERE user_id = ? AND exercise_id = ? AND session_id <> ? AND is_warmup = 0 AND reps > 0',
            [$userId, $exerciseId, $sessionId]
        );

        if ($row === null || $row['top_weight'] === null) {
            return null;
        }

        $bestVolume = Database::value(
            'SELECT MAX(v) FROM (
                SELECT SUM(weight_kg * reps) AS v
                FROM workout_sets
                WHERE user_id = ? AND exercise_id = ? AND session_id <> ? AND is_warmup = 0 AND reps > 0
                GROUP BY session_id
             ) AS por_sesion',
            [$userId, $exerciseId, $sessionId]
        );

        return [
            'top_weight'  => (float) $row['top_weight'],
            'best_1rm'    => (float) ($row['best_1rm'] ?? 0),
            'best_volume' => (float) ($bestVolume ?? 0),
            'least_assist' => $row['least_assist'] === null ? null : (float) $row['least_assist'],
        ];
    }

    /**
     * Datos de la pantalla de resumen.
     *
     * @param array<string, mixed> $session sesión ya cargada con WorkoutSession::withSets()
     * @return array{
     *     duration:int|null, sets:int, reps:int, volume:float, best_1rm:float|null,
     *     exercises:int, previous:array<string, mixed>|null,
     *     changes:array<string, array{from:float, to:float, percent:float|null}>,
     *     records:array<int, array<string, mixed>>
     * }
     */
    public static function build(int $userId, array $session): array
    {
        $sessionId = (int) $session['id'];
        $summary   = $session['summary'];

        $previous = self::previousSession($userId, $session);
        $changes  = [];

        if ($previous !== null) {
            $changes = [
                'volume' => self::change((float) $previous['volume'], (float) $summary['volume']),
                'sets'   => self::change((float) $previous['sets_count'], (float) $summary['sets']),
                'reps'   => self::change((float) $previous['reps_count'], (float) $summary['reps']),
            ];

            $previousDuration = WorkoutSession::durationMinutes($previous);
            $duration         = WorkoutSession::durationMinutes($session);

            if ($previousDuration !== null && $duration !== null) {
                $changes['duration'] = self::change((float) $previousDuration, (float) $duration);
            }
        }

        return [
            'duration'  => WorkoutSession::durationMinutes($session),
            'sets'      => (int) $summary['sets'],
            'reps'      => (int) $summary['reps'],
            'volume'    => (float) $summary['volume'],
            'best_1rm'  => $summary['best_1rm'] === null ? null : (float) $summary['best_1rm'],
            'exercises' => count($session['exercises']),
            'previous'  => $previous,
            'changes'   => $changes,
            'records'   => PersonalRecord::forSession($userId, $sessionId),
        ];
    }

    /**
     * El entreno anterior comparable: el último del mismo día de rutina.
     * Si el entreno fue libre (sin día), se compara con el anterior que
     * tampoco tuviera día, para no mezclar peras con manzanas.
     *
     * @param array<string, mixed> $session
     * @return array<string, mixed>|null
     */
    public static function previousSession(int $userId, array $session): ?array
    {
        $dayId = $session['routine_day_id'] === null ? null : (int) $session['routine_day_id'];

        $sql = 'SELECT s.*,
                       (SELECT COUNT(*) FROM workout_sets ws
                         WHERE ws.session_id = s.id AND ws.is_warmup = 0) AS sets_count,
                       (SELECT COALESCE(SUM(ws.reps), 0) FROM workout_sets ws
                         WHERE ws.session_id = s.id AND ws.is_warmup = 0) AS reps_count,
                       (SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0) FROM workout_sets ws
                         WHERE ws.session_id = s.id AND ws.is_warmup = 0) AS volume
                FROM workout_sessions s
                WHERE s.user_id = ? AND s.id <> ? AND s.finished_at IS NOT NULL
                  AND s.kind = ' . "'strength'" . ' ';

        $params = [$userId, (int) $session['id']];

        if ($dayId === null) {
            $sql .= 'AND s.routine_day_id IS NULL ';
        } else {
            $sql .= 'AND s.routine_day_id = ? ';
            $params[] = $dayId;
        }

        $sql .= 'ORDER BY s.session_date DESC, s.id DESC LIMIT 1';

        return Database::fetch($sql, $params);
    }

    /**
     * Cambio entre dos cifras, con su porcentaje (null si no se puede
     * calcular porque la anterior era cero).
     *
     * @return array{from: float, to: float, percent: float|null}
     */
    private static function change(float $from, float $to): array
    {
        return [
            'from'    => $from,
            'to'      => $to,
            'percent' => StrengthCalculator::percentChange($from, $to),
        ];
    }

    /**
     * Series de calentamiento propuestas para un peso objetivo: 40 % × 10,
     * 60 % × 6 y 80 % × 3, redondeadas al múltiplo de disco de 2,5 kg.
     *
     * Vive aquí, y no solo en JavaScript, para que la regla esté escrita
     * una vez en el servidor y se pueda reutilizar o probar.
     *
     * @return array<int, array{percent:int, weight_kg:float, reps:int}>
     */
    public static function warmupSets(float $targetKg): array
    {
        $plan = [[40, 10], [60, 6], [80, 3]];
        $sets = [];

        foreach ($plan as [$percent, $reps]) {
            $sets[] = [
                'percent'   => $percent,
                'weight_kg' => StrengthCalculator::roundToPlate($targetKg * $percent / 100, StrengthCalculator::LOAD_STEP),
                'reps'      => $reps,
            ];
        }

        return $sets;
    }
}

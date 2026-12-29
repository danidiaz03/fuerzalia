<?php
/**
 * Fuerzalia - Análisis con IA de un entreno (un día) o de una rutina.
 *
 * Aquí se prepara lo que la IA necesita saber, en texto, y se guardan y leen
 * los análisis (tabla ai_training_analyses, uno nuevo cada vez que se pide;
 * la página enseña el último). La llamada a la IA está en
 * AIService::analyzeTraining().
 *
 * - Entreno: cada ejercicio con sus series, lo previsto por la rutina, lo
 *   que hizo la vez anterior, récords del día, duración y cómo se sintió.
 * - Rutina: días y ejercicios con series, repeticiones y descanso; series
 *   por semana de cada grupo muscular; equilibrio empuje/tirón/pierna; cuántas
 *   veces se ha hecho en las últimas 4 semanas y cómo evolucionan sus
 *   ejercicios en 8 semanas.
 */

declare(strict_types=1);

final class TrainingAnalysisService
{
    public const KINDS = ['session', 'routine'];

    /** Último análisis guardado de un entreno o rutina, o null. */
    public static function latest(int $userId, string $kind, int $targetId): ?array
    {
        if (!in_array($kind, self::KINDS, true)) {
            return null;
        }

        $row = Database::fetch(
            'SELECT * FROM ai_training_analyses
             WHERE user_id = ? AND kind = ? AND target_id = ?
             ORDER BY id DESC LIMIT 1',
            [$userId, $kind, $targetId]
        );

        if ($row === null) {
            return null;
        }

        $analysis = json_decode((string) $row['analysis'], true);

        return is_array($analysis) ? ['analysis' => $analysis, 'created_at' => (string) $row['created_at'], 'model' => $row['model']] : null;
    }

    /** @param array<string, mixed> $analysis */
    public static function store(int $userId, string $kind, int $targetId, array $analysis, ?string $model): int
    {
        return Database::insert('ai_training_analyses', [
            'user_id'   => $userId,
            'kind'      => $kind,
            'target_id' => $targetId,
            'analysis'  => json_encode($analysis, JSON_UNESCAPED_UNICODE),
            'model'     => $model === null ? null : mb_substr($model, 0, 60),
        ]);
    }

    /** Texto con todo el entreno; null si no es del usuario o no tiene series. */
    public static function sessionContext(int $userId, int $sessionId): ?string
    {
        $session = WorkoutSession::withSets($sessionId, $userId);

        if ($session === null || $session['exercises'] === []) {
            return null;
        }

        $lines   = [];
        $lines[] = 'ENTRENO A ANALIZAR';
        $lines[] = '- Fecha: ' . $session['session_date'];
        if (!empty($session['day_name'])) {
            $lines[] = '- Rutina: ' . $session['routine_name'] . ' · día «' . $session['day_name'] . '»';
        } elseif (!empty($session['title'])) {
            $lines[] = '- Entreno libre: ' . $session['title'];
        }
        $minutes = WorkoutSession::durationMinutes($session);
        if ($minutes !== null) {
            $lines[] = '- Duración: ' . $minutes . ' min';
        }
        if (!empty($session['feeling'])) {
            $lines[] = '- Cómo se sintió (de 1 muy fácil a 5 al límite): ' . $session['feeling'];
        }
        if (trim((string) ($session['notes'] ?? '')) !== '') {
            $lines[] = '- Sus notas: ' . trim((string) $session['notes']);
        }
        $lines[] = '- Resumen: ' . $session['summary']['sets'] . ' series de trabajo, volumen '
            . number_value((float) $session['summary']['volume'], 0) . ' kg';

        // Lo que pedía la rutina para cada ejercicio, si viene de una.
        $planned = [];
        if (!empty($session['routine_day_id'])) {
            foreach (RoutineExercise::forDay((int) $session['routine_day_id']) as $re) {
                $planned[(int) $re['exercise_id']] = $re;
            }
        }

        $lines[] = '';
        $lines[] = 'EJERCICIOS (peso × repeticiones; «esf.» es el esfuerzo percibido de 1 a 10; «de ayuda» es lo que descarga la máquina asistida: menos es mejor)';
        foreach ($session['exercises'] as $exercise) {
            $exerciseId = (int) $exercise['exercise_id'];
            $lines[]    = '';
            $lines[]    = '* ' . $exercise['exercise_name'] . ' (' . Exercise::groupLabel((string) $exercise['muscle_group']) . ')';

            if (isset($planned[$exerciseId])) {
                $lines[] = '  Previsto: ' . self::targetText($planned[$exerciseId]);
                unset($planned[$exerciseId]);
            }

            $lines[] = '  Hoy: ' . self::setsText($exercise['sets']);

            $last = WorkoutSet::lastPerformance($userId, $exerciseId, $sessionId);
            if ($last !== null && $last['date'] <= (string) $session['session_date']) {
                $lines[] = '  La vez anterior (' . $last['date'] . '): ' . self::setsText($last['sets']);
            } else {
                $lines[] = '  La vez anterior: es la primera vez que lo registra';
            }
        }

        if ($planned !== []) {
            $lines[] = '';
            $lines[] = 'PREVISTOS Y NO HECHOS: ' . implode(', ', array_map(static fn (array $re): string => (string) $re['name'], $planned));
        }

        $records = PersonalRecord::forSession($userId, $sessionId);
        if ($records !== []) {
            $lines[] = '';
            $lines[] = 'RÉCORDS DE ESTE ENTRENO: ' . implode('; ', array_map(
                static fn (array $r): string => $r['exercise_name'] . ' (' . mb_strtolower((string) (PersonalRecord::KINDS[$r['kind']] ?? $r['kind'])) . ' ' . number_value((float) $r['value'], 1) . ')',
                $records
            ));
        }

        $lines[] = '';
        $lines[] = 'CONTEXTO: entrenos en los últimos 7 días: ' . WorkoutSession::countLastDays($userId, 7)
            . '; en los últimos 28: ' . WorkoutSession::countLastDays($userId, 28) . '.';

        return implode("\n", $lines);
    }

    /** Texto con toda la rutina; null si no es del usuario o está vacía. */
    public static function routineContext(int $userId, int $routineId): ?string
    {
        $routine = Routine::withDays($routineId, $userId);

        if ($routine === null || $routine['days'] === []) {
            return null;
        }

        $lines   = [];
        $lines[] = 'RUTINA A ANALIZAR: ' . $routine['name'];
        if (trim((string) ($routine['description'] ?? '')) !== '') {
            $lines[] = 'Descripción: ' . trim((string) $routine['description']);
        }
        $lines[] = 'Días por semana: ' . count($routine['days']) . ' (se supone que cada día se hace una vez por semana)';

        $setsByGroup = [];
        $balance     = ['empuje' => 0, 'tirón' => 0, 'pierna' => 0, 'core y otros' => 0];
        $exerciseIds = [];

        foreach ($routine['days'] as $day) {
            $lines[] = '';
            $lines[] = 'Día «' . $day['name'] . '»' . ($day['exercises'] === [] ? ': sin ejercicios' : '');
            foreach ($day['exercises'] as $re) {
                $pattern = ExercisePatternService::classify((string) $re['name'], (string) $re['muscle_group']);
                $sets    = max(1, (int) ($re['target_sets'] ?? 3));
                $group   = Exercise::groupLabel((string) $re['muscle_group']);

                $lines[] = '- ' . $re['name'] . ' (' . $group . ', ' . Exercise::equipmentLabel((string) $re['equipment'])
                    . '): ' . self::targetText($re)
                    . (!empty($re['superset_group']) ? ' · superserie ' . $re['superset_group'] : '');

                $setsByGroup[$group] = ($setsByGroup[$group] ?? 0) + $sets;
                $balance[self::region($pattern)] += $sets;
                $exerciseIds[(int) $re['exercise_id']] = (string) $re['name'];
            }
        }

        $lines[] = '';
        arsort($setsByGroup);
        $lines[] = 'SERIES POR SEMANA Y GRUPO MUSCULAR: ' . implode(', ', array_map(
            static fn (string $g, int $n): string => "$g $n",
            array_keys($setsByGroup),
            array_values($setsByGroup)
        ));
        $lines[] = 'REPARTO DE SERIES: ' . implode(', ', array_map(
            static fn (string $k, int $n): string => "$k $n",
            array_keys($balance),
            array_values($balance)
        ));

        // Cuánto se ha seguido y cómo van sus ejercicios.
        $done = (int) Database::value(
            'SELECT COUNT(*) FROM workout_sessions s
             INNER JOIN routine_days d ON d.id = s.routine_day_id
             WHERE s.user_id = ? AND d.routine_id = ? AND s.session_date >= DATE_SUB(CURDATE(), INTERVAL 28 DAY)',
            [$userId, $routineId]
        );
        $lines[] = '';
        $lines[] = 'ADHERENCIA: ' . $done . ' entrenos de esta rutina en las últimas 4 semanas (lo previsto serían '
            . (count($routine['days']) * 4) . ').';

        $trend = [];
        foreach ($exerciseIds as $exerciseId => $name) {
            $points = WorkoutSet::exerciseProgress($userId, $exerciseId, 56);
            if (count($points) < 2) {
                continue;
            }
            $first = $points[0];
            $last  = $points[count($points) - 1];
            $from  = (float) ($first['best_1rm'] ?? 0);
            $to    = (float) ($last['best_1rm'] ?? 0);
            if ($from > 0) {
                $trend[] = $name . ': fuerza estimada ' . number_value($from, 1) . ' → ' . number_value($to, 1)
                    . ' kg en ' . count($points) . ' sesiones';
            } elseif ($first['least_assist'] !== null && $last['least_assist'] !== null) {
                $trend[] = $name . ': ayuda de la máquina ' . number_value((float) $first['least_assist'], 1) . ' → '
                    . number_value((float) $last['least_assist'], 1) . ' kg en ' . count($points) . ' sesiones (menos es mejor)';
            }
        }
        $lines[] = $trend === []
            ? 'EVOLUCIÓN (8 semanas): aún no hay datos suficientes.'
            : "EVOLUCIÓN (8 semanas):\n- " . implode("\n- ", $trend);

        return implode("\n", $lines);
    }

    /** «3 × 8–12, descanso 90 s, progresión doble». */
    public static function targetText(array $re): string
    {
        $min  = (int) ($re['target_reps_min'] ?? 0);
        $max  = (int) ($re['target_reps_max'] ?? 0);
        $reps = $min > 0 && $max > $min ? "{$min}–{$max}" : (string) max($min, $max);
        $text = (int) ($re['target_sets'] ?? 0) . ' × ' . ($reps === '0' ? '?' : $reps);

        if (!empty($re['target_rest_sec'])) {
            $text .= ', descanso ' . (int) $re['target_rest_sec'] . ' s';
        }
        if (!empty($re['progression']) && $re['progression'] !== 'none') {
            $text .= ', progresión ' . mb_strtolower(ProgressionService::schemeLabel((string) $re['progression']));
        }

        return $text;
    }

    /**
     * «60 × 8 (esf. 7), 60 × 8, calentamiento 40 × 8».
     *
     * @param array<int, array<string, mixed>> $sets
     */
    public static function setsText(array $sets): string
    {
        $parts = [];
        foreach ($sets as $set) {
            $txt = number_value(WorkoutSet::enteredKg($set), 1) . (isset($set['assist_kg']) ? ' de ayuda' : '') . ' × ' . (int) $set['reps'];
            if (isset($set['rpe']) && $set['rpe'] !== null && $set['rpe'] !== '') {
                $txt .= ' (esf. ' . number_value((float) $set['rpe'], 1) . ')';
            }
            if ((int) ($set['is_warmup'] ?? 0) === 1) {
                $txt = 'calentamiento ' . $txt;
            }
            $parts[] = $txt;
        }

        return $parts === [] ? 'sin series' : implode(', ', $parts);
    }

    private static function region(string $pattern): string
    {
        return match ($pattern) {
            'empuje_horizontal', 'empuje_vertical', 'pecho_aislado', 'hombro_aislado', 'triceps' => 'empuje',
            'traccion_vertical', 'traccion_horizontal', 'biceps', 'acarreo' => 'tirón',
            'sentadilla', 'bisagra', 'zancada', 'gluteo', 'pierna_maquina', 'gemelo' => 'pierna',
            default => 'core y otros',
        };
    }
}

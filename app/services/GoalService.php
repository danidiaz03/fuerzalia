<?php
/**
 * Fuerzalia - Metas explícitas.
 *
 * Una meta es un número y una fecha: «78 kg el 1 de diciembre», «100 kg
 * en press banca», «4 entrenos por semana durante 8 semanas», «cintura
 * 85 cm»... o un número personalizado que el usuario actualiza a mano.
 *
 * Este servicio hace tres cosas:
 *   1. Crear la meta, congelando un valor de partida (start_value) con
 *      los datos que ya existen (peso medio de 7 días, mejor 1RM...).
 *   2. Calcular el progreso actual y una PROYECCIÓN por regresión lineal
 *      sobre las últimas 4 semanas de datos (LinearRegression), con un
 *      semáforo verde/ámbar/rojo según si se llegará a tiempo.
 *   3. refreshAll(), que se llama una vez al día desde el cron
 *      (avisos.php): marca las metas cumplidas o falladas, concede el
 *      logro y el aviso push, y detecta desviaciones grandes y
 *      sostenidas para avisar en el inicio con una sugerencia concreta.
 */

declare(strict_types=1);

final class GoalService
{
    /** Tipos de meta con su etiqueta, su unidad por defecto y si "llegar" es subir o bajar. */
    public const KINDS = [
        'weight'            => ['label' => 'Peso corporal',        'unit' => 'kg',         'icon' => 'scale'],
        'exercise_weight'   => ['label' => 'Peso en un ejercicio',  'unit' => 'kg',         'icon' => 'dumbbell'],
        'e1rm'              => ['label' => '1RM estimado',         'unit' => 'kg',         'icon' => 'chart'],
        'workouts_per_week' => ['label' => 'Entrenos por semana',   'unit' => 'entrenos/semana', 'icon' => 'calendar'],
        'streak'            => ['label' => 'Racha de días seguidos','unit' => 'días',      'icon' => 'flame'],
        'waist_cm'          => ['label' => 'Cintura',               'unit' => 'cm',        'icon' => 'target'],
        'custom_number'     => ['label' => 'Un número personalizado','unit' => '',         'icon' => 'target'],
    ];

    /** Cuánto se tolera de desviación antes de avisar (15 %). */
    private const DEVIATION_THRESHOLD = 0.15;

    /** No repetir el aviso de desviación antes de esto (días). */
    private const DEVIATION_COOLDOWN_DAYS = 14;

    public static function kindLabel(string $kind): string
    {
        return self::KINDS[$kind]['label'] ?? $kind;
    }

    public static function kindIcon(string $kind): string
    {
        return self::KINDS[$kind]['icon'] ?? 'target';
    }

    public static function defaultUnit(string $kind): string
    {
        return self::KINDS[$kind]['unit'] ?? '';
    }

    /** ¿Esta meta se cumple SUBIENDO el valor (1RM) o BAJANDO (peso, cintura)? Depende del punto de partida. */
    private static function isIncreasing(array $goal): bool
    {
        $start  = $goal['start_value'] !== null ? (float) $goal['start_value'] : null;
        $target = (float) $goal['target_value'];

        if ($start === null) {
            // Sin valor de partida (número personalizado sin dato inicial):
            // asumimos que se sube, que es lo más habitual.
            return true;
        }

        return $target >= $start;
    }

    // =================================================================
    // Crear
    // =================================================================

    /**
     * Crea una meta a partir de lo que ha rellenado el asistente.
     *
     * @param array<string, mixed> $input kind, target_value, target_date|weeks,
     *        exercise_id (para exercise_weight/e1rm), label (custom_number)
     * @return array{ok: bool, message: string, id?: int}
     */
    public static function create(int $userId, array $input): array
    {
        $kind = (string) ($input['kind'] ?? '');

        if (!isset(self::KINDS[$kind])) {
            return ['ok' => false, 'message' => 'Elige un tipo de meta válido.'];
        }

        $targetValue = (float) ($input['target_value'] ?? 0);

        if ($targetValue <= 0) {
            return ['ok' => false, 'message' => 'Pon un valor objetivo mayor que cero.'];
        }

        $exerciseId = null;

        if (in_array($kind, ['exercise_weight', 'e1rm'], true)) {
            $exerciseId = (int) ($input['exercise_id'] ?? 0);

            if ($exerciseId <= 0 || Exercise::findAvailable($exerciseId, $userId) === null) {
                return ['ok' => false, 'message' => 'Elige un ejercicio de tu catálogo.'];
            }
        }

        $today = today();

        // La fecha objetivo: directa, o calculada a partir de "N semanas"
        // (así funciona el caso de entrenos_por_semana, «durante 8 semanas»).
        $targetDate = null;

        if (!empty($input['target_date'])) {
            $targetDate = (string) $input['target_date'];

            if (strtotime($targetDate) === false || $targetDate <= $today) {
                return ['ok' => false, 'message' => 'La fecha objetivo debe ser una fecha futura.'];
            }
        } elseif (!empty($input['weeks'])) {
            $weeks = max(1, min(104, (int) $input['weeks']));
            $targetDate = date('Y-m-d', strtotime($today . " +{$weeks} weeks"));
        }

        $label = null;

        if ($kind === 'custom_number') {
            $label = trim((string) ($input['label'] ?? ''));

            if ($label === '') {
                return ['ok' => false, 'message' => 'Ponle un nombre a tu meta, por ejemplo "Vueltas al parque".'];
            }

            $label = mb_substr($label, 0, 150);
        }

        $unit = trim((string) ($input['unit'] ?? '')) ?: self::defaultUnit($kind);
        $startValue = self::currentValueFor($userId, $kind, $exerciseId);

        // Si el usuario ha metido un valor de partida a mano (número
        // personalizado) y no hay uno calculado, se usa ese.
        if ($startValue === null && isset($input['start_value']) && $input['start_value'] !== '') {
            $startValue = (float) $input['start_value'];
        }

        $id = Database::insert('goals', [
            'user_id'      => $userId,
            'kind'         => $kind,
            'exercise_id'  => $exerciseId,
            'label'        => $label,
            'unit'         => mb_substr($unit, 0, 20),
            'target_value' => round($targetValue, 2),
            'start_value'  => $startValue === null ? null : round($startValue, 2),
            'start_date'   => $today,
            'target_date'  => $targetDate,
            'status'       => 'active',
        ]);

        // Si es un número personalizado y ya tenemos un valor de partida,
        // lo dejamos también como primer punto de la serie histórica.
        if ($kind === 'custom_number' && $startValue !== null) {
            self::recordCheckin($id, $userId, $today, $startValue);
        }

        return ['ok' => true, 'message' => 'Meta creada.', 'id' => $id];
    }

    /** Abandona una meta (el usuario ya no quiere seguirla). */
    public static function abandon(int $id, int $userId): bool
    {
        return Database::query(
            "UPDATE goals SET status = 'abandoned' WHERE id = ? AND user_id = ? AND status = 'active'",
            [$id, $userId]
        )->rowCount() > 0;
    }

    /** Añade un valor de progreso manual (solo tiene sentido para 'custom_number'). */
    public static function recordCheckin(int $goalId, int $userId, string $date, float $value): bool
    {
        $goal = Database::fetch('SELECT * FROM goals WHERE id = ? AND user_id = ?', [$goalId, $userId]);

        if ($goal === null) {
            return false;
        }

        Database::query(
            'INSERT INTO goal_checkins (goal_id, checked_on, value) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value)',
            [$goalId, $date, round($value, 2)]
        );

        return true;
    }

    // =================================================================
    // Consultas
    // =================================================================

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listForUser(int $userId, ?string $status = null): array
    {
        $sql = 'SELECT g.*, e.name AS exercise_name FROM goals g
                LEFT JOIN exercises e ON e.id = g.exercise_id
                WHERE g.user_id = ?';
        $params = [$userId];

        if ($status !== null) {
            $sql .= ' AND g.status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY (g.status = \'active\') DESC, g.target_date IS NULL, g.target_date ASC, g.id DESC';

        return Database::fetchAll($sql, $params);
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id, int $userId): ?array
    {
        return Database::fetch(
            'SELECT g.*, e.name AS exercise_name FROM goals g
             LEFT JOIN exercises e ON e.id = g.exercise_id
             WHERE g.id = ? AND g.user_id = ? LIMIT 1',
            [$id, $userId]
        );
    }

    /**
     * La meta principal para la tarjeta del inicio: la activa con la
     * fecha objetivo más próxima (o, si ninguna tiene fecha, la más
     * reciente).
     *
     * @return array<string, mixed>|null
     */
    public static function mainGoalFor(int $userId): ?array
    {
        $goals = self::listForUser($userId, 'active');

        return $goals[0] ?? null;
    }

    // =================================================================
    // Progreso y proyección
    // =================================================================

    /**
     * Valor actual de la magnitud de la meta (no del progreso: el
     * número tal cual, en la misma unidad que target_value).
     */
    public static function currentValueFor(int $userId, string $kind, ?int $exerciseId): ?float
    {
        return match ($kind) {
            'weight' => self::averageLast7Days($userId),
            'exercise_weight' => $exerciseId === null ? null : self::bestWeightFor($userId, $exerciseId),
            'e1rm' => $exerciseId === null ? null : self::bestE1rmFor($userId, $exerciseId),
            'workouts_per_week' => self::workoutsPerWeekAverage($userId),
            'streak' => (float) AchievementService::streakFor($userId),
            'waist_cm' => BodyMeasurement::latestValue($userId, 'waist_cm'),
            'custom_number' => null, // se actualiza a mano; ver currentValue()
            default => null,
        };
    }

    /**
     * Progreso y proyección completos de una meta, listos para pintar.
     *
     * @param array<string, mixed> $goal
     * @return array{
     *   current: float|null, percent: float|null, increasing: bool,
     *   series: array<int, array{date:string, value:float}>,
     *   projection: array{days:float, date:string, diff_days:int}|null,
     *   semaphore: string, deviation: array{percent:float, suggestion:string}|null
     * }
     */
    public static function progressData(array $goal): array
    {
        $userId = (int) $goal['user_id'];
        $kind   = (string) $goal['kind'];
        $exerciseId = $goal['exercise_id'] !== null ? (int) $goal['exercise_id'] : null;
        $increasing = self::isIncreasing($goal);

        $series = self::seriesFor($goal);
        $current = $series !== [] ? end($series)['value'] : self::currentValueFor($userId, $kind, $exerciseId);

        $start  = $goal['start_value'] !== null ? (float) $goal['start_value'] : ($series[0]['value'] ?? null);
        $target = (float) $goal['target_value'];

        $percent = null;

        if ($current !== null && $start !== null && abs($target - $start) > 1e-9) {
            $percent = (($current - $start) / ($target - $start)) * 100;
            $percent = max(0.0, min(150.0, $percent));
        } elseif ($current !== null && abs($target - $current) < 1e-9) {
            $percent = 100.0;
        }

        $projection = self::projectionFor($series, $target, $increasing);
        $semaphore  = self::semaphoreFor($goal, $current, $projection, $increasing);
        $deviation  = self::deviationFor($goal, $projection);

        return [
            'current'    => $current,
            'percent'    => $percent,
            'increasing' => $increasing,
            'series'     => $series,
            'projection' => $projection,
            'semaphore'  => $semaphore,
            'deviation'  => $deviation,
        ];
    }

    /**
     * Serie histórica de las últimas 4 semanas para la regresión y la gráfica.
     *
     * @param array<string, mixed> $goal
     * @return array<int, array{date:string, value:float}>
     */
    private static function seriesFor(array $goal): array
    {
        $userId = (int) $goal['user_id'];
        $kind   = (string) $goal['kind'];
        $exerciseId = $goal['exercise_id'] !== null ? (int) $goal['exercise_id'] : null;
        $days = 28;

        return match ($kind) {
            'weight' => self::weightSeries($userId, $days),
            'waist_cm' => array_map(
                static fn (array $r): array => ['date' => $r['measured_on'], 'value' => $r['value']],
                BodyMeasurement::series($userId, 'waist_cm', $days)
            ),
            'exercise_weight' => $exerciseId === null ? [] : self::exerciseSeries($userId, $exerciseId, $days, 'top_weight'),
            'e1rm' => $exerciseId === null ? [] : self::exerciseSeries($userId, $exerciseId, $days, 'best_1rm'),
            'workouts_per_week' => self::workoutsPerWeekSeries($userId, $days),
            'streak' => self::streakSeries($userId, $days),
            'custom_number' => self::checkinSeries((int) $goal['id']),
            default => [],
        };
    }

    /** @return array<int, array{date:string, value:float}> */
    private static function weightSeries(int $userId, int $days): array
    {
        $rows = BodyWeight::history($userId, $days);

        return array_map(
            static fn (array $r): array => ['date' => (string) $r['measured_on'], 'value' => (float) $r['weight_kg']],
            $rows
        );
    }

    /** @return array<int, array{date:string, value:float}> */
    private static function exerciseSeries(int $userId, int $exerciseId, int $days, string $field): array
    {
        $rows = WorkoutSet::exerciseProgress($userId, $exerciseId, $days);
        $series = [];

        foreach ($rows as $row) {
            if ($row[$field] === null) {
                continue;
            }

            $series[] = ['date' => (string) $row['session_date'], 'value' => (float) $row[$field]];
        }

        return $series;
    }

    /** @return array<int, array{date:string, value:float}> */
    private static function checkinSeries(int $goalId): array
    {
        $rows = Database::fetchAll(
            'SELECT checked_on, value FROM goal_checkins WHERE goal_id = ? ORDER BY checked_on ASC',
            [$goalId]
        );

        return array_map(
            static fn (array $r): array => ['date' => (string) $r['checked_on'], 'value' => (float) $r['value']],
            $rows
        );
    }

    /** Media móvil semanal de entrenos: un punto por semana, últimas 4 semanas. */
    private static function workoutsPerWeekSeries(int $userId, int $days): array
    {
        $rows = Database::fetchAll(
            'SELECT YEARWEEK(session_date, 3) AS year_week,
                    MIN(session_date) AS week_start,
                    COUNT(DISTINCT id) AS sessions
             FROM workout_sessions
             WHERE user_id = ? AND session_date >= (CURDATE() - INTERVAL ' . max(7, $days) . ' DAY)
             GROUP BY YEARWEEK(session_date, 3)
             ORDER BY year_week ASC',
            [$userId]
        );

        return array_map(
            static fn (array $r): array => ['date' => (string) $r['week_start'], 'value' => (float) $r['sessions']],
            $rows
        );
    }

    private static function workoutsPerWeekAverage(int $userId): ?float
    {
        $series = self::workoutsPerWeekSeries($userId, 28);

        if ($series === []) {
            return 0.0;
        }

        $sum = array_sum(array_column($series, 'value'));

        return round($sum / count($series), 2);
    }

    /**
     * Longitud de la racha al final de cada uno de los últimos $days
     * días, para poder proyectarla igual que cualquier otra magnitud.
     * Se calcula recorriendo hacia atrás una única vez.
     *
     * @return array<int, array{date:string, value:float}>
     */
    private static function streakSeries(int $userId, int $days): array
    {
        $rows = Database::fetchAll(
            'SELECT DISTINCT session_date AS day FROM workout_sessions
              WHERE user_id = ? AND session_date >= (CURDATE() - INTERVAL ' . ($days + 120) . ' DAY)
             UNION
             SELECT DISTINCT entry_date AS day FROM meal_entries
              WHERE user_id = ? AND entry_date >= (CURDATE() - INTERVAL ' . ($days + 120) . ' DAY)',
            [$userId, $userId]
        );

        $active = [];
        foreach ($rows as $row) {
            $active[(string) $row['day']] = true;
        }

        $series = [];
        $streak = 0;
        $cursorStart = date('Y-m-d', strtotime('-' . $days . ' days'));

        // Recorremos desde 120 días antes del inicio de la ventana para
        // que la racha en el primer día de la serie ya venga arrastrada.
        $walkFrom = date('Y-m-d', strtotime($cursorStart . ' -120 days'));
        $cursor = $walkFrom;
        $today = today();

        while ($cursor <= $today) {
            if (isset($active[$cursor])) {
                $streak++;
            } else {
                $streak = 0;
            }

            if ($cursor >= $cursorStart) {
                $series[] = ['date' => $cursor, 'value' => (float) $streak];
            }

            $cursor = date('Y-m-d', strtotime($cursor . ' +1 day'));
        }

        return $series;
    }

    private static function averageLast7Days(int $userId): ?float
    {
        $rows = BodyWeight::history($userId, 10);

        if ($rows === []) {
            return null;
        }

        $recent = array_slice($rows, -7);
        $sum = array_sum(array_map(static fn (array $r): float => (float) $r['weight_kg'], $recent));

        return round($sum / count($recent), 2);
    }

    private static function bestE1rmFor(int $userId, int $exerciseId): ?float
    {
        $value = Database::value(
            'SELECT MAX(estimated_1rm) FROM workout_sets
             WHERE user_id = ? AND exercise_id = ? AND is_warmup = 0 AND estimated_1rm IS NOT NULL',
            [$userId, $exerciseId]
        );

        return $value === null ? null : (float) $value;
    }

    private static function bestWeightFor(int $userId, int $exerciseId): ?float
    {
        $value = Database::value(
            'SELECT MAX(weight_kg) FROM workout_sets
             WHERE user_id = ? AND exercise_id = ? AND is_warmup = 0',
            [$userId, $exerciseId]
        );

        return $value === null ? null : (float) $value;
    }

    // =================================================================
    // Proyección (regresión lineal)
    // =================================================================

    /**
     * @param array<int, array{date:string, value:float}> $series
     * @return array{days:float, date:string, diff_days:int|null}|null
     */
    private static function projectionFor(array $series, float $target, bool $increasing): ?array
    {
        if (count($series) < 2) {
            return null;
        }

        $first = strtotime($series[0]['date']);

        if ($first === false) {
            return null;
        }

        $points = [];
        foreach ($series as $point) {
            $ts = strtotime($point['date']);

            if ($ts === false) {
                continue;
            }

            $points[] = [($ts - $first) / 86400, $point['value']];
        }

        $fit = LinearRegression::fit($points);

        if ($fit === null) {
            return null;
        }

        $lastX = end($points)[0];
        $days = LinearRegression::daysToReach($fit, $lastX, $target, $increasing);

        if ($days === null) {
            return null;
        }

        $date = date('Y-m-d', strtotime($series[array_key_last($series)]['date'] . ' +' . (int) ceil($days) . ' days'));

        return ['days' => $days, 'date' => $date];
    }

    /**
     * Semáforo de una meta: 'green' (a tiempo o ya cumplida), 'yellow'
     * (llegará tarde, pero llegará) o 'red' (no hay proyección posible:
     * estancado, en retroceso, o sin fecha límite y sin datos).
     *
     * @param array<string, mixed> $goal
     * @param array{days:float, date:string}|null $projection
     */
    private static function semaphoreFor(array $goal, ?float $current, ?array $projection, bool $increasing): string
    {
        if ($current !== null) {
            $target = (float) $goal['target_value'];
            $reached = $increasing ? $current >= $target : $current <= $target;

            if ($reached) {
                return 'green';
            }
        }

        if ($projection === null) {
            return 'red';
        }

        $targetDate = $goal['target_date'] ?? null;

        if ($targetDate === null) {
            return 'green';
        }

        return $projection['date'] <= $targetDate ? 'green' : 'yellow';
    }

    /**
     * Cuántos días de diferencia hay entre la fecha proyectada y la
     * fecha objetivo. Positivo = tarde, negativo = se llega antes.
     *
     * @param array<string, mixed> $goal
     * @param array{days:float, date:string}|null $projection
     */
    public static function diffDays(array $goal, ?array $projection): ?int
    {
        if ($projection === null || $goal['target_date'] === null) {
            return null;
        }

        $target = strtotime((string) $goal['target_date']);
        $proj   = strtotime($projection['date']);

        if ($target === false || $proj === false) {
            return null;
        }

        return (int) round(($proj - $target) / 86400);
    }

    // =================================================================
    // Desviación sostenida (> 15 % durante 2 semanas)
    // =================================================================

    /**
     * @param array<string, mixed> $goal
     * @param array{days:float, date:string}|null $projection
     * @return array{percent: float, suggestion: string}|null
     */
    private static function deviationFor(array $goal, ?array $projection): ?array
    {
        if ($goal['target_date'] === null || $goal['start_date'] === null) {
            return null;
        }

        $totalDays = (strtotime((string) $goal['target_date']) - strtotime((string) $goal['start_date'])) / 86400;

        if ($totalDays <= 13) {
            // Metas demasiado cortas para hablar de "2 semanas de desviación".
            return null;
        }

        $diff = self::diffDays($goal, $projection);

        // Sin proyección posible (estancado/retroceso) con fecha límite:
        // eso ya es en sí una desviación total.
        if ($projection === null) {
            $percent = 1.0;
        } else {
            $percent = $totalDays > 0 ? abs((float) $diff) / $totalDays : 0.0;
        }

        if ($percent <= self::DEVIATION_THRESHOLD) {
            return null;
        }

        // "2 semanas": exigimos que la meta lleve activa al menos 14 días,
        // para no avisar el segundo día de haberla creado.
        $ageDays = (strtotime(today()) - strtotime((string) $goal['start_date'])) / 86400;

        if ($ageDays < 14) {
            return null;
        }

        return [
            'percent'    => round($percent * 100, 0),
            'suggestion' => self::suggestionFor($goal),
        ];
    }

    /** Sugerencia concreta según el tipo de meta que se está desviando. */
    private static function suggestionFor(array $goal): string
    {
        return match ((string) $goal['kind']) {
            'weight' => self::isIncreasing($goal)
                ? 'Súbete unas 250-300 kcal al día y revisa que estás entrenando fuerza para que ese peso sea sobre todo músculo.'
                : 'Bájate unas 200-300 kcal al día, o añade un entreno más de cardio o fuerza a la semana.',
            'exercise_weight', 'e1rm' => 'Añade una serie más de este ejercicio a la semana, o baja un poco el peso para ganar repeticiones antes de volver a subirlo.',
            'workouts_per_week' => 'Agenda tus próximos entrenos como si fueran citas: elige ya los días y la hora de esta semana.',
            'streak' => 'Elige el registro más rápido (anotar el peso o una comida) como "mínimo del día" para no romper la racha en los días flojos.',
            'waist_cm' => 'Revisa tu ingesta de sodio y ultraprocesados, y añade algo de trabajo de core o cardio suave.',
            default => 'Revisa tu plan: al ritmo actual no vas a llegar en la fecha que te pusiste.',
        };
    }

    // =================================================================
    // Gráfica SVG
    // =================================================================

    /**
     * Gráfica SVG con la línea objetivo, la real y la proyectada.
     *
     * @param array<string, mixed> $goal
     * @param array<string, mixed> $progress lo que devuelve progressData()
     */
    public static function chartSvg(array $goal, array $progress): string
    {
        $width  = 600;
        $height = 220;
        $padL   = 46;
        $padR   = 16;
        $padT   = 16;
        $padB   = 28;

        $series = $progress['series'];
        $target = (float) $goal['target_value'];
        $startDate = strtotime((string) $goal['start_date']);
        $targetDate = $goal['target_date'] !== null ? strtotime((string) $goal['target_date']) : null;
        $projection = $progress['projection'];

        if ($series === [] || $startDate === false) {
            return '<p class="empty-state empty-state--sm">Todavía no hay datos suficientes para dibujar la gráfica.</p>';
        }

        $firstTs = strtotime($series[0]['date']);
        $lastTs  = strtotime($series[array_key_last($series)]['date']);

        $maxTs = max($lastTs, $targetDate ?? $lastTs, $projection !== null ? strtotime($projection['date']) : $lastTs);
        $minTs = min($firstTs, $startDate);

        if ($maxTs <= $minTs) {
            $maxTs = $minTs + 86400;
        }

        $values = array_column($series, 'value');
        $values[] = $target;
        $minV = min($values);
        $maxV = max($values);

        if (abs($maxV - $minV) < 1e-6) {
            $minV -= 1;
            $maxV += 1;
        }

        // Un poco de margen arriba y abajo para que la línea no toque el borde.
        $spanV = $maxV - $minV;
        $minV -= $spanV * 0.1;
        $maxV += $spanV * 0.1;

        $x = static fn (int $ts): float => $padL + ($ts - $minTs) / ($maxTs - $minTs) * ($width - $padL - $padR);
        $y = static fn (float $v): float => $height - $padB - ($v - $minV) / ($maxV - $minV) * ($height - $padT - $padB);

        $svg = '<svg class="goal-chart" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" '
            . 'aria-label="Progreso de la meta, con la línea objetivo y la proyección">';

        // Eje horizontal.
        $svg .= '<line x1="' . $padL . '" y1="' . ($height - $padB) . '" x2="' . ($width - $padR) . '" y2="' . ($height - $padB) . '" class="goal-chart__axis" />';

        // Línea objetivo (horizontal, discontinua).
        $ty = $y($target);
        $svg .= '<line x1="' . $padL . '" y1="' . round($ty, 1) . '" x2="' . ($width - $padR) . '" y2="' . round($ty, 1) . '" class="goal-chart__target" />';
        $svg .= '<text x="' . ($width - $padR) . '" y="' . round($ty - 6, 1) . '" class="goal-chart__label goal-chart__label--target" text-anchor="end">Objetivo</text>';

        // Línea real.
        $points = [];
        foreach ($series as $point) {
            $ts = strtotime($point['date']);
            if ($ts === false) {
                continue;
            }
            $points[] = round($x($ts), 1) . ',' . round($y((float) $point['value']), 1);
        }
        $svg .= '<polyline points="' . implode(' ', $points) . '" class="goal-chart__actual" />';

        // Último punto real, destacado.
        $lastPoint = end($points);
        [$lx, $ly] = array_map('floatval', explode(',', $lastPoint));
        $svg .= '<circle cx="' . $lx . '" cy="' . $ly . '" r="4" class="goal-chart__dot" />';

        // Línea proyectada, de puntos, desde el último dato real hasta la
        // fecha proyectada (o hasta el borde si no hay proyección).
        if ($projection !== null) {
            $projTs = strtotime($projection['date']);
            if ($projTs !== false) {
                $px = round($x($projTs), 1);
                $py = round($y($target), 1);
                $svg .= '<line x1="' . $lx . '" y1="' . $ly . '" x2="' . $px . '" y2="' . $py . '" class="goal-chart__projection" />';
                $svg .= '<circle cx="' . $px . '" cy="' . $py . '" r="4" class="goal-chart__dot goal-chart__dot--projection" />';
            }
        }

        $svg .= '</svg>';

        return $svg;
    }

    // =================================================================
    // Revisión diaria (cron avisos.php)
    // =================================================================

    /**
     * Revisa todas las metas activas: marca las cumplidas (logro + push),
     * las que ya no tienen remedio (fecha pasada sin cumplir) y avisa por
     * push de las que se están desviando mucho y llevan así 2 semanas.
     *
     * @return array{revisadas:int, cumplidas:int, falladas:int, avisos:int}
     */
    public static function refreshAll(): array
    {
        $goals = Database::fetchAll("SELECT * FROM goals WHERE status = 'active'");

        $resumen = ['revisadas' => 0, 'cumplidas' => 0, 'falladas' => 0, 'avisos' => 0];

        foreach ($goals as $goal) {
            $resumen['revisadas']++;
            $userId = (int) $goal['user_id'];
            $progress = self::progressData($goal);
            $current = $progress['current'];
            $increasing = $progress['increasing'];
            $target = (float) $goal['target_value'];

            $reached = $current !== null && ($increasing ? $current >= $target : $current <= $target);

            if ($reached) {
                Database::query(
                    "UPDATE goals SET status = 'achieved', achieved_at = NOW() WHERE id = ?",
                    [$goal['id']]
                );

                $newly = AchievementService::check($userId, 'goal_achieved');
                self::notifyAchieved($userId, $goal, $newly);
                $resumen['cumplidas']++;
                continue;
            }

            if ($goal['target_date'] !== null && (string) $goal['target_date'] < today()) {
                Database::query("UPDATE goals SET status = 'missed' WHERE id = ?", [$goal['id']]);
                $resumen['falladas']++;
                continue;
            }

            $deviation = $progress['deviation'];

            if ($deviation === null) {
                continue;
            }

            $lastAlert = $goal['last_alert_at'] ?? null;

            if ($lastAlert !== null && (strtotime(today()) - strtotime((string) $lastAlert)) < self::DEVIATION_COOLDOWN_DAYS * 86400) {
                continue;
            }

            Database::query('UPDATE goals SET last_alert_at = ? WHERE id = ?', [today(), $goal['id']]);
            self::notifyDeviation($userId, $goal, $deviation);
            $resumen['avisos']++;
        }

        return $resumen;
    }

    private static function notifyAchieved(int $userId, array $goal, array $newly): void
    {
        $label = self::goalTitle($goal);

        PushService::sendToUser($userId, [
            'title' => '¡Meta cumplida!',
            'body'  => 'Has cumplido tu meta: ' . $label . '.',
            'url'   => '/metas',
            'tag'   => 'goal-achieved-' . $goal['id'],
        ]);
    }

    private static function notifyDeviation(int $userId, array $goal, array $deviation): void
    {
        PushService::sendToUser($userId, [
            'title' => 'Te estás desviando de tu meta',
            'body'  => self::goalTitle($goal) . ': ' . $deviation['suggestion'],
            'url'   => '/metas',
            'tag'   => 'goal-deviation-' . $goal['id'],
        ]);
    }

    /** Título corto para notificaciones y tarjetas. */
    public static function goalTitle(array $goal): string
    {
        if ((string) $goal['kind'] === 'custom_number') {
            return (string) ($goal['label'] ?? 'Tu meta');
        }

        if (in_array((string) $goal['kind'], ['exercise_weight', 'e1rm'], true) && !empty($goal['exercise_name'])) {
            return self::kindLabel((string) $goal['kind']) . ' · ' . $goal['exercise_name'];
        }

        return self::kindLabel((string) $goal['kind']);
    }
}

<?php
/**
 * Fuerzalia - Informe mensual (/informes).
 *
 * Reúne en un solo sitio lo que ya se calcula por separado en varios
 * módulos (entrenos, récords, peso y medidas, nutrición, agua, logros y
 * metas) para un mes de calendario concreto. Lo consume tanto la vista
 * web (pensada para imprimir/guardar como PDF desde el navegador) como
 * PdfWriter, que genera un PDF real en PHP puro con el mismo contenido.
 */

declare(strict_types=1);

final class ReportService
{
    /**
     * Meses (más reciente primero) en los que el usuario tiene algún
     * dato: entrenos, comidas o pesos. Limitado a los últimos 24 para no
     * hacer una lista interminable en cuentas muy antiguas.
     *
     * @return array<int, string> 'aaaa-mm'
     */
    public static function availableMonths(int $userId): array
    {
        $rows = Database::fetchAll(
            "SELECT DISTINCT DATE_FORMAT(d, '%Y-%m') AS ym FROM (
                SELECT session_date AS d FROM workout_sessions WHERE user_id = ?
                UNION SELECT entry_date AS d FROM meal_entries WHERE user_id = ?
                UNION SELECT measured_on AS d FROM body_weights WHERE user_id = ?
             ) t
             ORDER BY ym DESC
             LIMIT 24",
            [$userId, $userId, $userId]
        );

        return array_map(static fn (array $r): string => (string) $r['ym'], $rows);
    }

    /** ¿Es 'aaaa-mm' una fecha de mes válida? */
    public static function isValidMonth(string $month): bool
    {
        return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month);
    }

    /** Etiqueta legible: '2026-09' -> 'septiembre de 2026'. */
    public static function monthLabel(string $month): string
    {
        $ts = strtotime($month . '-01');

        if ($ts === false) {
            return $month;
        }

        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
            7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];

        return $meses[(int) date('n', $ts)] . ' de ' . date('Y', $ts);
    }

    /**
     * Todos los datos del informe de un mes.
     *
     * @return array<string, mixed>
     */
    public static function buildFor(int $userId, string $month): array
    {
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from));

        return [
            'month'        => $month,
            'label'        => self::monthLabel($month),
            'from'         => $from,
            'to'           => $to,
            'summary'      => self::workoutSummary($userId, $from, $to),
            'records'      => self::recordsInMonth($userId, $from, $to),
            'weight'       => self::weightEvolution($userId, $from, $to),
            'measurements' => self::measurementsEvolution($userId, $from, $to),
            'nutrition'    => self::nutritionSummary($userId, $from, $to),
            'water'        => self::waterSummary($userId, $from, $to),
            'sleep'        => self::sleepSummary($userId, $from, $to),
            'achievements' => self::achievementsInMonth($userId, $from, $to),
            'goals'        => self::goalsSummary($userId, $month),
        ];
    }

    /**
     * @return array{sessions:int, days:int, sets:int, volume:float, minutes:int, adherence:int|null}
     */
    private static function workoutSummary(int $userId, string $from, string $to): array
    {
        $row = Database::fetch(
            'SELECT COUNT(DISTINCT s.id)           AS sessions,
                    COUNT(DISTINCT s.session_date)  AS days,
                    COUNT(ws.id)                    AS `sets`,
                    COALESCE(SUM(ws.weight_kg * ws.reps), 0) AS volume,
                    COALESCE(SUM(TIMESTAMPDIFF(MINUTE, s.started_at, s.finished_at)), 0) AS minutes
             FROM workout_sessions s
             LEFT JOIN workout_sets ws ON ws.session_id = s.id AND ws.is_warmup = 0
             WHERE s.user_id = ? AND s.session_date BETWEEN ? AND ?',
            [$userId, $from, $to]
        ) ?? [];

        $days = (int) ($row['days'] ?? 0);
        $totalDaysInMonth = (int) date('t', strtotime($from));

        $plannedPerWeek = CoachService::plannedSessions($userId);
        $plannedForMonth = $plannedPerWeek > 0 ? ($plannedPerWeek / 7) * $totalDaysInMonth : 0.0;
        $adherence = $plannedForMonth > 0 ? (int) round(min(100, $days / $plannedForMonth * 100)) : null;

        return [
            'sessions'  => (int) ($row['sessions'] ?? 0),
            'days'      => $days,
            'sets'      => (int) ($row['sets'] ?? 0),
            'volume'    => (float) ($row['volume'] ?? 0),
            'minutes'   => (int) ($row['minutes'] ?? 0),
            'adherence' => $adherence,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private static function recordsInMonth(int $userId, string $from, string $to): array
    {
        return Database::fetchAll(
            'SELECT pr.*, e.name AS exercise_name
             FROM personal_records pr
             INNER JOIN exercises e ON e.id = pr.exercise_id
             WHERE pr.user_id = ? AND pr.achieved_at BETWEEN ? AND ?
             ORDER BY pr.achieved_at ASC',
            [$userId, $from . ' 00:00:00', $to . ' 23:59:59']
        );
    }

    /**
     * @return array{first:float|null, last:float|null, change:float|null, series: array<int, array{date:string,value:float}>}
     */
    private static function weightEvolution(int $userId, string $from, string $to): array
    {
        $rows = Database::fetchAll(
            'SELECT measured_on, weight_kg FROM body_weights
             WHERE user_id = ? AND measured_on BETWEEN ? AND ?
             ORDER BY measured_on ASC',
            [$userId, $from, $to]
        );

        if ($rows === []) {
            return ['first' => null, 'last' => null, 'change' => null, 'series' => []];
        }

        $series = array_map(
            static fn (array $r): array => ['date' => (string) $r['measured_on'], 'value' => (float) $r['weight_kg']],
            $rows
        );

        $first = $series[0]['value'];
        $last  = end($series)['value'];

        return ['first' => $first, 'last' => $last, 'change' => round($last - $first, 2), 'series' => $series];
    }

    /**
     * @return array<string, array{first:float, last:float, change:float}>
     */
    private static function measurementsEvolution(int $userId, string $from, string $to): array
    {
        $result = [];

        foreach (array_keys(BodyMeasurement::FIELDS) as $field) {
            $rows = Database::fetchAll(
                sprintf(
                    'SELECT measured_on, `%s` AS value FROM body_measurements
                      WHERE user_id = ? AND `%s` IS NOT NULL AND measured_on BETWEEN ? AND ?
                      ORDER BY measured_on ASC',
                    $field,
                    $field
                ),
                [$userId, $from, $to]
            );

            if ($rows === []) {
                continue;
            }

            $first = (float) $rows[0]['value'];
            $last  = (float) end($rows)['value'];

            $result[$field] = ['first' => $first, 'last' => $last, 'change' => round($last - $first, 1)];
        }

        return $result;
    }

    /**
     * @return array{avg_kcal:float, avg_protein:float, avg_carbs:float, avg_fat:float, days_logged:int, total_days:int}
     */
    private static function nutritionSummary(int $userId, string $from, string $to): array
    {
        $rows = MealEntry::totalsBetween($userId, $from, $to);
        $days = count($rows);
        $totalDays = (int) date('t', strtotime($from));

        if ($days === 0) {
            return ['avg_kcal' => 0.0, 'avg_protein' => 0.0, 'avg_carbs' => 0.0, 'avg_fat' => 0.0, 'days_logged' => 0, 'total_days' => $totalDays];
        }

        $sum = ['kcal' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0];

        foreach ($rows as $row) {
            foreach ($sum as $field => $value) {
                $sum[$field] = $value + (float) $row[$field];
            }
        }

        return [
            'avg_kcal'    => round($sum['kcal'] / $days, 0),
            'avg_protein' => round($sum['protein_g'] / $days, 0),
            'avg_carbs'   => round($sum['carbs_g'] / $days, 0),
            'avg_fat'     => round($sum['fat_g'] / $days, 0),
            'days_logged' => $days,
            'total_days'  => $totalDays,
        ];
    }

    /** @return array{avg_ml:int, days_logged:int}|null null si la tabla no tiene datos de ese mes */
    private static function waterSummary(int $userId, string $from, string $to): ?array
    {
        $rows = Database::fetchAll(
            'SELECT log_date, SUM(ml) AS ml FROM water_logs
             WHERE user_id = ? AND log_date BETWEEN ? AND ?
             GROUP BY log_date',
            [$userId, $from, $to]
        );

        if ($rows === []) {
            return null;
        }

        $total = array_sum(array_map(static fn (array $r): int => (int) $r['ml'], $rows));

        return ['avg_ml' => (int) round($total / count($rows)), 'days_logged' => count($rows)];
    }

    /**
     * Sueño: solo si existe la tabla `sleep_logs` (la trae otra rama de
     * esta misma ola de agentes; no forma parte de nuestra migración).
     * Se comprueba en tiempo de ejecución para no romper el informe en
     * las instalaciones donde esa tabla todavía no exista.
     *
     * @return array{avg_hours:float, days_logged:int}|null
     */
    private static function sleepSummary(int $userId, string $from, string $to): ?array
    {
        static $hasTable = null;

        if ($hasTable === null) {
            $hasTable = (bool) Database::value(
                "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sleep_logs'"
            );
        }

        if (!$hasTable) {
            return null;
        }

        $rows = Database::fetchAll(
            'SELECT asleep_min FROM sleep_logs WHERE user_id = ? AND sleep_date BETWEEN ? AND ?',
            [$userId, $from, $to]
        );

        if ($rows === []) {
            return null;
        }

        $sum = array_sum(array_map(static fn (array $r): float => (float) $r['asleep_min'] / 60, $rows));

        return ['avg_hours' => round($sum / count($rows), 1), 'days_logged' => count($rows)];
    }

    /** @return array<int, array<string, mixed>> */
    private static function achievementsInMonth(int $userId, string $from, string $to): array
    {
        return Database::fetchAll(
            'SELECT * FROM achievements WHERE user_id = ? AND earned_at BETWEEN ? AND ? ORDER BY earned_at ASC',
            [$userId, $from . ' 00:00:00', $to . ' 23:59:59']
        );
    }

    /**
     * Metas activas (con su progreso) y las que se cumplieron en el mes.
     *
     * @return array{active: array<int, array<string, mixed>>, achieved: array<int, array<string, mixed>>}
     */
    private static function goalsSummary(int $userId, string $month): array
    {
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from));

        $active = [];
        foreach (GoalService::listForUser($userId, 'active') as $goal) {
            $active[] = ['goal' => $goal, 'progress' => GoalService::progressData($goal)];
        }

        $achieved = Database::fetchAll(
            "SELECT g.*, e.name AS exercise_name FROM goals g
             LEFT JOIN exercises e ON e.id = g.exercise_id
             WHERE g.user_id = ? AND g.status = 'achieved' AND g.achieved_at BETWEEN ? AND ?
             ORDER BY g.achieved_at ASC",
            [$userId, $from . ' 00:00:00', $to . ' 23:59:59']
        );

        return ['active' => $active, 'achieved' => $achieved];
    }
}

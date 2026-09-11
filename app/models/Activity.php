<?php
/**
 * Fuerzalia - Cardio y actividades (correr, bici, nadar, caminar...).
 *
 * Lo que se mide en minutos y kilómetros, no en series. Cada fila puede
 * venir de la mano, de la importación de Apple Salud o de la API de
 * salud; `external_id` (único por usuario) evita duplicar lo que llega
 * de fuera si se importa dos veces.
 */

declare(strict_types=1);

final class Activity extends Model
{
    protected static string $table = 'activities';

    /** Orígenes admitidos (el ENUM de la tabla). */
    public const SOURCES = ['manual', 'apple_health', 'import', 'api'];

    /** Minutos de actividad moderada a la semana que recomienda la OMS. */
    public const WHO_WEEKLY_MINUTES = 150;

    /**
     * Guarda una actividad. Si trae `external_id` y ya existe una con ese
     * identificador, NO se duplica: se devuelve null.
     *
     * @param array<string, mixed> $data
     * @return int|null el id creado, o null si ya estaba
     */
    public static function record(int $userId, array $data): ?int
    {
        $externalId = isset($data['external_id']) && $data['external_id'] !== ''
            ? mb_substr((string) $data['external_id'], 0, 64)
            : null;

        if ($externalId !== null && self::existsExternal($userId, $externalId)) {
            return null;
        }

        return Database::insert('activities', [
            'user_id'       => $userId,
            'activity_date' => (string) $data['activity_date'],
            'kind'          => MetCalculator::isKind((string) ($data['kind'] ?? '')) ? (string) $data['kind'] : 'other',
            'duration_sec'  => max(1, (int) $data['duration_sec']),
            'distance_m'    => isset($data['distance_m']) && $data['distance_m'] !== null ? max(0, (int) $data['distance_m']) : null,
            'avg_hr'        => isset($data['avg_hr']) && $data['avg_hr'] !== null ? (int) $data['avg_hr'] : null,
            'kcal'          => isset($data['kcal']) && $data['kcal'] !== null ? max(0, (int) $data['kcal']) : null,
            'source'        => in_array((string) ($data['source'] ?? 'manual'), self::SOURCES, true) ? (string) $data['source'] : 'manual',
            'external_id'   => $externalId,
            'notes'         => isset($data['notes']) && $data['notes'] !== '' ? mb_substr((string) $data['notes'], 0, 255) : null,
        ]);
    }

    /** ¿Ya tenemos ese registro externo? */
    public static function existsExternal(int $userId, string $externalId): bool
    {
        return Database::value(
            'SELECT id FROM activities WHERE user_id = ? AND external_id = ? LIMIT 1',
            [$userId, $externalId]
        ) !== null;
    }

    /**
     * Cuáles de esos identificadores externos ya están guardados. Se
     * consulta de una vez para no hacer una consulta por actividad.
     *
     * @param array<int, string> $externalIds
     * @return array<string, true>
     */
    public static function existingExternalIds(int $userId, array $externalIds): array
    {
        $ids = array_values(array_unique(array_filter($externalIds, static fn ($v): bool => is_string($v) && $v !== '')));

        if ($ids === []) {
            return [];
        }

        $existing = [];

        // En trozos: un export de años puede traer miles de entrenos y
        // hay un límite de parámetros por consulta preparada.
        foreach (array_chunk($ids, 500) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $rows  = Database::fetchAll(
                'SELECT external_id FROM activities WHERE user_id = ? AND external_id IN (' . $marks . ')',
                array_merge([$userId], $chunk)
            );

            foreach ($rows as $row) {
                $existing[(string) $row['external_id']] = true;
            }
        }

        return $existing;
    }

    /**
     * Últimas actividades de un usuario.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentFor(int $userId, int $limit = 30): array
    {
        $limit = max(1, min(200, $limit));

        return Database::fetchAll(
            'SELECT * FROM activities WHERE user_id = ?
              ORDER BY activity_date DESC, id DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * Minutos de cardio de los últimos N días.
     */
    public static function minutesLastDays(int $userId, int $days = 7): int
    {
        $days = max(1, min(365, $days));

        $seconds = (int) Database::value(
            'SELECT COALESCE(SUM(duration_sec), 0) FROM activities
              WHERE user_id = ? AND activity_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)',
            [$userId]
        );

        return (int) round($seconds / 60);
    }

    /**
     * Minutos de cardio de la semana en curso (de lunes a hoy), que es lo
     * que compara la tarjeta del inicio con la recomendación de la OMS.
     */
    public static function minutesThisWeek(int $userId): int
    {
        $monday = date('Y-m-d', strtotime('monday this week'));

        $seconds = (int) Database::value(
            'SELECT COALESCE(SUM(duration_sec), 0) FROM activities
              WHERE user_id = ? AND activity_date >= ?',
            [$userId, $monday]
        );

        return (int) round($seconds / 60);
    }

    /**
     * Resumen de los últimos N días: sesiones, minutos, kilómetros y kcal.
     *
     * @return array{sessions:int, minutes:int, km:float, kcal:int}
     */
    public static function summaryLastDays(int $userId, int $days = 7): array
    {
        $days = max(1, min(365, $days));

        $row = Database::fetch(
            'SELECT COUNT(*) AS sessions,
                    COALESCE(SUM(duration_sec), 0) AS seconds,
                    COALESCE(SUM(distance_m), 0)   AS meters,
                    COALESCE(SUM(kcal), 0)         AS kcal
               FROM activities
              WHERE user_id = ? AND activity_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)',
            [$userId]
        ) ?? [];

        return [
            'sessions' => (int) ($row['sessions'] ?? 0),
            'minutes'  => (int) round((int) ($row['seconds'] ?? 0) / 60),
            'km'       => round((int) ($row['meters'] ?? 0) / 1000, 2),
            'kcal'     => (int) ($row['kcal'] ?? 0),
        ];
    }

    /**
     * Minutos por semana de las últimas N semanas, para la gráfica.
     * Devuelve una fila por semana con lunes como primer día, rellenando
     * con cero las semanas en que no hubo nada.
     *
     * @return array<int, array{week_start:string, minutes:int, sessions:int}>
     */
    public static function weeklyMinutes(int $userId, int $weeks = 12): array
    {
        $weeks = max(2, min(52, $weeks));

        $rows = Database::fetchAll(
            'SELECT DATE_SUB(activity_date, INTERVAL WEEKDAY(activity_date) DAY) AS week_start,
                    COALESCE(SUM(duration_sec), 0) AS seconds,
                    COUNT(*) AS sessions
               FROM activities
              WHERE user_id = ?
                AND activity_date >= DATE_SUB(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL ' . ($weeks - 1) . ' WEEK)
              GROUP BY week_start
              ORDER BY week_start ASC',
            [$userId]
        );

        $byWeek = [];
        foreach ($rows as $row) {
            $byWeek[(string) $row['week_start']] = [
                'minutes'  => (int) round((int) $row['seconds'] / 60),
                'sessions' => (int) $row['sessions'],
            ];
        }

        $series  = [];
        $current = strtotime('monday this week');

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $week = date('Y-m-d', strtotime("-{$i} week", $current));

            $series[] = [
                'week_start' => $week,
                'minutes'    => $byWeek[$week]['minutes'] ?? 0,
                'sessions'   => $byWeek[$week]['sessions'] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * Reparto por tipo de actividad en los últimos N días.
     *
     * @return array<int, array{kind:string, minutes:int, sessions:int}>
     */
    public static function byKind(int $userId, int $days = 28): array
    {
        $days = max(1, min(365, $days));

        $rows = Database::fetchAll(
            'SELECT kind, COALESCE(SUM(duration_sec), 0) AS seconds, COUNT(*) AS sessions
               FROM activities
              WHERE user_id = ? AND activity_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
              GROUP BY kind
              ORDER BY seconds DESC',
            [$userId]
        );

        return array_map(static fn (array $r): array => [
            'kind'     => (string) $r['kind'],
            'minutes'  => (int) round((int) $r['seconds'] / 60),
            'sessions' => (int) $r['sessions'],
        ], $rows);
    }
}

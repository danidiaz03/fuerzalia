<?php
/**
 * Fuerzalia - Sueño, una fila por noche.
 *
 * `sleep_date` es el día en que TERMINA la noche: si te acuestas el lunes
 * a las 23:30 y te levantas el martes a las 7:00, la fila es del martes.
 * Es el criterio de Apple Salud y el que espera cualquiera al mirar
 * «cuánto dormí anoche».
 */

declare(strict_types=1);

final class SleepLog extends Model
{
    protected static string $table = 'sleep_logs';

    /** Orígenes admitidos (el ENUM de la tabla). */
    public const SOURCES = ['manual', 'apple_health', 'import', 'api'];

    /** Cómo se ha levantado uno, de 1 a 5. */
    public const QUALITY_LABELS = [
        1 => 'Fatal',
        2 => 'Regular',
        3 => 'Normal',
        4 => 'Bien',
        5 => 'Genial',
    ];

    /**
     * Guarda (o sobrescribe) la noche indicada.
     *
     * @param array<string, mixed> $data
     */
    public static function record(int $userId, string $sleepDate, array $data): void
    {
        Database::query(
            'INSERT INTO sleep_logs
                (user_id, sleep_date, in_bed_min, asleep_min, deep_min, rem_min, quality, source, external_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                in_bed_min  = VALUES(in_bed_min),
                asleep_min  = VALUES(asleep_min),
                deep_min    = VALUES(deep_min),
                rem_min     = VALUES(rem_min),
                -- Una sensación anotada a mano no se pierde porque luego
                -- llegue el dato del reloj, que nunca la trae.
                quality     = COALESCE(VALUES(quality), quality),
                source      = VALUES(source),
                external_id = COALESCE(VALUES(external_id), external_id)',
            [
                $userId,
                $sleepDate,
                max(0, min(1440, (int) ($data['in_bed_min'] ?? 0))),
                max(0, min(1440, (int) ($data['asleep_min'] ?? 0))),
                isset($data['deep_min']) && $data['deep_min'] !== null ? max(0, min(1440, (int) $data['deep_min'])) : null,
                isset($data['rem_min']) && $data['rem_min'] !== null ? max(0, min(1440, (int) $data['rem_min'])) : null,
                isset($data['quality']) && $data['quality'] !== null ? max(1, min(5, (int) $data['quality'])) : null,
                in_array((string) ($data['source'] ?? 'manual'), self::SOURCES, true) ? (string) $data['source'] : 'manual',
                isset($data['external_id']) && $data['external_id'] !== '' ? mb_substr((string) $data['external_id'], 0, 64) : null,
            ]
        );
    }

    /**
     * La noche que termina ese día, o null.
     *
     * @return array<string, mixed>|null
     */
    public static function forNight(int $userId, string $sleepDate): ?array
    {
        return Database::fetch(
            'SELECT * FROM sleep_logs WHERE user_id = ? AND sleep_date = ? LIMIT 1',
            [$userId, $sleepDate]
        );
    }

    /** La noche de hoy (es decir, la de anoche), o null. */
    public static function lastNight(int $userId): ?array
    {
        return self::forNight($userId, today());
    }

    /**
     * Historial para la gráfica: los últimos N días, del más antiguo al
     * más reciente.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function history(int $userId, int $days = 30): array
    {
        $days = max(7, min(365, $days));

        return Database::fetchAll(
            'SELECT * FROM sleep_logs
              WHERE user_id = ? AND sleep_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
              ORDER BY sleep_date ASC',
            [$userId]
        );
    }

    /**
     * Media de horas dormidas de los últimos N días, o null si no hay
     * ninguna noche anotada.
     */
    public static function averageHours(int $userId, int $days = 30): ?float
    {
        $days = max(1, min(365, $days));

        $value = Database::value(
            'SELECT AVG(asleep_min) FROM sleep_logs
              WHERE user_id = ? AND sleep_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
                AND asleep_min > 0',
            [$userId]
        );

        return $value === null ? null : round(((float) $value) / 60, 2);
    }

    /**
     * Horas dormidas por semana (media) de las últimas N semanas. Es la
     * mitad «sueño» de la correlación sueño ↔ volumen de Progreso.
     *
     * @return array<string, float> lunes de la semana => horas medias
     */
    public static function weeklyAverageHours(int $userId, int $weeks = 12): array
    {
        $weeks = max(2, min(52, $weeks));

        $rows = Database::fetchAll(
            'SELECT DATE_SUB(sleep_date, INTERVAL WEEKDAY(sleep_date) DAY) AS week_start,
                    AVG(asleep_min) AS avg_min
               FROM sleep_logs
              WHERE user_id = ? AND asleep_min > 0
                AND sleep_date >= DATE_SUB(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL ' . ($weeks - 1) . ' WEEK)
              GROUP BY week_start
              ORDER BY week_start ASC',
            [$userId]
        );

        $series = [];
        foreach ($rows as $row) {
            $series[(string) $row['week_start']] = round(((float) $row['avg_min']) / 60, 2);
        }

        return $series;
    }

    /** Horas y minutos escritos como los diría una persona: «7 h 20 min». */
    public static function durationLabel(?int $minutes): string
    {
        if ($minutes === null || $minutes <= 0) {
            return '—';
        }

        $hours = intdiv($minutes, 60);
        $rest  = $minutes % 60;

        if ($hours === 0) {
            return $rest . ' min';
        }

        return $rest === 0 ? $hours . ' h' : $hours . ' h ' . $rest . ' min';
    }

    /**
     * Minutos entre dos horas «HH:MM», cruzando la medianoche si hace
     * falta (lo normal: te acuestas a las 23:30 y te levantas a las 7:00).
     */
    public static function minutesBetween(string $from, string $to): ?int
    {
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $from, $a) !== 1
            || preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $to, $b) !== 1) {
            return null;
        }

        $start = ((int) $a[1]) * 60 + (int) $a[2];
        $end   = ((int) $b[1]) * 60 + (int) $b[2];

        $minutes = $end - $start;

        if ($minutes <= 0) {
            $minutes += 24 * 60;
        }

        return $minutes;
    }
}

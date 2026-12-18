<?php
/**
 * Fuerzalia - Ventanas de ayuno intermitente.
 *
 * Como mucho hay una fila con ended_at NULL por usuario: el ayuno que
 * tiene abierto ahora mismo. target_hours se copia del protocolo elegido
 * en el momento de empezar, así que cambiar el protocolo después no
 * reescribe el objetivo de un ayuno ya en marcha ni del historial.
 */

declare(strict_types=1);

final class FastingWindow extends Model
{
    protected static string $table = 'fasting_windows';

    /** Protocolos con sus horas de ayuno (el resto son de comida libre). */
    public const PROTOCOLS = [
        'none'   => null,
        '14_10'  => 14.0,
        '16_8'   => 16.0,
        '18_6'   => 18.0,
        '20_4'   => 20.0,
        'custom' => null, // usa users.fasting_custom_hours
    ];

    public const PROTOCOL_LABELS = [
        'none'   => 'Sin ayuno intermitente',
        '14_10'  => '14:10 (14 horas de ayuno)',
        '16_8'   => '16:8 (16 horas de ayuno)',
        '18_6'   => '18:6 (18 horas de ayuno)',
        '20_4'   => '20:4 (20 horas de ayuno)',
        'custom' => 'Personalizado',
    ];

    public const MIN_CUSTOM_HOURS = 6;
    public const MAX_CUSTOM_HOURS = 48;

    /**
     * Horas objetivo del protocolo de un usuario, o null si es 'none'.
     *
     * @param array<string, mixed> $user fila de la tabla users
     */
    public static function targetHoursFor(array $user): ?float
    {
        $protocol = (string) ($user['fasting_protocol'] ?? 'none');

        if ($protocol === 'none') {
            return null;
        }

        if ($protocol === 'custom') {
            $hours = (int) ($user['fasting_custom_hours'] ?? 0);

            return $hours > 0 ? (float) $hours : null;
        }

        return self::PROTOCOLS[$protocol] ?? null;
    }

    /**
     * Ayuno abierto de un usuario ahora mismo, o null si no hay ninguno.
     *
     * @return array<string, mixed>|null
     */
    public static function openFor(int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM fasting_windows WHERE user_id = ? AND ended_at IS NULL ORDER BY id DESC LIMIT 1',
            [$userId]
        );
    }

    /** Empieza un ayuno nuevo (falla en silencio si ya había uno abierto: se reutiliza el existente). */
    public static function start(int $userId, float $targetHours): int
    {
        $open = self::openFor($userId);

        if ($open !== null) {
            return (int) $open['id'];
        }

        return Database::insert('fasting_windows', [
            'user_id'      => $userId,
            'started_at'   => date('Y-m-d H:i:s'),
            'target_hours' => $targetHours,
        ]);
    }

    /** Termina el ayuno abierto de un usuario. Devuelve la fila terminada, o null si no había ninguno. */
    public static function finishOpen(int $userId): ?array
    {
        $open = self::openFor($userId);

        if ($open === null) {
            return null;
        }

        Database::update('fasting_windows', ['ended_at' => date('Y-m-d H:i:s')], ['id' => (int) $open['id']]);

        return self::find((int) $open['id']);
    }

    /**
     * Historial de los últimos ayunos (terminados o no), del más reciente
     * al más antiguo.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function history(int $userId, int $limit = 14): array
    {
        return Database::fetchAll(
            'SELECT * FROM fasting_windows WHERE user_id = ? ORDER BY started_at DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
    }

    /** Horas transcurridas de un ayuno (abierto o terminado). */
    public static function elapsedHours(array $window): float
    {
        $start = strtotime((string) $window['started_at']);
        $end   = $window['ended_at'] !== null ? strtotime((string) $window['ended_at']) : time();

        if ($start === false || $end === false || $end < $start) {
            return 0.0;
        }

        return round(($end - $start) / 3600, 2);
    }

    /** ¿Llegó a cumplir su objetivo de horas? */
    public static function metGoal(array $window): bool
    {
        return self::elapsedHours($window) >= (float) $window['target_hours'];
    }

    /**
     * Ayuno abierto de un usuario que ya ha superado su objetivo de horas
     * y todavía no se ha avisado. Para el cron de recordatorios.
     *
     * @return array<string, mixed>|null
     */
    public static function openPastTarget(int $userId): ?array
    {
        $open = self::openFor($userId);

        if ($open === null || $open['notified_at'] !== null) {
            return null;
        }

        return self::metGoal($open) ? $open : null;
    }

    /** Marca un ayuno como ya avisado (evita repetir el aviso cada hora). */
    public static function markNotified(int $id): void
    {
        Database::update('fasting_windows', ['notified_at' => date('Y-m-d H:i:s')], ['id' => $id]);
    }
}

<?php
/**
 * Fuerzalia - Ciclo menstrual: las reglas anotadas.
 *
 * Solo se usa si la persona enciende el interruptor de Perfil > Salud.
 * Se guarda lo mínimo: cuándo empezó y cuándo terminó cada regla. La
 * estimación de la fase la hace CycleService a partir de estas fechas.
 */

declare(strict_types=1);

final class CycleLog extends Model
{
    protected static string $table = 'cycle_logs';

    /**
     * Reglas de un usuario, de la más reciente a la más antigua.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listFor(int $userId, int $limit = 24): array
    {
        $limit = max(1, min(200, $limit));

        return Database::fetchAll(
            'SELECT * FROM cycle_logs WHERE user_id = ? ORDER BY period_start DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * La última regla anotada, o null.
     *
     * @return array<string, mixed>|null
     */
    public static function latest(int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM cycle_logs WHERE user_id = ? ORDER BY period_start DESC LIMIT 1',
            [$userId]
        );
    }

    /**
     * Anota el inicio de una regla. Si ya había una fila con esa fecha se
     * deja como estaba (el índice único evita duplicarla).
     */
    public static function start(int $userId, string $date, ?string $notes = null): void
    {
        Database::query(
            'INSERT INTO cycle_logs (user_id, period_start, notes) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE notes = VALUES(notes)',
            [$userId, $date, $notes]
        );
    }

    /** Cierra la última regla abierta poniéndole fecha de fin. */
    public static function finish(int $userId, string $date): bool
    {
        $latest = self::latest($userId);

        if ($latest === null || $latest['period_end'] !== null || (string) $latest['period_start'] > $date) {
            return false;
        }

        Database::update('cycle_logs', ['period_end' => $date], ['id' => (int) $latest['id'], 'user_id' => $userId]);

        return true;
    }

    /** ¿Tiene esta persona el seguimiento del ciclo encendido? */
    public static function isEnabledFor(array $user): bool
    {
        return (int) ($user['cycle_enabled'] ?? 0) === 1;
    }
}

<?php
/**
 * Fuerzalia - Registro de peso corporal.
 *
 * Un único valor por día: si se registra dos veces el mismo día, se
 * sobrescribe (ON DUPLICATE KEY UPDATE sobre el índice único).
 */

declare(strict_types=1);

final class BodyWeight extends Model
{
    protected static string $table = 'body_weights';

    /**
     * Registra o actualiza el peso de un día.
     */
    public static function record(
        int $userId,
        string $date,
        float $weightKg,
        ?float $bodyFatPct = null,
        ?string $notes = null
    ): void {
        Database::query(
            'INSERT INTO body_weights (user_id, measured_on, weight_kg, body_fat_pct, notes)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                weight_kg    = VALUES(weight_kg),
                body_fat_pct = VALUES(body_fat_pct),
                notes        = VALUES(notes)',
            [$userId, $date, $weightKg, $bodyFatPct, $notes]
        );
    }

    /**
     * Última medición registrada.
     *
     * @return array<string, mixed>|null
     */
    public static function latest(int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM body_weights WHERE user_id = ? ORDER BY measured_on DESC LIMIT 1',
            [$userId]
        );
    }

    /** Último peso en kg, o null si aún no hay ninguno. */
    public static function latestWeight(int $userId): ?float
    {
        $row = self::latest($userId);

        return $row === null ? null : (float) $row['weight_kg'];
    }

    /**
     * Histórico para la gráfica de evolución.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function history(int $userId, int $days = 180): array
    {
        $days = max(7, min(1825, $days)); // Entero acotado, nunca texto del usuario.

        return Database::fetchAll(
            'SELECT measured_on, weight_kg, body_fat_pct
             FROM body_weights
             WHERE user_id = ? AND measured_on >= (CURDATE() - INTERVAL ' . $days . ' DAY)
             ORDER BY measured_on ASC',
            [$userId]
        );
    }

    /**
     * Diferencia de peso respecto a hace N días (negativo = ha bajado).
     */
    public static function change(int $userId, int $days = 30): ?float
    {
        $days = max(1, min(365, $days));

        $current = self::latestWeight($userId);

        if ($current === null) {
            return null;
        }

        $previous = Database::value(
            'SELECT weight_kg FROM body_weights
             WHERE user_id = ? AND measured_on <= (CURDATE() - INTERVAL ' . $days . ' DAY)
             ORDER BY measured_on DESC LIMIT 1',
            [$userId]
        );

        return $previous === null ? null : round($current - (float) $previous, 2);
    }
}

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

    /**
     * Media móvil de 7 días, HACIA ATRÁS (trailing): para cada registro,
     * la media de los pesos de ese día y los anteriores que caigan dentro
     * de una ventana de 7 días de calendario (no rellena huecos: si un
     * día no tiene pesaje, simplemente no cuenta en la media de ese
     * tramo). Es la serie "trend" de la gráfica de /gym/peso y la que
     * alimenta trendChange().
     *
     * @param array<int, array<string, mixed>> $rows ordenados por fecha
     *        ASC, con measured_on y weight_kg (lo que devuelve history()).
     * @return array<int, float|null> alineado índice a índice con $rows
     */
    public static function movingAverage7(array $rows): array
    {
        $trend = [];
        $count = count($rows);

        for ($i = 0; $i < $count; $i++) {
            $endTs = strtotime((string) $rows[$i]['measured_on']);
            $sum   = 0.0;
            $n     = 0;

            for ($j = $i; $j >= 0; $j--) {
                $ts = strtotime((string) $rows[$j]['measured_on']);

                if ($endTs === false || $ts === false || ($endTs - $ts) > 6 * 86400) {
                    break;
                }

                $sum += (float) $rows[$j]['weight_kg'];
                $n++;
            }

            $trend[] = $n > 0 ? round($sum / $n, 2) : null;
        }

        return $trend;
    }

    /**
     * Variación de la tendencia (media móvil de 7 días) entre el último
     * registro y el punto de tendencia de hace $days días. Null si no hay
     * histórico suficiente para calcularla.
     */
    public static function trendChange(int $userId, int $days = 7): ?float
    {
        $rows = self::history($userId, max(30, $days + 30));

        if (count($rows) < 2) {
            return null;
        }

        $trend     = self::movingAverage7($rows);
        $lastIndex = count($trend) - 1;
        $latest    = $trend[$lastIndex];

        if ($latest === null) {
            return null;
        }

        $targetDate = date('Y-m-d', strtotime((string) $rows[$lastIndex]['measured_on'] . " -{$days} days"));

        // El punto de tendencia más próximo (igual o anterior) a esa fecha.
        $previous = null;
        for ($i = $lastIndex; $i >= 0; $i--) {
            if ((string) $rows[$i]['measured_on'] <= $targetDate) {
                $previous = $trend[$i];
                break;
            }
        }

        return $previous === null ? null : round($latest - $previous, 2);
    }
}

<?php
/**
 * Fuerzalia - Registros de agua bebida.
 *
 * Una fila por cada pulsación de «+250 ml» / «+500 ml»: así «deshacer
 * último» puede borrar exactamente la última fila del día en vez de
 * restar una cantidad que quizá ya no coincide con lo que se pulsó.
 */

declare(strict_types=1);

final class WaterLog extends Model
{
    protected static string $table = 'water_logs';

    /** Cantidades que ofrecen los botones rápidos. */
    public const QUICK_AMOUNTS = [250, 500];

    /** Mililitros totales bebidos en un día. */
    public static function totalForDay(int $userId, string $date): int
    {
        return (int) (Database::value(
            'SELECT COALESCE(SUM(ml), 0) FROM water_logs WHERE user_id = ? AND log_date = ?',
            [$userId, $date]
        ) ?? 0);
    }

    /** Añade un registro y devuelve su id. */
    public static function add(int $userId, string $date, int $ml): int
    {
        return Database::insert('water_logs', [
            'user_id'  => $userId,
            'log_date' => $date,
            'ml'       => $ml,
        ]);
    }

    /**
     * Borra el último registro del día (el botón «deshacer»).
     * Devuelve los ml que tenía esa fila, o null si no había ninguna.
     */
    public static function undoLast(int $userId, string $date): ?int
    {
        $last = Database::fetch(
            'SELECT id, ml FROM water_logs WHERE user_id = ? AND log_date = ? ORDER BY id DESC LIMIT 1',
            [$userId, $date]
        );

        if ($last === null) {
            return null;
        }

        Database::delete('water_logs', ['id' => (int) $last['id']]);

        return (int) $last['ml'];
    }

    /**
     * Resumen para la tarjeta «Agua»: bebido, objetivo, porcentaje y si
     * hay algo que deshacer.
     *
     * @return array{ml:int, goal:int, percent:float, has_entries:bool}
     */
    public static function summaryFor(int $userId, string $date, int $goalMl): array
    {
        $ml = self::totalForDay($userId, $date);

        return [
            'ml'          => $ml,
            'goal'        => $goalMl,
            'percent'     => $goalMl > 0 ? min(100.0, ($ml / $goalMl) * 100) : 0.0,
            'has_entries' => Database::value(
                'SELECT COUNT(*) FROM water_logs WHERE user_id = ? AND log_date = ?',
                [$userId, $date]
            ) > 0,
        ];
    }
}

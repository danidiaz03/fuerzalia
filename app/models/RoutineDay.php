<?php
/**
 * Fuerzalia - Días de una rutina.
 *
 * Estos registros no tienen user_id propio: cuelgan de la rutina.
 * Por eso todos los métodos comprueban la propiedad haciendo JOIN
 * con routines: es la barrera que impide tocar datos de otro usuario.
 */

declare(strict_types=1);

final class RoutineDay extends Model
{
    protected static string $table = 'routine_days';

    /**
     * Devuelve el día solo si la rutina a la que pertenece es del usuario.
     *
     * @return array<string, mixed>|null
     */
    public static function findForUser(int $id, int $userId): ?array
    {
        return Database::fetch(
            'SELECT d.*, r.name AS routine_name, r.user_id
             FROM routine_days d
             INNER JOIN routines r ON r.id = d.routine_id
             WHERE d.id = ? AND r.user_id = ?
             LIMIT 1',
            [$id, $userId]
        );
    }

    /**
     * Días de una rutina.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forRoutine(int $routineId): array
    {
        return Database::fetchAll(
            'SELECT * FROM routine_days WHERE routine_id = ? ORDER BY day_order ASC',
            [$routineId]
        );
    }

    /**
     * Añade un día al final de la rutina.
     *
     * @return int ID del día creado
     */
    public static function addTo(int $routineId, string $name, ?string $notes = null): int
    {
        $nextOrder = (int) Database::value(
            'SELECT COALESCE(MAX(day_order), 0) + 1 FROM routine_days WHERE routine_id = ?',
            [$routineId]
        );

        return Database::insert('routine_days', [
            'routine_id' => $routineId,
            'day_order'  => $nextOrder,
            'name'       => mb_substr(trim($name), 0, 120),
            'notes'      => $notes,
        ]);
    }

    /**
     * Mueve un día arriba o abajo intercambiando su orden con el vecino.
     *
     * @param string $direction 'up' o 'down'
     */
    public static function move(int $dayId, int $userId, string $direction): bool
    {
        $day = self::findForUser($dayId, $userId);

        if ($day === null) {
            return false;
        }

        $comparison = $direction === 'up' ? '<' : '>';
        $order      = $direction === 'up' ? 'DESC' : 'ASC';

        // El vecino inmediato en la dirección pedida.
        $neighbour = Database::fetch(
            "SELECT id, day_order FROM routine_days
             WHERE routine_id = ? AND day_order {$comparison} ?
             ORDER BY day_order {$order} LIMIT 1",
            [$day['routine_id'], $day['day_order']]
        );

        if ($neighbour === null) {
            return false; // Ya está en un extremo.
        }

        Database::transaction(static function () use ($day, $neighbour): void {
            // Valor temporal para no chocar con el índice UNIQUE(routine_id, day_order).
            Database::update('routine_days', ['day_order' => 0], ['id' => $day['id']]);
            Database::update('routine_days', ['day_order' => $day['day_order']], ['id' => $neighbour['id']]);
            Database::update('routine_days', ['day_order' => $neighbour['day_order']], ['id' => $day['id']]);
        });

        return true;
    }

    /**
     * Borra un día (y en cascada sus ejercicios) si es del usuario.
     *
     * Nombre propio en lugar de sobrescribir Model::deleteForUser():
     * el padre devuelve int y PHP no permite estrechar el tipo a bool.
     */
    public static function deleteOwned(int $id, int $userId): bool
    {
        if (self::findForUser($id, $userId) === null) {
            return false;
        }

        return Database::delete('routine_days', ['id' => $id]) > 0;
    }

    /** Renombra un día. */
    public static function rename(int $id, int $userId, string $name, ?string $notes = null): bool
    {
        if (self::findForUser($id, $userId) === null) {
            return false;
        }

        return Database::update(
            'routine_days',
            ['name' => mb_substr(trim($name), 0, 120), 'notes' => $notes],
            ['id' => $id]
        ) >= 0;
    }
}

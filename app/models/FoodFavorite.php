<?php
/**
 * Fuerzalia - Alimentos favoritos.
 *
 * Una fila por (usuario, alimento) marcado con la estrella. Solo se
 * pueden marcar alimentos que el usuario puede ver: los globales y los
 * suyos. Las filas se van solas al borrar la cuenta o el alimento
 * (ON DELETE CASCADE en las dos claves).
 */

declare(strict_types=1);

final class FoodFavorite extends Model
{
    protected static string $table = 'food_favorites';

    /** Tope de favoritos por usuario: la lista tiene que caber en la hoja. */
    public const MAX_PER_USER = 200;

    /**
     * Marca o desmarca un alimento. Es idempotente: pedir dos veces el
     * mismo estado no cambia nada (la cola sin conexión puede repetirlo).
     *
     * @return bool|null el estado final, o null si el alimento no está
     *                   disponible para ese usuario o se llegó al tope
     */
    public static function set(int $userId, int $foodId, bool $favorite): ?bool
    {
        if ($foodId <= 0 || Food::findAvailable($foodId, $userId) === null) {
            return null;
        }

        if (!$favorite) {
            Database::query('DELETE FROM food_favorites WHERE user_id = ? AND food_id = ?', [$userId, $foodId]);

            return false;
        }

        if (self::isFavorite($userId, $foodId)) {
            return true;
        }

        if (self::countFor($userId) >= self::MAX_PER_USER) {
            return null;
        }

        Database::query(
            'INSERT IGNORE INTO food_favorites (user_id, food_id) VALUES (?, ?)',
            [$userId, $foodId]
        );

        return true;
    }

    public static function isFavorite(int $userId, int $foodId): bool
    {
        return Database::value(
            'SELECT 1 FROM food_favorites WHERE user_id = ? AND food_id = ? LIMIT 1',
            [$userId, $foodId]
        ) !== null;
    }

    public static function countFor(int $userId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM food_favorites WHERE user_id = ?', [$userId]);
    }

    /**
     * IDs de los favoritos de un usuario, como claves para buscar rápido.
     *
     * @return array<int, true>
     */
    public static function idSetFor(int $userId): array
    {
        $set = [];

        foreach (Database::fetchAll('SELECT food_id FROM food_favorites WHERE user_id = ?', [$userId]) as $row) {
            $set[(int) $row['food_id']] = true;
        }

        return $set;
    }

    /**
     * Los alimentos favoritos, con el marcado más reciente primero.
     * Si un alimento propio de otro usuario se coló (no debería), el
     * filtro de user_id lo deja fuera.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function foodsFor(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(self::MAX_PER_USER, $limit));

        return Database::fetchAll(
            'SELECT f.*, 1 AS is_favorite, ff.created_at AS favorited_at
             FROM food_favorites ff
             INNER JOIN foods f ON f.id = ff.food_id
             WHERE ff.user_id = ? AND (f.user_id IS NULL OR f.user_id = ?)
             ORDER BY ff.created_at DESC, f.name ASC
             LIMIT ' . $limit,
            [$userId, $userId]
        );
    }
}

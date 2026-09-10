<?php
/**
 * Fuerzalia - Logros conseguidos por cada usuario.
 *
 * El catálogo (títulos, descripciones, iconos y condiciones) vive en
 * AchievementService::DEFINITIONS; aquí solo se guarda qué código se
 * consiguió, cuándo y con qué detalle (meta), y con qué relación entre
 * usuario y código, para no poder conseguir el mismo logro dos veces
 * (índice UNIQUE(user_id, code)).
 */

declare(strict_types=1);

final class Achievement extends Model
{
    protected static string $table = 'achievements';

    /** ¿Ya tiene el usuario ese logro? */
    public static function has(int $userId, string $code): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM achievements WHERE user_id = ? AND code = ?',
            [$userId, $code]
        ) > 0;
    }

    /**
     * Registra un logro. No hace nada si ya lo tenía (la primera
     * comprobación la hace el llamante, pero el UNIQUE es la barrera
     * real: dos peticiones a la vez no pueden duplicarlo).
     *
     * @param array<string, mixed>|null $meta
     */
    public static function earn(int $userId, string $code, ?array $meta = null): void
    {
        Database::query(
            'INSERT INTO achievements (user_id, code, meta)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE id = id',
            [$userId, $code, $meta === null ? null : json_encode($meta, JSON_UNESCAPED_UNICODE)]
        );
    }

    /**
     * Todos los logros conseguidos por un usuario, más recientes primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allFor(int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM achievements WHERE user_id = ? ORDER BY earned_at DESC',
            [$userId]
        );
    }

    /** Códigos ya conseguidos, como lista plana (para comparar con el catálogo). */
    public static function codesFor(int $userId): array
    {
        return array_map(
            static fn (array $row): string => (string) $row['code'],
            self::allFor($userId)
        );
    }
}

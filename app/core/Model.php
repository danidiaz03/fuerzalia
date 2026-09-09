<?php
/**
 * Fuerzalia - Modelo base.
 *
 * Cada modelo declara su tabla y hereda las operaciones habituales.
 * Casi todas las tablas cuelgan de un usuario, así que los métodos
 * "ForUser" añaden siempre el filtro user_id: es la barrera que impide
 * que un usuario vea o modifique datos de otro.
 */

declare(strict_types=1);

abstract class Model
{
    /** Nombre de la tabla en la base de datos. */
    protected static string $table = '';

    /** Columna de clave primaria. */
    protected static string $primaryKey = 'id';

    /**
     * Busca una fila por su ID.
     *
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch(
            sprintf('SELECT * FROM `%s` WHERE `%s` = ? LIMIT 1', static::$table, static::$primaryKey),
            [$id]
        );
    }

    /**
     * Busca una fila por ID comprobando además que pertenece al usuario.
     * Devuelve null si no existe o si es de otro usuario.
     *
     * @return array<string, mixed>|null
     */
    public static function findForUser(int $id, int $userId): ?array
    {
        return Database::fetch(
            sprintf(
                'SELECT * FROM `%s` WHERE `%s` = ? AND `user_id` = ? LIMIT 1',
                static::$table,
                static::$primaryKey
            ),
            [$id, $userId]
        );
    }

    /**
     * Todas las filas de un usuario.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allForUser(int $userId, string $orderBy = 'id DESC'): array
    {
        // $orderBy nunca procede del usuario: es un literal del código.
        return Database::fetchAll(
            sprintf('SELECT * FROM `%s` WHERE `user_id` = ? ORDER BY %s', static::$table, $orderBy),
            [$userId]
        );
    }

    /**
     * Inserta una fila y devuelve su ID.
     *
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        return Database::insert(static::$table, $data);
    }

    /**
     * Actualiza una fila por ID.
     *
     * @param array<string, mixed> $data
     */
    public static function updateById(int $id, array $data): int
    {
        return Database::update(static::$table, $data, [static::$primaryKey => $id]);
    }

    /**
     * Actualiza una fila comprobando la propiedad del usuario.
     *
     * @param array<string, mixed> $data
     */
    public static function updateForUser(int $id, int $userId, array $data): int
    {
        return Database::update(
            static::$table,
            $data,
            [static::$primaryKey => $id, 'user_id' => $userId]
        );
    }

    /** Borra una fila por ID. */
    public static function deleteById(int $id): int
    {
        return Database::delete(static::$table, [static::$primaryKey => $id]);
    }

    /** Borra una fila comprobando la propiedad del usuario. */
    public static function deleteForUser(int $id, int $userId): int
    {
        return Database::delete(static::$table, [static::$primaryKey => $id, 'user_id' => $userId]);
    }

    /** Cuenta las filas de un usuario. */
    public static function countForUser(int $userId): int
    {
        return (int) Database::value(
            sprintf('SELECT COUNT(*) FROM `%s` WHERE `user_id` = ?', static::$table),
            [$userId]
        );
    }
}

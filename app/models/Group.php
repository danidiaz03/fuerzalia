<?php
/**
 * Fuerzalia - Grupos privados (entrenador-y-grupos).
 *
 * «Los del gym de las 7»: un puñado de personas, un tablón y un ranking
 * entre ellas. NADA de un grupo se ve sin sesión y sin ser miembro: no
 * hay ninguna ruta pública, ni siquiera para mirar.
 *
 * `groups` es palabra reservada en MySQL 8, así que en todas las
 * consultas de este archivo va entre acentos graves.
 */

declare(strict_types=1);

final class Group extends Model
{
    protected static string $table = 'groups';

    /** Grupos en los que puede estar una persona a la vez. */
    public const MAX_POR_USUARIO = 20;

    /** Miembros que admite un grupo. */
    public const MAX_MIEMBROS = 100;

    /** Visibilidad: quién puede entrar. */
    public const VISIBILIDADES = [
        'private' => 'Solo yo puedo dar de alta a gente (el enlace no basta)',
        'link'    => 'Cualquiera con el enlace de invitación puede entrar',
    ];

    /** Grupo por su nombre en la URL. */
    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM `groups` WHERE `slug` = ? LIMIT 1', [$slug]);
    }

    /** Grupo por su código de invitación. */
    public static function findByCode(string $code): ?array
    {
        return Database::fetch('SELECT * FROM `groups` WHERE `invite_code` = ? LIMIT 1', [$code]);
    }

    /**
     * Grupos de un usuario, con cuánta gente hay y cuántas publicaciones.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT g.*, m.role AS my_role, m.show_in_ranking,
                    (SELECT COUNT(*) FROM group_members m2 WHERE m2.group_id = g.id) AS members_count,
                    (SELECT COUNT(*) FROM group_posts p WHERE p.group_id = g.id) AS posts_count
             FROM `groups` g
             INNER JOIN group_members m ON m.group_id = g.id AND m.user_id = ?
             ORDER BY g.name ASC',
            [$userId]
        );
    }

    /** ¿En cuántos grupos está ya? */
    public static function countForUser(int $userId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM group_members WHERE user_id = ?',
            [$userId]
        );
    }

    /** Crea el grupo y mete dentro a su dueño. Devuelve el id. */
    public static function createFor(int $ownerId, string $name, ?string $description, string $visibility): int
    {
        $name       = mb_substr(trim($name), 0, 80);
        $visibility = isset(self::VISIBILIDADES[$visibility]) ? $visibility : 'private';

        return Database::transaction(static function () use ($ownerId, $name, $description, $visibility): int {
            $id = Database::insert('groups', [
                'owner_id'    => $ownerId,
                'name'        => $name,
                'slug'        => self::uniqueSlug($name),
                'description' => $description === null || trim($description) === ''
                    ? null
                    : mb_substr(trim($description), 0, 300),
                'visibility'  => $visibility,
                'invite_code' => self::uniqueCode(),
            ]);

            Database::insert('group_members', [
                'group_id' => $id,
                'user_id'  => $ownerId,
                'role'     => 'owner',
            ]);

            return $id;
        });
    }

    /** Cambia el nombre, la descripción y la visibilidad del grupo. */
    public static function updateFor(int $id, string $name, ?string $description, string $visibility): void
    {
        Database::update('groups', [
            'name'        => mb_substr(trim($name), 0, 80),
            'description' => $description === null || trim($description) === ''
                ? null
                : mb_substr(trim($description), 0, 300),
            'visibility'  => isset(self::VISIBILIDADES[$visibility]) ? $visibility : 'private',
        ], ['id' => $id]);
    }

    /** Nuevo código de invitación: el enlace anterior deja de valer. */
    public static function regenerateCode(int $id): string
    {
        $code = self::uniqueCode();

        Database::update('groups', ['invite_code' => $code], ['id' => $id]);

        return $code;
    }

    // =================================================================
    // Slug y código
    // =================================================================

    /**
     * Nombre para la URL a partir del nombre del grupo, único. Si ya
     * existe uno igual se le pega un sufijo corto.
     */
    public static function uniqueSlug(string $name): string
    {
        $base = trim(preg_replace('/-+/', '-', str_replace(' ', '-', normalize_text($name))) ?? '', '-');
        $base = mb_substr($base === '' ? 'grupo' : $base, 0, 40);

        $slug = $base;

        for ($intento = 0; $intento < 20; $intento++) {
            if (self::findBySlug($slug) === null) {
                return $slug;
            }

            $slug = $base . '-' . bin2hex(random_bytes(2));
        }

        return $base . '-' . bin2hex(random_bytes(4));
    }

    /** Código de invitación irrepetible y difícil de adivinar. */
    public static function uniqueCode(): string
    {
        for ($intento = 0; $intento < 20; $intento++) {
            $code = bin2hex(random_bytes(6));

            if (self::findByCode($code) === null) {
                return $code;
            }
        }

        return bin2hex(random_bytes(8));
    }
}

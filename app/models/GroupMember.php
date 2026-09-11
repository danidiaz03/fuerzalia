<?php
/**
 * Fuerzalia - Quién está en cada grupo y con qué papel.
 *
 * Tres papeles: 'owner' (quien lo creó: manda y no se le puede echar),
 * 'admin' (puede borrar publicaciones de cualquiera) y 'member'.
 */

declare(strict_types=1);

final class GroupMember extends Model
{
    protected static string $table = 'group_members';

    /** Papeles con su etiqueta. */
    public const ROLES = [
        'owner'  => 'Dueño',
        'admin'  => 'Administra',
        'member' => 'Miembro',
    ];

    /** La fila de este usuario en este grupo, o null si no es miembro. */
    public static function of(int $groupId, int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM group_members WHERE group_id = ? AND user_id = ? LIMIT 1',
            [$groupId, $userId]
        );
    }

    /** ¿Es miembro? */
    public static function isMember(int $groupId, int $userId): bool
    {
        return self::of($groupId, $userId) !== null;
    }

    /** ¿Manda en el grupo (dueño o administrador)? */
    public static function canModerate(int $groupId, int $userId): bool
    {
        $row = self::of($groupId, $userId);

        return $row !== null && in_array((string) $row['role'], ['owner', 'admin'], true);
    }

    /**
     * Miembros del grupo con su nombre, en orden de papel y alta.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listOf(int $groupId): array
    {
        return Database::fetchAll(
            "SELECT m.*, u.name
             FROM group_members m
             INNER JOIN users u ON u.id = m.user_id
             WHERE m.group_id = ? AND u.is_active = 1
             ORDER BY FIELD(m.role, 'owner', 'admin', 'member'), m.joined_at ASC",
            [$groupId]
        );
    }

    /** Ids de los miembros del grupo. */
    public static function idsOf(int $groupId): array
    {
        return array_map(
            static fn (array $row): int => (int) $row['user_id'],
            Database::fetchAll('SELECT user_id FROM group_members WHERE group_id = ?', [$groupId])
        );
    }

    /** Cuántos son. */
    public static function countOf(int $groupId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM group_members WHERE group_id = ?', [$groupId]);
    }

    /** Mete a alguien en el grupo. No falla si ya estaba. */
    public static function add(int $groupId, int $userId, string $role = 'member'): void
    {
        Database::query(
            'INSERT INTO group_members (group_id, user_id, role)
             VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id = id',
            [$groupId, $userId, isset(self::ROLES[$role]) ? $role : 'member']
        );
    }

    /** Saca a alguien del grupo. Al dueño no se le puede echar. */
    public static function remove(int $groupId, int $userId): bool
    {
        return Database::query(
            "DELETE FROM group_members WHERE group_id = ? AND user_id = ? AND role <> 'owner'",
            [$groupId, $userId]
        )->rowCount() > 0;
    }

    /** Aparecer o no en el ranking del grupo: lo decide cada uno. */
    public static function setRankingVisibility(int $groupId, int $userId, bool $visible): void
    {
        Database::update(
            'group_members',
            ['show_in_ranking' => $visible ? 1 : 0],
            ['group_id' => $groupId, 'user_id' => $userId]
        );
    }
}

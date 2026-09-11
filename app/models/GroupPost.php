<?php
/**
 * Fuerzalia - Publicaciones del tablón de un grupo.
 *
 * Un texto y, si quieres, una tarjeta: tu último entreno, un récord
 * tuyo o la tarjeta de tu semana. Nunca se copia nada: se guarda el id y
 * la tarjeta se pinta con los datos de quien publica.
 */

declare(strict_types=1);

final class GroupPost extends Model
{
    protected static string $table = 'group_posts';

    /** Tipos de tarjeta que se pueden adjuntar. */
    public const ADJUNTOS = ['none', 'workout', 'pr', 'share_card'];

    /** Publicaciones que se traen de una vez. */
    public const POR_PAGINA = 30;

    /**
     * Tablón del grupo: publicaciones con su autor, sus «me gusta» y si
     * quien mira ya le ha dado.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function feedOf(int $groupId, int $viewerId, int $limit = self::POR_PAGINA): array
    {
        $limit = max(1, min(100, $limit));

        return Database::fetchAll(
            'SELECT p.*, u.name AS author_name,
                    (SELECT COUNT(*) FROM group_post_likes l WHERE l.post_id = p.id) AS likes,
                    (SELECT COUNT(*) FROM group_post_likes l WHERE l.post_id = p.id AND l.user_id = ?) AS liked_by_me
             FROM group_posts p
             INNER JOIN users u ON u.id = p.user_id
             WHERE p.group_id = ?
             ORDER BY p.id DESC
             LIMIT ' . $limit,
            [$viewerId, $groupId]
        );
    }

    /** Una publicación con su grupo, para comprobar permisos al borrar. */
    public static function withGroup(int $id): ?array
    {
        return Database::fetch(
            'SELECT p.*, g.slug FROM group_posts p
             INNER JOIN `groups` g ON g.id = p.group_id
             WHERE p.id = ? LIMIT 1',
            [$id]
        );
    }

    /** Publica en el tablón. Devuelve el id. */
    public static function publish(int $groupId, int $userId, string $body, string $kind, ?int $attachedId): int
    {
        if (!in_array($kind, self::ADJUNTOS, true)) {
            $kind = 'none';
        }

        return Database::insert('group_posts', [
            'group_id'      => $groupId,
            'user_id'       => $userId,
            'body'          => mb_substr(trim($body), 0, 1000),
            'attached_kind' => $kind,
            'attached_id'   => in_array($kind, ['workout', 'pr'], true) ? $attachedId : null,
        ]);
    }

    /** Pone o quita el «me gusta». Devuelve si ha quedado marcado. */
    public static function toggleLike(int $postId, int $userId): bool
    {
        $borradas = Database::query(
            'DELETE FROM group_post_likes WHERE post_id = ? AND user_id = ?',
            [$postId, $userId]
        )->rowCount();

        if ($borradas > 0) {
            return false;
        }

        Database::query(
            'INSERT INTO group_post_likes (post_id, user_id) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE id = id',
            [$postId, $userId]
        );

        return true;
    }
}

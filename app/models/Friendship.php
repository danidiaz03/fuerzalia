<?php
/**
 * Fuerzalia - Amistades entre usuarios.
 *
 * Hay una sola fila por pareja de usuarios, guardando quién mandó la
 * solicitud (requester_id) y quién la recibió (addressee_id). La relación
 * es simétrica cuando está aceptada: da igual en qué columna esté cada uno.
 *
 * Por eso casi todas las consultas miran las dos direcciones, y antes de
 * crear una solicitud se comprueba si ya existe la contraria: si Ana ya le
 * había escrito a Beto, que Beto le escriba a Ana no crea una segunda fila,
 * acepta la que ya había.
 */

declare(strict_types=1);

final class Friendship extends Model
{
    protected static string $table = 'friendships';

    /** Solicitudes pendientes que puede tener un usuario a la vez. */
    private const MAX_PENDIENTES = 50;

    /**
     * Relación entre dos usuarios, mirando las dos direcciones.
     *
     * @return array<string, mixed>|null
     */
    public static function between(int $userId, int $otherId): ?array
    {
        return Database::fetch(
            'SELECT * FROM friendships
             WHERE (requester_id = ? AND addressee_id = ?)
                OR (requester_id = ? AND addressee_id = ?)
             LIMIT 1',
            [$userId, $otherId, $otherId, $userId]
        );
    }

    /** ¿Son amigos (solicitud aceptada) estos dos usuarios? */
    public static function areFriends(int $userId, int $otherId): bool
    {
        if ($userId === $otherId) {
            return false;
        }

        $row = self::between($userId, $otherId);

        return $row !== null && $row['status'] === 'accepted';
    }

    /**
     * Amigos de un usuario, ordenados por nombre.
     *
     * Se saca el "otro" de cada fila con un CASE, que es lo que evita tener
     * que hacer dos consultas y unirlas en PHP.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function friendsOf(int $userId): array
    {
        return Database::fetchAll(
            "SELECT u.id, u.name, u.email, f.id AS friendship_id, f.responded_at
             FROM friendships f
             INNER JOIN users u
                 ON u.id = CASE WHEN f.requester_id = ? THEN f.addressee_id ELSE f.requester_id END
             WHERE (f.requester_id = ? OR f.addressee_id = ?)
               AND f.status = 'accepted'
               AND u.is_active = 1
             ORDER BY u.name ASC",
            [$userId, $userId, $userId]
        );
    }

    /**
     * Solicitudes que ha recibido el usuario y aún no ha contestado.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function incoming(int $userId): array
    {
        return Database::fetchAll(
            "SELECT f.id, f.created_at, u.id AS user_id, u.name, u.email
             FROM friendships f
             INNER JOIN users u ON u.id = f.requester_id
             WHERE f.addressee_id = ? AND f.status = 'pending' AND u.is_active = 1
             ORDER BY f.created_at DESC",
            [$userId]
        );
    }

    /**
     * Solicitudes que ha enviado el usuario y siguen sin contestar.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function outgoing(int $userId): array
    {
        return Database::fetchAll(
            "SELECT f.id, f.created_at, u.id AS user_id, u.name, u.email
             FROM friendships f
             INNER JOIN users u ON u.id = f.addressee_id
             WHERE f.requester_id = ? AND f.status = 'pending' AND u.is_active = 1
             ORDER BY f.created_at DESC",
            [$userId]
        );
    }

    /** Cuántas solicitudes tiene el usuario sin contestar (para el aviso del menú). */
    public static function pendingCount(int $userId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM friendships f
             INNER JOIN users u ON u.id = f.requester_id
             WHERE f.addressee_id = ? AND f.status = 'pending' AND u.is_active = 1",
            [$userId]
        );
    }

    /**
     * Envía una solicitud de amistad buscando al otro usuario por su email.
     *
     * Devuelve siempre un texto para el usuario. A propósito NO distingue
     * entre "ese email no existe" y "ya le has escrito": así nadie puede
     * usar el formulario para averiguar qué correos están registrados.
     *
     * @return array{ok:bool, message:string}
     */
    public static function requestByEmail(int $userId, string $email): array
    {
        $generico = 'Si esa persona tiene cuenta en Fuerzalia, ya le ha llegado tu solicitud.';

        if (self::countPending($userId) >= self::MAX_PENDIENTES) {
            return [
                'ok'      => false,
                'message' => 'Tienes demasiadas solicitudes sin contestar. Espera a que respondan antes de enviar más.',
            ];
        }

        $other = User::findByEmail($email);

        if ($other === null || (int) $other['is_active'] !== 1) {
            return ['ok' => true, 'message' => $generico];
        }

        $otherId = (int) $other['id'];

        if ($otherId === $userId) {
            return ['ok' => false, 'message' => 'Ese eres tú.'];
        }

        $existing = self::between($userId, $otherId);

        if ($existing !== null) {
            // Si el otro ya nos había escrito, esto vale como un "sí".
            if ($existing['status'] === 'pending' && (int) $existing['addressee_id'] === $userId) {
                self::accept((int) $existing['id'], $userId);

                return ['ok' => true, 'message' => 'Ya te había enviado una solicitud: ahora sois amigos.'];
            }

            if ($existing['status'] === 'accepted') {
                return ['ok' => true, 'message' => 'Ya sois amigos.'];
            }

            return ['ok' => true, 'message' => $generico];
        }

        Database::insert('friendships', [
            'requester_id' => $userId,
            'addressee_id' => $otherId,
            'status'       => 'pending',
        ]);

        return ['ok' => true, 'message' => $generico];
    }

    /**
     * Acepta una solicitud. Solo puede hacerlo quien la recibió.
     */
    public static function accept(int $id, int $userId): bool
    {
        $updated = Database::query(
            "UPDATE friendships
             SET status = 'accepted', responded_at = NOW()
             WHERE id = ? AND addressee_id = ? AND status = 'pending'",
            [$id, $userId]
        )->rowCount();

        return $updated > 0;
    }

    /**
     * Rechaza una solicitud recibida. Se borra la fila en vez de marcarla:
     * así la otra persona puede volver a intentarlo más adelante y no
     * arrastramos filas muertas.
     */
    public static function decline(int $id, int $userId): bool
    {
        return Database::query(
            "DELETE FROM friendships
             WHERE id = ? AND addressee_id = ? AND status = 'pending'",
            [$id, $userId]
        )->rowCount() > 0;
    }

    /** Cancela una solicitud que había enviado el propio usuario. */
    public static function cancel(int $id, int $userId): bool
    {
        return Database::query(
            "DELETE FROM friendships
             WHERE id = ? AND requester_id = ? AND status = 'pending'",
            [$id, $userId]
        )->rowCount() > 0;
    }

    /**
     * Deshace una amistad, la pida quien la pida.
     *
     * También se retiran las rutinas que se hubieran compartido entre los
     * dos: si ya no sois amigos, no tiene sentido que siga viéndolas. Las
     * copias que cada uno hubiera hecho son suyas y no se tocan.
     */
    public static function remove(int $id, int $userId): bool
    {
        $row = Database::fetch(
            'SELECT * FROM friendships
             WHERE id = ? AND (requester_id = ? OR addressee_id = ?)
             LIMIT 1',
            [$id, $userId, $userId]
        );

        if ($row === null) {
            return false;
        }

        $otherId = (int) $row['requester_id'] === $userId
            ? (int) $row['addressee_id']
            : (int) $row['requester_id'];

        Database::transaction(static function () use ($id, $userId, $otherId): void {
            Database::query(
                'DELETE FROM routine_shares
                 WHERE (owner_id = ? AND shared_with_id = ?)
                    OR (owner_id = ? AND shared_with_id = ?)',
                [$userId, $otherId, $otherId, $userId]
            );

            Database::delete('friendships', ['id' => $id]);
        });

        return true;
    }

    /** Solicitudes que el usuario ha enviado y siguen pendientes. */
    private static function countPending(int $userId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM friendships WHERE requester_id = ? AND status = 'pending'",
            [$userId]
        );
    }
}

<?php
/**
 * Fuerzalia - Notas del entrenador para su cliente.
 *
 * Una nota corta que el cliente ve en su pantalla de inicio. No es un
 * chat: el cliente no contesta aquí, para eso ya tiene el teléfono de su
 * entrenador. Se guarda la última de cada entrenador y punto.
 */

declare(strict_types=1);

final class CoachMessage extends Model
{
    protected static string $table = 'coach_messages';

    /** Notas que se guardan por pareja; las más viejas se van borrando. */
    private const MAX_POR_PAREJA = 20;

    /**
     * Deja una nota para el cliente. Devuelve el id de la nota.
     *
     * Quien llama ya ha comprobado con requireCoachOf() que la relación
     * está activa: aquí solo se guarda.
     */
    public static function send(int $coachId, int $clientId, string $body): int
    {
        $body = mb_substr(trim($body), 0, 500);

        $id = Database::insert('coach_messages', [
            'coach_id'  => $coachId,
            'client_id' => $clientId,
            'body'      => $body,
        ]);

        // Poda: nos quedamos con las últimas, que esto no es un archivo.
        Database::query(
            'DELETE FROM coach_messages
             WHERE coach_id = ? AND client_id = ? AND id <= (
                 SELECT id FROM (
                     SELECT id FROM coach_messages
                     WHERE coach_id = ? AND client_id = ?
                     ORDER BY id DESC LIMIT 1 OFFSET ' . self::MAX_POR_PAREJA . '
                 ) AS corte
             )',
            [$coachId, $clientId, $coachId, $clientId]
        );

        return $id;
    }

    /**
     * Notas que tiene el cliente en su inicio, de entrenadores que siguen
     * siéndolo. Si la relación se corta, las notas dejan de verse.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forClient(int $clientId, int $limit = 3): array
    {
        $limit = max(1, min(20, $limit));

        return Database::fetchAll(
            "SELECT m.id, m.body, m.created_at, u.name AS coach_name
             FROM coach_messages m
             INNER JOIN coach_clients cc
                 ON cc.coach_id = m.coach_id AND cc.client_id = m.client_id AND cc.status = 'active'
             INNER JOIN users u ON u.id = m.coach_id
             WHERE m.client_id = ? AND u.is_active = 1
               AND COALESCE(m.sender_id, m.coach_id) = m.coach_id
             ORDER BY m.created_at DESC
             LIMIT " . $limit,
            [$clientId]
        );
    }

    /**
     * Notas que un entrenador le ha dejado a un cliente suyo.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function betweenPair(int $coachId, int $clientId, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));

        return Database::fetchAll(
            'SELECT id, body, created_at, read_at
             FROM coach_messages
             WHERE coach_id = ? AND client_id = ?
             ORDER BY created_at DESC
             LIMIT ' . $limit,
            [$coachId, $clientId]
        );
    }

    /** El cliente marca como leídas las notas que tiene en su inicio. */
    public static function markRead(int $clientId): void
    {
        Database::query(
            'UPDATE coach_messages SET read_at = NOW()
             WHERE client_id = ? AND read_at IS NULL
               AND COALESCE(sender_id, coach_id) = coach_id',
            [$clientId]
        );
    }

    // =================================================================
    // entrenador-y-grupos: la nota pasa a ser una conversación de dos
    //
    // Las notas antiguas no tienen sender_id (NULL): se leen como
    // escritas por el entrenador, que es lo que eran.
    // =================================================================

    /** Cuántos mensajes se guardan por conversación antes de podar. */
    private const MAX_CONVERSACION = 500;

    /** Adjuntos admitidos en un mensaje. */
    public const ADJUNTOS = ['none', 'photo', 'workout'];

    /**
     * Toda la conversación de una pareja, de lo más antiguo a lo más
     * nuevo (así se lee un chat) y con el adjunto de cada mensaje.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function conversation(int $coachId, int $clientId, int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));

        $rows = Database::fetchAll(
            'SELECT id, coach_id, client_id,
                    COALESCE(sender_id, coach_id) AS sender_id,
                    body, attached_kind, attached_id, created_at, read_at
             FROM coach_messages
             WHERE coach_id = ? AND client_id = ?
             ORDER BY id DESC
             LIMIT ' . $limit,
            [$coachId, $clientId]
        );

        return array_reverse($rows);
    }

    /**
     * Mensajes posteriores a uno dado (lo que pide el sondeo cada 15 s).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function since(int $coachId, int $clientId, int $afterId): array
    {
        return Database::fetchAll(
            'SELECT id, coach_id, client_id,
                    COALESCE(sender_id, coach_id) AS sender_id,
                    body, attached_kind, attached_id, created_at, read_at
             FROM coach_messages
             WHERE coach_id = ? AND client_id = ? AND id > ?
             ORDER BY id ASC
             LIMIT 100',
            [$coachId, $clientId, max(0, $afterId)]
        );
    }

    /**
     * Guarda un mensaje de cualquiera de los dos y devuelve su id.
     *
     * Quien llama ya ha comprobado que la relación está activa y que
     * quien escribe es uno de los dos (ChatService::relationFor()).
     */
    public static function sendFrom(
        int $coachId,
        int $clientId,
        int $senderId,
        string $body,
        string $attachedKind = 'none',
        ?int $attachedId = null
    ): int {
        if (!in_array($attachedKind, self::ADJUNTOS, true)) {
            $attachedKind = 'none';
        }

        $id = Database::insert('coach_messages', [
            'coach_id'      => $coachId,
            'client_id'     => $clientId,
            'sender_id'     => $senderId,
            'body'          => mb_substr(trim($body), 0, 1000),
            'attached_kind' => $attachedKind,
            'attached_id'   => $attachedKind === 'none' ? null : $attachedId,
        ]);

        Database::query(
            'DELETE FROM coach_messages
             WHERE coach_id = ? AND client_id = ? AND id <= (
                 SELECT id FROM (
                     SELECT id FROM coach_messages
                     WHERE coach_id = ? AND client_id = ?
                     ORDER BY id DESC LIMIT 1 OFFSET ' . self::MAX_CONVERSACION . '
                 ) AS corte
             )',
            [$coachId, $clientId, $coachId, $clientId]
        );

        return $id;
    }

    /** Marca como leído lo que le ha escrito el OTRO a quien está mirando. */
    public static function markConversationRead(int $coachId, int $clientId, int $readerId): void
    {
        Database::query(
            'UPDATE coach_messages
             SET read_at = NOW()
             WHERE coach_id = ? AND client_id = ? AND read_at IS NULL
               AND COALESCE(sender_id, coach_id) <> ?',
            [$coachId, $clientId, $readerId]
        );
    }

    /**
     * Mensajes sin leer de un usuario en TODAS sus conversaciones vivas
     * (el número del menú y del inicio).
     */
    public static function unreadCountFor(int $userId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*)
             FROM coach_messages m
             INNER JOIN coach_clients cc
                 ON cc.coach_id = m.coach_id AND cc.client_id = m.client_id AND cc.status = 'active'
             WHERE (m.coach_id = ? OR m.client_id = ?)
               AND m.read_at IS NULL
               AND COALESCE(m.sender_id, m.coach_id) <> ?",
            [$userId, $userId, $userId]
        );
    }

    /** Sin leer de una conversación concreta, para el aviso de la ficha. */
    public static function unreadInConversation(int $coachId, int $clientId, int $readerId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM coach_messages
             WHERE coach_id = ? AND client_id = ? AND read_at IS NULL
               AND COALESCE(sender_id, coach_id) <> ?',
            [$coachId, $clientId, $readerId]
        );
    }

    /** Último mensaje de la conversación (vista previa de la lista). */
    public static function lastOf(int $coachId, int $clientId): ?array
    {
        return Database::fetch(
            'SELECT id, COALESCE(sender_id, coach_id) AS sender_id, body, attached_kind, created_at
             FROM coach_messages
             WHERE coach_id = ? AND client_id = ?
             ORDER BY id DESC LIMIT 1',
            [$coachId, $clientId]
        );
    }
}

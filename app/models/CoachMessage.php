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
             WHERE client_id = ? AND read_at IS NULL',
            [$clientId]
        );
    }
}

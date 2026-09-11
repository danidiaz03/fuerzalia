<?php
/**
 * Fuerzalia - Suscripciones Web Push.
 *
 * Una fila por navegador o dispositivo: el mismo usuario puede tener el
 * móvil, la tablet y el portátil suscritos a la vez.
 *
 * El endpoint es una URL larguísima (los de Apple pasan de 300 caracteres),
 * y MySQL no deja indexar VARCHAR(500) entero con utf8mb4. Por eso la
 * unicidad se apoya en endpoint_hash, el SHA-256 del endpoint: 64 caracteres
 * fijos, índice pequeño y comparaciones exactas.
 */

declare(strict_types=1);

final class PushSubscription extends Model
{
    protected static string $table = 'push_subscriptions';

    /**
     * Todas las suscripciones de un usuario, la más reciente primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM push_subscriptions WHERE user_id = ? ORDER BY id DESC',
            [$userId]
        );
    }

    /** Cuántos dispositivos tiene suscritos. */
    public static function countFor(int $userId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM push_subscriptions WHERE user_id = ?',
            [$userId]
        );
    }

    /**
     * Guarda una suscripción, o la actualiza si ese endpoint ya estaba.
     *
     * El navegador puede renovar las claves de un endpoint que ya tenía
     * (y el endpoint puede haber cambiado de dueño si otra persona usa el
     * mismo dispositivo), así que el ON DUPLICATE KEY reescribe también
     * el user_id y pone el contador de fallos a cero.
     */
    public static function store(
        int $userId,
        string $endpoint,
        string $p256dh,
        string $auth,
        ?string $userAgent
    ): void {
        Database::query(
            'INSERT INTO push_subscriptions
                 (user_id, endpoint, endpoint_hash, p256dh, auth, user_agent)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                 user_id    = VALUES(user_id),
                 p256dh     = VALUES(p256dh),
                 auth       = VALUES(auth),
                 user_agent = VALUES(user_agent),
                 failures   = 0',
            [$userId, $endpoint, self::hash($endpoint), $p256dh, $auth, $userAgent]
        );
    }

    /**
     * Da de baja un endpoint concreto de un usuario.
     * Filtra por user_id para que nadie pueda borrar la suscripción de otro.
     */
    public static function removeEndpoint(int $userId, string $endpoint): int
    {
        return Database::delete('push_subscriptions', [
            'user_id'       => $userId,
            'endpoint_hash' => self::hash($endpoint),
        ]);
    }

    /** Borra todas las suscripciones del usuario (botón «desactivar»). */
    public static function removeAllFor(int $userId): int
    {
        return Database::delete('push_subscriptions', ['user_id' => $userId]);
    }

    /** Envío correcto: se anota la hora y se olvidan los fallos anteriores. */
    public static function markSent(int $id): void
    {
        Database::query(
            'UPDATE push_subscriptions SET last_sent_at = NOW(), failures = 0 WHERE id = ?',
            [$id]
        );
    }

    /**
     * Envío fallido. Al llegar al tope la suscripción se borra: un
     * endpoint que lleva cinco intentos fallando ya no va a revivir, y
     * dejarlo solo alarga el cron cada hora.
     */
    public static function markFailure(int $id): void
    {
        Database::query(
            'UPDATE push_subscriptions SET failures = LEAST(failures + 1, 255) WHERE id = ?',
            [$id]
        );

        Database::query(
            'DELETE FROM push_subscriptions WHERE id = ? AND failures >= ?',
            [$id, PushService::MAX_FAILURES]
        );
    }

    /**
     * IDs de los usuarios que tienen al menos una suscripción activa.
     *
     * @return array<int, int>
     */
    public static function subscribedUserIds(): array
    {
        $filas = Database::fetchAll(
            'SELECT DISTINCT user_id FROM push_subscriptions ORDER BY user_id'
        );

        return array_map(static fn (array $fila): int => (int) $fila['user_id'], $filas);
    }

    private static function hash(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}

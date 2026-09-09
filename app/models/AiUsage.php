<?php
/**
 * Fuerzalia - Contador de peticiones a la IA.
 *
 * Está separado del historial a propósito. Si la cuota se calculara
 * contando filas de ai_conversations, cualquiera podría borrar una
 * conversación desde la interfaz y volver a tener el día entero: la
 * factura de la API la paga el dueño de la clave, así que el contador
 * tiene que vivir donde el usuario no pueda tocarlo.
 */

declare(strict_types=1);

final class AiUsage extends Model
{
    protected static string $table = 'ai_usage_daily';

    /**
     * Suma una petición al contador de hoy.
     * Se llama solo cuando la llamada a la API se ha realizado de verdad.
     */
    public static function increment(int $userId, string $type): void
    {
        if (!isset(AiConversation::TYPES[$type])) {
            $type = 'chat';
        }

        // El índice UNIQUE (user_id, usage_date, type) hace que esto sea
        // atómico: o inserta la fila del día o suma uno a la que ya hay.
        Database::query(
            'INSERT INTO ai_usage_daily (user_id, usage_date, type, requests)
             VALUES (?, CURDATE(), ?, 1)
             ON DUPLICATE KEY UPDATE requests = requests + 1',
            [$userId, $type]
        );
    }

    /** Peticiones hechas hoy de un tipo concreto. */
    public static function countToday(int $userId, string $type): int
    {
        return (int) Database::value(
            'SELECT requests FROM ai_usage_daily
             WHERE user_id = ? AND usage_date = CURDATE() AND type = ?',
            [$userId, $type]
        );
    }

    /**
     * Uso de los últimos días, para mostrarlo en la portada del agente.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recent(int $userId, int $days = 30): array
    {
        $days = max(1, min(365, $days));

        return Database::fetchAll(
            'SELECT usage_date, type, requests
             FROM ai_usage_daily
             WHERE user_id = ? AND usage_date >= (CURDATE() - INTERVAL ' . $days . ' DAY)
             ORDER BY usage_date DESC, type ASC',
            [$userId]
        );
    }
}

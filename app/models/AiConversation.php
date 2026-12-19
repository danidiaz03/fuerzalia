<?php
/**
 * Fuerzalia - Historial de conversaciones con la IA.
 *
 * Se guarda TODO: la petición del usuario y la respuesta del modelo,
 * con el consumo de tokens y el estado. Sirve para tres cosas:
 * mostrar el hilo del chat, controlar el límite diario y poder revisar
 * qué contestó la IA si algo sale raro.
 */

declare(strict_types=1);

final class AiConversation extends Model
{
    protected static string $table = 'ai_conversations';

    public const TYPES = [
        'chat'         => 'Chat',
        'diet_plan'    => 'Plan de dieta',
        'alternatives' => 'Alternativas',
        'photo'        => 'Foto de comida',
        'text_meal'    => 'Comida por texto',
        'label'        => 'Etiqueta nutricional',
        'routine'      => 'Rutina generada',
        'coach'        => 'Coach semanal',
        'recipes'      => 'Ideas de recetas',
        'analysis'     => 'Análisis de entreno o rutina',
    ];

    /**
     * Genera un identificador de hilo (UUID v4).
     */
    public static function newThreadId(): string
    {
        $bytes = random_bytes(16);

        // Marcamos versión 4 y variante RFC 4122.
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * Registra un mensaje del hilo.
     *
     * @param array<string, mixed> $extra model, tokens, response_json, status, error_message
     */
    public static function log(
        int $userId,
        string $threadId,
        string $type,
        string $role,
        string $content,
        array $extra = []
    ): int {
        return Database::insert('ai_conversations', [
            'user_id'       => $userId,
            'thread_id'     => $threadId,
            'type'          => isset(self::TYPES[$type]) ? $type : 'chat',
            'role'          => $role === 'assistant' ? 'assistant' : 'user',
            'content'       => mb_substr($content, 0, 60000),
            'response_json' => isset($extra['response_json'])
                ? json_encode($extra['response_json'], JSON_UNESCAPED_UNICODE)
                : null,
            'model'         => $extra['model'] ?? null,
            'tokens_in'     => isset($extra['tokens_in']) ? (int) $extra['tokens_in'] : null,
            'tokens_out'    => isset($extra['tokens_out']) ? (int) $extra['tokens_out'] : null,
            'status'        => ($extra['status'] ?? 'ok') === 'error' ? 'error' : 'ok',
            'error_message' => isset($extra['error_message'])
                ? mb_substr((string) $extra['error_message'], 0, 500)
                : null,
        ]);
    }

    /**
     * Mensajes de un hilo, en orden.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function thread(int $userId, string $threadId): array
    {
        return Database::fetchAll(
            'SELECT * FROM ai_conversations
             WHERE user_id = ? AND thread_id = ?
             ORDER BY id ASC',
            [$userId, $threadId]
        );
    }

    /**
     * Hilos de chat del usuario, con su primer mensaje como título.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function threadsFor(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));

        return Database::fetchAll(
            "SELECT c.thread_id,
                    MIN(c.created_at) AS started_at,
                    MAX(c.created_at) AS last_at,
                    COUNT(*)          AS messages,
                    -- La vista previa es el PRIMER mensaje del usuario en el hilo
                    -- (antes MIN(content) cogía el menor por orden alfabético).
                    SUBSTRING((SELECT f.content FROM ai_conversations f
                               WHERE f.user_id = ? AND f.thread_id = c.thread_id AND f.role = 'user'
                               ORDER BY f.id ASC LIMIT 1), 1, 90) AS preview
             FROM ai_conversations c
             WHERE c.user_id = ? AND c.type = 'chat'
             GROUP BY c.thread_id
             ORDER BY last_at DESC
             LIMIT " . $limit,
            [$userId, $userId]
        );
    }

    /**
     * Mensajes recientes de un hilo en el formato que espera la API
     * (solo role y content, alternando usuario y asistente).
     *
     * @return array<int, array{role:string, content:string}>
     */
    public static function historyForApi(int $userId, string $threadId, int $maxMessages = 12): array
    {
        $maxMessages = max(2, min(40, $maxMessages));

        $rows = Database::fetchAll(
            "SELECT role, content FROM ai_conversations
             WHERE user_id = ? AND thread_id = ? AND status = 'ok'
             ORDER BY id DESC
             LIMIT " . $maxMessages,
            [$userId, $threadId]
        );

        // Los hemos traído del más nuevo al más viejo: hay que darles la vuelta.
        $rows = array_reverse($rows);

        $messages = [];
        foreach ($rows as $row) {
            $messages[] = [
                'role'    => $row['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => (string) $row['content'],
            ];
        }

        // La API exige que el primer mensaje sea del usuario.
        while ($messages !== [] && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }

        return $messages;
    }

    /**
     * Consumo de tokens del usuario en los últimos días.
     *
     * @return array{tokens_in:int, tokens_out:int, requests:int}
     */
    public static function usage(int $userId, int $days = 30): array
    {
        $days = max(1, min(365, $days));

        $row = Database::fetch(
            'SELECT COALESCE(SUM(tokens_in), 0)  AS tokens_in,
                    COALESCE(SUM(tokens_out), 0) AS tokens_out,
                    COUNT(*)                     AS requests
             FROM ai_conversations
             WHERE user_id = ? AND role = \'assistant\'
               AND created_at >= (CURDATE() - INTERVAL ' . $days . ' DAY)',
            [$userId]
        );

        return [
            'tokens_in'  => (int) ($row['tokens_in'] ?? 0),
            'tokens_out' => (int) ($row['tokens_out'] ?? 0),
            'requests'   => (int) ($row['requests'] ?? 0),
        ];
    }

    /**
     * Última respuesta correcta de un tipo (p. ej. el último análisis del
     * coach), con response_json ya decodificado en la clave 'data'.
     *
     * @return array<string, mixed>|null
     */
    public static function latestOfType(int $userId, string $type): ?array
    {
        if (!isset(self::TYPES[$type])) {
            return null;
        }

        $row = Database::fetch(
            "SELECT * FROM ai_conversations
             WHERE user_id = ? AND type = ? AND role = 'assistant' AND status = 'ok'
               AND response_json IS NOT NULL
             ORDER BY id DESC
             LIMIT 1",
            [$userId, $type]
        );

        if ($row === null) {
            return null;
        }

        $decoded     = json_decode((string) $row['response_json'], true);
        $row['data'] = is_array($decoded) ? $decoded : [];

        return $row;
    }

    /** Borra un hilo completo del usuario. */
    public static function deleteThread(int $userId, string $threadId): int
    {
        return Database::query(
            'DELETE FROM ai_conversations WHERE user_id = ? AND thread_id = ?',
            [$userId, $threadId]
        )->rowCount();
    }
}

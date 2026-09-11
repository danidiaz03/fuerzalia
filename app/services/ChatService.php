<?php
/**
 * Fuerzalia - Chat entre un entrenador y su cliente (entrenador-y-grupos).
 *
 * Una conversación por relación de `coach_clients`, y solo mientras esa
 * relación esté 'active': si cualquiera de los dos la corta, el chat deja
 * de abrirse para ambos al instante.
 *
 * Todo pasa por relationFor(): devuelve la relación SOLO si quien
 * pregunta es uno de los dos. Un tercero nunca obtiene nada, ni por la
 * página ni por el endpoint JSON del sondeo.
 *
 * Los adjuntos son «tarjetas»: una foto de progreso o un entreno que YA
 * son de quien escribe. No se copia nada: se guarda el id y se pinta la
 * tarjeta. La foto se sirve por una ruta propia del chat que comprueba
 * que esa foto se adjuntó de verdad en esta conversación.
 */

declare(strict_types=1);

final class ChatService
{
    /** Como mucho un aviso push cada 10 minutos por conversación. */
    public const PUSH_MINUTOS = 10;

    /** Cada cuánto pregunta el navegador por mensajes nuevos (segundos). */
    public const SONDEO_SEGUNDOS = 15;

    // =================================================================
    // Permisos
    // =================================================================

    /**
     * La relación con la que quiere chatear este usuario, o null.
     *
     * @return array{
     *     id:int, coach_id:int, client_id:int, role:string,
     *     other_id:int, other_name:string, coach_name:string, client_name:string
     * }|null
     */
    public static function relationFor(int $relationId, int $userId): ?array
    {
        $row = Database::fetch(
            "SELECT cc.id, cc.coach_id, cc.client_id,
                    co.name AS coach_name, cl.name AS client_name
             FROM coach_clients cc
             INNER JOIN users co ON co.id = cc.coach_id
             INNER JOIN users cl ON cl.id = cc.client_id
             WHERE cc.id = ? AND cc.status = 'active'
               AND co.is_active = 1 AND cl.is_active = 1
               AND (cc.coach_id = ? OR cc.client_id = ?)
             LIMIT 1",
            [$relationId, $userId, $userId]
        );

        if ($row === null) {
            return null;
        }

        $esEntrenador = (int) $row['coach_id'] === $userId;

        return [
            'id'          => (int) $row['id'],
            'coach_id'    => (int) $row['coach_id'],
            'client_id'   => (int) $row['client_id'],
            'role'        => $esEntrenador ? 'coach' : 'client',
            'other_id'    => $esEntrenador ? (int) $row['client_id'] : (int) $row['coach_id'],
            'other_name'  => $esEntrenador ? (string) $row['client_name'] : (string) $row['coach_name'],
            'coach_name'  => (string) $row['coach_name'],
            'client_name' => (string) $row['client_name'],
        ];
    }

    /** La relación activa entre un entrenador y un cliente concretos. */
    public static function relationBetween(int $coachId, int $clientId): ?array
    {
        $id = Database::value(
            "SELECT id FROM coach_clients
             WHERE coach_id = ? AND client_id = ? AND status = 'active' LIMIT 1",
            [$coachId, $clientId]
        );

        return $id === null ? null : self::relationFor((int) $id, $coachId);
    }

    /**
     * Conversaciones vivas de un usuario, con el último mensaje y los
     * que le faltan por leer. Es la lista de /mi-entrenador.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function conversationsFor(int $userId): array
    {
        $rows = Database::fetchAll(
            "SELECT cc.id, cc.coach_id, cc.client_id,
                    co.name AS coach_name, cl.name AS client_name
             FROM coach_clients cc
             INNER JOIN users co ON co.id = cc.coach_id
             INNER JOIN users cl ON cl.id = cc.client_id
             WHERE cc.status = 'active' AND co.is_active = 1 AND cl.is_active = 1
               AND (cc.coach_id = ? OR cc.client_id = ?)
             ORDER BY cc.accepted_at DESC",
            [$userId, $userId]
        );

        $conversaciones = [];

        foreach ($rows as $row) {
            $esEntrenador = (int) $row['coach_id'] === $userId;

            $conversaciones[] = [
                'id'         => (int) $row['id'],
                'coach_id'   => (int) $row['coach_id'],
                'client_id'  => (int) $row['client_id'],
                'role'       => $esEntrenador ? 'coach' : 'client',
                'other_name' => $esEntrenador ? (string) $row['client_name'] : (string) $row['coach_name'],
                'last'       => CoachMessage::lastOf((int) $row['coach_id'], (int) $row['client_id']),
                'unread'     => CoachMessage::unreadInConversation(
                    (int) $row['coach_id'],
                    (int) $row['client_id'],
                    $userId
                ),
            ];
        }

        return $conversaciones;
    }

    // =================================================================
    // Leer y escribir
    // =================================================================

    /**
     * Mensajes de una conversación ya comprobada, con su tarjeta ya
     * resuelta para pintarla sin más consultas en la vista.
     *
     * @param array<string, mixed> $relation
     * @return array<int, array<string, mixed>>
     */
    public static function messages(array $relation, int $afterId = 0, int $limit = 200): array
    {
        $mensajes = $afterId > 0
            ? CoachMessage::since((int) $relation['coach_id'], (int) $relation['client_id'], $afterId)
            : CoachMessage::conversation((int) $relation['coach_id'], (int) $relation['client_id'], $limit);

        foreach ($mensajes as $i => $mensaje) {
            $mensajes[$i]['card'] = self::card($relation, $mensaje);
        }

        return $mensajes;
    }

    /**
     * Envía un mensaje. Devuelve el resultado con el id, o el motivo por
     * el que no se ha podido enviar.
     *
     * @param array<string, mixed> $relation
     * @return array{ok:bool, message:string, id?:int}
     */
    public static function send(
        array $relation,
        int $senderId,
        string $body,
        string $attachedKind = 'none',
        ?int $attachedId = null
    ): array {
        $body = trim($body);

        if (!in_array($attachedKind, CoachMessage::ADJUNTOS, true)) {
            $attachedKind = 'none';
        }

        if ($attachedKind === 'none') {
            $attachedId = null;
        } elseif (!self::ownsAttachment($senderId, $attachedKind, (int) $attachedId)) {
            return ['ok' => false, 'message' => 'Eso que quieres adjuntar no es tuyo o ya no existe.'];
        }

        if ($body === '' && $attachedKind === 'none') {
            return ['ok' => false, 'message' => 'Escribe algo antes de enviarlo.'];
        }

        if (mb_strlen($body) > 1000) {
            return ['ok' => false, 'message' => 'El mensaje es demasiado largo (máximo 1.000 caracteres).'];
        }

        $id = CoachMessage::sendFrom(
            (int) $relation['coach_id'],
            (int) $relation['client_id'],
            $senderId,
            $body,
            $attachedKind,
            $attachedId
        );

        self::notifyOther($relation, $senderId, $body, $attachedKind);

        return ['ok' => true, 'message' => 'Mensaje enviado.', 'id' => $id];
    }

    /** ¿Es de quien escribe lo que quiere adjuntar? */
    public static function ownsAttachment(int $userId, string $kind, int $attachedId): bool
    {
        if ($attachedId <= 0) {
            return false;
        }

        if ($kind === 'photo') {
            return Database::value(
                'SELECT id FROM progress_photos WHERE id = ? AND user_id = ? LIMIT 1',
                [$attachedId, $userId]
            ) !== null;
        }

        if ($kind === 'workout') {
            return Database::value(
                'SELECT id FROM workout_sessions WHERE id = ? AND user_id = ? LIMIT 1',
                [$attachedId, $userId]
            ) !== null;
        }

        return false;
    }

    /**
     * Datos de la tarjeta adjunta de un mensaje, o null si no lleva.
     *
     * @param array<string, mixed> $relation
     * @param array<string, mixed> $message
     * @return array<string, mixed>|null
     */
    public static function card(array $relation, array $message): ?array
    {
        $kind = (string) ($message['attached_kind'] ?? 'none');
        $id   = (int) ($message['attached_id'] ?? 0);

        if ($kind === 'none' || $id <= 0) {
            return null;
        }

        if ($kind === 'photo') {
            $photo = Database::fetch(
                'SELECT id, user_id, taken_on, pose FROM progress_photos WHERE id = ? LIMIT 1',
                [$id]
            );

            if ($photo === null || (int) $photo['user_id'] !== (int) ($message['sender_id'] ?? 0)) {
                return null;
            }

            return [
                'kind'  => 'photo',
                'title' => 'Foto de progreso',
                'meta'  => ProgressPhoto::poseLabel((string) $photo['pose'])
                    . ' · ' . format_date((string) $photo['taken_on']),
                'src'   => '/chat/' . (int) $relation['id'] . '/foto/' . (int) $photo['id'],
            ];
        }

        $session = Database::fetch(
            'SELECT s.id, s.user_id, s.session_date, s.title,
                    (SELECT COUNT(*) FROM workout_sets ws WHERE ws.session_id = s.id) AS sets_count,
                    (SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0) FROM workout_sets ws
                      WHERE ws.session_id = s.id) AS volume_kg
             FROM workout_sessions s WHERE s.id = ? LIMIT 1',
            [$id]
        );

        if ($session === null || (int) $session['user_id'] !== (int) ($message['sender_id'] ?? 0)) {
            return null;
        }

        return [
            'kind'  => 'workout',
            'title' => trim((string) ($session['title'] ?? '')) !== '' ? (string) $session['title'] : 'Entreno',
            'meta'  => format_date((string) $session['session_date'])
                . ' · ' . plural((int) $session['sets_count'], 'serie', 'series')
                . ' · ' . format_number((float) $session['volume_kg'], 0) . ' kg',
            // Solo su dueño puede abrir el resumen; al otro le basta la tarjeta.
            'href'  => '/gym/entrenos/' . (int) $session['id'] . '/resumen',
            'owner' => (int) $session['user_id'],
        ];
    }

    /**
     * Foto de progreso que se sirve DENTRO del chat.
     *
     * Solo se devuelve si esa foto se adjuntó de verdad en un mensaje de
     * esta conversación: así el otro la ve sin que eso le dé acceso a
     * ninguna otra foto suya.
     *
     * @param array<string, mixed> $relation
     * @return array{path:string, taken_on:string}|null
     */
    public static function attachedPhoto(array $relation, int $photoId): ?array
    {
        $photo = Database::fetch(
            'SELECT p.id, p.user_id, p.path, p.taken_on
             FROM progress_photos p
             INNER JOIN coach_messages m
                 ON m.attached_kind = \'photo\' AND m.attached_id = p.id
                AND m.coach_id = ? AND m.client_id = ?
                AND COALESCE(m.sender_id, m.coach_id) = p.user_id
             WHERE p.id = ?
             LIMIT 1',
            [(int) $relation['coach_id'], (int) $relation['client_id'], $photoId]
        );

        if ($photo === null) {
            return null;
        }

        $path = ProgressPhotoService::absolutePath((string) $photo['path'], (int) $photo['user_id']);

        if ($path === null || !is_file($path)) {
            return null;
        }

        return ['path' => $path, 'taken_on' => (string) $photo['taken_on']];
    }

    // =================================================================
    // Aviso al móvil
    // =================================================================

    /**
     * Avisa al otro de que tiene un mensaje, como mucho una vez cada
     * PUSH_MINUTOS por conversación: escribir cinco frases seguidas no
     * debe convertirse en cinco vibraciones.
     *
     * @param array<string, mixed> $relation
     */
    private static function notifyOther(array $relation, int $senderId, string $body, string $attachedKind): void
    {
        $cambiadas = Database::query(
            'UPDATE coach_clients
             SET last_push_at = NOW()
             WHERE id = ? AND (last_push_at IS NULL OR last_push_at < (NOW() - INTERVAL ? MINUTE))',
            [(int) $relation['id'], self::PUSH_MINUTOS]
        )->rowCount();

        if ($cambiadas === 0) {
            return;
        }

        $esEntrenador = $senderId === (int) $relation['coach_id'];
        $destino      = $esEntrenador ? (int) $relation['client_id'] : (int) $relation['coach_id'];
        $quien        = $esEntrenador ? (string) $relation['coach_name'] : (string) $relation['client_name'];

        $resumen = trim($body) !== ''
            ? mb_substr($body, 0, 120)
            : ($attachedKind === 'photo' ? 'Te ha mandado una foto.' : 'Te ha mandado un entreno.');

        $ruta = $esEntrenador
            ? '/mi-entrenador'
            : '/entrenador/clientes/' . (int) $relation['client_id'] . '/chat';

        CoachService::notify($destino, 'Mensaje de ' . $quien, $resumen, $ruta);
    }
}

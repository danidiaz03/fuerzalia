<?php
/**
 * Fuerzalia - Chat entre entrenador y cliente (entrenador-y-grupos).
 *
 * Un chat de verdad, con las dos direcciones, sobre la misma tabla
 * `coach_messages` de las notas de antes. Solo hablan los dos de una
 * relación 'active': cualquier tercero se queda fuera, tanto en la
 * página como en el endpoint JSON del sondeo.
 *
 * Funciona sin JavaScript: el formulario hace POST y recarga. Con JS,
 * chat.js envía por fetch y pregunta por mensajes nuevos cada 15
 * segundos mientras la pestaña está a la vista.
 */

declare(strict_types=1);

final class ChatController extends Controller
{
    /** GET /entrenador/clientes/{id}/chat — la pantalla del entrenador */
    public function coach(string $id): void
    {
        $user     = $this->requireCoach();
        $clientId = (int) $id;
        $client   = $this->requireCoachOf($clientId);

        $relation = ChatService::relationBetween((int) $user['id'], $clientId);

        if ($relation === null) {
            $this->denyAccess('Esa persona no es cliente tuyo.');
        }

        $this->activeNav = 'coach';
        $this->pageTitle = 'Chat con ' . $client['name'];

        $this->renderChat($relation, (int) $user['id'], '/entrenador/clientes/' . $clientId, 'Ficha de ' . $client['name']);
    }

    /**
     * GET /mi-entrenador — la pantalla del cliente.
     *
     * alta-entrenador: ya no salta directo al chat. Con un entrenador es
     * su «casa»: quién es, el programa, el check-in, los últimos
     * mensajes y qué le deja ver (que se cambia aquí mismo).
     */
    public function client(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $conversaciones = array_values(array_filter(
            ChatService::conversationsFor($userId),
            static fn (array $c): bool => $c['role'] === 'client'
        ));

        $this->activeNav = 'dashboard';
        $this->pageTitle = 'Mi entrenador';

        $assignment = ProgramAssignment::activeForClient($userId);
        $coaches    = [];

        foreach ($conversaciones as $conversacion) {
            $coachId  = (int) $conversacion['coach_id'];
            $relacion = CoachClient::between($coachId, $userId);
            $profile  = CoachProfile::forUser($coachId);

            $coaches[] = [
                'conversation' => $conversacion,
                'profile'      => $profile,
                'labels'       => CoachProfile::specialtyLabels($profile),
                'hasPhoto'     => CoachProfile::hasPhoto($profile),
                'shares'       => CoachClient::shares($relacion),
                'messages'     => array_slice(CoachMessage::conversation($coachId, $userId, 3), -3),
                'assignment'   => $assignment !== null && (int) $assignment['coach_id'] === $coachId ? $assignment : null,
            ];
        }

        $invites = CoachClient::pendingInvitesFor($userId);

        foreach ($invites as $i => $invite) {
            $invites[$i]['profile'] = CoachProfile::forUser((int) $invite['coach_id']);
        }

        $this->render('coach/my-coach', [
            'coaches'    => $coaches,
            'invites'    => $invites,
            'assignment' => $assignment,
            'due'        => ProgramService::dueCheckin($userId),
            'compartir'  => CoachClient::COMPARTIR,
            'me'         => $userId,
        ]);
    }

    /** POST /mi-entrenador/{relacion}/compartir — el cliente cambia qué comparte */
    public function updateShares(string $relacion): void
    {
        $user     = $this->requireAuth();
        $relation = $this->requireRelation((int) $relacion, (int) $user['id']);

        if ($relation['role'] !== 'client') {
            $this->denyAccess('Eso lo decide tu cliente.');
        }

        CoachClient::updateShares((int) $relation['id'], (int) $user['id'], $_POST);
        Audit::log((int) $user['id'], (int) $user['id'], 'coach_shares', 'coach_clients', (int) $relation['id']);

        flash('success', 'Guardado. ' . $relation['coach_name'] . ' ya solo ve lo que has dejado marcado.');
        redirect('/mi-entrenador');
    }

    /**
     * POST /mi-entrenador/{relacion}/objetivos — el cliente adopta las
     * calorías y la proteína que le propone su entrenador. Lo hace él:
     * el entrenador nunca cambia sus objetivos.
     */
    public function adoptTargets(string $relacion): void
    {
        $user       = $this->requireAuth();
        $userId     = (int) $user['id'];
        $relation   = $this->requireRelation((int) $relacion, $userId);
        $assignment = ProgramAssignment::activeForClient($userId);

        if ($relation['role'] !== 'client'
            || $assignment === null
            || (int) $assignment['coach_id'] !== (int) $relation['coach_id']
            || (int) ($assignment['target_kcal'] ?? 0) <= 0
        ) {
            flash('error', 'Tu entrenador no te ha propuesto objetivos.');
            redirect('/mi-entrenador');
        }

        $kcal    = (int) $assignment['target_kcal'];
        $protein = (int) ($assignment['target_protein_g'] ?? 0);
        $protein = $protein > 0 ? $protein : (int) round($kcal * 0.25 / 4);
        $fat     = (int) round($kcal * 0.25 / 9);
        $carbs   = max(0, (int) round(($kcal - $protein * 4 - $fat * 9) / 4));

        UserProfile::saveFor($userId, [
            'macros_manual'    => 1,
            'target_kcal'      => $kcal,
            'target_protein_g' => $protein,
            'target_carbs_g'   => $carbs,
            'target_fat_g'     => $fat,
        ]);

        flash('success', 'Listo: tu objetivo es ' . format_number($kcal, 0) . ' kcal y ' . $protein . ' g de proteína. Lo cambias en Perfil cuando quieras.');
        redirect('/mi-entrenador');
    }

    /** GET /mi-entrenador/{relacion} — con más de un entrenador, uno concreto */
    public function clientChat(string $relacion): void
    {
        $user     = $this->requireAuth();
        $userId   = (int) $user['id'];
        $relation = $this->requireRelation((int) $relacion, $userId);

        $this->activeNav = 'dashboard';
        $this->pageTitle = 'Chat con ' . $relation['other_name'];

        $volver = $relation['role'] === 'coach'
            ? ['/entrenador/clientes/' . (int) $relation['client_id'], 'Ficha del cliente']
            : ['/mi-entrenador', 'Mi entrenador'];

        $this->renderChat($relation, $userId, $volver[0], $volver[1]);
    }

    /** POST /chat/{relacion}/enviar */
    public function send(string $relacion): void
    {
        $user     = $this->requireRealAccount();
        $userId   = (int) $user['id'];
        $relation = $this->requireRelation((int) $relacion, $userId);

        $datos = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;

        $resultado = ChatService::send(
            $relation,
            $userId,
            (string) ($datos['body'] ?? ''),
            (string) ($datos['attached_kind'] ?? 'none'),
            isset($datos['attached_id']) && $datos['attached_id'] !== '' ? (int) $datos['attached_id'] : null
        );

        if (is_json_request()) {
            if (!$resultado['ok']) {
                $this->jsonError($resultado['message'], 422);
            }

            $mensajes = ChatService::messages($relation, (int) ($datos['after_id'] ?? 0) ?: ((int) $resultado['id'] - 1));

            $this->jsonOk(['messages' => $this->publicMessages($mensajes, $userId)]);
        }

        if (!$resultado['ok']) {
            flash('error', $resultado['message']);
        }

        redirect($this->chatPathFor($relation, $userId));
    }

    /** GET /api/chat/{relacion}/desde/{id} — el sondeo cada 15 segundos */
    public function since(string $relacion, string $id): void
    {
        $user     = $this->requireAuth();
        $userId   = (int) $user['id'];
        $relation = $this->requireRelation((int) $relacion, $userId);

        $mensajes = ChatService::messages($relation, max(0, (int) $id));

        CoachMessage::markConversationRead(
            (int) $relation['coach_id'],
            (int) $relation['client_id'],
            $userId
        );

        $this->jsonOk([
            'messages' => $this->publicMessages($mensajes, $userId),
            'unread'   => CoachMessage::unreadCountFor($userId),
        ]);
    }

    /**
     * GET /chat/{relacion}/foto/{id}
     *
     * La foto de progreso que el otro ha adjuntado al chat. No abre la
     * puerta a sus demás fotos: solo sirve las que se adjuntaron de
     * verdad en ESTA conversación.
     */
    public function photo(string $relacion, string $id): void
    {
        $user     = $this->requireAuth();
        $relation = $this->requireRelation((int) $relacion, (int) $user['id']);

        $photo = ChatService::attachedPhoto($relation, (int) $id);

        if ($photo === null) {
            http_response_code(404);
            $this->render('errors/404', [], false);

            return;
        }

        if (!headers_sent()) {
            header('Content-Type: image/jpeg');
            header('Content-Length: ' . (string) filesize($photo['path']));
            header('X-Content-Type-Options: nosniff');
            header('Content-Disposition: inline; filename="progreso-' . $photo['taken_on'] . '.jpg"');
            header('Cache-Control: private, max-age=600, no-store');
        }

        readfile($photo['path']);
        exit;
    }

    // =================================================================
    // Apoyo
    // =================================================================

    /**
     * La relación, o fuera. Es la única comprobación de permisos del
     * chat: si no eres uno de los dos, no hay conversación.
     *
     * @return array<string, mixed>
     */
    private function requireRelation(int $relationId, int $userId): array
    {
        $relation = ChatService::relationFor($relationId, $userId);

        if ($relation === null) {
            $this->denyAccess('Esta conversación no es tuya.');
        }

        return $relation;
    }

    /**
     * Pinta la pantalla del chat (la misma para los dos lados).
     *
     * @param array<string, mixed> $relation
     */
    private function renderChat(array $relation, int $userId, string $backPath, string $backLabel): void
    {
        $mensajes = ChatService::messages($relation);

        CoachMessage::markConversationRead(
            (int) $relation['coach_id'],
            (int) $relation['client_id'],
            $userId
        );

        $lastId = $mensajes === [] ? 0 : (int) $mensajes[count($mensajes) - 1]['id'];

        $this->render('coach/chat', [
            'relation'  => $relation,
            'messages'  => $mensajes,
            'me'        => $userId,
            'lastId'    => $lastId,
            'backPath'  => $backPath,
            'backLabel' => $backLabel,
            'photos'    => ProgressPhoto::listFor($userId),
            'workouts'  => Database::fetchAll(
                'SELECT id, session_date, title FROM workout_sessions
                 WHERE user_id = ? ORDER BY session_date DESC, id DESC LIMIT 10',
                [$userId]
            ),
        ]);
    }

    /** A dónde volver tras enviar sin JavaScript. */
    private function chatPathFor(array $relation, int $userId): string
    {
        return (int) $relation['coach_id'] === $userId
            ? '/entrenador/clientes/' . (int) $relation['client_id'] . '/chat'
            : '/mi-entrenador/' . (int) $relation['id'];
    }

    /**
     * Los mensajes tal y como los recibe el navegador: sin ids de otras
     * tablas ni nada que no haga falta para pintarlos.
     *
     * @param array<int, array<string, mixed>> $messages
     * @return array<int, array<string, mixed>>
     */
    private function publicMessages(array $messages, int $userId): array
    {
        $salida = [];

        foreach ($messages as $message) {
            $card = $message['card'] ?? null;

            $salida[] = [
                'id'      => (int) $message['id'],
                'mine'    => (int) $message['sender_id'] === $userId,
                'body'    => (string) $message['body'],
                'at'      => (string) $message['created_at'],
                'time'    => date('H:i', strtotime((string) $message['created_at'])),
                'day'     => format_date(substr((string) $message['created_at'], 0, 10)),
                'card'    => $card === null ? null : [
                    'kind'  => (string) $card['kind'],
                    'title' => (string) $card['title'],
                    'meta'  => (string) $card['meta'],
                    'src'   => isset($card['src']) ? url((string) $card['src']) : null,
                ],
            ];
        }

        return $salida;
    }
}

<?php
/**
 * Fuerzalia - Asistente con IA: portada, chat y alternativas.
 *
 * La clave de la API se queda en el servidor. El navegador solo habla
 * con estos endpoints, que exigen sesión iniciada y token CSRF.
 */

declare(strict_types=1);

final class AiController extends Controller
{
    protected string $activeNav = 'ai';

    /** GET /ia */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $profile = UserProfile::forUser($userId);

        $this->pageTitle = 'Tu asistente';
        $this->render('ai/index', [
            'available'    => AIService::isConfigured($userId),
            'reason'       => AIService::unavailableReason($userId),
            'profileReady' => UserProfile::isComplete($profile),
            'chatQuota'    => AIService::quota($userId, 'chat'),
            'planQuota'    => AIService::quota($userId, 'diet_plan'),
            'altQuota'     => AIService::quota($userId, 'alternatives'),
            'photoQuota'   => AIService::quota($userId, 'photo'),
            'routineQuota' => AIService::quota($userId, 'routine'),
            'coachQuota'   => AIService::quota($userId, 'coach'),
            'threads'      => AiConversation::threadsFor($userId, 8),
            'plans'        => array_slice(DietPlan::listForUser($userId), 0, 5),
            'activePlan'   => DietPlan::activeFor($userId),
            'usage'        => AiConversation::usage($userId, 30),
            'coachLatest'  => AiConversation::latestOfType($userId, 'coach'),
            'connection'   => AIService::connectionFor($userId),
        ]);
    }

    // =================================================================
    // Chat libre
    // =================================================================

    /** GET /ia/chat?hilo=UUID */
    public function chat(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $threadId = $this->requestedThreadId();
        $messages = $threadId !== null ? AiConversation::thread($userId, $threadId) : [];

        // Un hilo vacío es un hilo de otro usuario o inexistente.
        if ($threadId !== null && $messages === []) {
            $threadId = null;
        }

        $this->pageTitle = 'Chat con tu asistente';
        $this->render('ai/chat', [
            'available' => AIService::isConfigured($userId),
            'reason'    => AIService::unavailableReason($userId),
            'threadId'  => $threadId,
            'messages'  => $messages,
            'quota'     => AIService::quota($userId, 'chat'),
            'threads'   => AiConversation::threadsFor($userId, 10),
        ]);
    }

    /**
     * POST /ia/chat
     * Responde JSON si viene por fetch; si no, recarga la página del hilo.
     */
    public function sendMessage(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        $message  = mb_substr($v->string('message'), 0, 4000);
        $threadId = $this->validThreadId($userId, (string) $v->value('thread_id', ''));

        if ($message === '') {
            $this->respondError('Escribe una pregunta.', '/ia/chat' . ($threadId ? '?hilo=' . $threadId : ''));
        }

        $result = AIService::chat($userId, $threadId, $message);

        if (!$result['ok']) {
            $this->respondError(
                (string) $result['error'],
                '/ia/chat' . ($threadId ? '?hilo=' . $threadId : '')
            );
        }

        if (is_json_request()) {
            $this->jsonOk([
                'thread_id' => $result['thread_id'],
                'reply'     => $result['text'],
                'quota'     => AIService::quota($userId, 'chat'),
            ]);
        }

        redirect('/ia/chat?hilo=' . $result['thread_id']);
    }

    /** POST /ia/chat/borrar */
    public function deleteThread(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $threadId = $this->validThreadId($userId, (string) input('thread_id', ''));

        if ($threadId !== null) {
            AiConversation::deleteThread($userId, $threadId);
            flash('success', 'Conversación eliminada.');
        }

        redirect('/ia/chat');
    }

    // =================================================================
    // Alternativas a una comida
    // =================================================================

    /** GET /ia/alternativas */
    public function alternativesForm(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        // Si viene de una entrada del diario, precargamos su descripción.
        $prefill = '';
        $entryId = (int) input('comida', 0);

        if ($entryId > 0) {
            $entry = MealEntry::findForUser($entryId, $userId);

            if ($entry !== null) {
                $prefill = sprintf(
                    '%s (%s): %s g, %d kcal, P %sg / HC %sg / G %sg',
                    MealEntry::mealLabel((string) $entry['meal_type']),
                    format_date((string) $entry['entry_date']),
                    number_value((float) $entry['quantity_g'], 0),
                    (int) round((float) $entry['kcal']),
                    number_value((float) $entry['protein_g'], 1),
                    number_value((float) $entry['carbs_g'], 1),
                    number_value((float) $entry['fat_g'], 1)
                );

                $prefill = $entry['label'] . ' — ' . $prefill;
            }
        }

        $this->pageTitle = 'Alternativas a una comida';
        $this->render('ai/alternatives', [
            'available' => AIService::isConfigured($userId),
            'reason'    => AIService::unavailableReason($userId),
            'quota'     => AIService::quota($userId, 'alternatives'),
            'prefill'   => $prefill,
            'answer'    => Session::get('_ai_alternatives'),
            'question'  => Session::get('_ai_alternatives_q'),
        ]);

        // El resultado se muestra una sola vez.
        Session::forget('_ai_alternatives');
        Session::forget('_ai_alternatives_q');
    }

    /** POST /ia/alternativas */
    public function alternatives(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v           = new Validator($_POST);
        $description = mb_substr($v->string('meal'), 0, 1500);
        $context     = mb_substr($v->string('context'), 0, 500);

        if ($description === '') {
            $this->backWithErrors(['meal' => 'Describe la comida que quieres cambiar.'], '/ia/alternativas');
        }

        $result = AIService::suggestAlternatives($userId, $description, $context ?: null);

        if (!$result['ok']) {
            flash('error', (string) $result['error']);
            redirect('/ia/alternativas');
        }

        // Guardamos la respuesta en la sesión para mostrarla tras el redirect
        // (patrón POST-Redirect-GET: recargar no repite la petición a la IA).
        Session::set('_ai_alternatives', $result['text']);
        Session::set('_ai_alternatives_q', $description);

        redirect('/ia/alternativas');
    }

    // =================================================================
    // Utilidades
    // =================================================================

    /** Identificador de hilo pedido en la URL, si tiene forma de UUID. */
    private function requestedThreadId(): ?string
    {
        $raw = (string) input('hilo', '');

        return preg_match('/^[0-9a-f\-]{36}$/i', $raw) === 1 ? $raw : null;
    }

    /**
     * Comprueba que el hilo existe y es del usuario.
     * Devuelve null si no, para empezar uno nuevo en lugar de fallar.
     */
    private function validThreadId(int $userId, string $raw): ?string
    {
        if (preg_match('/^[0-9a-f\-]{36}$/i', $raw) !== 1) {
            return null;
        }

        $exists = (int) Database::value(
            'SELECT COUNT(*) FROM ai_conversations WHERE user_id = ? AND thread_id = ?',
            [$userId, $raw]
        );

        return $exists > 0 ? $raw : null;
    }

    /** Error en el formato que corresponda a la petición. */
    private function respondError(string $message, string $fallbackUrl): never
    {
        if (is_json_request()) {
            $this->jsonError($message, 422);
        }

        flash('error', $message);
        redirect($fallbackUrl);
    }
}

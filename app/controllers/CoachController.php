<?php
/**
 * Fuerzalia - Coach semanal con IA.
 *
 * Analiza los últimos días de entrenamiento, alimentación y peso, y
 * devuelve un resumen con dos o tres acciones concretas. Cada análisis
 * se guarda en ai_conversations (type «coach»), así que la página solo
 * tiene que leer el último: no hace falta tabla propia ni guardar nada
 * en sesión entre el POST y el GET.
 */

declare(strict_types=1);

final class CoachController extends Controller
{
    protected string $activeNav = 'ai';

    /** GET /ia/coach */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $this->pageTitle = 'Coach semanal';
        $this->render('ai/coach', [
            'available' => AIService::isConfigured($userId),
            'reason'    => AIService::unavailableReason($userId),
            'quota'     => AIService::quota($userId, 'coach'),
            'latest'    => AiConversation::latestOfType($userId, 'coach'),
        ]);
    }

    /** POST /ia/coach — pedir el análisis de la semana */
    public function analyze(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $result = AIService::weeklyCoach($userId);

        if (!$result['ok']) {
            flash('error', (string) $result['error']);
        } else {
            Logger::info('Análisis del coach generado', [
                'user_id'         => $userId,
                'conversation_id' => $result['conversation_id'],
            ]);

            flash('success', 'Análisis listo. Lo tienes justo debajo.');
        }

        // POST-Redirect-GET: recargar la página no vuelve a llamar a la IA.
        redirect('/ia/coach');
    }
}

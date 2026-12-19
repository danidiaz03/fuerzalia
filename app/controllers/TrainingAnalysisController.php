<?php
/**
 * Fuerzalia - «Lía analiza»: análisis con IA de un entreno o una rutina.
 *
 * Solo POST: pide el análisis y vuelve a la página del entreno o de la
 * rutina, que enseña el último guardado (POST-Redirect-GET: recargar no
 * vuelve a gastar una petición).
 */

declare(strict_types=1);

final class TrainingAnalysisController extends Controller
{
    /** POST /gym/entrenos/{id}/analizar */
    public function session(string $id): void
    {
        $this->analyze('session', (int) $id, '/gym/entrenos/' . (int) $id);
    }

    /** POST /gym/rutinas/{id}/analizar */
    public function routine(string $id): void
    {
        $this->analyze('routine', (int) $id, '/gym/rutinas/' . (int) $id);
    }

    private function analyze(string $kind, int $targetId, string $back): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        // El recurso tiene que ser suyo (los contextos ya lo comprueban,
        // pero así el mensaje es claro y no se gasta nada).
        $owned = $kind === 'session'
            ? WorkoutSession::withSets($targetId, $userId) !== null
            : Routine::findForUser($targetId, $userId) !== null;

        if (!$owned) {
            flash('error', $kind === 'session' ? 'Ese entrenamiento no existe.' : 'Esa rutina no existe.');
            redirect($kind === 'session' ? '/gym/historial' : '/gym/rutinas');
        }

        $result = AIService::analyzeTraining($userId, $kind, $targetId);

        if ($result['ok']) {
            flash('success', 'Análisis listo.');
        } else {
            flash('error', (string) $result['error']);
        }

        redirect($back . '#analisis');
    }
}

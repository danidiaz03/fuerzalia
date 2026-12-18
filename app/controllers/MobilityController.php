<?php
/**
 * Fuerzalia - Movilidad y estiramientos (entrenar-mejor).
 *
 * Cuatro rutinas guiadas: calentamiento general, movilidad de cadera,
 * hombros y columna, y estiramientos post-entreno. La lista y el detalle
 * se ven sin JavaScript (cada postura con su duración y su explicación);
 * el temporizador guiado lo añade mobility.js encima.
 *
 * Al terminar se guarda como una sesión de tipo 'mobility', que aparece en
 * el historial pero NO cuenta en las cifras de fuerza.
 */

declare(strict_types=1);

final class MobilityController extends Controller
{
    protected string $activeNav = 'gym';

    /** GET /gym/movilidad */
    public function index(): void
    {
        $user = $this->requireAuth();

        $routines = MobilityRoutine::all();

        // Rediseño «Patio»: «Te viene bien hoy». Si ya has entrenado hoy,
        // estirar; si no, por la mañana movilidad y después, calentar.
        $trainedToday = (int) Database::value(
            "SELECT COUNT(*) FROM workout_sessions
              WHERE user_id = ? AND session_date = CURDATE() AND finished_at IS NOT NULL AND kind = 'strength'",
            [(int) $user['id']]
        ) > 0;
        $wanted = $trainedToday ? 'stretch' : ((int) date('G') < 12 ? 'mobility' : 'warmup');
        $suggested = null;
        foreach ($routines as $routine) {
            if ((string) $routine['purpose'] === $wanted) {
                $suggested = $routine;
                break;
            }
        }

        $this->pageTitle = 'Movilidad';
        $this->render('gym/mobility-index', [
            'routines'  => $routines,
            'suggested' => $suggested ?? ($routines[0] ?? null),
            'trainedToday' => $trainedToday,
            'recent'   => MobilityRoutine::recentSessions((int) $user['id'], 5),
            // Si se llega desde el entreno, al terminar se vuelve a él.
            'backTo'   => $this->safeReturnTo(),
        ]);
    }

    /** GET /gym/movilidad/{id} */
    public function show(string $id): void
    {
        $user    = $this->requireAuth();
        $routine = MobilityRoutine::find((int) $id);

        if ($routine === null) {
            flash('error', 'Esa rutina de movilidad no existe.');
            redirect('/gym/movilidad');
        }

        $poses = MobilityRoutine::poses((int) $routine['id']);

        $this->pageTitle = (string) $routine['name'];
        $this->render('gym/mobility-show', [
            'routine'  => $routine,
            'poses'    => $poses,
            'media'    => MobilityRoutine::mediaForPoses($poses, (int) $user['id']),
            'totalSec' => MobilityRoutine::totalSeconds($poses),
            'backTo'   => $this->safeReturnTo(),
        ]);
    }

    /**
     * POST /gym/movilidad/{id}/terminar
     *
     * Se llama desde el botón «He terminado» y también desde el
     * temporizador cuando acaba la última postura (por fetch).
     */
    public function finish(string $id): void
    {
        $user    = $this->requireAuth();
        $userId  = (int) $user['id'];
        $routine = MobilityRoutine::find((int) $id);

        if ($routine === null) {
            if (is_json_request()) {
                $this->jsonError('Esa rutina de movilidad no existe.', 404);
            }

            flash('error', 'Esa rutina de movilidad no existe.');
            redirect('/gym/movilidad');
        }

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        // Segundos de verdad dedicados; si no llegan, la duración teórica.
        $seconds = (int) ($v->int('seconds') ?? 0);

        if ($seconds <= 0) {
            $seconds = MobilityRoutine::totalSeconds(MobilityRoutine::poses((int) $routine['id']));
        }

        $sessionId = MobilityRoutine::logSession($userId, $routine, $seconds);

        Logger::info('Sesión de movilidad registrada', [
            'user_id'    => $userId,
            'routine_id' => (int) $routine['id'],
            'session_id' => $sessionId,
        ]);

        if (is_json_request()) {
            $this->jsonOk([
                'session_id' => $sessionId,
                'message'    => 'Sesión de movilidad guardada.',
            ]);
        }

        flash('success', 'Guardado: ' . $routine['name'] . '. Queda anotado en tu historial.');

        $volver = (string) input('return_to', '');
        redirect(is_safe_internal_path($volver) && $volver !== '' ? $volver : '/gym/movilidad');
    }

    /** Ruta interna a la que volver, si llega una válida. */
    private function safeReturnTo(): string
    {
        $volver = (string) input('volver', '');

        return is_safe_internal_path($volver) && $volver !== '' ? $volver : '';
    }
}

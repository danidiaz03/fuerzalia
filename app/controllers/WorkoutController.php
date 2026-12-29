<?php
/**
 * Fuerzalia - Registro de entrenamientos.
 *
 * La pantalla de registro funciona sin JavaScript (formularios POST
 * normales). Si hay JS, workout.js intercepta el envío y usa la misma
 * ruta por fetch: el controlador responde JSON o redirección según
 * cómo llegue la petición.
 */

declare(strict_types=1);

final class WorkoutController extends Controller
{
    protected string $activeNav = 'gym';

    // =================================================================
    // Empezar un entreno
    // =================================================================

    /** GET /gym/entrenar */
    public function start(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        // Rutinas activas con sus días, para el selector.
        // Cada día lleva los nombres de sus ejercicios, para que se vea qué
        // trae antes de tocarlo.
        $routines = [];
        foreach (Routine::activeForUser($userId) as $routine) {
            $days = RoutineDay::forRoutine((int) $routine['id']);
            foreach ($days as &$day) {
                $day['exercises'] = array_map(
                    static fn (array $e): string => (string) $e['name'],
                    RoutineExercise::forDay((int) $day['id'])
                );
            }
            unset($day);
            $routine['days'] = $days;
            $routines[]      = $routine;
        }

        $next = Routine::suggestNextDay($userId);

        $this->pageTitle = 'Empezar entreno';
        $this->render('gym/workout-start', [
            'routines'     => $routines,
            'openSession'  => WorkoutSession::openToday($userId),
            'suggestedDay' => $next !== null ? (int) $next['id'] : null,
        ]);
    }

    /** POST /gym/entrenar */
    public function create(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v    = new Validator($_POST);
        $date = $v->date('session_date') ?? today();

        // No dejamos registrar entrenos en el futuro.
        if ($date > today()) {
            $date = today();
        }

        $dayId = $v->int('routine_day_id');
        $title = null;

        if ($dayId !== null && $dayId > 0) {
            $day = RoutineDay::findForUser($dayId, $userId);

            if ($day === null) {
                flash('error', 'Ese día de rutina no existe.');
                redirect('/gym/entrenar');
            }

            $title = $day['routine_name'] . ' · ' . $day['name'];
        } else {
            $dayId = null;
            $title = $v->string('title') ?: 'Entreno libre';
        }

        $sessionId = WorkoutSession::start($userId, $dayId, $date, $title);

        redirect('/gym/entrenos/' . $sessionId);
    }

    // =================================================================
    // Registrar series
    // =================================================================

    /** GET /gym/entrenos/{id} */
    public function log(string $id): void
    {
        $user    = $this->requireAuth();
        $userId  = (int) $user['id'];
        $session = WorkoutSession::withSets((int) $id, $userId);

        if ($session === null) {
            flash('error', 'Ese entrenamiento no existe.');
            redirect('/gym/historial');
        }

        // Ejercicios previstos por la rutina (si el entreno viene de una),
        // ya marcados con la superserie a la que pertenece cada uno.
        // Con los cambios de ejercicio de hoy ya aplicados (WorkoutSwapService)
        // y sin los que se han quitado de este entreno (WorkoutRemovalService).
        $planned = RoutineExercise::withSupersetInfo(WorkoutRemovalService::plannedFor($session));

        // Unimos previstos y ya registrados, sin repetir.
        $blocks   = [];
        $seen     = [];

        foreach ($planned as $item) {
            $exerciseId = (int) $item['exercise_id'];
            $seen[$exerciseId] = true;

            $blocks[] = [
                'exercise_id'    => $exerciseId,
                'exercise_name'  => $item['name'],
                'muscle_group'   => $item['muscle_group'],
                'target'         => $item,
                'sets'           => [],
                'superset_group' => $item['superset_group'],
                'superset_index' => (int) $item['superset_index'],
                'superset_size'  => (int) $item['superset_size'],
                'superset_first' => (bool) $item['superset_first'],
                'superset_last'  => (bool) $item['superset_last'],
                // Cambiar ejercicio: el hueco de la rutina y de qué venía.
                'routine_exercise_id' => (int) $item['id'],
                'swapped_from'        => $item['swapped_from'] ?? null,
                'swapped_from_id'     => $item['swapped_from_id'] ?? null,
            ];
        }

        // Añadimos las series ya registradas a su bloque, o creamos uno nuevo
        // si el usuario entrenó algo que no estaba en la rutina.
        foreach ($session['exercises'] as $logged) {
            $exerciseId = (int) $logged['exercise_id'];
            $found      = false;

            foreach ($blocks as $index => $block) {
                if ($block['exercise_id'] === $exerciseId) {
                    $blocks[$index]['sets'] = $logged['sets'];
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $blocks[] = [
                    'exercise_id'    => $exerciseId,
                    'exercise_name'  => $logged['exercise_name'],
                    'muscle_group'   => $logged['muscle_group'],
                    'target'         => null,
                    'sets'           => $logged['sets'],
                    'superset_group' => null,
                    'superset_index' => 0,
                    'superset_size'  => 0,
                    'superset_first' => false,
                    'superset_last'  => false,
                    'routine_exercise_id' => null,
                    'swapped_from'        => null,
                    'swapped_from_id'     => null,
                ];
                $seen[$exerciseId] = true;
            }
        }

        // Lo que hizo la última vez en cada ejercicio.
        $lastPerformance = [];
        foreach ($blocks as $block) {
            $lastPerformance[$block['exercise_id']] = WorkoutSet::lastPerformance(
                $userId,
                $block['exercise_id'],
                (int) $session['id']
            );
        }

        // cardio-y-salud: cómo has llegado hoy (sueño de anoche y carga de
        // ayer). Si la recuperación es baja, la sugerencia baja un 5 %.
        $recovery = RecoveryService::score($userId);

        // Semana de descarga: si está en curso, manda sobre todo lo demás
        // (90 % del peso y la mitad de series). Ver DeloadService.
        $deload = DeloadService::status($userId);
        $inDeload = $deload['state'] === 'active';

        // Carga sugerida para hoy, deducida de la última sesión (sin IA).
        $suggestions = [];
        foreach ($blocks as $block) {
            $last = $lastPerformance[$block['exercise_id']];

            $suggestion = $last === null ? null : StrengthCalculator::suggestNextLoad(
                $last['sets'],
                $block['target'],
                (string) ($block['muscle_group'] ?? '')
            );

            $suggestions[$block['exercise_id']] = $inDeload
                ? DeloadService::applyToSuggestion($suggestion)
                : StrengthCalculator::applyRecovery($suggestion, $recovery);
        }

        // -------------------------------------------------------------
        // entrenar-mejor: plan de progresión, historial y récords por
        // rango de repeticiones de cada ejercicio del entreno.
        // -------------------------------------------------------------
        $progressions = [];
        $histories    = [];
        $repRecords   = [];

        foreach ($blocks as $block) {
            $exerciseId = (int) $block['exercise_id'];

            $histories[$exerciseId] = ProgressionService::history(
                $userId,
                $exerciseId,
                ProgressionService::HISTORY_SESSIONS,
                (int) $session['id']
            );

            $repRecords[$exerciseId] = RepRecordService::forExercise($userId, $exerciseId);

            $target = $block['target'];

            $progressions[$exerciseId] = $target === null || (string) ($target['progression'] ?? 'none') === 'none'
                ? null
                : ProgressionService::plan(
                    (string) $target['progression'],
                    $target,
                    ProgressionService::decodeState($target['progression_state'] ?? null),
                    $histories[$exerciseId],
                    (string) ($block['muscle_group'] ?? '')
                );

            if ($inDeload) {
                $progressions[$exerciseId] = DeloadService::applyToPlan($progressions[$exerciseId]);
            }
        }

        // Alternativas para «Cambiar», solo en huecos de la rutina y con el
        // entreno abierto. El historial se lee una vez para todos.
        $alternatives = [];
        if ($session['finished_at'] === null) {
            $timesDone = WorkoutSwapService::timesDone($userId);
            $inSession = array_map(static fn (array $b): int => (int) $b['exercise_id'], $blocks);

            foreach ($blocks as $block) {
                if ($block['routine_exercise_id'] === null) {
                    continue;
                }

                $alternatives[(int) $block['exercise_id']] = WorkoutSwapService::alternatives(
                    $userId,
                    (int) ($block['swapped_from_id'] ?? $block['exercise_id']),
                    array_values(array_diff($inSession, [(int) $block['exercise_id']])),
                    $timesDone
                );
            }
        }

        // Calentamiento de hoy: tipo de día y series de aproximación con el
        // peso que toca (plan de progresión, sugerencia o lo de la última vez).
        $warmup = null;
        if ($session['finished_at'] === null && $blocks !== []) {
            $equipment = [];
            $ids = array_map(static fn (array $b): int => (int) $b['exercise_id'], $blocks);
            $marks = implode(',', array_fill(0, count($ids), '?'));
            foreach (Database::fetchAll("SELECT id, equipment FROM exercises WHERE id IN ($marks)", $ids) as $row) {
                $equipment[(int) $row['id']] = (string) $row['equipment'];
            }

            $warmupExercises = [];
            foreach ($blocks as $block) {
                $exerciseId = (int) $block['exercise_id'];
                $work = $progressions[$exerciseId]['weight_kg'] ?? $suggestions[$exerciseId]['weight_kg'] ?? null;
                if ($work === null && ($lastPerformance[$exerciseId] ?? null) !== null) {
                    $work = max(array_map(static fn (array $s): float => (float) $s['weight_kg'], $lastPerformance[$exerciseId]['sets']) ?: [0.0]);
                }
                // En una máquina asistida esos kilos son ayuda, no peso.
                $assisted = Exercise::isAssisted($exerciseId);
                $warmupExercises[] = [
                    'exercise_id'  => $exerciseId,
                    'name'         => (string) $block['exercise_name'],
                    'muscle_group' => (string) ($block['muscle_group'] ?? ''),
                    'equipment'    => $equipment[$exerciseId] ?? 'other',
                    'work_kg'      => $work === null || $assisted ? null : (float) $work,
                    'assisted'     => $assisted,
                ];
            }
            $warmup = WarmupService::build((string) ($session['day_name'] ?? $session['title'] ?? ''), $warmupExercises);
        }

        $this->pageTitle = $session['finished_at'] !== null ? 'Detalle del entreno' : 'Registrar entreno';
        $this->render('gym/workout-log', [
            'warmup'           => $warmup,
            'session'          => $session,
            'blocks'           => $blocks,
            'lastPerformance'  => $lastPerformance,
            'suggestions'      => $suggestions,
            'groupedExercises' => Exercise::groupedForSelect($userId),
            // Las chuletas del usuario («agarre estrecho, banco en 2»).
            'exerciseNotes'    => ExerciseNote::mapForUser($userId),

            // cardio-y-salud: recuperación de hoy y fase del ciclo (si
            // la persona lo tiene activado), para ajustar expectativas.
            'recovery'         => $recovery,
            'deload'           => $deload,
            'cycle'            => CycleLog::isEnabledFor($user)
                ? CycleService::estimate(today(), CycleLog::listFor($userId, 12))
                : null,
            // entrenar-mejor
            'progressions'     => $progressions,
            'histories'        => $histories,
            'repRecords'       => $repRecords,
            'mobilityRoutines' => MobilityRoutine::all(),
            'alternatives'     => $alternatives,
            // Entreno ya cerrado (detalle desde el historial): sus récords.
            'records'          => $session['finished_at'] !== null
                ? PersonalRecord::forSession($userId, (int) $session['id'])
                : [],
        ]);
    }

    /**
     * POST /gym/entrenos/{id}/series
     * Responde JSON si la petición viene por fetch; si no, redirige.
     */
    public function addSet(string $id): void
    {
        $user      = $this->requireAuth();
        $userId    = (int) $user['id'];
        $sessionId = (int) $id;

        $session = WorkoutSession::findForUser($sessionId, $userId);

        if ($session === null) {
            $this->respond(false, 'Ese entrenamiento no existe.', '/gym/historial');
        }

        // Los datos pueden venir de un formulario o de un fetch con JSON.
        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        $v->required('exercise_id', 'Falta el ejercicio.');
        $v->required('reps', 'Indica las repeticiones.')->numericBetween('reps', 0, 1000);
        $v->numericBetween('weight_kg', 0, 1000, 'El peso debe estar entre 0 y 1000 kg.');

        $rpe = $v->float('rpe');
        if ($rpe !== null) {
            $v->numericBetween('rpe', 1, 10, 'El RPE va de 1 a 10.');
        }

        $exerciseId = (int) $v->int('exercise_id');

        if ($exerciseId <= 0 || Exercise::findAvailable($exerciseId, $userId) === null) {
            $v->check('exercise_id', false, 'Ese ejercicio no está disponible.');
        }

        if ($v->fails()) {
            $this->respond(false, (string) $v->firstError(), '/gym/entrenos/' . $sessionId, $v->errors());
        }

        // Referencia que pone el móvil a cada serie: si la respuesta se
        // pierde y la vuelve a mandar, no se apunta dos veces.
        $ref    = mb_substr($v->string('ref'), 0, 60);
        $vistas = (array) Session::get('_series_vistas', []);

        if ($ref !== '' && isset($vistas[$ref]) && is_json_request()) {
            $sets = WorkoutSet::forSessionExercise($sessionId, $exerciseId, $userId);

            $this->jsonOk([
                'set_id'  => $vistas[$ref],
                'sets'    => $sets,
                'summary' => StrengthCalculator::summarize($sets),
            ]);
        }

        $setId = WorkoutSet::add(
            $sessionId,
            $userId,
            $exerciseId,
            (float) ($v->float('weight_kg') ?? 0),
            (int) $v->float('reps'),
            $rpe,
            $v->bool('is_warmup'),
            $v->string('notes') ?: null
        );

        if ($ref !== '') {
            $vistas[$ref] = $setId;
            Session::set('_series_vistas', array_slice($vistas, -100, null, true));
        }

        foreach (AchievementService::check($userId, 'workout_set') as $achievement) {
            flash('success', 'Logro conseguido: ' . $achievement['title'] . '.');
        }

        if (is_json_request()) {
            $sets = WorkoutSet::forSessionExercise($sessionId, $exerciseId, $userId);

            $this->jsonOk([
                'set_id'  => $setId,
                'sets'    => $sets,
                'summary' => StrengthCalculator::summarize($sets),
            ]);
        }

        // En una superserie, tras anotar una serie toca el ejercicio
        // siguiente del grupo, no descansar: llevamos ahí el ancla.
        $next = $this->nextInSuperset($session, $exerciseId);

        redirect('/gym/entrenos/' . $sessionId . '#ej-' . ($next ?? $exerciseId));
    }

    /**
     * Ejercicio que toca después de este dentro de su superserie, o null
     * si va suelto o si es el último del grupo (ahí sí toca descansar).
     *
     * @param array<string, mixed> $session
     */
    private function nextInSuperset(array $session, int $exerciseId): ?int
    {
        $planned = RoutineExercise::withSupersetInfo(WorkoutRemovalService::plannedFor($session));

        foreach ($planned as $index => $item) {
            if ((int) $item['exercise_id'] !== $exerciseId) {
                continue;
            }

            if ((int) $item['superset_size'] < 2 || $item['superset_last']) {
                return null;
            }

            return isset($planned[$index + 1]) ? (int) $planned[$index + 1]['exercise_id'] : null;
        }

        return null;
    }

    /**
     * POST /gym/entrenos/{id}/cambiar — cambiar un ejercicio de la rutina
     * por otro, hoy o también en la rutina. Ver WorkoutSwapService.
     */
    public function swapExercise(string $id): void
    {
        $user      = $this->requireAuth();
        $sessionId = (int) $id;

        $result = WorkoutSwapService::swap(
            (int) $user['id'],
            $sessionId,
            (int) ($_POST['routine_exercise_id'] ?? 0),
            // Los botones mandan exercise_id; el desplegable «otro de la
            // lista» manda exercise_id_more con su propio botón.
            (int) (!empty($_POST['use_more']) ? ($_POST['exercise_id_more'] ?? 0) : ($_POST['exercise_id'] ?? 0)),
            !empty($_POST['also_routine'])
        );

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/gym/entrenos/' . $sessionId . (isset($result['exercise_id']) ? '#ej-' . $result['exercise_id'] : ''));
    }

    /** POST /gym/entrenos/{id}/cambiar/deshacer — vuelve el ejercicio original */
    public function undoSwap(string $id): void
    {
        $user      = $this->requireAuth();
        $sessionId = (int) $id;

        if (WorkoutSwapService::undo((int) $user['id'], $sessionId, (int) ($_POST['routine_exercise_id'] ?? 0))) {
            flash('success', 'Vuelve el ejercicio de la rutina.');
        }

        redirect('/gym/entrenos/' . $sessionId);
    }

    /**
     * POST /gym/entrenos/{id}/quitar — «Quitar de este entreno»: borra las
     * series del ejercicio en este entreno y, si viene de la rutina, lo
     * saca solo de hoy. La rutina no cambia. Ver WorkoutRemovalService.
     */
    public function removeExercise(string $id): void
    {
        $user      = $this->requireAuth();
        $sessionId = (int) $id;

        $data       = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $exerciseId = (int) ($data['exercise_id'] ?? 0);

        $result = $exerciseId > 0
            ? WorkoutRemovalService::remove((int) $user['id'], $sessionId, $exerciseId)
            : ['ok' => false, 'message' => 'Falta el ejercicio.'];

        if (is_json_request()) {
            if (!$result['ok']) {
                $this->jsonError($result['message'], 422);
            }
            // Sin flash: la cola sin conexión puede reenviar esto más
            // tarde y el aviso saldría fuera de sitio. Lo pinta workout.js.
            $this->jsonOk(['message' => $result['message'], 'sets' => $result['sets'] ?? 0]);
        }

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/gym/entrenos/' . $sessionId);
    }

    /** POST /gym/series/{id}/borrar */
    public function deleteSet(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $set = Database::fetch(
            'SELECT * FROM workout_sets WHERE id = ? AND user_id = ? LIMIT 1',
            [(int) $id, $userId]
        );

        if ($set === null) {
            $this->respond(false, 'Esa serie no existe.', '/gym/historial');
        }

        WorkoutSet::deleteOwned((int) $id, $userId);

        // Sin «¿seguro?»: se puede deshacer. Con fetch, el aviso lo pinta
        // workout.js; sin JavaScript, el aviso de la página siguiente.
        UndoService::remember('workout_sets', $set, !is_json_request());

        if (is_json_request()) {
            $sets = WorkoutSet::forSessionExercise(
                (int) $set['session_id'],
                (int) $set['exercise_id'],
                $userId
            );

            $this->jsonOk([
                'sets'    => $sets,
                'summary' => StrengthCalculator::summarize($sets),
            ]);
        }

        flash('success', 'Serie borrada.');
        redirect('/gym/entrenos/' . $set['session_id'] . '#ej-' . $set['exercise_id']);
    }

    // =================================================================
    // Cerrar y gestionar sesiones
    // =================================================================

    /** POST /gym/entrenos/{id}/finalizar */
    public function finish(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $notes = mb_substr((string) input('notes', ''), 0, 2000);
        WorkoutSession::finish((int) $id, $userId, $notes !== '' ? $notes : null);

        foreach (AchievementService::check($userId, 'workout_finish') as $achievement) {
            flash('success', 'Logro conseguido: ' . $achievement['title'] . '.');
        }

        // Récords del día: se anotan al cerrar, comparando con todo el
        // historial anterior del usuario en cada ejercicio.
        WorkoutSummaryService::detectRecords($userId, (int) $id);

        // entrenar-mejor: récords por rango de repeticiones (1RM, 3RM,
        // 5RM y 10RM reales) y avance del plan de progresión.
        RepRecordService::detectForSession($userId, (int) $id);
        ProgressionService::advanceSession($userId, (int) $id);

        redirect('/gym/entrenos/' . (int) $id . '/resumen');
    }

    /**
     * GET /gym/entrenos/{id}/resumen
     *
     * Lo que se ve al cerrar el entreno: cifras del día, comparación con
     * el anterior de la misma rutina y récords conseguidos.
     */
    public function summary(string $id): void
    {
        $user    = $this->requireAuth();
        $userId  = (int) $user['id'];
        $session = WorkoutSession::withSets((int) $id, $userId);

        if ($session === null) {
            flash('error', 'Ese entrenamiento no existe.');
            redirect('/gym/historial');
        }

        // Un entreno que sigue abierto no tiene resumen que enseñar.
        if ($session['finished_at'] === null) {
            redirect('/gym/entrenos/' . (int) $id);
        }

        $this->pageTitle = 'Resumen del entreno';
        $this->render('gym/workout-summary', [
            'session' => $session,
            'summary' => WorkoutSummaryService::build($userId, $session),
            // La semana y la racha, para celebrar con contexto.
            'week'    => TodayService::week($userId),
            'streak'  => AchievementService::streakFor($userId),
            // Celebración grande solo si el entreno es de hoy (no al revisar uno viejo).
            'fresh'   => (string) $session['session_date'] === today(),
            // entrenar-mejor: para ofrecer los estiramientos al terminar.
            'mobilityRoutines' => MobilityRoutine::all(),
        ]);
    }

    /**
     * POST /gym/entrenos/{id}/sensacion — «¿Cómo te has sentido?» del
     * resumen. Del 1 (muy fácil) al 5 (al límite); vacío lo borra.
     */
    public function saveFeeling(string $id): void
    {
        $user      = $this->requireAuth();
        $sessionId = (int) $id;

        $data  = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $raw   = $data['feeling'] ?? '';
        $level = WorkoutFeelingService::normalize($raw);

        if ($level === null && $raw !== '' && $raw !== null) {
            $this->respond(false, 'Elige una de las opciones.', '/gym/entrenos/' . $sessionId . '/resumen');
        }

        if (!WorkoutFeelingService::save((int) $user['id'], $sessionId, $level)) {
            $this->respond(false, 'No se ha podido guardar.', '/gym/historial');
        }

        if (is_json_request()) {
            $this->jsonOk(['feeling' => $level, 'label' => WorkoutFeelingService::label($level)]);
        }

        flash('success', $level === null ? 'Quitado.' : 'Guardado: ' . mb_strtolower(WorkoutFeelingService::label($level)) . '.');
        redirect('/gym/entrenos/' . $sessionId . '/resumen#sensacion');
    }

    /** POST /gym/entrenos/{id}/reabrir */
    public function reopen(string $id): void
    {
        $user = $this->requireAuth();

        WorkoutSession::reopen((int) $id, (int) $user['id']);

        redirect('/gym/entrenos/' . (int) $id);
    }

    /** POST /gym/entrenos/{id}/borrar */
    public function destroy(string $id): void
    {
        $user = $this->requireAuth();

        // Las series se borran en cascada por la clave foránea.
        $deleted = WorkoutSession::deleteForUser((int) $id, (int) $user['id']);

        flash($deleted ? 'success' : 'error', $deleted ? 'Entrenamiento eliminado.' : 'No se ha podido eliminar.');
        redirect('/gym/historial');
    }

    /** GET /gym/historial */
    public function history(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $page    = max(1, (int) input('pagina', 1));
        $perPage = 20;

        $sessions = WorkoutSession::history($userId, $perPage, ($page - 1) * $perPage);
        $total    = WorkoutSession::totalFor($userId);

        $this->pageTitle = 'Historial de entrenos';
        $this->render('gym/history', [
            'sessions'   => $sessions,
            'page'       => $page,
            'perPage'    => $perPage,
            'total'      => $total,
            'totalPages' => (int) ceil($total / $perPage),
        ]);
    }

    // =================================================================
    // API
    // =================================================================

    /** GET /api/gym/ultima-vez?exercise_id=&session_id= */
    public function lastPerformance(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $exerciseId = (int) input('exercise_id', 0);
        $sessionId  = (int) input('session_id', 0);

        if ($exerciseId <= 0 || Exercise::findAvailable($exerciseId, $userId) === null) {
            $this->jsonError('Ejercicio no válido.', 404);
        }

        $this->jsonOk([
            'last' => WorkoutSet::lastPerformance($userId, $exerciseId, $sessionId > 0 ? $sessionId : null),
        ]);
    }

    /**
     * Responde según el tipo de petición: JSON para fetch, redirección
     * con mensaje flash para un formulario normal.
     *
     * @param array<string, string> $errors
     */
    private function respond(bool $ok, string $message, string $fallbackUrl, array $errors = []): never
    {
        if (is_json_request()) {
            $ok ? $this->jsonOk(['message' => $message]) : $this->jsonError($message, 422);
        }

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::setOldInput($_POST);
        }

        flash($ok ? 'success' : 'error', $message);
        redirect($fallbackUrl);
    }
}

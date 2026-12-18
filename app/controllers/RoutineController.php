<?php
/**
 * Fuerzalia - Rutinas: crear, editar, duplicar y borrar.
 *
 * El editor usa formularios POST normales (sin depender de JavaScript),
 * así que funciona igual en cualquier navegador y hosting.
 */

declare(strict_types=1);

final class RoutineController extends Controller
{
    protected string $activeNav = 'gym';

    /** GET /gym/rutinas */
    public function index(): void
    {
        $user     = $this->requireAuth();
        $userId   = (int) $user['id'];
        $routines = Routine::listForUser($userId);

        // «La que usas ahora»: la del día que toca hoy o, si no, la
        // primera activa. Con sus días, para enseñarlos en la tarjeta.
        $next      = Routine::suggestNextDay($userId);
        $currentId = $next !== null ? (int) $next['routine_id'] : null;
        if ($currentId === null) {
            foreach ($routines as $routine) {
                if ((int) $routine['is_active'] === 1) {
                    $currentId = (int) $routine['id'];
                    break;
                }
            }
        }

        $this->pageTitle = 'Mis rutinas';
        $this->render('gym/routines', [
            'routines' => $routines,
            'current'  => $currentId !== null ? Routine::withDays($currentId, $userId) : null,
            'nextDay'  => $next,
        ]);
    }

    /** POST /gym/rutinas — crear rutina */
    public function store(): void
    {
        $user = $this->requireAuth();

        $v = new Validator($_POST);
        $v->required('name', 'Ponle un nombre a la rutina.')->maxLength('name', 120);
        $v->maxLength('description', 1000);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/gym/rutinas');
        }

        $id = Routine::createFor(
            (int) $user['id'],
            $v->string('name'),
            $v->string('description') ?: null
        );

        flash('success', 'Rutina creada. Añádele días y ejercicios.');
        redirect('/gym/rutinas/' . $id);
    }

    /** GET /gym/rutinas/{id} — editor de la rutina */
    public function show(string $id): void
    {
        $user    = $this->requireAuth();
        $userId  = (int) $user['id'];
        $routine = Routine::withDays((int) $id, $userId);

        if ($routine === null) {
            flash('error', 'Esa rutina no existe.');
            redirect('/gym/rutinas');
        }

        // Con quién se puede compartir y con quién está compartida ya.
        $shares = array_values(array_filter(
            RoutineShare::sentBy($userId),
            static fn (array $share): bool => (int) $share['routine_id'] === (int) $id
        ));

        $this->pageTitle = $routine['name'];
        $this->render('gym/routine-edit', [
            'routine'          => $routine,
            'groupedExercises' => Exercise::groupedForSelect($userId),
            'friends'          => Friendship::friendsOf($userId),
            'shares'           => $shares,
            // Biblioteca pública
            'publishProblem'   => RoutineLibraryService::whyNotPublishable($routine),
            'authorName'       => RoutineLibraryService::authorName((string) $user['name']),
            'isGuest'          => GuestAccountService::isGuest($user),
        ]);
    }

    /**
     * GET /gym/rutinas/{id}/imprimir — la rutina en una página limpia para
     * imprimirla o guardarla en PDF desde el diálogo de imprimir del
     * navegador («Guardar como PDF»). Sin librerías: la maqueta de papel
     * la pone el CSS de @media print, y así salen bien tildes, eñes y
     * nombres largos, que el PdfWriter de texto plano no sabe partir.
     */
    public function printable(string $id): void
    {
        $user    = $this->requireAuth();
        $routine = Routine::withDays((int) $id, (int) $user['id']);

        if ($routine === null) {
            flash('error', 'Esa rutina no existe.');
            redirect('/gym/rutinas');
        }

        $this->pageTitle = $routine['name'];
        $this->render('gym/routine-print', [
            'routine' => $routine,
        ]);
    }

    /** POST /gym/rutinas/{id} — renombrar / activar */
    public function update(string $id): void
    {
        $user      = $this->requireAuth();
        $userId    = (int) $user['id'];
        $routineId = (int) $id;

        if (Routine::findForUser($routineId, $userId) === null) {
            flash('error', 'Esa rutina no existe.');
            redirect('/gym/rutinas');
        }

        $v = new Validator($_POST);
        $v->required('name', 'La rutina necesita un nombre.')->maxLength('name', 120);
        $v->maxLength('description', 1000);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/gym/rutinas/' . $routineId);
        }

        Routine::updateForUser($routineId, $userId, [
            'name'        => $v->string('name'),
            'description' => $v->string('description') ?: null,
            'is_active'   => $v->bool('is_active') ? 1 : 0,
        ]);

        flash('success', 'Rutina actualizada.');

        // «Usar esta» desde Mis rutinas vuelve a la lista.
        $back = (string) input('volver', '');
        redirect($back !== '' && is_safe_internal_path($back) ? $back : '/gym/rutinas/' . $routineId);
    }

    /** POST /gym/rutinas/{id}/duplicar */
    public function duplicate(string $id): void
    {
        $user = $this->requireAuth();

        try {
            $newId = Routine::duplicate((int) $id, (int) $user['id']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/gym/rutinas');
        }

        flash('success', 'Rutina duplicada.');
        redirect('/gym/rutinas/' . $newId);
    }

    /** POST /gym/rutinas/{id}/borrar */
    public function destroy(string $id): void
    {
        $user = $this->requireAuth();

        // Las sesiones de entreno conservan su historial: la FK de
        // workout_sessions.routine_day_id es ON DELETE SET NULL.
        $deleted = Routine::deleteForUser((int) $id, (int) $user['id']);

        flash($deleted ? 'success' : 'error', $deleted ? 'Rutina eliminada.' : 'No se ha podido eliminar.');
        redirect('/gym/rutinas');
    }

    // =================================================================
    // Días
    // =================================================================

    /** POST /gym/rutinas/{id}/dias */
    public function addDay(string $id): void
    {
        $user      = $this->requireAuth();
        $userId    = (int) $user['id'];
        $routineId = (int) $id;

        if (Routine::findForUser($routineId, $userId) === null) {
            flash('error', 'Esa rutina no existe.');
            redirect('/gym/rutinas');
        }

        $v = new Validator($_POST);
        $v->required('name', 'Ponle un nombre al día (por ejemplo, "Día A · Empuje").')->maxLength('name', 120);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/gym/rutinas/' . $routineId);
        }

        $dayId = RoutineDay::addTo($routineId, $v->string('name'), $v->string('notes') ?: null);

        flash('success', 'Día añadido.');
        redirect('/gym/rutinas/' . $routineId . '#dia-' . $dayId);
    }

    /** POST /gym/dias/{id}/renombrar */
    public function renameDay(string $id): void
    {
        $user = $this->requireAuth();
        $day  = RoutineDay::findForUser((int) $id, (int) $user['id']);

        if ($day === null) {
            flash('error', 'Ese día no existe.');
            redirect('/gym/rutinas');
        }

        $v = new Validator($_POST);
        $v->required('name')->maxLength('name', 120);

        if ($v->passes()) {
            RoutineDay::rename((int) $id, (int) $user['id'], $v->string('name'), $v->string('notes') ?: null);
            flash('success', 'Día actualizado.');
        } else {
            Session::setErrors($v->errors());
        }

        redirect('/gym/rutinas/' . $day['routine_id'] . '#dia-' . $day['id']);
    }

    /** POST /gym/dias/{id}/mover */
    public function moveDay(string $id): void
    {
        $user = $this->requireAuth();
        $day  = RoutineDay::findForUser((int) $id, (int) $user['id']);

        if ($day === null) {
            redirect('/gym/rutinas');
        }

        $direction = input('direccion') === 'up' ? 'up' : 'down';
        RoutineDay::move((int) $id, (int) $user['id'], $direction);

        redirect('/gym/rutinas/' . $day['routine_id'] . '#dia-' . $day['id']);
    }

    /** POST /gym/dias/{id}/borrar */
    public function deleteDay(string $id): void
    {
        $user = $this->requireAuth();
        $day  = RoutineDay::findForUser((int) $id, (int) $user['id']);

        if ($day === null) {
            redirect('/gym/rutinas');
        }

        RoutineDay::deleteOwned((int) $id, (int) $user['id']);

        flash('success', 'Día eliminado.');
        redirect('/gym/rutinas/' . $day['routine_id']);
    }

    // =================================================================
    // Ejercicios dentro de un día
    // =================================================================

    /** POST /gym/dias/{id}/ejercicios */
    public function addExercise(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $day    = RoutineDay::findForUser((int) $id, $userId);

        if ($day === null) {
            flash('error', 'Ese día no existe.');
            redirect('/gym/rutinas');
        }

        $v = new Validator($_POST);

        $targets = [
            'superset_group'  => $v->string('superset_group'),
            'target_sets'     => $v->int('target_sets') ?? 3,
            'target_reps_min' => $v->int('target_reps_min') ?? 8,
            'target_reps_max' => $v->int('target_reps_max') ?? 12,
            'target_rest_sec' => $v->int('target_rest_sec') ?? 90,
            'notes'           => $v->string('notes'),
        ];

        // Rediseño «Patio»: la hoja «Añadir ejercicios» deja elegir varios
        // a la vez (exercise_ids[]). Se siguen aceptando de uno en uno.
        $many = $_POST['exercise_ids'] ?? null;
        if (is_array($many)) {
            $ids = array_values(array_unique(array_filter(
                array_map('intval', array_slice($many, 0, 40)),
                static fn (int $exerciseId): bool => $exerciseId > 0
            )));
            $added = 0;

            foreach ($ids as $exerciseId) {
                // Global o suyo: nadie mete en su rutina el ejercicio privado de otro.
                if (Exercise::findAvailable($exerciseId, $userId) !== null) {
                    RoutineExercise::addTo($day['id'], $exerciseId, $targets);
                    $added++;
                }
            }

            if ($added === 0) {
                flash('error', 'Elige al menos un ejercicio.');
            } else {
                flash('success', $added === 1 ? 'Ejercicio añadido al día.' : $added . ' ejercicios añadidos al día.');
            }
            redirect('/gym/rutinas/' . $day['routine_id'] . '#dia-' . $day['id']);
        }

        $v->required('exercise_id', 'Elige un ejercicio.');

        $exerciseId = (int) $v->int('exercise_id');

        // Comprobamos que el ejercicio existe y es global o suyo:
        // así nadie puede meter en su rutina el ejercicio privado de otro.
        if ($exerciseId <= 0 || Exercise::findAvailable($exerciseId, $userId) === null) {
            $v->check('exercise_id', false, 'Ese ejercicio no está disponible.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/gym/rutinas/' . $day['routine_id']);
        }

        RoutineExercise::addTo($day['id'], $exerciseId, $targets);

        flash('success', 'Ejercicio añadido al día.');
        redirect('/gym/rutinas/' . $day['routine_id'] . '#dia-' . $day['id']);
    }

    /** POST /gym/rutina-ejercicios/{id} — actualizar objetivos */
    public function updateExercise(string $id): void
    {
        $user = $this->requireAuth();
        $row  = RoutineExercise::findForUser((int) $id, (int) $user['id']);

        if ($row === null) {
            redirect('/gym/rutinas');
        }

        $v = new Validator($_POST);

        RoutineExercise::updateTargets((int) $id, (int) $user['id'], [
            'superset_group'  => $v->string('superset_group'),
            'target_sets'     => $v->int('target_sets') ?? 3,
            'target_reps_min' => $v->int('target_reps_min') ?? 8,
            'target_reps_max' => $v->int('target_reps_max') ?? 12,
            'target_rest_sec' => $v->int('target_rest_sec') ?? 90,
            'notes'           => $v->string('notes'),
        ]);

        flash('success', 'Objetivos actualizados.');
        redirect('/gym/rutinas/' . $row['routine_id'] . '#dia-' . $row['routine_day_id']);
    }

    /** POST /gym/rutina-ejercicios/{id}/mover */
    public function moveExercise(string $id): void
    {
        $user = $this->requireAuth();
        $row  = RoutineExercise::findForUser((int) $id, (int) $user['id']);

        if ($row === null) {
            redirect('/gym/rutinas');
        }

        $direction = input('direccion') === 'up' ? 'up' : 'down';
        RoutineExercise::move((int) $id, (int) $user['id'], $direction);

        redirect('/gym/rutinas/' . $row['routine_id'] . '#dia-' . $row['routine_day_id']);
    }

    /**
     * POST /gym/dias/{id}/orden — orden nuevo de los ejercicios del día
     * (arrastrar y soltar, o «Subir»/«Bajar» con JavaScript). Recibe
     * orden[] con los ids de routine_exercises del primero al último.
     * Responde en JSON a fetch() y con una redirección a un formulario.
     */
    public function reorderExercises(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $day    = RoutineDay::findForUser((int) $id, $userId);

        if ($day === null) {
            if (is_json_request()) {
                $this->jsonError('Ese día no existe.', 404);
            }
            flash('error', 'Ese día no existe.');
            redirect('/gym/rutinas');
        }

        $orden = $_POST['orden'] ?? null;
        $ok    = is_array($orden)
            && count($orden) <= 255
            && RoutineExercise::reorder((int) $day['id'], $userId, $orden);

        if (is_json_request()) {
            if (!$ok) {
                $this->jsonError('No se ha podido guardar el orden. Recarga la página y vuelve a intentarlo.', 422);
            }
            $this->jsonOk();
        }

        flash($ok ? 'success' : 'error', $ok ? 'Orden guardado.' : 'No se ha podido guardar el orden.');
        redirect('/gym/rutinas/' . $day['routine_id'] . '#dia-' . $day['id']);
    }

    /** POST /gym/rutina-ejercicios/{id}/borrar */
    public function removeExercise(string $id): void
    {
        $user = $this->requireAuth();
        $row  = RoutineExercise::findForUser((int) $id, (int) $user['id']);

        if ($row === null) {
            redirect('/gym/rutinas');
        }

        RoutineExercise::removeForUser((int) $id, (int) $user['id']);

        flash('success', 'Ejercicio quitado del día.');
        redirect('/gym/rutinas/' . $row['routine_id'] . '#dia-' . $row['routine_day_id']);
    }

    // =================================================================
    // Rutina generada por IA
    //
    // La IA solo propone una estructura; quien la convierte en filas de
    // la base es RoutineService, y siempre acaba en el editor para que
    // la persona revise y ajuste antes de entrenar con ella.
    // =================================================================

    /** GET /gym/rutinas/ia — formulario */
    public function aiForm(): void
    {
        $user    = $this->requireAuth();
        $userId  = (int) $user['id'];
        $profile = UserProfile::forUser($userId);

        $this->pageTitle = 'Generar una rutina con IA';
        $this->render('gym/routine-ai', [
            'available' => AIService::isConfigured($userId),
            'reason'    => AIService::unavailableReason($userId),
            'quota'     => AIService::quota($userId, 'routine'),
            'goal'      => (string) ($profile['goal'] ?? 'maintain'),
            'equipment' => Exercise::EQUIPMENT,
            'levels'    => AIService::ROUTINE_LEVELS,
            'minutes'   => AIService::ROUTINE_MINUTES,
        ]);
    }

    /** POST /gym/rutinas/ia — generar y materializar */
    public function aiGenerate(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);
        $v->in('goal', UserProfile::GOALS, 'Elige un objetivo de la lista.');
        $v->numericBetween('days_per_week', 2, 6, 'Los días por semana van de 2 a 6.');
        $v->in('minutes', array_map('strval', AIService::ROUTINE_MINUTES), 'Elige una duración de la lista.');
        $v->in('level', array_keys(AIService::ROUTINE_LEVELS), 'Elige un nivel de la lista.');
        $v->maxLength('notes', 500);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/gym/rutinas/ia');
        }

        // Los checkboxes llegan como lista; nos quedamos solo con claves conocidas.
        $equipment = array_values(array_intersect(
            array_keys(Exercise::EQUIPMENT),
            array_map('strval', is_array($_POST['equipment'] ?? null) ? $_POST['equipment'] : [])
        ));

        $result = AIService::generateRoutine($userId, [
            'goal'          => $v->string('goal'),
            'days_per_week' => $v->int('days_per_week') ?? 3,
            'minutes'       => $v->int('minutes') ?? 60,
            'level'         => $v->string('level'),
            'equipment'     => $equipment,
            'notes'         => $v->string('notes'),
        ]);

        if (!$result['ok']) {
            // Se conserva lo escrito para que no haya que rellenarlo otra vez.
            Session::setOldInput($_POST);
            flash('error', (string) $result['error']);
            redirect('/gym/rutinas/ia');
        }

        try {
            // entrenar-mejor: si el usuario ha hecho el test de fuerza, la
            // rutina se crea con los pesos de arranque ya puestos.
            $routineId = RoutineService::createFromPlan(
                $userId,
                (array) $result['plan'],
                StrengthTestService::startingLoadsForUser($userId)
            );
        } catch (Throwable $e) {
            Logger::error('No se pudo crear la rutina generada por la IA', [
                'user_id'   => $userId,
                'excepcion' => $e->getMessage(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
            ]);

            Session::setOldInput($_POST);
            flash('error', 'La rutina se generó, pero no se pudo guardar. Vuelve a intentarlo.');
            redirect('/gym/rutinas/ia');
        }

        Logger::info('Rutina generada por IA', ['user_id' => $userId, 'routine_id' => $routineId]);

        flash('success', 'Rutina creada: revísala y ajusta lo que quieras.');
        redirect('/gym/rutinas/' . $routineId);
    }

    // =================================================================
    // entrenar-mejor: plan de progresión de un ejercicio
    // =================================================================

    /**
     * POST /gym/rutina-ejercicios/{id}/progresion
     *
     * Cambia el esquema de progresión (sin plan, lineal, doble o 5/3/1).
     * Al cambiar de esquema se reinicia el estado: el ciclo de 5/3/1
     * empieza en la semana 1 con el máximo de trabajo que salga del
     * historial o del test de fuerza.
     */
    public function updateProgression(string $id): void
    {
        $user = $this->requireAuth();
        $row  = RoutineExercise::findForUser((int) $id, (int) $user['id']);

        if ($row === null) {
            flash('error', 'Ese ejercicio no está en ninguna de tus rutinas.');
            redirect('/gym/rutinas');
        }

        $scheme = (string) input('progression', 'none');

        if (!ProgressionService::isScheme($scheme)) {
            flash('error', 'Ese plan de progresión no existe.');
            redirect('/gym/rutinas/' . $row['routine_id'] . '#dia-' . $row['routine_day_id']);
        }

        ProgressionService::setScheme((int) $id, (int) $user['id'], $scheme);

        flash('success', 'Plan de «' . $row['name'] . '»: ' . ProgressionService::schemeLabel($scheme) . '.');
        redirect('/gym/rutinas/' . $row['routine_id'] . '#dia-' . $row['routine_day_id']);
    }
}

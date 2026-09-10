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
        $user = $this->requireAuth();

        $this->pageTitle = 'Mis rutinas';
        $this->render('gym/routines', [
            'routines' => Routine::listForUser((int) $user['id']),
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
        redirect('/gym/rutinas/' . $routineId);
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

        RoutineDay::addTo($routineId, $v->string('name'), $v->string('notes') ?: null);

        flash('success', 'Día añadido.');
        redirect('/gym/rutinas/' . $routineId);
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

        redirect('/gym/rutinas/' . $day['routine_id']);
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

        redirect('/gym/rutinas/' . $day['routine_id']);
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

        RoutineExercise::addTo($day['id'], $exerciseId, [
            'target_sets'     => $v->int('target_sets') ?? 3,
            'target_reps_min' => $v->int('target_reps_min') ?? 8,
            'target_reps_max' => $v->int('target_reps_max') ?? 12,
            'target_rest_sec' => $v->int('target_rest_sec') ?? 90,
            'notes'           => $v->string('notes'),
        ]);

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
}

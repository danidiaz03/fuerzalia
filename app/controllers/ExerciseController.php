<?php
/**
 * Fuerzalia - Catálogo de ejercicios y ejercicios personalizados.
 */

declare(strict_types=1);

final class ExerciseController extends Controller
{
    protected string $activeNav = 'gym';

    /** GET /gym/ejercicios */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        // El grupo solo se acepta si está en la lista cerrada.
        $group  = (string) input('grupo', '');
        $group  = isset(Exercise::MUSCLE_GROUPS[$group]) ? $group : null;
        $search = mb_substr((string) input('q', ''), 0, 80);

        $this->pageTitle = 'Ejercicios';
        $this->render('gym/exercises', [
            'exercises'   => Exercise::available($userId, $group, $search !== '' ? $search : null),
            'group'       => $group,
            'search'      => $search,
            'customCount' => Exercise::customCount($userId),
        ]);
    }

    /**
     * POST /gym/ejercicios
     *
     * Se llama desde el catálogo y también en línea desde el editor de
     * rutinas y el registro de entreno: ahí llega por fetch y responde JSON
     * con el ejercicio creado, para añadirlo al selector sin recargar. Sin
     * JavaScript, return_to devuelve al usuario a la página de origen.
     */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);
        $v->required('name', 'Ponle un nombre al ejercicio.')->maxLength('name', 120);
        $v->in('muscle_group', array_keys(Exercise::MUSCLE_GROUPS), 'Grupo muscular no válido.');
        $v->in('equipment', array_keys(Exercise::EQUIPMENT), 'Material no válido.');
        $v->maxLength('notes', 500);

        $returnTo = (string) $v->value('return_to', '');
        $returnTo = is_safe_internal_path($returnTo) && $returnTo !== '' ? $returnTo : '/gym/ejercicios';

        if ($v->fails()) {
            $this->storeFailed($v->errors(), $returnTo);
        }

        try {
            $id = Exercise::createCustom(
                $userId,
                $v->string('name'),
                (string) $v->value('muscle_group', 'full_body'),
                (string) $v->value('equipment', 'other'),
                $v->bool('is_unilateral'),
                $v->string('notes') ?: null
            );
        } catch (RuntimeException $e) {
            $this->storeFailed(['name' => $e->getMessage()], $returnTo);
        }

        $exercise = Exercise::findAvailable($id, $userId) ?? ['id' => $id, 'name' => $v->string('name'), 'muscle_group' => 'full_body'];

        if (is_json_request()) {
            $this->jsonOk([
                'exercise' => [
                    'id'           => (int) $exercise['id'],
                    'name'         => (string) $exercise['name'],
                    'muscle_group' => (string) $exercise['muscle_group'],
                    'group_label'  => Exercise::groupLabel((string) $exercise['muscle_group']),
                ],
            ]);
        }

        flash('success', 'Ejercicio «' . $exercise['name'] . '» añadido a tu catálogo. Ya puedes elegirlo en el selector.');
        redirect($returnTo);
    }

    /**
     * Error al crear: JSON con el primer mensaje si viene por fetch, o
     * vuelta al formulario con los errores si es un envío normal.
     *
     * @param array<string, string> $errors
     */
    private function storeFailed(array $errors, string $returnTo): never
    {
        if (is_json_request()) {
            $this->jsonError((string) reset($errors), 422);
        }

        $this->backWithErrors($errors, $returnTo);
    }

    /** POST /gym/ejercicios/{id}/borrar */
    public function destroy(string $id): void
    {
        $user = $this->requireAuth();

        $deleted = Exercise::deleteCustom((int) $id, (int) $user['id']);

        if ($deleted) {
            flash('success', 'Ejercicio eliminado.');
        } else {
            flash(
                'error',
                'No se puede borrar: o no es un ejercicio tuyo, o lo estás usando en alguna rutina o entreno.'
            );
        }

        redirect('/gym/ejercicios');
    }
}

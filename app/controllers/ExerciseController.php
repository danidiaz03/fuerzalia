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
        $search = mb_substr(trim((string) input('q', '')), 0, 80);
        $equipment = (string) input('material', '');
        $equipment = isset(Exercise::EQUIPMENT[$equipment]) ? $equipment : null;

        $this->pageTitle = 'Ejercicios';
        $this->render('gym/exercises', [
            // Van todos: los que no encajan salen ocultos, y así el filtro
            // responde al momento sin volver a cargar la página.
            'exercises'   => Exercise::available($userId),
            'group'       => $group,
            'equipment'   => $equipment,
            'search'      => $search,
            // Chuletas y récords del usuario, para verlos junto al ejercicio.
            'notes'       => ExerciseNote::mapForUser($userId),
            'records'     => PersonalRecord::latestByExercise($userId),
            // entrenar-mejor: ficha con los récords por rango de repeticiones.
            'repRecords'  => RepRecordService::mapForUser($userId),
        ]);
    }

    /**
     * GET /gym/ejercicios/{id} — «Ejercicio · técnica y ficha»: el vídeo o
     * la imagen de la técnica, qué trabaja, sus datos y, si lo has hecho,
     * tu mejor marca y tus últimas series. ?volver= admite solo rutas
     * internas de una lista cerrada (ExerciseSheetService::backTarget).
     */
    public function show(string $id): void
    {
        $user     = $this->requireAuth();
        $userId   = (int) $user['id'];
        $exercise = ctype_digit($id) ? Exercise::findAvailable((int) $id, $userId) : null;

        if ($exercise === null) {
            flash('error', 'Ese ejercicio no existe.');
            redirect('/gym/ejercicios');
        }

        [$backPath, $backLabel] = ExerciseSheetService::backTarget(input('volver', ''));

        // Volver a un entreno solo si es tuyo; si no, al catálogo.
        if (preg_match('#^/gym/entrenos/(\d+)$#', $backPath, $m) === 1
            && WorkoutSession::findForUser((int) $m[1], $userId) === null) {
            [$backPath, $backLabel] = ['/gym/ejercicios', 'Ejercicios'];
        }

        $this->pageTitle = (string) $exercise['name'];
        $this->render('gym/exercise-show', [
            'exercise'  => $exercise,
            'mine'      => ExerciseSheetService::forUser($userId, (int) $exercise['id']),
            'backPath'  => $backPath,
            'backLabel' => $backLabel,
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
                    'equipment'    => (string) ($exercise['equipment'] ?? 'other'),
                    'equipment_label' => Exercise::equipmentLabel((string) ($exercise['equipment'] ?? 'other')),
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

        $exercise = Exercise::findForUser((int) $id, (int) $user['id']);
        $deleted  = Exercise::deleteCustom((int) $id, (int) $user['id']);

        if ($deleted) {
            // El archivo se borra después: si el ejercicio no se hubiera
            // podido eliminar, la imagen tiene que seguir donde estaba.
            if ($exercise !== null) {
                ExerciseMediaService::remove($exercise['media_url'] ?? null);
                ExerciseMediaService::remove($exercise['media_url_alt'] ?? null);
            }

            flash('success', 'Ejercicio eliminado.');
        } else {
            flash(
                'error',
                'No se puede borrar: o no es un ejercicio tuyo, o lo estás usando en alguna rutina o entreno.'
            );
        }

        redirect('/gym/ejercicios');
    }

    // =================================================================
    // Notas propias del ejercicio (gym-avanzado)
    // =================================================================

    /**
     * POST /gym/ejercicios/{id}/nota
     *
     * La chuleta que uno se apunta para no tener que recordarla («agarre
     * estrecho, banco en 2»). Se edita desde la tarjeta del ejercicio
     * dentro del entreno, así que llega por fetch y responde JSON; sin
     * JavaScript el formulario se envía normal y se vuelve a la página
     * de origen. Guardar la nota vacía es la forma de quitarla.
     */
    public function saveNote(string $id): void
    {
        $user       = $this->requireAuth();
        $userId     = (int) $user['id'];
        $exerciseId = (int) $id;

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        if ($exerciseId <= 0 || Exercise::findAvailable($exerciseId, $userId) === null) {
            if (is_json_request()) {
                $this->jsonError('Ese ejercicio no está disponible.', 404);
            }

            flash('error', 'Ese ejercicio no está disponible.');
            redirect('/gym/ejercicios');
        }

        $note = ExerciseNote::save($userId, $exerciseId, $v->string('note'));

        if (is_json_request()) {
            $this->jsonOk(['note' => $note]);
        }

        $returnTo = (string) input('return_to', '/gym/ejercicios');
        flash('success', $note === '' ? 'Nota borrada.' : 'Nota guardada.');
        redirect(is_safe_internal_path($returnTo) ? $returnTo : '/gym/ejercicios');
    }

    // =================================================================
    // Imagen o GIF demostrativo
    // =================================================================

    /**
     * POST /gym/ejercicios/{id}/imagen
     *
     * Solo sobre ejercicios propios: los del catálogo global los ven todos
     * los usuarios y sus imágenes las pone el script de importación.
     *
     * Se aceptan dos archivos: con uno basta (un GIF ya se mueve solo) y
     * con dos se alternan para animar el gesto, que es como vienen las
     * imágenes de los bancos libres (posición inicial y final).
     */
    public function updateMedia(string $id): void
    {
        $user       = $this->requireAuth();
        $userId     = (int) $user['id'];
        $exerciseId = (int) $id;

        $exercise = Exercise::findForUser($exerciseId, $userId);

        if ($exercise === null) {
            flash('error', 'Solo puedes cambiar la imagen de tus propios ejercicios.');
            redirect('/gym/ejercicios');
        }

        $v = new Validator($_POST);
        $v->maxLength('media_credit', 180);

        if ($v->fails()) {
            flash('error', (string) reset($v->errors()));
            redirect('/gym/ejercicios');
        }

        $nuevas = [];

        // Los fallos de subida se cuentan con flash y no con errores de
        // campo: el formulario vive dentro de un <details> plegado por
        // ejercicio, así que un mensaje junto al campo no se vería.
        foreach (['media' => 'media_url', 'media_alt' => 'media_url_alt'] as $campo => $columna) {
            $file = $_FILES[$campo] ?? null;

            // Campo vacío: se conserva lo que hubiera.
            if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $result = ExerciseMediaService::store($file, $exerciseId);

            if (!$result['ok']) {
                // Lo ya subido en esta misma petición se deshace para no
                // dejar archivos sueltos que no apunte nadie.
                foreach ($nuevas as $huerfana) {
                    ExerciseMediaService::remove($huerfana);
                }

                flash('error', '«' . $exercise['name'] . '»: ' . (string) $result['error']);
                redirect('/gym/ejercicios');
            }

            $nuevas[$columna] = (string) $result['path'];
        }

        if ($nuevas === [] && $v->string('media_credit') === (string) ($exercise['media_credit'] ?? '')) {
            flash('warning', 'No has elegido ninguna imagen.');
            redirect('/gym/ejercicios');
        }

        $principal = $nuevas['media_url']     ?? ($exercise['media_url'] ?? null);
        $segunda   = $nuevas['media_url_alt'] ?? ($exercise['media_url_alt'] ?? null);

        // Si solo se ha subido la segunda foto, pasa a ser la principal:
        // con media_url vacío no se pintaría nada y el archivo quedaría ahí
        // sin que nadie lo viera.
        if (($principal === null || $principal === '') && $segunda !== null && $segunda !== '') {
            $principal = $segunda;
            $segunda   = null;
        }

        Exercise::setMedia(
            $exerciseId,
            $userId,
            $principal,
            $segunda,
            $v->string('media_credit') ?: null
        );

        // Las que se han sustituido ya no las apunta nadie.
        foreach ($nuevas as $columna => $_) {
            if (!empty($exercise[$columna])) {
                ExerciseMediaService::remove((string) $exercise[$columna]);
            }
        }

        flash('success', 'Imagen guardada.');
        redirect('/gym/ejercicios');
    }

    /** POST /gym/ejercicios/{id}/imagen/quitar */
    public function removeMedia(string $id): void
    {
        $user     = $this->requireAuth();
        $userId   = (int) $user['id'];
        $exercise = Exercise::findForUser((int) $id, $userId);

        if ($exercise === null) {
            flash('error', 'Solo puedes cambiar la imagen de tus propios ejercicios.');
            redirect('/gym/ejercicios');
        }

        Exercise::setMedia((int) $id, $userId, null, null, null);

        ExerciseMediaService::remove($exercise['media_url'] ?? null);
        ExerciseMediaService::remove($exercise['media_url_alt'] ?? null);

        flash('success', 'Imagen quitada.');
        redirect('/gym/ejercicios');
    }

    // =================================================================
    // Vídeo de demostración (enlace de YouTube o Vimeo)
    // =================================================================

    /** POST /gym/ejercicios/{id}/video — propios, o cualquiera si eres admin */
    public function updateVideo(string $id): void
    {
        $user       = $this->requireAuth();
        $userId     = (int) $user['id'];
        $exerciseId = (int) $id;
        $isAdmin    = (string) ($user['role'] ?? 'user') === 'admin';

        $exercise = $isAdmin ? Exercise::find($exerciseId) : Exercise::findForUser($exerciseId, $userId);

        if ($exercise === null) {
            flash('error', 'Solo puedes poner vídeo a tus propios ejercicios.');
            redirect('/gym/ejercicios');
        }

        $url = trim((string) input('video_url', ''));

        if ($url === '') {
            Exercise::setVideo($exerciseId, null);
            flash('success', 'Vídeo quitado de «' . $exercise['name'] . '».');
            redirect('/gym/ejercicios#ej-' . $exerciseId);
        }

        $normalized = ExerciseVideoService::normalize($url);

        if ($normalized === null) {
            flash('error', 'Ese enlace no es de YouTube ni de Vimeo. Copia la dirección del vídeo (youtube.com/watch?v=…, youtu.be/… o vimeo.com/…).');
            redirect('/gym/ejercicios#ej-' . $exerciseId);
        }

        Exercise::setVideo($exerciseId, $normalized);
        flash('success', 'Vídeo guardado para «' . $exercise['name'] . '».');
        redirect('/gym/ejercicios#ej-' . $exerciseId);
    }
}

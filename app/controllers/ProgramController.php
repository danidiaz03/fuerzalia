<?php
/**
 * Fuerzalia - Programas del entrenador y check-in semanal
 * (entrenador-y-grupos).
 *
 * Dos mitades, como en TrainerController:
 *   - Las del ENTRENADOR (montar el programa y asignarlo), que pasan por
 *     requireCoach() y, al asignar, por requireCoachOf().
 *   - Las del CLIENTE (mandar su check-in), que solo exigen sesión y
 *     comprueban que el programa sea suyo.
 *
 * El entrenador sigue sin poder editar nada del cliente: lo único que
 * escribe en su cuenta son COPIAS de sus rutinas, semana a semana.
 */

declare(strict_types=1);

final class ProgramController extends Controller
{
    protected string $activeNav = 'coach';

    // =================================================================
    // Entrenador
    // =================================================================

    /** GET /entrenador/programas */
    public function index(): void
    {
        $user = $this->requireCoach();

        $this->pageTitle = 'Programas';
        $this->render('coach/programs', [
            'programs' => CoachProgram::listForCoach((int) $user['id']),
            'minWeeks' => CoachProgram::MIN_SEMANAS,
            'maxWeeks' => CoachProgram::MAX_SEMANAS,
        ]);
    }

    /** POST /entrenador/programas */
    public function store(): void
    {
        $user = $this->requireCoach();

        $v = new Validator($_POST);
        $v->required('name', 'Ponle nombre al programa.')->maxLength('name', 120);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/entrenador/programas');
        }

        $id = CoachProgram::createFor(
            (int) $user['id'],
            $v->string('name'),
            (int) input('weeks', 4),
            (string) input('description', '')
        );

        flash('success', 'Programa creado. Ahora dile qué rutina toca cada semana.');
        redirect('/entrenador/programas/' . $id);
    }

    /** GET /entrenador/programas/{id} — el editor de semanas */
    public function show(string $id): void
    {
        $user    = $this->requireCoach();
        $program = CoachProgram::findForCoach((int) $id, (int) $user['id']);

        if ($program === null) {
            $this->denyAccess('Ese programa no es tuyo.');
        }

        $this->pageTitle = $program['name'];
        $this->render('coach/program', [
            'program'     => $program,
            'weeks'       => CoachProgram::weeksOf((int) $program['id']),
            'routines'    => Routine::listForUser((int) $user['id']),
            'plans'       => DietPlan::listForUser((int) $user['id']),
            'clients'     => CoachClient::clientsOf((int) $user['id']),
            'assignments' => Database::fetchAll(
                'SELECT a.*, u.name AS client_name
                 FROM program_assignments a
                 INNER JOIN users u ON u.id = a.client_id
                 WHERE a.program_id = ?
                 ORDER BY a.id DESC',
                [(int) $program['id']]
            ),
            'minWeeks'    => CoachProgram::MIN_SEMANAS,
            'maxWeeks'    => CoachProgram::MAX_SEMANAS,
        ]);
    }

    /** POST /entrenador/programas/{id} — nombre, duración y descripción */
    public function update(string $id): void
    {
        $user = $this->requireCoach();

        $v = new Validator($_POST);
        $v->required('name', 'Ponle nombre al programa.')->maxLength('name', 120);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/entrenador/programas/' . (int) $id);
        }

        $ok = CoachProgram::updateFor(
            (int) $id,
            (int) $user['id'],
            $v->string('name'),
            (int) input('weeks', 4),
            (string) input('description', '')
        );

        flash($ok ? 'success' : 'error', $ok ? 'Programa guardado.' : 'Ese programa no es tuyo.');
        redirect('/entrenador/programas/' . (int) $id);
    }

    /** POST /entrenador/programas/{id}/semana */
    public function saveWeek(string $id): void
    {
        $user = $this->requireCoach();

        $resultado = ProgramService::saveWeek(
            (int) $id,
            (int) $user['id'],
            (int) input('week_number', 0),
            (int) input('routine_id', 0) > 0 ? (int) input('routine_id') : null,
            (int) input('diet_plan_id', 0) > 0 ? (int) input('diet_plan_id') : null,
            (string) input('progression_note', ''),
            (string) input('checkin_required', '') !== ''
        );

        flash($resultado['ok'] ? 'success' : 'error', $resultado['message']);
        redirect('/entrenador/programas/' . (int) $id);
    }

    /** POST /entrenador/programas/{id}/asignar */
    public function assign(string $id): void
    {
        $user     = $this->requireCoach();
        $clientId = (int) input('client_id', 0);

        $this->requireCoachOf($clientId);

        $resultado = ProgramService::assign(
            (int) $id,
            (int) $user['id'],
            $clientId,
            (string) input('started_on', today()),
            (string) $user['name']
        );

        flash($resultado['ok'] ? 'success' : 'error', $resultado['message']);
        redirect('/entrenador/programas/' . (int) $id);
    }

    /** POST /entrenador/programas/{id}/borrar */
    public function destroy(string $id): void
    {
        $user    = $this->requireCoach();
        $program = CoachProgram::findForCoach((int) $id, (int) $user['id']);

        if ($program === null) {
            flash('error', 'Ese programa no es tuyo.');
            redirect('/entrenador/programas');
        }

        CoachProgram::deleteById((int) $program['id']);

        flash('success', 'Programa borrado. Las rutinas que ya copiaste siguen en la cuenta de tus clientes.');
        redirect('/entrenador/programas');
    }

    /** POST /entrenador/asignaciones/{id}/parar — cortar un programa en marcha */
    public function stopAssignment(string $id): void
    {
        $user       = $this->requireCoach();
        $assignment = ProgramAssignment::withProgram((int) $id);

        if ($assignment === null || (int) $assignment['coach_id'] !== (int) $user['id']) {
            $this->denyAccess('Ese programa no es tuyo.');
        }

        Database::update('program_assignments', ['status' => 'cancelled'], ['id' => (int) $assignment['id']]);

        flash('success', 'Programa parado. Ya no avanzará de semana.');
        redirect('/entrenador/programas/' . (int) $assignment['program_id']);
    }

    /**
     * GET /entrenador/checkins/{id}/foto/{fotoId}
     *
     * Una foto que el cliente adjuntó a un check-in. Solo su entrenador,
     * y solo las fotos de ESE check-in: no abre la puerta a las demás.
     */
    public function checkinPhoto(string $id, string $fotoId): void
    {
        $user    = $this->requireCoach();
        $checkin = Database::fetch(
            'SELECT c.*, a.client_id, p.coach_id
             FROM checkins c
             INNER JOIN program_assignments a ON a.id = c.assignment_id
             INNER JOIN coach_programs p ON p.id = a.program_id
             WHERE c.id = ? LIMIT 1',
            [(int) $id]
        );

        if ($checkin === null
            || (int) $checkin['coach_id'] !== (int) $user['id']
            || !CoachClient::isCoachOf((int) $user['id'], (int) $checkin['client_id'])
            || !CoachClient::shares(CoachClient::between((int) $user['id'], (int) $checkin['client_id']))['share_photos']
            || !in_array((int) $fotoId, Checkin::photoIds($checkin), true)
        ) {
            http_response_code(404);
            $this->render('errors/404', [], false);

            return;
        }

        $photo = ProgressPhoto::findForUser((int) $fotoId, (int) $checkin['client_id']);
        $path  = $photo === null
            ? null
            : ProgressPhotoService::absolutePath((string) $photo['path'], (int) $checkin['client_id']);

        if ($path === null || !is_file($path)) {
            http_response_code(404);
            $this->render('errors/404', [], false);

            return;
        }

        if (!headers_sent()) {
            header('Content-Type: image/jpeg');
            header('Content-Length: ' . (string) filesize($path));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, max-age=600, no-store');
        }

        readfile($path);
        exit;
    }

    // =================================================================
    // Cliente
    // =================================================================

    /** GET /mi-programa/checkin */
    public function checkinForm(): void
    {
        $user = $this->requireAuth();
        $due  = ProgramService::dueCheckin((int) $user['id']);

        $assignment  = ProgramAssignment::activeForClient((int) $user['id']);
        $compartido  = $assignment !== null
            ? CoachClient::shares(CoachClient::between((int) $assignment['coach_id'], (int) $user['id']))
            : CoachClient::shares(null);
        $sharePhotos = $compartido['share_photos'];

        $this->activeNav = 'dashboard';
        $this->pageTitle = 'Check-in de la semana';
        $this->render('coach/checkin', [
            'sharePhotos' => $sharePhotos,
            'shareBody'   => $compartido['share_body'],
            'due'         => $due,
            'assignment'  => $assignment,
            'photos'      => $sharePhotos ? ProgressPhoto::listFor((int) $user['id']) : [],
            'lastWeight'  => BodyWeight::latest((int) $user['id']),
            'escalas'     => Checkin::ESCALAS,
        ]);
    }

    /** POST /mi-programa/checkin */
    public function saveCheckin(): void
    {
        $user = $this->requireAuth();
        $due  = ProgramService::dueCheckin((int) $user['id']);

        if ($due === null) {
            flash('error', 'Ahora mismo no te toca ningún check-in.');
            redirect('/');
        }

        $peso = input('weight_kg', '');

        $resultado = ProgramService::saveCheckin(
            (int) $due['assignment']['id'],
            (int) $user['id'],
            [
                'weight_kg' => is_string($peso) && trim($peso) !== '' ? (float) str_replace(',', '.', $peso) : null,
                'energy'    => input('energy'),
                'sleep'     => input('sleep'),
                'hunger'    => input('hunger'),
                'adherence' => input('adherence'),
                'notes'     => input('notes', ''),
            ],
            array_map('intval', (array) ($_POST['photo_ids'] ?? []))
        );

        flash($resultado['ok'] ? 'success' : 'error', $resultado['message']);
        redirect($resultado['ok'] ? '/mi-entrenador' : '/mi-programa/checkin');
    }
}

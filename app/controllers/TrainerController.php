<?php
/**
 * Fuerzalia - Modo entrenador: el apartado «Clientes».
 *
 * Se llama TrainerController y no CoachController porque ese nombre ya lo
 * usa el coach semanal de IA, que es otra cosa.
 *
 * Dos mitades:
 *   - Las acciones del ENTRENADOR (index, show, invite, assign...), que
 *     pasan por requireCoach() y, cuando tocan a alguien concreto, por
 *     requireCoachOf().
 *   - Las acciones del CLIENTE sobre las invitaciones (aceptar, rechazar
 *     y revocar), que solo exigen sesión: cada uno manda sobre sus datos.
 *
 * El entrenador SOLO LEE. No hay ni una ruta que edite entrenos, comidas
 * o peso del cliente: lo único que escribe son copias nuevas en la cuenta
 * del cliente (rutina y plan de dieta) y una nota. Tampoco ve su email,
 * su contraseña ni su clave de IA.
 */

declare(strict_types=1);

final class TrainerController extends Controller
{
    protected string $activeNav = 'coach';

    // =================================================================
    // Panel del entrenador
    // =================================================================

    /** GET /entrenador */
    public function index(): void
    {
        $user   = $this->requireCoach();
        $userId = (int) $user['id'];

        $this->pageTitle = 'Clientes';
        $this->render('coach/index', [
            'clients' => CoachService::clientsWithAdherence($userId),
            'dias'    => CoachService::DIAS,
        ]);
    }

    /** GET /entrenador/clientes/{id} */
    public function show(string $id): void
    {
        $user     = $this->requireCoach();
        $clientId = (int) $id;
        $client   = $this->requireCoachOf($clientId);

        $this->pageTitle = 'Cliente: ' . $client['name'];
        $this->render('coach/client', [
            'client'   => $client,
            'dossier'  => CoachService::dossier($clientId),
            'routines' => Routine::listForUser((int) $user['id']),
            'plans'    => DietPlan::listForUser((int) $user['id']),
            'messages' => CoachMessage::betweenPair((int) $user['id'], $clientId),
            'dias'     => CoachService::DIAS,
            // metas-e-informes: informes mensuales que este cliente ha compartido.
            'sharedReports' => Database::fetchAll(
                'SELECT report_month, shared_at FROM shared_reports
                 WHERE user_id = ? AND coach_id = ? ORDER BY report_month DESC',
                [$clientId, (int) $user['id']]
            ),
        ]);
    }

    /** POST /entrenador/invitar */
    public function invite(): void
    {
        $user = $this->requireCoach();

        $v = new Validator($_POST);
        $v->required('email', 'Escribe el email de tu cliente.')->email('email');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/entrenador');
        }

        $result = CoachClient::invite((int) $user['id'], mb_strtolower($v->string('email')));

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/entrenador');
    }

    /** POST /entrenador/clientes/{id}/rutina */
    public function assignRoutine(string $id): void
    {
        $user     = $this->requireCoach();
        $clientId = (int) $id;
        $this->requireCoachOf($clientId);

        $routineId = (int) input('routine_id', 0);

        if ($routineId <= 0) {
            flash('error', 'Elige una de tus rutinas.');
            redirect('/entrenador/clientes/' . $clientId);
        }

        $result = CoachService::assignRoutine(
            (int) $user['id'],
            $clientId,
            $routineId,
            (string) $user['name']
        );

        if ($result['ok']) {
            Audit::log($clientId, (int) $user['id'], 'coach_assignment', 'routine', $routineId);
        }

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/entrenador/clientes/' . $clientId);
    }

    /** POST /entrenador/clientes/{id}/dieta */
    public function assignDietPlan(string $id): void
    {
        $user     = $this->requireCoach();
        $clientId = (int) $id;
        $this->requireCoachOf($clientId);

        $planId = (int) input('plan_id', 0);

        if ($planId <= 0) {
            flash('error', 'Elige uno de tus planes de dieta.');
            redirect('/entrenador/clientes/' . $clientId);
        }

        $result = CoachService::assignDietPlan(
            (int) $user['id'],
            $clientId,
            $planId,
            (string) $user['name']
        );

        if ($result['ok']) {
            Audit::log($clientId, (int) $user['id'], 'coach_assignment', 'diet_plan', $planId);
        }

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/entrenador/clientes/' . $clientId);
    }

    /** POST /entrenador/clientes/{id}/nota — la nota que verá el cliente */
    public function sendMessage(string $id): void
    {
        $user     = $this->requireCoach();
        $clientId = (int) $id;
        $this->requireCoachOf($clientId);

        $v = new Validator($_POST);
        $v->required('body', 'Escribe la nota antes de enviarla.')->maxLength('body', 500);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/entrenador/clientes/' . $clientId);
        }

        CoachMessage::send((int) $user['id'], $clientId, $v->string('body'));

        CoachService::notify(
            $clientId,
            'Nota de ' . $user['name'],
            mb_substr($v->string('body'), 0, 120),
            '/'
        );

        flash('success', 'Nota enviada. La verá nada más entrar en Fuerzalia.');
        redirect('/entrenador/clientes/' . $clientId);
    }

    /** POST /entrenador/clientes/{id}/apuntes — notas privadas del entrenador */
    public function saveNotes(string $id): void
    {
        $user     = $this->requireCoach();
        $clientId = (int) $id;
        $this->requireCoachOf($clientId);

        CoachClient::saveNotes((int) $user['id'], $clientId, (string) input('notes', ''));

        flash('success', 'Apuntes guardados. Solo los ves tú.');
        redirect('/entrenador/clientes/' . $clientId);
    }

    /** POST /entrenador/clientes/{id}/terminar — el entrenador cierra la relación */
    public function endRelation(string $id): void
    {
        $user = $this->requireCoach();

        $relation = CoachClient::between((int) $user['id'], (int) $id);

        if ($relation === null || !CoachClient::end((int) $relation['id'], (int) $user['id'])) {
            flash('error', 'Esa relación ya no está activa.');
        } else {
            Audit::log((int) $id, (int) $user['id'], 'coach_revoked', 'coach_clients', (int) $relation['id']);
            flash('success', 'Relación cerrada. Ya no ves sus datos. Lo que le asignaste sigue siendo suyo.');
        }

        redirect('/entrenador');
    }

    // =================================================================
    // Lo que hace el CLIENTE con las invitaciones
    // =================================================================

    /** POST /entrenador/invitaciones/{id}/aceptar */
    public function acceptInvite(string $id): void
    {
        $user = $this->requireAuth();

        if (CoachClient::accept((int) $id, (int) $user['id'])) {
            Audit::log((int) $user['id'], (int) $user['id'], 'coach_accepted', 'coach_clients', (int) $id);
            flash('success', 'Aceptado. Tu entrenador ya puede ver tus entrenos, tus comidas, tu peso y tu adherencia. Puedes cortarlo cuando quieras desde Perfil.');
        } else {
            flash('error', 'Esa invitación ya no está disponible.');
        }

        redirect('/');
    }

    /** POST /entrenador/invitaciones/{id}/rechazar */
    public function declineInvite(string $id): void
    {
        $user = $this->requireAuth();

        CoachClient::decline((int) $id, (int) $user['id']);

        flash('success', 'Invitación rechazada. No se ha compartido nada.');
        redirect('/');
    }

    /** POST /perfil/entrenadores/{id}/revocar — el cliente corta el acceso */
    public function revoke(string $id): void
    {
        $user = $this->requireAuth();

        if (CoachClient::end((int) $id, (int) $user['id'])) {
            Audit::log((int) $user['id'], (int) $user['id'], 'coach_revoked', 'coach_clients', (int) $id);
            flash('success', 'Listo. Tu entrenador ya no ve nada tuyo. Las rutinas y los planes que te asignó siguen siendo tuyos.');
        } else {
            flash('error', 'Esa relación ya no estaba activa.');
        }

        redirect('/perfil#privacidad-datos');
    }
}

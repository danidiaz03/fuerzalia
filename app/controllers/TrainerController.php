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

        $clients = CoachService::clientsWithAdherence($userId);

        // Check-ins mandados y sin contestar: los que llegaron después del
        // último mensaje del entrenador a ese cliente.
        foreach ($clients as $i => $client) {
            $clients[$i]['checkin_nuevo'] = $client['status'] === 'active'
                && self::hasUnansweredCheckin($userId, (int) $client['client_id']);
            $clients[$i]['program'] = $client['status'] === 'active'
                ? self::currentAssignment($userId, (int) $client['client_id'])
                : null;
        }

        $this->pageTitle = 'Clientes';
        $this->render('coach/index', [
            'clients' => $clients,
            'dias'    => CoachService::DIAS,
            'profile' => CoachProfile::ensure($userId, (string) $user['name']),
            'invites' => CoachInvite::pendingFor($userId),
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
            'dossier'  => CoachService::dossier($clientId, CoachClient::shares($client)),
            'current'  => self::currentAssignment((int) $user['id'], $clientId),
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

    /**
     * POST /entrenador/invitar — invitación por email.
     *
     * alta-entrenador: vale también para quien aún no tiene cuenta. Se
     * guarda en coach_invites («Invitaciones sin aceptar») y se manda un
     * correo con el enlace /e/{slug}. Si la persona ya tiene cuenta,
     * además le aparece la invitación en su inicio, como antes.
     */
    public function invite(): void
    {
        $user   = $this->requireCoach();
        $userId = (int) $user['id'];
        $volver = self::returnPath((string) input('volver', '/entrenador/invitar'));

        $v = new Validator($_POST);
        $v->required('email', 'Escribe el email de tu cliente.')->email('email');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $volver);
        }

        $email  = mb_strtolower($v->string('email'));
        $client = User::findByEmail($email);

        if ($client !== null && (int) $client['id'] === $userId) {
            flash('error', 'Ese email es el tuyo.');
            redirect($volver);
        }

        if ($client !== null && CoachClient::isCoachOf($userId, (int) $client['id'])) {
            flash('info', 'Ya es cliente tuyo.');
            redirect($volver);
        }

        $inviteId = CoachInvite::record($userId, $email);

        if ($inviteId === null) {
            flash('error', 'Tienes demasiadas invitaciones sin aceptar. Retira alguna antes de mandar más.');
            redirect($volver);
        }

        if ($client !== null && (int) $client['is_active'] === 1) {
            CoachClient::invite($userId, $email);
        }

        $profile = CoachProfile::ensure($userId, (string) $user['name']);
        $enviado = self::sendInviteEmail($email, $profile);

        flash($enviado ? 'success' : 'warning', $enviado
            ? 'Invitación enviada a ' . $email . '. Cuando la acepte, aparecerá en tus clientes.'
            : 'La invitación queda guardada, pero el correo no ha salido. Pásale tu enlace por otro lado.');
        redirect($volver);
    }

    /** POST /entrenador/invitar/{id}/reenviar */
    public function resendInvite(string $id): void
    {
        $user   = $this->requireCoach();
        $invite = CoachInvite::findForCoach((int) $id, (int) $user['id']);

        if ($invite === null || (string) $invite['status'] !== 'pending') {
            flash('error', 'Esa invitación ya no está pendiente.');
            redirect('/entrenador/invitar');
        }

        $volver = self::returnPath((string) input('volver', '/entrenador/invitar'));

        if (!CoachInvite::markResent((int) $invite['id'])) {
            flash('warning', 'Ya la has reenviado varias veces. Mejor pásale tu enlace o tu código directamente.');
            redirect($volver);
        }

        $profile = CoachProfile::ensure((int) $user['id'], (string) $user['name']);
        $enviado = self::sendInviteEmail((string) $invite['email'], $profile);

        flash($enviado ? 'success' : 'warning', $enviado
            ? 'Invitación reenviada a ' . $invite['email'] . '.'
            : 'No se ha podido reenviar el correo. Pásale tu enlace por otro lado.');
        redirect($volver);
    }

    /** POST /entrenador/invitar/{id}/retirar */
    public function cancelInvite(string $id): void
    {
        $user = $this->requireCoach();

        CoachInvite::cancel((int) $id, (int) $user['id']);

        flash('success', 'Invitación retirada.');
        redirect(self::returnPath((string) input('volver', '/entrenador/invitar')));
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
            $coachId = (int) Database::value('SELECT coach_id FROM coach_clients WHERE id = ?', [(int) $id]);
            CoachInvite::markAccepted($coachId, (string) $user['email']);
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

        redirect((string) input('volver', '') === '/mi-entrenador' ? '/mi-entrenador' : '/perfil#privacidad-datos');
    }

    // =================================================================
    // alta-entrenador: el flujo para hacerse entrenador (pasos 1 a 3)
    // =================================================================

    /**
     * GET /entrenador/empezar — paso 1: qué ofrece el modo entrenador.
     *
     * Admite ?paso=N para entrar por la mitad (la bienvenida manda a
     * ?paso=2 a quien elige «Para llevar a mis clientes»). No da por hecho
     * que la persona haya terminado la bienvenida ni que tenga perfil
     * físico: el flujo solo necesita la cuenta. Nada de aquí cambia datos
     * en un GET (las páginas se precargan): el modo entrenador se activa
     * al pulsar en el paso 1 o al guardar el paso 2.
     */
    public function start(): void
    {
        $user    = $this->requireAuth();
        $isCoach = in_array((string) ($user['role'] ?? 'user'), ['coach', 'admin'], true);
        $paso    = (int) input('paso', 1);

        if ($paso >= 3 && $isCoach) {
            redirect('/entrenador/invitar?alta=1');
        }

        if ($paso >= 2) {
            if ($isCoach) {
                redirect('/entrenador/perfil?alta=1');
            }

            // Aún no es entrenador: el paso 2 se pinta con un perfil de
            // mentira (su nombre de cuenta) y al guardarlo se activa todo.
            $this->pageTitle = 'Tu perfil de entrenador';
            $this->render('coach/alta/perfil', [
                'profile'        => [
                    'user_id'      => (int) $user['id'],
                    'display_name' => (string) $user['name'],
                    'slug'         => '',
                    'code'         => '',
                    'specialties'  => null,
                    'bio'          => null,
                    'photo_path'   => null,
                ],
                'especialidades' => CoachProfile::ESPECIALIDADES,
                'alta'           => true,
            ]);

            return;
        }

        $this->pageTitle = 'Hazte entrenador';
        $this->render('coach/alta/empezar', [
            'isCoach' => $isCoach,
        ]);
    }

    /** POST /entrenador/empezar — activa el modo entrenador */
    public function activate(): void
    {
        $user   = $this->requireRealAccount();
        $userId = (int) $user['id'];

        if ((string) ($user['role'] ?? 'user') === 'user') {
            User::setCoachMode($userId, true);
            Audit::log($userId, $userId, 'coach_mode_on', 'users', $userId);
        }

        CoachProfile::ensure($userId, (string) $user['name']);

        redirect('/entrenador/perfil?alta=1');
    }

    /** GET /entrenador/perfil — paso 2: perfil profesional */
    public function profile(): void
    {
        $user = $this->requireCoach();

        $this->pageTitle = 'Tu perfil de entrenador';
        $this->render('coach/alta/perfil', [
            'profile'   => CoachProfile::ensure((int) $user['id'], (string) $user['name']),
            'especialidades' => CoachProfile::ESPECIALIDADES,
            'alta'      => (string) input('alta', '') === '1',
        ]);
    }

    /** POST /entrenador/perfil */
    public function saveProfile(): void
    {
        $user   = $this->requireRealAccount();
        $userId = (int) $user['id'];

        // Quien llega al paso 2 sin haber pulsado el 1 (desde la
        // bienvenida) se hace entrenador al guardar su perfil.
        if ((string) ($user['role'] ?? 'user') === 'user') {
            if ((string) input('alta', '') !== '1') {
                $this->denyAccess('Activa el modo entrenador para usar esta parte.');
            }

            User::setCoachMode($userId, true);
            Audit::log($userId, $userId, 'coach_mode_on', 'users', $userId);
        }

        $alta   = (string) input('alta', '') === '1';
        $volver = '/entrenador/perfil' . ($alta ? '?alta=1' : '');

        $v = new Validator($_POST);
        $v->required('display_name', 'Escribe el nombre que verán tus clientes.')
            ->maxLength('display_name', 100)
            ->maxLength('bio', 200, 'La frase es demasiado larga (200 caracteres como mucho).');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $volver);
        }

        $profile = CoachProfile::ensure($userId, (string) $user['name']);

        CoachProfile::saveFor(
            $userId,
            $v->string('display_name'),
            array_map('strval', (array) ($_POST['specialties'] ?? [])),
            $v->string('bio')
        );

        // Foto opcional. Se guarda reducida y en JPEG, como las de progreso.
        if ((string) input('remove_photo', '') === '1') {
            ProgressPhotoService::remove((string) ($profile['photo_path'] ?? ''), $userId);
            CoachProfile::setPhoto($userId, null);
        }

        $file = $_FILES['photo'] ?? null;

        if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $error = self::storeCoachPhoto($file, $userId, (string) ($profile['photo_path'] ?? ''));

            if ($error !== null) {
                flash('error', $error);
                redirect($volver);
            }
        }

        if ($alta) {
            redirect('/entrenador/invitar?alta=1');
        }

        flash('success', 'Perfil guardado.');
        redirect('/entrenador/perfil');
    }

    /** GET /entrenador/invitar — paso 3: enlace, código e invitaciones */
    public function invitePage(): void
    {
        $user   = $this->requireCoach();
        $userId = (int) $user['id'];

        $this->pageTitle = 'Invita a tus clientes';
        $this->render('coach/alta/invitar', [
            'profile' => CoachProfile::ensure($userId, (string) $user['name']),
            'invites' => CoachInvite::pendingFor($userId),
            // Invitaciones antiguas (sin email guardado) que no estén ya en
            // la lista de arriba: el email no sale nunca a la vista.
            'legacy'  => Database::fetchAll(
                "SELECT cc.invited_at, u.id AS client_id, u.name
                 FROM coach_clients cc
                 INNER JOIN users u ON u.id = cc.client_id
                 WHERE cc.coach_id = ? AND cc.status = 'pending' AND u.is_active = 1
                   AND NOT EXISTS (SELECT 1 FROM coach_invites ci
                                   WHERE ci.coach_id = cc.coach_id AND ci.email = u.email AND ci.status = 'pending')
                 ORDER BY cc.invited_at DESC",
                [$userId]
            ),
            'alta'    => (string) input('alta', '') === '1',
        ]);
    }

    /** GET /e/{slug}/foto — la foto del entrenador (la ve cualquiera con el enlace) */
    public function photo(string $slug): void
    {
        $profile = CoachProfile::findBySlug($slug);
        $path    = $profile === null
            ? null
            : ProgressPhotoService::absolutePath((string) ($profile['photo_path'] ?? ''), (int) $profile['user_id']);

        if ($path === null || !is_file($path)) {
            http_response_code(404);
            $this->render('errors/404', [], false);

            return;
        }

        if (!headers_sent()) {
            header('Content-Type: image/jpeg');
            header('Content-Length: ' . (string) filesize($path));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: public, max-age=3600');
        }

        readfile($path);
        exit;
    }

    // =================================================================
    // alta-entrenador: el cliente abre el enlace y acepta (paso 4)
    // =================================================================

    /** GET /e?codigo=RAUL-48 — buscar un entrenador por su código */
    public function byCode(): void
    {
        $code    = trim((string) input('codigo', ''));
        $profile = $code === '' ? null : CoachProfile::findByCode($code);

        if ($profile === null) {
            flash('error', $code === ''
                ? 'Escribe el código que te ha dado tu entrenador.'
                : 'No hay ningún entrenador con ese código. Revísalo con él.');
            redirect(Auth::check() ? '/mi-entrenador' : '/');
        }

        redirect('/e/' . $profile['slug']);
    }

    /** GET /e/{slug} — la invitación: quién es y qué podrá ver */
    public function landing(string $slug): void
    {
        $profile = CoachProfile::findBySlug($slug);

        if ($profile === null) {
            http_response_code(404);
            $this->render('errors/404', [], false);

            return;
        }

        $me       = Auth::user();
        $relation = null;

        if ($me === null) {
            // Tras entrar o crear la cuenta, vuelve aquí.
            Session::set('_intended', '/e/' . $profile['slug']);
        } else {
            $relation = CoachClient::between((int) $profile['user_id'], (int) $me['id']);
        }

        $this->activeNav = 'dashboard';
        $this->pageTitle = $profile['display_name'] . ' quiere ser tu entrenador';
        $this->render('coach/alta/aceptar', [
            'profile'   => $profile,
            'labels'    => CoachProfile::specialtyLabels($profile),
            'hasPhoto'  => CoachProfile::hasPhoto($profile),
            'isSelf'    => $me !== null && (int) $me['id'] === (int) $profile['user_id'],
            'relation'  => $relation,
            'isActive'  => $relation !== null && (string) $relation['status'] === 'active',
            'shares'    => $relation !== null && (string) $relation['status'] === 'active'
                ? CoachClient::shares($relation)
                : array_map(static fn (int $v): bool => $v === 1, CoachClient::COMPARTIR_POR_DEFECTO),
            'compartir' => CoachClient::COMPARTIR,
        ]);
    }

    /** POST /e/{slug}/aceptar */
    public function acceptLink(string $slug): void
    {
        $user    = $this->requireAuth();
        $userId  = (int) $user['id'];
        $profile = CoachProfile::findBySlug($slug);

        if ($profile === null) {
            flash('error', 'Ese entrenador ya no está disponible.');
            redirect('/mi-entrenador');
        }

        $coachId   = (int) $profile['user_id'];
        $resultado = CoachClient::acceptWithShares($coachId, $userId, $_POST);

        if (!$resultado['ok']) {
            flash('error', $resultado['message']);
            redirect('/e/' . $profile['slug']);
        }

        CoachInvite::markAccepted($coachId, (string) $user['email']);
        Audit::log($userId, $userId, 'coach_accepted', 'coach_clients', (int) $resultado['id']);

        CoachService::notify(
            $coachId,
            'Cliente nuevo: ' . $user['name'],
            'Ha aceptado tu invitación. Mándale su programa.',
            '/entrenador/clientes/' . $userId . '/programa'
        );

        flash('success', 'Hecho: ' . $profile['display_name'] . ' es tu entrenador. Puedes cambiar lo que ve cuando quieras.');
        redirect('/mi-entrenador');
    }

    // =================================================================
    // alta-entrenador: el programa del cliente nuevo (paso 5)
    // =================================================================

    /** GET /entrenador/clientes/{id}/programa */
    public function programForm(string $id): void
    {
        $user     = $this->requireCoach();
        $userId   = (int) $user['id'];
        $clientId = (int) $id;
        $client   = $this->requireCoachOf($clientId);
        $current  = self::currentAssignment($userId, $clientId);

        // Si comparte sus comidas, se le proponen sus objetivos de ahora.
        $sugerido = ['kcal' => null, 'protein' => null];

        if ($current === null && CoachClient::shares($client)['share_meals']) {
            $perfil   = UserProfile::forUser($clientId);
            $sugerido = [
                'kcal'    => (int) ($perfil['target_kcal'] ?? 0) ?: null,
                'protein' => (int) ($perfil['target_protein_g'] ?? 0) ?: null,
            ];
        }

        $this->pageTitle = 'Su programa';
        $this->render('coach/alta/programa', [
            'client'   => $client,
            'current'  => $current,
            'routines' => Routine::listForUser($userId),
            'sugerido' => $sugerido,
            'nuevo'    => $client['accepted_at'] !== null
                && strtotime((string) $client['accepted_at']) > strtotime('-14 days'),
        ]);
    }

    /** POST /entrenador/clientes/{id}/programa */
    public function sendProgram(string $id): void
    {
        $user     = $this->requireCoach();
        $userId   = (int) $user['id'];
        $clientId = (int) $id;
        $client   = $this->requireCoachOf($clientId);
        $volver   = '/entrenador/clientes/' . $clientId . '/programa';
        $enviar   = (string) input('accion', 'enviar') !== 'guardar';

        $v = new Validator($_POST);
        $v->required('name', 'Ponle nombre al programa.')->maxLength('name', 120);
        $v->required('weeks', 'Elige cuánto dura.')->in('weeks', ['0', '4', '8', '12'], 'Elige cuánto dura.');

        if (trim((string) input('target_kcal', '')) !== '') {
            $v->numericBetween('target_kcal', 800, 8000, 'Las calorías tienen que estar entre 800 y 8.000.');
        }

        if (trim((string) input('target_protein_g', '')) !== '') {
            $v->numericBetween('target_protein_g', 1, 500, 'La proteína tiene que estar entre 1 y 500 g.');
        }

        $routineId = (int) input('routine_id', 0);

        if ($routineId <= 0 || Routine::findForUser($routineId, $userId) === null) {
            $v->check('routine_id', false, 'Elige una de tus rutinas.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $volver);
        }

        $weeks     = (int) $v->string('weeks');
        $openEnded = $weeks === 0;
        $extra     = [
            'target_kcal'      => (int) str_replace(['.', ' '], '', (string) input('target_kcal', '0')),
            'target_protein_g' => (int) input('target_protein_g', 0),
            'checkin_day'      => (int) input('checkin_day', 7),
            'welcome_message'  => (string) input('welcome_message', ''),
        ];

        $current = self::currentAssignment($userId, $clientId);

        // Ya seguía un programa solo suyo: se actualiza ese en lugar de
        // montar otro (y solo se le copia la rutina si ha cambiado).
        if ($enviar && $current !== null && (int) $current['shared_with'] === 1) {
            $programId = (int) $current['program_id'];

            CoachProgram::updateFor($programId, $userId, $v->string('name'), $openEnded ? CoachProgram::MIN_SEMANAS : $weeks, null);
            Database::update('coach_programs', ['open_ended' => $openEnded ? 1 : 0], ['id' => $programId]);

            if ((int) ($current['routine_id'] ?? 0) !== $routineId) {
                Database::update('coach_program_weeks', ['routine_id' => $routineId], ['program_id' => $programId, 'week_number' => 1]);
                CoachService::assignRoutine($userId, $clientId, $routineId, (string) $user['name']);
            }

            $kcal    = $extra['target_kcal'];
            $protein = $extra['target_protein_g'];

            Database::update('program_assignments', [
                'target_kcal'      => $kcal >= 800 && $kcal <= 8000 ? $kcal : null,
                'target_protein_g' => $protein > 0 && $protein <= 500 ? $protein : null,
                'checkin_day'      => $extra['checkin_day'] >= 1 && $extra['checkin_day'] <= 7 ? $extra['checkin_day'] : null,
            ], ['id' => (int) $current['id']]);

            if (trim($extra['welcome_message']) !== '') {
                CoachMessage::sendFrom($userId, $clientId, $userId, $extra['welcome_message']);
            }

            CoachService::notify($clientId, 'Tu programa ha cambiado', $v->string('name'), '/mi-entrenador');

            flash('success', 'Programa actualizado. ' . $client['name'] . ' ya lo ve en Mi entrenador.');
            redirect('/entrenador/clientes/' . $clientId);
        }

        $programId = CoachProgram::createQuick($userId, $v->string('name'), $openEnded ? CoachProgram::MIN_SEMANAS : $weeks, $openEnded, $routineId);

        if (!$enviar) {
            flash('success', 'Programa guardado sin enviar. Lo tienes en Programas para mandárselo cuando quieras.');
            redirect('/entrenador/programas/' . $programId);
        }

        $resultado = ProgramService::assign($programId, $userId, $clientId, today(), (string) $user['name'], $extra);

        if (!$resultado['ok']) {
            flash('error', $resultado['message']);
            redirect($volver);
        }

        Audit::log($clientId, $userId, 'coach_assignment', 'coach_programs', $programId);

        flash('success', 'Programa enviado. ' . $client['name'] . ' ya tiene la rutina y lo ve en Mi entrenador.');
        redirect('/entrenador/clientes/' . $clientId);
    }

    // =================================================================
    // Apoyo
    // =================================================================

    /**
     * El programa en marcha de este cliente con este entrenador, con la
     * rutina de su semana 1 y cuántas asignaciones tiene ese programa.
     *
     * @return array<string, mixed>|null
     */
    private static function currentAssignment(int $coachId, int $clientId): ?array
    {
        return Database::fetch(
            "SELECT a.*, p.name AS program_name, p.weeks, p.open_ended,
                    (SELECT w.routine_id FROM coach_program_weeks w
                      WHERE w.program_id = p.id AND w.week_number = 1) AS routine_id,
                    (SELECT COUNT(*) FROM program_assignments a2 WHERE a2.program_id = p.id) AS shared_with
             FROM program_assignments a
             INNER JOIN coach_programs p ON p.id = a.program_id
             WHERE p.coach_id = ? AND a.client_id = ? AND a.status = 'active'
             ORDER BY a.id DESC LIMIT 1",
            [$coachId, $clientId]
        );
    }

    /** ¿Ha mandado un check-in después del último mensaje del entrenador? */
    private static function hasUnansweredCheckin(int $coachId, int $clientId): bool
    {
        return Database::value(
            "SELECT c.id FROM checkins c
             INNER JOIN program_assignments a ON a.id = c.assignment_id
             INNER JOIN coach_programs p ON p.id = a.program_id
             WHERE p.coach_id = ? AND a.client_id = ?
               AND c.submitted_at > COALESCE((
                   SELECT MAX(m.created_at) FROM coach_messages m
                   WHERE m.coach_id = ? AND m.client_id = ? AND m.sender_id = ?
               ), '1970-01-01')
             LIMIT 1",
            [$coachId, $clientId, $coachId, $clientId, $coachId]
        ) !== null;
    }

    /** Solo se vuelve a pantallas del propio entrenador. */
    private static function returnPath(string $path): string
    {
        return in_array($path, ['/entrenador', '/entrenador/invitar', '/entrenador/invitar?alta=1'], true)
            ? $path
            : '/entrenador/invitar';
    }

    /**
     * El correo de invitación. En local (driver «log») no sale nada: se
     * apunta en el registro y ya.
     *
     * @param array<string, mixed> $profile
     */
    private static function sendInviteEmail(string $email, array $profile): bool
    {
        $name = (string) $profile['display_name'];
        $link = CoachProfile::link($profile);

        $body = '<p>Hola,</p>'
            . '<p><strong>' . e($name) . '</strong> quiere ser tu entrenador en Fuerzalia. '
            . 'Verá cómo vas y te mandará tu programa, y tú eliges qué datos le enseñas.</p>'
            . '<p style="margin:24px 0;"><a href="' . e($link) . '" '
            . 'style="background:#0369A1;color:#fff;padding:12px 22px;border-radius:8px;'
            . 'text-decoration:none;display:inline-block;">Ver la invitación</a></p>'
            . '<p style="font-size:13px;color:#52606d;">Si aún no tienes cuenta, podrás crearla gratis desde el enlace. '
            . 'También puedes escribir su código en Fuerzalia: <strong>' . e((string) $profile['code']) . '</strong>.</p>'
            . '<p style="font-size:12px;color:#7b8794;word-break:break-all;">Si el botón no funciona, copia esta dirección en tu navegador:<br>' . e($link) . '</p>';

        try {
            return MailService::send(
                $email,
                $name . ' quiere ser tu entrenador',
                MailService::layout('Invitación de ' . $name, $body)
            );
        } catch (Throwable $e) {
            Logger::warning('No se pudo enviar la invitación de entrenador', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Guarda la foto del perfil de entrenador. Devuelve el motivo del
     * fallo o null si ha ido bien.
     *
     * @param array<string, mixed> $file
     */
    private static function storeCoachPhoto(array $file, int $userId, string $previous): ?string
    {
        if ((int) $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return 'No se pudo subir la foto. Prueba con otra más pequeña.';
        }

        if ((int) $file['size'] > 8 * 1024 * 1024) {
            return 'La foto pesa demasiado (8 MB como mucho).';
        }

        $bytes = (string) file_get_contents((string) $file['tmp_name']);
        $info  = @getimagesizefromstring($bytes);

        if ($info === false || !in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return 'Eso no parece una foto. Usa una JPG, PNG o WebP.';
        }

        $stored = ProgressPhotoService::store($bytes, $userId);

        if (!$stored['ok']) {
            return (string) $stored['error'];
        }

        if ($previous !== '') {
            ProgressPhotoService::remove($previous, $userId);
        }

        CoachProfile::setPhoto($userId, (string) $stored['path']);

        return null;
    }
}

<?php
/**
 * Fuerzalia - Perfil del usuario, objetivos y macros.
 */

declare(strict_types=1);

final class ProfileController extends Controller
{
    protected string $activeNav = 'profile';

    /** GET /perfil */
    public function show(): void
    {
        $user    = $this->requireAuth();
        $userId  = (int) $user['id'];
        $profile = UserProfile::forUser($userId);
        $weight  = BodyWeight::latest($userId);

        $age    = NutritionCalculator::age($profile['birth_date'] ?? null);
        $height = (int) ($profile['height_cm'] ?? 0);
        $kg     = $weight === null ? null : (float) $weight['weight_kg'];

        $bmi = ($kg !== null && $height > 0) ? NutritionCalculator::bmi($kg, $height) : null;

        $this->pageTitle = 'Mi perfil';
        $this->render('profile/edit', [
            'profile'         => $profile,
            'latestWeight'    => $weight,
            'age'             => $age,
            'bmi'             => $bmi,
            'bmiLabel'        => NutritionCalculator::bmiLabel($bmi),
            // Tu gasto real: la tarjeta de recalibración del objetivo.
            'energy'          => EnergyBalanceService::estimate($userId),
            'usesRealTdee'    => UserProfile::usesRealTdee($profile),

            'aiSettings'      => UserAiSettings::forUser($userId),
            'aiConnection'    => AIService::connectionFor($userId),
            'aiHasSharedKey'  => trim((string) config('ai.api_key', '')) !== '',
            'aiQuotas'        => [
                'chat'  => (int) config('ai.daily_chat_limit', 20),
                'plan'  => (int) config('ai.daily_plan_limit', 3),
                'alt'   => (int) config('ai.daily_alt_limit', 10),
                'photo' => (int) config('ai.daily_photo_limit', 10),
            ],

            // Avisos en el móvil (Web Push)
            'pushPrefs'       => PushPref::forUser($userId),
            'pushDevices'     => PushSubscription::countFor($userId),
            'pushReady'       => PushService::isConfigured(),
            'pushProblem'     => PushService::unavailableReason(),

            // Agua y ayuno intermitente
            'waterGoalMl'     => (int) ($user['water_goal_ml'] ?? 2000),
            'fastingProtocol' => (string) ($user['fasting_protocol'] ?? 'none'),
            'fastingCustomHours' => $user['fasting_custom_hours'] ?? null,
            'fastingOpen'     => FastingWindow::openFor($userId),
            // Modo entrenador y privacidad (quién ve tus datos)
            'isCoach'         => in_array((string) ($user['role'] ?? 'user'), ['coach', 'admin'], true),
            'isAdmin'         => (string) ($user['role'] ?? 'user') === 'admin',
            'coachClients'    => CoachClient::countFor($userId),
            'myCoaches'       => CoachClient::coachesOf($userId),

            // --- comer-mejor: objetivo semanal / día flexible ---
            'weeklyBudget'    => (int) ($profile['weekly_budget'] ?? 0) === 1,
            'weeklySummary'   => WeeklyBudgetService::forUser($userId),

            // experiencia: apariencia (acento, tamaño de letra, contraste)
            'appearance'      => AppearanceService::forProfile($profile),
            // Seguridad: tus últimos eventos (sección "infraestructura").
            'securityEvents'  => Audit::recentForUser($userId, 20),
        ]);
    }

    // =================================================================
    // Avisos en el móvil
    // =================================================================

    /**
     * POST /perfil/avisos
     *
     * Solo las preferencias: qué avisos quiere y a qué hora. El alta y la
     * baja de cada dispositivo las lleva PushController, porque quien crea
     * la suscripción es el navegador, no el servidor.
     */
    public function updatePushPrefs(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v    = new Validator($_POST);
        $hora = $v->int('push_hour');

        if ($hora === null || $hora < PushPref::MIN_HOUR || $hora > PushPref::MAX_HOUR) {
            $this->backWithErrors(
                ['push_hour' => sprintf(
                    'Elige una hora entre las %s y las %s.',
                    PushPref::hourLabel(PushPref::MIN_HOUR),
                    PushPref::hourLabel(PushPref::MAX_HOUR)
                )],
                '/perfil#avisos'
            );
        }

        $horaAgua = $v->int('water_reminder_hour') ?? PushPref::clampHour(17);

        if ($horaAgua < PushPref::MIN_HOUR || $horaAgua > PushPref::MAX_HOUR) {
            $this->backWithErrors(
                ['water_reminder_hour' => sprintf(
                    'Elige una hora entre las %s y las %s.',
                    PushPref::hourLabel(PushPref::MIN_HOUR),
                    PushPref::hourLabel(PushPref::MAX_HOUR)
                )],
                '/perfil#avisos'
            );
        }

        PushPref::saveFor($userId, [
            'push_workout'        => $v->bool('push_workout') ? 1 : 0,
            'push_meals'          => $v->bool('push_meals') ? 1 : 0,
            'push_hour'           => PushPref::clampHour($hora),
            'water_reminder'      => $v->bool('water_reminder') ? 1 : 0,
            'water_reminder_hour' => PushPref::clampHour($horaAgua),
            'fasting_reminder'    => $v->bool('fasting_reminder') ? 1 : 0,
        ]);

        flash('success', 'Preferencias de avisos guardadas.');
        redirect('/perfil#avisos');
    }

    // =================================================================
    // Tu gasto real: recalibrar el objetivo calórico
    // =================================================================

    /**
     * POST /perfil/gasto-real
     *
     * Pasa a calcular los objetivos desde el gasto MEDIDO con las comidas
     * y el peso de las últimas cuatro semanas, en vez de desde la fórmula
     * teórica. La cifra se vuelve a estimar aquí y no se toma del
     * formulario: así nadie puede fijarse el gasto que le apetezca
     * mandando un POST a mano.
     */
    public function applyRealTdee(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $estimate = EnergyBalanceService::estimate($userId);

        if (!$estimate['ok']) {
            flash('warning', (string) ($estimate['reason'] ?? 'Todavía no hay datos suficientes para medir tu gasto real.'));
            redirect('/perfil#gasto-real');
        }

        $updated = EnergyBalanceService::applyTo($userId, (int) $estimate['real_tdee']);

        if ($updated === null) {
            flash('error', 'Faltan datos de tu perfil (altura, fecha de nacimiento o peso) para recalcular los objetivos.');
            redirect('/perfil#gasto-real');
        }

        Logger::info('Objetivo ajustado al gasto real', [
            'user_id'   => $userId,
            'real_tdee' => $estimate['real_tdee'],
        ]);

        flash('success', sprintf(
            'Hecho: tu objetivo pasa a %s kcal al día, calculado desde tu gasto real de %s kcal.',
            format_number((float) $updated['target_kcal'], 0),
            format_number((float) $estimate['real_tdee'], 0)
        ));
        redirect('/perfil#gasto-real');
    }

    /** POST /perfil/gasto-real/quitar — volver a la cifra teórica */
    public function revertRealTdee(): void
    {
        $user = $this->requireAuth();

        EnergyBalanceService::revert((int) $user['id']);

        flash('success', 'Vuelves a la cifra teórica de la fórmula.');
        redirect('/perfil#gasto-real');
    }

    // =================================================================
    // Perfil público opcional (retos-y-perfil-publico)
    // =================================================================

    /** Rutas de la aplicación con las que el slug no puede confundirse. */
    private const RESERVED_SLUGS = [
        'login', 'registro', 'recuperar', 'restablecer', 'logout', 'offline',
        'perfil', 'bienvenida', 'amigos', 'rutinas-compartidas', 'gym', 'logros',
        'compartir', 'api', 'ia', 'nutricion', 'retos', 'u', 'email',
        'css', 'js', 'assets', 'uploads', 'fonts', 'img', 'manifest', 'cron',
        'admin', 'ayuda', 'tarjeta',
    ];

    /** POST /perfil/privacidad */
    public function updatePrivacy(): void
    {
        $user   = $this->requireRealAccount();
        $userId = (int) $user['id'];

        $enabled = (new Validator($_POST))->bool('public_enabled');
        $v       = new Validator($_POST);

        if ($enabled) {
            $v->required('public_slug', 'Elige un nombre para tu enlace.');
            $v->check(
                'public_slug',
                preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $v->string('public_slug')) === 1
                    && mb_strlen($v->string('public_slug')) >= 3
                    && mb_strlen($v->string('public_slug')) <= 30,
                'De 3 a 30 caracteres: minúsculas, números y guiones, sin empezar ni terminar en guion.'
            );

            if ($v->passes()) {
                $slug = $v->string('public_slug');

                if (in_array($slug, self::RESERVED_SLUGS, true)) {
                    $v->check('public_slug', false, 'Ese nombre no está disponible.');
                } elseif (User::publicSlugTaken($slug, $userId)) {
                    $v->check('public_slug', false, 'Ese nombre ya lo tiene otra persona. Prueba con otro.');
                }
            }
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/perfil#privacidad');
        }

        User::savePrivacy($userId, [
            'public_enabled'      => $enabled ? 1 : 0,
            'public_slug'         => $enabled ? $v->string('public_slug') : ($user['public_slug'] ?: null),
            'public_show_prs'     => $v->bool('public_show_prs') ? 1 : 0,
            'public_show_routine' => $v->bool('public_show_routine') ? 1 : 0,
            'public_show_streak'  => $v->bool('public_show_streak') ? 1 : 0,
            'public_indexable'    => $v->bool('public_indexable') ? 1 : 0,
        ]);

        flash('success', $enabled
            ? 'Perfil público activado. Ya puedes compartir tu enlace.'
            : 'Perfil público desactivado. Tu página deja de verse.');
        redirect('/perfil#privacidad');
    }

    // =================================================================
    // Ayuno intermitente: protocolo elegido
    // =================================================================

    /** POST /perfil/ayuno */
    public function updateFasting(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v        = new Validator($_POST);
        $protocol = (string) $v->value('fasting_protocol', 'none');

        if (!isset(FastingWindow::PROTOCOLS[$protocol])) {
            $this->backWithErrors(['fasting_protocol' => 'Elige un protocolo válido.'], '/perfil#ayuno');
        }

        $customHours = null;

        if ($protocol === 'custom') {
            $customHours = $v->int('fasting_custom_hours');

            if ($customHours === null || $customHours < FastingWindow::MIN_CUSTOM_HOURS || $customHours > FastingWindow::MAX_CUSTOM_HOURS) {
                $this->backWithErrors(
                    ['fasting_custom_hours' => sprintf(
                        'Indica un número de horas entre %d y %d.',
                        FastingWindow::MIN_CUSTOM_HOURS,
                        FastingWindow::MAX_CUSTOM_HOURS
                    )],
                    '/perfil#ayuno'
                );
            }
        }

        User::updateFastingProtocol($userId, $protocol, $customHours);

        flash('success', $protocol === 'none'
            ? 'Ayuno intermitente desactivado.'
            : 'Protocolo de ayuno guardado: ' . FastingWindow::PROTOCOL_LABELS[$protocol] . '.');
        redirect('/perfil#ayuno');
    }

    // =================================================================
    // Asistente de IA: proveedor, modelo y clave propia
    // =================================================================

    /** POST /perfil/ia */
    public function updateAi(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v        = new Validator($_POST);
        $provider = (string) $v->value('provider', 'anthropic');

        // Desde «Tu asistente» (/ia) se activa ahí mismo: los errores y el
        // resultado vuelven a esa pantalla y la clave se prueba al momento.
        $desdeIa = $v->string('volver') === 'ia';
        $vuelta  = $desdeIa ? '/ia' : '/perfil#ia';

        if (!isset(UserAiSettings::PROVIDERS[$provider])) {
            $this->backWithErrors(['provider' => 'Elige un proveedor válido.'], $vuelta);
        }

        // Cada proveedor tiene su propio desplegable; se lee el del elegido.
        $model = $v->string('model_' . $provider);

        if ($model === '__custom') {
            $model = $v->string('custom_model');
        }

        $model = mb_substr(trim($model), 0, 80);

        if ($model !== '' && preg_match('#^[A-Za-z0-9._:/-]+$#', $model) !== 1) {
            $this->backWithErrors(
                ['custom_model' => 'El identificador del modelo solo puede llevar letras, números, puntos, guiones, dos puntos y barras.'],
                '/perfil#ia'
            );
        }

        $apiKey   = trim($v->string('api_key'));
        $existing = UserAiSettings::forUser($userId);

        if ($apiKey !== '') {
            if (mb_strlen($apiKey) < 20 || mb_strlen($apiKey) > 512 || preg_match('/\s/', $apiKey) === 1) {
                $this->backWithErrors(['api_key' => 'Esa clave no tiene pinta de ser válida: revisa que la hayas copiado entera.'], $vuelta);
            }
        } elseif (!UserAiSettings::hasKey($existing)) {
            $this->backWithErrors(['api_key' => 'Pega tu clave de API para activar el asistente.'], $vuelta);
        }

        UserAiSettings::save($userId, $provider, $model, $apiKey !== '' ? $apiKey : null);

        Logger::info('Configuración de IA guardada', ['user_id' => $userId, 'provider' => $provider, 'key_changed' => $apiKey !== '']);

        if ($apiKey !== '') {
            Audit::log($userId, $userId, 'ai_key_created', 'user_ai_settings', $userId, ['provider' => $provider]);
        }

        if ($desdeIa) {
            $connection = AIService::connectionFor($userId);
            $result     = $connection !== null ? AIService::testConnection($connection) : ['ok' => false, 'error' => 'No se ha podido leer la clave.'];

            if ($result['ok']) {
                UserAiSettings::markVerified($userId);
                flash('success', 'Asistente activado. Ya puedes preguntarle lo que quieras.');
            } else {
                flash('error', 'Clave guardada, pero la prueba ha fallado: ' . $result['error'] . ' Revísala en tu perfil.');
            }
            redirect('/ia');
        }

        flash('success', $apiKey !== ''
            ? 'Clave guardada. Pulsa «Probar la conexión» para comprobar que funciona.'
            : 'Proveedor y modelo actualizados.');
        redirect($vuelta);
    }

    /** POST /perfil/ia/probar — una petición mínima para validar clave y modelo */
    public function testAi(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $connection = AIService::connectionFor($userId);

        if ($connection === null) {
            flash('error', 'No hay ninguna clave que probar.');
            redirect('/perfil#ia');
        }

        $result = AIService::testConnection($connection);

        if (!$result['ok']) {
            flash('error', 'La prueba ha fallado: ' . $result['error']);
            redirect('/perfil#ia');
        }

        if ($connection['source'] === 'user') {
            UserAiSettings::markVerified($userId);
        }

        flash('success', sprintf(
            'Conexión correcta con %s (modelo %s).',
            UserAiSettings::providerLabel($connection['provider']),
            (string) ($result['model'] ?? $connection['model'])
        ));
        redirect('/perfil#ia');
    }

    /** POST /perfil/ia/quitar */
    public function removeAiKey(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        UserAiSettings::removeKey($userId);
        Logger::info('Clave de IA eliminada', ['user_id' => $userId]);
        Audit::log($userId, $userId, 'ai_key_revoked', 'user_ai_settings', $userId);

        flash('success', 'Clave eliminada. El asistente queda desactivado para tu cuenta hasta que guardes otra.');
        redirect('/perfil#ia');
    }

    /** POST /perfil */
    public function update(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);
        $v->required('name', 'Dinos cómo te llamas.')->maxLength('name', 100);
        // Sexo, fecha de nacimiento, altura, peso y actividad: reglas
        // compartidas con el primer paso de la bienvenida (UserProfile::validateBody).
        $birthDate = UserProfile::validateBody($v);
        $v->in('goal', UserProfile::GOALS, 'Selecciona un objetivo válido.');
        $v->maxLength('likes', 1000)->maxLength('dislikes', 1000);
        $v->maxLength('allergies', 1000)->maxLength('intolerances', 1000);

        $waterGoal = $v->int('water_goal_ml') ?? 2000;
        $v->check('water_goal_ml', $waterGoal >= 500 && $waterGoal <= 8000, 'El objetivo de agua debe estar entre 500 y 8000 ml.');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/perfil');
        }

        $weightKg = (float) $v->float('weight_kg');

        // Validator::in() no rechaza los valores vacíos, así que un POST
        // manual con "sex=" pasaría el filtro y MySQL rechazaría el ENUM.
        // Aquí forzamos que sea uno de los valores permitidos.
        $sex      = UserProfile::enumOr($v->string('sex'), UserProfile::SEXES, 'm');
        $activity = UserProfile::enumOr($v->string('activity_level'), UserProfile::ACTIVITY, 'moderate');
        $goal     = UserProfile::enumOr($v->string('goal'), UserProfile::GOALS, 'maintain');

        Database::transaction(static function () use ($userId, $v, $birthDate, $weightKg, $sex, $activity, $goal, $waterGoal): void {
            User::updateName($userId, $v->string('name'));
            User::updateWaterGoal($userId, $waterGoal);

            UserProfile::saveFor($userId, [
                'sex'            => $sex,
                'birth_date'     => $birthDate,
                'height_cm'      => (int) $v->float('height_cm'),
                'activity_level' => $activity,
                'goal'           => $goal,
                'likes'          => $v->string('likes') ?: null,
                'dislikes'       => $v->string('dislikes') ?: null,
                'allergies'      => $v->string('allergies') ?: null,
                'intolerances'   => $v->string('intolerances') ?: null,
            ]);

            // El peso de hoy alimenta el histórico y los cálculos.
            BodyWeight::record($userId, today(), $weightKg);
        });

        // Recalcula TMB, TDEE, calorías y macros con los datos nuevos.
        UserProfile::recalculate($userId);

        flash('success', 'Perfil guardado y objetivos recalculados.');
        redirect('/perfil');
    }

    /** POST /perfil/macros — ajuste manual del reparto de macros */
    public function updateMacros(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $manual = (new Validator($_POST))->bool('macros_manual');

        // Si el usuario desactiva el modo manual, volvemos al cálculo automático.
        if (!$manual) {
            UserProfile::saveFor($userId, ['macros_manual' => 0]);
            UserProfile::recalculate($userId);

            flash('success', 'Macros recalculados automáticamente.');
            redirect('/perfil');
        }

        $v = new Validator($_POST);
        $v->required('target_kcal')->numericBetween('target_kcal', 800, 8000);
        $v->required('target_protein_g')->numericBetween('target_protein_g', 0, 500);
        $v->required('target_carbs_g')->numericBetween('target_carbs_g', 0, 1000);
        $v->required('target_fat_g')->numericBetween('target_fat_g', 0, 400);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/perfil');
        }

        $protein = (int) $v->float('target_protein_g');
        $carbs   = (int) $v->float('target_carbs_g');
        $fat     = (int) $v->float('target_fat_g');
        $kcal    = (int) $v->float('target_kcal');

        UserProfile::saveFor($userId, [
            'macros_manual'    => 1,
            'target_kcal'      => $kcal,
            'target_protein_g' => $protein,
            'target_carbs_g'   => $carbs,
            'target_fat_g'     => $fat,
        ]);

        // Aviso (no bloqueante) si los macros no suman las calorías indicadas.
        $sum        = NutritionCalculator::kcalFromMacros($protein, $carbs, $fat);
        $difference = abs($sum - $kcal);

        if ($difference > 50) {
            flash(
                'warning',
                sprintf(
                    'Guardado, pero ojo: tus macros suman %d kcal y has fijado el objetivo en %d kcal (%d de diferencia).',
                    $sum,
                    $kcal,
                    $difference
                )
            );
        } else {
            flash('success', 'Macros personalizados guardados.');
        }

        redirect('/perfil');
    }

    /** POST /perfil/avisos — preferencia del resumen semanal por correo */
    public function updateNotifications(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $weeklyEmail = (new Validator($_POST))->bool('weekly_email');

        UserProfile::saveFor($userId, ['weekly_email' => $weeklyEmail ? 1 : 0]);

        flash('success', $weeklyEmail
            ? 'Recibirás el resumen semanal por correo.'
            : 'No recibirás más el resumen semanal por correo.');
        redirect('/perfil#avisos');
    }

    /**
     * POST /perfil/entrenador — el interruptor «Soy entrenador».
     *
     * Es una declaración del propio usuario, no un permiso que conceda
     * nadie: solo abre el apartado Clientes, donde tendrá que invitar a
     * gente que además tendrá que aceptar. Desactivarlo esconde el
     * apartado pero NO corta las relaciones que ya estén activas: eso lo
     * decide cada cliente desde su Perfil > Privacidad.
     */
    public function updateCoachMode(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        if ((string) ($user['role'] ?? 'user') === 'admin') {
            flash('info', 'Como administrador ya tienes acceso al apartado Clientes.');
            redirect('/perfil#entrenador');
        }

        $quiere = (new Validator($_POST))->bool('is_coach');

        User::setCoachMode($userId, $quiere);

        flash('success', $quiere
            ? 'Listo. Tienes el apartado Clientes en el menú: invita a tu primera persona por su email.'
            : 'Ya no aparece el apartado Clientes. Si tenías clientes, siguen siéndolo hasta que ellos lo corten.');
        redirect('/perfil#entrenador');
    }

    /** Valores de user_profiles.usage_mode («¿Para qué usas Fuerzalia?»). */
    public const USAGE_MODES = [
        'self'  => 'Entrenar yo',
        'coach' => 'Llevar clientes',
        'both'  => 'Las dos cosas',
    ];

    /** ¿Existe ya la columna user_profiles.usage_mode? (la crea su migración) */
    public static function hasUsageMode(): bool
    {
        static $hay = null;

        if ($hay === null) {
            try {
                $hay = Database::fetch("SHOW COLUMNS FROM user_profiles LIKE 'usage_mode'") !== null;
            } catch (Throwable) {
                $hay = false;
            }
        }

        return $hay;
    }

    /** POST /perfil/uso — para qué usa la app: entrenar, llevar clientes o las dos */
    public function updateUsageMode(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        if (!self::hasUsageMode()) {
            flash('error', 'Esta opción aún no está disponible en este servidor.');
            redirect('/perfil');
        }

        $mode = (string) (new Validator($_POST))->string('usage_mode');

        if (!isset(self::USAGE_MODES[$mode])) {
            $this->backWithErrors(['usage_mode' => 'Elige una de las tres opciones.'], '/perfil#uso');
        }

        UserProfile::saveFor($userId, ['usage_mode' => $mode]);

        flash('success', 'Guardado: usas Fuerzalia para ' . mb_strtolower(self::USAGE_MODES[$mode]) . '.');
        redirect('/perfil#uso');
    }

    /** POST /perfil/password — cambio de contraseña desde dentro */
    public function updatePassword(): void
    {
        $user = $this->requireRealAccount();

        // Cuenta creada con Google: no hay contraseña actual que pedir, se crea.
        $hasPassword = (int) ($user['has_password'] ?? 1) === 1;

        $v = new Validator($_POST);
        if ($hasPassword) {
            $v->required('current_password', 'Escribe tu contraseña actual.');
        }
        $v->required('password', 'Escribe la contraseña nueva.')->password('password');
        $v->matches('password_confirm', 'password', 'Las dos contraseñas no coinciden.');

        if ($hasPassword && $v->passes() && !password_verify((string) $v->value('current_password'), (string) $user['password_hash'])) {
            $v->check('current_password', false, 'La contraseña actual no es correcta.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/perfil');
        }

        User::updatePassword((int) $user['id'], (string) $v->value('password'));

        // El cambio cierra las demás sesiones; esta se queda al día
        // para no echar también al usuario que acaba de cambiarla.
        Session::regenerate();
        Auth::refreshPasswordStamp((int) $user['id']);

        Logger::info('Contraseña cambiada desde el perfil', ['user_id' => $user['id']]);
        Audit::log((int) $user['id'], (int) $user['id'], 'password_changed', 'user', (int) $user['id']);

        flash('success', $hasPassword
            ? 'Contraseña actualizada. Si habías iniciado sesión en otro dispositivo, se habrá cerrado.'
            : 'Contraseña creada. Ya puedes entrar también con tu email y esta contraseña.');
        redirect('/perfil');
    }

    // =================================================================
    // Exportar todos tus datos
    // =================================================================

    /**
     * GET /perfil/exportar
     *
     * Sin parámetros y con ZipArchive disponible: descarga el ZIP completo.
     * Con ?tabla=... (el enlace de la página de emergencia sin ZipArchive,
     * o un acceso directo): descarga solo ese CSV.
     * Sin ZipArchive y sin ?tabla=: la página con un enlace por tabla.
     */
    public function export(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $table = (string) input('tabla', '');

        if ($table !== '') {
            $csv = DataExportService::csv($userId, $table);

            if ($csv === null) {
                flash('error', 'Esa tabla no existe.');
                redirect('/perfil/exportar');
            }

            Logger::info('Exportación de un CSV', ['user_id' => $userId, 'tabla' => $table]);

            $this->sendCsv(DataExportService::TABLES[$table]['file'], $csv);
        }

        if (!DataExportService::canZip()) {
            $this->pageTitle = 'Exportar tus datos';
            $this->render('profile/export', ['tables' => DataExportService::TABLES]);

            return;
        }

        // El ZIP completo (con las fotos de progreso) puede tardar unos
        // segundos de más: en vez de hacer esperar la petición web, se
        // genera en segundo plano (cola de trabajos) y se avisa por
        // correo -y por aviso en el móvil, si los tiene activados- con un
        // enlace de descarga temporal. Ver database/cron/trabajos.php.
        JobQueue::push('data_export_zip', ['user_id' => $userId]);
        Audit::log($userId, $userId, 'data_exported', 'user', $userId);
        Logger::info('Exportación completa de datos encolada', ['user_id' => $userId]);

        flash(
            'success',
            'Estamos preparando tu exportación completa. En cuanto esté lista (suele tardar solo unos minutos) '
            . 'te avisamos por correo, y por aviso en el móvil si los tienes activados, con un enlace de descarga '
            . 'válido durante 48 horas.'
        );
        redirect('/perfil#exportar');
    }

    /**
     * GET /perfil/exportar/descargar?token=...
     *
     * El enlace temporal que llega por correo (o por aviso push) cuando
     * termina una exportación completa encolada desde export(). Caduca a
     * las 48 horas y solo sirve para el usuario que la pidió.
     */
    public function downloadExport(): void
    {
        $user  = $this->requireAuth();
        $token = (string) input('token', '');

        $resolved = DataExportService::resolveQueuedToken($token);

        if ($resolved === null || $resolved['user_id'] !== (int) $user['id']) {
            flash('error', 'Ese enlace de descarga no es válido o ha caducado. Pide una nueva exportación.');
            redirect('/perfil#exportar');
        }

        if (!headers_sent()) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . DataExportService::fileName('zip') . '"');
            header('Content-Length: ' . (string) filesize($resolved['path']));
            header('X-Content-Type-Options: nosniff');
        }

        readfile($resolved['path']);
        exit;
    }

    /** Envía un CSV como descarga y termina la petición. */
    private function sendCsv(string $filename, string $csv): never
    {
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . (string) strlen($csv));
            header('X-Content-Type-Options: nosniff');
        }

        echo $csv;
        exit;
    }

    // =================================================================
    // Foto de perfil (perfil-f)
    // =================================================================

    /** POST /perfil/foto — subir o cambiar la foto */
    public function uploadAvatar(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $file   = $_FILES['avatar'] ?? null;

        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('error', 'Elige una foto primero.');
            redirect('/perfil');
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            flash('error', in_array((int) $file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'La foto pesa demasiado. Elige una más ligera.'
                : 'No se pudo subir la foto. Inténtalo de nuevo.');
            redirect('/perfil');
        }

        if (!is_uploaded_file((string) $file['tmp_name']) || (int) $file['size'] > AvatarService::MAX_BYTES) {
            flash('error', (int) $file['size'] > AvatarService::MAX_BYTES
                ? 'La foto pesa más de 5 MB. Elige una más ligera.'
                : 'La subida no es válida.');
            redirect('/perfil');
        }

        $error = AvatarService::replace((string) file_get_contents((string) $file['tmp_name']), $userId);

        if ($error !== null) {
            flash('error', $error);
            redirect('/perfil');
        }

        flash('success', 'Foto de perfil guardada.');
        redirect('/perfil');
    }

    /** POST /perfil/foto/quitar — volver a la inicial */
    public function removeAvatar(): void
    {
        $user = $this->requireAuth();

        AvatarService::remove((int) $user['id']);

        flash('success', 'Foto quitada. Se verá tu inicial.');
        redirect('/perfil');
    }

    /**
     * GET /perfil/foto/{id}
     *
     * La única puerta a la foto de perfil: la carpeta del disco niega el
     * acceso directo. La ves tú, tus amigos, tu entrenador o tus clientes,
     * y cualquiera si tienes el perfil público activado.
     */
    public function showAvatar(string $id): void
    {
        $ownerId = ctype_digit($id) ? (int) $id : 0;
        $viewer  = Auth::id();
        $path    = $ownerId > 0 && User::canSeeAvatar($viewer, $ownerId)
            ? AvatarService::absolutePath($ownerId)
            : null;

        if ($path === null) {
            http_response_code(404);
            $this->render('errors/404', [], false);

            return;
        }

        $info = @getimagesize($path);
        $mime = is_array($info) && in_array($info['mime'] ?? '', AvatarService::TYPES, true)
            ? (string) $info['mime']
            : 'image/jpeg';

        if (!headers_sent()) {
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . (string) filesize($path));
            header('X-Content-Type-Options: nosniff');
            // Privada: la URL lleva ?v= con la versión, así que puede
            // guardarse un día en el navegador sin pasar por proxies.
            header('Cache-Control: private, max-age=86400');
        }

        readfile($path);
        exit;
    }

    // =================================================================
    // Borrar la cuenta (RGPD)
    // =================================================================

    /** POST /perfil/borrar */
    public function destroyAccount(): void
    {
        $user   = $this->requireRealAccount();
        $userId = (int) $user['id'];

        $hasPassword = (int) ($user['has_password'] ?? 1) === 1;

        $v = new Validator($_POST);
        if ($hasPassword) {
            $v->required('current_password', 'Escribe tu contraseña actual para confirmar.');
        }
        // Se confirma escribiendo BORRAR (o, como antes, con la casilla «confirm»).
        $palabra = mb_strtoupper(trim($v->string('confirm_word')));
        $v->check('confirm', $v->bool('confirm') || $palabra === 'BORRAR', 'Escribe BORRAR para confirmar que quieres borrar tu cuenta.');

        if ($hasPassword && $v->passes() && !password_verify((string) $v->value('current_password'), (string) $user['password_hash'])) {
            $v->check('current_password', false, 'La contraseña actual no es correcta.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/perfil');
        }

        // Archivos del disco, auditoría y la fila de users (que arrastra
        // el resto por ON DELETE CASCADE): todo en AccountDeletionService,
        // que también usa la limpieza de cuentas de invitado.
        AccountDeletionService::delete($userId, 'account_deleted', $userId);

        Logger::info('Cuenta borrada por el propio usuario', ['user_id' => $userId]);

        // No usamos Auth::logout() / Session::destroy(): destruyen la sesión
        // (y su cookie) antes de que termine la petición, y con ella se
        // perdería el flash de despedida que queremos enseñar en /login.
        // Olvidar las claves de autenticación y regenerar el ID de sesión
        // deja al usuario igual de desconectado sin perder ese mensaje.
        Session::forget('user_id');
        Session::forget('pwd_stamp');
        Csrf::reset();
        Session::regenerate();

        flash('success', 'Tu cuenta y todos tus datos se han borrado.');
        redirect('/login');
    }

    // =================================================================
    // comer-mejor: objetivo semanal (día flexible)
    // =================================================================

    /**
     * POST /perfil/objetivo-semanal
     *
     * Cambia entre el objetivo diario fijo de toda la vida y un
     * presupuesto semanal (objetivo × 7) que se reparte solo entre los
     * días que quedan, con un tope de ±25 % para que ningún día salga
     * disparatado.
     */
    public function updateWeeklyBudget(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v      = new Validator($_POST);
        $weekly = $v->bool('weekly_budget');

        UserProfile::saveFor($userId, ['weekly_budget' => $weekly ? 1 : 0]);

        flash('success', $weekly
            ? 'Listo: a partir de ahora repartes las calorías por semana.'
            : 'Vuelves al objetivo diario fijo.');

        redirect('/perfil#objetivo-semanal');
    }

    // =================================================================
    // cardio-y-salud: apartado «Salud» del perfil
    // =================================================================

    /**
     * POST /perfil/salud
     *
     * De momento solo el interruptor del seguimiento del ciclo
     * menstrual, que viene APAGADO: es información sensible y solo se
     * guarda si la persona lo pide. Apagarlo no borra lo anotado; para
     * eso están los botones de borrar de /salud/ciclo.
     */
    public function updateHealth(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $enabled = (new Validator($_POST))->bool('cycle_enabled');

        Database::update('users', ['cycle_enabled' => $enabled ? 1 : 0], ['id' => $userId]);

        flash('success', $enabled
            ? 'Seguimiento del ciclo activado. Lo verás en el inicio y en el entreno.'
            : 'Seguimiento del ciclo desactivado. Lo que anotaste sigue guardado.');
        redirect('/perfil#salud');
    }

    // =================================================================
    // experiencia: apariencia (acento, tamaño de letra y contraste)
    // =================================================================

    /**
     * POST /perfil/apariencia
     *
     * Los tres ajustes se guardan juntos en user_profiles.appearance. El
     * layout los aplica como atributos de <html> en la siguiente página,
     * así que el cambio se ve sin parpadeos ni recargas raras.
     */
    public function updateAppearance(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);

        $settings = AppearanceService::saveFor(
            $userId,
            $v->string('accent'),
            $v->string('font_size'),
            $v->bool('contrast')
        );

        flash('success', 'Apariencia guardada: acento ' . mb_strtolower(
            AppearanceService::ACCENTS[$settings['accent']]['label']
        ) . '.');

        redirect('/perfil#apariencia');
    }
}

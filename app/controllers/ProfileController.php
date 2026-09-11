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

        PushPref::saveFor($userId, [
            'push_workout' => $v->bool('push_workout') ? 1 : 0,
            'push_meals'   => $v->bool('push_meals') ? 1 : 0,
            'push_hour'    => PushPref::clampHour($hora),
        ]);

        flash('success', 'Preferencias de avisos guardadas.');
        redirect('/perfil#avisos');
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

        if (!isset(UserAiSettings::PROVIDERS[$provider])) {
            $this->backWithErrors(['provider' => 'Elige un proveedor válido.'], '/perfil#ia');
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
                $this->backWithErrors(['api_key' => 'Esa clave no tiene pinta de ser válida: revisa que la hayas copiado entera.'], '/perfil#ia');
            }
        } elseif (!UserAiSettings::hasKey($existing)) {
            $this->backWithErrors(['api_key' => 'Pega tu clave de API para activar el asistente.'], '/perfil#ia');
        }

        UserAiSettings::save($userId, $provider, $model, $apiKey !== '' ? $apiKey : null);

        Logger::info('Configuración de IA guardada', ['user_id' => $userId, 'provider' => $provider, 'key_changed' => $apiKey !== '']);

        flash('success', $apiKey !== ''
            ? 'Clave guardada. Pulsa «Probar la conexión» para comprobar que funciona.'
            : 'Proveedor y modelo actualizados.');
        redirect('/perfil#ia');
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
        $v->in('sex', UserProfile::SEXES, 'Selecciona una opción válida.');
        $v->required('birth_date', 'La fecha de nacimiento es necesaria para calcular tu metabolismo.')
          ->validDate('birth_date');
        $v->required('height_cm')->numericBetween('height_cm', 100, 250, 'La altura debe estar entre 100 y 250 cm.');
        $v->required('weight_kg')->numericBetween('weight_kg', 25, 400, 'El peso debe estar entre 25 y 400 kg.');
        $v->in('activity_level', UserProfile::ACTIVITY, 'Selecciona un nivel de actividad válido.');
        $v->in('goal', UserProfile::GOALS, 'Selecciona un objetivo válido.');
        $v->maxLength('likes', 1000)->maxLength('dislikes', 1000);
        $v->maxLength('allergies', 1000)->maxLength('intolerances', 1000);

        // La fecha de nacimiento debe dar una edad razonable.
        $birthDate = $v->date('birth_date');
        if ($birthDate !== null) {
            $age = NutritionCalculator::age($birthDate);
            $v->check('birth_date', $age !== null && $age >= 14 && $age <= 100, 'La edad debe estar entre 14 y 100 años.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/perfil');
        }

        $weightKg = (float) $v->float('weight_kg');

        // Validator::in() no rechaza los valores vacíos, así que un POST
        // manual con "sex=" pasaría el filtro y MySQL rechazaría el ENUM.
        // Aquí forzamos que sea uno de los valores permitidos.
        $sex      = in_array($v->string('sex'), UserProfile::SEXES, true) ? $v->string('sex') : 'm';
        $activity = in_array($v->string('activity_level'), UserProfile::ACTIVITY, true)
            ? $v->string('activity_level') : 'moderate';
        $goal     = in_array($v->string('goal'), UserProfile::GOALS, true) ? $v->string('goal') : 'maintain';

        Database::transaction(static function () use ($userId, $v, $birthDate, $weightKg, $sex, $activity, $goal): void {
            User::updateName($userId, $v->string('name'));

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

    /** POST /perfil/password — cambio de contraseña desde dentro */
    public function updatePassword(): void
    {
        $user = $this->requireAuth();

        $v = new Validator($_POST);
        $v->required('current_password', 'Escribe tu contraseña actual.');
        $v->required('password', 'Escribe la contraseña nueva.')->password('password');
        $v->matches('password_confirm', 'password', 'Las dos contraseñas no coinciden.');

        if ($v->passes() && !password_verify((string) $v->value('current_password'), (string) $user['password_hash'])) {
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

        flash('success', 'Contraseña actualizada. Si habías iniciado sesión en otro dispositivo, se habrá cerrado.');
        redirect('/perfil');
    }
}

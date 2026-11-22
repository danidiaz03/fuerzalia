<?php
/**
 * Fuerzalia - Bienvenida en tres pasos, justo después de registrarse.
 *
 * 1. Tus datos     -> los mismos campos y reglas que /perfil (UserProfile::validateBody)
 * 2. Tu objetivo    -> perder grasa / mantener / ganar músculo, con vista previa de macros
 * 3. Tu primera rutina -> una plantilla de RoutineTemplateService, o "ahora no"
 *
 * Se puede saltar en cualquier paso: marca user_profiles.onboarded_at y ya
 * no se vuelve a mostrar. Un usuario que ya la completó (o que ya existía
 * antes de esta función y por eso nunca la tuvo pendiente) que entre en
 * /bienvenida va directo al inicio.
 */

declare(strict_types=1);

final class OnboardingController extends Controller
{
    // 'onboarding' activa el modo concentrado del layout (sin navegación).
    protected string $activeNav = 'onboarding';

    /** GET /bienvenida — punto de entrada: al primer paso, o al inicio si ya está hecha */
    public function start(): void
    {
        $user = $this->requireAuth();

        if (!UserProfile::needsOnboarding(UserProfile::forUser((int) $user['id']))) {
            redirect('/');
        }

        redirect('/bienvenida/datos');
    }

    // =================================================================
    // Paso 1: tus datos
    // =================================================================

    /** GET /bienvenida/datos */
    public function step1(): void
    {
        $user    = $this->requireAuth();
        $profile = $this->guardStep($user);

        $this->pageTitle = 'Bienvenida · Tus datos';
        $this->render('onboarding/step1', [
            'step'    => 1,
            'profile' => $profile,
        ]);
    }

    /** POST /bienvenida/datos */
    public function saveStep1(): void
    {
        $user    = $this->requireAuth();
        $userId  = (int) $user['id'];
        $this->guardStep($user);

        $v         = new Validator($_POST);
        $birthDate = UserProfile::validateBody($v);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/bienvenida/datos');
        }

        $weightKg = (float) $v->float('weight_kg');
        $heightCm = (int) $v->float('height_cm');
        $sex      = UserProfile::enumOr($v->string('sex'), UserProfile::SEXES, 'm');
        $activity = UserProfile::enumOr($v->string('activity_level'), UserProfile::ACTIVITY, 'moderate');

        Database::transaction(static function () use ($userId, $birthDate, $weightKg, $heightCm, $sex, $activity): void {
            UserProfile::saveFor($userId, [
                'sex'            => $sex,
                'birth_date'     => $birthDate,
                'height_cm'      => $heightCm,
                'activity_level' => $activity,
            ]);

            BodyWeight::record($userId, today(), $weightKg);
        });

        UserProfile::recalculate($userId);

        redirect('/bienvenida/objetivo');
    }

    // =================================================================
    // Paso 2: tu objetivo
    // =================================================================

    /** GET /bienvenida/objetivo */
    public function step2(): void
    {
        $user    = $this->requireAuth();
        $profile = $this->guardStep($user);

        $this->pageTitle = 'Bienvenida · Tu objetivo';
        $this->render('onboarding/step2', [
            'step'     => 2,
            'profile'  => $profile,
            'previews' => $this->goalPreviews($profile),
        ]);
    }

    /** POST /bienvenida/objetivo */
    public function saveStep2(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $this->guardStep($user);

        $v = new Validator($_POST);
        $v->required('goal', 'Elige uno de los tres objetivos.')->in('goal', UserProfile::GOALS, 'Elige un objetivo válido.');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/bienvenida/objetivo');
        }

        UserProfile::saveFor($userId, ['goal' => $v->string('goal')]);
        UserProfile::recalculate($userId);

        // entrenar-mejor: paso opcional con el test de fuerza, para que la
        // primera rutina nazca con los pesos de arranque puestos.
        redirect('/bienvenida/fuerza');
    }

    // =================================================================
    // Paso 3: tu primera rutina
    // =================================================================

    /** GET /bienvenida/rutina */
    public function step3(): void
    {
        $user = $this->requireAuth();
        $this->guardStep($user);

        $this->pageTitle = 'Bienvenida · Tu primera rutina';
        $this->render('onboarding/step3', [
            'step'      => 4,
            'templates' => RoutineTemplateService::TEMPLATES,
        ]);
    }

    /** POST /bienvenida/rutina */
    public function saveStep3(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $this->guardStep($user);

        $template = (string) input('template', '');

        if ($template !== '' && RoutineTemplateService::exists($template)) {
            $result = RoutineTemplateService::create($userId, $template);

            Logger::info('Rutina creada desde la bienvenida', [
                'user_id'  => $userId,
                'template' => $template,
            ]);

            if ($result['skipped'] !== []) {
                flash('warning', 'Rutina creada, pero el catálogo no tenía: ' . implode(', ', $result['skipped']) . '.');
            }
        }

        UserProfile::markOnboarded($userId);

        flash('success', 'Todo listo.');
        redirect('/');
    }

    // =================================================================
    // Saltar (en cualquier paso)
    // =================================================================

    /** POST /bienvenida/saltar — «Lo hago después» */
    public function skip(): void
    {
        $user = $this->requireAuth();

        UserProfile::markOnboarded((int) $user['id']);

        flash('info', 'Cuando quieras, completas esto desde tu perfil y tus rutinas.');
        redirect('/');
    }

    // -----------------------------------------------------------------
    // Ayuda
    // -----------------------------------------------------------------

    /**
     * Comprueba que la bienvenida sigue pendiente y devuelve el perfil.
     * Si ya se completó, se va directo al inicio: no tiene sentido volver
     * a enseñar estos formularios.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function guardStep(array $user): array
    {
        $profile = UserProfile::forUser((int) $user['id']);

        if (!UserProfile::needsOnboarding($profile)) {
            redirect('/');
        }

        return $profile;
    }

    /**
     * Kcal y macros que saldrían con cada uno de los tres objetivos, con
     * los datos que ya tenga el perfil. Si aún falta peso, altura o edad,
     * no hay con qué calcular y se devuelve vacío (la vista lo explica).
     *
     * @param array<string, mixed> $profile
     * @return array<string, array{tmb_kcal:int, tdee_kcal:int, target_kcal:int,
     *               target_protein_g:int, target_carbs_g:int, target_fat_g:int}>
     */
    private function goalPreviews(array $profile): array
    {
        $weight = BodyWeight::latestWeight((int) $profile['user_id']);
        $height = (int) ($profile['height_cm'] ?? 0);
        $age    = NutritionCalculator::age($profile['birth_date'] ?? null);

        if ($weight === null || $height <= 0 || $age === null) {
            return [];
        }

        $sex      = (string) ($profile['sex'] ?? 'm');
        $activity = (string) ($profile['activity_level'] ?? 'moderate');

        $previews = [];
        foreach (UserProfile::GOALS as $goal) {
            $previews[$goal] = NutritionCalculator::fullProfile($sex, $weight, $height, $age, $activity, $goal);
        }

        return $previews;
    }
}

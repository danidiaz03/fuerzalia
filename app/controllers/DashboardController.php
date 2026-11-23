<?php
/**
 * Fuerzalia - Pantalla de inicio tras iniciar sesión.
 *
 * Reúne lo que necesitas ver nada más entrar: qué toca entrenar hoy,
 * cuántas calorías te quedan, cómo va el peso y tus últimos récords.
 */

declare(strict_types=1);

final class DashboardController extends Controller
{
    protected string $activeNav = 'dashboard';

    /** GET / */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $profile      = UserProfile::forUser($userId);
        $todayTotals  = MealEntry::dayTotals($userId, today());
        // Las sesiones de movilidad no son «el último entreno» para la tarjeta de récords.
        $lastSessions = array_values(array_filter(
            WorkoutSession::history($userId, 6),
            static fn (array $s): bool => ($s['kind'] ?? 'strength') !== 'mobility'
        ));

        // Plan de dieta activo: qué día del plan corresponde a hoy.
        $activePlan = DietPlan::activeFor($userId);
        $planToday  = null;

        if ($activePlan !== null) {
            // 'N' devuelve 1 para lunes y 7 para domingo, igual que day_number.
            $dayNumber = (int) date('N');
            $meals     = DietPlan::mealsForDay((int) $activePlan['id'], $userId, $dayNumber);

            if ($meals !== []) {
                $planToday = [
                    'plan'       => $activePlan,
                    'day_number' => $dayNumber,
                    'day_name'   => DietPlan::DAY_NAMES[$dayNumber] ?? '',
                    'meals'      => $meals,
                    'kcal'       => array_sum(array_map(
                        static fn (array $m): float => (float) $m['kcal'],
                        $meals
                    )),
                ];
            }
        }

        // Notas del entrenador. Se leen antes de marcarlas como leídas
        // para que el propio usuario las vea ahora y su entrenador sepa
        // que han llegado.
        $coachNotes = CoachMessage::forClient($userId, 3);

        if ($coachNotes !== []) {
            CoachMessage::markRead($userId);
        }

        // «Hoy»: el entreno que toca, la semana y los anillos del día.
        $weeklyBudget = WeeklyBudgetService::forUser($userId);
        $water        = WaterLog::summaryFor($userId, today(), (int) ($user['water_goal_ml'] ?? 2000));
        $targetKcal   = $weeklyBudget !== null ? (int) $weeklyBudget['day_target'] : (int) ($profile['target_kcal'] ?? 0);

        $this->pageTitle = 'Inicio';
        $this->render('dashboard/index', [
            'today'          => TodayService::forUser($userId, $targetKcal, $todayTotals, $water),

            // Perfil y objetivos
            'profile'        => $profile,
            'profileReady'   => UserProfile::isComplete($profile),

            // Nutrición de hoy
            'todayTotals'    => $todayTotals,
            'planToday'      => $planToday,

            // Registro rápido: plantillas y alimentos frecuentes a la comida que toca
            'quickTemplates' => MealTemplate::listForUser($userId),
            'quickFoods'     => Food::frequentFor($userId, 6),
            'quickMeal'      => MealTemplate::mealTypeForNow(),

            // Entrenamiento
            'openSession'    => WorkoutSession::openToday($userId),
            'suggestedDay'   => Routine::suggestNextDay($userId),
            'lastSession'    => $lastSessions[0] ?? null,
            'weekSessions'   => WorkoutSession::countLastDays($userId, 7),
            'recentRecords'  => WorkoutSet::recentRecords($userId, 30, 3),

            // Peso corporal
            'latestWeight'   => BodyWeight::latest($userId),
            'weightChange30' => BodyWeight::change($userId, 30),

            // Tu gasto real (parcial dash-gasto-real.php)
            'energy'         => EnergyBalanceService::estimate($userId),

            // Coach semanal (parcial dash-coach.php)
            'coachLatest'    => AiConversation::latestOfType($userId, 'coach'),
            'coachAvailable' => AIService::isConfigured($userId),

            // Constancia
            'streak'         => $this->currentStreak($userId),

            // Primeros pasos
            'checklist'      => OnboardingChecklist::forUser($userId, $profile),

            // comer-mejor: presupuesto semanal (null si no está activado)
            'weeklyBudget'   => $weeklyBudget,

            // Agua
            'water'          => $water,

            // Ayuno intermitente (solo si el usuario tiene un protocolo activo)
            'fastingProtocol' => (string) ($user['fasting_protocol'] ?? 'none'),
            'fastingTarget'   => FastingWindow::targetHoursFor($user),
            'fastingOpen'     => FastingWindow::openFor($userId),
            // Entrenador: invitaciones por contestar y notas que te ha dejado
            'coachInvites'   => CoachClient::pendingInvitesFor($userId),
            'coachNotes'     => $coachNotes,

            // experiencia: orden y visibilidad de las tarjetas, y si la
            // cuenta tiene cargada la semana de ejemplo.
            'widgetLayout'   => DashboardWidgets::forProfile($profile),
            'hasDemoData'    => DemoDataService::hasDemoData($userId),
            // cardio-y-salud: minutos de cardio de la semana, recuperación
            // de hoy (con el registro rápido de sueño de la mañana) y,
            // si está activado, la fase del ciclo.
            'cardioWeekMinutes' => Activity::minutesThisWeek($userId),
            'recovery'          => RecoveryService::score($userId),
            'lastNight'         => SleepLog::lastNight($userId),
            'cycle'             => CycleLog::isEnabledFor($user)
                ? CycleService::estimate(today(), CycleLog::listFor($userId, 12))
                : null,
        ]);
    }

    /** POST /checklist/ocultar — «Ocultar esta tarjeta» de «Empieza bien» */
    public function hideChecklist(): void
    {
        $user = $this->requireAuth();

        UserProfile::hideChecklist((int) $user['id']);

        redirect('/');
    }

    // =================================================================
    // experiencia: tarjetas configurables del inicio
    // =================================================================

    /**
     * POST /inicio/tarjetas
     *
     * Guarda el orden y las tarjetas ocultas de «Personalizar inicio».
     * Llega por fetch desde inicio.js (respuesta JSON) y también admite
     * un envío normal de formulario, por si el JavaScript falla.
     */
    public function saveLayout(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $body = is_json_request() ? $this->jsonInput() : $_POST;

        // Del formulario sin JavaScript llegan como texto separado por comas.
        $order  = $this->keyList($body['order'] ?? []);
        $hidden = $this->keyList($body['hidden'] ?? []);

        if (!empty($body['reset'])) {
            DashboardWidgets::resetFor($userId);
            $layout = DashboardWidgets::normalize(null);
        } else {
            $layout = DashboardWidgets::saveFor($userId, $order, $hidden);
        }

        if (is_json_request()) {
            $this->jsonOk(['layout' => $layout]);
        }

        flash('success', 'Hemos guardado cómo quieres ver tu inicio.');
        redirect('/');
    }

    /**
     * Normaliza una lista de claves que puede llegar como array (JSON) o
     * como texto separado por comas (formulario).
     *
     * @return string[]
     */
    private function keyList(mixed $value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }

        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (mixed $key): string => is_string($key) ? trim($key) : '', $value),
            static fn (string $key): bool => $key !== ''
        ));
    }

    /**
     * Días seguidos, contando hacia atrás desde hoy, en los que se ha
     * registrado algo: un entreno o una comida.
     *
     * Se resuelve con una sola consulta y el bucle se hace en PHP,
     * que es más simple que intentarlo en SQL sin funciones de ventana.
     */
    private function currentStreak(int $userId): int
    {
        $rows = Database::fetchAll(
            'SELECT DISTINCT session_date AS day FROM workout_sessions
              WHERE user_id = ? AND session_date >= (CURDATE() - INTERVAL 120 DAY)
             UNION
             SELECT DISTINCT entry_date AS day FROM meal_entries
              WHERE user_id = ? AND entry_date >= (CURDATE() - INTERVAL 120 DAY)',
            [$userId, $userId]
        );

        if ($rows === []) {
            return 0;
        }

        $days = [];
        foreach ($rows as $row) {
            $days[(string) $row['day']] = true;
        }

        // Si hoy aún no hay nada, la racha puede seguir viva desde ayer.
        $cursor = isset($days[today()]) ? today() : date('Y-m-d', strtotime('-1 day'));

        if (!isset($days[$cursor])) {
            return 0;
        }

        $streak = 0;

        while (isset($days[$cursor]) && $streak < 120) {
            $streak++;
            $cursor = date('Y-m-d', strtotime($cursor . ' -1 day'));
        }

        return $streak;
    }
}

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
        $lastSessions = WorkoutSession::history($userId, 1);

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

        $this->pageTitle = 'Inicio';
        $this->render('dashboard/index', [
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

            // Agua
            'water'          => WaterLog::summaryFor($userId, today(), (int) ($user['water_goal_ml'] ?? 2000)),

            // Ayuno intermitente (solo si el usuario tiene un protocolo activo)
            'fastingProtocol' => (string) ($user['fasting_protocol'] ?? 'none'),
            'fastingTarget'   => FastingWindow::targetHoursFor($user),
            'fastingOpen'     => FastingWindow::openFor($userId),
            // Entrenador: invitaciones por contestar y notas que te ha dejado
            'coachInvites'   => CoachClient::pendingInvitesFor($userId),
            'coachNotes'     => $coachNotes,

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

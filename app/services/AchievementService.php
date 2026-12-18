<?php
/**
 * Fuerzalia - Logros.
 *
 * Catálogo cerrado en DEFINITIONS (código => título, descripción e
 * icono) y un único punto de entrada, check(), que se llama justo
 * después de guardar una serie, terminar un entreno, registrar una
 * comida o anotar un peso. Evalúa solo las condiciones relevantes para
 * ese evento (no todo el catálogo en cada petición) y devuelve los
 * logros NUEVOS que se acaban de conseguir, para poder mostrarlos en un
 * flash().
 *
 * check() es idempotente: si el logro ya estaba conseguido, no vuelve
 * a evaluarlo ni a devolverlo. El índice UNIQUE(user_id, code) de
 * achievements es la última barrera contra duplicados.
 */

declare(strict_types=1);

final class AchievementService
{
    /** @var array<string, array{title: string, description: string, icon: string}> */
    public const DEFINITIONS = [
        'primer_entreno' => [
            'title'       => 'Primer entreno',
            'description' => 'Has terminado tu primer entrenamiento.',
            'icon'        => 'dumbbell',
        ],
        'entrenos_10' => [
            'title'       => '10 entrenos',
            'description' => 'Has terminado 10 entrenamientos.',
            'icon'        => 'dumbbell',
        ],
        'entrenos_50' => [
            'title'       => '50 entrenos',
            'description' => 'Has terminado 50 entrenamientos. Constancia de verdad.',
            'icon'        => 'dumbbell',
        ],
        'primer_record' => [
            'title'       => 'Nuevo récord',
            'description' => 'Has superado tu mejor fuerza estimada en un ejercicio.',
            'icon'        => 'chart',
        ],
        'racha_7' => [
            'title'       => 'Racha de 7 días',
            'description' => '7 días seguidos registrando un entreno o una comida.',
            'icon'        => 'flame',
        ],
        'racha_30' => [
            'title'       => 'Racha de 30 días',
            'description' => '30 días seguidos registrando un entreno o una comida.',
            'icon'        => 'flame',
        ],
        'comidas_7_dias' => [
            'title'       => 'Semana registrada',
            'description' => 'Has anotado comidas en 7 días distintos.',
            'icon'        => 'utensils',
        ],
        'peso_10' => [
            'title'       => '10 pesajes',
            'description' => 'Has anotado tu peso 10 veces.',
            'icon'        => 'scale',
        ],
        'semana_completa' => [
            'title'       => 'Semana completa',
            'description' => 'Has entrenado todos los días de tu rutina activa en 7 días.',
            'icon'        => 'calendar',
        ],
        'primer_reto_ganado' => [
            'title'       => 'Primer reto ganado',
            'description' => 'Has quedado primero en un reto con amigos.',
            'icon'        => 'trophy',
        ],
        // metas-e-informes
        'meta_cumplida' => [
            'title'       => 'Meta cumplida',
            'description' => 'Has cumplido una meta que te habías propuesto.',
            'icon'        => 'target',
        ],
    ];

    /** Eventos válidos y qué logros pueden desbloquear. */
    private const CANDIDATES_BY_EVENT = [
        'workout_set'    => ['primer_record'],
        'workout_finish' => ['primer_entreno', 'entrenos_10', 'entrenos_50', 'semana_completa', 'racha_7', 'racha_30'],
        'meal'           => ['comidas_7_dias', 'racha_7', 'racha_30'],
        'weight'         => ['peso_10', 'racha_7', 'racha_30'],
        // Lo dispara ChallengeService cuando el cron diario detecta que
        // el reto ha terminado y este usuario ha quedado primero.
        'challenge_won'  => ['primer_reto_ganado'],
        // metas-e-informes: lo dispara GoalService cuando refreshAll()
        // detecta que una meta activa acaba de cumplirse.
        'goal_achieved'  => ['meta_cumplida'],
    ];

    /**
     * Evalúa los logros relevantes para un evento y devuelve los nuevos.
     *
     * @return array<int, array{code: string, title: string, description: string, icon: string}>
     */
    public static function check(int $userId, string $event): array
    {
        $newly = [];

        foreach (self::CANDIDATES_BY_EVENT[$event] ?? [] as $code) {
            if (Achievement::has($userId, $code)) {
                continue;
            }

            $meta = self::evaluate($userId, $code);

            if ($meta === null) {
                continue;
            }

            Achievement::earn($userId, $code, $meta === [] ? null : $meta);
            $newly[] = ['code' => $code] + self::DEFINITIONS[$code];
        }

        return $newly;
    }

    /**
     * Todo el catálogo, marcando cuáles tiene ya el usuario. Lo usa el
     * parcial del dashboard y la página /logros.
     *
     * @return array<int, array{code: string, title: string, description: string, icon: string, earned: bool, earned_at: ?string}>
     */
    public static function allWithStatus(int $userId): array
    {
        $earned = [];
        foreach (Achievement::allFor($userId) as $row) {
            $earned[(string) $row['code']] = (string) $row['earned_at'];
        }

        $list = [];
        foreach (self::DEFINITIONS as $code => $meta) {
            $list[] = $meta + [
                'code'      => $code,
                'earned'    => isset($earned[$code]),
                'earned_at' => $earned[$code] ?? null,
            ];
        }

        // Los conseguidos primero, más recientes primero; luego los pendientes.
        usort($list, static function (array $a, array $b): int {
            if ($a['earned'] !== $b['earned']) {
                return $a['earned'] ? -1 : 1;
            }

            return $a['earned'] ? strcmp((string) $b['earned_at'], (string) $a['earned_at']) : 0;
        });

        return $list;
    }

    // -----------------------------------------------------------------
    // Condiciones
    // -----------------------------------------------------------------

    /**
     * @return array<string, mixed>|null null si aún no se cumple la
     *         condición; un array (posiblemente vacío) con el detalle
     *         que se guarda en `meta` si se acaba de conseguir.
     */
    private static function evaluate(int $userId, string $code): ?array
    {
        return match ($code) {
            // experiencia: se cuentan solo los entrenos de verdad; los de
            // la semana de ejemplo (is_demo = 1) no desbloquean nada.
            'primer_entreno'  => self::realWorkoutCount($userId) >= 1 ? [] : null,
            'entrenos_10'     => self::realWorkoutCount($userId) >= 10 ? [] : null,
            'entrenos_50'     => self::realWorkoutCount($userId) >= 50 ? [] : null,
            'primer_record'   => self::checkNewRecord($userId),
            'racha_7'         => self::currentStreak($userId) >= 7 ? [] : null,
            'racha_30'        => self::currentStreak($userId) >= 30 ? [] : null,
            'comidas_7_dias'  => self::mealDaysCount($userId) >= 7 ? [] : null,
            'peso_10'         => self::realWeightCount($userId) >= 10 ? [] : null,
            'semana_completa' => self::checkFullWeek($userId),
            // El evento ya llega confirmado desde ChallengeService: el
            // llamante solo lo dispara para el usuario que ganó.
            'primer_reto_ganado' => [],
            // Igual: GoalService::refreshAll() ya comprobó que la meta
            // se cumplió antes de disparar este evento.
            'meta_cumplida'   => [],
            default           => null,
        };
    }

    /**
     * ¿La última serie registrada (la que acaba de disparar el evento
     * 'workout_set') mejora el 1RM estimado que ya tenía el usuario en
     * ese mismo ejercicio? Si es la primera serie de ese ejercicio no
     * cuenta: hace falta una marca anterior que superar.
     */
    private static function checkNewRecord(int $userId): ?array
    {
        $last = Database::fetch(
            'SELECT ws.id, ws.exercise_id, ws.estimated_1rm FROM workout_sets ws
             INNER JOIN workout_sessions s ON s.id = ws.session_id AND s.is_demo = 0
             WHERE ws.user_id = ? AND ws.is_warmup = 0 AND ws.estimated_1rm IS NOT NULL
             ORDER BY ws.id DESC LIMIT 1',
            [$userId]
        );

        if ($last === null) {
            return null;
        }

        $previousBest = Database::value(
            'SELECT MAX(ws.estimated_1rm) FROM workout_sets ws
             INNER JOIN workout_sessions s ON s.id = ws.session_id AND s.is_demo = 0
             WHERE ws.user_id = ? AND ws.exercise_id = ? AND ws.is_warmup = 0
               AND ws.estimated_1rm IS NOT NULL AND ws.id <> ?',
            [$userId, $last['exercise_id'], $last['id']]
        );

        if ($previousBest === null || (float) $last['estimated_1rm'] <= (float) $previousBest) {
            return null;
        }

        $exercise = Exercise::find((int) $last['exercise_id']);

        return [
            'exercise_id'   => (int) $last['exercise_id'],
            'exercise_name' => $exercise['name'] ?? null,
            'estimated_1rm' => (float) $last['estimated_1rm'],
        ];
    }

    /**
     * Días seguidos, contando hacia atrás desde hoy, con un entreno o
     * una comida registrados. Misma lógica que el dashboard (que la
     * muestra en su propia cabecera): se duplica aquí porque
     * DashboardController es un archivo compartido con otro agente y
     * solo se puede tocar para añadir entradas al array de la vista.
     */
    private static function currentStreak(int $userId): int
    {
        $rows = Database::fetchAll(
            'SELECT DISTINCT session_date AS day FROM workout_sessions
              WHERE user_id = ? AND is_demo = 0 AND session_date >= (CURDATE() - INTERVAL 120 DAY)
             UNION
             SELECT DISTINCT entry_date AS day FROM meal_entries
              WHERE user_id = ? AND is_demo = 0 AND entry_date >= (CURDATE() - INTERVAL 120 DAY)',
            [$userId, $userId]
        );

        if ($rows === []) {
            return 0;
        }

        $days = [];
        foreach ($rows as $row) {
            $days[(string) $row['day']] = true;
        }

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

    /** Entrenos registrados de verdad (sin los de ejemplo). */
    private static function realWorkoutCount(int $userId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM workout_sessions WHERE user_id = ? AND is_demo = 0',
            [$userId]
        );
    }

    /** Pesajes anotados de verdad (sin los de ejemplo). */
    private static function realWeightCount(int $userId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM body_weights WHERE user_id = ? AND is_demo = 0',
            [$userId]
        );
    }

    /** Número de días distintos con al menos una comida registrada. */
    private static function mealDaysCount(int $userId): int
    {
        return (int) Database::value(
            'SELECT COUNT(DISTINCT entry_date) FROM meal_entries WHERE user_id = ? AND is_demo = 0',
            [$userId]
        );
    }

    /**
     * ¿Se han entrenado, en los últimos 7 días, todos los días de la
     * rutina a la que pertenece el entreno recién terminado?
     */
    private static function checkFullWeek(int $userId): ?array
    {
        $last = Database::fetch(
            'SELECT d.routine_id
             FROM workout_sessions s
             INNER JOIN routine_days d ON d.id = s.routine_day_id
             WHERE s.user_id = ? AND s.is_demo = 0 AND s.routine_day_id IS NOT NULL
             ORDER BY s.session_date DESC, s.id DESC LIMIT 1',
            [$userId]
        );

        if ($last === null) {
            return null;
        }

        $routineId = (int) $last['routine_id'];

        $totalDays = (int) Database::value(
            'SELECT COUNT(*) FROM routine_days WHERE routine_id = ?',
            [$routineId]
        );

        if ($totalDays === 0) {
            return null;
        }

        $trainedDays = (int) Database::value(
            'SELECT COUNT(DISTINCT s.routine_day_id)
             FROM workout_sessions s
             INNER JOIN routine_days d ON d.id = s.routine_day_id
             WHERE s.user_id = ? AND s.is_demo = 0 AND d.routine_id = ?
               AND s.session_date >= (CURDATE() - INTERVAL 6 DAY)',
            [$userId, $routineId]
        );

        if ($trainedDays < $totalDays) {
            return null;
        }

        return ['routine_id' => $routineId, 'days' => $totalDays];
    }

    // -----------------------------------------------------------------
    // metas-e-informes
    // -----------------------------------------------------------------

    /**
     * Racha actual (días seguidos con entreno o comida registrados).
     * Envoltorio público de currentStreak(): lo usa GoalService para las
     * metas de tipo 'streak' sin duplicar la consulta.
     */
    public static function streakFor(int $userId): int
    {
        return self::currentStreak($userId);
    }

    /**
     * Cuánto falta para los logros que se cuentan (rediseño «Patio»,
     * página /logros): código => [llevas, hacen falta].
     *
     * @return array<string, array{0: int, 1: int}>
     */
    public static function progressFor(int $userId): array
    {
        $workouts = self::realWorkoutCount($userId);
        $streak   = self::currentStreak($userId);

        return [
            'primer_entreno' => [min($workouts, 1), 1],
            'entrenos_10'    => [min($workouts, 10), 10],
            'entrenos_50'    => [min($workouts, 50), 50],
            'racha_7'        => [min($streak, 7), 7],
            'racha_30'       => [min($streak, 30), 30],
            'comidas_7_dias' => [min(self::mealDaysCount($userId), 7), 7],
            'peso_10'        => [min(self::realWeightCount($userId), 10), 10],
        ];
    }
}

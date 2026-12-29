<?php
/**
 * Fuerzalia - Progreso y estadísticas del gimnasio.
 *
 * La página pinta la estructura y las gráficas se rellenan por fetch
 * contra los endpoints JSON de este mismo controlador.
 */

declare(strict_types=1);

final class StatsController extends Controller
{
    protected string $activeNav = 'gym';

    /** GET /gym/progreso */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $trained = WorkoutSet::trainedExercises($userId);

        // Ejercicio seleccionado: el del parámetro si es válido, si no el primero.
        $selectedId = (int) input('ejercicio', 0);
        $validIds   = array_map(static fn (array $e): int => (int) $e['id'], $trained);

        if (!in_array($selectedId, $validIds, true)) {
            $selectedId = $validIds[0] ?? 0;
        }

        $this->pageTitle = 'Progreso';
        $this->render('gym/stats', [
            'trained'         => $trained,
            'selectedId'      => $selectedId,
            'records'         => WorkoutSet::personalRecords($userId, 15),
            'gains'           => WorkoutSet::biggestGains($userId, 3),
            // Los récords anotados al cerrar cada entreno (gym-avanzado).
            'recentRecords'   => PersonalRecord::recentForUser($userId, 10),
            'muscleVolume'    => WorkoutSet::volumeByMuscleGroup($userId, 28),
            'sessionsWeek'    => WorkoutSession::countLastDays($userId, 7),
            'sessionsMonth'   => WorkoutSession::countLastDays($userId, 30),
            'totalSessions'   => WorkoutSession::totalFor($userId),

            // Mapa de calor anual de días entrenados, con sus rachas.
            'heatmap'         => TrainingHeatmapService::build($userId),

            // cardio-y-salud: ¿levantas más las semanas que duermes bien?
            'sleepVsVolume'   => RecoveryService::sleepVsVolume($userId),
            'cardioWeeks'     => Activity::summaryLastDays($userId, 28),

            // Rediseño «Patio»: kilos por semana de las últimas 8 semanas,
            // con las semanas sin entreno a cero, para la gráfica de barras.
            'volumeWeeks'     => self::lastWeeksVolume($userId, 8),
        ]);
    }

    /**
     * Kilos levantados en cada una de las últimas N semanas (lunes a
     * domingo), de la más antigua a la actual; las semanas sin entreno
     * salen con 0.
     *
     * @return array<int, array{week_start:string, volume:float, current:bool}>
     */
    private static function lastWeeksVolume(int $userId, int $weeks): array
    {
        $byWeek = [];
        foreach (WorkoutSet::weeklyVolume($userId, $weeks + 1) as $row) {
            $byWeek[(string) $row['year_week']] = (float) $row['volume'];
        }

        $monday = strtotime('monday this week', (int) strtotime(today()));
        $series = [];

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $start    = (int) strtotime('-' . $i . ' week', $monday);
            $series[] = [
                'week_start' => date('Y-m-d', $start),
                'volume'     => $byWeek[date('oW', $start)] ?? 0.0,
                'current'    => $i === 0,
            ];
        }

        return $series;
    }

    // =================================================================
    // Endpoints JSON para Chart.js
    // =================================================================

    /** GET /api/gym/stats/ejercicio?id=&dias= */
    public function exerciseProgress(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $exerciseId = (int) input('id', 0);
        $days       = (int) input('dias', 365);

        if ($exerciseId <= 0 || Exercise::findAvailable($exerciseId, $userId) === null) {
            $this->jsonError('Ejercicio no válido.', 404);
        }

        $rows = WorkoutSet::exerciseProgress($userId, $exerciseId, $days);

        $this->jsonOk([
            'assisted' => Exercise::isAssisted($exerciseId),
            'labels' => array_map(static fn (array $r): string => (string) $r['session_date'], $rows),
            'series' => [
                'best_1rm'   => array_map(static fn (array $r): ?float => $r['best_1rm'] === null ? null : (float) $r['best_1rm'], $rows),
                'assist'     => array_map(static fn (array $r): ?float => $r['least_assist'] === null ? null : (float) $r['least_assist'], $rows),
                'top_weight' => array_map(static fn (array $r): float => (float) $r['top_weight'], $rows),
                'volume'     => array_map(static fn (array $r): float => (float) $r['volume'], $rows),
            ],
        ]);
    }

    /** GET /api/gym/stats/volumen?semanas= */
    public function weeklyVolume(): void
    {
        $user = $this->requireAuth();

        $rows = WorkoutSet::weeklyVolume((int) $user['id'], (int) input('semanas', 12));

        $this->jsonOk([
            'labels' => array_map(
                static fn (array $r): string => format_date((string) $r['week_start'], 'd/m'),
                $rows
            ),
            'series' => [
                'volume'   => array_map(static fn (array $r): float => (float) $r['volume'], $rows),
                'sessions' => array_map(static fn (array $r): int => (int) $r['sessions'], $rows),
            ],
        ]);
    }

    /** GET /api/gym/stats/grupos?dias= */
    public function muscleVolume(): void
    {
        $user = $this->requireAuth();

        $rows = WorkoutSet::volumeByMuscleGroup((int) $user['id'], (int) input('dias', 28));

        $this->jsonOk([
            'labels' => array_map(
                static fn (array $r): string => Exercise::groupLabel((string) $r['muscle_group']),
                $rows
            ),
            'series' => [
                'volume' => array_map(static fn (array $r): float => (float) $r['volume'], $rows),
                'sets'   => array_map(static fn (array $r): int => (int) $r['total_sets'], $rows),
            ],
        ]);
    }

    /**
     * GET /api/gym/stats/peso?dias=
     *
     * La serie "trend" es la media móvil de 7 días hacia atrás (trailing):
     * cada punto es la media del peso de ese día y los anteriores dentro
     * de una ventana de 7 días de calendario (ver BodyWeight::movingAverage7()).
     * Suaviza el ruido normal del peso día a día sin esconder los puntos
     * reales, que la gráfica sigue dibujando (más tenues).
     */
    public function bodyWeight(): void
    {
        $user = $this->requireAuth();

        $rows = BodyWeight::history((int) $user['id'], (int) input('dias', 180));

        $this->jsonOk([
            'labels' => array_map(static fn (array $r): string => (string) $r['measured_on'], $rows),
            'series' => [
                'weight' => array_map(static fn (array $r): float => (float) $r['weight_kg'], $rows),
                'fat'    => array_map(
                    static fn (array $r): ?float => $r['body_fat_pct'] === null ? null : (float) $r['body_fat_pct'],
                    $rows
                ),
                'trend'  => BodyWeight::movingAverage7($rows),
            ],
        ]);
    }
}

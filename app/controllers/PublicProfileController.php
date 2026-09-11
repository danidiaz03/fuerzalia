<?php
/**
 * Fuerzalia - Perfil público opcional: página de solo lectura en /u/{slug}.
 *
 * Sin autenticación: cualquiera con el enlace puede verla, así que solo
 * se lee lo que el propio usuario ha marcado como público en «Perfil ›
 * Privacidad» (User::findByPublicSlug ya filtra por public_enabled = 1).
 * Nunca se enseña peso, comidas, ni ningún otro dato personal: solo
 * nombre, racha, entrenos recientes, récords y la rutina activa, y eso
 * solo si la casilla correspondiente está marcada.
 */

declare(strict_types=1);

final class PublicProfileController extends Controller
{
    /** GET /u/{slug} */
    public function show(string $slug): void
    {
        $user = User::findByPublicSlug($slug);

        if ($user === null) {
            http_response_code(404);
            $this->render('errors/404', [], false);

            return;
        }

        $userId = (int) $user['id'];

        $showStreak  = (int) $user['public_show_streak'] === 1;
        $showPrs     = (int) $user['public_show_prs'] === 1;
        $showRoutine = (int) $user['public_show_routine'] === 1;

        $routine = null;

        if ($showRoutine) {
            $active = Routine::activeForUser($userId);

            if ($active !== []) {
                $routine = Routine::withDays((int) $active[0]['id'], $userId);
            }
        }

        $this->pageTitle = (string) $user['name'];
        $this->render('public/profile', [
            'publicUser'  => $user,
            'slug'        => (string) $user['public_slug'],
            'indexable'   => (int) $user['public_indexable'] === 1,
            'showStreak'  => $showStreak,
            'showPrs'     => $showPrs,
            'showRoutine' => $showRoutine,
            'streak'      => $showStreak ? self::streakFor($userId) : 0,
            'workouts30'  => $showStreak ? WorkoutSession::countLastDays($userId, 30) : 0,
            'records'     => $showPrs ? WorkoutSet::personalRecords($userId, 12) : [],
            'routine'     => $routine,
            'cardUrl'     => ShareCardService::isAvailable()
                ? url('/u/' . $user['public_slug'] . '/tarjeta.png')
                : null,
        ], false);
    }

    /** GET /u/{slug}/tarjeta.png — tarjeta OG con solo los datos públicos. */
    public function card(string $slug): void
    {
        $user = User::findByPublicSlug($slug);

        if ($user === null || !ShareCardService::isAvailable()) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo "No encontrado.\n";

            return;
        }

        $userId = (int) $user['id'];
        $data   = [
            'name'       => (string) $user['name'],
            'streak'     => (int) $user['public_show_streak'] === 1 ? self::streakFor($userId) : null,
            'workouts30' => (int) $user['public_show_streak'] === 1 ? WorkoutSession::countLastDays($userId, 30) : null,
            'record'     => (int) $user['public_show_prs'] === 1 ? (WorkoutSet::personalRecords($userId, 1)[0] ?? null) : null,
        ];

        header('Content-Type: image/png');
        header('Content-Disposition: inline; filename="fuerzalia-perfil.png"');
        header('Cache-Control: public, max-age=3600');
        echo ShareCardService::renderPublic($data);
    }

    /**
     * Días seguidos con un entreno o una comida registrados. Se duplica
     * aquí (en vez de reutilizar AchievementService, que la tiene privada)
     * porque es la misma cuenta de siempre: no hace falta una tabla nueva.
     */
    private static function streakFor(int $userId): int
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

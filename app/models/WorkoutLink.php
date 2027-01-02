<?php
/**
 * Fuerzalia - Entrenos compartidos con un QR o un enlace corto (/r/{token}).
 *
 * El enlace guarda una foto del entreno: el nombre del día y sus
 * ejercicios con series, repeticiones y descanso. Ni kilos, ni notas, ni
 * nada más de quien comparte, salvo su nombre de pila si lo deja puesto.
 * Al volver a compartir lo mismo, el enlace es el mismo, con la foto al
 * día y otros 30 días por delante.
 *
 * Dejar de compartir borra la fila: un enlace retirado, uno caducado y
 * uno inventado se ven igual desde fuera.
 */

declare(strict_types=1);

final class WorkoutLink extends Model
{
    protected static string $table = 'workout_links';

    /** Días que dura un enlace. */
    public const DAYS = 30;

    /** Enlaces nuevos por persona y hora. */
    public const MAX_PER_HOUR = 20;

    private const TOKEN_LENGTH   = 12;
    private const TOKEN_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
    private const MAX_EXERCISES  = 60;

    // =================================================================
    // Compartir
    // =================================================================

    /**
     * Enlace a un día de una rutina propia.
     *
     * @return array{ok:bool, message?:string, link?:array<string, mixed>}
     */
    public static function forDay(int $userId, int $dayId): array
    {
        $day = RoutineDay::findForUser($dayId, $userId);

        if ($day === null) {
            return ['ok' => false, 'message' => 'Ese día de rutina no existe.'];
        }

        return self::make(
            $userId,
            'routine_day_id',
            $dayId,
            (string) $day['name'],
            array_map([self::class, 'fromPlan'], RoutineExercise::forDay($dayId))
        );
    }

    /**
     * Enlace al entreno que está haciendo: con los ejercicios cambiados,
     * quitados y añadidos hoy. Vale también para un entreno libre.
     *
     * @return array{ok:bool, message?:string, link?:array<string, mixed>}
     */
    public static function forSession(int $userId, int $sessionId): array
    {
        $session = WorkoutSession::withSets($sessionId, $userId);

        if ($session === null) {
            return ['ok' => false, 'message' => 'Ese entrenamiento no existe.'];
        }

        $exercises = array_map([self::class, 'fromPlan'], WorkoutRemovalService::plannedFor($session));
        $planned   = array_column($exercises, 'exercise_id');

        // Lo que ha añadido sobre la marcha: las series que lleva (3 como
        // mínimo, lo normal si solo ha hecho la primera) y sus repeticiones.
        foreach ($session['exercises'] as $logged) {
            if (in_array((int) $logged['exercise_id'], $planned, true)) {
                continue;
            }

            $sets = array_values(array_filter($logged['sets'], static fn (array $s): bool => (int) $s['is_warmup'] !== 1));
            $reps = array_values(array_filter(array_map(static fn (array $s): int => (int) $s['reps'], $sets)));

            $exercises[] = self::fromPlan([
                'exercise_id'     => (int) $logged['exercise_id'],
                'target_sets'     => max(3, count($sets)),
                'target_reps_min' => $reps === [] ? 8 : min($reps),
                'target_reps_max' => $reps === [] ? 12 : max($reps),
                'target_rest_sec' => 90,
            ]);
        }

        $name = trim((string) ($session['day_name'] ?? '')) ?: (trim((string) ($session['title'] ?? '')) ?: 'Entreno');

        return self::make($userId, 'session_id', $sessionId, $name, $exercises);
    }

    /**
     * Lo único de cada ejercicio que viaja en el enlace.
     *
     * @param array<string, mixed> $item
     * @return array<string, int|null>
     */
    private static function fromPlan(array $item): array
    {
        return [
            'exercise_id'     => (int) $item['exercise_id'],
            'target_sets'     => (int) $item['target_sets'],
            'target_reps_min' => (int) $item['target_reps_min'],
            'target_reps_max' => (int) $item['target_reps_max'],
            'target_rest_sec' => (int) $item['target_rest_sec'],
            'superset_group'  => isset($item['superset_group']) ? (int) $item['superset_group'] : null,
        ];
    }

    /**
     * @param string $column 'routine_day_id' o 'session_id'
     * @param array<int, array<string, int|null>> $exercises
     * @return array{ok:bool, message?:string, link?:array<string, mixed>}
     */
    private static function make(int $userId, string $column, int $sourceId, string $name, array $exercises): array
    {
        if ($exercises === []) {
            return ['ok' => false, 'message' => 'Añade algún ejercicio antes de compartirlo.'];
        }

        $payload = json_encode([
            'name'      => mb_substr($name, 0, 120),
            'exercises' => array_slice($exercises, 0, self::MAX_EXERCISES),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $expires = date('Y-m-d H:i:s', time() + self::DAYS * 86400);

        $current = Database::fetch(
            "SELECT id, token, expires_at FROM workout_links WHERE {$column} = ? AND user_id = ? LIMIT 1",
            [$sourceId, $userId]
        );

        if ($current !== null && strtotime((string) $current['expires_at']) > time()) {
            Database::query('UPDATE workout_links SET payload = ?, expires_at = ? WHERE id = ?', [$payload, $expires, $current['id']]);

            return ['ok' => true, 'link' => self::findActive((string) $current['token'])];
        }

        if (!RateLimiter::attempt('compartir-entreno:' . $userId, self::MAX_PER_HOUR, 3600)) {
            return ['ok' => false, 'message' => 'Has creado muchos enlaces seguidos. Espera un rato y vuelve a intentarlo.'];
        }

        // Uno caducado no revive: el que sale es nuevo.
        if ($current !== null) {
            Database::query('DELETE FROM workout_links WHERE id = ?', [$current['id']]);
        }

        $token = self::newToken();

        // Dos toques a la vez: gana el primero (clave única por día o entreno).
        Database::query(
            "INSERT INTO workout_links (token, user_id, {$column}, payload, expires_at) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE payload = VALUES(payload)",
            [$token, $userId, $sourceId, $payload, $expires]
        );

        $token = (string) Database::value("SELECT token FROM workout_links WHERE {$column} = ?", [$sourceId]);

        return ['ok' => true, 'link' => self::findActive($token)];
    }

    /** 12 caracteres sin los que se confunden (0/O, 1/l/I): 69 bits al azar. */
    private static function newToken(): string
    {
        $token = '';
        for ($i = 0; $i < self::TOKEN_LENGTH; $i++) {
            $token .= self::TOKEN_ALPHABET[random_int(0, strlen(self::TOKEN_ALPHABET) - 1)];
        }

        return $token;
    }

    // =================================================================
    // Abrir
    // =================================================================

    /**
     * Un enlace que sigue valiendo, con los nombres de sus ejercicios.
     *
     * @return array<string, mixed>|null
     */
    public static function findActive(string $token): ?array
    {
        if (preg_match('/^[A-Za-z0-9]{' . self::TOKEN_LENGTH . '}$/', $token) !== 1) {
            return null;
        }

        $link = Database::fetch(
            'SELECT l.*, u.name AS owner_name
             FROM workout_links l
             INNER JOIN users u ON u.id = l.user_id
             WHERE l.token = ? AND l.expires_at > NOW() AND u.is_active = 1
             LIMIT 1',
            [$token]
        );

        if ($link === null) {
            return null;
        }

        $payload = json_decode((string) $link['payload'], true);
        $items   = is_array($payload['exercises'] ?? null) ? $payload['exercises'] : [];
        $ids     = array_map(static fn (array $i): int => (int) $i['exercise_id'], $items);
        $known   = [];

        if ($ids !== []) {
            foreach (Database::fetchAll(
                'SELECT id, name, muscle_group, equipment FROM exercises
                 WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
                $ids
            ) as $row) {
                $known[(int) $row['id']] = $row;
            }
        }

        // Si un ejercicio suyo ya no existe, se enseña lo demás.
        $link['exercises'] = [];
        foreach ($items as $item) {
            $exercise = $known[(int) $item['exercise_id']] ?? null;
            if ($exercise !== null) {
                $link['exercises'][] = $item + [
                    'name'         => $exercise['name'],
                    'muscle_group' => $exercise['muscle_group'],
                    'equipment'    => $exercise['equipment'],
                ];
            }
        }

        if ($link['exercises'] === []) {
            return null;
        }

        $link['name']       = (string) $payload['name'];
        $link['first_name'] = self::firstName((string) $link['owner_name']);
        $link['shown_name'] = (int) $link['show_name'] === 1 ? $link['first_name'] : '';
        unset($link['owner_name']);

        return $link;
    }

    /** «Lucía Pérez» → «Lucía». */
    public static function firstName(string $name): string
    {
        return (string) (preg_split('/\s+/u', trim($name))[0] ?? '');
    }

    /** «Día C · Pierna · 6 ejercicios» */
    public static function headline(array $link): string
    {
        return $link['name'] . ' · ' . plural(count($link['exercises']), 'ejercicio', 'ejercicios');
    }

    // =================================================================
    // Copiar en la cuenta de quien lo abre
    // =================================================================

    /**
     * Su copia de este entreno, como rutina de un día. Si ya la tenía (y
     * el original no ha cambiado) devuelve la misma.
     *
     * @param bool $activate true = «Guardar en mis rutinas»: Inicio se la
     *                       propondrá. Con false solo se activa si no usa
     *                       ninguna otra, para no cambiarle lo que le toca.
     * @return array{routine_id:int, day_id:int}
     */
    public static function copyTo(array $link, int $userId, bool $activate): array
    {
        $hash = sha1((string) $link['payload']);
        $copy = Database::fetch(
            'SELECT c.routine_id, c.payload_hash, d.id AS day_id
             FROM workout_link_copies c
             INNER JOIN routine_days d      ON d.routine_id = c.routine_id
             INNER JOIN routine_exercises x ON x.routine_day_id = d.id
             WHERE c.link_id = ? AND c.user_id = ?
             ORDER BY d.day_order LIMIT 1',
            [$link['id'], $userId]
        );

        if ($copy !== null && $copy['payload_hash'] === $hash) {
            if ($activate) {
                Database::query('UPDATE routines SET is_active = 1 WHERE id = ? AND user_id = ?', [$copy['routine_id'], $userId]);
            }

            return ['routine_id' => (int) $copy['routine_id'], 'day_id' => (int) $copy['day_id']];
        }

        $usesAnother = Routine::activeForUser($userId) !== [];
        $exercises   = [];
        foreach ($link['exercises'] as $index => $item) {
            $exercises[] = $item + ['position' => $index + 1, 'notes' => null];
        }

        $name      = $link['name'] . ($link['shown_name'] !== '' ? ' (de ' . $link['shown_name'] . ')' : '');
        $routineId = Routine::cloneFor([
            'description'    => null,
            'exercise_notes' => false,
            'days'           => [['day_order' => 1, 'name' => $link['name'], 'notes' => null, 'exercises' => $exercises]],
        ], $userId, $name)['routine_id'];

        if (!$activate && $usesAnother) {
            Database::query('UPDATE routines SET is_active = 0 WHERE id = ?', [$routineId]);
        }

        Database::query(
            'INSERT INTO workout_link_copies (link_id, user_id, routine_id, payload_hash) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE routine_id = VALUES(routine_id), payload_hash = VALUES(payload_hash)',
            [$link['id'], $userId, $routineId, $hash]
        );

        return [
            'routine_id' => $routineId,
            'day_id'     => (int) Database::value('SELECT id FROM routine_days WHERE routine_id = ? LIMIT 1', [$routineId]),
        ];
    }

    /**
     * ¿Ese entreno es el que ha empezado desde este enlace?
     *
     * @param array<string, mixed> $session fila de workout_sessions
     */
    public static function isCopy(int $linkId, array $session): bool
    {
        return Database::value(
            'SELECT 1 FROM workout_link_copies c
             INNER JOIN routine_days d ON d.routine_id = c.routine_id
             WHERE c.link_id = ? AND c.user_id = ? AND d.id = ? LIMIT 1',
            [$linkId, $session['user_id'], $session['routine_day_id']]
        ) !== null;
    }

    // =================================================================
    // Gestionar
    // =================================================================

    public static function setShowName(int $id, int $userId, bool $show): void
    {
        Database::query('UPDATE workout_links SET show_name = ? WHERE id = ? AND user_id = ?', [$show ? 1 : 0, $id, $userId]);
    }

    /** Deja de compartir. Lo que ya se haya copiado alguien sigue siendo suyo. */
    public static function stop(int $id, int $userId): void
    {
        Database::query('DELETE FROM workout_links WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /** Borra los caducados. Lo llama el cron de trabajos. */
    public static function purgeExpired(): int
    {
        return Database::query('DELETE FROM workout_links WHERE expires_at <= NOW()')->rowCount();
    }
}

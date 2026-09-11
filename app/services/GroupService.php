<?php
/**
 * Fuerzalia - Grupos: unirse, tablón, ranking y retos (entrenador-y-grupos).
 *
 * Reglas de la casa:
 *   - Un grupo solo lo ve quien está dentro, y con la sesión iniciada.
 *   - Al ranking sale quien quiere: cada miembro puede quitarse.
 *   - Las tarjetas del tablón no copian nada; se pintan con los datos de
 *     quien publica y solo si de verdad son suyos.
 *   - Los retos de grupo son los retos de siempre (ChallengeService) con
 *     `group_id`: entran todos los miembros sin tener que aceptar nada.
 */

declare(strict_types=1);

final class GroupService
{
    // =================================================================
    // 1. Entrar y salir
    // =================================================================

    /**
     * Une a alguien a un grupo con el código del enlace de invitación.
     *
     * @return array{ok:bool, message:string, slug?:string}
     */
    public static function joinByCode(string $code, int $userId): array
    {
        $code  = strtolower(trim($code));
        $group = $code === '' ? null : Group::findByCode($code);

        if ($group === null) {
            return ['ok' => false, 'message' => 'Ese enlace de invitación no vale. Pídele a quien te invitó que te mande uno nuevo.'];
        }

        if ((string) $group['visibility'] !== 'link') {
            return ['ok' => false, 'message' => 'Este grupo no admite entrar por enlace. Pide a quien lo lleva que te dé de alta.'];
        }

        $groupId = (int) $group['id'];

        if (GroupMember::isMember($groupId, $userId)) {
            return ['ok' => true, 'message' => 'Ya estabas en «' . $group['name'] . '».', 'slug' => (string) $group['slug']];
        }

        if (GroupMember::countOf($groupId) >= Group::MAX_MIEMBROS) {
            return ['ok' => false, 'message' => 'Este grupo está lleno.'];
        }

        if (Group::countForUser($userId) >= Group::MAX_POR_USUARIO) {
            return ['ok' => false, 'message' => 'Ya estás en demasiados grupos. Sal de alguno antes de entrar en otro.'];
        }

        GroupMember::add($groupId, $userId, 'member');

        // Si el grupo tiene retos en marcha, entra también en ellos.
        ChallengeService::addMemberToGroupChallenges($groupId, $userId);

        return ['ok' => true, 'message' => 'Ya estás dentro de «' . $group['name'] . '».', 'slug' => (string) $group['slug']];
    }

    /**
     * El grupo, si quien pregunta es miembro. Es la única puerta: todas
     * las páginas de grupo pasan por aquí.
     *
     * @return array{group:array<string,mixed>, membership:array<string,mixed>}|null
     */
    public static function forMember(string $slug, int $userId): ?array
    {
        $group = Group::findBySlug($slug);

        if ($group === null) {
            return null;
        }

        $membership = GroupMember::of((int) $group['id'], $userId);

        if ($membership === null) {
            return null;
        }

        return ['group' => $group, 'membership' => $membership];
    }

    // =================================================================
    // 2. Tablón
    // =================================================================

    /**
     * Publica en el tablón comprobando que la tarjeta adjunta es de
     * quien publica.
     *
     * @return array{ok:bool, message:string}
     */
    public static function publish(int $groupId, int $userId, string $body, string $kind, ?int $attachedId): array
    {
        $body = trim($body);

        if (!in_array($kind, GroupPost::ADJUNTOS, true)) {
            $kind = 'none';
        }

        if ($kind === 'workout' || $kind === 'pr') {
            $attachedId = (int) $attachedId;

            if (!self::ownsAttachment($userId, $kind, $attachedId)) {
                return ['ok' => false, 'message' => 'Eso que quieres compartir no es tuyo o ya no existe.'];
            }
        } else {
            $attachedId = null;
        }

        if ($body === '' && $kind === 'none') {
            return ['ok' => false, 'message' => 'Escribe algo o comparte un entreno.'];
        }

        if (mb_strlen($body) > 1000) {
            return ['ok' => false, 'message' => 'El mensaje es demasiado largo (máximo 1.000 caracteres).'];
        }

        GroupPost::publish($groupId, $userId, $body, $kind, $attachedId);

        return ['ok' => true, 'message' => 'Publicado.'];
    }

    /** ¿Es suyo el entreno o el récord que quiere compartir? */
    public static function ownsAttachment(int $userId, string $kind, int $attachedId): bool
    {
        if ($attachedId <= 0) {
            return false;
        }

        $tabla = $kind === 'workout' ? 'workout_sessions' : 'personal_records';

        return Database::value(
            'SELECT id FROM `' . $tabla . '` WHERE id = ? AND user_id = ? LIMIT 1',
            [$attachedId, $userId]
        ) !== null;
    }

    /**
     * Datos de la tarjeta de una publicación, listos para pintar.
     *
     * @param array<string, mixed> $post
     * @return array<string, mixed>|null
     */
    public static function card(array $post): ?array
    {
        $kind = (string) $post['attached_kind'];

        if ($kind === 'none') {
            return null;
        }

        if ($kind === 'share_card') {
            $semana = self::weekSummary((int) $post['user_id']);

            return [
                'kind'  => 'share_card',
                'title' => 'Su semana',
                'lines' => [
                    plural($semana['entrenos'], 'entreno', 'entrenos'),
                    format_number($semana['volumen'], 0) . ' kg de volumen',
                    plural($semana['dias_comidas'], 'día con comidas', 'días con comidas'),
                ],
            ];
        }

        if ($kind === 'workout') {
            $session = Database::fetch(
                'SELECT s.id, s.user_id, s.session_date, s.title,
                        (SELECT COUNT(*) FROM workout_sets ws WHERE ws.session_id = s.id) AS sets_count,
                        (SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0) FROM workout_sets ws
                          WHERE ws.session_id = s.id) AS volume_kg
                 FROM workout_sessions s WHERE s.id = ? LIMIT 1',
                [(int) $post['attached_id']]
            );

            if ($session === null || (int) $session['user_id'] !== (int) $post['user_id']) {
                return null;
            }

            return [
                'kind'  => 'workout',
                'title' => trim((string) ($session['title'] ?? '')) !== '' ? (string) $session['title'] : 'Entreno',
                'lines' => [
                    format_date((string) $session['session_date']),
                    plural((int) $session['sets_count'], 'serie', 'series'),
                    format_number((float) $session['volume_kg'], 0) . ' kg de volumen',
                ],
            ];
        }

        $record = Database::fetch(
            'SELECT pr.id, pr.user_id, pr.kind, pr.value, pr.achieved_at, e.name AS exercise_name
             FROM personal_records pr
             INNER JOIN exercises e ON e.id = pr.exercise_id
             WHERE pr.id = ? LIMIT 1',
            [(int) $post['attached_id']]
        );

        if ($record === null || (int) $record['user_id'] !== (int) $post['user_id']) {
            return null;
        }

        return [
            'kind'  => 'pr',
            'title' => (string) $record['exercise_name'],
            'lines' => [
                PersonalRecord::kindLabel((string) $record['kind']),
                format_number((float) $record['value'], 1) . ' ' . PersonalRecord::kindUnit((string) $record['kind']),
                format_date(substr((string) $record['achieved_at'], 0, 10)),
            ],
        ];
    }

    /**
     * Lo que el usuario puede compartir en el tablón: sus últimos
     * entrenos y sus últimos récords.
     *
     * @return array{workouts:array<int, array<string,mixed>>, records:array<int, array<string,mixed>>}
     */
    public static function shareableFor(int $userId): array
    {
        return [
            'workouts' => Database::fetchAll(
                'SELECT id, session_date, title FROM workout_sessions
                 WHERE user_id = ? ORDER BY session_date DESC, id DESC LIMIT 10',
                [$userId]
            ),
            'records'  => Database::fetchAll(
                'SELECT pr.id, pr.kind, pr.value, pr.achieved_at, e.name AS exercise_name
                 FROM personal_records pr
                 INNER JOIN exercises e ON e.id = pr.exercise_id
                 WHERE pr.user_id = ? ORDER BY pr.id DESC LIMIT 10',
                [$userId]
            ),
        ];
    }

    // =================================================================
    // 3. Ranking privado del grupo
    // =================================================================

    /**
     * Ranking del mes en curso: entrenos y racha de cada miembro que
     * quiera salir. Quien se ha quitado no aparece ni con un hueco.
     *
     * @return array<int, array{user_id:int, name:string, entrenos:int, racha:int, rank:int}>
     */
    public static function monthlyRanking(int $groupId, ?string $today = null): array
    {
        $hoy    = $today ?? today();
        $desde  = date('Y-m-01', strtotime($hoy));
        $hasta  = date('Y-m-t', strtotime($hoy));

        $miembros = Database::fetchAll(
            'SELECT m.user_id, u.name
             FROM group_members m
             INNER JOIN users u ON u.id = m.user_id
             WHERE m.group_id = ? AND m.show_in_ranking = 1 AND u.is_active = 1',
            [$groupId]
        );

        if ($miembros === []) {
            return [];
        }

        $ids     = array_map(static fn (array $m): int => (int) $m['user_id'], $miembros);
        $huecos  = implode(',', array_fill(0, count($ids), '?'));

        $entrenos = [];

        foreach (Database::fetchAll(
            'SELECT user_id, COUNT(*) AS total FROM workout_sessions
             WHERE user_id IN (' . $huecos . ') AND session_date BETWEEN ? AND ?
             GROUP BY user_id',
            array_merge($ids, [$desde, $hasta])
        ) as $fila) {
            $entrenos[(int) $fila['user_id']] = (int) $fila['total'];
        }

        $rachas = self::streaks($ids, $hoy);
        $filas  = [];

        foreach ($miembros as $miembro) {
            $userId  = (int) $miembro['user_id'];
            $filas[] = [
                'user_id'  => $userId,
                'name'     => (string) $miembro['name'],
                'entrenos' => $entrenos[$userId] ?? 0,
                'racha'    => $rachas[$userId] ?? 0,
            ];
        }

        usort($filas, static function (array $a, array $b): int {
            return [$b['entrenos'], $b['racha'], $a['name']] <=> [$a['entrenos'], $a['racha'], $b['name']];
        });

        foreach ($filas as $i => $fila) {
            $filas[$i]['rank'] = $i + 1;
        }

        return $filas;
    }

    /**
     * Racha de días seguidos (entreno o comida apuntada) de varias
     * personas a la vez, en una sola consulta.
     *
     * @param int[] $userIds
     * @return array<int, int> user_id => días
     */
    private static function streaks(array $userIds, string $today): array
    {
        if ($userIds === []) {
            return [];
        }

        $huecos = implode(',', array_fill(0, count($userIds), '?'));

        $filas = Database::fetchAll(
            'SELECT DISTINCT user_id, session_date AS day FROM workout_sessions
              WHERE user_id IN (' . $huecos . ') AND session_date >= (? - INTERVAL 120 DAY)
             UNION
             SELECT DISTINCT user_id, entry_date AS day FROM meal_entries
              WHERE user_id IN (' . $huecos . ') AND entry_date >= (? - INTERVAL 120 DAY)',
            array_merge($userIds, [$today], $userIds, [$today])
        );

        $dias = [];

        foreach ($filas as $fila) {
            $dias[(int) $fila['user_id']][(string) $fila['day']] = true;
        }

        $rachas = [];

        foreach ($userIds as $userId) {
            $suyos = $dias[$userId] ?? [];
            $ayer  = date('Y-m-d', strtotime($today . ' -1 day'));
            $cursor = isset($suyos[$today]) ? $today : $ayer;
            $racha  = 0;

            while (isset($suyos[$cursor]) && $racha < 120) {
                $racha++;
                $cursor = date('Y-m-d', strtotime($cursor . ' -1 day'));
            }

            $rachas[$userId] = $racha;
        }

        return $rachas;
    }

    /** Resumen de los últimos 7 días de alguien (tarjeta «Su semana»). */
    private static function weekSummary(int $userId): array
    {
        $desde = date('Y-m-d', strtotime('-6 days'));

        return [
            'entrenos'     => (int) Database::value(
                'SELECT COUNT(*) FROM workout_sessions WHERE user_id = ? AND session_date >= ?',
                [$userId, $desde]
            ),
            'volumen'      => (float) Database::value(
                'SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0)
                 FROM workout_sets ws
                 INNER JOIN workout_sessions s ON s.id = ws.session_id
                 WHERE s.user_id = ? AND s.session_date >= ?',
                [$userId, $desde]
            ),
            'dias_comidas' => (int) Database::value(
                'SELECT COUNT(DISTINCT entry_date) FROM meal_entries WHERE user_id = ? AND entry_date >= ?',
                [$userId, $desde]
            ),
        ];
    }

    // =================================================================
    // 4. Retos de grupo
    // =================================================================

    /**
     * Retos del grupo, con cuántos participan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function challengesOf(int $groupId): array
    {
        return Database::fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM challenge_participants cp
                           WHERE cp.challenge_id = c.id AND cp.status = 'accepted') AS accepted_count
             FROM challenges c
             WHERE c.group_id = ?
             ORDER BY c.ends_on DESC, c.id DESC",
            [$groupId]
        );
    }
}

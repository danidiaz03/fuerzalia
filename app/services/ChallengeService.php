<?php
/**
 * Fuerzalia - Retos con amigos: plantillas, ranking y avisos.
 *
 * El ranking (progress()) se calcula siempre al vuelo a partir de los
 * datos reales de cada participante en el periodo del reto: no se guarda
 * ningún número intermedio, así que nunca puede quedar desactualizado.
 * Lo único que se persiste es `last_rank`, y solo para poder avisar por
 * push cuando alguien te adelanta (ver checkRankChanges(), llamado una
 * vez al día desde database/cron/avisos.php).
 */

declare(strict_types=1);

final class ChallengeService
{
    /** Plantillas rápidas para crear un reto sin pensar los números. */
    public const TEMPLATES = [
        [
            'key'   => 'entrenos_20_30',
            'title' => '20 entrenos en 30 días',
            'kind'  => 'workouts',
            'goal'  => 20,
            'days'  => 30,
        ],
        [
            'key'   => 'comidas_14_seguidos',
            'title' => 'Registrar comidas 14 días seguidos',
            'kind'  => 'meals_logged',
            'goal'  => 14,
            'days'  => 14,
        ],
        [
            'key'   => 'volumen_50000',
            'title' => '50.000 kg de volumen en un mes',
            'kind'  => 'volume_kg',
            'goal'  => 50000,
            'days'  => 30,
        ],
    ];

    /**
     * Crea un reto y lo invita a los amigos indicados (deben ser amigos
     * aceptados del creador: se filtra aquí, no solo en la vista).
     *
     * @param int[] $friendIds
     * @return int ID del reto creado
     */
    public static function createWithInvites(
        int $ownerId,
        string $title,
        string $kind,
        int $goal,
        string $startsOn,
        string $endsOn,
        array $friendIds
    ): int {
        return Database::transaction(static function () use ($ownerId, $title, $kind, $goal, $startsOn, $endsOn, $friendIds): int {
            $challengeId = Challenge::createFor($ownerId, $title, $kind, $goal, $startsOn, $endsOn);

            ChallengeParticipant::addOwner($challengeId, $ownerId);

            foreach (array_unique($friendIds) as $friendId) {
                if ($friendId === $ownerId || !Friendship::areFriends($ownerId, $friendId)) {
                    continue;
                }

                ChallengeParticipant::invite($challengeId, $friendId);
            }

            return $challengeId;
        });
    }

    /**
     * Ranking de un reto: participantes aceptados ordenados por progreso,
     * con su valor real, el porcentaje conseguido y su puesto.
     *
     * @return array<int, array{participant_id:int, user_id:int, name:string, value:float, percent:int, rank:int}>
     */
    public static function progress(array $challenge): array
    {
        $participants = ChallengeParticipant::acceptedOf((int) $challenge['id']);
        $rows = [];

        foreach ($participants as $participant) {
            $value = self::valueFor(
                (int) $participant['user_id'],
                (string) $challenge['kind'],
                (string) $challenge['starts_on'],
                (string) $challenge['ends_on']
            );

            $rows[] = [
                'participant_id' => (int) $participant['id'],
                'user_id'        => (int) $participant['user_id'],
                'name'           => (string) $participant['name'],
                'value'          => $value,
                'percent'        => (int) min(100, round($value / max(1, (int) $challenge['goal']) * 100)),
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $b['value'] <=> $a['value']);

        foreach ($rows as $index => $row) {
            $rows[$index]['rank'] = $index + 1;
        }

        return $rows;
    }

    /** Días que quedan hasta que termine el reto (0 si ya ha terminado o termina hoy). */
    public static function daysLeft(array $challenge): int
    {
        $days = (int) floor((strtotime((string) $challenge['ends_on']) - strtotime(today())) / 86400);

        return max(0, $days);
    }

    /** ¿Ha terminado ya el periodo del reto? */
    public static function isFinished(array $challenge): bool
    {
        return (string) $challenge['ends_on'] < today();
    }

    /**
     * Ganador de un reto ya calculado con progress(): el primero del
     * ranking, o null si no hay participantes aceptados o nadie ha
     * registrado nada todavía.
     */
    public static function winnerOf(array $ranking): ?array
    {
        if ($ranking === [] || (float) $ranking[0]['value'] <= 0) {
            return null;
        }

        return $ranking[0];
    }

    /**
     * Resumen para la tarjeta compacta del inicio: retos activos del
     * usuario y, del primero, su puesto actual.
     *
     * @return array{count:int, first:array<string, mixed>|null, myRank:int|null}
     */
    public static function activeSummaryFor(int $userId): array
    {
        $active = array_values(array_filter(
            Challenge::forUser($userId),
            static fn (array $c): bool => $c['my_status'] === 'accepted'
                && $c['starts_on'] <= today() && $c['ends_on'] >= today()
        ));

        if ($active === []) {
            return ['count' => 0, 'first' => null, 'myRank' => null];
        }

        $first   = $active[0];
        $ranking = self::progress($first);
        $myRank  = null;

        foreach ($ranking as $row) {
            if ($row['user_id'] === $userId) {
                $myRank = $row['rank'];
                break;
            }
        }

        return ['count' => count($active), 'first' => $first, 'myRank' => $myRank];
    }

    // =================================================================
    // Cron diario (database/cron/avisos.php)
    // =================================================================

    /**
     * Revisa, una vez al día por participante, si alguien le ha adelantado
     * en el ranking desde la última vez, y envía el push si es así.
     * También otorga el logro «Primer reto ganado» a quien haya terminado
     * primero un reto que acabase ayer o anteayer.
     *
     * @return array{avisos:int, ganadores:int}
     */
    public static function runDailyChecks(): array
    {
        $hoy      = today();
        $avisos   = 0;
        $ganadores = 0;

        foreach (Challenge::activeIds() as $challengeId) {
            $challenge = Challenge::find($challengeId);

            if ($challenge === null) {
                continue;
            }

            $ranking = self::progress($challenge);

            foreach ($ranking as $row) {
                $participant = ChallengeParticipant::of($challengeId, $row['user_id']);

                if ($participant === null || (string) ($participant['last_rank_checked_on'] ?? '') === $hoy) {
                    continue;
                }

                $previousRank = $participant['last_rank'] !== null ? (int) $participant['last_rank'] : null;

                if ($previousRank !== null && $row['rank'] > $previousRank) {
                    PushService::sendToUser($row['user_id'], [
                        'title' => 'Te han adelantado en «' . $challenge['title'] . '»',
                        'body'  => 'Ahora vas el ' . $row['rank'] . 'º. Toca para ver el ranking.',
                        'url'   => '/retos',
                        'tag'   => 'fuerzalia-reto-' . $challengeId,
                    ]);
                    $avisos++;
                }

                ChallengeParticipant::updateRank((int) $participant['id'], $row['rank'], $hoy);
            }
        }

        foreach (Challenge::recentlyFinished(3) as $challenge) {
            $ranking = self::progress($challenge);
            $winner  = self::winnerOf($ranking);

            if ($winner === null) {
                continue;
            }

            $newly = AchievementService::check((int) $winner['user_id'], 'challenge_won');

            if ($newly !== []) {
                $ganadores++;
            }
        }

        return ['avisos' => $avisos, 'ganadores' => $ganadores];
    }

    // =================================================================
    // Cálculo del progreso real por tipo de reto
    // =================================================================

    private static function valueFor(int $userId, string $kind, string $from, string $to): float
    {
        // El reto no cuenta días futuros: si aún no han pasado, no hay
        // datos que registrar en ellos.
        $to = min($to, today());

        if ($to < $from) {
            return 0.0;
        }

        return match ($kind) {
            'workouts'     => (float) Database::value(
                'SELECT COUNT(*) FROM workout_sessions WHERE user_id = ? AND is_demo = 0 AND session_date BETWEEN ? AND ?',
                [$userId, $from, $to]
            ),
            'sets' => (float) Database::value(
                'SELECT COUNT(*) FROM workout_sets ws
                 INNER JOIN workout_sessions s ON s.id = ws.session_id AND s.is_demo = 0
                 WHERE ws.user_id = ? AND ws.is_warmup = 0 AND s.session_date BETWEEN ? AND ?',
                [$userId, $from, $to]
            ),
            'volume_kg' => (float) Database::value(
                'SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0) FROM workout_sets ws
                 INNER JOIN workout_sessions s ON s.id = ws.session_id AND s.is_demo = 0
                 WHERE ws.user_id = ? AND ws.is_warmup = 0 AND s.session_date BETWEEN ? AND ?',
                [$userId, $from, $to]
            ),
            'meals_logged' => (float) Database::value(
                'SELECT COUNT(DISTINCT entry_date) FROM meal_entries
                 WHERE user_id = ? AND is_demo = 0 AND entry_date BETWEEN ? AND ?',
                [$userId, $from, $to]
            ),
            'weight_logs' => (float) Database::value(
                'SELECT COUNT(*) FROM body_weights WHERE user_id = ? AND is_demo = 0 AND measured_on BETWEEN ? AND ?',
                [$userId, $from, $to]
            ),
            'streak_days' => (float) self::longestStreak($userId, $from, $to),
            default        => 0.0,
        };
    }

    /**
     * Racha más larga de días seguidos (entreno o comida registrados)
     * dentro del periodo del reto.
     */
    private static function longestStreak(int $userId, string $from, string $to): int
    {
        $rows = Database::fetchAll(
            'SELECT DISTINCT session_date AS day FROM workout_sessions
              WHERE user_id = ? AND is_demo = 0 AND session_date BETWEEN ? AND ?
             UNION
             SELECT DISTINCT entry_date AS day FROM meal_entries
              WHERE user_id = ? AND is_demo = 0 AND entry_date BETWEEN ? AND ?',
            [$userId, $from, $to, $userId, $from, $to]
        );

        if ($rows === []) {
            return 0;
        }

        $days = [];
        foreach ($rows as $row) {
            $days[(string) $row['day']] = true;
        }

        $best    = 0;
        $current = 0;
        $cursor  = strtotime($from);
        $end     = strtotime($to);

        while ($cursor <= $end) {
            $date = date('Y-m-d', $cursor);

            if (isset($days[$date])) {
                $current++;
                $best = max($best, $current);
            } else {
                $current = 0;
            }

            $cursor = strtotime('+1 day', $cursor);
        }

        return $best;
    }

    // =================================================================
    // entrenador-y-grupos: retos de grupo
    //
    // Es el reto de siempre, con `group_id`. La diferencia es que no hay
    // invitaciones que aceptar: entran todos los miembros del grupo de
    // una vez, porque para eso se han metido en el grupo.
    // =================================================================

    /**
     * Crea un reto para todo un grupo. Quien lo crea tiene que ser
     * miembro (lo comprueba el controlador).
     *
     * @return int ID del reto creado
     */
    public static function createForGroup(
        int $groupId,
        int $ownerId,
        string $title,
        string $kind,
        int $goal,
        string $startsOn,
        string $endsOn
    ): int {
        return Database::transaction(static function () use ($groupId, $ownerId, $title, $kind, $goal, $startsOn, $endsOn): int {
            $challengeId = Database::insert('challenges', [
                'owner_id'  => $ownerId,
                'group_id'  => $groupId,
                'title'     => mb_substr(trim($title), 0, 150),
                'kind'      => $kind,
                'goal'      => max(1, $goal),
                'starts_on' => $startsOn,
                'ends_on'   => $endsOn,
            ]);

            foreach (GroupMember::idsOf($groupId) as $memberId) {
                Database::query(
                    "INSERT INTO challenge_participants (challenge_id, user_id, status, joined_at)
                     VALUES (?, ?, 'accepted', NOW())
                     ON DUPLICATE KEY UPDATE status = 'accepted'",
                    [$challengeId, $memberId]
                );
            }

            return $challengeId;
        });
    }

    /**
     * Mete en los retos de grupo en marcha a alguien que acaba de
     * entrar en el grupo, para que no se quede fuera a medias.
     */
    public static function addMemberToGroupChallenges(int $groupId, int $userId): void
    {
        $retos = Database::fetchAll(
            'SELECT id FROM challenges WHERE group_id = ? AND ends_on >= CURDATE()',
            [$groupId]
        );

        foreach ($retos as $reto) {
            Database::query(
                "INSERT INTO challenge_participants (challenge_id, user_id, status, joined_at)
                 VALUES (?, ?, 'accepted', NOW())
                 ON DUPLICATE KEY UPDATE id = id",
                [(int) $reto['id'], $userId]
            );
        }
    }
}

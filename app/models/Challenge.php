<?php
/**
 * Fuerzalia - Retos con amigos: la ficha del reto.
 *
 * El ranking real no se guarda aquí: lo calcula ChallengeService::progress()
 * al vuelo, a partir de los datos reales de cada participante entre
 * `starts_on` y `ends_on`. Esta clase solo guarda el reto y resuelve las
 * consultas de listado.
 */

declare(strict_types=1);

final class Challenge extends Model
{
    protected static string $table = 'challenges';

    /** Tipos de meta admitidos y su etiqueta para la interfaz. */
    public const KINDS = [
        'workouts'     => 'Entrenos completados',
        'sets'         => 'Series registradas',
        'volume_kg'    => 'Kilos de volumen levantado',
        'meals_logged' => 'Días con comidas registradas',
        'weight_logs'  => 'Pesajes registrados',
        'streak_days'  => 'Días seguidos de racha',
    ];

    /** Unidad corta para mostrar junto al número (ranking, barra de progreso...). */
    public const UNITS = [
        'workouts'     => 'entrenos',
        'sets'         => 'series',
        'volume_kg'    => 'kg',
        'meals_logged' => 'días',
        'weight_logs'  => 'pesajes',
        'streak_days'  => 'días',
    ];

    /**
     * Crea un reto vacío (sin participantes) y devuelve su ID.
     */
    public static function createFor(
        int $ownerId,
        string $title,
        string $kind,
        int $goal,
        string $startsOn,
        string $endsOn
    ): int {
        return Database::insert('challenges', [
            'owner_id'  => $ownerId,
            'title'     => mb_substr(trim($title), 0, 150),
            'kind'      => $kind,
            'goal'      => max(1, $goal),
            'starts_on' => $startsOn,
            'ends_on'   => $endsOn,
        ]);
    }

    /**
     * Retos en los que participa el usuario (como dueño o invitado),
     * con su propio estado de participación. Más recientes primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT c.*, cp.status AS my_status, cp.id AS participant_id, o.name AS owner_name,
                    (c.owner_id = ?) AS is_owner,
                    (SELECT COUNT(*) FROM challenge_participants cp2
                      WHERE cp2.challenge_id = c.id AND cp2.status = \'accepted\') AS accepted_count
             FROM challenges c
             INNER JOIN challenge_participants cp ON cp.challenge_id = c.id AND cp.user_id = ?
             INNER JOIN users o ON o.id = c.owner_id
             ORDER BY c.ends_on DESC, c.id DESC',
            [$userId, $userId]
        );
    }

    /** Reto con su lista de participantes (independientemente del estado). */
    public static function withParticipants(int $id): ?array
    {
        $challenge = self::find($id);

        if ($challenge === null) {
            return null;
        }

        $challenge['participants'] = Database::fetchAll(
            'SELECT cp.*, u.name
             FROM challenge_participants cp
             INNER JOIN users u ON u.id = cp.user_id
             WHERE cp.challenge_id = ?
             ORDER BY cp.status ASC, u.name ASC',
            [$id]
        );

        return $challenge;
    }

    /** ¿Pertenece este reto a este usuario (dueño o participante, en el estado que sea)? */
    public static function involves(int $challengeId, int $userId): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM challenge_participants WHERE challenge_id = ? AND user_id = ?',
            [$challengeId, $userId]
        ) > 0;
    }

    /** Retos activos ahora mismo (para el cron y la tarjeta del inicio). */
    public static function activeIds(): array
    {
        return array_map(
            static fn (array $row): int => (int) $row['id'],
            Database::fetchAll(
                "SELECT id FROM challenges WHERE starts_on <= CURDATE() AND ends_on >= CURDATE()"
            )
        );
    }

    /** Retos que han terminado en los últimos días (para el logro del ganador). */
    public static function recentlyFinished(int $withinDays = 3): array
    {
        return Database::fetchAll(
            'SELECT * FROM challenges WHERE ends_on < CURDATE() AND ends_on >= (CURDATE() - INTERVAL ? DAY)',
            [$withinDays]
        );
    }
}

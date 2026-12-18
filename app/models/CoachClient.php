<?php
/**
 * Fuerzalia - Relación entre un entrenador y sus clientes.
 *
 * El entrenador invita por email; el cliente acepta desde su pantalla de
 * inicio, y desde ese momento el entrenador puede VER (nunca editar) sus
 * entrenos, sus comidas, su peso y su adherencia. El cliente corta la
 * relación cuando quiera desde Perfil > Privacidad.
 *
 * Todo lo que lee el entrenador pasa por aquí, y todas las consultas
 * exigen status = 'active': revocar corta el acceso de inmediato aunque
 * el entrenador tuviera la ficha abierta en otra pestaña.
 */

declare(strict_types=1);

final class CoachClient extends Model
{
    protected static string $table = 'coach_clients';

    /** Clientes que puede tener un entrenador a la vez (invitados incluidos). */
    private const MAX_CLIENTES = 100;

    /**
     * Lo que el cliente decide compartir (alta de entrenador): columna =>
     * [título, explicación]. Se respeta en todo lo que lee el entrenador
     * (CoachService::adherence y dossier, fotos del check-in).
     */
    public const COMPARTIR = [
        'share_workouts' => ['Entrenos', 'Series, kilos y récords'],
        'share_meals'    => ['Comidas', 'Tu diario y tus calorías'],
        'share_body'     => ['Peso y medidas', 'Para ver tu evolución'],
        'share_photos'   => ['Fotos de progreso', 'Solo las que envíes en el check-in'],
    ];

    /** Lo que se propone marcado al aceptar. */
    public const COMPARTIR_POR_DEFECTO = [
        'share_workouts' => 1,
        'share_meals'    => 1,
        'share_body'     => 1,
        'share_photos'   => 0,
    ];

    /**
     * Los permisos de una fila de relación como booleanos. Si la fila no
     * los trae (consulta antigua), no se comparte nada.
     *
     * @param array<string, mixed>|null $relation
     * @return array{share_workouts:bool, share_meals:bool, share_body:bool, share_photos:bool}
     */
    public static function shares(?array $relation): array
    {
        $out = [];

        foreach (array_keys(self::COMPARTIR) as $col) {
            $out[$col] = $relation !== null && (int) ($relation[$col] ?? 0) === 1;
        }

        return $out;
    }

    /**
     * Normaliza lo que llega de un formulario de casillas.
     *
     * @param array<string, mixed> $input
     * @return array<string, int>
     */
    public static function sharesFromInput(array $input): array
    {
        $out = [];

        foreach (array_keys(self::COMPARTIR) as $col) {
            $out[$col] = !empty($input[$col]) ? 1 : 0;
        }

        return $out;
    }

    // =================================================================
    // Consultas de control de acceso
    // =================================================================

    /**
     * Relación entre estas dos personas, en la dirección entrenador -> cliente.
     *
     * @return array<string, mixed>|null
     */
    public static function between(int $coachId, int $clientId): ?array
    {
        return Database::fetch(
            'SELECT * FROM coach_clients WHERE coach_id = ? AND client_id = ? LIMIT 1',
            [$coachId, $clientId]
        );
    }

    /** ¿Está esta persona entrenando activamente a esta otra? */
    public static function isCoachOf(int $coachId, int $clientId): bool
    {
        if ($coachId === $clientId) {
            return false;
        }

        return Database::value(
            "SELECT cc.id FROM coach_clients cc
             INNER JOIN users u ON u.id = cc.client_id
             WHERE cc.coach_id = ? AND cc.client_id = ? AND cc.status = 'active'
               AND u.is_active = 1
             LIMIT 1",
            [$coachId, $clientId]
        ) !== null;
    }

    // =================================================================
    // Lo que ve el entrenador
    // =================================================================

    /**
     * Clientes de un entrenador (activos y pendientes de aceptar).
     *
     * A propósito NO se trae el email: el entrenador ya lo conocía
     * (lo escribió al invitar) y no hace falta repetirlo por pantalla.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function clientsOf(int $coachId): array
    {
        return Database::fetchAll(
            "SELECT cc.id, cc.status, cc.invited_at, cc.accepted_at, cc.notes,
                    cc.share_workouts, cc.share_meals, cc.share_body, cc.share_photos,
                    u.id AS client_id, u.name
             FROM coach_clients cc
             INNER JOIN users u ON u.id = cc.client_id
             WHERE cc.coach_id = ? AND cc.status IN ('pending','active') AND u.is_active = 1
             ORDER BY (cc.status = 'active') DESC, u.name ASC",
            [$coachId]
        );
    }

    /**
     * Ficha de un cliente concreto, si sigue siendo cliente de este entrenador.
     *
     * @return array<string, mixed>|null
     */
    public static function clientOf(int $coachId, int $clientId): ?array
    {
        return Database::fetch(
            "SELECT cc.id, cc.status, cc.invited_at, cc.accepted_at, cc.notes,
                    cc.share_workouts, cc.share_meals, cc.share_body, cc.share_photos,
                    u.id AS client_id, u.name
             FROM coach_clients cc
             INNER JOIN users u ON u.id = cc.client_id
             WHERE cc.coach_id = ? AND cc.client_id = ? AND cc.status = 'active'
               AND u.is_active = 1
             LIMIT 1",
            [$coachId, $clientId]
        );
    }

    // =================================================================
    // Lo que ve el cliente
    // =================================================================

    /**
     * Invitaciones que este usuario tiene sin contestar (aviso en su inicio).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function pendingInvitesFor(int $clientId): array
    {
        return Database::fetchAll(
            "SELECT cc.id, cc.invited_at, u.id AS coach_id, u.name AS coach_name
             FROM coach_clients cc
             INNER JOIN users u ON u.id = cc.coach_id
             WHERE cc.client_id = ? AND cc.status = 'pending' AND u.is_active = 1
             ORDER BY cc.invited_at DESC",
            [$clientId]
        );
    }

    /**
     * Entrenadores que ven ahora mismo los datos de este usuario.
     * Es la lista de Perfil > Privacidad, donde puede revocar.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function coachesOf(int $clientId): array
    {
        return Database::fetchAll(
            "SELECT cc.id, cc.accepted_at, cc.share_workouts, cc.share_meals, cc.share_body, cc.share_photos,
                    u.id AS coach_id, u.name AS coach_name
             FROM coach_clients cc
             INNER JOIN users u ON u.id = cc.coach_id
             WHERE cc.client_id = ? AND cc.status = 'active' AND u.is_active = 1
             ORDER BY cc.accepted_at DESC",
            [$clientId]
        );
    }

    // =================================================================
    // Acciones
    // =================================================================

    /**
     * Invita a un cliente por su email. La cuenta tiene que existir ya:
     * Fuerzalia no manda invitaciones a desconocidos.
     *
     * @return array{ok:bool, message:string}
     */
    public static function invite(int $coachId, string $email): array
    {
        if (self::countFor($coachId) >= self::MAX_CLIENTES) {
            return [
                'ok'      => false,
                'message' => 'Has llegado al máximo de clientes. Cierra alguna relación antes de invitar a más.',
            ];
        }

        $client = User::findByEmail($email);

        if ($client === null || (int) $client['is_active'] !== 1) {
            return [
                'ok'      => false,
                'message' => 'No hay ninguna cuenta de Fuerzalia con ese email. Pídele que se registre primero.',
            ];
        }

        $clientId = (int) $client['id'];

        if ($clientId === $coachId) {
            return ['ok' => false, 'message' => 'Ese eres tú.'];
        }

        $existing = self::between($coachId, $clientId);

        if ($existing !== null) {
            if ($existing['status'] === 'pending') {
                return ['ok' => true, 'message' => 'Ya le habías invitado. Le sigue esperando la invitación en su inicio.'];
            }

            if ($existing['status'] === 'active') {
                return ['ok' => true, 'message' => 'Ya es cliente tuyo.'];
            }

            // Relación cerrada: se reabre como una invitación nueva.
            Database::query(
                "UPDATE coach_clients
                 SET status = 'pending', invited_at = NOW(), accepted_at = NULL
                 WHERE id = ?",
                [(int) $existing['id']]
            );

            return ['ok' => true, 'message' => 'Invitación enviada. Tiene que aceptarla desde su pantalla de inicio.'];
        }

        Database::insert('coach_clients', [
            'coach_id'  => $coachId,
            'client_id' => $clientId,
            'status'    => 'pending',
        ]);

        return ['ok' => true, 'message' => 'Invitación enviada. Tiene que aceptarla desde su pantalla de inicio.'];
    }

    /** El cliente acepta la invitación. Solo puede hacerlo él. */
    public static function accept(int $id, int $clientId): bool
    {
        return Database::query(
            "UPDATE coach_clients
             SET status = 'active', accepted_at = NOW()
             WHERE id = ? AND client_id = ? AND status = 'pending'",
            [$id, $clientId]
        )->rowCount() > 0;
    }

    /**
     * El cliente rechaza la invitación. Se borra la fila para que el
     * entrenador pueda volver a intentarlo si hubo un malentendido.
     */
    public static function decline(int $id, int $clientId): bool
    {
        return Database::query(
            "DELETE FROM coach_clients WHERE id = ? AND client_id = ? AND status = 'pending'",
            [$id, $clientId]
        )->rowCount() > 0;
    }

    /**
     * El cliente acepta a un entrenador desde su enlace (/e/{slug}),
     * eligiendo qué le deja ver. Sirve igual si había una invitación
     * pendiente, si la relación se cortó antes o si ya era cliente (en
     * ese caso solo cambia lo que comparte).
     *
     * @param array<string, int> $shares
     * @return array{ok:bool, message:string, id?:int}
     */
    public static function acceptWithShares(int $coachId, int $clientId, array $shares): array
    {
        if ($coachId === $clientId) {
            return ['ok' => false, 'message' => 'No puedes ser tu propio cliente.'];
        }

        $shares   = self::sharesFromInput($shares);
        $existing = self::between($coachId, $clientId);

        if ($existing === null) {
            if (self::countFor($coachId) >= self::MAX_CLIENTES) {
                return ['ok' => false, 'message' => 'Este entrenador no admite más clientes ahora mismo.'];
            }

            $id = Database::insert('coach_clients', array_merge([
                'coach_id'    => $coachId,
                'client_id'   => $clientId,
                'status'      => 'active',
                'accepted_at' => date('Y-m-d H:i:s'),
            ], $shares));

            return ['ok' => true, 'message' => 'Aceptado.', 'id' => $id];
        }

        $sets = ['status = \'active\''];
        $vals = [];

        if ((string) $existing['status'] !== 'active') {
            $sets[] = 'accepted_at = NOW()';
        }

        foreach ($shares as $col => $val) {
            $sets[] = $col . ' = ?';
            $vals[] = $val;
        }

        $vals[] = (int) $existing['id'];

        Database::query('UPDATE coach_clients SET ' . implode(', ', $sets) . ' WHERE id = ?', $vals);

        return ['ok' => true, 'message' => 'Aceptado.', 'id' => (int) $existing['id']];
    }

    /**
     * El cliente cambia lo que comparte con un entrenador.
     *
     * @param array<string, mixed> $input
     */
    public static function updateShares(int $relationId, int $clientId, array $input): bool
    {
        $shares = self::sharesFromInput($input);

        return Database::query(
            "UPDATE coach_clients
             SET share_workouts = ?, share_meals = ?, share_body = ?, share_photos = ?
             WHERE id = ? AND client_id = ? AND status = 'active'",
            [$shares['share_workouts'], $shares['share_meals'], $shares['share_body'], $shares['share_photos'], $relationId, $clientId]
        )->rowCount() >= 0;
    }

    /**
     * Corta la relación. Puede hacerlo cualquiera de los dos: el cliente
     * desde Perfil > Privacidad y el entrenador desde su lista.
     *
     * Las rutinas y los planes ya asignados no se tocan: son copias del
     * cliente y a partir de ahora nadie más las ve.
     */
    public static function end(int $id, int $userId): bool
    {
        return Database::query(
            "UPDATE coach_clients
             SET status = 'ended', accepted_at = accepted_at
             WHERE id = ? AND (client_id = ? OR coach_id = ?) AND status IN ('pending','active')",
            [$id, $userId, $userId]
        )->rowCount() > 0;
    }

    /** Guarda las notas privadas del entrenador sobre un cliente. */
    public static function saveNotes(int $coachId, int $clientId, string $notes): bool
    {
        $notes = mb_substr(trim($notes), 0, 2000);

        return Database::query(
            "UPDATE coach_clients SET notes = ?
             WHERE coach_id = ? AND client_id = ? AND status = 'active'",
            [$notes === '' ? null : $notes, $coachId, $clientId]
        )->rowCount() >= 0;
    }

    /** Relaciones vivas de un entrenador (activas o pendientes). */
    public static function countFor(int $coachId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM coach_clients
             WHERE coach_id = ? AND status IN ('pending','active')",
            [$coachId]
        );
    }

    /** Invitaciones sin contestar de un usuario (aviso del menú). */
    public static function pendingCountFor(int $clientId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM coach_clients cc
             INNER JOIN users u ON u.id = cc.coach_id
             WHERE cc.client_id = ? AND cc.status = 'pending' AND u.is_active = 1",
            [$clientId]
        );
    }
}

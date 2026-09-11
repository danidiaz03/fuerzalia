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
            "SELECT cc.id, cc.accepted_at, u.id AS coach_id, u.name AS coach_name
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

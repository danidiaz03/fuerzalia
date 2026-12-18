<?php
/**
 * Fuerzalia - Invitaciones por email de un entrenador (alta de entrenador).
 *
 * Una fila por email y entrenador. Sirve también para quien todavía no
 * tiene cuenta: el correo lleva el enlace /e/{slug} y, cuando esa persona
 * acepta (con la cuenta que sea del mismo email), la invitación se marca
 * como aceptada y desaparece de «Invitaciones sin aceptar».
 */

declare(strict_types=1);

final class CoachInvite extends Model
{
    protected static string $table = 'coach_invites';

    /** Invitaciones vivas que puede tener un entrenador. */
    public const MAX_PENDIENTES = 100;

    /** Reenvíos por invitación, para que nadie lo use para dar la lata. */
    public const MAX_ENVIOS = 5;

    /**
     * Guarda (o reabre) la invitación. Devuelve su id, o null si ya no
     * se admiten más.
     */
    public static function record(int $coachId, string $email): ?int
    {
        $email    = mb_strtolower(trim($email));
        $existing = Database::fetch(
            'SELECT * FROM coach_invites WHERE coach_id = ? AND email = ? LIMIT 1',
            [$coachId, $email]
        );

        if ($existing !== null) {
            Database::query(
                "UPDATE coach_invites
                 SET status = 'pending', send_count = 1, last_sent_at = NOW(), accepted_at = NULL
                 WHERE id = ?",
                [(int) $existing['id']]
            );

            return (int) $existing['id'];
        }

        if (self::pendingCount($coachId) >= self::MAX_PENDIENTES) {
            return null;
        }

        return Database::insert('coach_invites', [
            'coach_id' => $coachId,
            'email'    => $email,
            'status'   => 'pending',
        ]);
    }

    /** @return array<string, mixed>|null */
    public static function findForCoach(int $id, int $coachId): ?array
    {
        return Database::fetch(
            'SELECT * FROM coach_invites WHERE id = ? AND coach_id = ? LIMIT 1',
            [$id, $coachId]
        );
    }

    /**
     * Invitaciones sin aceptar de un entrenador, la más reciente primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function pendingFor(int $coachId): array
    {
        return Database::fetchAll(
            "SELECT * FROM coach_invites
             WHERE coach_id = ? AND status = 'pending'
             ORDER BY last_sent_at DESC",
            [$coachId]
        );
    }

    public static function pendingCount(int $coachId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM coach_invites WHERE coach_id = ? AND status = 'pending'",
            [$coachId]
        );
    }

    /** Apunta un reenvío. Devuelve false si ya se ha reenviado demasiado. */
    public static function markResent(int $id): bool
    {
        return Database::query(
            'UPDATE coach_invites
             SET send_count = send_count + 1, last_sent_at = NOW()
             WHERE id = ? AND send_count < ?',
            [$id, self::MAX_ENVIOS]
        )->rowCount() > 0;
    }

    public static function cancel(int $id, int $coachId): bool
    {
        return Database::query(
            "UPDATE coach_invites SET status = 'cancelled' WHERE id = ? AND coach_id = ? AND status = 'pending'",
            [$id, $coachId]
        )->rowCount() > 0;
    }

    /** La persona con este email ha aceptado a este entrenador. */
    public static function markAccepted(int $coachId, string $email): void
    {
        Database::query(
            "UPDATE coach_invites SET status = 'accepted', accepted_at = NOW()
             WHERE coach_id = ? AND email = ? AND status = 'pending'",
            [$coachId, mb_strtolower(trim($email))]
        );
    }

    /** «Enviada ayer», «Enviada hace 3 días»… */
    public static function sentLabel(array $invite): string
    {
        $dias = (int) floor((strtotime(today()) - strtotime(substr((string) $invite['last_sent_at'], 0, 10))) / 86400);

        return match (true) {
            $dias <= 0 => 'Enviada hoy',
            $dias === 1 => 'Enviada ayer',
            default => 'Enviada hace ' . $dias . ' días',
        };
    }
}

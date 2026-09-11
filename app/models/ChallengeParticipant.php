<?php
/**
 * Fuerzalia - Participación de un usuario en un reto.
 */

declare(strict_types=1);

final class ChallengeParticipant extends Model
{
    protected static string $table = 'challenge_participants';

    /** Añade al dueño como participante ya aceptado. */
    public static function addOwner(int $challengeId, int $userId): void
    {
        Database::insert('challenge_participants', [
            'challenge_id' => $challengeId,
            'user_id'      => $userId,
            'status'       => 'accepted',
            'joined_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /** Invita a un amigo. No hace nada si ya estaba invitado o participando. */
    public static function invite(int $challengeId, int $userId): void
    {
        Database::query(
            'INSERT INTO challenge_participants (challenge_id, user_id, status)
             VALUES (?, ?, \'invited\')
             ON DUPLICATE KEY UPDATE id = id',
            [$challengeId, $userId]
        );
    }

    /** Fila de participación de un usuario en un reto concreto. */
    public static function of(int $challengeId, int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM challenge_participants WHERE challenge_id = ? AND user_id = ? LIMIT 1',
            [$challengeId, $userId]
        );
    }

    /** Invitados (todavía sin contestar) de un reto concreto. */
    public static function pendingInvitesForChallenge(int $challengeId): array
    {
        return Database::fetchAll(
            "SELECT * FROM challenge_participants WHERE challenge_id = ? AND status = 'invited'",
            [$challengeId]
        );
    }

    /** Invitaciones pendientes de un usuario. */
    public static function pendingInvitesFor(int $userId): array
    {
        return Database::fetchAll(
            'SELECT cp.*, c.title, c.kind, c.goal, c.starts_on, c.ends_on, u.name AS owner_name
             FROM challenge_participants cp
             INNER JOIN challenges c ON c.id = cp.challenge_id
             INNER JOIN users u ON u.id = c.owner_id
             WHERE cp.user_id = ? AND cp.status = \'invited\'
             ORDER BY cp.created_at DESC',
            [$userId]
        );
    }

    /** Acepta una invitación. Solo puede aceptarla el propio invitado. */
    public static function accept(int $challengeId, int $userId): bool
    {
        return Database::query(
            "UPDATE challenge_participants
             SET status = 'accepted', joined_at = NOW()
             WHERE challenge_id = ? AND user_id = ? AND status = 'invited'",
            [$challengeId, $userId]
        )->rowCount() > 0;
    }

    /** Rechaza una invitación. Se borra la fila: se puede volver a invitar más adelante. */
    public static function decline(int $challengeId, int $userId): bool
    {
        return Database::query(
            "DELETE FROM challenge_participants WHERE challenge_id = ? AND user_id = ? AND status = 'invited'",
            [$challengeId, $userId]
        )->rowCount() > 0;
    }

    /** Abandona un reto en el que ya participabas (no el dueño: él lo borraría para todos). */
    public static function leave(int $challengeId, int $userId): bool
    {
        return Database::query(
            "DELETE FROM challenge_participants
             WHERE challenge_id = ? AND user_id = ? AND status = 'accepted'",
            [$challengeId, $userId]
        )->rowCount() > 0;
    }

    /** Participantes aceptados de un reto, con su nombre. */
    public static function acceptedOf(int $challengeId): array
    {
        return Database::fetchAll(
            'SELECT cp.*, u.name
             FROM challenge_participants cp
             INNER JOIN users u ON u.id = cp.user_id
             WHERE cp.challenge_id = ? AND cp.status = \'accepted\'',
            [$challengeId]
        );
    }

    /** Guarda la posición del ranking y la fecha de la comprobación (cron diario). */
    public static function updateRank(int $id, int $rank, string $date): void
    {
        Database::update('challenge_participants', [
            'last_rank'            => $rank,
            'last_rank_checked_on' => $date,
        ], ['id' => $id]);
    }
}

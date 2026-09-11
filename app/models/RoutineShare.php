<?php
/**
 * Fuerzalia - Rutinas compartidas con amigos.
 *
 * Compartir NO copia nada: crea un permiso de lectura para un amigo
 * concreto. Quien la recibe la ve tal y como esté en cada momento y, si le
 * interesa, la duplica en su cuenta. A partir de ahí la copia es suya y
 * tocarla no afecta al original.
 *
 * Todas las consultas cruzan siempre con friendships: dejar de ser amigos
 * quita el acceso aunque la fila de routine_shares siguiera ahí.
 */

declare(strict_types=1);

final class RoutineShare extends Model
{
    protected static string $table = 'routine_shares';

    /**
     * Comparte una rutina del usuario con un amigo suyo.
     *
     * @return array{ok:bool, message:string}
     */
    public static function share(int $ownerId, int $routineId, int $friendId, ?string $message = null): array
    {
        if (Routine::findForUser($routineId, $ownerId) === null) {
            return ['ok' => false, 'message' => 'Esa rutina no existe.'];
        }

        if (!Friendship::areFriends($ownerId, $friendId)) {
            return ['ok' => false, 'message' => 'Solo puedes compartir rutinas con tus amigos.'];
        }

        if (self::isSharedWith($routineId, $friendId)) {
            return ['ok' => false, 'message' => 'Ya habías compartido esa rutina con esa persona.'];
        }

        Database::insert('routine_shares', [
            'routine_id'     => $routineId,
            'owner_id'       => $ownerId,
            'shared_with_id' => $friendId,
            'message'        => $message !== null && $message !== '' ? mb_substr($message, 0, 255) : null,
        ]);

        return ['ok' => true, 'message' => 'Rutina compartida.'];
    }

    /** ¿Está ya compartida esta rutina con esta persona? */
    public static function isSharedWith(int $routineId, int $friendId): bool
    {
        return Database::value(
            'SELECT id FROM routine_shares WHERE routine_id = ? AND shared_with_id = ? LIMIT 1',
            [$routineId, $friendId]
        ) !== null;
    }

    /**
     * Deja de compartir. Puede hacerlo el dueño (retira el acceso) o quien
     * la recibió (se la quita de su lista).
     */
    public static function revoke(int $id, int $userId): bool
    {
        return Database::query(
            'DELETE FROM routine_shares WHERE id = ? AND (owner_id = ? OR shared_with_id = ?)',
            [$id, $userId, $userId]
        )->rowCount() > 0;
    }

    /**
     * Rutinas que le han compartido al usuario, con quién se las mandó.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function receivedBy(int $userId): array
    {
        return Database::fetchAll(
            "SELECT s.id, s.message, s.copied_at, s.created_at,
                    r.id AS routine_id, r.name, r.description,
                    u.id AS owner_id, u.name AS owner_name,
                    (SELECT COUNT(*) FROM routine_days d WHERE d.routine_id = r.id) AS days_count
             FROM routine_shares s
             INNER JOIN routines r ON r.id = s.routine_id
             INNER JOIN users u    ON u.id = s.owner_id
             INNER JOIN friendships f
                 ON f.status = 'accepted'
                AND ((f.requester_id = s.owner_id AND f.addressee_id = s.shared_with_id)
                  OR (f.requester_id = s.shared_with_id AND f.addressee_id = s.owner_id))
             WHERE s.shared_with_id = ? AND u.is_active = 1
             ORDER BY s.created_at DESC",
            [$userId]
        );
    }

    /**
     * Rutinas que el usuario ha compartido, y con quién.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function sentBy(int $userId): array
    {
        return Database::fetchAll(
            'SELECT s.id, s.created_at, s.copied_at,
                    r.id AS routine_id, r.name,
                    u.id AS friend_id, u.name AS friend_name
             FROM routine_shares s
             INNER JOIN routines r ON r.id = s.routine_id
             INNER JOIN users u    ON u.id = s.shared_with_id
             WHERE s.owner_id = ?
             ORDER BY s.created_at DESC',
            [$userId]
        );
    }

    /**
     * Una rutina compartida con este usuario, con sus días y ejercicios,
     * para poder verla en detalle sin ser su dueño.
     *
     * Devuelve null si no se la han compartido o si ya no son amigos.
     *
     * @return array<string, mixed>|null
     */
    public static function viewShared(int $shareId, int $userId): ?array
    {
        $share = Database::fetch(
            "SELECT s.*, u.name AS owner_name
             FROM routine_shares s
             INNER JOIN users u ON u.id = s.owner_id
             INNER JOIN friendships f
                 ON f.status = 'accepted'
                AND ((f.requester_id = s.owner_id AND f.addressee_id = s.shared_with_id)
                  OR (f.requester_id = s.shared_with_id AND f.addressee_id = s.owner_id))
             WHERE s.id = ? AND s.shared_with_id = ? AND u.is_active = 1
             LIMIT 1",
            [$shareId, $userId]
        );

        if ($share === null) {
            return null;
        }

        // La rutina se lee con el id de su dueño: withDays() exige propiedad
        // y aquí ya hemos comprobado que a este usuario se la han compartido.
        $routine = Routine::withDays((int) $share['routine_id'], (int) $share['owner_id']);

        if ($routine === null) {
            return null;
        }

        $routine['share_id']   = (int) $share['id'];
        $routine['owner_name'] = (string) $share['owner_name'];
        $routine['message']    = $share['message'];
        $routine['copied_at']  = $share['copied_at'];

        return $routine;
    }

    /**
     * Duplica en la cuenta del usuario una rutina que le han compartido.
     *
     * Los ejercicios personalizados del amigo no son visibles para nadie
     * más, así que se adoptan: se clonan al catálogo de quien copia. Si no
     * se hiciera, la copia apuntaría a ejercicios que su dueño no puede ni
     * ver ni elegir, y el editor de rutinas se quedaría a medias.
     *
     * @return array{routine_id:int, adopted:int} la copia y cuántos
     *                                            ejercicios se han clonado
     * @throws RuntimeException si no tiene acceso a esa rutina
     */
    public static function copyToOwn(int $shareId, int $userId): array
    {
        $shared = self::viewShared($shareId, $userId);

        if ($shared === null) {
            throw new RuntimeException('Esa rutina ya no está compartida contigo.');
        }

        $result = Database::transaction(static function () use ($shared, $userId): array {
            $adopted = 0;

            $newId = Database::insert('routines', [
                'user_id'     => $userId,
                'name'        => mb_substr($shared['name'] . ' (de ' . $shared['owner_name'] . ')', 0, 120),
                'description' => $shared['description'],
                'is_active'   => 1,
            ]);

            foreach ($shared['days'] as $day) {
                $newDayId = Database::insert('routine_days', [
                    'routine_id' => $newId,
                    'day_order'  => $day['day_order'],
                    'name'       => $day['name'],
                    'notes'      => $day['notes'],
                ]);

                foreach ($day['exercises'] as $exercise) {
                    $originalId = (int) $exercise['exercise_id'];
                    $exerciseId = Exercise::adoptForUser($originalId, $userId);

                    // El ejercicio ha desaparecido entre medias: se salta,
                    // mejor una rutina con un hueco que la copia entera al traste.
                    if ($exerciseId === 0) {
                        continue;
                    }

                    if ($exerciseId !== $originalId) {
                        $adopted++;
                    }

                    Database::insert('routine_exercises', [
                        'routine_day_id'  => $newDayId,
                        'exercise_id'     => $exerciseId,
                        'position'        => $exercise['position'],
                        'superset_group'  => $exercise['superset_group'] ?? null,
                        'target_sets'     => $exercise['target_sets'],
                        'target_reps_min' => $exercise['target_reps_min'],
                        'target_reps_max' => $exercise['target_reps_max'],
                        'target_rest_sec' => $exercise['target_rest_sec'],
                        'notes'           => $exercise['notes'],
                    ]);
                }
            }

            return ['routine_id' => $newId, 'adopted' => $adopted];
        });

        // Dejamos constancia de que ya la copió, para que el dueño lo vea.
        Database::update('routine_shares', ['copied_at' => date('Y-m-d H:i:s')], ['id' => $shareId]);

        return $result;
    }
}

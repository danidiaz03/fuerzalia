<?php
/**
 * Fuerzalia - Ejercicios dentro de un día de rutina.
 *
 * Igual que RoutineDay, la propiedad se comprueba subiendo por la
 * jerarquía: routine_exercises -> routine_days -> routines.user_id
 */

declare(strict_types=1);

final class RoutineExercise extends Model
{
    protected static string $table = 'routine_exercises';

    /**
     * Devuelve la fila solo si pertenece a una rutina del usuario.
     *
     * @return array<string, mixed>|null
     */
    public static function findForUser(int $id, int $userId): ?array
    {
        return Database::fetch(
            'SELECT re.*, d.routine_id, e.name
             FROM routine_exercises re
             INNER JOIN routine_days d ON d.id = re.routine_day_id
             INNER JOIN routines r     ON r.id = d.routine_id
             INNER JOIN exercises e    ON e.id = re.exercise_id
             WHERE re.id = ? AND r.user_id = ?
             LIMIT 1',
            [$id, $userId]
        );
    }

    /**
     * Ejercicios de un día, con los datos del ejercicio.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forDay(int $dayId): array
    {
        return Database::fetchAll(
            'SELECT re.*, e.name, e.muscle_group, e.equipment, e.is_unilateral
             FROM routine_exercises re
             INNER JOIN exercises e ON e.id = re.exercise_id
             WHERE re.routine_day_id = ?
             ORDER BY re.position ASC',
            [$dayId]
        );
    }

    /**
     * Añade un ejercicio al final de un día.
     *
     * @param array<string, mixed> $targets series y repeticiones objetivo
     */
    public static function addTo(int $dayId, int $exerciseId, array $targets = []): int
    {
        $nextPosition = (int) Database::value(
            'SELECT COALESCE(MAX(position), 0) + 1 FROM routine_exercises WHERE routine_day_id = ?',
            [$dayId]
        );

        // Acotamos los valores para que quepan en las columnas TINYINT/SMALLINT.
        $sets    = max(1, min(20, (int) ($targets['target_sets'] ?? 3)));
        $repsMin = max(1, min(100, (int) ($targets['target_reps_min'] ?? 8)));
        $repsMax = max($repsMin, min(100, (int) ($targets['target_reps_max'] ?? 12)));
        $rest    = max(0, min(600, (int) ($targets['target_rest_sec'] ?? 90)));

        return Database::insert('routine_exercises', [
            'routine_day_id'  => $dayId,
            'exercise_id'     => $exerciseId,
            'position'        => $nextPosition,
            'target_sets'     => $sets,
            'target_reps_min' => $repsMin,
            'target_reps_max' => $repsMax,
            'target_rest_sec' => $rest,
            'notes'           => isset($targets['notes']) ? mb_substr((string) $targets['notes'], 0, 255) : null,
        ]);
    }

    /**
     * Actualiza los objetivos de un ejercicio de la rutina.
     *
     * @param array<string, mixed> $targets
     */
    public static function updateTargets(int $id, int $userId, array $targets): bool
    {
        if (self::findForUser($id, $userId) === null) {
            return false;
        }

        $sets    = max(1, min(20, (int) ($targets['target_sets'] ?? 3)));
        $repsMin = max(1, min(100, (int) ($targets['target_reps_min'] ?? 8)));
        $repsMax = max($repsMin, min(100, (int) ($targets['target_reps_max'] ?? 12)));
        $rest    = max(0, min(600, (int) ($targets['target_rest_sec'] ?? 90)));

        Database::update('routine_exercises', [
            'target_sets'     => $sets,
            'target_reps_min' => $repsMin,
            'target_reps_max' => $repsMax,
            'target_rest_sec' => $rest,
            'notes'           => isset($targets['notes']) && $targets['notes'] !== ''
                ? mb_substr((string) $targets['notes'], 0, 255)
                : null,
        ], ['id' => $id]);

        return true;
    }

    /** Mueve un ejercicio arriba o abajo dentro de su día. */
    public static function move(int $id, int $userId, string $direction): bool
    {
        $row = self::findForUser($id, $userId);

        if ($row === null) {
            return false;
        }

        $comparison = $direction === 'up' ? '<' : '>';
        $order      = $direction === 'up' ? 'DESC' : 'ASC';

        $neighbour = Database::fetch(
            "SELECT id, position FROM routine_exercises
             WHERE routine_day_id = ? AND position {$comparison} ?
             ORDER BY position {$order} LIMIT 1",
            [$row['routine_day_id'], $row['position']]
        );

        if ($neighbour === null) {
            return false;
        }

        Database::transaction(static function () use ($row, $neighbour): void {
            Database::update('routine_exercises', ['position' => $neighbour['position']], ['id' => $row['id']]);
            Database::update('routine_exercises', ['position' => $row['position']], ['id' => $neighbour['id']]);
        });

        return true;
    }

    /** Quita un ejercicio de la rutina. */
    public static function removeForUser(int $id, int $userId): bool
    {
        if (self::findForUser($id, $userId) === null) {
            return false;
        }

        return Database::delete('routine_exercises', ['id' => $id]) > 0;
    }
}

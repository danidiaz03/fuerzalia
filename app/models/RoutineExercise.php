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
            'superset_group'  => self::normalizeGroup($targets['superset_group'] ?? null),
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
            'superset_group'  => self::normalizeGroup($targets['superset_group'] ?? null),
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

    /**
     * Deja la letra de superserie en una sola mayúscula de la A a la H,
     * o null si viene vacía o con cualquier otra cosa.
     */
    public static function normalizeGroup(mixed $value): ?string
    {
        $letter = mb_strtoupper(trim((string) $value));

        if ($letter === '' || !preg_match('/^[A-H]$/', $letter)) {
            return null;
        }

        return $letter;
    }

    /**
     * Marca, sobre una lista ya ordenada de ejercicios de un día, qué
     * lugar ocupa cada uno dentro de su superserie.
     *
     * Solo forman superserie los ejercicios CONSECUTIVOS con la misma
     * letra: si entre dos «A» hay un ejercicio suelto, son dos grupos
     * distintos y así se ven. A cada fila se le añaden:
     *   superset_index  posición dentro del grupo (1, 2, 3…), 0 si va suelto
     *   superset_size   cuántos ejercicios tiene el grupo, 0 si va suelto
     *   superset_first  true si abre el grupo
     *   superset_last   true si lo cierra (ahí es donde toca descansar)
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    public static function withSupersetInfo(array $items): array
    {
        $items = array_values($items);
        $count = count($items);
        $i     = 0;

        while ($i < $count) {
            $group = self::normalizeGroup($items[$i]['superset_group'] ?? null);

            if ($group === null) {
                $items[$i] += [
                    'superset_index' => 0,
                    'superset_size'  => 0,
                    'superset_first' => false,
                    'superset_last'  => false,
                ];
                $i++;
                continue;
            }

            // Hasta dónde llega la racha de la misma letra.
            $end = $i;
            while ($end + 1 < $count && self::normalizeGroup($items[$end + 1]['superset_group'] ?? null) === $group) {
                $end++;
            }

            $size = $end - $i + 1;

            for ($j = $i; $j <= $end; $j++) {
                // Una letra suelta (sin pareja) no es una superserie.
                $items[$j]['superset_group'] = $size > 1 ? $group : null;
                $items[$j]['superset_index'] = $size > 1 ? $j - $i + 1 : 0;
                $items[$j]['superset_size']  = $size > 1 ? $size : 0;
                $items[$j]['superset_first'] = $size > 1 && $j === $i;
                $items[$j]['superset_last']  = $size > 1 && $j === $end;
            }

            $i = $end + 1;
        }

        return $items;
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

    /**
     * Pone los ejercicios de un día en el orden dado (arrastrar y soltar
     * en el editor). $ids son los ids de routine_exercises de ESE día, del
     * primero al último, y tienen que ser exactamente los que tiene: si
     * falta o sobra alguno (la página estaba desfasada, o alguien mete un
     * id de otro día o de otra persona) no se toca nada.
     *
     * @param array<int, int|string> $ids
     */
    public static function reorder(int $dayId, int $userId, array $ids): bool
    {
        if (RoutineDay::findForUser($dayId, $userId) === null) {
            return false;
        }

        $ids = array_map('intval', array_values($ids));

        $current = array_map('intval', array_column(Database::fetchAll(
            'SELECT id FROM routine_exercises WHERE routine_day_id = ? ORDER BY position ASC, id ASC',
            [$dayId]
        ), 'id'));

        if ($ids === [] || count($ids) !== count(array_unique($ids))) {
            return false;
        }

        $sortedNew = $ids;
        $sortedOld = $current;
        sort($sortedNew);
        sort($sortedOld);

        if ($sortedNew !== $sortedOld) {
            return false;
        }

        Database::transaction(static function () use ($ids, $dayId): void {
            foreach ($ids as $index => $id) {
                Database::query(
                    'UPDATE routine_exercises SET position = ? WHERE id = ? AND routine_day_id = ?',
                    [$index + 1, $id, $dayId]
                );
            }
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

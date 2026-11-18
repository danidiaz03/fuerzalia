<?php
/**
 * Fuerzalia - Cambiar un ejercicio por otro en mitad del entreno.
 *
 * El caso de todos los días: la máquina está ocupada, el banco lo tiene
 * otro, o ese ejercicio hoy molesta en el hombro. Desde el entreno se
 * pulsa «Cambiar» y se elige otro del mismo grupo muscular.
 *
 *   - Por defecto el cambio vale SOLO para ese entreno (workout_swaps): la
 *     rutina sigue igual y el próximo día vuelve a salir el original. Se
 *     conservan las series, repeticiones y descanso objetivo del hueco.
 *   - El plan de progresión del original no avanza ese día (no se ha
 *     entrenado; ProgressionService::advanceSession ya lo salta) y el
 *     sustituto no hereda el plan, que estaba pensado para otro ejercicio.
 *   - Con «también en la rutina», el hueco de la rutina pasa a ser el
 *     nuevo ejercicio para siempre y el estado del plan se reinicia.
 *
 * Las alternativas se ordenan con una regla fija (rank(), pura y con
 * tests): primero las que ya has hecho (las conoces y hay historial para
 * sugerir peso), después las de otro material que el original (si la
 * máquina está ocupada, otra máquina parecida suele estarlo también) y,
 * a igualdad, por nombre.
 */

declare(strict_types=1);

final class WorkoutSwapService
{
    /** Alternativas que se proponen como botones (el resto, en el desplegable). */
    public const SUGGESTIONS = 6;

    // =================================================================
    // Cálculo puro
    // =================================================================

    /**
     * Ordena las alternativas.
     *
     * @param array<int, array<string, mixed>> $candidates ejercicios del mismo grupo (id, name, equipment)
     * @param array<string, mixed>            $original   el ejercicio que se cambia
     * @param array<int, int>                 $timesDone  id => sesiones en las que lo ha hecho
     * @return array<int, array<string, mixed>> con 'times_done' y 'other_equipment'
     */
    public static function rank(array $candidates, array $original, array $timesDone): array
    {
        $originalId        = (int) $original['id'];
        $originalEquipment = (string) ($original['equipment'] ?? '');

        $list = [];

        foreach ($candidates as $candidate) {
            $id = (int) $candidate['id'];

            if ($id === $originalId) {
                continue;
            }

            $candidate['times_done']      = $timesDone[$id] ?? 0;
            $candidate['other_equipment'] = (string) ($candidate['equipment'] ?? '') !== $originalEquipment;
            $list[] = $candidate;
        }

        usort($list, static function (array $a, array $b): int {
            return [$b['times_done'] > 0, $b['other_equipment'], $b['times_done']]
                <=> [$a['times_done'] > 0, $a['other_equipment'], $a['times_done']]
                ?: strcmp(
                    mb_strtolower((string) $a['name']),
                    mb_strtolower((string) $b['name'])
                );
        });

        return $list;
    }

    /**
     * Aplica los cambios de un entreno a los ejercicios previstos del día
     * (RoutineExercise::forDay). El hueco conserva sus objetivos; cambian
     * el ejercicio y sus datos, y se apunta de cuál venía.
     *
     * @param array<int, array<string, mixed>> $planned
     * @param array<int, array<string, mixed>> $swaps   routine_exercise_id => ejercicio sustituto
     * @return array<int, array<string, mixed>>
     */
    public static function applyTo(array $planned, array $swaps): array
    {
        foreach ($planned as $i => $item) {
            $swap = $swaps[(int) $item['id']] ?? null;

            if ($swap === null) {
                continue;
            }

            $planned[$i]['swapped_from']    = (string) $item['name'];
            $planned[$i]['swapped_from_id'] = (int) $item['exercise_id'];
            $planned[$i]['exercise_id']     = (int) $swap['id'];
            $planned[$i]['name']            = (string) $swap['name'];
            $planned[$i]['muscle_group']    = (string) $swap['muscle_group'];
            $planned[$i]['equipment']       = (string) $swap['equipment'];
            $planned[$i]['is_unilateral']   = $swap['is_unilateral'] ?? 0;
            // El plan de progresión era del original: el sustituto va con
            // la sugerencia de siempre.
            $planned[$i]['progression']       = 'none';
            $planned[$i]['progression_state'] = null;
        }

        return $planned;
    }

    // =================================================================
    // Con la base de datos
    // =================================================================

    /**
     * Ejercicios previstos de un entreno, con los cambios ya aplicados.
     *
     * @param array<string, mixed> $session fila de workout_sessions
     * @return array<int, array<string, mixed>>
     */
    public static function plannedFor(array $session): array
    {
        if ($session['routine_day_id'] === null) {
            return [];
        }

        $planned = RoutineExercise::forDay((int) $session['routine_day_id']);

        return self::applyTo($planned, self::swapsFor((int) $session['id']));
    }

    /**
     * Cambios de un entreno: routine_exercise_id => ejercicio sustituto.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function swapsFor(int $sessionId): array
    {
        $rows = Database::fetchAll(
            'SELECT w.routine_exercise_id, e.id, e.name, e.muscle_group, e.equipment, e.is_unilateral
             FROM workout_swaps w
             INNER JOIN exercises e ON e.id = w.exercise_id
             WHERE w.session_id = ?',
            [$sessionId]
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['routine_exercise_id']] = $row;
        }

        return $map;
    }

    /**
     * Alternativas para un hueco de la rutina, ya ordenadas.
     *
     * @param array<int, int>      $exclude   ejercicios que ya están en el entreno
     * @param array<int, int>|null $timesDone timesDone() ya leído, para no repetir la consulta por ejercicio
     * @return array<int, array<string, mixed>>
     */
    public static function alternatives(int $userId, int $exerciseId, array $exclude = [], ?array $timesDone = null): array
    {
        $original = Exercise::findAvailable($exerciseId, $userId);

        if ($original === null) {
            return [];
        }

        $candidates = array_values(array_filter(
            Exercise::available($userId, (string) $original['muscle_group']),
            static fn (array $e): bool => !in_array((int) $e['id'], $exclude, true)
        ));

        return self::rank($candidates, $original, $timesDone ?? self::timesDone($userId));
    }

    /**
     * En cuántos entrenos ha hecho cada ejercicio (sin calentamientos).
     *
     * @return array<int, int> exercise_id => sesiones
     */
    public static function timesDone(int $userId): array
    {
        $map = [];

        foreach (Database::fetchAll(
            'SELECT exercise_id, COUNT(DISTINCT session_id) AS n
             FROM workout_sets
             WHERE user_id = ? AND is_warmup = 0
             GROUP BY exercise_id',
            [$userId]
        ) as $row) {
            $map[(int) $row['exercise_id']] = (int) $row['n'];
        }

        return $map;
    }

    /**
     * Cambia el ejercicio de un hueco de la rutina en este entreno.
     *
     * @param bool $alsoInRoutine si además se cambia en la rutina para siempre
     * @return array{ok:bool, message:string, exercise_id?:int}
     */
    public static function swap(int $userId, int $sessionId, int $routineExerciseId, int $newExerciseId, bool $alsoInRoutine): array
    {
        $session = Database::fetch(
            'SELECT * FROM workout_sessions WHERE id = ? AND user_id = ?',
            [$sessionId, $userId]
        );

        if ($session === null || $session['routine_day_id'] === null) {
            return ['ok' => false, 'message' => 'Ese entreno no existe o no viene de una rutina.'];
        }

        if ($session['finished_at'] !== null) {
            return ['ok' => false, 'message' => 'El entreno ya está cerrado. Reábrelo para cambiar ejercicios.'];
        }

        $slot = Database::fetch(
            'SELECT re.*, e.name FROM routine_exercises re
             INNER JOIN exercises e ON e.id = re.exercise_id
             WHERE re.id = ? AND re.routine_day_id = ?',
            [$routineExerciseId, (int) $session['routine_day_id']]
        );

        $new = Exercise::findAvailable($newExerciseId, $userId);

        if ($slot === null || $new === null) {
            return ['ok' => false, 'message' => 'No se ha podido hacer el cambio.'];
        }

        // ¿Ya está en el entreno? Entonces no tiene sentido duplicarlo.
        foreach (self::plannedFor($session) as $item) {
            if ((int) $item['exercise_id'] === $newExerciseId && (int) $item['id'] !== $routineExerciseId) {
                return ['ok' => false, 'message' => $new['name'] . ' ya está en el entreno de hoy.'];
            }
        }

        // Volver al original es deshacer el cambio.
        if ((int) $slot['exercise_id'] === $newExerciseId) {
            self::undo($userId, $sessionId, $routineExerciseId);

            return ['ok' => true, 'message' => 'Vuelves a ' . $new['name'] . '.', 'exercise_id' => $newExerciseId];
        }

        if ($alsoInRoutine) {
            Database::transaction(static function () use ($slot, $newExerciseId, $sessionId, $routineExerciseId): void {
                Database::update(
                    'routine_exercises',
                    ['exercise_id' => $newExerciseId, 'progression_state' => null],
                    ['id' => (int) $slot['id']]
                );
                Database::delete('workout_swaps', ['session_id' => $sessionId, 'routine_exercise_id' => $routineExerciseId]);
            });

            return [
                'ok'          => true,
                'message'     => 'Cambiado también en la rutina: a partir de ahora toca ' . $new['name'] . ' en lugar de ' . $slot['name'] . '.',
                'exercise_id' => $newExerciseId,
            ];
        }

        Database::query(
            'INSERT INTO workout_swaps (session_id, routine_exercise_id, exercise_id) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE exercise_id = VALUES(exercise_id)',
            [$sessionId, $routineExerciseId, $newExerciseId]
        );

        return [
            'ok'          => true,
            'message'     => 'Hoy haces ' . $new['name'] . ' en lugar de ' . $slot['name'] . '. La rutina no cambia.',
            'exercise_id' => $newExerciseId,
        ];
    }

    /** Deshace el cambio de un hueco en un entreno (vuelve el original). */
    public static function undo(int $userId, int $sessionId, int $routineExerciseId): bool
    {
        return Database::query(
            'DELETE w FROM workout_swaps w
             INNER JOIN workout_sessions s ON s.id = w.session_id
             WHERE w.session_id = ? AND w.routine_exercise_id = ? AND s.user_id = ? AND s.finished_at IS NULL',
            [$sessionId, $routineExerciseId, $userId]
        )->rowCount() > 0;
    }
}

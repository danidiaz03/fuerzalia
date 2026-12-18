<?php
/**
 * Fuerzalia - «Quitar de este entreno».
 *
 * Desde «Más opciones» de un ejercicio, en mitad del entreno: hoy no se
 * hace (no hay máquina, molesta algo, no da tiempo).
 *
 *   - Se borran sus series de ESTE entreno y nada más.
 *   - Si el ejercicio viene de la rutina, su hueco se apunta en
 *     workout_skips para que no vuelva a salir en este entreno. La rutina
 *     no se toca: el próximo día sale como siempre.
 *   - Solo con el entreno abierto y siempre del propio usuario.
 *
 * Como borra varias series a la vez, se pide confirmación antes
 * (data-confirm) en lugar de ofrecer «Deshacer», que solo guarda una fila.
 */

declare(strict_types=1);

final class WorkoutRemovalService
{
    /**
     * Quita los huecos saltados de la lista de ejercicios previstos.
     *
     * @param array<int, array<string, mixed>> $planned  filas de RoutineExercise::forDay (con 'id' del hueco)
     * @param array<int, int>                  $skipped  ids de routine_exercises quitados hoy
     * @return array<int, array<string, mixed>>
     */
    public static function filter(array $planned, array $skipped): array
    {
        if ($skipped === []) {
            return $planned;
        }

        $fuera = array_flip($skipped);

        return array_values(array_filter(
            $planned,
            static fn (array $item): bool => !isset($fuera[(int) $item['id']])
        ));
    }

    /**
     * Huecos de la rutina quitados de un entreno.
     *
     * @return array<int, int>
     */
    public static function skippedFor(int $sessionId): array
    {
        return array_map(
            'intval',
            array_column(
                Database::fetchAll('SELECT routine_exercise_id FROM workout_skips WHERE session_id = ?', [$sessionId]),
                'routine_exercise_id'
            )
        );
    }

    /**
     * Ejercicios previstos de un entreno, con los cambios de hoy aplicados
     * y sin los que se han quitado.
     *
     * @param array<string, mixed> $session fila de workout_sessions
     * @return array<int, array<string, mixed>>
     */
    public static function plannedFor(array $session): array
    {
        $planned = WorkoutSwapService::plannedFor($session);

        return $planned === [] ? [] : self::filter($planned, self::skippedFor((int) $session['id']));
    }

    /**
     * Quita un ejercicio de un entreno abierto.
     *
     * @return array{ok:bool, message:string, sets?:int}
     */
    public static function remove(int $userId, int $sessionId, int $exerciseId): array
    {
        $session = Database::fetch(
            'SELECT * FROM workout_sessions WHERE id = ? AND user_id = ? LIMIT 1',
            [$sessionId, $userId]
        );

        if ($session === null) {
            return ['ok' => false, 'message' => 'Ese entrenamiento no existe.'];
        }

        if ($session['finished_at'] !== null) {
            return ['ok' => false, 'message' => 'El entreno ya está terminado. Reábrelo para cambiarlo.'];
        }

        // El hueco de la rutina que ocupa hoy (ya con los cambios aplicados).
        $hueco = null;
        foreach (self::plannedFor($session) as $item) {
            if ((int) $item['exercise_id'] === $exerciseId) {
                $hueco = (int) $item['id'];
                break;
            }
        }

        $series = (int) Database::value(
            'SELECT COUNT(*) FROM workout_sets WHERE session_id = ? AND exercise_id = ? AND user_id = ?',
            [$sessionId, $exerciseId, $userId]
        );

        if ($hueco === null && $series === 0) {
            return ['ok' => false, 'message' => 'Ese ejercicio no está en este entreno.'];
        }

        Database::transaction(static function () use ($sessionId, $exerciseId, $userId, $hueco): void {
            Database::query(
                'DELETE FROM workout_sets WHERE session_id = ? AND exercise_id = ? AND user_id = ?',
                [$sessionId, $exerciseId, $userId]
            );

            if ($hueco !== null) {
                Database::query(
                    'INSERT IGNORE INTO workout_skips (session_id, routine_exercise_id) VALUES (?, ?)',
                    [$sessionId, $hueco]
                );
            }
        });

        return ['ok' => true, 'message' => 'Quitado de este entreno. La rutina no cambia.', 'sets' => $series];
    }
}

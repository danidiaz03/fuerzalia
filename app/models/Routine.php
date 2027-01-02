<?php
/**
 * Fuerzalia - Rutinas de entrenamiento.
 *
 * Una rutina tiene días (routine_days) y cada día tiene ejercicios
 * con series y repeticiones objetivo (routine_exercises).
 */

declare(strict_types=1);

final class Routine extends Model
{
    protected static string $table = 'routines';

    /**
     * Rutinas del usuario con el número de días de cada una.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM routine_days d WHERE d.routine_id = r.id) AS days_count
             FROM routines r
             WHERE r.user_id = ?
             ORDER BY r.is_active DESC, r.name ASC',
            [$userId]
        );
    }

    /** Rutinas activas, para el desplegable de "empezar entreno". */
    public static function activeForUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM routines WHERE user_id = ? AND is_active = 1 ORDER BY name ASC',
            [$userId]
        );
    }

    /**
     * Rutina completa: días y, dentro de cada día, sus ejercicios.
     * Se hace en dos consultas (no una por día) para no disparar el número
     * de consultas cuando la rutina tiene muchos días.
     *
     * @return array<string, mixed>|null
     */
    public static function withDays(int $id, int $userId): ?array
    {
        $routine = self::findForUser($id, $userId);

        if ($routine === null) {
            return null;
        }

        $days = Database::fetchAll(
            'SELECT * FROM routine_days WHERE routine_id = ? ORDER BY day_order ASC',
            [$id]
        );

        $exercises = Database::fetchAll(
            'SELECT re.*, e.name, e.muscle_group, e.equipment,
                    e.media_url, e.media_url_alt, e.media_credit
             FROM routine_exercises re
             INNER JOIN exercises e ON e.id = re.exercise_id
             INNER JOIN routine_days d ON d.id = re.routine_day_id
             WHERE d.routine_id = ?
             ORDER BY re.routine_day_id ASC, re.position ASC',
            [$id]
        );

        // Repartimos los ejercicios en su día correspondiente.
        $byDay = [];
        foreach ($exercises as $exercise) {
            $byDay[(int) $exercise['routine_day_id']][] = $exercise;
        }

        foreach ($days as $index => $day) {
            $days[$index]['exercises'] = $byDay[(int) $day['id']] ?? [];
        }

        $routine['days'] = $days;

        return $routine;
    }

    /** Crea una rutina vacía y devuelve su ID. */
    public static function createFor(int $userId, string $name, ?string $description = null): int
    {
        return Database::insert('routines', [
            'user_id'     => $userId,
            'name'        => mb_substr(trim($name), 0, 120),
            'description' => $description,
            'is_active'   => 1,
        ]);
    }

    /**
     * Duplica una rutina con todos sus días y ejercicios.
     * Todo en una transacción: o se copia entera o no se copia nada.
     *
     * @return int ID de la copia
     * @throws RuntimeException si la rutina no es del usuario
     */
    public static function duplicate(int $id, int $userId): int
    {
        $original = self::withDays($id, $userId);

        if ($original === null) {
            throw new RuntimeException('Esa rutina no existe.');
        }

        return self::cloneFor($original, $userId, $original['name'] . ' (copia)')['routine_id'];
    }

    /**
     * Copia en la cuenta de $userId una rutina ya leída con withDays():
     * días, ejercicios, objetivos y superseries. Lo usan «Duplicar», las
     * rutinas compartidas por un amigo y la biblioteca pública.
     *
     * Los ejercicios personalizados de otra persona no son visibles para
     * nadie más, así que se adoptan (se clonan al catálogo de quien copia).
     * Si un ejercicio ha desaparecido entre medias se salta: mejor una
     * rutina con un hueco que la copia entera al traste.
     *
     * @param array<string, mixed> $source rutina con 'days' y sus 'exercises';
     *                                     'exercise_notes' => false no copia las notas de los ejercicios propios
     * @return array{routine_id:int, adopted:int} la copia y cuántos
     *                                            ejercicios se han clonado
     */
    public static function cloneFor(array $source, int $userId, string $name): array
    {
        return Database::transaction(static function () use ($source, $userId, $name): array {
            // Ejercicios clonados, sin repetir: el mismo en dos días es uno.
            $adopted = [];

            $newId = Database::insert('routines', [
                'user_id'     => $userId,
                'name'        => mb_substr($name, 0, 120),
                'description' => $source['description'] ?? null,
                'is_active'   => 1,
            ]);

            foreach ($source['days'] as $day) {
                $newDayId = Database::insert('routine_days', [
                    'routine_id' => $newId,
                    'day_order'  => $day['day_order'],
                    'name'       => $day['name'],
                    'notes'      => $day['notes'],
                ]);

                foreach ($day['exercises'] as $exercise) {
                    $originalId = (int) $exercise['exercise_id'];
                    $exerciseId = Exercise::adoptForUser($originalId, $userId, $source['exercise_notes'] ?? true);

                    if ($exerciseId === 0) {
                        continue;
                    }

                    if ($exerciseId !== $originalId) {
                        $adopted[$exerciseId] = true;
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

            return ['routine_id' => $newId, 'adopted' => count($adopted)];
        });
    }

    /** Número de rutinas del usuario. */
    public static function countFor(int $userId): int
    {
        return self::countForUser($userId);
    }

    /**
     * Sugiere qué toca entrenar hoy.
     *
     * No hay un calendario fijo: se mira el último entreno que salió de
     * una rutina y se propone el día siguiente de esa misma rutina,
     * volviendo al principio al llegar al final. Si nunca ha entrenado
     * con rutina, se propone el primer día de la primera rutina activa.
     *
     * @return array<string, mixed>|null
     */
    public static function suggestNextDay(int $userId): ?array
    {
        $last = Database::fetch(
            'SELECT d.id, d.routine_id, d.day_order, s.session_date
             FROM workout_sessions s
             INNER JOIN routine_days d ON d.id = s.routine_day_id
             INNER JOIN routines r     ON r.id = d.routine_id
             WHERE s.user_id = ? AND s.routine_day_id IS NOT NULL AND r.is_active = 1
             ORDER BY s.session_date DESC, s.id DESC
             LIMIT 1',
            [$userId]
        );

        if ($last !== null) {
            // El siguiente día de esa rutina...
            $next = Database::fetch(
                'SELECT d.*, r.name AS routine_name
                 FROM routine_days d
                 INNER JOIN routines r ON r.id = d.routine_id
                 WHERE d.routine_id = ? AND d.day_order > ?
                 ORDER BY d.day_order ASC LIMIT 1',
                [$last['routine_id'], $last['day_order']]
            );

            // ...o el primero, si el anterior era el último.
            $next ??= Database::fetch(
                'SELECT d.*, r.name AS routine_name
                 FROM routine_days d
                 INNER JOIN routines r ON r.id = d.routine_id
                 WHERE d.routine_id = ?
                 ORDER BY d.day_order ASC LIMIT 1',
                [$last['routine_id']]
            );

            if ($next !== null) {
                $next['last_session_date'] = $last['session_date'];

                return $next;
            }
        }

        // Nunca ha entrenado con rutina: el primer día de la primera activa.
        return Database::fetch(
            'SELECT d.*, r.name AS routine_name
             FROM routine_days d
             INNER JOIN routines r ON r.id = d.routine_id
             WHERE r.user_id = ? AND r.is_active = 1
             ORDER BY r.id ASC, d.day_order ASC
             LIMIT 1',
            [$userId]
        );
    }
}

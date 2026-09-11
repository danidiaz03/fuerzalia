<?php
/**
 * Fuerzalia - Materializa una rutina propuesta por la IA.
 *
 * AIService::generateRoutine() devuelve una estructura ya validada
 * (nombre, descripción y días con ejercicios). Aquí se convierte en
 * filas de routines, routine_days y routine_exercises, resolviendo cada
 * nombre de ejercicio contra el catálogo del usuario y creando como
 * ejercicio propio lo que no exista. Todo dentro de una transacción:
 * o se crea la rutina completa o no se crea nada.
 */

declare(strict_types=1);

final class RoutineService
{
    /**
     * Longitud mínima (ya normalizada) para aceptar una coincidencia por
     * inclusión. Evita que «remo» o «press» casen con cualquier cosa.
     */
    private const MIN_PARTIAL_LENGTH = 6;

    /**
     * Crea la rutina (activa), sus días en orden y sus ejercicios.
     *
     * @param array{name:string, description:string, days:array<int, array{name:string, exercises:array<int, array<string, mixed>>}>} $plan
     * @param array<int, float> $startingLoads entrenar-mejor: exercise_id => peso de arranque del test de fuerza
     * @return int ID de la rutina creada
     */
    public static function createFromPlan(int $userId, array $plan, array $startingLoads = []): int
    {
        $routineId = Database::transaction(static function () use ($userId, $plan): int {
            $index = self::catalogIndex($userId);

            $routineId = Routine::createFor(
                $userId,
                (string) ($plan['name'] ?? 'Rutina generada por IA'),
                trim((string) ($plan['description'] ?? '')) !== '' ? mb_substr((string) $plan['description'], 0, 1000) : null
            );

            foreach ($plan['days'] as $day) {
                $dayId = RoutineDay::addTo($routineId, (string) $day['name']);

                foreach ($day['exercises'] as $exercise) {
                    $exerciseId = self::resolveExerciseId($userId, $exercise, $index);

                    RoutineExercise::addTo($dayId, $exerciseId, [
                        'target_sets'     => (int) ($exercise['sets'] ?? 3),
                        'target_reps_min' => (int) ($exercise['reps_min'] ?? 8),
                        'target_reps_max' => (int) ($exercise['reps_max'] ?? 12),
                        'target_rest_sec' => (int) ($exercise['rest_sec'] ?? 90),
                        'notes'           => trim((string) ($exercise['notes'] ?? '')) !== '' ? (string) $exercise['notes'] : null,
                    ]);
                }
            }

            return $routineId;
        });

        // entrenar-mejor: si el usuario ha hecho el test de fuerza, la
        // rutina nace con los pesos de arranque ya puestos.
        if ($startingLoads !== []) {
            self::applyStartingLoads($routineId, $startingLoads);
        }

        return $routineId;
    }

    /**
     * Catálogo disponible del usuario indexado por nombre normalizado.
     *
     * @return array<string, int> nombre normalizado => id
     */
    public static function catalogIndex(int $userId): array
    {
        $index = [];

        foreach (Exercise::available($userId) as $exercise) {
            $key = normalize_text((string) $exercise['name']);

            // Si un nombre propio coincide con uno global, gana el propio
            // (available() los devuelve primero: is_custom DESC).
            if ($key !== '' && !isset($index[$key])) {
                $index[$key] = (int) $exercise['id'];
            }
        }

        return $index;
    }

    /**
     * ID del ejercicio que corresponde al nombre que dio la IA.
     *
     * 1. Coincidencia exacta del nombre normalizado.
     * 2. Inclusión: el nombre del catálogo está dentro del propuesto o al
     *    revés («press banca» ⊂ «press banca con barra»). Entre varios
     *    candidatos se elige el de longitud más parecida.
     * 3. Si no hay nada, se crea como ejercicio propio con el grupo y el
     *    material que indicó la IA, y se añade al índice para que el
     *    mismo nombre en otro día reutilice el ejercicio recién creado.
     *
     * @param array<string, mixed> $exercise  fila del plan (name, muscle_group, equipment)
     * @param array<string, int>   $index     se actualiza por referencia
     */
    public static function resolveExerciseId(int $userId, array $exercise, array &$index): int
    {
        $name = mb_substr(trim((string) ($exercise['name'] ?? '')), 0, 120);
        $key  = normalize_text($name);

        if ($key === '') {
            $name = 'Ejercicio sin nombre';
            $key  = normalize_text($name);
        }

        if (isset($index[$key])) {
            return $index[$key];
        }

        $partial = self::partialMatch($key, $index);

        if ($partial !== null) {
            $index[$key] = $partial;

            return $partial;
        }

        $group     = (string) ($exercise['muscle_group'] ?? 'full_body');
        $equipment = (string) ($exercise['equipment'] ?? 'other');

        try {
            $id = Exercise::createCustom($userId, $name, $group, $equipment);
        } catch (RuntimeException) {
            // La comparación de la base (utf8mb4_unicode_ci) puede considerar
            // iguales dos nombres que nuestra normalización no: se recupera el suyo.
            $id = (int) Database::value(
                'SELECT id FROM exercises WHERE user_id = ? AND name = ? LIMIT 1',
                [$userId, $name]
            );

            if ($id <= 0) {
                throw new RuntimeException('No se pudo crear el ejercicio «' . $name . '».');
            }
        }

        $index[$key] = $id;

        return $id;
    }

    /**
     * Mejor candidato por inclusión, o null si no hay ninguno razonable.
     *
     * @param array<string, int> $index
     */
    private static function partialMatch(string $key, array $index): ?int
    {
        if (mb_strlen($key) < self::MIN_PARTIAL_LENGTH) {
            return null;
        }

        $bestId    = null;
        $bestScore = PHP_INT_MAX;

        foreach ($index as $candidate => $id) {
            if (mb_strlen($candidate) < self::MIN_PARTIAL_LENGTH) {
                continue;
            }

            if (!str_contains($key, $candidate) && !str_contains($candidate, $key)) {
                continue;
            }

            // Cuanto más parecidas las longitudes, más probable que sea el mismo ejercicio.
            $score = abs(mb_strlen($candidate) - mb_strlen($key));

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestId    = $id;
            }
        }

        return $bestId;
    }

    // =================================================================
    // entrenar-mejor: pesos de arranque del test de fuerza
    // =================================================================

    /**
     * Rellena los pesos de arranque de una rutina.
     *
     * routine_exercises no tiene columna de peso (la carga sale siempre de
     * lo que registras al entrenar), así que el peso de arranque se guarda
     * en progression_state: es justo de donde lo lee ProgressionService el
     * primer día, cuando todavía no hay ninguna serie con la que comparar.
     *
     * Solo se rellenan los ejercicios que aún no tienen peso guardado: si
     * repites el test, no se pisa lo que ya venías levantando.
     *
     * @param array<int, float> $startingLoads exercise_id => peso en kg
     * @return int cuántos ejercicios se han rellenado
     */
    public static function applyStartingLoads(int $routineId, array $startingLoads): int
    {
        if ($startingLoads === []) {
            return 0;
        }

        $items = Database::fetchAll(
            'SELECT re.id, re.exercise_id, re.progression, re.progression_state, e.muscle_group
             FROM routine_exercises re
             INNER JOIN routine_days d ON d.id = re.routine_day_id
             INNER JOIN exercises e    ON e.id = re.exercise_id
             WHERE d.routine_id = ?',
            [$routineId]
        );

        $rellenados = 0;

        foreach ($items as $item) {
            $exerciseId = (int) $item['exercise_id'];

            if (!isset($startingLoads[$exerciseId])) {
                continue;
            }

            $peso = (float) $startingLoads[$exerciseId];

            if ($peso <= 0) {
                continue;
            }

            $estado = ProgressionService::decodeState($item['progression_state'] ?? null);

            if ((float) ($estado['weight'] ?? 0) > 0 || (float) ($estado['training_max'] ?? 0) > 0) {
                continue;
            }

            $estado['weight'] = round($peso, 2);
            $estado['source'] = 'test';

            Database::update(
                'routine_exercises',
                ['progression_state' => ProgressionService::encodeState($estado)],
                ['id' => (int) $item['id']]
            );

            $rellenados++;
        }

        return $rellenados;
    }
}

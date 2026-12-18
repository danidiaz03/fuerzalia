<?php
/**
 * Fuerzalia - Lo que ve y hace un entrenador con sus clientes.
 *
 * Dos cosas distintas viven aquí:
 *
 *   1. La ADHERENCIA: un resumen de los últimos 7 días de cada cliente
 *      (entrenos hechos frente a planificados, días con comidas apuntadas,
 *      último peso y tendencia) reducido a un semáforo, para que el
 *      entrenador vea de un vistazo a quién tiene que escribir hoy.
 *
 *   2. Las ASIGNACIONES: copiar una rutina o un plan de dieta del
 *      entrenador a la cuenta del cliente. Se copia de verdad, igual que
 *      hace RoutineShare::copyToOwn con las rutinas de un amigo: a partir
 *      de ahí es del cliente, la edita y la borra él, y el entrenador no
 *      puede tocarla. Solo queda anotado en `assigned_by` quién se la dio.
 *
 * Ninguna función de aquí comprueba permisos: eso lo hace antes
 * Controller::requireCoachOf(). Aquí se asume que ya está comprobado.
 */

declare(strict_types=1);

final class CoachService
{
    /** Días que mira el semáforo. */
    public const DIAS = 7;

    /**
     * Si el cliente no tiene ninguna rutina, damos por hecho que se
     * espera entrenar tres días por semana. Es solo la referencia del
     * semáforo, no un objetivo que se le imponga a nadie.
     */
    private const ENTRENOS_POR_DEFECTO = 3;

    // =================================================================
    // 1. Adherencia
    // =================================================================

    /**
     * Resumen de los últimos 7 días de un cliente.
     *
     * alta-entrenador: solo se mira lo que el cliente comparte. Lo que no
     * comparte sale como null («no lo comparte») y el porcentaje se hace
     * con las partes que sí se ven. Sin $shares (null) no se lee nada.
     *
     * @param array<string, bool>|null $shares CoachClient::shares()
     * @return array{
     *     entrenos:int|null, planificados:int, dias_comidas:int|null,
     *     peso:float|null, peso_fecha:string|null, tendencia:float|null,
     *     porcentaje:int|null, nivel:string, etiqueta:string,
     *     ultimo_entreno:string|null,
     *     ve_entrenos:bool, ve_comidas:bool, ve_peso:bool
     * }
     */
    public static function adherence(int $clientId, ?array $shares = null): array
    {
        $veEntrenos = (bool) ($shares['share_workouts'] ?? false);
        $veComidas  = (bool) ($shares['share_meals'] ?? false);
        $vePeso     = (bool) ($shares['share_body'] ?? false);

        $desde = date('Y-m-d', strtotime('-' . (self::DIAS - 1) . ' days'));

        $entrenos      = null;
        $ultimoEntreno = null;

        if ($veEntrenos) {
            $entrenos = (int) Database::value(
                'SELECT COUNT(*) FROM workout_sessions
                 WHERE user_id = ? AND session_date >= ?',
                [$clientId, $desde]
            );
            $ultimoEntreno = Database::value(
                'SELECT MAX(session_date) FROM workout_sessions WHERE user_id = ?',
                [$clientId]
            );
        }

        $diasComidas = $veComidas
            ? (int) Database::value(
                'SELECT COUNT(DISTINCT entry_date) FROM meal_entries
                 WHERE user_id = ? AND entry_date >= ?',
                [$clientId, $desde]
            )
            : null;

        $planificados = self::plannedSessions($clientId);
        $ultimoPeso   = $vePeso ? BodyWeight::latest($clientId) : null;

        // Dos mitades con el mismo peso: entrenar y apuntar lo que come.
        // Cada una se corta en 1 para que pasarse no compense la otra.
        $partes = [];

        if ($entrenos !== null) {
            $partes[] = $planificados > 0 ? min(1.0, $entrenos / $planificados) : 0.0;
        }

        if ($diasComidas !== null) {
            $partes[] = min(1.0, $diasComidas / self::DIAS);
        }

        $porcentaje = $partes === [] ? null : (int) round((array_sum($partes) / count($partes)) * 100);

        if ($porcentaje === null) {
            $nivel    = 'oculto';
            $etiqueta = 'No comparte entrenos ni comidas';
        } elseif ($porcentaje >= 75) {
            $nivel    = 'bien';
            $etiqueta = 'Al día';
        } elseif ($porcentaje >= 40) {
            $nivel    = 'regular';
            $etiqueta = 'Flojeando';
        } else {
            $nivel    = 'mal';
            $etiqueta = 'Sin actividad';
        }

        return [
            'entrenos'       => $entrenos,
            'planificados'   => $planificados,
            'dias_comidas'   => $diasComidas,
            'peso'           => $ultimoPeso !== null ? (float) $ultimoPeso['weight_kg'] : null,
            'peso_fecha'     => $ultimoPeso !== null ? (string) $ultimoPeso['measured_on'] : null,
            'tendencia'      => $vePeso ? BodyWeight::change($clientId, 30) : null,
            'porcentaje'     => $porcentaje,
            'nivel'          => $nivel,
            'etiqueta'       => $etiqueta,
            'ultimo_entreno' => $ultimoEntreno !== null ? (string) $ultimoEntreno : null,
            've_entrenos'    => $veEntrenos,
            've_comidas'     => $veComidas,
            've_peso'        => $vePeso,
        ];
    }

    /**
     * Entrenos que "tocan" a la semana: los días de la rutina activa más
     * reciente del cliente. Se corta en 7 (no hay más días en la semana)
     * y, si no tiene rutina, se usa la referencia por defecto.
     */
    public static function plannedSessions(int $clientId): int
    {
        $dias = (int) Database::value(
            'SELECT COUNT(*) FROM routine_days d
             INNER JOIN routines r ON r.id = d.routine_id
             WHERE r.user_id = ? AND r.is_active = 1
               AND r.id = (SELECT MAX(r2.id) FROM routines r2
                           WHERE r2.user_id = ? AND r2.is_active = 1)',
            [$clientId, $clientId]
        );

        if ($dias <= 0) {
            return self::ENTRENOS_POR_DEFECTO;
        }

        return min(7, $dias);
    }

    /**
     * Los clientes de un entrenador, cada uno con su semáforo.
     *
     * Los que están sin aceptar van igualmente en la lista, pero sin
     * datos: hasta que no aceptan no se lee nada suyo.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function clientsWithAdherence(int $coachId): array
    {
        $clients = CoachClient::clientsOf($coachId);

        foreach ($clients as $index => $client) {
            $clients[$index]['adherence'] = $client['status'] === 'active'
                ? self::adherence((int) $client['client_id'], CoachClient::shares($client))
                : null;
        }

        return $clients;
    }

    // =================================================================
    // 2. Ficha del cliente
    // =================================================================

    /**
     * Todo lo que el entrenador puede ver de un cliente: sus últimos
     * entrenos, cómo ha comido esta semana y cómo va el peso, cada cosa
     * solo si el cliente la comparte (alta-entrenador). Lo que no
     * comparte llega vacío y la vista lo dice.
     *
     * Nada de esto incluye el email, la contraseña ni la clave de IA del
     * cliente: esos datos no salen de su cuenta.
     *
     * @param array<string, bool>|null $shares CoachClient::shares()
     * @return array<string, mixed>
     */
    public static function dossier(int $clientId, ?array $shares = null): array
    {
        $veEntrenos = (bool) ($shares['share_workouts'] ?? false);
        $veComidas  = (bool) ($shares['share_meals'] ?? false);
        $vePeso     = (bool) ($shares['share_body'] ?? false);

        $desde = date('Y-m-d', strtotime('-' . (self::DIAS - 1) . ' days'));

        return [
            'shares'    => [
                'workouts' => $veEntrenos,
                'meals'    => $veComidas,
                'body'     => $vePeso,
                'photos'   => (bool) ($shares['share_photos'] ?? false),
            ],
            'adherence' => self::adherence($clientId, $shares),
            'sessions'  => !$veEntrenos ? [] : Database::fetchAll(
                'SELECT s.id, s.session_date, s.title, s.started_at, s.finished_at,
                        (SELECT COUNT(*) FROM workout_sets ws WHERE ws.session_id = s.id) AS sets_count,
                        (SELECT COALESCE(SUM(ws.weight_kg * ws.reps), 0) FROM workout_sets ws
                          WHERE ws.session_id = s.id) AS volume_kg
                 FROM workout_sessions s
                 WHERE s.user_id = ?
                 ORDER BY s.session_date DESC, s.id DESC
                 LIMIT 8',
                [$clientId]
            ),
            'nutrition' => $veComidas
                ? MealEntry::averageLastDays($clientId, self::DIAS)
                : ['days' => 0, 'kcal' => 0, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0],
            'mealDays'  => !$veComidas ? [] : Database::fetchAll(
                'SELECT entry_date,
                        ROUND(SUM(kcal)) AS kcal,
                        ROUND(SUM(protein_g)) AS protein_g
                 FROM meal_entries
                 WHERE user_id = ? AND entry_date >= ?
                 GROUP BY entry_date
                 ORDER BY entry_date DESC',
                [$clientId, $desde]
            ),
            'weights'   => $vePeso ? BodyWeight::history($clientId, 90) : [],
            'routines'  => !$veEntrenos ? [] : Database::fetchAll(
                'SELECT r.id, r.name, r.assigned_by, r.created_at,
                        (SELECT COUNT(*) FROM routine_days d WHERE d.routine_id = r.id) AS days_count
                 FROM routines r
                 WHERE r.user_id = ? AND r.is_active = 1
                 ORDER BY r.id DESC
                 LIMIT 10',
                [$clientId]
            ),
            'plans'     => !$veComidas ? [] : Database::fetchAll(
                'SELECT p.id, p.name, p.status, p.assigned_by, p.created_at, p.target_kcal
                 FROM diet_plans p
                 WHERE p.user_id = ?
                 ORDER BY p.id DESC
                 LIMIT 10',
                [$clientId]
            ),
        ];
    }

    // =================================================================
    // 3. Asignaciones
    // =================================================================

    /**
     * Copia una rutina del entrenador a la cuenta del cliente.
     *
     * Los ejercicios personalizados del entrenador no los ve nadie más,
     * así que se adoptan al catálogo del cliente (igual que al copiar la
     * rutina de un amigo). Si no, la copia apuntaría a ejercicios que su
     * nuevo dueño no puede ni ver.
     *
     * @return array{ok:bool, message:string, routine_id?:int}
     */
    public static function assignRoutine(int $coachId, int $clientId, int $routineId, string $coachName): array
    {
        $original = Routine::withDays($routineId, $coachId);

        if ($original === null) {
            return ['ok' => false, 'message' => 'Esa rutina no es tuya o ya no existe.'];
        }

        $newId = Database::transaction(static function () use ($original, $clientId, $coachId, $coachName): int {
            $newId = Database::insert('routines', [
                'user_id'     => $clientId,
                'name'        => mb_substr($original['name'] . ' (de ' . $coachName . ')', 0, 120),
                'description' => $original['description'],
                'is_active'   => 1,
                'assigned_by' => $coachId,
            ]);

            foreach ($original['days'] as $day) {
                $newDayId = Database::insert('routine_days', [
                    'routine_id' => $newId,
                    'day_order'  => $day['day_order'],
                    'name'       => $day['name'],
                    'notes'      => $day['notes'],
                ]);

                foreach ($day['exercises'] as $exercise) {
                    $exerciseId = Exercise::adoptForUser((int) $exercise['exercise_id'], $clientId);

                    // El ejercicio ha desaparecido entre medias: mejor una
                    // rutina con un hueco que la copia entera al traste.
                    if ($exerciseId === 0) {
                        continue;
                    }

                    Database::insert('routine_exercises', [
                        'routine_day_id'  => $newDayId,
                        'exercise_id'     => $exerciseId,
                        'position'        => $exercise['position'],
                        'target_sets'     => $exercise['target_sets'],
                        'target_reps_min' => $exercise['target_reps_min'],
                        'target_reps_max' => $exercise['target_reps_max'],
                        'target_rest_sec' => $exercise['target_rest_sec'],
                        'notes'           => $exercise['notes'],
                    ]);
                }
            }

            return $newId;
        });

        self::notify(
            $clientId,
            'Rutina nueva de ' . $coachName,
            'Ya tienes «' . $original['name'] . '» en tus rutinas.',
            '/gym/rutinas/' . $newId
        );

        return [
            'ok'         => true,
            'message'    => 'Rutina asignada. Ya la tiene en su cuenta y puede editarla como quiera.',
            'routine_id' => $newId,
        ];
    }

    /**
     * Copia un plan de dieta del entrenador a la cuenta del cliente, con
     * todas sus comidas. Llega como borrador: lo activa el cliente si le
     * encaja, que es quien decide qué come.
     *
     * @return array{ok:bool, message:string, plan_id?:int}
     */
    public static function assignDietPlan(int $coachId, int $clientId, int $planId, string $coachName): array
    {
        $original = DietPlan::findForUser($planId, $coachId);

        if ($original === null) {
            return ['ok' => false, 'message' => 'Ese plan no es tuyo o ya no existe.'];
        }

        $newId = Database::transaction(static function () use ($original, $planId, $clientId, $coachId, $coachName): int {
            $newId = Database::insert('diet_plans', [
                'user_id'          => $clientId,
                'name'             => mb_substr($original['name'] . ' (de ' . $coachName . ')', 0, 180),
                'start_date'       => $original['start_date'],
                'end_date'         => $original['end_date'],
                'target_kcal'      => $original['target_kcal'],
                'target_protein_g' => $original['target_protein_g'],
                'target_carbs_g'   => $original['target_carbs_g'],
                'target_fat_g'     => $original['target_fat_g'],
                'status'           => 'draft',
                'assigned_by'      => $coachId,
            ]);

            $meals = Database::fetchAll(
                'SELECT * FROM diet_plan_meals WHERE diet_plan_id = ? ORDER BY day_number ASC, position ASC',
                [$planId]
            );

            foreach ($meals as $meal) {
                Database::insert('diet_plan_meals', [
                    'diet_plan_id' => $newId,
                    'day_number'   => $meal['day_number'],
                    'meal_type'    => $meal['meal_type'],
                    'position'     => $meal['position'],
                    'title'        => $meal['title'],
                    'description'  => $meal['description'],
                    'items_json'   => $meal['items_json'],
                    'kcal'         => $meal['kcal'],
                    'protein_g'    => $meal['protein_g'],
                    'carbs_g'      => $meal['carbs_g'],
                    'fat_g'        => $meal['fat_g'],
                ]);
            }

            return $newId;
        });

        self::notify(
            $clientId,
            'Plan de dieta de ' . $coachName,
            'Tienes «' . $original['name'] . '» esperándote en tus planes.',
            '/ia/dietas/' . $newId
        );

        return [
            'ok'      => true,
            'message' => 'Plan asignado. Lo verá en sus planes de dieta como borrador, listo para activarlo.',
            'plan_id' => $newId,
        ];
    }

    /**
     * Aviso al móvil del cliente. Si no hay VAPID configurado o el
     * cliente no tiene ningún dispositivo, no pasa nada: la asignación
     * ya está hecha y la verá al entrar.
     */
    public static function notify(int $clientId, string $title, string $body, string $path): void
    {
        try {
            PushService::sendToUser($clientId, [
                'title' => $title,
                'body'  => $body,
                'url'   => $path,
                'tag'   => 'coach',
            ]);
        } catch (Throwable $e) {
            Logger::warning('No se pudo avisar al cliente de su entrenador', [
                'client_id' => $clientId,
                'error'     => $e->getMessage(),
            ]);
        }
    }
}

<?php
/**
 * Fuerzalia - Datos de ejemplo (experiencia).
 *
 * Rellena la cuenta con una semana realista para que se pueda ver cómo
 * queda la aplicación llena antes de haber registrado nada: una rutina de
 * tres días, cinco entrenos con sus series, siete días de comidas con
 * alimentos del catálogo, cuatro pesajes, agua y un ayuno terminado.
 *
 * TODO lo que se crea aquí lleva is_demo = 1, así que:
 *   - se distingue de lo que registra la persona de verdad,
 *   - no cuenta para logros ni para retos (ver AchievementService y
 *     ChallengeService),
 *   - se borra entero de una vez con remove().
 *
 * Las fechas son relativas a hoy, de modo que el ejemplo siempre cae en
 * «los últimos 7 días» y las tarjetas del inicio se ven con datos.
 */

declare(strict_types=1);

final class DemoDataService
{
    /** Tablas con columna is_demo, en orden seguro de borrado. */
    private const DEMO_TABLES = [
        'workout_sessions',
        'meal_entries',
        'body_weights',
        'water_logs',
        'fasting_windows',
        'routines',
    ];

    /**
     * Ejercicios que usa la rutina de ejemplo. Si el catálogo global no
     * los trae (instalación sin seeds.sql), se crean al vuelo.
     *
     * @var array<int, array{name:string, muscle_group:string, equipment:string}>
     */
    private const EXERCISES = [
        ['name' => 'Press de banca con barra',       'muscle_group' => 'chest',      'equipment' => 'barbell'],
        ['name' => 'Press militar con barra',        'muscle_group' => 'shoulders',  'equipment' => 'barbell'],
        ['name' => 'Fondos en paralelas',            'muscle_group' => 'chest',      'equipment' => 'bodyweight'],
        ['name' => 'Dominadas',                      'muscle_group' => 'back',       'equipment' => 'bodyweight'],
        ['name' => 'Remo con barra',                 'muscle_group' => 'back',       'equipment' => 'barbell'],
        ['name' => 'Curl con barra',                 'muscle_group' => 'biceps',     'equipment' => 'barbell'],
        ['name' => 'Sentadilla con barra',           'muscle_group' => 'legs', 'equipment' => 'barbell'],
        ['name' => 'Peso muerto rumano',             'muscle_group' => 'hamstrings', 'equipment' => 'barbell'],
        ['name' => 'Prensa de piernas',              'muscle_group' => 'legs', 'equipment' => 'machine'],
    ];

    /**
     * Alimentos de la semana de ejemplo, con sus valores por 100 g por si
     * hay que crearlos. Son alimentos corrientes del catálogo.
     *
     * @var array<string, array{kcal:float, protein:float, carbs:float, fat:float}>
     */
    private const FOODS = [
        'Copos de avena'            => ['kcal' => 389.0, 'protein' => 16.9, 'carbs' => 66.3, 'fat' => 6.9],
        'Leche semidesnatada'       => ['kcal' => 46.0,  'protein' => 3.3,  'carbs' => 4.8,  'fat' => 1.6],
        'Plátano'                   => ['kcal' => 89.0,  'protein' => 1.1,  'carbs' => 22.8, 'fat' => 0.3],
        'Huevo entero'              => ['kcal' => 155.0, 'protein' => 12.6, 'carbs' => 1.1,  'fat' => 10.6],
        'Pechuga de pollo (cruda)'  => ['kcal' => 165.0, 'protein' => 31.0, 'carbs' => 0.0,  'fat' => 3.6],
        'Arroz blanco (crudo)'      => ['kcal' => 360.0, 'protein' => 7.1,  'carbs' => 79.0, 'fat' => 0.7],
        'Lentejas cocidas'          => ['kcal' => 116.0, 'protein' => 9.0,  'carbs' => 20.0, 'fat' => 0.4],
        'Salmón fresco'             => ['kcal' => 208.0, 'protein' => 20.4, 'carbs' => 0.0,  'fat' => 13.4],
        'Merluza'                   => ['kcal' => 86.0,  'protein' => 17.0, 'carbs' => 0.0,  'fat' => 1.3],
        'Yogur griego 0%'           => ['kcal' => 59.0,  'protein' => 10.0, 'carbs' => 3.6,  'fat' => 0.4],
        'Pan integral'              => ['kcal' => 247.0, 'protein' => 9.0,  'carbs' => 41.0, 'fat' => 3.4],
        'Aceite de oliva virgen extra' => ['kcal' => 884.0, 'protein' => 0.0, 'carbs' => 0.0, 'fat' => 100.0],
        'Tomate'                    => ['kcal' => 18.0,  'protein' => 0.9,  'carbs' => 3.9,  'fat' => 0.2],
        'Brócoli'                   => ['kcal' => 34.0,  'protein' => 2.8,  'carbs' => 6.6,  'fat' => 0.4],
        'Almendras'                 => ['kcal' => 579.0, 'protein' => 21.2, 'carbs' => 21.6, 'fat' => 49.9],
    ];

    // =================================================================
    // Consultar
    // =================================================================

    /** ¿Esta cuenta tiene datos de ejemplo cargados ahora mismo? */
    public static function hasDemoData(int $userId): bool
    {
        foreach (self::DEMO_TABLES as $table) {
            $found = (int) Database::value(
                'SELECT COUNT(*) FROM `' . $table . '` WHERE user_id = ? AND is_demo = 1',
                [$userId]
            );

            if ($found > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cuántas filas de ejemplo hay de cada cosa.
     *
     * @return array<string, int>
     */
    public static function counts(int $userId): array
    {
        $counts = [];

        foreach (self::DEMO_TABLES as $table) {
            $counts[$table] = (int) Database::value(
                'SELECT COUNT(*) FROM `' . $table . '` WHERE user_id = ? AND is_demo = 1',
                [$userId]
            );
        }

        return $counts;
    }

    // =================================================================
    // Crear
    // =================================================================

    /**
     * Crea la semana de ejemplo. Si ya la había, no duplica nada.
     *
     * @return array<string, int> filas creadas de cada cosa
     */
    public static function generate(int $userId): array
    {
        if (self::hasDemoData($userId)) {
            return self::counts($userId);
        }

        return Database::transaction(static function () use ($userId): array {
            $exercises = self::ensureExercises();
            $foods     = self::ensureFoods();

            $routineId = self::createRoutine($userId, $exercises);
            $sessions  = self::createWorkouts($userId, $routineId, $exercises);
            $meals     = self::createMeals($userId, $foods);
            $weights   = self::createWeights($userId);
            $water     = self::createWater($userId);
            $fasting   = self::createFasting($userId);

            return [
                'routines'         => 1,
                'workout_sessions' => $sessions,
                'meal_entries'     => $meals,
                'body_weights'     => $weights,
                'water_logs'       => $water,
                'fasting_windows'  => $fasting,
            ];
        });
    }

    // =================================================================
    // Borrar
    // =================================================================

    /**
     * Borra TODOS los datos de ejemplo de esta cuenta y no toca nada más.
     * Las series, los días de rutina y los récords se van solos con los
     * ON DELETE CASCADE de la base de datos.
     *
     * @return int filas borradas
     */
    public static function remove(int $userId): int
    {
        return (int) Database::transaction(static function () use ($userId): int {
            $deleted = 0;

            foreach (self::DEMO_TABLES as $table) {
                $deleted += Database::query(
                    'DELETE FROM `' . $table . '` WHERE user_id = ? AND is_demo = 1',
                    [$userId]
                )->rowCount();
            }

            return $deleted;
        });
    }

    // =================================================================
    // Piezas
    // =================================================================

    /**
     * Devuelve nombre de ejercicio => id, creándolo en el catálogo global
     * si la instalación no lo trae.
     *
     * @return array<string, int>
     */
    private static function ensureExercises(): array
    {
        $ids = [];

        foreach (self::EXERCISES as $exercise) {
            $id = Database::value(
                'SELECT id FROM exercises WHERE name = ? ORDER BY (user_id IS NULL) DESC, id LIMIT 1',
                [$exercise['name']]
            );

            $ids[$exercise['name']] = $id !== null && $id !== false
                ? (int) $id
                : Database::insert('exercises', [
                    'user_id'      => null,
                    'name'         => $exercise['name'],
                    'muscle_group' => $exercise['muscle_group'],
                    'equipment'    => $exercise['equipment'],
                ]);
        }

        return $ids;
    }

    /**
     * Devuelve nombre de alimento => fila completa de foods.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function ensureFoods(): array
    {
        $foods = [];

        foreach (self::FOODS as $name => $macros) {
            $row = Database::fetch(
                'SELECT * FROM foods WHERE name = ? ORDER BY (user_id IS NULL) DESC, id LIMIT 1',
                [$name]
            );

            if ($row === null) {
                $id = Database::insert('foods', [
                    'user_id'      => null,
                    'name'         => $name,
                    'brand'        => null,
                    'kcal_100g'    => $macros['kcal'],
                    'protein_100g' => $macros['protein'],
                    'carbs_100g'   => $macros['carbs'],
                    'fat_100g'     => $macros['fat'],
                ]);

                $row = Database::fetch('SELECT * FROM foods WHERE id = ?', [$id]);
            }

            if ($row !== null) {
                $foods[$name] = $row;
            }
        }

        return $foods;
    }

    /**
     * Rutina de ejemplo de tres días (empuje, tirón y pierna).
     *
     * @param array<string, int> $exercises
     */
    private static function createRoutine(int $userId, array $exercises): int
    {
        $routineId = Database::insert('routines', [
            'user_id'     => $userId,
            'name'        => 'Rutina de ejemplo · 3 días',
            'description' => 'Empuje, tirón y pierna. Forma parte de los datos de ejemplo: bórrala cuando quieras.',
            'is_active'   => 1,
            'is_demo'     => 1,
        ]);

        foreach (self::routinePlan() as $order => $day) {
            $dayId = Database::insert('routine_days', [
                'routine_id' => $routineId,
                'day_order'  => $order + 1,
                'name'       => $day['name'],
            ]);

            foreach ($day['exercises'] as $position => $exercise) {
                if (!isset($exercises[$exercise['name']])) {
                    continue;
                }

                Database::insert('routine_exercises', [
                    'routine_day_id'  => $dayId,
                    'exercise_id'     => $exercises[$exercise['name']],
                    'position'        => $position + 1,
                    'target_sets'     => $exercise['sets'],
                    'target_reps_min' => $exercise['reps_min'],
                    'target_reps_max' => $exercise['reps_max'],
                    'target_rest_sec' => 120,
                ]);
            }
        }

        return $routineId;
    }

    /**
     * Los tres días de la rutina con sus ejercicios y cargas de partida.
     *
     * @return array<int, array{name:string, exercises:array<int, array{name:string, sets:int, reps_min:int, reps_max:int, weight:float, reps:int}>}>
     */
    private static function routinePlan(): array
    {
        return [
            [
                'name'      => 'Día A · Empuje',
                'exercises' => [
                    ['name' => 'Press de banca con barra', 'sets' => 4, 'reps_min' => 6, 'reps_max' => 8,  'weight' => 60.0, 'reps' => 8],
                    ['name' => 'Press militar con barra',  'sets' => 3, 'reps_min' => 8, 'reps_max' => 10, 'weight' => 35.0, 'reps' => 9],
                    ['name' => 'Fondos en paralelas',      'sets' => 3, 'reps_min' => 8, 'reps_max' => 12, 'weight' => 0.0,  'reps' => 10],
                ],
            ],
            [
                'name'      => 'Día B · Tirón',
                'exercises' => [
                    ['name' => 'Dominadas',      'sets' => 4, 'reps_min' => 5,  'reps_max' => 8,  'weight' => 0.0,  'reps' => 7],
                    ['name' => 'Remo con barra', 'sets' => 4, 'reps_min' => 8,  'reps_max' => 10, 'weight' => 55.0, 'reps' => 9],
                    ['name' => 'Curl con barra', 'sets' => 3, 'reps_min' => 10, 'reps_max' => 12, 'weight' => 25.0, 'reps' => 11],
                ],
            ],
            [
                'name'      => 'Día C · Pierna',
                'exercises' => [
                    ['name' => 'Sentadilla con barra', 'sets' => 4, 'reps_min' => 5,  'reps_max' => 8,  'weight' => 80.0, 'reps' => 6],
                    ['name' => 'Peso muerto rumano',   'sets' => 3, 'reps_min' => 8,  'reps_max' => 10, 'weight' => 70.0, 'reps' => 9],
                    ['name' => 'Prensa de piernas',    'sets' => 3, 'reps_min' => 10, 'reps_max' => 12, 'weight' => 140.0, 'reps' => 11],
                ],
            ],
        ];
    }

    /**
     * Cinco entrenos terminados en los últimos siete días, con series de
     * calentamiento y series reales que van subiendo poco a poco.
     *
     * @param array<string, int> $exercises
     * @return int entrenos creados
     */
    private static function createWorkouts(int $userId, int $routineId, array $exercises): int
    {
        $days  = Database::fetchAll(
            'SELECT id, name, day_order FROM routine_days WHERE routine_id = ? ORDER BY day_order',
            [$routineId]
        );

        if ($days === []) {
            return 0;
        }

        $plan = self::routinePlan();

        // Hace 6, 5, 3, 2 y ayer: deja huecos, como un calendario real.
        $offsets = [6, 5, 3, 2, 1];
        $created = 0;

        foreach ($offsets as $index => $daysAgo) {
            $dayIndex = $index % count($days);
            $day      = $days[$dayIndex];
            $date     = date('Y-m-d', strtotime('-' . $daysAgo . ' days'));
            // Progresión suave: cada vuelta a un día sube un pelín la carga.
            $round    = intdiv($index, count($days));

            $sessionId = Database::insert('workout_sessions', [
                'user_id'        => $userId,
                'routine_day_id' => (int) $day['id'],
                'session_date'   => $date,
                'started_at'     => $date . ' 18:30:00',
                'finished_at'    => $date . ' 19:35:00',
                'title'          => (string) $day['name'],
                'notes'          => 'Entreno de ejemplo.',
                'is_demo'        => 1,
            ]);

            foreach ($plan[$dayIndex]['exercises'] as $exercise) {
                if (!isset($exercises[$exercise['name']])) {
                    continue;
                }

                $exerciseId = $exercises[$exercise['name']];
                $weight     = $exercise['weight'] + ($round * 2.5);
                $number     = 0;

                // Calentamiento solo si el ejercicio lleva peso.
                if ($weight > 0) {
                    $number++;
                    self::insertSet($sessionId, $userId, $exerciseId, $number, round($weight * 0.5, 1), 12, null, true);
                }

                for ($serie = 1; $serie <= $exercise['sets']; $serie++) {
                    $number++;
                    // Las últimas series pierden una repetición y suben de RPE.
                    $reps = max(1, $exercise['reps'] - intdiv($serie, 3));
                    $rpe  = min(10.0, 7.0 + ($serie * 0.5));

                    self::insertSet($sessionId, $userId, $exerciseId, $number, $weight, $reps, $rpe, false);
                }
            }

            $created++;
        }

        return $created;
    }

    /** Una serie del entreno de ejemplo, con su 1RM estimado ya calculado. */
    private static function insertSet(
        int $sessionId,
        int $userId,
        int $exerciseId,
        int $setNumber,
        float $weightKg,
        int $reps,
        ?float $rpe,
        bool $isWarmup
    ): void {
        Database::insert('workout_sets', [
            'session_id'    => $sessionId,
            'exercise_id'   => $exerciseId,
            'user_id'       => $userId,
            'set_number'    => $setNumber,
            'weight_kg'     => round($weightKg, 2),
            'reps'          => $reps,
            'rpe'           => $rpe,
            'is_warmup'     => $isWarmup ? 1 : 0,
            'estimated_1rm' => $isWarmup ? null : StrengthCalculator::epley1rm($weightKg, $reps),
        ]);
    }

    /**
     * Siete días de diario con alimentos de verdad: desayuno, comida,
     * cena y un tentempié.
     *
     * @param array<string, array<string, mixed>> $foods
     * @return int entradas creadas
     */
    private static function createMeals(int $userId, array $foods): int
    {
        $created = 0;
        /** @var int[] $ids ids de las entradas creadas, para marcarlas al final */
        $ids     = [];

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = date('Y-m-d', strtotime('-' . $daysAgo . ' days'));

            foreach (self::mealPlan($daysAgo) as $meal) {
                foreach ($meal['items'] as $item) {
                    if (!isset($foods[$item['food']])) {
                        continue;
                    }

                    $ids[] = MealEntry::addFood(
                        $userId,
                        $date,
                        $meal['type'],
                        $foods[$item['food']],
                        (float) $item['grams']
                    );

                    $created++;
                }
            }
        }

        // MealEntry::addFood es de otro módulo y no conoce is_demo: se
        // marcan aquí, por id, SOLO las entradas que acabamos de crear
        // (nunca las que la persona tuviera ya de esos mismos días).
        if ($ids !== []) {
            Database::query(
                'UPDATE meal_entries SET is_demo = 1 WHERE id IN ('
                    . implode(',', array_fill(0, count($ids), '?')) . ')',
                $ids
            );
        }

        return $created;
    }

    /**
     * El menú del día. Va rotando para que la semana no sea siete veces
     * lo mismo, pero siempre cuadra más o menos en calorías.
     *
     * @return array<int, array{type:string, items:array<int, array{food:string, grams:int}>}>
     */
    private static function mealPlan(int $daysAgo): array
    {
        $par = $daysAgo % 2 === 0;

        return [
            [
                'type'  => 'breakfast',
                'items' => [
                    ['food' => 'Copos de avena',      'grams' => 70],
                    ['food' => 'Leche semidesnatada', 'grams' => 250],
                    ['food' => $par ? 'Plátano' : 'Yogur griego 0%', 'grams' => $par ? 120 : 150],
                ],
            ],
            [
                'type'  => 'lunch',
                'items' => [
                    ['food' => $par ? 'Pechuga de pollo (cruda)' : 'Lentejas cocidas', 'grams' => $par ? 180 : 250],
                    ['food' => 'Arroz blanco (crudo)', 'grams' => 80],
                    ['food' => $par ? 'Brócoli' : 'Tomate', 'grams' => 150],
                    ['food' => 'Aceite de oliva virgen extra', 'grams' => 10],
                ],
            ],
            [
                'type'  => 'snack',
                'items' => [
                    ['food' => 'Yogur griego 0%', 'grams' => 150],
                    ['food' => 'Almendras',       'grams' => 25],
                ],
            ],
            [
                'type'  => 'dinner',
                'items' => [
                    ['food' => $par ? 'Merluza' : 'Salmón fresco', 'grams' => 180],
                    ['food' => 'Pan integral', 'grams' => 60],
                    ['food' => 'Huevo entero',  'grams' => 60],
                ],
            ],
        ];
    }

    /**
     * Cuatro pesajes de la última semana con una bajada suave. Si ese día
     * ya había un peso de verdad, se respeta (la tabla solo admite uno).
     *
     * @return int pesajes creados
     */
    private static function createWeights(int $userId): int
    {
        $created = 0;
        $plan    = [7 => 78.4, 5 => 78.1, 3 => 77.9, 1 => 77.6];

        foreach ($plan as $daysAgo => $kg) {
            $date = date('Y-m-d', strtotime('-' . $daysAgo . ' days'));

            $exists = (int) Database::value(
                'SELECT COUNT(*) FROM body_weights WHERE user_id = ? AND measured_on = ?',
                [$userId, $date]
            );

            if ($exists > 0) {
                continue;
            }

            Database::insert('body_weights', [
                'user_id'     => $userId,
                'measured_on' => $date,
                'weight_kg'   => $kg,
                'notes'       => 'Peso de ejemplo',
                'is_demo'     => 1,
            ]);

            $created++;
        }

        return $created;
    }

    /**
     * Agua bebida en los últimos días, en vasos de 250 ml.
     *
     * @return int registros creados
     */
    private static function createWater(int $userId): int
    {
        $created = 0;

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date  = date('Y-m-d', strtotime('-' . $daysAgo . ' days'));
            // Hoy va a medias, que es lo normal a media tarde.
            $vasos = $daysAgo === 0 ? 4 : (6 + ($daysAgo % 3));

            for ($vaso = 0; $vaso < $vasos; $vaso++) {
                Database::insert('water_logs', [
                    'user_id'  => $userId,
                    'log_date' => $date,
                    'ml'       => 250,
                    'is_demo'  => 1,
                ]);

                $created++;
            }
        }

        return $created;
    }

    /** Un ayuno 16/8 terminado ayer. */
    private static function createFasting(int $userId): int
    {
        $start = date('Y-m-d 21:00:00', strtotime('-2 days'));
        $end   = date('Y-m-d 13:00:00', strtotime('-1 day'));

        Database::insert('fasting_windows', [
            'user_id'      => $userId,
            'started_at'   => $start,
            'ended_at'     => $end,
            'target_hours' => 16.0,
            'is_demo'      => 1,
        ]);

        return 1;
    }
}

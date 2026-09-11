<?php
/**
 * Fuerzalia - Diario de comidas.
 *
 * Cada entrada guarda los macros CONGELADOS en el momento de registrarla.
 * Si mañana se corrigen los datos de un alimento, el historial no cambia,
 * y los resúmenes se calculan con un SUM() directo sobre esta tabla.
 */

declare(strict_types=1);

final class MealEntry extends Model
{
    protected static string $table = 'meal_entries';

    /** Tipos de comida, alineados con el ENUM de la base de datos. */
    public const MEAL_TYPES = [
        'breakfast' => 'Desayuno',
        'lunch'     => 'Comida',
        'dinner'    => 'Cena',
        'snack'     => 'Snacks',
    ];

    /**
     * Micronutrientes que se congelan en cada entrada, con su etiqueta.
     * Son opcionales: valen NULL cuando el alimento no trae el dato.
     */
    public const MICRONUTRIENTS = [
        'fiber_g'         => 'Fibra',
        'sugar_g'         => 'Azúcares',
        'salt_g'          => 'Sal',
        'saturated_fat_g' => 'Grasa saturada',
    ];

    /** Etiqueta legible de un tipo de comida. */
    public static function mealLabel(?string $key): string
    {
        return self::MEAL_TYPES[$key ?? ''] ?? 'Comida';
    }

    // -----------------------------------------------------------------
    // Registrar
    // -----------------------------------------------------------------

    /**
     * Añade un alimento al diario.
     *
     * @param array<string, mixed> $food fila de la tabla foods
     */
    public static function addFood(
        int $userId,
        string $date,
        string $mealType,
        array $food,
        float $grams,
        string $source = 'manual'
    ): int {
        $grams  = max(0.1, min(20000, $grams));
        $macros = Food::macrosFor($food, $grams);
        $micros = Food::microsFor($food, $grams);

        return Database::insert('meal_entries', [
            'user_id'    => $userId,
            'entry_date' => $date,
            'meal_type'  => isset(self::MEAL_TYPES[$mealType]) ? $mealType : 'snack',
            'food_id'    => (int) $food['id'],
            'recipe_id'  => null,
            'label'      => mb_substr(Food::fullName($food), 0, 180),
            'quantity_g' => $grams,
            'servings'   => null,
            'kcal'       => $macros['kcal'],
            'protein_g'  => $macros['protein_g'],
            'carbs_g'    => $macros['carbs_g'],
            'fat_g'      => $macros['fat_g'],
            'fiber_g'         => $micros['fiber_g'],
            'sugar_g'         => $micros['sugar_g'],
            'salt_g'          => $micros['salt_g'],
            'saturated_fat_g' => $micros['saturated_fat_g'],
            'source'     => $source,
        ]);
    }

    /**
     * Añade una entrada que no corresponde a ningún alimento de la base:
     * una comida estimada a partir de una foto o de una descripción en
     * texto, o tecleada a mano con sus calorías. Los macros llegan ya
     * calculados y se guardan tal cual, acotados a lo que admiten las
     * columnas DECIMAL.
     *
     * @param array{kcal:float, protein_g:float, carbs_g:float, fat_g:float} $macros
     */
    public static function addEstimated(
        int $userId,
        string $date,
        string $mealType,
        string $label,
        ?float $grams,
        array $macros,
        string $source = 'quick'
    ): int {
        $source = in_array($source, ['ai_photo', 'ai_text', 'quick', 'estimate'], true) ? $source : 'quick';
        $label  = mb_substr(trim($label), 0, 180);

        if ($label === '') {
            $label = match ($source) {
                'ai_photo' => 'Comida estimada por foto',
                'ai_text'  => 'Comida estimada por texto',
                'estimate' => 'Comida estimada',
                default    => 'Entrada rápida',
            };
        }

        $bounded = static fn (mixed $value, float $max): float => round(max(0.0, min($max, (float) $value)), 2);

        return Database::insert('meal_entries', [
            'user_id'    => $userId,
            'entry_date' => $date,
            'meal_type'  => isset(self::MEAL_TYPES[$mealType]) ? $mealType : 'snack',
            'food_id'    => null,
            'recipe_id'  => null,
            'label'      => $label,
            'quantity_g' => ($grams !== null && $grams > 0) ? $bounded($grams, 20000) : null,
            'servings'   => null,
            'kcal'       => $bounded($macros['kcal'] ?? 0, 99999),
            'protein_g'  => $bounded($macros['protein_g'] ?? 0, 9999),
            'carbs_g'    => $bounded($macros['carbs_g'] ?? 0, 9999),
            'fat_g'      => $bounded($macros['fat_g'] ?? 0, 9999),
            'source'     => $source,
        ]);
    }

    /**
     * Añade raciones de una receta al diario.
     *
     * @param array<string, mixed> $recipe fila de la tabla recipes
     */
    public static function addRecipe(
        int $userId,
        string $date,
        string $mealType,
        array $recipe,
        float $servings,
        string $source = 'recipe'
    ): int {
        $servings = max(0.1, min(50, $servings));

        // Se calcula desde los totales de la receta, no desde perServing():
        // dividir, redondear y volver a multiplicar arrastra error
        // (1000 kcal en 3 raciones darían 999,99 al reconstruirlas).
        $total = max(0.25, (float) $recipe['servings']);
        $share = $servings / $total;

        // Los micronutrientes no están cacheados en la tabla recipes: se
        // suman desde los ingredientes en el momento de registrar.
        $micros = Recipe::microTotals((int) $recipe['id'], $share);

        return Database::insert('meal_entries', [
            'user_id'    => $userId,
            'entry_date' => $date,
            'meal_type'  => isset(self::MEAL_TYPES[$mealType]) ? $mealType : 'snack',
            'food_id'    => null,
            'recipe_id'  => (int) $recipe['id'],
            'label'      => mb_substr((string) $recipe['name'], 0, 180),
            'quantity_g' => round(((float) $recipe['total_weight_g']) * $share, 2),
            'servings'   => $servings,
            'kcal'       => round(((float) $recipe['total_kcal']) * $share, 2),
            'protein_g'  => round(((float) $recipe['total_protein_g']) * $share, 2),
            'carbs_g'    => round(((float) $recipe['total_carbs_g']) * $share, 2),
            'fat_g'      => round(((float) $recipe['total_fat_g']) * $share, 2),
            'fiber_g'         => $micros['fiber_g'],
            'sugar_g'         => $micros['sugar_g'],
            'salt_g'          => $micros['salt_g'],
            'saturated_fat_g' => $micros['saturated_fat_g'],
            'source'     => $source,
        ]);
    }

    /**
     * Cambia la cantidad de una entrada y recalcula sus macros.
     * Si el alimento original ya no existe, se escalan los macros
     * guardados proporcionalmente, que es lo más honesto que se puede hacer.
     */
    public static function updateQuantity(int $id, int $userId, float $quantity): bool
    {
        $entry = self::findForUser($id, $userId);

        if ($entry === null) {
            return false;
        }

        // Entrada de receta: la cantidad son raciones.
        if ($entry['recipe_id'] !== null) {
            $recipe = Recipe::findForUser((int) $entry['recipe_id'], $userId);

            if ($recipe === null) {
                return false;
            }

            $servings = max(0.1, min(50, $quantity));
            $total    = max(0.25, (float) $recipe['servings']);
            $share    = $servings / $total;

            $micros = Recipe::microTotals((int) $recipe['id'], $share);

            Database::update('meal_entries', [
                'servings'   => $servings,
                'quantity_g' => round(((float) $recipe['total_weight_g']) * $share, 2),
                'kcal'       => round(((float) $recipe['total_kcal']) * $share, 2),
                'protein_g'  => round(((float) $recipe['total_protein_g']) * $share, 2),
                'carbs_g'    => round(((float) $recipe['total_carbs_g']) * $share, 2),
                'fat_g'      => round(((float) $recipe['total_fat_g']) * $share, 2),
                'fiber_g'         => $micros['fiber_g'],
                'sugar_g'         => $micros['sugar_g'],
                'salt_g'          => $micros['salt_g'],
                'saturated_fat_g' => $micros['saturated_fat_g'],
            ], ['id' => $id, 'user_id' => $userId]);

            return true;
        }

        // Entrada de alimento: la cantidad son gramos.
        $grams = max(0.1, min(20000, $quantity));
        $food  = $entry['food_id'] === null ? null : Food::findAvailable((int) $entry['food_id'], $userId);

        $micros = ['fiber_g' => null, 'sugar_g' => null, 'salt_g' => null, 'saturated_fat_g' => null];

        if ($food !== null) {
            $macros = Food::macrosFor($food, $grams);
            $micros = Food::microsFor($food, $grams);
        } elseif ($entry['quantity_g'] === null) {
            // Entrada rápida sin gramos: no hay nada con lo que escalar, así
            // que se anota la cantidad y los macros se dejan como están.
            $macros = [
                'kcal'      => (float) $entry['kcal'],
                'protein_g' => (float) $entry['protein_g'],
                'carbs_g'   => (float) $entry['carbs_g'],
                'fat_g'     => (float) $entry['fat_g'],
            ];
        } else {
            // El alimento se borró (o la entrada viene de un plan o de una
            // foto y nunca tuvo alimento): escalamos los macros congelados.
            $previous = max(0.1, (float) $entry['quantity_g']);
            $factor   = $grams / $previous;

            $macros = [
                'kcal'      => round(((float) $entry['kcal']) * $factor, 2),
                'protein_g' => round(((float) $entry['protein_g']) * $factor, 2),
                'carbs_g'   => round(((float) $entry['carbs_g']) * $factor, 2),
                'fat_g'     => round(((float) $entry['fat_g']) * $factor, 2),
            ];

            // Los micronutrientes se escalan igual, si los había.
            foreach (array_keys($micros) as $field) {
                $micros[$field] = $entry[$field] === null
                    ? null
                    : round(((float) $entry[$field]) * $factor, 2);
            }
        }

        Database::update('meal_entries', [
            'quantity_g' => $grams,
            'kcal'       => $macros['kcal'],
            'protein_g'  => $macros['protein_g'],
            'carbs_g'    => $macros['carbs_g'],
            'fat_g'      => $macros['fat_g'],
            'fiber_g'         => $micros['fiber_g'],
            'sugar_g'         => $micros['sugar_g'],
            'salt_g'          => $micros['salt_g'],
            'saturated_fat_g' => $micros['saturated_fat_g'],
        ], ['id' => $id, 'user_id' => $userId]);

        return true;
    }

    // -----------------------------------------------------------------
    // Consultas
    // -----------------------------------------------------------------

    /**
     * Diario de un día, agrupado por tipo de comida y con los totales
     * de cada bloque. Devuelve siempre las cuatro comidas, aunque estén vacías.
     *
     * @return array<string, array{label:string, entries:array<int, array<string, mixed>>, totals:array<string, float>}>
     */
    public static function forDay(int $userId, string $date): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM meal_entries
             WHERE user_id = ? AND entry_date = ?
             ORDER BY FIELD(meal_type, \'breakfast\',\'lunch\',\'dinner\',\'snack\'), id ASC',
            [$userId, $date]
        );

        $meals = [];
        foreach (self::MEAL_TYPES as $key => $label) {
            $meals[$key] = [
                'label'   => $label,
                'entries' => [],
                'totals'  => ['kcal' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0],
            ];
        }

        foreach ($rows as $row) {
            $type = (string) $row['meal_type'];

            if (!isset($meals[$type])) {
                $type = 'snack';
            }

            $meals[$type]['entries'][] = $row;

            // Lo planificado se ve, pero no suma hasta que se confirma.
            if ((string) ($row['status'] ?? 'logged') === 'planned') {
                continue;
            }

            foreach (['kcal', 'protein_g', 'carbs_g', 'fat_g'] as $field) {
                $meals[$type]['totals'][$field] += (float) $row[$field];
            }
        }

        // Redondeo final, para no arrastrar decimales de coma flotante.
        foreach ($meals as $key => $meal) {
            foreach ($meal['totals'] as $field => $value) {
                $meals[$key]['totals'][$field] = round($value, 1);
            }
        }

        return $meals;
    }

    /**
     * Totales de un día.
     *
     * Además de los macros devuelve los micronutrientes y, para cada uno,
     * cuántas entradas del día NO traían ese dato (`*_missing`): sumar
     * solo lo conocido y callarlo daría una cifra engañosamente baja.
     *
     * @return array<string, float|int>
     */
    public static function dayTotals(int $userId, string $date): array
    {
        $row = Database::fetch(
            'SELECT COALESCE(SUM(kcal), 0)      AS kcal,
                    COALESCE(SUM(protein_g), 0) AS protein_g,
                    COALESCE(SUM(carbs_g), 0)   AS carbs_g,
                    COALESCE(SUM(fat_g), 0)     AS fat_g,
                    COUNT(*)                    AS entries,
                    COALESCE(SUM(fiber_g), 0)         AS fiber_g,
                    COALESCE(SUM(sugar_g), 0)         AS sugar_g,
                    COALESCE(SUM(salt_g), 0)          AS salt_g,
                    COALESCE(SUM(saturated_fat_g), 0) AS saturated_fat_g,
                    SUM(fiber_g IS NULL)         AS fiber_g_missing,
                    SUM(sugar_g IS NULL)         AS sugar_g_missing,
                    SUM(salt_g IS NULL)          AS salt_g_missing,
                    SUM(saturated_fat_g IS NULL) AS saturated_fat_g_missing
             FROM meal_entries
             WHERE user_id = ? AND entry_date = ? AND status = \'logged\'',
            [$userId, $date]
        );

        $totals = [
            'kcal'      => round((float) ($row['kcal'] ?? 0), 1),
            'protein_g' => round((float) ($row['protein_g'] ?? 0), 1),
            'carbs_g'   => round((float) ($row['carbs_g'] ?? 0), 1),
            'fat_g'     => round((float) ($row['fat_g'] ?? 0), 1),
            'entries'   => (int) ($row['entries'] ?? 0),
        ];

        foreach (array_keys(self::MICRONUTRIENTS) as $field) {
            $totals[$field]              = round((float) ($row[$field] ?? 0), 1);
            $totals[$field . '_missing'] = (int) ($row[$field . '_missing'] ?? 0);
        }

        return $totals;
    }

    // -----------------------------------------------------------------
    // Sugerencias por franja horaria
    // -----------------------------------------------------------------

    /** Tipo de comida que toca según una hora del día (0-23). */
    public static function mealTypeForHour(int $hour): string
    {
        return match (true) {
            $hour < 11 => 'breakfast',
            $hour < 16 => 'lunch',
            $hour < 20 => 'snack',
            default    => 'dinner',
        };
    }

    /**
     * Lo que el usuario suele tomar en una comida concreta: los alimentos
     * y recetas que más ha registrado en ese tipo de comida en los últimos
     * días, con la cantidad habitual (la MEDIANA, que no se va con un día
     * suelto de 500 g).
     *
     * Solo entran entradas que apuntan a un alimento o a una receta que
     * siguen existiendo: lo estimado por foto o tecleado a mano no se
     * puede volver a añadir de un toque.
     *
     * @return array<int, array{kind:string, id:int, name:string, uses:int, quantity:float, kcal:float}>
     */
    public static function frequentForMeal(int $userId, string $mealType, int $limit = 6, int $days = 60): array
    {
        if (!isset(self::MEAL_TYPES[$mealType])) {
            return [];
        }

        $limit = max(1, min(20, $limit));
        $days  = max(7, min(365, $days));
        $from  = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $rows = Database::fetchAll(
            'SELECT m.food_id, m.recipe_id, m.quantity_g, m.servings, m.kcal,
                    m.portion_label, m.portion_units,
                    f.name AS food_name, f.brand AS food_brand, f.serving_g,
                    r.name AS recipe_name
             FROM meal_entries m
             LEFT JOIN foods   f ON f.id = m.food_id AND (f.user_id IS NULL OR f.user_id = m.user_id)
             LEFT JOIN recipes r ON r.id = m.recipe_id AND r.user_id = m.user_id
             WHERE m.user_id = ? AND m.meal_type = ? AND m.entry_date >= ?
               AND m.status = \'logged\'
               AND (f.id IS NOT NULL OR r.id IS NOT NULL)',
            [$userId, $mealType, $from]
        );

        /** @var array<string, array<string, mixed>> $groups */
        $groups = [];

        foreach ($rows as $row) {
            $isRecipe = $row['recipe_id'] !== null && $row['recipe_name'] !== null;
            $key      = $isRecipe ? 'r' . $row['recipe_id'] : 'f' . $row['food_id'];

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'kind'       => $isRecipe ? 'recipe' : 'food',
                    'id'         => (int) ($isRecipe ? $row['recipe_id'] : $row['food_id']),
                    'name'       => (string) ($isRecipe ? $row['recipe_name'] : $row['food_name']),
                    'brand'      => $isRecipe ? null : ($row['food_brand'] ?: null),
                    'uses'       => 0,
                    'amounts'    => [],
                    'kcal'       => [],
                    'fallback'   => $isRecipe ? 1.0 : (float) ($row['serving_g'] ?: 100),
                    // comer-mejor: la porción con la que se suele registrar.
                    'portions'   => [],
                ];
            }

            if (!empty($row['portion_label'])) {
                $label = (string) $row['portion_label'];
                $groups[$key]['portions'][$label] = ($groups[$key]['portions'][$label] ?? 0) + 1;
            }

            $amount = $isRecipe ? (float) $row['servings'] : (float) $row['quantity_g'];

            $groups[$key]['uses']++;
            $groups[$key]['kcal'][] = (float) $row['kcal'];

            if ($amount > 0) {
                $groups[$key]['amounts'][] = $amount;
            }
        }

        usort($groups, static function (array $a, array $b): int {
            return $b['uses'] <=> $a['uses'] ?: strcmp($a['name'], $b['name']);
        });

        $suggestions = [];

        foreach (array_slice($groups, 0, $limit) as $group) {
            $quantity = self::median($group['amounts']) ?? $group['fallback'];
            $quantity = $group['kind'] === 'recipe'
                ? round(max(0.25, min(50.0, $quantity)), 2)
                : round(max(1.0, min(20000.0, $quantity)));

            // La porción más repetida, si el usuario suele usar alguna.
            $portion = null;

            if (($group['portions'] ?? []) !== []) {
                arsort($group['portions']);
                $portion = (string) array_key_first($group['portions']);
            }

            $suggestions[] = [
                'kind'     => $group['kind'],
                'id'       => $group['id'],
                'name'     => $group['name'],
                'brand'    => $group['brand'],
                'uses'     => $group['uses'],
                'quantity' => $quantity,
                'kcal'     => round(self::median($group['kcal']) ?? 0.0, 0),
                'portion'  => $portion,
            ];
        }

        return $suggestions;
    }

    /**
     * Mediana de una lista de números. Null si la lista está vacía.
     *
     * @param array<int, float> $values
     */
    private static function median(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        sort($values);
        $count  = count($values);
        $middle = intdiv($count, 2);

        return $count % 2 === 1
            ? $values[$middle]
            : ($values[$middle - 1] + $values[$middle]) / 2;
    }

    /**
     * Totales día a día en un rango de fechas (para la gráfica semanal).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function totalsBetween(int $userId, string $from, string $to): array
    {
        return Database::fetchAll(
            'SELECT entry_date,
                    SUM(kcal)      AS kcal,
                    SUM(protein_g) AS protein_g,
                    SUM(carbs_g)   AS carbs_g,
                    SUM(fat_g)     AS fat_g
             FROM meal_entries
             WHERE user_id = ? AND entry_date BETWEEN ? AND ? AND status = \'logged\'
             GROUP BY entry_date
             ORDER BY entry_date ASC',
            [$userId, $from, $to]
        );
    }

    /**
     * Resumen de los últimos N días en texto plano.
     * Es lo que se le pasa al agente de IA en el prompt de sistema.
     */
    public static function recentSummaryText(int $userId, int $days = 7): string
    {
        $days = max(1, min(30, $days));
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $rows = self::totalsBetween($userId, $from, today());

        if ($rows === []) {
            return 'Sin registros de comidas en los últimos ' . $days . ' días.';
        }

        $lines = [];
        foreach ($rows as $row) {
            $lines[] = sprintf(
                '%s: %d kcal (P %dg / HC %dg / G %dg)',
                format_date((string) $row['entry_date']),
                (int) round((float) $row['kcal']),
                (int) round((float) $row['protein_g']),
                (int) round((float) $row['carbs_g']),
                (int) round((float) $row['fat_g'])
            );
        }

        return implode("\n", $lines);
    }

    /**
     * Media diaria de los últimos N días, contando solo los días con registros.
     *
     * @return array{kcal:float, protein_g:float, carbs_g:float, fat_g:float, days:int}
     */
    public static function averageLastDays(int $userId, int $days = 7): array
    {
        $days = max(1, min(90, $days));
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $rows = self::totalsBetween($userId, $from, today());
        $count = count($rows);

        if ($count === 0) {
            return ['kcal' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0, 'days' => 0];
        }

        $sum = ['kcal' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0];

        foreach ($rows as $row) {
            foreach ($sum as $field => $value) {
                $sum[$field] = $value + (float) $row[$field];
            }
        }

        return [
            'kcal'      => round($sum['kcal'] / $count, 1),
            'protein_g' => round($sum['protein_g'] / $count, 1),
            'carbs_g'   => round($sum['carbs_g'] / $count, 1),
            'fat_g'     => round($sum['fat_g'] / $count, 1),
            'days'      => $count,
        ];
    }

    /** Cuántas entradas tiene el usuario en total (para la checklist del inicio). */
    public static function countForUser(int $userId): int
    {
        $row = Database::fetch('SELECT COUNT(*) AS total FROM meal_entries WHERE user_id = ?', [$userId]);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Copia todas las entradas de un día a otro.
     * Útil para repetir el menú del día anterior.
     *
     * @return int número de entradas copiadas
     */
    public static function copyDay(int $userId, string $from, string $to): int
    {
        $rows = Database::fetchAll(
            'SELECT * FROM meal_entries WHERE user_id = ? AND entry_date = ? AND status = \'logged\'',
            [$userId, $from]
        );

        if ($rows === []) {
            return 0;
        }

        Database::transaction(static function () use ($rows, $to): void {
            foreach ($rows as $row) {
                Database::insert('meal_entries', [
                    'user_id'    => $row['user_id'],
                    'entry_date' => $to,
                    'meal_type'  => $row['meal_type'],
                    'food_id'    => $row['food_id'],
                    'recipe_id'  => $row['recipe_id'],
                    'label'      => $row['label'],
                    'quantity_g' => $row['quantity_g'],
                    'servings'   => $row['servings'],
                    'kcal'       => $row['kcal'],
                    'protein_g'  => $row['protein_g'],
                    'carbs_g'    => $row['carbs_g'],
                    'fat_g'      => $row['fat_g'],
                    'fiber_g'         => $row['fiber_g'],
                    'sugar_g'         => $row['sugar_g'],
                    'salt_g'          => $row['salt_g'],
                    'saturated_fat_g' => $row['saturated_fat_g'],
                    'source'     => $row['source'],
                ]);
            }
        });

        return count($rows);
    }

    // =================================================================
    // comer-mejor: entradas planificadas, porciones y estimaciones
    // =================================================================

    /**
     * Confirma una entrada que venía del planificador: pasa de
     * «planificado» a contar de verdad. Si es una receta, además
     * descuenta raciones del lote cocinado que quede abierto.
     *
     * @return array{ok:bool, discounted:float}
     */
    public static function confirmPlanned(int $id, int $userId): array
    {
        $entry = self::findForUser($id, $userId);

        if ($entry === null || (string) ($entry['status'] ?? 'logged') !== 'planned') {
            return ['ok' => false, 'discounted' => 0.0];
        }

        Database::update('meal_entries', ['status' => 'logged'], ['id' => $id, 'user_id' => $userId]);

        $discounted = 0.0;

        if ($entry['recipe_id'] !== null) {
            $discounted = RecipeBatch::consume(
                (int) $entry['recipe_id'],
                $userId,
                (float) ($entry['servings'] ?? 1)
            );
        }

        return ['ok' => true, 'discounted' => $discounted];
    }

    /**
     * Guarda la porción con la que se registró una entrada («2 rebanadas»)
     * para poder repetirla igual la próxima vez. Los gramos ya están
     * calculados: esto es solo la etiqueta.
     */
    public static function setPortion(int $id, ?string $label, ?float $units): void
    {
        $label = $label === null ? null : mb_substr(trim($label), 0, 60);

        if ($label === '' || $units === null || $units <= 0) {
            $label = null;
            $units = null;
        }

        Database::update('meal_entries', [
            'portion_label' => $label,
            'portion_units' => $units === null ? null : round(min(9999.0, $units), 2),
        ], ['id' => $id]);
    }

    /** Cuántas entradas planificadas quedan sin confirmar ese día. */
    public static function plannedCount(int $userId, string $date): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM meal_entries
             WHERE user_id = ? AND entry_date = ? AND status = \'planned\'',
            [$userId, $date]
        );
    }

    /** Borra de golpe lo planificado y no confirmado de un día. */
    public static function discardPlanned(int $userId, string $date): int
    {
        return Database::query(
            'DELETE FROM meal_entries
             WHERE user_id = ? AND entry_date = ? AND status = \'planned\'',
            [$userId, $date]
        )->rowCount();
    }
}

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
        $source = in_array($source, ['ai_photo', 'ai_text', 'quick'], true) ? $source : 'quick';
        $label  = mb_substr(trim($label), 0, 180);

        if ($label === '') {
            $label = match ($source) {
                'ai_photo' => 'Comida estimada por foto',
                'ai_text'  => 'Comida estimada por texto',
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

            Database::update('meal_entries', [
                'servings'   => $servings,
                'quantity_g' => round(((float) $recipe['total_weight_g']) * $share, 2),
                'kcal'       => round(((float) $recipe['total_kcal']) * $share, 2),
                'protein_g'  => round(((float) $recipe['total_protein_g']) * $share, 2),
                'carbs_g'    => round(((float) $recipe['total_carbs_g']) * $share, 2),
                'fat_g'      => round(((float) $recipe['total_fat_g']) * $share, 2),
            ], ['id' => $id, 'user_id' => $userId]);

            return true;
        }

        // Entrada de alimento: la cantidad son gramos.
        $grams = max(0.1, min(20000, $quantity));
        $food  = $entry['food_id'] === null ? null : Food::findAvailable((int) $entry['food_id'], $userId);

        if ($food !== null) {
            $macros = Food::macrosFor($food, $grams);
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
        }

        Database::update('meal_entries', [
            'quantity_g' => $grams,
            'kcal'       => $macros['kcal'],
            'protein_g'  => $macros['protein_g'],
            'carbs_g'    => $macros['carbs_g'],
            'fat_g'      => $macros['fat_g'],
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
     * @return array{kcal:float, protein_g:float, carbs_g:float, fat_g:float, entries:int}
     */
    public static function dayTotals(int $userId, string $date): array
    {
        $row = Database::fetch(
            'SELECT COALESCE(SUM(kcal), 0)      AS kcal,
                    COALESCE(SUM(protein_g), 0) AS protein_g,
                    COALESCE(SUM(carbs_g), 0)   AS carbs_g,
                    COALESCE(SUM(fat_g), 0)     AS fat_g,
                    COUNT(*)                    AS entries
             FROM meal_entries
             WHERE user_id = ? AND entry_date = ?',
            [$userId, $date]
        );

        return [
            'kcal'      => round((float) ($row['kcal'] ?? 0), 1),
            'protein_g' => round((float) ($row['protein_g'] ?? 0), 1),
            'carbs_g'   => round((float) ($row['carbs_g'] ?? 0), 1),
            'fat_g'     => round((float) ($row['fat_g'] ?? 0), 1),
            'entries'   => (int) ($row['entries'] ?? 0),
        ];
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
             WHERE user_id = ? AND entry_date BETWEEN ? AND ?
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
            'SELECT * FROM meal_entries WHERE user_id = ? AND entry_date = ?',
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
                    'source'     => $row['source'],
                ]);
            }
        });

        return count($rows);
    }
}

<?php
/**
 * Fuerzalia - Recetas propias.
 *
 * Los totales (total_kcal, total_protein_g...) son de la receta COMPLETA
 * y se recalculan cada vez que cambian los ingredientes. Se cachean en la
 * tabla para que el diario no tenga que sumar ingredientes en cada consulta.
 */

declare(strict_types=1);

final class Recipe extends Model
{
    protected static string $table = 'recipes';

    /**
     * Recetas del usuario con su número de ingredientes.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM recipe_items i WHERE i.recipe_id = r.id) AS items_count
             FROM recipes r
             WHERE r.user_id = ?
             ORDER BY r.name ASC',
            [$userId]
        );
    }

    /**
     * Receta con sus ingredientes y los macros de cada uno.
     *
     * @return array<string, mixed>|null
     */
    public static function withItems(int $id, int $userId): ?array
    {
        $recipe = self::findForUser($id, $userId);

        if ($recipe === null) {
            return null;
        }

        $recipe['items'] = Database::fetchAll(
            'SELECT i.*,
                    f.name, f.brand,
                    f.kcal_100g, f.protein_100g, f.carbs_100g, f.fat_100g
             FROM recipe_items i
             INNER JOIN foods f ON f.id = i.food_id
             WHERE i.recipe_id = ?
             ORDER BY i.position ASC, i.id ASC',
            [$id]
        );

        // Macros de cada ingrediente, para mostrarlos en la tabla.
        foreach ($recipe['items'] as $index => $item) {
            $recipe['items'][$index]['macros'] = Food::macrosFor($item, (float) $item['grams']);
        }

        $recipe['per_serving'] = self::perServing($recipe);

        return $recipe;
    }

    /** Crea una receta vacía. */
    public static function createFor(int $userId, string $name, float $servings, ?string $instructions = null): int
    {
        return Database::insert('recipes', [
            'user_id'      => $userId,
            'name'         => mb_substr(trim($name), 0, 180),
            'servings'     => max(0.25, min(99, $servings)),
            'instructions' => $instructions,
        ]);
    }

    /**
     * Añade un ingrediente y recalcula los totales.
     *
     * @throws RuntimeException si la receta o el alimento no son del usuario
     */
    public static function addItem(int $recipeId, int $userId, int $foodId, float $grams): void
    {
        if (self::findForUser($recipeId, $userId) === null) {
            throw new RuntimeException('Esa receta no existe.');
        }

        if (Food::findAvailable($foodId, $userId) === null) {
            throw new RuntimeException('Ese alimento no está disponible.');
        }

        $position = (int) Database::value(
            'SELECT COALESCE(MAX(position), 0) + 1 FROM recipe_items WHERE recipe_id = ?',
            [$recipeId]
        );

        Database::insert('recipe_items', [
            'recipe_id' => $recipeId,
            'food_id'   => $foodId,
            'grams'     => max(0.1, min(20000, $grams)),
            'position'  => min(255, $position),
        ]);

        self::recalculate($recipeId);
    }

    /** Quita un ingrediente y recalcula. */
    public static function removeItem(int $itemId, int $userId): bool
    {
        $item = Database::fetch(
            'SELECT i.id, i.recipe_id
             FROM recipe_items i
             INNER JOIN recipes r ON r.id = i.recipe_id
             WHERE i.id = ? AND r.user_id = ?
             LIMIT 1',
            [$itemId, $userId]
        );

        if ($item === null) {
            return false;
        }

        Database::delete('recipe_items', ['id' => $itemId]);
        self::recalculate((int) $item['recipe_id']);

        return true;
    }

    /** Cambia los gramos de un ingrediente y recalcula. */
    public static function updateItemGrams(int $itemId, int $userId, float $grams): bool
    {
        $item = Database::fetch(
            'SELECT i.id, i.recipe_id
             FROM recipe_items i
             INNER JOIN recipes r ON r.id = i.recipe_id
             WHERE i.id = ? AND r.user_id = ?
             LIMIT 1',
            [$itemId, $userId]
        );

        if ($item === null) {
            return false;
        }

        Database::update('recipe_items', ['grams' => max(0.1, min(20000, $grams))], ['id' => $itemId]);
        self::recalculate((int) $item['recipe_id']);

        return true;
    }

    /**
     * Recalcula y guarda los totales de la receta a partir de sus ingredientes.
     */
    public static function recalculate(int $recipeId): void
    {
        // La suma la hace MySQL: es una sola consulta en vez de traer todas las filas.
        $totals = Database::fetch(
            'SELECT
                COALESCE(SUM(i.grams), 0)                          AS total_weight_g,
                COALESCE(SUM(f.kcal_100g    * i.grams / 100), 0)   AS total_kcal,
                COALESCE(SUM(f.protein_100g * i.grams / 100), 0)   AS total_protein_g,
                COALESCE(SUM(f.carbs_100g   * i.grams / 100), 0)   AS total_carbs_g,
                COALESCE(SUM(f.fat_100g     * i.grams / 100), 0)   AS total_fat_g
             FROM recipe_items i
             INNER JOIN foods f ON f.id = i.food_id
             WHERE i.recipe_id = ?',
            [$recipeId]
        );

        Database::update('recipes', [
            'total_weight_g'  => round((float) ($totals['total_weight_g'] ?? 0), 2),
            'total_kcal'      => round((float) ($totals['total_kcal'] ?? 0), 2),
            'total_protein_g' => round((float) ($totals['total_protein_g'] ?? 0), 2),
            'total_carbs_g'   => round((float) ($totals['total_carbs_g'] ?? 0), 2),
            'total_fat_g'     => round((float) ($totals['total_fat_g'] ?? 0), 2),
        ], ['id' => $recipeId]);
    }

    /**
     * Macros de UNA ración.
     *
     * @param array<string, mixed> $recipe
     * @return array{kcal:float, protein_g:float, carbs_g:float, fat_g:float, grams:float}
     */
    public static function perServing(array $recipe): array
    {
        $servings = max(0.25, (float) $recipe['servings']);

        return [
            'kcal'      => round(((float) $recipe['total_kcal']) / $servings, 2),
            'protein_g' => round(((float) $recipe['total_protein_g']) / $servings, 2),
            'carbs_g'   => round(((float) $recipe['total_carbs_g']) / $servings, 2),
            'fat_g'     => round(((float) $recipe['total_fat_g']) / $servings, 2),
            'grams'     => round(((float) $recipe['total_weight_g']) / $servings, 2),
        ];
    }

    /**
     * Micronutrientes de una parte de la receta (share = 1 es la receta
     * entera, 0.5 la mitad). No están cacheados en la tabla recipes: se
     * suman desde los ingredientes cada vez, que son pocos.
     *
     * Si NINGÚN ingrediente trae un dato, se devuelve NULL para ese
     * nutriente en lugar de 0, igual que hace Food::microsFor().
     *
     * @return array{fiber_g:float|null, sugar_g:float|null, salt_g:float|null, saturated_fat_g:float|null}
     */
    public static function microTotals(int $recipeId, float $share = 1.0): array
    {
        $row = Database::fetch(
            'SELECT
                SUM(f.fiber_100g     * i.grams / 100) AS fiber_g,
                SUM(f.sugar_100g     * i.grams / 100) AS sugar_g,
                SUM(f.salt_100g      * i.grams / 100) AS salt_g,
                SUM(f.saturated_100g * i.grams / 100) AS saturated_fat_g
             FROM recipe_items i
             INNER JOIN foods f ON f.id = i.food_id
             WHERE i.recipe_id = ?',
            [$recipeId]
        );

        $micros = [];

        foreach (['fiber_g', 'sugar_g', 'salt_g', 'saturated_fat_g'] as $field) {
            // SUM() ignora los NULL y devuelve NULL si no había ni uno solo.
            $value          = $row[$field] ?? null;
            $micros[$field] = $value === null ? null : round(((float) $value) * $share, 2);
        }

        return $micros;
    }

    // -----------------------------------------------------------------
    // Buscar recetas por los ingredientes que tienes
    // -----------------------------------------------------------------

    /**
     * Recetas del usuario ordenadas por cuántos de los ingredientes que
     * tiene en casa aparecen en ellas.
     *
     * La comparación se hace con normalize_text() (sin tildes, en
     * minúsculas) y por «contiene»: «arroz» casa con «Arroz basmati», y
     * «pechuga de pollo» casa con la búsqueda «pollo». Solo se devuelven
     * las recetas con al menos una coincidencia.
     *
     * @param array<int, string> $ingredients lo que el usuario ha escrito
     * @return array<int, array<string, mixed>> receta + matched (lista) + missing (lista)
     */
    public static function matchByIngredients(int $userId, array $ingredients, int $limit = 10): array
    {
        $needles = [];

        foreach ($ingredients as $ingredient) {
            $clean = normalize_text((string) $ingredient);

            if ($clean !== '' && !in_array($clean, $needles, true)) {
                $needles[] = $clean;
            }
        }

        if ($needles === []) {
            return [];
        }

        $rows = Database::fetchAll(
            'SELECT r.id, r.name, r.servings, r.total_kcal, r.total_weight_g,
                    f.name AS food_name
             FROM recipes r
             INNER JOIN recipe_items i ON i.recipe_id = r.id
             INNER JOIN foods f        ON f.id = i.food_id
             WHERE r.user_id = ?
             ORDER BY r.name ASC, i.position ASC',
            [$userId]
        );

        /** @var array<int, array<string, mixed>> $recipes */
        $recipes = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];

            if (!isset($recipes[$id])) {
                $recipes[$id] = [
                    'id'            => $id,
                    'name'          => (string) $row['name'],
                    'servings'      => (float) $row['servings'],
                    'total_kcal'    => (float) $row['total_kcal'],
                    'items'         => [],
                    'matched'       => [],
                    'missing'       => [],
                ];
            }

            $recipes[$id]['items'][] = (string) $row['food_name'];
        }

        $matches = [];

        foreach ($recipes as $recipe) {
            foreach ($recipe['items'] as $itemName) {
                $haystack = normalize_text($itemName);
                $hit      = false;

                foreach ($needles as $needle) {
                    if (str_contains($haystack, $needle) || str_contains($needle, $haystack)) {
                        $hit = true;

                        if (!in_array($needle, $recipe['matched'], true)) {
                            $recipe['matched'][] = $needle;
                        }
                    }
                }

                if (!$hit) {
                    $recipe['missing'][] = $itemName;
                }
            }

            if ($recipe['matched'] !== []) {
                $matches[] = $recipe;
            }
        }

        usort($matches, static function (array $a, array $b): int {
            // Primero las que aprovechan más cosas de las que tienes; a
            // igualdad, la que menos te falta por comprar.
            return count($b['matched']) <=> count($a['matched'])
                ?: count($a['missing']) <=> count($b['missing'])
                ?: strcmp($a['name'], $b['name']);
        });

        return array_slice($matches, 0, max(1, $limit));
    }

    /**
     * Guarda una receta propuesta por la IA como receta propia.
     *
     * Cada ingrediente se busca entre los alimentos del usuario y los
     * globales por nombre normalizado; el que no exista se crea como
     * alimento propio con los valores por 100 g que ha estimado la IA.
     * Después se recalculan los totales desde los ingredientes, así que
     * los macros guardados son los de la base, no los que dijo el modelo.
     *
     * @param array{name:string, servings:float, steps:array<int,string>, ingredients:array<int, array<string, mixed>>} $suggestion
     * @return int id de la receta creada
     */
    public static function createFromSuggestion(int $userId, array $suggestion): int
    {
        $steps = [];

        foreach ($suggestion['steps'] ?? [] as $index => $step) {
            $steps[] = ($index + 1) . '. ' . $step;
        }

        $instructions = trim(implode("\n", $steps));
        $recipeId     = 0;

        Database::transaction(static function () use ($userId, $suggestion, $instructions, &$recipeId): void {
            $recipeId = self::createFor(
                $userId,
                (string) $suggestion['name'],
                (float) ($suggestion['servings'] ?? 1),
                $instructions !== '' ? mb_substr($instructions, 0, 5000) : null
            );

            $position = 1;

            foreach ($suggestion['ingredients'] ?? [] as $ingredient) {
                $food = Food::findByName($userId, (string) $ingredient['name']);

                if ($food === null) {
                    $foodId = Food::createCustom($userId, [
                        'name'         => (string) $ingredient['name'],
                        'kcal_100g'    => $ingredient['kcal_100g'] ?? 0,
                        'protein_100g' => $ingredient['protein_100g'] ?? 0,
                        'carbs_100g'   => $ingredient['carbs_100g'] ?? 0,
                        'fat_100g'     => $ingredient['fat_100g'] ?? 0,
                    ]);
                } else {
                    $foodId = (int) $food['id'];
                }

                Database::insert('recipe_items', [
                    'recipe_id' => $recipeId,
                    'food_id'   => $foodId,
                    'grams'     => max(0.1, min(20000, (float) $ingredient['grams'])),
                    'position'  => min(255, $position),
                ]);

                $position++;
            }

            self::recalculate($recipeId);
        });

        return $recipeId;
    }

    /** Borra una receta (los ingredientes caen en cascada). */
    public static function deleteFor(int $id, int $userId): bool
    {
        return self::deleteForUser($id, $userId) > 0;
    }
}

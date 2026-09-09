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

    /** Borra una receta (los ingredientes caen en cascada). */
    public static function deleteFor(int $id, int $userId): bool
    {
        return self::deleteForUser($id, $userId) > 0;
    }
}

<?php
/**
 * Fuerzalia - Plantillas de comidas («mi desayuno de siempre»).
 *
 * Una plantilla es una lista de alimentos (con gramos) y recetas (con
 * raciones) que se vuelca al diario de una vez. NO guarda macros: al
 * aplicarla se recalculan con los datos actuales a través de
 * MealEntry::addFood() y MealEntry::addRecipe(), exactamente igual que
 * si se añadieran a mano. Si un alimento o una receta se borraron, su
 * fila queda con food_id y recipe_id a NULL: se salta y se avisa.
 */

declare(strict_types=1);

final class MealTemplate extends Model
{
    protected static string $table = 'meal_templates';

    /** Máximo de filas que se guardan en una plantilla. */
    private const MAX_ITEMS = 30;

    // -----------------------------------------------------------------
    // Consultas
    // -----------------------------------------------------------------

    /**
     * Plantillas del usuario con el número de filas, cuántas han perdido
     * su alimento y una estimación de calorías calculada con los datos
     * ACTUALES (por eso es «aprox»: la cifra real sale al aplicarla).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT t.*,
                    (SELECT COUNT(*) FROM meal_template_items i WHERE i.template_id = t.id) AS items_count,
                    (SELECT COUNT(*) FROM meal_template_items i
                      WHERE i.template_id = t.id AND i.food_id IS NULL AND i.recipe_id IS NULL) AS missing_count,
                    (SELECT COALESCE(SUM(
                        CASE
                            WHEN i.food_id IS NOT NULL   THEN f.kcal_100g * COALESCE(i.quantity_g, 0) / 100
                            WHEN i.recipe_id IS NOT NULL THEN r.total_kcal * COALESCE(i.servings, 0) / GREATEST(r.servings, 0.25)
                            ELSE 0
                        END), 0)
                       FROM meal_template_items i
                       LEFT JOIN foods f   ON f.id = i.food_id
                       LEFT JOIN recipes r ON r.id = i.recipe_id
                      WHERE i.template_id = t.id) AS kcal_estimate
             FROM meal_templates t
             WHERE t.user_id = ?
             ORDER BY t.name ASC, t.id ASC',
            [$userId]
        );
    }

    /**
     * Una plantilla con sus filas y, para cada una, los macros que daría
     * hoy (o el aviso de que el alimento ya no existe).
     *
     * @return array<string, mixed>|null
     */
    public static function withItems(int $id, int $userId): ?array
    {
        $template = self::findForUser($id, $userId);

        if ($template === null) {
            return null;
        }

        $template['items'] = self::itemsFor($id);
        $template['kcal_estimate'] = 0.0;

        foreach ($template['items'] as $index => $item) {
            $macros = null;

            if ($item['food_id'] !== null) {
                $macros = Food::macrosFor($item, (float) $item['quantity_g']);
            } elseif ($item['recipe_id'] !== null) {
                $share  = ((float) $item['servings']) / max(0.25, (float) $item['recipe_servings']);
                $macros = ['kcal' => round(((float) $item['recipe_kcal']) * $share, 2)];
            }

            $template['items'][$index]['missing'] = $macros === null;
            $template['items'][$index]['kcal']    = $macros === null ? null : $macros['kcal'];
            $template['kcal_estimate'] += $macros === null ? 0.0 : $macros['kcal'];
        }

        return $template;
    }

    /**
     * Filas de una plantilla con los datos actuales del alimento o la receta.
     * La propiedad se comprueba en withItems()/apply(): este método es interno.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function itemsFor(int $templateId): array
    {
        return Database::fetchAll(
            'SELECT i.*,
                    f.kcal_100g, f.protein_100g, f.carbs_100g, f.fat_100g,
                    r.total_kcal AS recipe_kcal, r.servings AS recipe_servings
             FROM meal_template_items i
             LEFT JOIN foods f   ON f.id = i.food_id
             LEFT JOIN recipes r ON r.id = i.recipe_id
             WHERE i.template_id = ?
             ORDER BY i.position ASC, i.id ASC',
            [$templateId]
        );
    }

    // -----------------------------------------------------------------
    // Crear y aplicar
    // -----------------------------------------------------------------

    /**
     * Crea una plantilla a partir de las entradas de una comida del diario.
     *
     * Solo se copian las entradas con alimento o receta: las estimadas por
     * foto, las rápidas y las de un plan no apuntan a nada de la base, así
     * que no se pueden recalcular y se cuentan como saltadas.
     *
     * @return array{id:int|null, saved:int, skipped:int}
     */
    public static function createFromDay(
        int $userId,
        string $date,
        string $mealType,
        string $name,
        string $defaultMealType
    ): array {
        $rows = Database::fetchAll(
            'SELECT * FROM meal_entries
             WHERE user_id = ? AND entry_date = ? AND meal_type = ?
             ORDER BY id ASC',
            [$userId, $date, $mealType]
        );

        $items   = [];
        $skipped = 0;

        foreach ($rows as $row) {
            if ($row['food_id'] !== null) {
                $items[] = [
                    'food_id'    => (int) $row['food_id'],
                    'recipe_id'  => null,
                    'label'      => (string) $row['label'],
                    'quantity_g' => max(0.1, (float) ($row['quantity_g'] ?? 100)),
                    'servings'   => null,
                    // comer-mejor: se recuerda la porción con la que se apuntó.
                    'portion_label' => $row['portion_label'] ?? null,
                    'portion_units' => $row['portion_units'] ?? null,
                ];
            } elseif ($row['recipe_id'] !== null) {
                $items[] = [
                    'food_id'    => null,
                    'recipe_id'  => (int) $row['recipe_id'],
                    'label'      => (string) $row['label'],
                    'quantity_g' => null,
                    'servings'   => max(0.1, (float) ($row['servings'] ?? 1)),
                ];
            } else {
                $skipped++;
            }

            if (count($items) >= self::MAX_ITEMS) {
                break;
            }
        }

        if ($items === []) {
            return ['id' => null, 'saved' => 0, 'skipped' => $skipped];
        }

        $id = Database::transaction(static function () use ($userId, $name, $defaultMealType, $items): int {
            $templateId = Database::insert('meal_templates', [
                'user_id'   => $userId,
                'name'      => mb_substr(trim($name), 0, 120),
                'meal_type' => isset(MealEntry::MEAL_TYPES[$defaultMealType]) ? $defaultMealType : 'breakfast',
            ]);

            foreach ($items as $position => $item) {
                Database::insert('meal_template_items', $item + [
                    'template_id' => $templateId,
                    'position'    => min(255, $position + 1),
                ]);
            }

            return $templateId;
        });

        return ['id' => (int) $id, 'saved' => count($items), 'skipped' => $skipped];
    }

    /**
     * Vuelca una plantilla al diario. Los macros se calculan con los datos
     * de HOY del alimento o la receta; las filas cuyo alimento ya no está
     * disponible se saltan.
     *
     * @return array{added:int, skipped:int}|null null si la plantilla no es del usuario
     */
    public static function apply(int $id, int $userId, string $date, string $mealType): ?array
    {
        if (self::findForUser($id, $userId) === null) {
            return null;
        }

        $items = self::itemsFor($id);
        $meal  = isset(MealEntry::MEAL_TYPES[$mealType]) ? $mealType : 'snack';

        return Database::transaction(static function () use ($items, $userId, $date, $meal): array {
            $added   = 0;
            $skipped = 0;

            foreach ($items as $item) {
                if ($item['food_id'] !== null) {
                    // Se vuelve a comprobar que el alimento es global o propio:
                    // la fila sobrevive aunque otro usuario lo hubiera creado.
                    $food = Food::findAvailable((int) $item['food_id'], $userId);

                    if ($food !== null) {
                        $entryId = MealEntry::addFood($userId, $date, $meal, $food, (float) $item['quantity_g']);

                        // comer-mejor: la plantilla recuerda la porción usada.
                        if (!empty($item['portion_label'])) {
                            MealEntry::setPortion(
                                $entryId,
                                (string) $item['portion_label'],
                                $item['portion_units'] === null ? null : (float) $item['portion_units']
                            );
                        }

                        $added++;
                        continue;
                    }
                } elseif ($item['recipe_id'] !== null) {
                    $recipe = Recipe::findForUser((int) $item['recipe_id'], $userId);

                    if ($recipe !== null) {
                        MealEntry::addRecipe($userId, $date, $meal, $recipe, (float) $item['servings']);
                        $added++;
                        continue;
                    }
                }

                $skipped++;
            }

            return ['added' => $added, 'skipped' => $skipped];
        });
    }

    // -----------------------------------------------------------------
    // Editar
    // -----------------------------------------------------------------

    /** Cambia el nombre y la comida por defecto. */
    public static function rename(int $id, int $userId, string $name, string $mealType): bool
    {
        return self::updateForUser($id, $userId, [
            'name'      => mb_substr(trim($name), 0, 120),
            'meal_type' => isset(MealEntry::MEAL_TYPES[$mealType]) ? $mealType : 'breakfast',
        ]) > 0;
    }

    /** Quita una fila de una plantilla, comprobando la propiedad por el JOIN. */
    public static function removeItem(int $itemId, int $userId): bool
    {
        $item = Database::fetch(
            'SELECT i.id
             FROM meal_template_items i
             INNER JOIN meal_templates t ON t.id = i.template_id
             WHERE i.id = ? AND t.user_id = ?
             LIMIT 1',
            [$itemId, $userId]
        );

        if ($item === null) {
            return false;
        }

        return Database::delete('meal_template_items', ['id' => $itemId]) > 0;
    }

    /** Borra una plantilla (las filas caen en cascada). */
    public static function deleteFor(int $id, int $userId): bool
    {
        return self::deleteForUser($id, $userId) > 0;
    }

    // -----------------------------------------------------------------
    // Utilidades
    // -----------------------------------------------------------------

    /**
     * Comida que toca según la hora: desayuno hasta las 11, comida hasta
     * las 16, snack hasta las 20 y cena el resto. Sirve para el registro
     * rápido del inicio y para preseleccionar formularios.
     */
    public static function mealTypeForNow(?int $hour = null): string
    {
        $hour ??= (int) date('G');

        return match (true) {
            $hour < 11 => 'breakfast',
            $hour < 16 => 'lunch',
            $hour < 20 => 'snack',
            default    => 'dinner',
        };
    }
}

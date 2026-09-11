<?php
/**
 * Fuerzalia - Planificador semanal de menús.
 *
 * Aquí vive todo lo que hace el planificador aparte de guardar casillas:
 * copiar la semana anterior, armar la lista de la compra de la semana y
 * volcar las casillas del día al diario como «planificado».
 *
 * Una entrada planificada (meal_entries.status = 'planned') se ve en el
 * diario pero NO cuenta: las calorías solo suman cuando el usuario pulsa
 * «Lo he comido» o ajusta la cantidad. Así el plan nunca miente sobre lo
 * que has comido de verdad.
 */

declare(strict_types=1);

final class MealPlanService
{
    /**
     * Copia las casillas de la semana anterior a la que empieza ese lunes.
     * No borra lo que ya hubiera: se añade encima.
     *
     * @return array{copied:int, skipped:int}
     */
    public static function copyPreviousWeek(int $userId, string $monday): array
    {
        $previous = date('Y-m-d', strtotime($monday . ' -7 days'));
        $slots    = Database::fetchAll(
            'SELECT * FROM meal_plan_slots
             WHERE user_id = ? AND plan_date BETWEEN ? AND ?
             ORDER BY plan_date ASC, position ASC, id ASC',
            [$userId, $previous, date('Y-m-d', strtotime($previous . ' +6 days'))]
        );

        if ($slots === []) {
            return ['copied' => 0, 'skipped' => 0];
        }

        return Database::transaction(static function () use ($slots, $userId): array {
            $copied  = 0;
            $skipped = 0;

            foreach ($slots as $slot) {
                $target = date('Y-m-d', strtotime((string) $slot['plan_date'] . ' +7 days'));

                $id = MealPlanSlot::place($userId, $target, (string) $slot['meal_type'], [
                    'recipe_id'   => $slot['recipe_id'] === null ? null : (int) $slot['recipe_id'],
                    'template_id' => $slot['template_id'] === null ? null : (int) $slot['template_id'],
                    'food_id'     => $slot['food_id'] === null ? null : (int) $slot['food_id'],
                    'servings'    => $slot['servings'] === null ? null : (float) $slot['servings'],
                    'quantity_g'  => $slot['quantity_g'] === null ? null : (float) $slot['quantity_g'],
                ]);

                $id > 0 ? $copied++ : $skipped++;
            }

            return ['copied' => $copied, 'skipped' => $skipped];
        });
    }

    // =================================================================
    // Volcar el plan del día al diario
    // =================================================================

    /**
     * Vuelca al diario las casillas de un día como entradas
     * «planificadas». Una casilla solo se vuelca una vez (sent_on), así
     * que llamar a esto varias veces al día no duplica nada.
     *
     * @return int entradas creadas
     */
    public static function preloadDay(int $userId, string $date): int
    {
        $slots = Database::fetchAll(
            'SELECT * FROM meal_plan_slots
             WHERE user_id = ? AND plan_date = ? AND sent_on IS NULL
             ORDER BY FIELD(meal_type, \'breakfast\',\'lunch\',\'dinner\',\'snack\'), position ASC, id ASC',
            [$userId, $date]
        );

        if ($slots === []) {
            return 0;
        }

        // Sin transacción que envuelva todo el día a propósito: aplicar
        // una plantilla ya abre la suya, y PDO no admite transacciones
        // anidadas. Cada casilla se marca como volcada justo después de
        // volcarla, así que un fallo a mitad no repite lo ya hecho.
        $added = 0;

        foreach ($slots as $slot) {
            $added += self::pourSlot($userId, $date, $slot);
            MealPlanSlot::markSent((int) $slot['id'], $userId, $date);
        }

        return $added;
    }

    /**
     * Vuelca todas las casillas pendientes de hoy de un usuario. Es lo
     * que llama el cron de avisos cada mañana y también el primer acceso
     * del día, porque en hosting compartido el cron puede no existir.
     */
    public static function preloadToday(int $userId): int
    {
        return self::preloadDay($userId, today());
    }

    /**
     * Vuelca una casilla concreta. La plantilla se expande en sus filas;
     * la receta y el alimento van como una entrada.
     *
     * @param array<string, mixed> $slot
     * @return int entradas creadas
     */
    private static function pourSlot(int $userId, string $date, array $slot): int
    {
        $meal  = (string) $slot['meal_type'];
        $added = 0;

        if ($slot['recipe_id'] !== null) {
            $recipe = Recipe::findForUser((int) $slot['recipe_id'], $userId);

            if ($recipe === null) {
                return 0;
            }

            $id = MealEntry::addRecipe($userId, $date, $meal, $recipe, (float) ($slot['servings'] ?? 1.0));
            self::markPlanned($id);

            return 1;
        }

        if ($slot['food_id'] !== null) {
            $food = Food::findAvailable((int) $slot['food_id'], $userId);

            if ($food === null) {
                return 0;
            }

            $id = MealEntry::addFood($userId, $date, $meal, $food, (float) ($slot['quantity_g'] ?? 100.0));
            self::markPlanned($id);

            return 1;
        }

        if ($slot['template_id'] === null) {
            return 0;
        }

        // Plantilla: se aplica igual que desde el diario y las entradas
        // recién creadas se marcan como planificadas.
        $before = self::lastEntryId($userId);
        $result = MealTemplate::apply((int) $slot['template_id'], $userId, $date, $meal);

        if ($result === null) {
            return 0;
        }

        Database::query(
            'UPDATE meal_entries SET status = \'planned\'
             WHERE user_id = ? AND entry_date = ? AND id > ?',
            [$userId, $date, $before]
        );

        return (int) $result['added'];
    }

    /** Marca una entrada recién creada como planificada. */
    private static function markPlanned(int $entryId): void
    {
        Database::update('meal_entries', ['status' => 'planned'], ['id' => $entryId]);
    }

    /** Último id del diario de ese usuario (0 si no tiene ninguno). */
    private static function lastEntryId(int $userId): int
    {
        return (int) Database::value(
            'SELECT COALESCE(MAX(id), 0) FROM meal_entries WHERE user_id = ?',
            [$userId]
        );
    }

    /**
     * Vuelca el plan de hoy de TODAS las personas que tengan casillas
     * pendientes. Es lo que llama el cron de avisos de madrugada; si no
     * hay cron (hosting compartido sin SSH), el primer acceso del día de
     * cada usuario hace lo mismo por su cuenta.
     *
     * @return array{users:int, entries:int}
     */
    public static function preloadAllToday(?int $onlyUserId = null): array
    {
        $date = today();

        $sql    = 'SELECT DISTINCT user_id FROM meal_plan_slots WHERE plan_date = ? AND sent_on IS NULL';
        $params = [$date];

        if ($onlyUserId !== null) {
            $sql     .= ' AND user_id = ?';
            $params[] = $onlyUserId;
        }

        $rows    = Database::fetchAll($sql, $params);
        $entries = 0;

        foreach ($rows as $row) {
            $entries += self::preloadDay((int) $row['user_id'], $date);
        }

        return ['users' => count($rows), 'entries' => $entries];
    }

    // =================================================================
    // Lista de la compra de la semana
    // =================================================================

    /**
     * Lista de la compra de una semana del planificador.
     *
     * Reutiliza ShoppingListService tal cual: se arma un «plan» con la
     * misma forma que el de la IA (días con comidas y sus ingredientes
     * en gramos) y el servicio se encarga de sumar por alimento y
     * agrupar por categorías de supermercado.
     *
     * Las casillas que ya se pasaron al diario se pueden dejar fuera
     * ($skipDone): eso ya está comprado y comido.
     *
     * @return array{list:array<string, mixed>, slots:int, skipped:int}
     */
    public static function shoppingList(int $userId, string $monday, bool $skipDone = true): array
    {
        $dates = MealPlanSlot::weekDates($monday);
        $grid  = MealPlanSlot::grid($userId, $monday);

        $days    = [];
        $counted = 0;
        $skipped = 0;

        foreach ($dates as $index => $date) {
            $meals = [];

            foreach ($grid[$date] as $slots) {
                foreach ($slots as $slot) {
                    if ($skipDone && $slot['sent_on'] !== null) {
                        $skipped++;
                        continue;
                    }

                    $items = self::slotIngredients($userId, $slot);

                    if ($items === []) {
                        continue;
                    }

                    $counted++;
                    $meals[] = ['items' => $items];
                }
            }

            $days[] = [
                'day_number' => $index + 1,
                'day_name'   => MealPlanSlot::WEEKDAYS[$index] . ' ' . format_date($date, 'd/m'),
                'meals'      => $meals,
            ];
        }

        return [
            'list'    => ShoppingListService::build(['days' => $days]),
            'slots'   => $counted,
            'skipped' => $skipped,
        ];
    }

    /**
     * Ingredientes de una casilla, en la forma {name, grams} que espera
     * ShoppingListService.
     *
     * @param array<string, mixed> $slot
     * @return array<int, array{name:string, grams:float}>
     */
    private static function slotIngredients(int $userId, array $slot): array
    {
        if ($slot['food_id'] !== null) {
            $food = Food::findAvailable((int) $slot['food_id'], $userId);

            return $food === null ? [] : [[
                'name'  => (string) $food['name'],
                'grams' => (float) ($slot['quantity_g'] ?? 0),
            ]];
        }

        if ($slot['recipe_id'] !== null) {
            return self::recipeIngredients(
                (int) $slot['recipe_id'],
                $userId,
                (float) ($slot['servings'] ?? 1.0)
            );
        }

        if ($slot['template_id'] === null) {
            return [];
        }

        $template = MealTemplate::withItems((int) $slot['template_id'], $userId);

        if ($template === null) {
            return [];
        }

        $items = [];

        foreach ($template['items'] as $item) {
            if ($item['food_id'] !== null) {
                $items[] = [
                    'name'  => (string) ($item['name'] ?? $item['label']),
                    'grams' => (float) ($item['quantity_g'] ?? 0),
                ];
                continue;
            }

            if ($item['recipe_id'] !== null) {
                foreach (self::recipeIngredients((int) $item['recipe_id'], $userId, (float) ($item['servings'] ?? 1)) as $sub) {
                    $items[] = $sub;
                }
            }
        }

        return $items;
    }

    /**
     * Ingredientes de N raciones de una receta, en gramos.
     *
     * @return array<int, array{name:string, grams:float}>
     */
    private static function recipeIngredients(int $recipeId, int $userId, float $servings): array
    {
        $recipe = Recipe::withItems($recipeId, $userId);

        if ($recipe === null) {
            return [];
        }

        $total = max(0.25, (float) $recipe['servings']);
        $share = max(0.01, $servings) / $total;
        $items = [];

        foreach ($recipe['items'] as $item) {
            $items[] = [
                'name'  => (string) $item['name'],
                'grams' => round(((float) $item['grams']) * $share, 2),
            ];
        }

        return $items;
    }

    // =================================================================
    // Enviar un plan de dieta de la IA al planificador
    // =================================================================

    /**
     * Vuelca los alimentos de un plan de dieta generado por la IA en las
     * casillas de una semana. El plan no trae recetas ni alimentos de la
     * base, así que se busca cada ingrediente por nombre: los que existen
     * se colocan y los que no, se cuentan aparte para avisar.
     *
     * @param array<string, mixed> $plan salida de DietPlan::withMeals()
     * @return array{placed:int, missing:int}
     */
    public static function fromDietPlan(int $userId, array $plan, string $monday): array
    {
        $dates   = MealPlanSlot::weekDates($monday);
        $placed  = 0;
        $missing = 0;

        foreach ($plan['days'] ?? [] as $day) {
            // day_number va de 1 (lunes) a 7 (domingo).
            $number = max(1, min(7, (int) ($day['day_number'] ?? 1)));
            $date   = $dates[$number - 1];

            foreach ($day['meals'] ?? [] as $meal) {
                $mealType = (string) ($meal['meal_type'] ?? 'lunch');
                $raw      = $meal['items'] ?? null;

                if (!is_array($raw) && !empty($meal['items_json'])) {
                    $raw = json_decode((string) $meal['items_json'], true);
                }

                foreach (is_array($raw) ? $raw : [] as $item) {
                    $name  = is_array($item) ? trim((string) ($item['name'] ?? $item['food'] ?? '')) : trim((string) $item);
                    $grams = is_array($item) ? (float) ($item['grams'] ?? $item['quantity_g'] ?? 0) : 0.0;

                    if ($name === '') {
                        continue;
                    }

                    $matches = Food::search($userId, $name, 1);

                    if ($matches === []) {
                        $missing++;
                        continue;
                    }

                    $id = MealPlanSlot::place($userId, $date, $mealType, [
                        'food_id'    => (int) $matches[0]['id'],
                        'quantity_g' => $grams > 0 ? $grams : null,
                    ]);

                    $id > 0 ? $placed++ : $missing++;
                }
            }
        }

        return ['placed' => $placed, 'missing' => $missing];
    }
}

<?php
/**
 * Fuerzalia - Casillas del planificador semanal de menús.
 *
 * Una casilla es «el martes, de cena, lentejas». Todavía no es comida:
 * hasta que no se vuelca al diario y se confirma allí no suma ni una
 * caloría. Cada casilla apunta a UNA sola cosa: una receta, una
 * plantilla de comida o un alimento suelto.
 */

declare(strict_types=1);

final class MealPlanSlot extends Model
{
    protected static string $table = 'meal_plan_slots';

    /** Como mucho estas casillas por día y comida. */
    public const MAX_PER_CELL = 8;

    /** Días de la semana, de lunes a domingo. */
    public const WEEKDAYS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    // -----------------------------------------------------------------
    // Fechas de la semana
    // -----------------------------------------------------------------

    /** Lunes de la semana en la que cae esa fecha. */
    public static function mondayOf(string $date): string
    {
        $time = strtotime($date);

        if ($time === false) {
            $time = time();
        }

        // date('N') da 1 para el lunes y 7 para el domingo.
        $weekday = (int) date('N', $time);

        return date('Y-m-d', strtotime('-' . ($weekday - 1) . ' days', $time));
    }

    /**
     * Las siete fechas de la semana que empieza ese lunes.
     *
     * @return array<int, string>
     */
    public static function weekDates(string $monday): array
    {
        $dates = [];

        for ($i = 0; $i < 7; $i++) {
            $dates[] = date('Y-m-d', strtotime($monday . ' +' . $i . ' days'));
        }

        return $dates;
    }

    // -----------------------------------------------------------------
    // Consultas
    // -----------------------------------------------------------------

    /**
     * Todas las casillas de una semana, ya organizadas en la rejilla
     * fecha × comida que pinta la vista.
     *
     * @return array<string, array<string, array<int, array<string, mixed>>>>
     */
    public static function grid(int $userId, string $monday): array
    {
        $dates = self::weekDates($monday);
        $grid  = [];

        foreach ($dates as $date) {
            foreach (array_keys(MealEntry::MEAL_TYPES) as $mealType) {
                $grid[$date][$mealType] = [];
            }
        }

        $rows = Database::fetchAll(
            'SELECT * FROM meal_plan_slots
             WHERE user_id = ? AND plan_date BETWEEN ? AND ?
             ORDER BY plan_date ASC, position ASC, id ASC',
            [$userId, $dates[0], $dates[6]]
        );

        foreach ($rows as $row) {
            $date = (string) $row['plan_date'];
            $meal = (string) $row['meal_type'];

            if (!isset($grid[$date][$meal])) {
                continue;
            }

            $grid[$date][$meal][] = $row;
        }

        return $grid;
    }

    /**
     * Casillas de un día concreto.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forDay(int $userId, string $date): array
    {
        return Database::fetchAll(
            'SELECT * FROM meal_plan_slots
             WHERE user_id = ? AND plan_date = ?
             ORDER BY FIELD(meal_type, \'breakfast\',\'lunch\',\'dinner\',\'snack\'), position ASC, id ASC',
            [$userId, $date]
        );
    }

    /** Cuántas casillas tiene la semana (para saber si está vacía). */
    public static function countWeek(int $userId, string $monday): int
    {
        $dates = self::weekDates($monday);

        return (int) Database::value(
            'SELECT COUNT(*) FROM meal_plan_slots WHERE user_id = ? AND plan_date BETWEEN ? AND ?',
            [$userId, $dates[0], $dates[6]]
        );
    }

    // -----------------------------------------------------------------
    // Altas, movimientos y bajas
    // -----------------------------------------------------------------

    /**
     * Coloca una receta, una plantilla o un alimento en una casilla.
     *
     * @param array{recipe_id?:int|null, template_id?:int|null, food_id?:int|null,
     *              servings?:float|null, quantity_g?:float|null} $what
     * @return int id de la casilla, o 0 si lo que se quería colocar no existe
     */
    public static function place(int $userId, string $date, string $mealType, array $what): int
    {
        $mealType = isset(MealEntry::MEAL_TYPES[$mealType]) ? $mealType : 'lunch';

        $recipeId   = (int) ($what['recipe_id'] ?? 0);
        $templateId = (int) ($what['template_id'] ?? 0);
        $foodId     = (int) ($what['food_id'] ?? 0);

        $row = [
            'user_id'     => $userId,
            'plan_date'   => $date,
            'meal_type'   => $mealType,
            'recipe_id'   => null,
            'template_id' => null,
            'food_id'     => null,
            'servings'    => null,
            'quantity_g'  => null,
        ];

        if ($recipeId > 0) {
            $recipe = Recipe::findForUser($recipeId, $userId);

            if ($recipe === null) {
                return 0;
            }

            $row['recipe_id'] = $recipeId;
            $row['label']     = mb_substr((string) $recipe['name'], 0, 180);
            $row['servings']  = round(max(0.1, min(50.0, (float) ($what['servings'] ?? 1.0))), 2);
        } elseif ($templateId > 0) {
            $template = MealTemplate::findForUser($templateId, $userId);

            if ($template === null) {
                return 0;
            }

            $row['template_id'] = $templateId;
            $row['label']       = mb_substr((string) $template['name'], 0, 180);
        } elseif ($foodId > 0) {
            $food = Food::findAvailable($foodId, $userId);

            if ($food === null) {
                return 0;
            }

            $grams = (float) ($what['quantity_g'] ?? 0);
            $grams = $grams > 0 ? $grams : (float) ($food['serving_g'] ?: 100);

            $row['food_id']    = $foodId;
            $row['label']      = mb_substr(Food::fullName($food), 0, 180);
            $row['quantity_g'] = round(max(0.1, min(20000.0, $grams)), 2);
        } else {
            return 0;
        }

        $used = (int) Database::value(
            'SELECT COUNT(*) FROM meal_plan_slots WHERE user_id = ? AND plan_date = ? AND meal_type = ?',
            [$userId, $date, $mealType]
        );

        if ($used >= self::MAX_PER_CELL) {
            return 0;
        }

        $row['position'] = min(255, $used + 1);

        return Database::insert('meal_plan_slots', $row);
    }

    /**
     * Mueve una casilla a otro día u otra comida (es lo que hace
     * arrastrar y soltar). Devuelve false si la casilla no es del
     * usuario o si el destino ya está lleno.
     */
    public static function move(int $id, int $userId, string $date, string $mealType): bool
    {
        $slot = self::findForUser($id, $userId);

        if ($slot === null) {
            return false;
        }

        $mealType = isset(MealEntry::MEAL_TYPES[$mealType]) ? $mealType : (string) $slot['meal_type'];

        if ((string) $slot['plan_date'] === $date && (string) $slot['meal_type'] === $mealType) {
            return true;
        }

        $used = (int) Database::value(
            'SELECT COUNT(*) FROM meal_plan_slots WHERE user_id = ? AND plan_date = ? AND meal_type = ?',
            [$userId, $date, $mealType]
        );

        if ($used >= self::MAX_PER_CELL) {
            return false;
        }

        return self::updateForUser($id, $userId, [
            'plan_date' => $date,
            'meal_type' => $mealType,
            'position'  => min(255, $used + 1),
            // Cambiar de día invalida el «ya lo mandé al diario».
            'sent_on'   => null,
        ]) > 0;
    }

    /** Quita una casilla. */
    public static function remove(int $id, int $userId): bool
    {
        return self::deleteForUser($id, $userId) > 0;
    }

    /** Vacía una semana entera. */
    public static function clearWeek(int $userId, string $monday): int
    {
        $dates = self::weekDates($monday);

        return Database::query(
            'DELETE FROM meal_plan_slots WHERE user_id = ? AND plan_date BETWEEN ? AND ?',
            [$userId, $dates[0], $dates[6]]
        )->rowCount();
    }

    /** Marca una casilla como ya volcada al diario en esa fecha. */
    public static function markSent(int $id, int $userId, string $date): void
    {
        self::updateForUser($id, $userId, ['sent_on' => $date]);
    }
}

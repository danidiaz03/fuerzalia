<?php
/**
 * Fuerzalia - Planes de dieta generados por la IA.
 *
 * El JSON original se guarda en diet_plans.raw_json por si hiciera falta
 * revisarlo, pero lo que se muestra y se aplica al diario sale siempre
 * de diet_plan_meals, que está validado campo a campo.
 */

declare(strict_types=1);

final class DietPlan extends Model
{
    protected static string $table = 'diet_plans';

    /** Nombres de los días, para mostrarlos por defecto. */
    public const DAY_NAMES = [
        1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves',
        5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
    ];

    /**
     * Guarda un plan validado por AIService.
     *
     * @param array<string, mixed> $plan    estructura devuelta por parseDietPlanJson()
     * @param array<string, mixed> $profile perfil del usuario, para copiar los objetivos
     * @return int ID del plan creado
     */
    public static function createFromAi(
        int $userId,
        array $plan,
        array $profile,
        ?int $conversationId = null,
        ?string $rawJson = null
    ): int {
        return Database::transaction(static function () use ($userId, $plan, $profile, $conversationId, $rawJson): int {
            $planId = Database::insert('diet_plans', [
                'user_id'            => $userId,
                'ai_conversation_id' => $conversationId,
                'name'               => mb_substr((string) $plan['plan_name'], 0, 180),
                'start_date'         => today(),
                'end_date'           => date('Y-m-d', strtotime('+' . (count($plan['days']) - 1) . ' days')),
                'target_kcal'        => (int) ($profile['target_kcal'] ?? 0) ?: null,
                'target_protein_g'   => (int) ($profile['target_protein_g'] ?? 0) ?: null,
                'target_carbs_g'     => (int) ($profile['target_carbs_g'] ?? 0) ?: null,
                'target_fat_g'       => (int) ($profile['target_fat_g'] ?? 0) ?: null,
                'status'             => 'draft',
                'raw_json'           => $rawJson,
            ]);

            foreach ($plan['days'] as $day) {
                foreach ($day['meals'] as $meal) {
                    Database::insert('diet_plan_meals', [
                        'diet_plan_id' => $planId,
                        'day_number'   => (int) $day['day_number'],
                        'meal_type'    => $meal['meal_type'],
                        'position'     => (int) $meal['position'],
                        'title'        => $meal['title'],
                        'description'  => $meal['description'] !== '' ? $meal['description'] : null,
                        'items_json'   => $meal['items'] === []
                            ? null
                            : json_encode($meal['items'], JSON_UNESCAPED_UNICODE),
                        'kcal'         => $meal['kcal'],
                        'protein_g'    => $meal['protein_g'],
                        'carbs_g'      => $meal['carbs_g'],
                        'fat_g'        => $meal['fat_g'],
                    ]);
                }
            }

            return $planId;
        });
    }

    /**
     * Planes del usuario con un resumen.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT p.*,
                    (SELECT COUNT(DISTINCT m.day_number) FROM diet_plan_meals m WHERE m.diet_plan_id = p.id) AS days_count,
                    (SELECT COUNT(*) FROM diet_plan_meals m WHERE m.diet_plan_id = p.id) AS meals_count
             FROM diet_plans p
             WHERE p.user_id = ?
             ORDER BY p.created_at DESC',
            [$userId]
        );
    }

    /**
     * Plan completo, con las comidas agrupadas por día y los totales
     * de cada día ya calculados.
     *
     * @return array<string, mixed>|null
     */
    public static function withMeals(int $id, int $userId): ?array
    {
        $plan = self::findForUser($id, $userId);

        if ($plan === null) {
            return null;
        }

        $meals = Database::fetchAll(
            'SELECT * FROM diet_plan_meals
             WHERE diet_plan_id = ?
             ORDER BY day_number ASC,
                      FIELD(meal_type, \'breakfast\',\'lunch\',\'snack\',\'dinner\'),
                      position ASC',
            [$id]
        );

        $days = [];

        foreach ($meals as $meal) {
            $number = (int) $meal['day_number'];

            if (!isset($days[$number])) {
                $days[$number] = [
                    'day_number' => $number,
                    'day_name'   => self::DAY_NAMES[$number] ?? ('Día ' . $number),
                    'meals'      => [],
                    'totals'     => ['kcal' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0],
                ];
            }

            // items_json se decodifica aquí para que la vista no tenga que hacerlo.
            $meal['items'] = [];
            if (!empty($meal['items_json'])) {
                $decoded = json_decode((string) $meal['items_json'], true);
                $meal['items'] = is_array($decoded) ? $decoded : [];
            }

            $days[$number]['meals'][] = $meal;

            foreach (['kcal', 'protein_g', 'carbs_g', 'fat_g'] as $field) {
                $days[$number]['totals'][$field] += (float) $meal[$field];
            }
        }

        foreach ($days as $number => $day) {
            foreach ($day['totals'] as $field => $value) {
                $days[$number]['totals'][$field] = round($value, 1);
            }
        }

        ksort($days);

        $plan['days'] = array_values($days);

        return $plan;
    }

    /**
     * Comidas de un día concreto del plan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function mealsForDay(int $planId, int $userId, int $dayNumber): array
    {
        return Database::fetchAll(
            'SELECT m.*
             FROM diet_plan_meals m
             INNER JOIN diet_plans p ON p.id = m.diet_plan_id
             WHERE m.diet_plan_id = ? AND p.user_id = ? AND m.day_number = ?
             ORDER BY FIELD(m.meal_type, \'breakfast\',\'lunch\',\'snack\',\'dinner\'), m.position ASC',
            [$planId, $userId, $dayNumber]
        );
    }

    /**
     * Copia un día del plan al diario de comidas.
     *
     * Las comidas del plan no son alimentos de la base: se registran como
     * entradas con los macros que estimó la IA y source = 'diet_plan',
     * para que se distingan de lo que el usuario ha pesado de verdad.
     *
     * @return int número de comidas añadidas
     */
    public static function applyDayToDiary(int $planId, int $userId, int $dayNumber, string $date): int
    {
        $meals = self::mealsForDay($planId, $userId, $dayNumber);

        if ($meals === []) {
            return 0;
        }

        Database::transaction(static function () use ($meals, $userId, $date): void {
            foreach ($meals as $meal) {
                Database::insert('meal_entries', [
                    'user_id'    => $userId,
                    'entry_date' => $date,
                    'meal_type'  => $meal['meal_type'],
                    'food_id'    => null,
                    'recipe_id'  => null,
                    'label'      => mb_substr((string) $meal['title'], 0, 180),
                    'quantity_g' => self::totalGrams($meal),
                    'servings'   => 1,
                    'kcal'       => $meal['kcal'],
                    'protein_g'  => $meal['protein_g'],
                    'carbs_g'    => $meal['carbs_g'],
                    'fat_g'      => $meal['fat_g'],
                    'source'     => 'diet_plan',
                ]);
            }
        });

        return count($meals);
    }

    /**
     * Gramos totales de una comida del plan, sumando sus ingredientes.
     *
     * @param array<string, mixed> $meal
     */
    private static function totalGrams(array $meal): ?float
    {
        if (empty($meal['items_json'])) {
            return null;
        }

        $items = json_decode((string) $meal['items_json'], true);

        if (!is_array($items)) {
            return null;
        }

        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) ($item['grams'] ?? 0);
        }

        return $total > 0 ? round(min(20000, $total), 2) : null;
    }

    /** Marca un plan como activo y archiva los demás. */
    public static function activate(int $id, int $userId): bool
    {
        if (self::findForUser($id, $userId) === null) {
            return false;
        }

        Database::transaction(static function () use ($id, $userId): void {
            Database::query(
                "UPDATE diet_plans SET status = 'archived' WHERE user_id = ? AND status = 'active'",
                [$userId]
            );
            Database::update('diet_plans', ['status' => 'active'], ['id' => $id, 'user_id' => $userId]);
        });

        return true;
    }

    /** Plan activo del usuario, si tiene uno. */
    public static function activeFor(int $userId): ?array
    {
        return Database::fetch(
            "SELECT * FROM diet_plans WHERE user_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1",
            [$userId]
        );
    }
}

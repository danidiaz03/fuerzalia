<?php
/**
 * Fuerzalia - Porciones reales de un alimento.
 *
 * Nadie pesa un huevo ni una rebanada de pan. Aquí se guarda a cuántos
 * gramos equivale cada porción («1 huevo M» = 60 g) para que el usuario
 * registre en porciones y por dentro se siga trabajando SIEMPRE en
 * gramos, que es como están los valores nutricionales.
 */

declare(strict_types=1);

final class FoodPortion extends Model
{
    protected static string $table = 'food_portions';

    /** Como mucho estas porciones por alimento: una lista larga no ayuda. */
    public const MAX_PER_FOOD = 12;

    /** Multiplicadores rápidos del selector de cantidad. */
    public const MULTIPLIERS = [0.5, 1.0, 2.0];

    // -----------------------------------------------------------------
    // Conversión (lógica pura, sin base de datos)
    // -----------------------------------------------------------------

    /**
     * Gramos que suponen N porciones de X gramos cada una.
     *
     * Se acota al mismo rango que admite el diario (0,1 g a 20 000 g) y
     * se redondea a dos decimales, que es la precisión de la columna.
     */
    public static function toGrams(float $portionGrams, float $multiplier): float
    {
        $portionGrams = max(0.1, min(2000.0, $portionGrams));
        $multiplier   = max(0.01, min(100.0, $multiplier));

        return round(max(0.1, min(20000.0, $portionGrams * $multiplier)), 2);
    }

    /**
     * El camino de vuelta: cuántas porciones son esos gramos.
     * Sirve para enseñar «≈ 2 rebanadas» junto a los gramos guardados.
     */
    public static function toUnits(float $portionGrams, float $grams): float
    {
        if ($portionGrams <= 0) {
            return 0.0;
        }

        return round($grams / $portionGrams, 2);
    }

    /**
     * Texto de una cantidad en porciones: «1 huevo M», «2 × 1 rebanada».
     * Con una sola porción no se escribe el «1 ×», que sobra.
     */
    public static function describe(string $label, float $units): string
    {
        if (abs($units - 1.0) < 0.001) {
            return $label;
        }

        // Decimales justos: «2», «0,5» o «1,25», nunca «0,50».
        $decimals = match (true) {
            $units == floor($units)             => 0,
            ($units * 10) == floor($units * 10) => 1,
            default                             => 2,
        };

        return format_number($units, $decimals) . ' × ' . $label;
    }

    // -----------------------------------------------------------------
    // Consultas
    // -----------------------------------------------------------------

    /**
     * Porciones de un alimento, la marcada por defecto primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forFood(int $foodId): array
    {
        return Database::fetchAll(
            'SELECT * FROM food_portions WHERE food_id = ?
             ORDER BY is_default DESC, grams ASC, id ASC
             LIMIT ' . self::MAX_PER_FOOD,
            [$foodId]
        );
    }

    /**
     * Una porción concreta, comprobando que es de ese alimento y que el
     * alimento está disponible para el usuario.
     *
     * @return array<string, mixed>|null
     */
    public static function findForFood(int $id, int $foodId, int $userId): ?array
    {
        return Database::fetch(
            'SELECT p.*
             FROM food_portions p
             INNER JOIN foods f ON f.id = p.food_id
             WHERE p.id = ? AND p.food_id = ? AND (f.user_id IS NULL OR f.user_id = ?)
             LIMIT 1',
            [$id, $foodId, $userId]
        );
    }

    /**
     * Porciones de varios alimentos de una vez, agrupadas por alimento.
     * Evita una consulta por fila en el diario.
     *
     * @param array<int, int> $foodIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public static function forFoods(array $foodIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $foodIds))));

        if ($ids === []) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($ids), '?'));

        $rows = Database::fetchAll(
            'SELECT * FROM food_portions WHERE food_id IN (' . $marks . ')
             ORDER BY food_id ASC, is_default DESC, grams ASC, id ASC',
            $ids
        );

        $grouped = [];

        foreach ($rows as $row) {
            $foodId = (int) $row['food_id'];

            if (count($grouped[$foodId] ?? []) >= self::MAX_PER_FOOD) {
                continue;
            }

            $grouped[$foodId][] = $row;
        }

        return $grouped;
    }

    // -----------------------------------------------------------------
    // Altas y bajas
    // -----------------------------------------------------------------

    /**
     * Crea o actualiza una porción. Si ya existe una con esa etiqueta en
     * ese alimento, se le cambian los gramos en vez de duplicarla.
     *
     * @return int id de la porción, o 0 si los datos no valían
     */
    public static function save(int $foodId, string $label, float $grams, bool $isDefault = false): int
    {
        $label = mb_substr(trim($label), 0, 60);
        $grams = round(max(0.1, min(2000.0, $grams)), 2);

        if ($label === '') {
            return 0;
        }

        $existing = Database::fetch(
            'SELECT id FROM food_portions WHERE food_id = ? AND label = ? LIMIT 1',
            [$foodId, $label]
        );

        if ($existing !== null) {
            Database::update('food_portions', ['grams' => $grams], ['id' => (int) $existing['id']]);

            if ($isDefault) {
                self::makeDefault((int) $existing['id'], $foodId);
            }

            return (int) $existing['id'];
        }

        $count = (int) Database::value('SELECT COUNT(*) FROM food_portions WHERE food_id = ?', [$foodId]);

        if ($count >= self::MAX_PER_FOOD) {
            return 0;
        }

        $id = Database::insert('food_portions', [
            'food_id'    => $foodId,
            'label'      => $label,
            'grams'      => $grams,
            'is_default' => ($isDefault || $count === 0) ? 1 : 0,
        ]);

        if ($isDefault) {
            self::makeDefault($id, $foodId);
        }

        return $id;
    }

    /** Deja una sola porción marcada por defecto en ese alimento. */
    public static function makeDefault(int $id, int $foodId): void
    {
        Database::query('UPDATE food_portions SET is_default = 0 WHERE food_id = ?', [$foodId]);
        Database::query('UPDATE food_portions SET is_default = 1 WHERE id = ? AND food_id = ?', [$id, $foodId]);
    }

    /** Borra una porción (solo si el alimento es del usuario). */
    public static function deleteOwn(int $id, int $userId): bool
    {
        $row = Database::fetch(
            'SELECT p.id
             FROM food_portions p
             INNER JOIN foods f ON f.id = p.food_id
             WHERE p.id = ? AND f.user_id = ?
             LIMIT 1',
            [$id, $userId]
        );

        if ($row === null) {
            return false;
        }

        return Database::delete('food_portions', ['id' => $id]) > 0;
    }

    /**
     * Precarga la porción que trae Open Food Facts (serving_size /
     * serving_g) al guardar un alimento de la API. Si no trae nada
     * aprovechable no hace nada: es mejor ninguna porción que una falsa.
     *
     * @param array<string, mixed> $food fila de la tabla foods
     */
    public static function seedFromFood(array $food): void
    {
        $grams = (int) ($food['serving_g'] ?? 0);

        if ($grams <= 0) {
            return;
        }

        $label = trim((string) ($food['serving_label'] ?? ''));

        if ($label === '') {
            $label = '1 ración (' . $grams . ' g)';
        }

        self::save((int) $food['id'], $label, (float) $grams, true);
    }
}

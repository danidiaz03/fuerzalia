<?php
/**
 * Fuerzalia - Alimentos.
 *
 * Todos los valores nutricionales se guardan SIEMPRE por 100 g. Así
 * cualquier cantidad se calcula con una regla de tres y no hay que
 * preocuparse por raciones de tamaños distintos.
 *
 *   user_id NULL  -> alimento global: seeds o caché de Open Food Facts
 *   user_id valor -> alimento propio del usuario
 */

declare(strict_types=1);

final class Food extends Model
{
    protected static string $table = 'foods';

    /** Campos nutricionales por 100 g y su etiqueta. */
    public const NUTRIENTS = [
        'kcal_100g'      => 'Calorías',
        'protein_100g'   => 'Proteína',
        'carbs_100g'     => 'Hidratos',
        'fat_100g'       => 'Grasa',
        'fiber_100g'     => 'Fibra',
        'sugar_100g'     => 'Azúcares',
        'saturated_100g' => 'Grasa saturada',
        'salt_100g'      => 'Sal',
    ];

    /**
     * ¿Es favorito del usuario? (1/0). Lleva un «?» para el user_id: va
     * en el SELECT, así que su parámetro va antes que los del WHERE.
     */
    private const FAVORITE_SQL = 'EXISTS(SELECT 1 FROM food_favorites ff WHERE ff.user_id = ? AND ff.food_id = foods.id)';

    /**
     * Busca en la base local: primero por texto completo y, si el motor
     * FULLTEXT no devuelve nada (palabras muy cortas, por ejemplo),
     * cae en una búsqueda LIKE. Los favoritos del usuario van siempre
     * delante, y cada fila trae is_favorite (1/0).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function search(int $userId, string $query, int $limit = 25): array
    {
        $query = trim($query);
        $limit = max(1, min(50, $limit));

        if ($query === '') {
            return [];
        }

        // Un código de barras es una búsqueda exacta.
        if (self::looksLikeBarcode($query)) {
            $byBarcode = Database::fetch(
                'SELECT foods.*, ' . self::FAVORITE_SQL . ' AS is_favorite FROM foods WHERE off_barcode = ? LIMIT 1',
                [$userId, $query]
            );

            return $byBarcode === null ? [] : [$byBarcode];
        }

        // FULLTEXT en modo booleano: cada palabra con * para buscar prefijos.
        $boolean = self::toBooleanQuery($query);

        // Lo que se llama justo así, y luego lo que empieza así, va delante:
        // con una sola palabra todos los resultados empatan en puntuación y
        // el orden alfabético ponía «¡mi fruta! plátano y fresa» o «Actimel
        // fresa plátano» por encima del «Plátano» de siempre. La collation
        // _ci ya iguala mayúsculas y tildes («platano» = «Plátano»).
        $prefix = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';

        if ($boolean !== '') {
            $rows = Database::fetchAll(
                'SELECT foods.*, MATCH(name, brand) AGAINST(? IN BOOLEAN MODE) AS score, ' . self::FAVORITE_SQL . ' AS is_favorite
                 FROM foods
                 WHERE (user_id IS NULL OR user_id = ?)
                   AND MATCH(name, brand) AGAINST(? IN BOOLEAN MODE)
                 ORDER BY is_favorite DESC, (user_id IS NOT NULL) DESC, (name = ?) DESC, (name LIKE ?) DESC,
                          score DESC, CHAR_LENGTH(name) ASC, name ASC
                 LIMIT ' . $limit,
                [$boolean, $userId, $userId, $boolean, $query, $prefix]
            );

            if ($rows !== []) {
                return $rows;
            }
        }

        // Plan B: LIKE, escapando los comodines para que se busquen como texto.
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';

        return Database::fetchAll(
            'SELECT foods.*, ' . self::FAVORITE_SQL . ' AS is_favorite FROM foods
             WHERE (user_id IS NULL OR user_id = ?)
               AND (name LIKE ? OR brand LIKE ?)
             ORDER BY is_favorite DESC, (user_id IS NOT NULL) DESC, CHAR_LENGTH(name) ASC, name ASC
             LIMIT ' . $limit,
            [$userId, $userId, $like, $like]
        );
    }

    /**
     * Un alimento, siempre que sea global o del propio usuario.
     *
     * @return array<string, mixed>|null
     */
    public static function findAvailable(int $id, int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM foods WHERE id = ? AND (user_id IS NULL OR user_id = ?) LIMIT 1',
            [$id, $userId]
        );
    }

    /** Busca por código de barras en la caché local. */
    public static function findByBarcode(string $barcode): ?array
    {
        return Database::fetch('SELECT * FROM foods WHERE off_barcode = ? LIMIT 1', [$barcode]);
    }

    /**
     * Alimentos propios del usuario.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function ownedBy(int $userId, int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));

        return Database::fetchAll(
            'SELECT * FROM foods WHERE user_id = ? ORDER BY name ASC LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * Los alimentos que más usa el usuario, para el acceso rápido del diario.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function frequentFor(int $userId, int $limit = 12): array
    {
        $limit = max(1, min(30, $limit));

        return Database::fetchAll(
            'SELECT f.*, COUNT(*) AS uses
             FROM meal_entries m
             INNER JOIN foods f ON f.id = m.food_id
             WHERE m.user_id = ? AND m.food_id IS NOT NULL
               AND m.entry_date >= (CURDATE() - INTERVAL 60 DAY)
             GROUP BY f.id
             ORDER BY uses DESC, f.name ASC
             LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * Crea un alimento propio.
     *
     * @param array<string, mixed> $data valores por 100 g
     */
    public static function createCustom(int $userId, array $data): int
    {
        return Database::insert('foods', [
            'user_id'        => $userId,
            'source'         => 'custom',
            'name'           => mb_substr(trim((string) $data['name']), 0, 180),
            'brand'          => isset($data['brand']) && $data['brand'] !== ''
                ? mb_substr((string) $data['brand'], 0, 120)
                : null,
            'kcal_100g'      => self::clamp($data['kcal_100g'] ?? 0, 0, 9000),
            'protein_100g'   => self::clamp($data['protein_100g'] ?? 0, 0, 100),
            'carbs_100g'     => self::clamp($data['carbs_100g'] ?? 0, 0, 100),
            'fat_100g'       => self::clamp($data['fat_100g'] ?? 0, 0, 100),
            'fiber_100g'     => isset($data['fiber_100g']) ? self::clamp($data['fiber_100g'], 0, 100) : null,
            'sugar_100g'     => isset($data['sugar_100g']) ? self::clamp($data['sugar_100g'], 0, 100) : null,
            'saturated_100g' => isset($data['saturated_100g']) ? self::clamp($data['saturated_100g'], 0, 100) : null,
            'salt_100g'      => isset($data['salt_100g']) ? self::clamp($data['salt_100g'], 0, 100) : null,
            'serving_g'      => isset($data['serving_g']) && (int) $data['serving_g'] > 0
                ? min(2000, (int) $data['serving_g'])
                : null,
            'serving_label'  => isset($data['serving_label']) && $data['serving_label'] !== ''
                ? mb_substr((string) $data['serving_label'], 0, 60)
                : null,
        ]);
    }

    /**
     * Guarda (o refresca) un alimento traído de Open Food Facts.
     * Se guarda como global (user_id NULL) para que sirva a todos.
     *
     * @param array<string, mixed> $data ya normalizado por FoodApiService
     * @return int ID del alimento en la base local
     */
    public static function upsertFromApi(array $data): int
    {
        $barcode = (string) $data['off_barcode'];
        $existing = self::findByBarcode($barcode);

        $row = [
            'source'         => 'off',
            'off_barcode'    => $barcode,
            'name'           => mb_substr((string) $data['name'], 0, 180),
            'brand'          => $data['brand'] !== null ? mb_substr((string) $data['brand'], 0, 120) : null,
            'kcal_100g'      => self::clamp($data['kcal_100g'], 0, 9000),
            'protein_100g'   => self::clamp($data['protein_100g'], 0, 100),
            'carbs_100g'     => self::clamp($data['carbs_100g'], 0, 100),
            'fat_100g'       => self::clamp($data['fat_100g'], 0, 100),
            'fiber_100g'     => $data['fiber_100g'] === null ? null : self::clamp($data['fiber_100g'], 0, 100),
            'sugar_100g'     => $data['sugar_100g'] === null ? null : self::clamp($data['sugar_100g'], 0, 100),
            'saturated_100g' => $data['saturated_100g'] === null ? null : self::clamp($data['saturated_100g'], 0, 100),
            'salt_100g'      => $data['salt_100g'] === null ? null : self::clamp($data['salt_100g'], 0, 100),
            'serving_g'      => $data['serving_g'],
            'serving_label'  => $data['serving_label'],
            'image_url'      => $data['image_url'],
            'last_synced_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing !== null) {
            Database::update('foods', $row, ['id' => $existing['id']]);

            return (int) $existing['id'];
        }

        $row['user_id'] = null;

        return Database::insert('foods', $row);
    }

    /**
     * ¿Hay que volver a pedir este alimento a la API?
     *
     * @param array<string, mixed> $food
     */
    public static function isStale(array $food): bool
    {
        if (($food['source'] ?? '') !== 'off') {
            return false;
        }

        if (empty($food['last_synced_at'])) {
            return true;
        }

        $days = (int) config('food_api.cache_days', 30);
        $age  = time() - (int) strtotime((string) $food['last_synced_at']);

        return $age > ($days * 86400);
    }

    /**
     * Actualiza un alimento propio.
     *
     * @param array<string, mixed> $data
     */
    public static function updateCustom(int $id, int $userId, array $data): int
    {
        return Database::update('foods', $data, ['id' => $id, 'user_id' => $userId]);
    }

    /**
     * Borra un alimento propio, solo si no se usa en el diario ni en recetas.
     * (En el diario los macros están congelados, pero el nombre se perdería.)
     */
    public static function deleteCustom(int $id, int $userId): bool
    {
        $inUse = (int) Database::value(
            'SELECT
                (SELECT COUNT(*) FROM meal_entries WHERE food_id = ?) +
                (SELECT COUNT(*) FROM recipe_items WHERE food_id = ?)',
            [$id, $id]
        );

        if ($inUse > 0) {
            return false;
        }

        return Database::delete('foods', ['id' => $id, 'user_id' => $userId]) > 0;
    }

    // -----------------------------------------------------------------
    // Cálculos
    // -----------------------------------------------------------------

    /**
     * Macros de una cantidad concreta de un alimento.
     *
     * @param array<string, mixed> $food
     * @return array{kcal:float, protein_g:float, carbs_g:float, fat_g:float}
     */
    public static function macrosFor(array $food, float $grams): array
    {
        $factor = max(0.0, $grams) / 100;

        return [
            'kcal'      => round(((float) $food['kcal_100g']) * $factor, 2),
            'protein_g' => round(((float) $food['protein_100g']) * $factor, 2),
            'carbs_g'   => round(((float) $food['carbs_100g']) * $factor, 2),
            'fat_g'     => round(((float) $food['fat_100g']) * $factor, 2),
        ];
    }

    /**
     * Micronutrientes de una cantidad concreta de un alimento.
     *
     * A diferencia de los macros, aquí un dato que falta se devuelve como
     * NULL y no como 0: muchos alimentos de la base no traen fibra ni sal,
     * y contarlos como cero haría que el resumen del día pareciera mucho
     * más bajo de lo que es en realidad.
     *
     * @param array<string, mixed> $food
     * @return array{fiber_g:float|null, sugar_g:float|null, salt_g:float|null, saturated_fat_g:float|null}
     */
    public static function microsFor(array $food, float $grams): array
    {
        $factor = max(0.0, $grams) / 100;

        $scale = static fn (mixed $value): ?float => ($value === null || $value === '')
            ? null
            : round(((float) $value) * $factor, 2);

        return [
            'fiber_g'         => $scale($food['fiber_100g'] ?? null),
            'sugar_g'         => $scale($food['sugar_100g'] ?? null),
            'salt_g'          => $scale($food['salt_100g'] ?? null),
            'saturated_fat_g' => $scale($food['saturated_100g'] ?? null),
        ];
    }

    /**
     * Busca un alimento del usuario (o global) cuyo nombre coincida con el
     * que se le pasa, comparando sin tildes ni mayúsculas. Se usa al
     * guardar una receta propuesta por la IA, para no duplicar alimentos
     * que ya existen («Arroz blanco» y «arroz blanco» son el mismo).
     *
     * @return array<string, mixed>|null
     */
    public static function findByName(int $userId, string $name): ?array
    {
        $needle = normalize_text($name);

        if ($needle === '') {
            return null;
        }

        // El LIKE acota el conjunto; la comparación fina se hace en PHP
        // porque normalize_text() no existe en MySQL.
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_substr($name, 0, 40)) . '%';

        $rows = Database::fetchAll(
            'SELECT * FROM foods
             WHERE (user_id = ? OR user_id IS NULL) AND name LIKE ?
             ORDER BY (user_id IS NOT NULL) DESC, CHAR_LENGTH(name) ASC
             LIMIT 40',
            [$userId, $like]
        );

        foreach ($rows as $row) {
            if (normalize_text((string) $row['name']) === $needle) {
                return $row;
            }
        }

        return null;
    }

    /** Nombre completo con marca: "Yogur griego (Danone)". */
    public static function fullName(array $food): string
    {
        $name = (string) $food['name'];

        return empty($food['brand']) ? $name : $name . ' (' . $food['brand'] . ')';
    }

    /** ¿El texto parece un código de barras (EAN-8 a EAN-14)? */
    public static function looksLikeBarcode(string $value): bool
    {
        return preg_match('/^\d{8,14}$/', trim($value)) === 1;
    }

    /**
     * Prepara la consulta para MATCH ... AGAINST en modo booleano.
     * Se quitan los operadores para que el usuario no pueda romper la sintaxis.
     */
    private static function toBooleanQuery(string $query): string
    {
        $clean = preg_replace('/[+\-><()~*"@]+/u', ' ', $query) ?? '';
        $words = preg_split('/\s+/u', trim($clean), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $terms = [];
        foreach ($words as $word) {
            // MySQL ignora por defecto las palabras de menos de 3 letras.
            if (mb_strlen($word) >= 3) {
                $terms[] = '+' . $word . '*';
            }
        }

        return implode(' ', $terms);
    }

    /** Acota un valor numérico al rango permitido por la columna. */
    private static function clamp(mixed $value, float $min, float $max): float
    {
        $number = is_numeric($value) ? (float) $value : 0.0;

        return round(max($min, min($max, $number)), 2);
    }
}

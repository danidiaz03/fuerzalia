<?php
/**
 * Fuerzalia - Consulta a Open Food Facts.
 *
 * Estrategia de caché: la aplicación busca SIEMPRE primero en la tabla
 * local `foods`. Solo si no encuentra nada llama a la API, y cada
 * producto que llega se guarda como alimento global (user_id NULL),
 * así que la segunda vez que alguien lo busque ya no hace falta salir
 * a internet.
 *
 * El servicio nunca lanza excepciones hacia arriba: si la API falla o
 * el hosting bloquea las conexiones salientes, devuelve una lista vacía
 * y registra el motivo. La aplicación sigue funcionando con la base local.
 */

declare(strict_types=1);

final class FoodApiService
{
    /** Último error, para poder avisar al usuario con un mensaje útil. */
    private static string $lastError = '';

    public static function lastError(): string
    {
        return self::$lastError;
    }

    /** ¿Está disponible cURL en este hosting? */
    public static function isAvailable(): bool
    {
        return function_exists('curl_init');
    }

    // -----------------------------------------------------------------
    // Búsquedas
    // -----------------------------------------------------------------

    /**
     * Busca productos por texto y los guarda en la caché local.
     *
     * @return array<int, int> IDs de los alimentos guardados en local
     */
    public static function searchAndCache(string $query, int $limit = 15): array
    {
        self::$lastError = '';

        $query = trim($query);

        if ($query === '') {
            return [];
        }

        // Si es un código de barras, la consulta por producto es más precisa.
        if (Food::looksLikeBarcode($query)) {
            $id = self::fetchByBarcodeAndCache($query);

            return $id === null ? [] : [$id];
        }

        $limit = max(1, min((int) config('food_api.max_results', 20), $limit));

        $url = (string) config('food_api.search_url', 'https://world.openfoodfacts.org/cgi/search.pl')
            . '?' . http_build_query([
                'search_terms' => $query,
                'search_simple' => 1,
                'action'        => 'process',
                'json'          => 1,
                'page_size'     => $limit,
                'lc'            => 'es',
                'fields'        => self::fields(),
            ]);

        $payload = self::request($url);

        if ($payload === null || !isset($payload['products']) || !is_array($payload['products'])) {
            if (self::$lastError === '') {
                self::$lastError = 'Open Food Facts no ha devuelto resultados.';
            }

            return [];
        }

        $ids = [];

        foreach ($payload['products'] as $product) {
            if (!is_array($product)) {
                continue;
            }

            $normalized = self::normalize($product);

            if ($normalized === null) {
                continue; // Producto sin datos nutricionales usables.
            }

            try {
                $id    = Food::upsertFromApi($normalized);
                $ids[] = $id;

                // comer-mejor: si el producto trae serving_size, queda
                // como porción («1 ración (30 g)») para el selector.
                FoodPortion::seedFromFood(['id' => $id] + $normalized);
            } catch (Throwable $e) {
                Logger::warning('No se pudo cachear un alimento de OFF', ['error' => $e->getMessage()]);
            }
        }

        return $ids;
    }

    /**
     * Trae un producto por código de barras y lo guarda en local.
     *
     * @return int|null ID local del alimento, o null si no se encuentra
     */
    public static function fetchByBarcodeAndCache(string $barcode): ?int
    {
        self::$lastError = '';

        $barcode = trim($barcode);

        if (!Food::looksLikeBarcode($barcode)) {
            self::$lastError = 'El código de barras no tiene un formato válido.';

            return null;
        }

        $url = rtrim((string) config('food_api.product_url', 'https://world.openfoodfacts.org/api/v2/product/'), '/')
            . '/' . rawurlencode($barcode) . '.json?fields=' . rawurlencode(self::fields());

        $payload = self::request($url);

        if ($payload === null) {
            return null;
        }

        // La API v2 responde status = 1 cuando el producto existe.
        $status  = $payload['status'] ?? ($payload['status_verbose'] ?? null);
        $product = $payload['product'] ?? null;

        if ((int) $status !== 1 || !is_array($product)) {
            self::$lastError = 'Ese código de barras no está en Open Food Facts.';

            return null;
        }

        $product['code'] = $product['code'] ?? $barcode;
        $normalized      = self::normalize($product);

        if ($normalized === null) {
            self::$lastError = 'El producto existe pero no tiene información nutricional.';

            return null;
        }

        $id = Food::upsertFromApi($normalized);

        // comer-mejor: la ración que declara el envase pasa a ser una porción.
        FoodPortion::seedFromFood(['id' => $id] + $normalized);

        return $id;
    }

    // -----------------------------------------------------------------
    // Normalización
    // -----------------------------------------------------------------

    /**
     * Convierte un producto de Open Food Facts al formato de la tabla foods.
     *
     * Los nombres de campo de OFF no son del todo estables, así que
     * probamos varias claves para cada dato antes de rendirnos.
     *
     * @param array<string, mixed> $product
     * @return array<string, mixed>|null null si no hay datos aprovechables
     */
    public static function normalize(array $product): ?array
    {
        $barcode = trim((string) ($product['code'] ?? $product['_id'] ?? ''));

        if ($barcode === '' || !Food::looksLikeBarcode($barcode)) {
            return null;
        }

        // Nombre: preferimos el español y caemos al genérico.
        $name = self::firstNonEmpty([
            $product['product_name_es'] ?? null,
            $product['product_name'] ?? null,
            $product['generic_name_es'] ?? null,
            $product['generic_name'] ?? null,
            $product['abbreviated_product_name'] ?? null,
        ]);

        if ($name === null) {
            return null;
        }

        $nutriments = is_array($product['nutriments'] ?? null) ? $product['nutriments'] : [];

        $kcal = self::energyKcal($nutriments);

        // Sin calorías el alimento no sirve para el diario.
        if ($kcal === null) {
            return null;
        }

        // La marca llega como lista separada por comas: nos quedamos con la primera.
        $brand = self::firstNonEmpty([$product['brands'] ?? null]);
        if ($brand !== null) {
            $brand = trim(explode(',', $brand)[0]);
            $brand = $brand === '' ? null : $brand;
        }

        return [
            'off_barcode'    => $barcode,
            'name'           => $name,
            'brand'          => $brand,
            'kcal_100g'      => $kcal,
            'protein_100g'   => self::number($nutriments, ['proteins_100g', 'proteins']) ?? 0.0,
            'carbs_100g'     => self::number($nutriments, ['carbohydrates_100g', 'carbohydrates']) ?? 0.0,
            'fat_100g'       => self::number($nutriments, ['fat_100g', 'fat']) ?? 0.0,
            'fiber_100g'     => self::number($nutriments, ['fiber_100g', 'fiber']),
            'sugar_100g'     => self::number($nutriments, ['sugars_100g', 'sugars']),
            'saturated_100g' => self::number($nutriments, ['saturated-fat_100g', 'saturated-fat']),
            'salt_100g'      => self::number($nutriments, ['salt_100g', 'salt']),
            'serving_g'      => self::servingGrams($product),
            'serving_label'  => self::servingLabel($product),
            'image_url'      => self::firstNonEmpty([
                $product['image_small_url'] ?? null,
                $product['image_front_small_url'] ?? null,
                $product['image_url'] ?? null,
            ]),
        ];
    }

    /**
     * Calorías por 100 g. OFF a veces solo trae la energía en kilojulios.
     *
     * @param array<string, mixed> $nutriments
     */
    private static function energyKcal(array $nutriments): ?float
    {
        $kcal = self::number($nutriments, ['energy-kcal_100g', 'energy-kcal', 'energy_100g_kcal']);

        if ($kcal !== null && $kcal > 0) {
            return $kcal;
        }

        // 1 kcal = 4,184 kJ
        $kj = self::number($nutriments, ['energy-kj_100g', 'energy-kj', 'energy_100g', 'energy']);

        if ($kj !== null && $kj > 0) {
            return round($kj / 4.184, 2);
        }

        return null;
    }

    /**
     * Gramos de una ración, si OFF los indica.
     *
     * @param array<string, mixed> $product
     */
    private static function servingGrams(array $product): ?int
    {
        $quantity = $product['serving_quantity'] ?? null;

        if (is_numeric($quantity) && (float) $quantity > 0) {
            return (int) min(2000, round((float) $quantity));
        }

        // A veces solo hay texto: "30 g", "1 vaso (250 ml)", "4 galletas (30 g)".
        $size = (string) ($product['serving_size'] ?? '');

        if ($size === '') {
            return null;
        }

        // El lookahead evita que "4 galletas" se lea como "4 g", y nos
        // quedamos con la ÚLTIMA cifra porque el peso real suele ir al
        // final, entre paréntesis: "4 galletas (30 g)" -> 30.
        $pattern = '/(\d+(?:[.,]\d+)?)\s*(?:gramos?|mililitros?|ml|gr|g)(?![^\W\d_])/iu';

        if (preg_match_all($pattern, $size, $matches) < 1) {
            return null;
        }

        $last  = (string) end($matches[1]);
        $value = (float) str_replace(',', '.', $last);

        return $value > 0 ? (int) min(2000, round($value)) : null;
    }

    /** Texto de la ración tal cual lo publica OFF. */
    private static function servingLabel(array $product): ?string
    {
        $size = trim((string) ($product['serving_size'] ?? ''));

        return $size === '' ? null : mb_substr($size, 0, 60);
    }

    /**
     * Primer valor numérico encontrado entre varias claves posibles.
     *
     * @param array<string, mixed> $source
     * @param string[]             $keys
     */
    private static function number(array $source, array $keys): ?float
    {
        foreach ($keys as $key) {
            if (isset($source[$key]) && is_numeric($source[$key])) {
                return round((float) $source[$key], 2);
            }
        }

        return null;
    }

    /**
     * Primer texto no vacío de una lista.
     *
     * @param array<int, mixed> $values
     */
    private static function firstNonEmpty(array $values): ?string
    {
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    /** Campos que pedimos a la API, para no descargar productos enteros. */
    private static function fields(): string
    {
        return implode(',', [
            'code',
            'product_name',
            'product_name_es',
            'generic_name',
            'generic_name_es',
            'brands',
            'quantity',
            'serving_size',
            'serving_quantity',
            'image_small_url',
            'nutriments',
        ]);
    }

    // -----------------------------------------------------------------
    // Transporte
    // -----------------------------------------------------------------

    /**
     * Petición GET con cURL. Devuelve el JSON decodificado o null.
     *
     * @return array<string, mixed>|null
     */
    private static function request(string $url): ?array
    {
        if (!self::isAvailable()) {
            self::$lastError = 'Este servidor no tiene cURL habilitado.';
            Logger::warning('cURL no disponible: no se puede consultar Open Food Facts.');

            return null;
        }

        $timeout = max(3, min(30, (int) config('food_api.timeout', 10)));

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            // Open Food Facts pide identificarse con un User-Agent propio.
            CURLOPT_USERAGENT      => (string) config('food_api.user_agent', 'Fuerzalia/1.0'),
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            CURLOPT_ENCODING       => '',
        ]);

        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);

        // Desde PHP 8.0 el handle es un objeto que se libera solo, y en 8.5
        // curl_close() está deprecado: llamarlo aquí rompería la petición.
        unset($ch);

        if ($body === false || $error !== '') {
            self::$lastError = 'No se pudo conectar con Open Food Facts.';
            Logger::warning('Fallo de red al consultar OFF', ['error' => $error, 'url' => $url]);

            return null;
        }

        if ($status !== 200) {
            self::$lastError = 'Open Food Facts respondió con un error (HTTP ' . $status . ').';
            Logger::warning('Respuesta HTTP inesperada de OFF', ['status' => $status, 'url' => $url]);

            return null;
        }

        $decoded = json_decode((string) $body, true);

        if (!is_array($decoded)) {
            self::$lastError = 'La respuesta de Open Food Facts no se pudo interpretar.';
            Logger::warning('JSON inválido de OFF', ['url' => $url]);

            return null;
        }

        return $decoded;
    }
}

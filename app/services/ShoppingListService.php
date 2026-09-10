<?php
/**
 * Fuerzalia - Lista de la compra de un plan de dieta.
 *
 * Recorre los ingredientes (items_json) de todas las comidas del plan,
 * suma los gramos por nombre normalizado y agrupa el resultado en
 * categorías de supermercado con un mapa de palabras clave. No toca la
 * base de datos: recibe el plan tal y como lo devuelve DietPlan::withMeals().
 */

declare(strict_types=1);

final class ShoppingListService
{
    /**
     * Categorías en el orden en que se muestran y se comprueban. La
     * primera que case gana, así que las más específicas van antes.
     *
     * @var array<string, array{label:string, keywords:array<int, string>}>
     */
    public const CATEGORIES = [
        'meat_fish' => [
            'label'    => 'Carne y pescado',
            'keywords' => [
                'pollo', 'pavo', 'ternera', 'vacuno', 'buey', 'cerdo', 'lomo', 'solomillo', 'carne', 'jamon',
                'pechuga', 'filete', 'contramuslo', 'muslo', 'conejo', 'cordero', 'hamburguesa', 'chorizo',
                'salchicha', 'fiambre', 'embutido', 'lacon', 'bacon', 'panceta', 'salmon', 'atun', 'bonito',
                'merluza', 'bacalao', 'gamba', 'langostino', 'marisco', 'pescado', 'sardina', 'caballa',
                'dorada', 'lubina', 'trucha', 'mejillon', 'calamar', 'sepia', 'pulpo', 'rape', 'lenguado',
                'anchoa', 'boqueron', 'tilapia', 'panga', 'emperador', 'pez espada', 'surimi', 'almeja',
            ],
        ],
        'eggs_dairy' => [
            'label'    => 'Huevos y lácteos',
            'keywords' => [
                'huevo', 'clara', 'leche', 'yogur', 'yogurt', 'queso', 'requeson', 'kefir', 'cuajada',
                'nata', 'mantequilla', 'skyr', 'quark', 'mozzarella', 'feta', 'parmesano', 'burrata',
                'ricotta', 'mascarpone', 'batido de proteinas',
            ],
        ],
        'produce' => [
            'label'    => 'Fruta y verdura',
            'keywords' => [
                'manzana', 'platano', 'banana', 'naranja', 'mandarina', 'pera', 'fresa', 'arandano',
                'frambuesa', 'mora', 'kiwi', 'uva', 'melon', 'sandia', 'pina', 'mango', 'papaya',
                'melocoton', 'nectarina', 'albaricoque', 'ciruela', 'cereza', 'limon', 'lima', 'pomelo',
                'aguacate', 'granada', 'higo', 'caqui', 'chirimoya', 'fruta', 'frutos rojos',
                'tomate', 'lechuga', 'espinaca', 'acelga', 'brocoli', 'coliflor', 'calabacin', 'calabaza',
                'berenjena', 'pimiento', 'cebolla', 'cebolleta', 'ajo', 'zanahoria', 'pepino', 'apio',
                'puerro', 'champinon', 'seta', 'esparrago', 'judia verde', 'guisante', 'col', 'repollo',
                'rucula', 'canonigo', 'remolacha', 'rabano', 'patata', 'boniato', 'batata', 'yuca', 'nabo',
                'alcachofa', 'endibia', 'escarola', 'kale', 'verdura', 'hortaliza', 'ensalada', 'maiz',
                'perejil', 'cilantro', 'albahaca', 'menta', 'hierbabuena', 'jengibre', 'edamame', 'brotes',
            ],
        ],
        'grains_legumes' => [
            'label'    => 'Cereales, pan y legumbres',
            'keywords' => [
                'arroz', 'pasta', 'macarron', 'espagueti', 'spaghetti', 'fideo', 'tallarin', 'noodle',
                'pan', 'tostada', 'biscote', 'wrap', 'tortita', 'avena', 'copos', 'cereal', 'granola',
                'muesli', 'quinoa', 'cuscus', 'bulgur', 'trigo', 'centeno', 'espelta', 'harina', 'galleta',
                'crackers', 'lenteja', 'garbanzo', 'alubia', 'judia', 'frijol', 'haba', 'soja', 'tofu',
                'tempeh', 'seitan', 'hummus', 'mijo', 'polenta', 'tapioca', 'pita', 'bagel', 'crepe',
            ],
        ],
        'pantry' => [
            'label'    => 'Despensa y aceites',
            'keywords' => [
                'aceite', 'vinagre', 'sal', 'pimienta', 'especia', 'salsa', 'mostaza', 'ketchup', 'mayonesa',
                'miel', 'mermelada', 'cacao', 'chocolate', 'azucar', 'edulcorante', 'stevia', 'sirope',
                'proteina', 'whey', 'creatina', 'cafe', 'te', 'infusion', 'caldo', 'conserva', 'lata',
                'oregano', 'canela', 'curry', 'pimenton', 'comino', 'cúrcuma', 'curcuma', 'laurel', 'vainilla',
                'levadura', 'bicarbonato', 'nuez', 'nueces', 'almendra', 'cacahuete', 'avellana', 'pistacho',
                'anacardo', 'frutos secos', 'semilla', 'chia', 'lino', 'sesamo', 'pipas', 'datil', 'pasas',
                'coco', 'crema de cacahuete', 'tahini', 'aceituna', 'encurtido', 'pepinillo', 'alcaparra',
                'tomate frito', 'tomate triturado', 'agua', 'bebida', 'refresco', 'zumo', 'cerveza', 'vino',
            ],
        ],
        'other' => [
            'label'    => 'Otros',
            'keywords' => [],
        ],
    ];

    /**
     * Construye la lista a partir del plan completo.
     *
     * @param array<string, mixed> $plan  salida de DietPlan::withMeals()
     * @return array{
     *     categories: array<int, array{key:string, label:string, items:array<int, array<string, mixed>>}>,
     *     days: array<int, string>,
     *     total_items: int,
     *     total_grams: float
     * }
     */
    public static function build(array $plan): array
    {
        $items    = [];
        $dayNames = [];

        foreach ($plan['days'] ?? [] as $day) {
            $dayNumber            = (int) ($day['day_number'] ?? 0);
            $dayNames[$dayNumber] = (string) ($day['day_name'] ?? ('Día ' . $dayNumber));

            foreach ($day['meals'] ?? [] as $meal) {
                foreach (self::mealItems($meal) as $item) {
                    $key = normalize_text($item['name']);

                    if ($key === '') {
                        continue;
                    }

                    if (!isset($items[$key])) {
                        $items[$key] = [
                            'key'      => $key,
                            'name'     => self::displayName($item['name']),
                            'grams'    => 0.0,
                            'count'    => 0,
                            'days'     => [],
                            'category' => self::categorize($key),
                        ];
                    }

                    $items[$key]['grams'] += $item['grams'];
                    $items[$key]['count']++;
                    $items[$key]['days'][$dayNumber] = ($items[$key]['days'][$dayNumber] ?? 0.0) + $item['grams'];
                }
            }
        }

        ksort($dayNames);

        // Agrupar por categoría, en el orden de CATEGORIES, y ordenar
        // dentro de cada una por cantidad (lo que más pesa, primero).
        $grouped = [];

        foreach ($items as $item) {
            ksort($item['days']);
            $item['grams'] = round($item['grams'], 1);
            $grouped[$item['category']][] = $item;
        }

        $categories = [];
        $totalGrams = 0.0;

        foreach (self::CATEGORIES as $key => $definition) {
            if (empty($grouped[$key])) {
                continue;
            }

            usort($grouped[$key], static function (array $a, array $b): int {
                return $b['grams'] <=> $a['grams'] ?: strcmp($a['key'], $b['key']);
            });

            foreach ($grouped[$key] as $item) {
                $totalGrams += $item['grams'];
            }

            $categories[] = [
                'key'   => $key,
                'label' => $definition['label'],
                'items' => $grouped[$key],
            ];
        }

        return [
            'categories'  => $categories,
            'days'        => $dayNames,
            'total_items' => count($items),
            'total_grams' => round($totalGrams, 1),
        ];
    }

    /**
     * Categoría de un ingrediente a partir de su nombre normalizado.
     * Las palabras clave se comparan como palabras completas (con plural
     * en -s/-es), no como subcadenas: «sal» no debe casar con «salmón».
     */
    public static function categorize(string $normalizedName): string
    {
        static $patterns = null;

        if ($patterns === null) {
            $patterns = [];

            foreach (self::CATEGORIES as $key => $definition) {
                if ($definition['keywords'] === []) {
                    continue;
                }

                $alternatives = [];
                foreach ($definition['keywords'] as $keyword) {
                    $words = explode(' ', normalize_text($keyword));
                    $alternatives[] = implode('(?:s|es)?\s+', array_map('preg_quote', $words));
                }

                $patterns[$key] = '/(?<![a-z0-9])(?:' . implode('|', $alternatives) . ')(?:s|es)?(?![a-z0-9])/u';
            }
        }

        foreach ($patterns as $key => $pattern) {
            if (preg_match($pattern, $normalizedName) === 1) {
                return $key;
            }
        }

        return 'other';
    }

    /**
     * Texto plano de la lista, agrupado por categorías, para copiar o
     * compartir. Se genera en PHP para que el botón funcione igual con
     * el mismo formato que ve el usuario.
     *
     * @param array<string, mixed> $list salida de build()
     */
    public static function toText(array $list, string $title): string
    {
        $lines = [$title, str_repeat('-', mb_strlen($title))];

        foreach ($list['categories'] as $category) {
            $lines[] = '';
            $lines[] = mb_strtoupper($category['label']);

            foreach ($category['items'] as $item) {
                $amount  = $item['grams'] > 0 ? format_grams((float) $item['grams']) : 'al gusto';
                $lines[] = '[ ] ' . $item['name'] . ' — ' . $amount;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Ingredientes de una comida, ya con nombre y gramos saneados.
     *
     * @param array<string, mixed> $meal
     * @return array<int, array{name:string, grams:float}>
     */
    private static function mealItems(array $meal): array
    {
        $raw = $meal['items'] ?? null;

        if (!is_array($raw) && !empty($meal['items_json'])) {
            $raw = json_decode((string) $meal['items_json'], true);
        }

        if (!is_array($raw)) {
            return [];
        }

        $items = [];

        foreach ($raw as $item) {
            if (is_string($item)) {
                $item = ['name' => $item, 'grams' => 0];
            }

            if (!is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? $item['food'] ?? ''));

            if ($name === '') {
                continue;
            }

            $grams = $item['grams'] ?? $item['quantity_g'] ?? 0;
            $grams = is_numeric($grams) ? (float) $grams : 0.0;

            $items[] = [
                'name'  => mb_substr($name, 0, 120),
                'grams' => max(0.0, min(20000.0, $grams)),
            ];
        }

        return $items;
    }

    /** Nombre para mostrar: el primero que apareció, con la inicial en mayúscula. */
    private static function displayName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? $name);

        return mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);
    }
}

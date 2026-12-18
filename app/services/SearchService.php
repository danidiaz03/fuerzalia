<?php
/**
 * Fuerzalia - Buscador global (experiencia).
 *
 * Lo que hay detrás de la lupa de la cabecera y del atajo ⌘K / Ctrl+K.
 * Busca a la vez en varios sitios y devuelve los resultados agrupados por
 * tipo, con un máximo por grupo para que la lista no se dispare.
 *
 * La búsqueda de PANTALLAS es un índice estático: título, ruta y
 * sinónimos («báscula» encuentra /gym/peso). Es la parte que más se usa
 * cuando alguien no recuerda dónde estaba algo, y no toca la base de
 * datos, así que responde siempre.
 *
 * Todo se compara con normalize_text(): sin tildes, en minúsculas y sin
 * signos, para que «platano» encuentre «Plátano».
 */

declare(strict_types=1);

final class SearchService
{
    /** Como mucho, este número de resultados por grupo. */
    public const PER_GROUP = 6;

    /** Longitud mínima de la consulta para que merezca la pena buscar. */
    public const MIN_LENGTH = 2;

    /**
     * Índice de pantallas de la aplicación.
     *
     * 'words' son sinónimos y palabras que la gente escribe de verdad
     * («báscula», «kilos», «macros»), no una repetición del título.
     *
     * @var array<int, array{title:string, url:string, section:string, words:string}>
     */
    private const SCREENS = [
        ['title' => 'Inicio',              'url' => '/',                      'section' => 'General',   'words' => 'resumen dashboard portada hoy principal'],
        ['title' => 'Mi perfil',           'url' => '/perfil',                'section' => 'General',   'words' => 'cuenta ajustes configuracion objetivos datos personales'],
        ['title' => 'Apariencia',          'url' => '/perfil#apariencia',     'section' => 'General',   'words' => 'tema color acento letra tamano contraste oscuro claro'],
        ['title' => 'Cambiar contraseña',  'url' => '/perfil#contrasena',     'section' => 'General',   'words' => 'clave password seguridad'],
        ['title' => 'Avisos',              'url' => '/perfil#avisos',         'section' => 'General',   'words' => 'notificaciones recordatorios correo push movil'],
        ['title' => 'Exportar mis datos',  'url' => '/perfil/exportar',       'section' => 'General',   'words' => 'descargar copia backup csv zip rgpd'],
        ['title' => 'Importar datos',      'url' => '/perfil/importar',       'section' => 'General',   'words' => 'subir csv apple salud google fit migrar'],

        ['title' => 'Gym',                 'url' => '/gym',                   'section' => 'Gym',       'words' => 'gimnasio entrenamiento pesas musculacion'],
        ['title' => 'Registrar entreno',   'url' => '/gym/entrenar',          'section' => 'Gym',       'words' => 'entrenar empezar sesion series repeticiones nuevo'],
        ['title' => 'Historial de entrenos', 'url' => '/gym/historial',       'section' => 'Gym',       'words' => 'entrenos pasados sesiones anteriores calendario'],
        ['title' => 'Rutinas',             'url' => '/gym/rutinas',           'section' => 'Gym',       'words' => 'plan de entrenamiento dias ejercicios programa'],
        ['title' => 'Ejercicios',          'url' => '/gym/ejercicios',        'section' => 'Gym',       'words' => 'catalogo movimientos maquinas musculos'],
        ['title' => 'Progreso y gráficas', 'url' => '/gym/progreso',          'section' => 'Gym',       'words' => 'estadisticas volumen fuerza 1rm records marcas graficas'],
        ['title' => 'Peso corporal',       'url' => '/gym/peso',              'section' => 'Gym',       'words' => 'bascula pesarme kilos kg peso corporal pesaje'],
        ['title' => 'Medidas y fotos',     'url' => '/cuerpo',                'section' => 'Gym',       'words' => 'cinta metrica cintura pecho brazo fotos progreso composicion'],
        ['title' => 'Comparar fotos',      'url' => '/cuerpo/comparar',       'section' => 'Gym',       'words' => 'antes despues evolucion fotos'],

        ['title' => 'Diario de comidas',   'url' => '/nutricion',             'section' => 'Nutrición', 'words' => 'comer calorias kcal desayuno comida cena macros registro'],
        ['title' => 'Semana de nutrición', 'url' => '/nutricion/semana',      'section' => 'Nutrición', 'words' => 'resumen semanal medias kcal graficas'],
        ['title' => 'Foto de comida',      'url' => '/nutricion/foto',        'section' => 'Nutrición', 'words' => 'camara analizar plato estimar ia'],
        ['title' => 'Alimentos',           'url' => '/nutricion/alimentos',   'section' => 'Nutrición', 'words' => 'comida productos codigo de barras etiqueta crear alimento'],
        ['title' => 'Recetas',             'url' => '/nutricion/recetas',     'section' => 'Nutrición', 'words' => 'cocinar platos ingredientes raciones'],
        ['title' => 'Plantillas de comidas', 'url' => '/nutricion/plantillas', 'section' => 'Nutrición', 'words' => 'comida de siempre repetir guardar favoritos'],
        ['title' => 'Ayuno intermitente',  'url' => '/nutricion/ayuno',       'section' => 'Nutrición', 'words' => 'ayunar ventana 16 8 fasting horas'],
        ['title' => 'Reparto de macros',   'url' => '/perfil#macros',         'section' => 'Nutrición', 'words' => 'proteina hidratos grasa gramos objetivo macronutrientes'],

        ['title' => 'Asistente de IA',     'url' => '/ia',                    'section' => 'IA',        'words' => 'inteligencia artificial ayuda preguntar chatbot'],
        ['title' => 'Chat con la IA',      'url' => '/ia/chat',               'section' => 'IA',        'words' => 'conversacion preguntar dudas asistente'],
        ['title' => 'Coach semanal',       'url' => '/ia/coach',              'section' => 'IA',        'words' => 'analisis semana consejos entrenador virtual'],
        ['title' => 'Planes de dieta',     'url' => '/ia/dietas',             'section' => 'IA',        'words' => 'menu semanal dieta plan alimentacion lista de la compra'],
        ['title' => 'Alternativas a una comida', 'url' => '/ia/alternativas', 'section' => 'IA',        'words' => 'cambiar plato sustituir parecido'],

        ['title' => 'Amigos',              'url' => '/amigos',                'section' => 'Social',    'words' => 'contactos solicitudes gente seguir'],
        ['title' => 'Retos',               'url' => '/retos',                 'section' => 'Social',    'words' => 'desafios competir clasificacion reto con amigos'],
        ['title' => 'Rutinas compartidas', 'url' => '/rutinas-compartidas',   'section' => 'Social',    'words' => 'copiar rutina de un amigo compartir'],
        ['title' => 'Logros',              'url' => '/logros',                'section' => 'Social',    'words' => 'medallas insignias hitos premios'],
        ['title' => 'Compartir mi semana', 'url' => '/compartir',             'section' => 'Social',    'words' => 'tarjeta imagen png instagram resumen'],
        ['title' => 'Clientes (entrenador)', 'url' => '/entrenador',          'section' => 'Social',    'words' => 'coach alumnos entrenar a otros'],
    ];

    // =================================================================
    // Pantallas
    // =================================================================

    /**
     * Índice de pantallas, tal cual.
     *
     * @return array<int, array{title:string, url:string, section:string, words:string}>
     */
    public static function screens(): array
    {
        return self::SCREENS;
    }

    /**
     * Pantallas que casan con lo escrito, mejor primero.
     *
     * Puntuación: el título que empieza por lo buscado va antes que el
     * que solo lo contiene, y este antes que el que solo casa por un
     * sinónimo. A igualdad, manda el orden del índice.
     *
     * @return array<int, array{title:string, url:string, section:string}>
     */
    public static function searchScreens(string $query, int $limit = self::PER_GROUP): array
    {
        $needle = normalize_text($query);

        if (mb_strlen($needle) < self::MIN_LENGTH) {
            return [];
        }

        $scored = [];

        foreach (self::SCREENS as $position => $screen) {
            $title = normalize_text($screen['title']);
            $words = normalize_text($screen['words']);

            $score = null;

            if (str_starts_with($title, $needle)) {
                $score = 0;
            } elseif (str_contains($title, $needle)) {
                $score = 1;
            } elseif (self::wordStartsWith($words, $needle)) {
                $score = 2;
            } elseif (str_contains($words, $needle)) {
                $score = 3;
            }

            if ($score === null) {
                continue;
            }

            $scored[] = [
                'score'    => $score,
                'position' => $position,
                'item'     => [
                    'title'   => $screen['title'],
                    'url'     => $screen['url'],
                    'section' => $screen['section'],
                ],
            ];
        }

        usort($scored, static function (array $a, array $b): int {
            return [$a['score'], $a['position']] <=> [$b['score'], $b['position']];
        });

        return array_slice(array_column($scored, 'item'), 0, max(1, $limit));
    }

    /** ¿Alguna de las palabras del texto empieza por lo buscado? */
    private static function wordStartsWith(string $haystack, string $needle): bool
    {
        foreach (explode(' ', $haystack) as $word) {
            if ($word !== '' && str_starts_with($word, $needle)) {
                return true;
            }
        }

        return false;
    }

    // =================================================================
    // Búsqueda completa (la que consume GET /api/buscar)
    // =================================================================

    /**
     * Busca en todo: pantallas, ejercicios, alimentos, recetas, rutinas,
     * plantillas y amigos. Devuelve solo los grupos con resultados.
     *
     * @return array<int, array{key:string, label:string, items:array<int, array<string, string>>}>
     */
    public static function searchAll(int $userId, string $query): array
    {
        $clean = trim($query);

        if (mb_strlen(normalize_text($clean)) < self::MIN_LENGTH) {
            return [];
        }

        $groups = [
            ['key' => 'screens',   'label' => 'Pantallas',  'items' => self::searchScreens($clean)],
            ['key' => 'exercises', 'label' => 'Ejercicios', 'items' => self::searchExercises($userId, $clean)],
            ['key' => 'foods',     'label' => 'Alimentos',  'items' => self::searchFoods($userId, $clean)],
            ['key' => 'recipes',   'label' => 'Recetas',    'items' => self::searchRecipes($userId, $clean)],
            ['key' => 'routines',  'label' => 'Rutinas',    'items' => self::searchRoutines($userId, $clean)],
            ['key' => 'templates', 'label' => 'Plantillas', 'items' => self::searchTemplates($userId, $clean)],
            ['key' => 'friends',   'label' => 'Amigos',     'items' => self::searchFriends($userId, $clean)],
        ];

        return array_values(array_filter($groups, static fn (array $g): bool => $g['items'] !== []));
    }

    /**
     * Patrón LIKE seguro: escapa los comodines de SQL para que un «%»
     * escrito por la persona no busque «todo».
     */
    private static function like(string $query): string
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($query)) . '%';
    }

    /** @return array<int, array<string, string>> */
    private static function searchExercises(int $userId, string $query): array
    {
        $rows = Database::fetchAll(
            'SELECT id, name, muscle_group FROM exercises
              WHERE (user_id IS NULL OR user_id = ?) AND name LIKE ?
              ORDER BY (user_id IS NOT NULL) DESC, name
              LIMIT ' . self::PER_GROUP,
            [$userId, self::like($query)]
        );

        return array_map(static fn (array $row): array => [
            'title'   => (string) $row['name'],
            'url'     => '/gym/ejercicios?q=' . rawurlencode((string) $row['name']),
            'section' => Exercise::MUSCLE_GROUPS[$row['muscle_group']] ?? 'Ejercicio',
        ], $rows);
    }

    /** @return array<int, array<string, string>> */
    private static function searchFoods(int $userId, string $query): array
    {
        $rows = Database::fetchAll(
            'SELECT id, name, brand, kcal_100g, user_id FROM foods
              WHERE (user_id IS NULL OR user_id = ?) AND name LIKE ?
              ORDER BY EXISTS(SELECT 1 FROM food_favorites ff WHERE ff.user_id = ? AND ff.food_id = foods.id) DESC,
                       (user_id IS NOT NULL) DESC, name
              LIMIT ' . self::PER_GROUP,
            [$userId, self::like($query), $userId]
        );

        return array_map(static fn (array $row): array => [
            'title'   => trim((string) $row['name'] . ' ' . (string) ($row['brand'] ?? '')),
            'url'     => '/nutricion/alimentos?q=' . rawurlencode((string) $row['name']),
            'section' => ($row['user_id'] === null ? 'Catálogo' : 'Tuyo')
                . ' · ' . format_number((float) $row['kcal_100g'], 0) . ' kcal/100 g',
        ], $rows);
    }

    /** @return array<int, array<string, string>> */
    private static function searchRecipes(int $userId, string $query): array
    {
        $rows = Database::fetchAll(
            'SELECT id, name FROM recipes WHERE user_id = ? AND name LIKE ? ORDER BY name LIMIT ' . self::PER_GROUP,
            [$userId, self::like($query)]
        );

        return array_map(static fn (array $row): array => [
            'title'   => (string) $row['name'],
            'url'     => '/nutricion/recetas/' . (int) $row['id'],
            'section' => 'Receta tuya',
        ], $rows);
    }

    /** @return array<int, array<string, string>> */
    private static function searchRoutines(int $userId, string $query): array
    {
        $rows = Database::fetchAll(
            'SELECT id, name, is_active FROM routines WHERE user_id = ? AND name LIKE ? ORDER BY is_active DESC, name
              LIMIT ' . self::PER_GROUP,
            [$userId, self::like($query)]
        );

        return array_map(static fn (array $row): array => [
            'title'   => (string) $row['name'],
            'url'     => '/gym/rutinas/' . (int) $row['id'],
            'section' => (int) $row['is_active'] === 1 ? 'Rutina activa' : 'Rutina guardada',
        ], $rows);
    }

    /** @return array<int, array<string, string>> */
    private static function searchTemplates(int $userId, string $query): array
    {
        $rows = Database::fetchAll(
            'SELECT id, name FROM meal_templates WHERE user_id = ? AND name LIKE ? ORDER BY name LIMIT ' . self::PER_GROUP,
            [$userId, self::like($query)]
        );

        return array_map(static fn (array $row): array => [
            'title'   => (string) $row['name'],
            'url'     => '/nutricion/plantillas',
            'section' => 'Plantilla de comida',
        ], $rows);
    }

    /** @return array<int, array<string, string>> */
    private static function searchFriends(int $userId, string $query): array
    {
        $rows = Database::fetchAll(
            'SELECT u.id, u.name, u.email
               FROM friendships f
               JOIN users u ON u.id = IF(f.requester_id = ?, f.addressee_id, f.requester_id)
              WHERE f.status = "accepted"
                AND (f.requester_id = ? OR f.addressee_id = ?)
                AND (u.name LIKE ? OR u.email LIKE ?)
              ORDER BY u.name
              LIMIT ' . self::PER_GROUP,
            [$userId, $userId, $userId, self::like($query), self::like($query)]
        );

        return array_map(static fn (array $row): array => [
            'title'   => (string) $row['name'],
            'url'     => '/amigos',
            'section' => 'Amistad',
        ], $rows);
    }
}

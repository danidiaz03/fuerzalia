<?php
/**
 * Fuerzalia - Exportación de todos los datos de un usuario.
 *
 * Genera un CSV por tabla (UTF-8 con BOM y separador «;», que es lo que
 * Excel en español abre bien a doble clic) y, si el servidor tiene la
 * extensión zip, los empaqueta con un LEEME.txt que explica cada columna.
 *
 * Los números decimales salen con coma (1.234,5 no: 1234,5) por el mismo
 * motivo: con «;» de separador, Excel en español espera la coma decimal.
 * Las fechas van como AAAA-MM-DD, que cualquier hoja de cálculo reconoce.
 *
 * Solo se exportan datos del usuario que lo pide: cada consulta filtra por
 * su user_id, y las tablas que cuelgan de otra (series, días de rutina,
 * ingredientes) llegan por JOIN desde la que sí lo tiene.
 */

declare(strict_types=1);

final class DataExportService
{
    /** Separador de columnas. */
    public const SEPARATOR = ';';

    /** Marca de orden de bytes UTF-8: sin ella Excel abre el archivo como Latin-1. */
    private const BOM = "\xEF\xBB\xBF";

    /**
     * Tablas exportables: clave del parámetro ?tabla= => archivo y descripción.
     *
     * @var array<string, array{file:string, label:string, about:string}>
     */
    public const TABLES = [
        'perfil' => [
            'file'  => 'perfil.csv',
            'label' => 'Perfil y objetivos',
            'about' => 'Tus datos de cuenta, medidas, objetivo y las calorías y macros calculados. Dos columnas: campo y valor.',
        ],
        'pesos' => [
            'file'  => 'pesos.csv',
            'label' => 'Peso corporal',
            'about' => 'Un registro por día: fecha, peso en kg, porcentaje de grasa (si lo anotaste) y notas.',
        ],
        'medidas' => [
            'file'  => 'medidas.csv',
            'label' => 'Medidas corporales',
            'about' => 'Un registro por día con lo que te mediste con la cinta: cuello, pecho, cintura, cadera, brazo, muslo y gemelo, en centímetros, y las notas.',
        ],
        'fotos' => [
            'file'  => 'fotos.csv',
            'label' => 'Fotos de progreso',
            'about' => 'El índice de tus fotos: fecha, pose, notas y el nombre del archivo dentro de la carpeta fotos/ de este ZIP. Las imágenes en sí van en esa carpeta.',
        ],
        'entrenos' => [
            'file'  => 'entrenos.csv',
            'label' => 'Entrenos',
            'about' => 'Una fila por serie: fecha, título del entreno, rutina y día, ejercicio, número de serie, kg, repeticiones, RPE, 1RM estimado (fórmula de Epley) y si fue de calentamiento. Un entreno sin series aparece con esas columnas vacías.',
        ],
        'rutinas' => [
            'file'  => 'rutinas.csv',
            'label' => 'Rutinas',
            'about' => 'Una fila por ejercicio de cada día: rutina, si está activa, día, ejercicio, series y repeticiones objetivo y descanso en segundos.',
        ],
        'comidas' => [
            'file'  => 'comidas.csv',
            'label' => 'Diario de comidas',
            'about' => 'Una fila por entrada del diario: fecha, comida (desayuno, comida, cena, snacks), alimento, gramos o raciones, kcal, proteína, hidratos y grasa tal y como se guardaron ese día, y el origen (alimento, receta, plan de dieta, foto, entrada rápida).',
        ],
        'alimentos-propios' => [
            'file'  => 'alimentos-propios.csv',
            'label' => 'Alimentos propios',
            'about' => 'Los alimentos que creaste tú, con sus valores por 100 g y la ración habitual. Los del catálogo común y los de Open Food Facts no son tuyos y no se incluyen.',
        ],
        'alimentos-favoritos' => [
            'file'  => 'alimentos-favoritos.csv',
            'label' => 'Alimentos favoritos',
            'about' => 'Los alimentos que marcaste con la estrella: nombre, marca, kcal y macros por 100 g, si es tuyo o del catálogo y cuándo lo marcaste.',
        ],
        'recetas' => [
            'file'  => 'recetas.csv',
            'label' => 'Recetas',
            'about' => 'Una fila por ingrediente: receta, raciones que salen, kcal y macros por ración, ingrediente y gramos.',
        ],
        'planes-dieta' => [
            'file'  => 'planes-dieta.csv',
            'label' => 'Planes de dieta de la IA',
            'about' => 'Una fila por comida de cada plan: plan, estado, día de la semana, comida, título, descripción, kcal y macros estimados por la IA.',
        ],
        'conversaciones-ia' => [
            'file'  => 'conversaciones-ia.csv',
            'label' => 'Conversaciones con la IA',
            'about' => 'Cada mensaje enviado o recibido del asistente: fecha, tipo (chat, plan, alternativas, foto…), quién habla, texto y modelo usado.',
        ],
    ];

    /** Nombre del archivo de descarga: fuerzalia-export-AAAA-MM-DD.zip */
    public static function fileName(string $extension): string
    {
        return 'fuerzalia-export-' . date('Y-m-d') . '.' . $extension;
    }

    /** ¿Hay soporte para empaquetar en ZIP en este servidor? */
    public static function canZip(): bool
    {
        return class_exists('ZipArchive');
    }

    /**
     * Contenido CSV de una tabla, listo para servir o meter en el ZIP.
     * Devuelve null si la clave no es una tabla exportable.
     */
    public static function csv(int $userId, string $table): ?string
    {
        if (!isset(self::TABLES[$table])) {
            return null;
        }

        return self::toCsv(self::rows($userId, $table));
    }

    /**
     * Crea el ZIP con todos los CSV y el LEEME en un archivo temporal.
     * Quien lo llama debe borrarlo (unlink) después de enviarlo.
     *
     * @return string ruta del archivo temporal
     * @throws RuntimeException si no se puede crear
     */
    public static function zip(int $userId): string
    {
        $path = tempnam(sys_get_temp_dir(), 'fuerzalia-export-');

        if ($path === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de la exportación.');
        }

        $zip = new ZipArchive();

        // tempnam ya ha creado el archivo (vacío): OVERWRITE lo reemplaza por un ZIP.
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            throw new RuntimeException('No se pudo crear el archivo ZIP de la exportación.');
        }

        foreach (self::TABLES as $key => $meta) {
            $zip->addFromString($meta['file'], (string) self::csv($userId, $key));
        }

        // Las fotos de progreso son archivos, no filas: van en su propia
        // carpeta, con el nombre que las ordena por fecha. fotos.csv hace
        // de índice.
        foreach (self::photoFiles($userId) as $name => $photo) {
            // Ojo con el nombre de la variable: $path es la ruta del ZIP
            // que devuelve este método, así que aquí va otra.
            $file = ProgressPhotoService::absolutePath((string) $photo['path'], $userId);

            if ($file !== null && is_file($file)) {
                $zip->addFile($file, 'fotos/' . $name);
            }
        }

        // La foto de perfil, si tiene (perfil-f).
        $avatar = AvatarService::absolutePath($userId);

        if ($avatar !== null) {
            $zip->addFile($avatar, 'foto-de-perfil.jpg');
        }

        $zip->addFromString('LEEME.txt', self::readme());
        $zip->close();

        return $path;
    }

    /** Texto del LEEME.txt que acompaña a los CSV. */
    public static function readme(): string
    {
        $lines = [
            'Fuerzalia - Exportación de tus datos',
            'Generada el ' . date('d/m/Y') . ' a las ' . date('H:i') . '.',
            '',
            'Cada archivo es un CSV en UTF-8 con separador «;» y coma decimal, pensado',
            'para que Excel, LibreOffice o Numbers en español lo abran a doble clic.',
            'Las fechas van como AAAA-MM-DD. Los campos vacíos significan «sin dato».',
            '',
            'ARCHIVOS',
            '',
        ];

        foreach (self::TABLES as $meta) {
            $lines[] = $meta['file'];
            $lines[] = '  ' . $meta['about'];
            $lines[] = '';
        }

        $lines[] = 'foto-de-perfil.jpg';
        $lines[] = '  Tu foto de perfil, si tienes una (recortada en cuadrado de 256 px).';
        $lines[] = '';

        $lines[] = 'QUÉ NO ESTÁ AQUÍ';
        $lines[] = '  - Tu contraseña (solo se guarda un hash irreversible) y tu clave de API';
        $lines[] = '    de la IA (cifrada; puedes verla en la consola de tu proveedor).';
        $lines[] = '  - Los alimentos del catálogo común y los de Open Food Facts: no son tuyos.';
        $lines[] = '  - Las imágenes de tus ejercicios propios: son archivos, no filas. Están en';
        $lines[] = '    Gym > Ejercicios y se descargan desde ahí. (Tus fotos de progreso sí';
        $lines[] = '    están: van en la carpeta fotos/, con fotos.csv de índice.)';
        $lines[] = '  - Tus amigos: sus datos son suyos. Las rutinas que copiaste sí son tuyas y';
        $lines[] = '    van en rutinas.csv.';
        $lines[] = '';
        $lines[] = 'Puedes pedir esta exportación cuantas veces quieras desde Perfil > Tus datos.';

        return implode("\r\n", $lines) . "\r\n";
    }

    // -----------------------------------------------------------------
    // Filas de cada tabla: la primera es la cabecera
    // -----------------------------------------------------------------

    /**
     * @return array<int, array<int, string>>
     */
    private static function rows(int $userId, string $table): array
    {
        return match ($table) {
            'perfil'            => self::profileRows($userId),
            'pesos'             => self::weightRows($userId),
            'medidas'           => self::measurementRows($userId),
            'fotos'             => self::photoRows($userId),
            'entrenos'          => self::workoutRows($userId),
            'rutinas'           => self::routineRows($userId),
            'comidas'           => self::mealRows($userId),
            'alimentos-propios' => self::foodRows($userId),
            'alimentos-favoritos' => self::favoriteFoodRows($userId),
            'recetas'          => self::recipeRows($userId),
            'planes-dieta'      => self::dietPlanRows($userId),
            'conversaciones-ia' => self::aiRows($userId),
            default             => [],
        };
    }

    /** @return array<int, array<int, string>> */
    private static function profileRows(int $userId): array
    {
        $user    = User::find($userId) ?? [];
        $profile = UserProfile::forUser($userId);
        $weight  = BodyWeight::latest($userId);

        $activity = NutritionCalculator::ACTIVITY_LABELS[$profile['activity_level'] ?? ''] ?? (string) ($profile['activity_level'] ?? '');
        $goal     = NutritionCalculator::GOAL_LABELS[$profile['goal'] ?? ''] ?? (string) ($profile['goal'] ?? '');

        return [
            ['campo', 'valor'],
            ['nombre',                (string) ($user['name'] ?? '')],
            ['email',                 (string) ($user['email'] ?? '')],
            ['fecha_alta',            self::date($user['created_at'] ?? null)],
            ['ultimo_acceso',         self::date($user['last_login_at'] ?? null)],
            ['sexo',                  ($profile['sex'] ?? 'm') === 'f' ? 'mujer' : 'hombre'],
            ['fecha_nacimiento',      self::date($profile['birth_date'] ?? null)],
            ['altura_cm',             self::num($profile['height_cm'] ?? null, 0)],
            ['peso_actual_kg',        self::num($weight['weight_kg'] ?? null, 1)],
            ['peso_medido_el',        self::date($weight['measured_on'] ?? null)],
            ['nivel_actividad',       $activity],
            ['objetivo',              $goal],
            ['metabolismo_basal_kcal', self::num($profile['tmb_kcal'] ?? null, 0)],
            ['gasto_total_kcal',      self::num($profile['tdee_kcal'] ?? null, 0)],
            ['objetivo_kcal',         self::num($profile['target_kcal'] ?? null, 0)],
            ['objetivo_proteina_g',   self::num($profile['target_protein_g'] ?? null, 0)],
            ['objetivo_hidratos_g',   self::num($profile['target_carbs_g'] ?? null, 0)],
            ['objetivo_grasa_g',      self::num($profile['target_fat_g'] ?? null, 0)],
            ['macros_ajustados_a_mano', self::bool($profile['macros_manual'] ?? 0)],
            ['alimentos_que_gustan',  (string) ($profile['likes'] ?? '')],
            ['alimentos_que_no_gustan', (string) ($profile['dislikes'] ?? '')],
            ['alergias',              (string) ($profile['allergies'] ?? '')],
            ['intolerancias',         (string) ($profile['intolerances'] ?? '')],
            ['notas',                 (string) ($profile['notes'] ?? '')],
        ];
    }

    /** @return array<int, array<int, string>> */
    private static function weightRows(int $userId): array
    {
        $rows = [['fecha', 'peso_kg', 'grasa_pct', 'notas']];

        foreach (Database::fetchAll(
            'SELECT measured_on, weight_kg, body_fat_pct, notes
             FROM body_weights WHERE user_id = ? ORDER BY measured_on ASC',
            [$userId]
        ) as $r) {
            $rows[] = [
                self::date($r['measured_on']),
                self::num($r['weight_kg'], 2),
                self::num($r['body_fat_pct'], 1),
                (string) ($r['notes'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * Medidas de la cinta métrica.
     *
     * @return array<int, array<int, string>>
     */
    private static function measurementRows(int $userId): array
    {
        $rows = [['fecha', 'cuello_cm', 'pecho_cm', 'cintura_cm', 'cadera_cm', 'brazo_cm', 'muslo_cm', 'gemelo_cm', 'notas']];

        foreach (Database::fetchAll(
            'SELECT measured_on, neck_cm, chest_cm, waist_cm, hips_cm, arm_cm, thigh_cm, calf_cm, notes
             FROM body_measurements WHERE user_id = ? ORDER BY measured_on ASC',
            [$userId]
        ) as $r) {
            $rows[] = [
                self::date($r['measured_on']),
                self::num($r['neck_cm'], 1),
                self::num($r['chest_cm'], 1),
                self::num($r['waist_cm'], 1),
                self::num($r['hips_cm'], 1),
                self::num($r['arm_cm'], 1),
                self::num($r['thigh_cm'], 1),
                self::num($r['calf_cm'], 1),
                (string) ($r['notes'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * Índice de las fotos de progreso. Los archivos van aparte, en la
     * carpeta fotos/ del ZIP (ver photoFiles()).
     *
     * @return array<int, array<int, string>>
     */
    private static function photoRows(int $userId): array
    {
        $rows = [['fecha', 'pose', 'archivo', 'notas']];

        foreach (self::photoFiles($userId) as $name => $photo) {
            $rows[] = [
                self::date($photo['taken_on']),
                ProgressPhoto::poseLabel((string) $photo['pose']),
                (string) $name,
                (string) ($photo['notes'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * Fotos del usuario con el nombre que tendrán dentro del ZIP.
     * El nombre se genera aquí (fecha + pose + número) para que se
     * entienda al abrir la carpeta, en vez del aleatorio del disco.
     *
     * @return array<string, array<string, mixed>> nombre => fila
     */
    private static function photoFiles(int $userId): array
    {
        $files = [];
        $count = 0;

        foreach (Database::fetchAll(
            'SELECT taken_on, pose, path, notes FROM progress_photos
             WHERE user_id = ? ORDER BY taken_on ASC, id ASC',
            [$userId]
        ) as $photo) {
            $count++;
            $name = sprintf(
                '%s-%s-%02d.jpg',
                (string) $photo['taken_on'],
                (string) $photo['pose'],
                $count
            );

            $files[$name] = $photo;
        }

        return $files;
    }

    /** @return array<int, array<int, string>> */
    private static function workoutRows(int $userId): array
    {
        $rows = [[
            'fecha', 'titulo', 'rutina', 'dia_rutina', 'inicio', 'fin', 'notas_entreno',
            'ejercicio', 'grupo_muscular', 'serie', 'kg', 'kg_ayuda', 'repeticiones', 'rpe', 'rm_estimado_kg', 'calentamiento', 'notas_serie',
        ]];

        // LEFT JOIN con las series: un entreno sin series también es un dato tuyo.
        $sql = 'SELECT s.session_date, s.title, s.started_at, s.finished_at, s.notes AS session_notes,
                       r.name AS routine_name, d.name AS day_name,
                       e.name AS exercise_name, e.muscle_group,
                       ws.set_number, ws.weight_kg, ws.assist_kg, ws.reps, ws.rpe, ws.estimated_1rm, ws.is_warmup,
                       ws.notes AS set_notes
                FROM workout_sessions s
                LEFT JOIN routine_days d   ON d.id = s.routine_day_id
                LEFT JOIN routines r       ON r.id = d.routine_id
                LEFT JOIN workout_sets ws  ON ws.session_id = s.id
                LEFT JOIN exercises e      ON e.id = ws.exercise_id
                WHERE s.user_id = ?
                ORDER BY s.session_date ASC, s.id ASC, ws.exercise_id ASC, ws.set_number ASC, ws.id ASC';

        foreach (Database::fetchAll($sql, [$userId]) as $r) {
            $hasSet = $r['set_number'] !== null;

            $rows[] = [
                self::date($r['session_date']),
                (string) ($r['title'] ?? ''),
                (string) ($r['routine_name'] ?? ''),
                (string) ($r['day_name'] ?? ''),
                self::datetime($r['started_at']),
                self::datetime($r['finished_at']),
                (string) ($r['session_notes'] ?? ''),
                (string) ($r['exercise_name'] ?? ''),
                $hasSet ? Exercise::groupLabel($r['muscle_group']) : '',
                $hasSet ? (string) $r['set_number'] : '',
                $hasSet ? self::num($r['weight_kg'], 2) : '',
                self::num($r['assist_kg'], 2),
                $hasSet ? (string) $r['reps'] : '',
                self::num($r['rpe'], 1),
                self::num($r['estimated_1rm'], 2),
                $hasSet ? self::bool($r['is_warmup']) : '',
                (string) ($r['set_notes'] ?? ''),
            ];
        }

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function routineRows(int $userId): array
    {
        $rows = [['rutina', 'activa', 'descripcion', 'dia', 'nombre_dia', 'orden', 'ejercicio', 'series', 'reps_min', 'reps_max', 'descanso_seg', 'notas']];

        $sql = 'SELECT r.name AS routine_name, r.is_active, r.description,
                       d.day_order, d.name AS day_name,
                       re.position, e.name AS exercise_name,
                       re.target_sets, re.target_reps_min, re.target_reps_max, re.target_rest_sec, re.notes
                FROM routines r
                LEFT JOIN routine_days d       ON d.routine_id = r.id
                LEFT JOIN routine_exercises re ON re.routine_day_id = d.id
                LEFT JOIN exercises e          ON e.id = re.exercise_id
                WHERE r.user_id = ?
                ORDER BY r.name ASC, r.id ASC, d.day_order ASC, re.position ASC';

        foreach (Database::fetchAll($sql, [$userId]) as $r) {
            $hasExercise = $r['exercise_name'] !== null;

            $rows[] = [
                (string) $r['routine_name'],
                self::bool($r['is_active']),
                (string) ($r['description'] ?? ''),
                $r['day_order'] === null ? '' : (string) $r['day_order'],
                (string) ($r['day_name'] ?? ''),
                $hasExercise ? (string) $r['position'] : '',
                (string) ($r['exercise_name'] ?? ''),
                $hasExercise ? (string) $r['target_sets'] : '',
                $hasExercise ? (string) $r['target_reps_min'] : '',
                $hasExercise ? (string) $r['target_reps_max'] : '',
                $hasExercise ? (string) $r['target_rest_sec'] : '',
                (string) ($r['notes'] ?? ''),
            ];
        }

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function mealRows(int $userId): array
    {
        $sources = [
            'manual'    => 'alimento',
            'recipe'    => 'receta',
            'diet_plan' => 'plan de dieta',
            'ai_photo'  => 'foto (IA)',
            'quick'     => 'entrada rápida',
        ];

        $rows = [['fecha', 'comida', 'alimento', 'gramos', 'raciones', 'kcal', 'proteina_g', 'hidratos_g', 'grasa_g', 'origen']];

        foreach (Database::fetchAll(
            'SELECT entry_date, meal_type, label, quantity_g, servings, kcal, protein_g, carbs_g, fat_g, source
             FROM meal_entries WHERE user_id = ?
             ORDER BY entry_date ASC, FIELD(meal_type, \'breakfast\',\'lunch\',\'dinner\',\'snack\'), id ASC',
            [$userId]
        ) as $r) {
            $rows[] = [
                self::date($r['entry_date']),
                MealEntry::mealLabel((string) $r['meal_type']),
                (string) $r['label'],
                self::num($r['quantity_g'], 1),
                self::num($r['servings'], 2),
                self::num($r['kcal'], 1),
                self::num($r['protein_g'], 1),
                self::num($r['carbs_g'], 1),
                self::num($r['fat_g'], 1),
                $sources[(string) $r['source']] ?? (string) $r['source'],
            ];
        }

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function favoriteFoodRows(int $userId): array
    {
        $rows = [['nombre', 'marca', 'kcal_100g', 'proteina_100g', 'hidratos_100g', 'grasa_100g', 'origen', 'marcado_el']];

        foreach (FoodFavorite::foodsFor($userId, FoodFavorite::MAX_PER_USER) as $r) {
            $rows[] = [
                (string) $r['name'],
                (string) ($r['brand'] ?? ''),
                self::num($r['kcal_100g'], 1),
                self::num($r['protein_100g'], 1),
                self::num($r['carbs_100g'], 1),
                self::num($r['fat_100g'], 1),
                $r['user_id'] === null ? 'catálogo' : 'tuyo',
                self::date($r['favorited_at']),
            ];
        }

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function foodRows(int $userId): array
    {
        $rows = [['nombre', 'marca', 'kcal_100g', 'proteina_100g', 'hidratos_100g', 'grasa_100g', 'fibra_100g', 'azucar_100g', 'saturadas_100g', 'sal_100g', 'racion_g', 'racion', 'creado_el']];

        foreach (Database::fetchAll(
            'SELECT * FROM foods WHERE user_id = ? ORDER BY name ASC',
            [$userId]
        ) as $r) {
            $rows[] = [
                (string) $r['name'],
                (string) ($r['brand'] ?? ''),
                self::num($r['kcal_100g'], 1),
                self::num($r['protein_100g'], 1),
                self::num($r['carbs_100g'], 1),
                self::num($r['fat_100g'], 1),
                self::num($r['fiber_100g'], 1),
                self::num($r['sugar_100g'], 1),
                self::num($r['saturated_100g'], 1),
                self::num($r['salt_100g'], 2),
                self::num($r['serving_g'], 0),
                (string) ($r['serving_label'] ?? ''),
                self::date($r['created_at']),
            ];
        }

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function recipeRows(int $userId): array
    {
        $rows = [['receta', 'raciones', 'kcal_por_racion', 'proteina_por_racion_g', 'hidratos_por_racion_g', 'grasa_por_racion_g', 'gramos_por_racion', 'instrucciones', 'ingrediente', 'gramos']];

        $sql = 'SELECT r.*, f.name AS food_name, f.brand AS food_brand, i.grams
                FROM recipes r
                LEFT JOIN recipe_items i ON i.recipe_id = r.id
                LEFT JOIN foods f        ON f.id = i.food_id
                WHERE r.user_id = ?
                ORDER BY r.name ASC, r.id ASC, i.position ASC, i.id ASC';

        foreach (Database::fetchAll($sql, [$userId]) as $r) {
            $perServing = Recipe::perServing($r);
            $ingredient = $r['food_name'] === null
                ? ''
                : Food::fullName(['name' => $r['food_name'], 'brand' => $r['food_brand']]);

            $rows[] = [
                (string) $r['name'],
                self::num($r['servings'], 2),
                self::num($perServing['kcal'], 1),
                self::num($perServing['protein_g'], 1),
                self::num($perServing['carbs_g'], 1),
                self::num($perServing['fat_g'], 1),
                self::num($perServing['grams'], 1),
                (string) ($r['instructions'] ?? ''),
                $ingredient,
                self::num($r['grams'], 1),
            ];
        }

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function dietPlanRows(int $userId): array
    {
        $states = ['draft' => 'borrador', 'active' => 'activo', 'archived' => 'archivado'];
        $rows   = [['plan', 'estado', 'creado_el', 'objetivo_kcal', 'dia', 'comida', 'titulo', 'descripcion', 'kcal', 'proteina_g', 'hidratos_g', 'grasa_g']];

        $sql = 'SELECT p.name, p.status, p.created_at, p.target_kcal,
                       m.day_number, m.meal_type, m.title, m.description, m.kcal, m.protein_g, m.carbs_g, m.fat_g
                FROM diet_plans p
                LEFT JOIN diet_plan_meals m ON m.diet_plan_id = p.id
                WHERE p.user_id = ?
                ORDER BY p.created_at ASC, p.id ASC, m.day_number ASC, m.position ASC, m.id ASC';

        foreach (Database::fetchAll($sql, [$userId]) as $r) {
            $hasMeal = $r['title'] !== null;

            $rows[] = [
                (string) $r['name'],
                $states[(string) $r['status']] ?? (string) $r['status'],
                self::date($r['created_at']),
                self::num($r['target_kcal'], 0),
                $hasMeal ? (DietPlan::DAY_NAMES[(int) $r['day_number']] ?? (string) $r['day_number']) : '',
                $hasMeal ? MealEntry::mealLabel((string) $r['meal_type']) : '',
                (string) ($r['title'] ?? ''),
                (string) ($r['description'] ?? ''),
                $hasMeal ? self::num($r['kcal'], 1) : '',
                $hasMeal ? self::num($r['protein_g'], 1) : '',
                $hasMeal ? self::num($r['carbs_g'], 1) : '',
                $hasMeal ? self::num($r['fat_g'], 1) : '',
            ];
        }

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function aiRows(int $userId): array
    {
        $types = [
            'chat'         => 'chat',
            'diet_plan'    => 'plan de dieta',
            'alternatives' => 'alternativas',
            'photo'        => 'foto de comida',
            'text_meal'    => 'comida en texto',
            'label'        => 'etiqueta nutricional',
            'routine'      => 'rutina',
            'coach'        => 'coach',
        ];

        $rows = [['fecha', 'tipo', 'conversacion', 'quien', 'mensaje', 'modelo', 'estado']];

        foreach (Database::fetchAll(
            'SELECT created_at, type, thread_id, role, content, model, status
             FROM ai_conversations WHERE user_id = ? ORDER BY created_at ASC, id ASC',
            [$userId]
        ) as $r) {
            $rows[] = [
                self::datetime($r['created_at']),
                $types[(string) $r['type']] ?? (string) $r['type'],
                (string) $r['thread_id'],
                $r['role'] === 'user' ? 'tú' : 'asistente',
                (string) $r['content'],
                (string) ($r['model'] ?? ''),
                $r['status'] === 'ok' ? 'ok' : 'error',
            ];
        }

        return $rows;
    }

    // -----------------------------------------------------------------
    // Formato
    // -----------------------------------------------------------------

    /**
     * Convierte las filas en texto CSV con fputcsv sobre php://temp.
     *
     * @param array<int, array<int, string>> $rows
     */
    private static function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new RuntimeException('No se pudo preparar el CSV.');
        }

        fwrite($handle, self::BOM);

        foreach ($rows as $row) {
            // Escape vacío: el estándar CSV solo dobla las comillas, y así
            // el resultado se abre igual en cualquier hoja de cálculo.
            fputcsv($handle, $row, self::SEPARATOR, '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /** Número con coma decimal, o cadena vacía si no hay dato. */
    private static function num(mixed $value, int $decimals): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return number_format((float) $value, $decimals, ',', '');
    }

    /** Fecha AAAA-MM-DD a partir de una fecha o fecha-hora. */
    private static function date(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return substr((string) $value, 0, 10);
    }

    /** Fecha y hora AAAA-MM-DD HH:MM. */
    private static function datetime(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return substr((string) $value, 0, 16);
    }

    private static function bool(mixed $value): string
    {
        return ((int) $value) === 1 ? 'sí' : 'no';
    }

    // =================================================================
    // Exportación grande en segundo plano (sección "infraestructura")
    // =================================================================
    //
    // Empaquetar el ZIP entero (fotos de progreso incluidas) puede tardar
    // varios segundos: en vez de hacerlo dentro de la petición web,
    // ProfileController::export() encola un trabajo 'data_export_zip' y
    // database/cron/trabajos.php lo procesa aquí. El resultado se deja en
    // storage/exports/ con un enlace de un solo uso... bueno, de 48 horas,
    // y se avisa por correo (y por aviso push, si el usuario los tiene
    // activados) en cuanto está listo.

    /** Horas que el enlace de descarga sigue siendo válido. */
    public const QUEUED_TTL_HOURS = 48;

    public static function queueDirectory(): string
    {
        return BASE_PATH . '/storage/exports';
    }

    /**
     * Genera el ZIP de un usuario para la cola y lo dedja listo para
     * descargar con un token de un solo uso.
     *
     * @return array{token: string, path: string, expires_at: string}
     */
    public static function generateForQueue(int $userId): array
    {
        $dir = self::queueDirectory();

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $token      = bin2hex(random_bytes(20));
        $tmpPath    = self::zip($userId);
        $finalPath  = $dir . '/' . $token . '.zip';
        rename($tmpPath, $finalPath);

        $expiresAt = date('Y-m-d H:i:s', time() + self::QUEUED_TTL_HOURS * 3600);

        file_put_contents(
            $dir . '/' . $token . '.json',
            json_encode(['user_id' => $userId, 'created_at' => date('Y-m-d H:i:s'), 'expires_at' => $expiresAt], JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );

        return ['token' => $token, 'path' => $finalPath, 'expires_at' => $expiresAt];
    }

    /**
     * Resuelve un token de descarga: quién la pidió, dónde está el
     * archivo y si sigue vigente. Null si el token no existe, ha
     * caducado o el nombre no tiene el formato esperado.
     *
     * @return array{user_id: int, path: string, expires_at: string}|null
     */
    public static function resolveQueuedToken(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{40}$/', $token) !== 1) {
            return null;
        }

        $dir      = self::queueDirectory();
        $manifest = $dir . '/' . $token . '.json';

        if (!is_file($manifest)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($manifest), true);

        if (!is_array($data) || !isset($data['user_id'], $data['expires_at'])) {
            return null;
        }

        if (strtotime((string) $data['expires_at']) < time()) {
            return null;
        }

        $zipPath = $dir . '/' . $token . '.zip';

        if (!is_file($zipPath)) {
            return null;
        }

        return ['user_id' => (int) $data['user_id'], 'path' => $zipPath, 'expires_at' => (string) $data['expires_at']];
    }

    /** Borra las exportaciones en cola (ZIP + manifiesto) ya caducadas. Devuelve cuántas. */
    public static function pruneExpiredQueued(): int
    {
        $dir     = self::queueDirectory();
        $removed = 0;

        foreach (glob($dir . '/*.json') ?: [] as $manifest) {
            $data = json_decode((string) file_get_contents($manifest), true);
            $token = basename($manifest, '.json');

            if (!is_array($data) || strtotime((string) ($data['expires_at'] ?? '')) < time()) {
                @unlink($manifest);
                @unlink($dir . '/' . $token . '.zip');
                $removed++;
            }
        }

        return $removed;
    }
}

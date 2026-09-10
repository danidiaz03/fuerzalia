<?php
/**
 * Fuerzalia - Diario de comidas y resúmenes.
 *
 * Igual que el registro de entrenos, funciona sin JavaScript: los
 * formularios envían POST normales y el mismo controlador responde
 * JSON cuando la petición llega por fetch.
 */

declare(strict_types=1);

final class NutritionController extends Controller
{
    protected string $activeNav = 'nutrition';

    /** GET /nutricion?fecha=AAAA-MM-DD */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $date   = $this->requestedDate();

        $profile = UserProfile::forUser($userId);
        $totals  = MealEntry::dayTotals($userId, $date);

        $this->pageTitle = 'Diario de comidas';
        $this->render('nutrition/index', [
            'date'          => $date,
            'previousDate'  => date('Y-m-d', strtotime($date . ' -1 day')),
            'nextDate'      => date('Y-m-d', strtotime($date . ' +1 day')),
            'isToday'       => $date === today(),
            'meals'         => MealEntry::forDay($userId, $date),
            'totals'        => $totals,
            'targets'       => $this->targetsFrom($profile),
            'profileReady'  => UserProfile::isComplete($profile),
            'frequentFoods' => Food::frequentFor($userId, 8),
            'recipes'       => Recipe::listForUser($userId),
        ]);
    }

    /**
     * POST /nutricion/comidas
     * Acepta un alimento (con gramos) o una receta (con raciones).
     */
    public function addEntry(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        $date = $v->date('entry_date') ?? today();
        $meal = (string) $v->value('meal_type', 'snack');

        if (!isset(MealEntry::MEAL_TYPES[$meal])) {
            $meal = 'snack';
        }

        $foodId   = $v->int('food_id');
        $recipeId = $v->int('recipe_id');

        // --- Receta ---
        if ($recipeId !== null && $recipeId > 0) {
            $recipe = Recipe::findForUser($recipeId, $userId);

            if ($recipe === null) {
                $this->respond(false, 'Esa receta no existe.', '/nutricion?fecha=' . $date);
            }

            $servings = $v->float('servings') ?? 1.0;

            if ($servings <= 0 || $servings > 50) {
                $this->respond(false, 'Las raciones deben estar entre 0,1 y 50.', '/nutricion?fecha=' . $date);
            }

            MealEntry::addRecipe($userId, $date, $meal, $recipe, $servings);
            foreach (AchievementService::check($userId, 'meal') as $achievement) { flash('success', 'Logro conseguido: ' . $achievement['title'] . '.'); }
            $this->afterChange($userId, $date, 'Receta añadida al diario.');
        }

        // --- Alimento ---
        if ($foodId === null || $foodId <= 0) {
            $this->respond(false, 'Elige un alimento o una receta.', '/nutricion?fecha=' . $date);
        }

        $food = Food::findAvailable($foodId, $userId);

        if ($food === null) {
            $this->respond(false, 'Ese alimento no está disponible.', '/nutricion?fecha=' . $date);
        }

        // Si no se indican gramos, usamos la ración del alimento o 100 g.
        $grams = $v->float('quantity_g');

        if ($grams === null || $grams <= 0) {
            $grams = (float) ($food['serving_g'] ?? 100);
        }

        if ($grams <= 0 || $grams > 20000) {
            $this->respond(false, 'La cantidad debe estar entre 0,1 y 20000 g.', '/nutricion?fecha=' . $date);
        }

        MealEntry::addFood($userId, $date, $meal, $food, $grams);
        foreach (AchievementService::check($userId, 'meal') as $achievement) { flash('success', 'Logro conseguido: ' . $achievement['title'] . '.'); }
        $this->afterChange($userId, $date, 'Añadido al diario.');
    }

    /** POST /nutricion/comidas/{id} — cambiar la cantidad */
    public function updateEntry(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $entry = MealEntry::findForUser((int) $id, $userId);

        if ($entry === null) {
            $this->respond(false, 'Esa entrada no existe.', '/nutricion');
        }

        $data     = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v        = new Validator($data);
        $quantity = $v->float('quantity');

        if ($quantity === null || $quantity <= 0) {
            $this->respond(false, 'Indica una cantidad válida.', '/nutricion?fecha=' . $entry['entry_date']);
        }

        MealEntry::updateQuantity((int) $id, $userId, $quantity);
        $this->afterChange($userId, (string) $entry['entry_date'], 'Cantidad actualizada.');
    }

    /** POST /nutricion/comidas/{id}/borrar */
    public function deleteEntry(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $entry = MealEntry::findForUser((int) $id, $userId);

        if ($entry === null) {
            $this->respond(false, 'Esa entrada no existe.', '/nutricion');
        }

        MealEntry::deleteForUser((int) $id, $userId);
        $this->afterChange($userId, (string) $entry['entry_date'], 'Entrada eliminada.');
    }

    /** POST /nutricion/copiar — repetir el menú de otro día */
    public function copyDay(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v    = new Validator($_POST);
        $to   = $v->date('entry_date') ?? today();
        $from = $v->date('from_date') ?? date('Y-m-d', strtotime($to . ' -1 day'));

        $copied = MealEntry::copyDay($userId, $from, $to);

        if ($copied === 0) {
            flash('warning', 'No había nada que copiar en ' . format_date($from) . '.');
        } else {
            flash('success', $copied . ' entradas copiadas desde ' . format_date($from) . '.');
        }

        redirect('/nutricion?fecha=' . $to);
    }

    // =================================================================
    // Foto de una comida y entradas estimadas
    // =================================================================

    /** GET /nutricion/foto?fecha=AAAA-MM-DD&comida=lunch */
    public function photoForm(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $meal = (string) input('comida', '');

        if (!isset(MealEntry::MEAL_TYPES[$meal])) {
            $meal = $this->mealTypeForNow();
        }

        // El análisis se muestra una sola vez: recargar no repite la petición.
        $analysis = Session::get('_photo_analysis');
        Session::forget('_photo_analysis');

        $this->pageTitle = 'Foto de una comida';
        $this->render('nutrition/photo', [
            'date'      => $this->requestedDate(),
            'meal'      => $meal,
            'available' => AIService::isConfigured($userId),
            'reason'    => AIService::unavailableReason($userId),
            'quota'     => AIService::quota($userId, 'photo'),
            'analysis'  => is_array($analysis) ? $analysis : null,
            'maxBytes'  => AIService::IMAGE_MAX_BYTES,
        ]);
    }

    /**
     * POST /nutricion/foto
     *
     * Con JavaScript llega un JSON con la imagen ya reducida y en base64;
     * sin él, un formulario multipart con el archivo tal cual. En ambos
     * casos el análisis se guarda en la sesión y se vuelve al formulario,
     * que lo pinta (patrón POST-Redirect-GET).
     */
    public function analyzePhoto(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $isJson = is_json_request() && $_POST === [];
        $data   = $isJson ? $this->jsonInput() : $_POST;
        $v      = new Validator($data);

        $date = $v->date('entry_date') ?? today();
        $meal = (string) $v->value('meal_type', 'lunch');

        if (!isset(MealEntry::MEAL_TYPES[$meal])) {
            $meal = 'lunch';
        }

        $hint = mb_substr($v->string('hint'), 0, 500);
        $back = '/nutricion/foto?fecha=' . $date . '&comida=' . $meal;

        $image = $isJson
            ? $this->imageFromDataUrl((string) ($data['image'] ?? ''))
            : $this->imageFromUpload('photo');

        if ($image === null) {
            $this->respond(false, $this->imageError, $back);
        }

        $result = AIService::analyzeMealPhoto($userId, $image['base64'], $image['mime'], $hint);

        if (!$result['ok']) {
            $this->respond(false, (string) $result['error'], $back);
        }

        Session::set('_photo_analysis', $result['analysis'] + ['hint' => $hint]);

        if ($isJson) {
            $this->jsonOk(['redirect' => url($back)]);
        }

        redirect($back);
    }

    /**
     * POST /nutricion/comidas/estimada
     *
     * Entradas que no corresponden a ningún alimento de la base: las que
     * detectó la IA en una foto (una fila por alimento, revisadas por el
     * usuario) y la entrada rápida tecleada a mano con sus calorías.
     * Las filas llegan como items[n][name|grams|kcal|protein_g|carbs_g|fat_g].
     */
    public function addEstimated(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v    = new Validator($_POST);
        $date = $v->date('entry_date') ?? today();
        $meal = (string) $v->value('meal_type', 'snack');

        if (!isset(MealEntry::MEAL_TYPES[$meal])) {
            $meal = 'snack';
        }

        $source = (string) $v->value('source', 'quick');
        $source = in_array($source, ['ai_photo', 'quick'], true) ? $source : 'quick';
        $back   = '/nutricion?fecha=' . $date;

        $rows = [];

        foreach ((is_array($_POST['items'] ?? null) ? $_POST['items'] : []) as $item) {
            if (!is_array($item)) {
                continue;
            }

            // En la tabla de la foto cada fila lleva una casilla para descartarla.
            if (array_key_exists('include', $item) && (string) $item['include'] !== '1') {
                continue;
            }

            $row = new Validator($item);
            $name = mb_substr($row->string('name'), 0, 180);

            if ($name === '') {
                continue;
            }

            $kcal = $row->float('kcal');

            if ($kcal === null || $kcal < 0 || $kcal > 99999) {
                $this->respond(false, "Revisa las calorías de «{$name}»: deben estar entre 0 y 99 999.", $back);
            }

            $grams = $row->float('grams');

            $rows[] = [
                'name'   => $name,
                'grams'  => ($grams !== null && $grams > 0) ? min(20000.0, $grams) : null,
                'macros' => [
                    'kcal'      => $kcal,
                    'protein_g' => max(0.0, min(9999.0, $row->float('protein_g') ?? 0.0)),
                    'carbs_g'   => max(0.0, min(9999.0, $row->float('carbs_g') ?? 0.0)),
                    'fat_g'     => max(0.0, min(9999.0, $row->float('fat_g') ?? 0.0)),
                ],
            ];

            if (count($rows) >= 20) {
                break;
            }
        }

        if ($rows === []) {
            $this->respond(false, 'No hay nada que añadir: marca al menos un alimento con sus calorías.', $back);
        }

        // Opción de guardar todo el plato como una sola línea del diario.
        if ($v->bool('as_single') && count($rows) > 1) {
            $merged = [
                'name'   => mb_substr($v->string('title') ?: 'Plato estimado por foto', 0, 180),
                'grams'  => 0.0,
                'macros' => ['kcal' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0],
            ];

            foreach ($rows as $row) {
                $merged['grams'] += (float) ($row['grams'] ?? 0);
                foreach ($merged['macros'] as $key => $value) {
                    $merged['macros'][$key] = $value + $row['macros'][$key];
                }
            }

            $merged['grams'] = $merged['grams'] > 0 ? $merged['grams'] : null;
            $rows = [$merged];
        }

        Database::transaction(static function () use ($rows, $userId, $date, $meal, $source): void {
            foreach ($rows as $row) {
                MealEntry::addEstimated($userId, $date, $meal, $row['name'], $row['grams'], $row['macros'], $source);
            }
        });

        $count = count($rows);
        flash('success', $count === 1 ? 'Añadido al diario.' : "{$count} alimentos añadidos al diario.");
        redirect($back . '#comida-' . $meal);
    }

    // -----------------------------------------------------------------
    // Lectura de la imagen
    // -----------------------------------------------------------------

    /** Motivo por el que se rechazó la última imagen. */
    private string $imageError = 'No se ha recibido ninguna imagen válida.';

    /**
     * Imagen enviada por fetch como data URL: data:image/jpeg;base64,....
     *
     * @return array{base64:string, mime:string}|null
     */
    private function imageFromDataUrl(string $dataUrl): ?array
    {
        if (preg_match('#^data:(image/[a-z0-9.+-]+);base64,(.+)$#is', trim($dataUrl), $m) !== 1) {
            $this->imageError = 'La imagen no llegó en un formato reconocible.';

            return null;
        }

        return $this->validatedImage(base64_decode($m[2], true));
    }

    /**
     * Imagen subida con un formulario multipart normal (sin JavaScript).
     *
     * @return array{base64:string, mime:string}|null
     */
    private function imageFromUpload(string $field): ?array
    {
        $file = $_FILES[$field] ?? null;

        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $this->imageError = 'Haz o elige una foto primero.';

            return null;
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            $this->imageError = in_array((int) $file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'La foto pesa demasiado para este servidor. Prueba con una más pequeña o activa JavaScript, que la reduce antes de subirla.'
                : 'No se pudo subir la foto. Inténtalo de nuevo.';

            return null;
        }

        if (!is_uploaded_file((string) $file['tmp_name'])) {
            $this->imageError = 'La subida no es válida.';

            return null;
        }

        return $this->validatedImage(file_get_contents((string) $file['tmp_name']));
    }

    /**
     * Comprueba que los bytes son una imagen admitida y no demasiado grande.
     * El tipo se deduce del contenido, no del nombre ni de lo que diga el
     * navegador: así no se cuela nada que no sea una imagen.
     *
     * @return array{base64:string, mime:string}|null
     */
    private function validatedImage(string|false $bytes): ?array
    {
        if ($bytes === false || $bytes === '') {
            $this->imageError = 'La imagen llegó vacía.';

            return null;
        }

        if (strlen($bytes) > AIService::IMAGE_MAX_BYTES) {
            $this->imageError = 'La imagen pesa más de 3 MB. Reduce su tamaño antes de subirla.';

            return null;
        }

        $info = @getimagesizefromstring($bytes);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';

        if (!in_array($mime, AIService::IMAGE_TYPES, true)) {
            $this->imageError = 'Formato no admitido. Usa JPG, PNG o WebP.';

            return null;
        }

        return ['base64' => base64_encode($bytes), 'mime' => $mime];
    }

    /** Comida que toca según la hora, para preseleccionarla. */
    private function mealTypeForNow(): string
    {
        $hour = (int) date('G');

        return match (true) {
            $hour < 11  => 'breakfast',
            $hour < 16  => 'lunch',
            $hour < 20  => 'snack',
            default     => 'dinner',
        };
    }

    /** GET /nutricion/semana */
    public function week(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $profile = UserProfile::forUser($userId);
        $from    = date('Y-m-d', strtotime('-6 days'));

        $this->pageTitle = 'Resumen semanal';
        $this->render('nutrition/week', [
            'from'    => $from,
            'to'      => today(),
            'rows'    => MealEntry::totalsBetween($userId, $from, today()),
            'average' => MealEntry::averageLastDays($userId, 7),
            'targets' => $this->targetsFrom($profile),
        ]);
    }

    // =================================================================
    // Endpoints JSON
    // =================================================================

    /** GET /api/nutricion/resumen?fecha= */
    public function daySummary(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $date   = $this->requestedDate();

        $this->jsonOk([
            'date'    => $date,
            'totals'  => MealEntry::dayTotals($userId, $date),
            'targets' => $this->targetsFrom(UserProfile::forUser($userId)),
            'meals'   => MealEntry::forDay($userId, $date),
        ]);
    }

    /** GET /api/nutricion/stats/semana?dias= */
    public function weekStats(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $days = (int) input('dias', 14);
        $days = max(7, min(90, $days));
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $rows = MealEntry::totalsBetween($userId, $from, today());

        // Rellenamos los días sin registros con cero para que la gráfica no mienta.
        $byDate = [];
        foreach ($rows as $row) {
            $byDate[(string) $row['entry_date']] = $row;
        }

        $labels  = [];
        $kcal    = [];
        $protein = [];
        $carbs   = [];
        $fat     = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date     = date('Y-m-d', strtotime('-' . $i . ' days'));
            $row      = $byDate[$date] ?? null;
            $labels[] = $date;
            $kcal[]    = $row === null ? 0 : round((float) $row['kcal'], 1);
            $protein[] = $row === null ? 0 : round((float) $row['protein_g'], 1);
            $carbs[]   = $row === null ? 0 : round((float) $row['carbs_g'], 1);
            $fat[]     = $row === null ? 0 : round((float) $row['fat_g'], 1);
        }

        $targets = $this->targetsFrom(UserProfile::forUser($userId));

        $this->jsonOk([
            'labels' => $labels,
            'series' => [
                'kcal'    => $kcal,
                'protein' => $protein,
                'carbs'   => $carbs,
                'fat'     => $fat,
            ],
            'target_kcal' => $targets['kcal'],
        ]);
    }

    // =================================================================
    // Utilidades internas
    // =================================================================

    /**
     * Objetivos diarios del perfil, con 0 si aún no están calculados.
     *
     * @param array<string, mixed> $profile
     * @return array{kcal:int, protein:int, carbs:int, fat:int}
     */
    private function targetsFrom(array $profile): array
    {
        return [
            'kcal'    => (int) ($profile['target_kcal'] ?? 0),
            'protein' => (int) ($profile['target_protein_g'] ?? 0),
            'carbs'   => (int) ($profile['target_carbs_g'] ?? 0),
            'fat'     => (int) ($profile['target_fat_g'] ?? 0),
        ];
    }

    /** Fecha pedida por el usuario, validada y nunca en el futuro lejano. */
    private function requestedDate(): string
    {
        $raw = (string) input('fecha', '');

        if ($raw === '') {
            return today();
        }

        $dt = DateTime::createFromFormat('Y-m-d', $raw);

        if ($dt === false || $dt->format('Y-m-d') !== $raw) {
            return today();
        }

        // Permitimos planificar hasta 7 días vista, no más.
        $limit = date('Y-m-d', strtotime('+7 days'));

        return $raw > $limit ? today() : $raw;
    }

    /**
     * Respuesta tras modificar el diario: JSON con los totales nuevos
     * para fetch, o redirección con mensaje para un formulario normal.
     */
    private function afterChange(int $userId, string $date, string $message): never
    {
        if (is_json_request()) {
            $this->jsonOk([
                'message' => $message,
                'totals'  => MealEntry::dayTotals($userId, $date),
                'meals'   => MealEntry::forDay($userId, $date),
            ]);
        }

        flash('success', $message);
        redirect('/nutricion?fecha=' . $date);
    }

    /**
     * Error o aviso, en el formato que corresponda.
     */
    private function respond(bool $ok, string $message, string $fallbackUrl): never
    {
        if (is_json_request()) {
            $ok ? $this->jsonOk(['message' => $message]) : $this->jsonError($message, 422);
        }

        flash($ok ? 'success' : 'error', $message);
        redirect($fallbackUrl);
    }
}

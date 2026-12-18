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
    use ReadsImageInput;

    protected string $activeNav = 'nutrition';

    /** GET /nutricion?fecha=AAAA-MM-DD */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $date   = $this->requestedDate();

        // comer-mejor: el plan de hoy se vuelca solo la primera vez que
        // se entra en el día (el cron hace lo mismo de madrugada).
        MealPlanService::preloadToday($userId);

        $profile = UserProfile::forUser($userId);
        $totals  = MealEntry::dayTotals($userId, $date);
        $isToday = $date === today();

        // Comida que toca a esta hora: es la que lleva el bloque
        // «Sueles tomar a esta hora». En un día pasado no tiene sentido.
        $suggestedMeal = $isToday ? $this->mealTypeForNow() : null;
        $user    = Auth::user() ?? [];

        $this->pageTitle = 'Diario de comidas';
        $this->render('nutrition/index', [
            'date'          => $date,
            'previousDate'  => date('Y-m-d', strtotime($date . ' -1 day')),
            'nextDate'      => date('Y-m-d', strtotime($date . ' +1 day')),
            'isToday'       => $isToday,
            'meals'         => MealEntry::forDay($userId, $date),
            'totals'        => $totals,
            'targets'       => $this->targetsFrom($profile),
            'profileReady'  => UserProfile::isComplete($profile),
            'frequentFoods' => Food::frequentFor($userId, 8),
            // Estrella: favoritos primero en la hoja de añadir.
            'favoriteFoods' => FoodFavorite::foodsFor($userId, 30),
            'favoriteIds'   => FoodFavorite::idSetFor($userId),
            'recipes'       => Recipe::listForUser($userId),
            'templates'     => MealTemplate::listForUser($userId),
            'advice'        => NutrientAdvice::forDay($totals, $isToday),
            'suggestedMeal' => $suggestedMeal,
            'suggestions'   => $suggestedMeal === null
                ? []
                : MealEntry::frequentForMeal($userId, $suggestedMeal, 6),
            'water'         => WaterLog::summaryFor($userId, $date, (int) ($user['water_goal_ml'] ?? 2000)),
            'waterEditable' => $date === today(),

            // --- comer-mejor ---
            // Porciones reales de los alimentos que se ofrecen de un toque,
            // el presupuesto semanal (si está activado) y lo registrado de
            // cafeína y alcohol.
            'portions'      => FoodPortion::forFoods(array_map(
                static fn (array $food): int => (int) $food['id'],
                Food::frequentFor($userId, 8)
            )),
            'budget'        => WeeklyBudgetService::forUser($userId, $date),
            'stimulants'    => StimulantLog::forDay($userId, $date),
            'planned'       => MealEntry::plannedCount($userId, $date),
            'dayStrip'      => $this->dayStrip($userId, $date, (int) ($this->targetsFrom($profile)['kcal'] ?? 0)),
            // «Repetir un menú»: los tres días anteriores, con lo que se comió.
            'recentDays'    => $this->recentDays($userId, $date),
        ]);
    }

    // =================================================================
    // Agua
    // =================================================================

    /** POST /nutricion/agua */
    public function addWater(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);
        $ml   = $v->int('ml');

        if ($ml === null || !in_array($ml, WaterLog::QUICK_AMOUNTS, true)) {
            $this->waterResponse(false, 'Cantidad de agua no válida.', $userId);
        }

        WaterLog::add($userId, today(), $ml);

        $this->waterResponse(true, $ml . ' ml añadidos.', $userId);
    }

    /** POST /nutricion/agua/deshacer */
    public function undoWater(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $removed = WaterLog::undoLast($userId, today());

        if ($removed === null) {
            $this->waterResponse(false, 'No hay nada que deshacer hoy.', $userId);
        }

        $this->waterResponse(true, 'Último registro deshecho (' . $removed . ' ml).', $userId);
    }

    /** Respuesta común de los dos endpoints de agua: JSON con el resumen o redirección con flash. */
    private function waterResponse(bool $ok, string $message, int $userId): never
    {
        if (is_json_request()) {
            if (!$ok) {
                $this->jsonError($message, 422);
            }

            $user = User::find($userId) ?? [];

            $this->jsonOk([
                'message' => $message,
                'water'   => WaterLog::summaryFor($userId, today(), (int) ($user['water_goal_ml'] ?? 2000)),
            ]);
        }

        flash($ok ? 'success' : 'error', $message);
        redirect('/nutricion');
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

            // comer-mejor: si había una tanda cocinada, se le descuentan raciones.
            $discounted = RecipeBatch::consume($recipeId, $userId, $servings);

            foreach (AchievementService::check($userId, 'meal') as $achievement) { flash('success', 'Logro conseguido: ' . $achievement['title'] . '.'); }
            $this->afterChange(
                $userId,
                $date,
                $discounted > 0
                    ? 'Receta añadida al diario y descontada de lo que tenías cocinado.'
                    : 'Receta añadida al diario.'
            );
        }

        // --- Alimento ---
        if ($foodId === null || $foodId <= 0) {
            $this->respond(false, 'Elige un alimento o una receta.', '/nutricion?fecha=' . $date);
        }

        $food = Food::findAvailable($foodId, $userId);

        if ($food === null) {
            $this->respond(false, 'Ese alimento no está disponible.', '/nutricion?fecha=' . $date);
        }

        // comer-mejor: se puede pedir la cantidad «en porciones» («2 ×
        // 1 rebanada»). Por dentro todo sigue siendo gramos.
        $portionLabel = null;
        $portionUnits = null;
        $portionId    = $v->int('portion_id');

        if ($portionId !== null && $portionId > 0) {
            $portion = FoodPortion::findForFood($portionId, (int) $food['id'], $userId);

            if ($portion === null) {
                $this->respond(false, 'Esa porción no existe para ese alimento.', '/nutricion?fecha=' . $date);
            }

            $units = $v->float('portion_units') ?? 1.0;

            if ($units <= 0 || $units > 100) {
                $this->respond(false, 'Indica cuántas porciones (entre 0,1 y 100).', '/nutricion?fecha=' . $date);
            }

            $grams        = FoodPortion::toGrams((float) $portion['grams'], $units);
            $portionLabel = (string) $portion['label'];
            $portionUnits = $units;
        } else {
            // Si no se indican gramos, usamos la ración del alimento o 100 g.
            $grams = $v->float('quantity_g');

            if ($grams === null || $grams <= 0) {
                $grams = (float) ($food['serving_g'] ?? 100);
            }
        }

        if ($grams <= 0 || $grams > 20000) {
            $this->respond(false, 'La cantidad debe estar entre 0,1 y 20000 g.', '/nutricion?fecha=' . $date);
        }

        $entryId = MealEntry::addFood($userId, $date, $meal, $food, $grams);

        if ($portionLabel !== null) {
            MealEntry::setPortion($entryId, $portionLabel, $portionUnits);
        }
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

        // Rediseño: la hoja de editar también mueve la entrada a otra comida.
        $meal  = (string) $v->value('meal_type', '');
        $moved = isset(MealEntry::MEAL_TYPES[$meal]) && $meal !== (string) $entry['meal_type'];

        if (($quantity === null || $quantity <= 0) && !$moved) {
            $this->respond(false, 'Indica una cantidad válida.', '/nutricion?fecha=' . $entry['entry_date']);
        }

        if ($quantity !== null && $quantity > 0) {
            MealEntry::updateQuantity((int) $id, $userId, $quantity);
        }

        if ($moved) {
            Database::update('meal_entries', ['meal_type' => $meal], ['id' => (int) $id, 'user_id' => $userId]);
        }

        // comer-mejor: tocar la cantidad de algo planificado es darlo por comido.
        MealEntry::confirmPlanned((int) $id, $userId);

        $this->afterChange($userId, (string) $entry['entry_date'], $moved ? 'Movido a ' . mb_strtolower(MealEntry::MEAL_TYPES[$meal]) . '.' : 'Cantidad actualizada.');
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

        // Sin confirmación previa: en su lugar, «Deshacer» durante un rato.
        UndoService::remember('meal_entries', $entry);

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

        $fromText = is_array($analysis) && ($analysis['kind'] ?? 'photo') === 'text';

        $this->pageTitle = $fromText ? 'Comida descrita con palabras' : 'Foto de una comida';
        $this->render('nutrition/photo', [
            'date'      => $this->requestedDate(),
            'meal'      => $meal,
            'available' => AIService::isConfigured($userId),
            'reason'    => AIService::unavailableReason($userId),
            'quota'     => AIService::quota($userId, 'photo'),
            'textQuota' => AIService::quota($userId, 'text_meal'),
            'analysis'  => is_array($analysis) ? $analysis : null,
            'maxBytes'  => AIService::IMAGE_MAX_BYTES,
            'textMax'   => AIService::TEXT_MEAL_MAX_CHARS,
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

        Session::set('_photo_analysis', $result['analysis'] + ['kind' => 'photo', 'hint' => $hint]);

        if ($isJson) {
            $this->jsonOk(['redirect' => url($back)]);
        }

        redirect($back);
    }

    /**
     * POST /nutricion/texto
     *
     * La misma idea que la foto, pero con una descripción escrita («dos
     * huevos, una tostada con aceite y un café con leche»). El resultado
     * tiene la misma forma y se revisa en la misma tabla, así que se guarda
     * bajo la misma clave de sesión, marcado con kind = 'text' y el texto
     * original para poder mostrarlo.
     */
    public function analyzeText(): void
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

        // Si algo falla se vuelve al formulario de texto (por eso el ancla);
        // con el análisis hecho la página solo muestra la tabla de revisión
        // y ese ancla ya no existe, así que ahí se vuelve sin él.
        $target = '/nutricion/foto?fecha=' . $date . '&comida=' . $meal;
        $back   = $target . '#texto';

        // Se admiten saltos de línea (una lista, por ejemplo); el resto de
        // caracteres de control los quita Validator::string().
        $text = trim((string) preg_replace('/\R{3,}/u', "\n\n", $v->string('text')));

        if (mb_strlen($text) < AIService::TEXT_MEAL_MIN_CHARS) {
            $this->failText($text, 'Describe qué has comido con un poco más de detalle (al menos ' . AIService::TEXT_MEAL_MIN_CHARS . ' caracteres).', $back);
        }

        if (mb_strlen($text) > AIService::TEXT_MEAL_MAX_CHARS) {
            $this->failText($text, 'La descripción es demasiado larga: como mucho ' . AIService::TEXT_MEAL_MAX_CHARS . ' caracteres.', $back);
        }

        $result = AIService::analyzeMealText($userId, $text);

        if (!$result['ok']) {
            $this->failText($text, (string) $result['error'], $back);
        }

        Session::set('_photo_analysis', $result['analysis'] + ['kind' => 'text', 'text' => $text]);

        if ($isJson) {
            $this->jsonOk(['redirect' => url($target)]);
        }

        redirect($target);
    }

    /**
     * Error al analizar una descripción escrita. Además del mensaje, se
     * devuelve el texto tecleado como «dato antiguo» para que el formulario
     * no aparezca vacío al volver: escribirlo otra vez sería un fastidio.
     */
    private function failText(string $text, string $message, string $fallbackUrl): never
    {
        Session::setOldInput(['text' => $text]);

        $this->respond(false, $message, $fallbackUrl);
    }

    /**
     * POST /nutricion/comidas/estimada
     *
     * Entradas que no corresponden a ningún alimento de la base: las que
     * estimó la IA a partir de una foto o de una descripción en texto (una
     * fila por alimento, revisadas por el usuario) y la entrada rápida
     * tecleada a mano con sus calorías.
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
        $source = in_array($source, ['ai_photo', 'ai_text', 'quick'], true) ? $source : 'quick';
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
            $defaultTitle = $source === 'ai_text' ? 'Plato estimado por texto' : 'Plato estimado por foto';
            $merged = [
                'name'   => mb_substr($v->string('title') ?: $defaultTitle, 0, 180),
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

    /** Comida que toca según la hora, para preseleccionarla. */
    private function mealTypeForNow(): string
    {
        return MealEntry::mealTypeForHour((int) date('G'));
    }

    /** GET /nutricion/semana */
    public function week(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $profile = UserProfile::forUser($userId);

        // Rediseño: la semana de lunes a domingo, con flechas para ir atrás.
        // ?semana=-1 es la anterior; nunca se pasa de la de hoy.
        $offset = min(0, max(-104, (int) input('semana', 0)));
        $monday = date('Y-m-d', strtotime('monday this week ' . $offset . ' weeks'));
        $sunday = date('Y-m-d', strtotime($monday . ' +6 days'));
        $from   = $monday;
        $to     = min($sunday, today());

        $water = [];
        foreach (Database::fetchAll(
            'SELECT log_date, SUM(ml) AS ml FROM water_logs
             WHERE user_id = ? AND log_date BETWEEN ? AND ? GROUP BY log_date',
            [$userId, $from, $to]
        ) as $waterRow) {
            $water[(string) $waterRow['log_date']] = (int) $waterRow['ml'];
        }

        $this->pageTitle = 'Tu semana';
        $this->render('nutrition/week', [
            'from'    => $from,
            'to'      => $to,
            'monday'  => $monday,
            'offset'  => $offset,
            'rows'    => MealEntry::totalsBetween($userId, $from, $to),
            'average' => MealEntry::averageLastDays($userId, 7),
            'targets' => $this->targetsFrom($profile),
            'water'   => $water,
            'waterGoal' => (int) ($user['water_goal_ml'] ?? 2000),

            // --- comer-mejor ---
            'budget'     => $offset === 0 ? WeeklyBudgetService::forUser($userId) : null,
            'stimulants' => StimulantLog::totalsBetween($userId, $from, $to),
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

    /**
     * GET /api/nutricion/sugerencias?tipo=breakfast|lunch|dinner|snack
     *
     * Lo que el usuario suele tomar en esa comida (los 6 más repetidos de
     * los últimos 60 días) con la cantidad habitual. Sin «tipo» se usa la
     * comida que toca según la hora.
     */
    public function suggestions(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $meal = (string) input('tipo', '');

        if (!isset(MealEntry::MEAL_TYPES[$meal])) {
            $meal = $this->mealTypeForNow();
        }

        $this->jsonOk([
            'meal_type'  => $meal,
            'meal_label' => MealEntry::mealLabel($meal),
            'items'      => MealEntry::frequentForMeal($userId, $meal, 6),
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

    /**
     * La semana (de lunes a domingo) del día que se mira, para la tira de
     * días de arriba: cada día con sus calorías frente al objetivo, y la
     * semana anterior y siguiente para las flechas.
     *
     * @return array{days: array<int, array<string, mixed>>, prevWeek: string, nextWeek: ?string}
     */
    private function dayStrip(int $userId, string $date, int $kcalTarget): array
    {
        $monday = date('Y-m-d', strtotime($date . ' -' . ((int) date('N', strtotime($date)) - 1) . ' days'));
        $sunday = date('Y-m-d', strtotime($monday . ' +6 days'));
        $limit  = date('Y-m-d', strtotime('+7 days'));

        $kcalByDay = [];
        foreach (MealEntry::totalsBetween($userId, $monday, $sunday) as $row) {
            $kcalByDay[(string) $row['entry_date']] = (float) $row['kcal'];
        }

        $letters = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
        $days    = [];
        for ($i = 0; $i < 7; $i++) {
            $day  = date('Y-m-d', strtotime($monday . ' +' . $i . ' days'));
            $kcal = $kcalByDay[$day] ?? 0.0;
            $days[] = [
                'date'     => $day,
                'letter'   => $letters[$i],
                'number'   => (int) date('j', strtotime($day)),
                'kcal'     => (int) round($kcal),
                'pct'      => $kcalTarget > 0 ? (int) min(100, round($kcal / $kcalTarget * 100)) : ($kcal > 0 ? 100 : 0),
                'selected' => $day === $date,
                'today'    => $day === today(),
                'disabled' => $day > $limit,
            ];
        }

        $nextMonday = date('Y-m-d', strtotime($monday . ' +7 days'));

        return [
            'days'     => $days,
            'prevWeek' => date('Y-m-d', strtotime($date . ' -7 days')),
            'nextWeek' => $nextMonday <= $limit ? min($limit, date('Y-m-d', strtotime($date . ' +7 days'))) : null,
        ];
    }

    /**
     * Los tres días anteriores al que se mira, con sus calorías, para
     * elegir de un toque cuál copiar en «Repetir un menú».
     *
     * @return array<int, array{date:string, kcal:int}>
     */
    private function recentDays(int $userId, string $date): array
    {
        $from = date('Y-m-d', strtotime($date . ' -3 days'));
        $to   = date('Y-m-d', strtotime($date . ' -1 day'));

        $kcalByDay = [];
        foreach (MealEntry::totalsBetween($userId, $from, $to) as $row) {
            $kcalByDay[(string) $row['entry_date']] = (int) round((float) $row['kcal']);
        }

        $days = [];
        for ($i = 1; $i <= 3; $i++) {
            $day    = date('Y-m-d', strtotime($date . ' -' . $i . ' days'));
            $days[] = ['date' => $day, 'kcal' => $kcalByDay[$day] ?? 0];
        }

        return $days;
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

    // =================================================================
    // comer-mejor: entradas planificadas y comida estimada
    // =================================================================

    /**
     * POST /nutricion/comidas/{id}/comido
     *
     * «Lo he comido»: una entrada que venía del planificador pasa a
     * contar de verdad. Si es una receta, además se descuentan raciones
     * de lo que hubiera cocinado.
     */
    public function confirmEntry(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $entry = MealEntry::findForUser((int) $id, $userId);

        if ($entry === null) {
            $this->respond(false, 'Esa entrada no existe.', '/nutricion');
        }

        $result = MealEntry::confirmPlanned((int) $id, $userId);

        if (!$result['ok']) {
            $this->respond(false, 'Esa entrada ya contaba en el día.', '/nutricion?fecha=' . $entry['entry_date']);
        }

        $this->afterChange(
            $userId,
            (string) $entry['entry_date'],
            $result['discounted'] > 0
                ? 'Anotado. Descontado de lo que tenías cocinado.'
                : 'Anotado: ya cuenta en el día.'
        );
    }

    /**
     * POST /nutricion/comidas/planificadas/borrar
     *
     * Quita de golpe todo lo planificado de un día que al final no se ha
     * comido, para no ir borrando entrada a entrada.
     */
    public function discardPlanned(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v    = new Validator($_POST);
        $date = $v->date('entry_date') ?? today();

        $removed = MealEntry::discardPlanned($userId, $date);

        flash($removed > 0 ? 'success' : 'warning', $removed > 0
            ? $removed . ' entradas planificadas quitadas del día.'
            : 'No quedaba nada planificado ese día.');

        redirect('/nutricion?fecha=' . $date);
    }

    /**
     * POST /nutricion/comidas/estimacion
     *
     * Comida estimada: un plato de restaurante con UN solo número (las
     * calorías) y, si se sabe, la proteína. Queda marcado como
     * «estimación» para que se distinga de lo pesado.
     */
    public function addEstimate(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        $date = $v->date('entry_date') ?? today();
        $meal = (string) $v->value('meal_type', 'lunch');
        $back = '/nutricion?fecha=' . $date;

        if (!isset(MealEntry::MEAL_TYPES[$meal])) {
            $meal = $this->mealTypeForNow();
        }

        $kcal = $v->float('kcal');

        if ($kcal === null || $kcal <= 0 || $kcal > 99999) {
            $this->respond(false, 'Escribe las calorías que calculas, entre 1 y 99 999.', $back);
        }

        $protein = $v->float('protein_g');
        $protein = ($protein === null || $protein < 0) ? 0.0 : min(9999.0, $protein);

        $label = mb_substr($v->string('label'), 0, 180);

        if ($label === '') {
            $label = 'Comida estimada';
        }

        MealEntry::addEstimated($userId, $date, $meal, $label, null, [
            'kcal'      => $kcal,
            'protein_g' => $protein,
            'carbs_g'   => 0.0,
            'fat_g'     => 0.0,
        ], 'estimate');

        $this->afterChange($userId, $date, 'Apuntado como estimación. Ya cuenta en el día.');
    }
}

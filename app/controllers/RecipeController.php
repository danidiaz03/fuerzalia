<?php
/**
 * Fuerzalia - Recetas propias.
 */

declare(strict_types=1);

final class RecipeController extends Controller
{
    protected string $activeNav = 'nutrition';

    /** Cuántos ingredientes admite el buscador «¿Qué tienes en la nevera?». */
    private const MAX_INGREDIENTS = 20;

    /** GET /nutricion/recetas?tengo=huevo,arroz */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $ingredients = self::parseIngredients((string) input('tengo', ''));
        $matches     = $ingredients === [] ? [] : Recipe::matchByIngredients($userId, $ingredients, 10);

        // Las ideas de la IA se muestran una sola vez: recargar no repite
        // la petición (mismo patrón que la foto de una comida).
        $ideas = Session::get('_recipe_ideas');
        Session::forget('_recipe_ideas');

        $profile = UserProfile::forUser($userId);

        $this->pageTitle = 'Mis recetas';
        $this->render('nutrition/recipes', [
            // comer-mejor: raciones que quedan de cada tanda cocinada.
            'batches'     => RecipeBatch::summaryFor($userId),
            'today'       => today(),
            'recipes'     => Recipe::listForUser($userId),
            'ingredients' => $ingredients,
            'matches'     => $matches,
            'ideas'       => is_array($ideas) ? $ideas : null,
            'goal'        => (string) ($profile['goal'] ?? 'maintain'),
            'aiAvailable' => AIService::isConfigured($userId),
            'aiReason'    => AIService::unavailableReason($userId),
            'aiQuota'     => AIService::quota($userId, 'recipes'),
            'mealTypes'   => MealEntry::MEAL_TYPES,
            'today'       => today(),
            'defaultMeal' => MealEntry::mealTypeForHour((int) date('G')),
        ]);
    }

    /**
     * POST /nutricion/recetas/ideas
     *
     * «Pedir ideas a la IA» con los ingredientes que hay en casa. El
     * resultado se guarda en la sesión y se vuelve al listado, que lo
     * pinta con un botón para guardar cada propuesta (POST-Redirect-GET).
     */
    public function aiIdeas(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $raw         = (string) input('tengo', '');
        $ingredients = self::parseIngredients($raw);
        $back        = '/nutricion/recetas?tengo=' . rawurlencode(implode(', ', $ingredients));

        if ($ingredients === []) {
            flash('error', 'Escribe antes qué tienes en la nevera.');
            redirect('/nutricion/recetas');
        }

        $profile = UserProfile::forUser($userId);
        $result  = AIService::suggestRecipes($userId, $ingredients, (string) ($profile['goal'] ?? 'maintain'));

        if (!$result['ok']) {
            flash('error', (string) $result['error']);
            redirect($back);
        }

        Session::set('_recipe_ideas', $result['recipes']);
        redirect($back . '#ideas');
    }

    /**
     * POST /nutricion/recetas/guardar-idea
     *
     * Guarda una de las propuestas como receta propia. La propuesta viaja
     * en el formulario en JSON (campo oculto «idea»), no en la sesión:
     * así se puede guardar más de una sin volver a pedirlas.
     */
    public function saveIdea(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $decoded = json_decode((string) ($_POST['idea'] ?? ''), true);

        if (!is_array($decoded)) {
            flash('error', 'No se ha podido leer la receta propuesta. Vuelve a pedir ideas.');
            redirect('/nutricion/recetas');
        }

        // Se revalida con el mismo parser que la respuesta de la IA: lo
        // que llega del navegador nunca se guarda tal cual.
        $parsed = AIService::parseRecipeIdeasJson((string) json_encode(['recipes' => [$decoded]]));

        if ($parsed === null) {
            flash('error', 'Esa receta no tiene ingredientes utilizables, así que no se ha guardado.');
            redirect('/nutricion/recetas');
        }

        $recipeId = Recipe::createFromSuggestion($userId, $parsed[0]);

        flash('success', 'Receta guardada. Revisa los ingredientes: las cantidades y los valores son una estimación de la IA.');
        redirect('/nutricion/recetas/' . $recipeId);
    }

    /**
     * Convierte lo que escribe el usuario («huevo, arroz; pollo») en una
     * lista limpia de ingredientes, sin repetidos ni cadenas vacías.
     *
     * @return array<int, string>
     */
    private static function parseIngredients(string $raw): array
    {
        $parts  = preg_split('/[,;\n]+/u', mb_substr($raw, 0, 500)) ?: [];
        $clean  = [];
        $seen   = [];

        foreach ($parts as $part) {
            $name = mb_substr(trim($part), 0, 60);

            if ($name === '') {
                continue;
            }

            $key = normalize_text($name);

            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $clean[]    = $name;

            if (count($clean) >= self::MAX_INGREDIENTS) {
                break;
            }
        }

        return $clean;
    }

    /** POST /nutricion/recetas — crear */
    public function store(): void
    {
        $user = $this->requireAuth();

        $v = new Validator($_POST);
        $v->required('name', 'Ponle un nombre a la receta.')->maxLength('name', 180);
        $v->required('servings', 'Indica en cuántas raciones sale.')
          ->numericBetween('servings', 0.25, 99);
        $v->maxLength('instructions', 5000);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/nutricion/recetas');
        }

        $id = Recipe::createFor(
            (int) $user['id'],
            $v->string('name'),
            (float) $v->float('servings'),
            $v->string('instructions') ?: null
        );

        flash('success', 'Receta creada. Añádele ingredientes.');
        redirect('/nutricion/recetas/' . $id);
    }

    /** GET /nutricion/recetas/{id} — editor */
    public function show(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $recipe = Recipe::withItems((int) $id, $userId);

        if ($recipe === null) {
            flash('error', 'Esa receta no existe.');
            redirect('/nutricion/recetas');
        }

        $this->pageTitle = $recipe['name'];
        $this->render('nutrition/recipe-edit', [
            'recipe'        => $recipe,
            'frequentFoods' => Food::frequentFor($userId, 10),
        ]);
    }

    /** POST /nutricion/recetas/{id} — renombrar y cambiar raciones */
    public function update(string $id): void
    {
        $user     = $this->requireAuth();
        $userId   = (int) $user['id'];
        $recipeId = (int) $id;

        if (Recipe::findForUser($recipeId, $userId) === null) {
            flash('error', 'Esa receta no existe.');
            redirect('/nutricion/recetas');
        }

        $v = new Validator($_POST);
        $v->required('name')->maxLength('name', 180);
        $v->required('servings')->numericBetween('servings', 0.25, 99);
        $v->maxLength('instructions', 5000);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/nutricion/recetas/' . $recipeId);
        }

        Recipe::updateForUser($recipeId, $userId, [
            'name'         => $v->string('name'),
            'servings'     => (float) $v->float('servings'),
            'instructions' => $v->string('instructions') ?: null,
        ]);

        flash('success', 'Receta actualizada.');
        redirect('/nutricion/recetas/' . $recipeId);
    }

    /** POST /nutricion/recetas/{id}/borrar */
    public function destroy(string $id): void
    {
        $user = $this->requireAuth();

        // Las entradas del diario conservan sus macros congelados:
        // la clave foránea es ON DELETE SET NULL.
        Recipe::deleteFor((int) $id, (int) $user['id']);

        flash('success', 'Receta eliminada.');
        redirect('/nutricion/recetas');
    }

    // =================================================================
    // Ingredientes
    // =================================================================

    /** POST /nutricion/recetas/{id}/ingredientes */
    public function addItem(string $id): void
    {
        $user     = $this->requireAuth();
        $userId   = (int) $user['id'];
        $recipeId = (int) $id;

        $v = new Validator($_POST);
        $v->required('food_id', 'Elige un alimento.');
        $v->required('grams', 'Indica los gramos.')->numericBetween('grams', 0.1, 20000);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/nutricion/recetas/' . $recipeId);
        }

        try {
            Recipe::addItem($recipeId, $userId, (int) $v->int('food_id'), (float) $v->float('grams'));
        } catch (RuntimeException $e) {
            $this->backWithErrors(['food_id' => $e->getMessage()], '/nutricion/recetas/' . $recipeId);
        }

        flash('success', 'Ingrediente añadido.');
        redirect('/nutricion/recetas/' . $recipeId);
    }

    /** POST /nutricion/receta-items/{id} — cambiar gramos */
    public function updateItem(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);
        $grams = $v->float('grams');

        if ($grams === null || $grams <= 0) {
            flash('error', 'Indica unos gramos válidos.');
            back('/nutricion/recetas');
        }

        Recipe::updateItemGrams((int) $id, $userId, $grams);

        flash('success', 'Ingrediente actualizado.');
        back('/nutricion/recetas');
    }

    /** POST /nutricion/receta-items/{id}/borrar */
    public function removeItem(string $id): void
    {
        $user = $this->requireAuth();

        Recipe::removeItem((int) $id, (int) $user['id']);

        flash('success', 'Ingrediente eliminado.');
        back('/nutricion/recetas');
    }

    /** POST /nutricion/recetas/{id}/al-diario */
    public function addToDiary(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $recipe = Recipe::findForUser((int) $id, $userId);

        if ($recipe === null) {
            flash('error', 'Esa receta no existe.');
            redirect('/nutricion/recetas');
        }

        $v        = new Validator($_POST);
        $date     = $v->date('entry_date') ?? today();
        $meal     = (string) $v->value('meal_type', 'lunch');
        $servings = $v->float('servings') ?? 1.0;

        if (!isset(MealEntry::MEAL_TYPES[$meal])) {
            $meal = 'lunch';
        }

        if ($servings <= 0 || $servings > 50) {
            flash('error', 'Las raciones deben estar entre 0,1 y 50.');
            redirect('/nutricion/recetas/' . (int) $id);
        }

        MealEntry::addRecipe($userId, $date, $meal, $recipe, $servings);

        // comer-mejor: descontar raciones de la tanda cocinada, si la había.
        $discounted = RecipeBatch::consume((int) $id, $userId, $servings);

        flash('success', $discounted > 0
            ? 'Receta añadida al diario y descontada de lo que tenías cocinado.'
            : 'Receta añadida al diario.');
        redirect('/nutricion?fecha=' . $date);
    }

    // =================================================================
    // comer-mejor: batch cooking
    // =================================================================

    /**
     * POST /nutricion/recetas/{id}/cocinada
     *
     * «Cociné N raciones el día X». A partir de ahí, cada vez que la
     * receta vaya al diario se descuentan raciones de la tanda.
     */
    public function cookBatch(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $recipe = Recipe::findForUser((int) $id, $userId);

        if ($recipe === null) {
            flash('error', 'Esa receta no existe.');
            redirect('/nutricion/recetas');
        }

        $v        = new Validator($_POST);
        $cookedOn = $v->date('cooked_on') ?? today();
        $servings = $v->float('servings_total') ?? (float) $recipe['servings'];

        if ($servings <= 0 || $servings > 99) {
            flash('error', 'Las raciones cocinadas deben estar entre 0,25 y 99.');
            redirect('/nutricion/recetas#receta-' . (int) $id);
        }

        // Cocinar «para la semana que viene» no tiene sentido: se acota a hoy.
        if ($cookedOn > today()) {
            $cookedOn = today();
        }

        RecipeBatch::cook((int) $id, $userId, $cookedOn, $servings);

        flash('success', 'Apuntado: ' . plural($servings, 'ración', 'raciones', $servings == floor($servings) ? 0 : 2)
            . ' de ' . $recipe['name'] . '. Se irán descontando al registrarla.');
        redirect('/nutricion/recetas#receta-' . (int) $id);
    }

    /** POST /nutricion/lotes/{id}/borrar — se acabó o se apuntó mal */
    public function discardBatch(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        if (!RecipeBatch::discard((int) $id, $userId)) {
            flash('error', 'Esa tanda ya no está.');
            redirect('/nutricion/recetas');
        }

        flash('success', 'Tanda quitada.');
        redirect('/nutricion/recetas');
    }
}

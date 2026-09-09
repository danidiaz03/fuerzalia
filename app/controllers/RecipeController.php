<?php
/**
 * Fuerzalia - Recetas propias.
 */

declare(strict_types=1);

final class RecipeController extends Controller
{
    protected string $activeNav = 'nutrition';

    /** GET /nutricion/recetas */
    public function index(): void
    {
        $user = $this->requireAuth();

        $this->pageTitle = 'Mis recetas';
        $this->render('nutrition/recipes', [
            'recipes' => Recipe::listForUser((int) $user['id']),
        ]);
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

        flash('success', 'Receta añadida al diario.');
        redirect('/nutricion?fecha=' . $date);
    }
}

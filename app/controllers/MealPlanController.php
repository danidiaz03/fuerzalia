<?php
/**
 * Fuerzalia - Planificador semanal de menús.
 *
 * Un calendario de lunes a domingo por cuatro comidas donde se colocan
 * recetas, plantillas y alimentos. En escritorio se arrastran las
 * casillas; en el móvil hay un botón «Añadir aquí» en cada hueco, que
 * abre el mismo buscador de siempre. Todo funciona sin JavaScript: el
 * arrastrar y soltar es un extra que llama a la misma ruta que el botón.
 */

declare(strict_types=1);

final class MealPlanController extends Controller
{
    protected string $activeNav = 'nutrition';

    /** GET /nutricion/plan-semanal?semana=AAAA-MM-DD */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $monday = $this->requestedMonday();

        // Al entrar, lo de hoy se vuelca al diario si no estaba ya:
        // es la «precarga automática» para quien no tenga cron.
        MealPlanService::preloadToday($userId);

        $this->pageTitle = 'Plan de la semana';
        $this->render('nutrition/plan', [
            'monday'        => $monday,
            'dates'         => MealPlanSlot::weekDates($monday),
            'weekdays'      => MealPlanSlot::WEEKDAYS,
            'grid'          => MealPlanSlot::grid($userId, $monday),
            'mealTypes'     => MealEntry::MEAL_TYPES,
            'recipes'       => Recipe::listForUser($userId),
            'templates'     => MealTemplate::listForUser($userId),
            'previousWeek'  => date('Y-m-d', strtotime($monday . ' -7 days')),
            'nextWeek'      => date('Y-m-d', strtotime($monday . ' +7 days')),
            'thisWeek'      => MealPlanSlot::mondayOf(today()),
            'today'         => today(),
            'slots'         => MealPlanSlot::countWeek($userId, $monday),
            // Casilla a la que apunta el formulario de añadir (la que se
            // haya pulsado con «Añadir aquí»), o la comida de hoy.
            'pickDate'      => $this->requestedPickDate($monday),
            'pickMeal'      => $this->requestedPickMeal(),
            'plannedToday'  => MealEntry::plannedCount($userId, today()),
            'budget'        => WeeklyBudgetService::forUser($userId),
        ]);
    }

    /** POST /nutricion/plan-semanal/casillas — «Añadir aquí» */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        $date   = $v->date('plan_date') ?? today();
        $monday = MealPlanSlot::mondayOf($date);
        $meal   = (string) $v->value('meal_type', 'lunch');

        $id = MealPlanSlot::place($userId, $date, $meal, [
            'recipe_id'   => $v->int('recipe_id'),
            'template_id' => $v->int('template_id'),
            'food_id'     => $v->int('food_id'),
            'servings'    => $v->float('servings'),
            'quantity_g'  => $v->float('quantity_g'),
        ]);

        if ($id === 0) {
            $this->respond(false, 'No he podido colocar eso: elige una receta, una plantilla o un alimento (y no más de ' . MealPlanSlot::MAX_PER_CELL . ' por casilla).', $monday);
        }

        $this->respond(true, 'Añadido al plan.', $monday, $date, $meal);
    }

    /** POST /nutricion/plan-semanal/casillas/{id}/mover — arrastrar y soltar */
    public function move(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        $date = $v->date('plan_date') ?? today();
        $meal = (string) $v->value('meal_type', 'lunch');

        if (!MealPlanSlot::move((int) $id, $userId, $date, $meal)) {
            $this->respond(false, 'No he podido mover esa casilla.', MealPlanSlot::mondayOf($date));
        }

        $this->respond(true, 'Movido.', MealPlanSlot::mondayOf($date));
    }

    /** POST /nutricion/plan-semanal/casillas/{id}/borrar */
    public function destroy(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $slot = MealPlanSlot::findForUser((int) $id, $userId);

        if ($slot === null) {
            $this->respond(false, 'Esa casilla ya no está.', MealPlanSlot::mondayOf(today()));
        }

        MealPlanSlot::remove((int) $id, $userId);

        $this->respond(true, 'Quitado del plan.', MealPlanSlot::mondayOf((string) $slot['plan_date']));
    }

    /** POST /nutricion/plan-semanal/copiar — «Copiar semana anterior» */
    public function copyPrevious(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v      = new Validator($_POST);
        $monday = MealPlanSlot::mondayOf($v->date('semana') ?? today());

        $result = MealPlanService::copyPreviousWeek($userId, $monday);

        if ($result['copied'] === 0) {
            flash('warning', 'La semana anterior estaba vacía, así que no hay nada que copiar.');
        } else {
            flash('success', $result['copied'] . ' casillas copiadas de la semana anterior.');
        }

        redirect('/nutricion/plan-semanal?semana=' . $monday);
    }

    /** POST /nutricion/plan-semanal/vaciar */
    public function clear(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v      = new Validator($_POST);
        $monday = MealPlanSlot::mondayOf($v->date('semana') ?? today());

        $removed = MealPlanSlot::clearWeek($userId, $monday);

        flash($removed > 0 ? 'success' : 'warning', $removed > 0
            ? $removed . ' casillas quitadas.'
            : 'Esa semana ya estaba vacía.');

        redirect('/nutricion/plan-semanal?semana=' . $monday);
    }

    /** GET /nutricion/plan-semanal/compra — lista de la compra de la semana */
    public function shoppingList(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $monday = $this->requestedMonday();

        // Por defecto se deja fuera lo que ya pasó al diario: eso ya está
        // comprado. Con ?todo=1 sale la semana entera.
        $skipDone = (string) input('todo', '') !== '1';
        $result   = MealPlanService::shoppingList($userId, $monday, $skipDone);

        $title = 'Lista de la compra · semana del ' . format_date($monday);

        $this->pageTitle = 'Lista de la compra de la semana';
        $this->render('nutrition/plan-compra', [
            'monday'   => $monday,
            'sunday'   => date('Y-m-d', strtotime($monday . ' +6 days')),
            'list'     => $result['list'],
            'slots'    => $result['slots'],
            'skipped'  => $result['skipped'],
            'skipDone' => $skipDone,
            'text'     => ShoppingListService::toText($result['list'], $title),
            'title'    => $title,
        ]);
    }

    /** POST /nutricion/plan-semanal/al-diario — volcar el plan de un día */
    public function sendToDiary(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v    = new Validator($_POST);
        $date = $v->date('plan_date') ?? today();

        $added = MealPlanService::preloadDay($userId, $date);

        if ($added === 0) {
            flash('warning', 'No había nada pendiente de pasar al diario ese día.');
            redirect('/nutricion/plan-semanal?semana=' . MealPlanSlot::mondayOf($date));
        }

        flash('success', $added . ' entradas añadidas al diario como «planificado». Confirma cada una cuando te la comas.');
        redirect('/nutricion?fecha=' . $date);
    }

    // =================================================================
    // Utilidades internas
    // =================================================================

    /** Día al que apunta el formulario de añadir: el pulsado o el primero de la semana. */
    private function requestedPickDate(string $monday): string
    {
        $raw   = (string) input('dia', '');
        $dates = MealPlanSlot::weekDates($monday);

        return in_array($raw, $dates, true) ? $raw : (in_array(today(), $dates, true) ? today() : $dates[0]);
    }

    /** Comida a la que apunta el formulario de añadir. */
    private function requestedPickMeal(): string
    {
        $raw = (string) input('comida', '');

        return isset(MealEntry::MEAL_TYPES[$raw]) ? $raw : MealEntry::mealTypeForHour((int) date('G'));
    }

    /** Lunes de la semana pedida, o de esta semana si no viene nada válido. */
    private function requestedMonday(): string
    {
        $raw = (string) input('semana', '');

        if ($raw === '') {
            return MealPlanSlot::mondayOf(today());
        }

        $dt = DateTime::createFromFormat('Y-m-d', $raw);

        if ($dt === false || $dt->format('Y-m-d') !== $raw) {
            return MealPlanSlot::mondayOf(today());
        }

        // Un año hacia atrás y ocho semanas hacia delante es de sobra.
        $min = date('Y-m-d', strtotime('-1 year'));
        $max = date('Y-m-d', strtotime('+8 weeks'));

        if ($raw < $min || $raw > $max) {
            return MealPlanSlot::mondayOf(today());
        }

        return MealPlanSlot::mondayOf($raw);
    }

    /**
     * Respuesta común: JSON para el arrastrar y soltar, o vuelta al
     * planificador con su mensaje para los formularios normales.
     */
    private function respond(bool $ok, string $message, string $monday, ?string $date = null, ?string $meal = null): never
    {
        if (is_json_request()) {
            $ok ? $this->jsonOk(['message' => $message]) : $this->jsonError($message, 422);
        }

        flash($ok ? 'success' : 'error', $message);

        $anchor = ($date !== null && $meal !== null) ? '#casilla-' . $date . '-' . $meal : '';

        redirect('/nutricion/plan-semanal?semana=' . $monday . $anchor);
    }
}

<?php
/**
 * Fuerzalia - Planes de dieta generados por la IA.
 */

declare(strict_types=1);

final class DietPlanController extends Controller
{
    protected string $activeNav = 'ai';

    /** GET /ia/dietas */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $profile = UserProfile::forUser($userId);

        $this->pageTitle = 'Planes de dieta';
        $this->render('ai/plans', [
            'plans'        => DietPlan::listForUser($userId),
            'available'    => AIService::isConfigured($userId),
            'reason'       => AIService::unavailableReason($userId),
            'quota'        => AIService::quota($userId, 'diet_plan'),
            'profile'      => $profile,
            'profileReady' => UserProfile::isComplete($profile),
        ]);
    }

    /** POST /ia/dietas — generar un plan nuevo */
    public function generate(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $profile = UserProfile::forUser($userId);

        // Sin calorías objetivo la IA no tiene a qué ajustarse.
        if (!UserProfile::isComplete($profile)) {
            flash('error', 'Completa tu perfil antes de pedir un plan: hacen falta tus calorías objetivo.');
            redirect('/perfil');
        }

        $v = new Validator($_POST);
        $v->numericBetween('days', 1, 7);
        $v->numericBetween('meals_per_day', 3, 6);
        $v->maxLength('notes', 800);

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/ia/dietas');
        }

        $result = AIService::generateDietPlan($userId, [
            'days'          => $v->int('days') ?? 7,
            'meals_per_day' => $v->int('meals_per_day') ?? 4,
            'notes'         => $v->string('notes'),
        ]);

        if (!$result['ok']) {
            flash('error', (string) $result['error']);
            redirect('/ia/dietas');
        }

        $planId = DietPlan::createFromAi(
            $userId,
            $result['plan'],
            $profile,
            $result['conversation_id'],
            json_encode($result['plan'], JSON_UNESCAPED_UNICODE) ?: null
        );

        Logger::info('Plan de dieta generado', ['user_id' => $userId, 'plan_id' => $planId]);

        flash('success', 'Plan generado. Revísalo y aplica los días que quieras a tu diario.');
        redirect('/ia/dietas/' . $planId);
    }

    /** GET /ia/dietas/{id} */
    public function show(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $plan   = DietPlan::withMeals((int) $id, $userId);

        if ($plan === null) {
            flash('error', 'Ese plan no existe.');
            redirect('/ia/dietas');
        }

        $this->pageTitle = $plan['name'];
        $this->render('ai/plan-show', ['plan' => $plan]);
    }

    /** GET /ia/dietas/{id}/compra — lista de la compra del plan */
    public function shoppingList(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $plan   = DietPlan::withMeals((int) $id, $userId);

        if ($plan === null) {
            flash('error', 'Ese plan no existe.');
            redirect('/ia/dietas');
        }

        $list = ShoppingListService::build($plan);

        $this->pageTitle = 'Lista de la compra';
        $this->render('ai/shopping-list', [
            'plan' => $plan,
            'list' => $list,
            // El texto plano se arma en PHP y viaja en un data-* para que
            // «Copiar» y «Compartir» den exactamente lo que se ve.
            'text' => ShoppingListService::toText($list, 'Lista de la compra · ' . $plan['name']),
        ]);
    }

    /** POST /ia/dietas/{id}/aplicar — copiar un día al diario */
    public function applyDay(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $planId = (int) $id;

        if (DietPlan::findForUser($planId, $userId) === null) {
            flash('error', 'Ese plan no existe.');
            redirect('/ia/dietas');
        }

        $v    = new Validator($_POST);
        $day  = (int) ($v->int('day_number') ?? 0);
        $date = $v->date('entry_date') ?? today();

        if ($day < 1 || $day > 7) {
            flash('error', 'Día del plan no válido.');
            redirect('/ia/dietas/' . $planId);
        }

        // No dejamos volcar un plan a un pasado lejano ni muy al futuro.
        if ($date < date('Y-m-d', strtotime('-30 days')) || $date > date('Y-m-d', strtotime('+30 days'))) {
            flash('error', 'La fecha debe estar dentro de los 30 días anteriores o posteriores a hoy.');
            redirect('/ia/dietas/' . $planId);
        }

        $added = DietPlan::applyDayToDiary($planId, $userId, $day, $date);

        if ($added === 0) {
            flash('warning', 'Ese día del plan no tiene comidas.');
            redirect('/ia/dietas/' . $planId);
        }

        flash(
            'success',
            $added . ' comidas añadidas a tu diario del ' . format_date($date)
            . '. Ajusta las cantidades si hace falta: son estimaciones de la IA.'
        );

        redirect('/nutricion?fecha=' . $date);
    }

    /** POST /ia/dietas/{id}/activar */
    public function activate(string $id): void
    {
        $user = $this->requireAuth();

        if (DietPlan::activate((int) $id, (int) $user['id'])) {
            flash('success', 'Plan marcado como activo.');
        } else {
            flash('error', 'Ese plan no existe.');
        }

        redirect('/ia/dietas/' . (int) $id);
    }

    /** POST /ia/dietas/{id}/borrar */
    public function destroy(string $id): void
    {
        $user = $this->requireAuth();

        // Las comidas ya volcadas al diario se conservan: son entradas
        // independientes con sus macros congelados.
        DietPlan::deleteForUser((int) $id, (int) $user['id']);

        flash('success', 'Plan eliminado.');
        redirect('/ia/dietas');
    }

    // =================================================================
    // comer-mejor: enviar un plan al planificador semanal
    // =================================================================

    /**
     * POST /ia/dietas/{id}/al-planificador
     *
     * Coloca las comidas del plan en las casillas de una semana del
     * planificador. Cada ingrediente se busca por nombre en la base de
     * alimentos: lo que no aparezca se cuenta y se avisa, porque el plan
     * de la IA es texto y no siempre casa con un alimento concreto.
     */
    public function sendToPlanner(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];
        $plan   = DietPlan::withMeals((int) $id, $userId);

        if ($plan === null) {
            flash('error', 'Ese plan no existe.');
            redirect('/ia/dietas');
        }

        $v      = new Validator($_POST);
        $monday = MealPlanSlot::mondayOf($v->date('semana') ?? today());
        $result = MealPlanService::fromDietPlan($userId, $plan, $monday);

        if ($result['placed'] === 0) {
            flash('warning', 'No he podido colocar nada: los alimentos del plan no están en la base. Búscalos primero en Alimentos.');
            redirect('/ia/dietas/' . (int) $id);
        }

        $message = $result['placed'] . ' alimentos colocados en el plan de la semana.';

        if ($result['missing'] > 0) {
            $message .= ' ' . plural($result['missing'], 'alimento no estaba', 'alimentos no estaban')
                . ' en la base y se ha quedado fuera.';
        }

        flash('success', $message);
        redirect('/nutricion/plan-semanal?semana=' . $monday);
    }
}

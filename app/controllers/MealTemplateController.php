<?php
/**
 * Fuerzalia - Plantillas de comidas.
 *
 * Guardar una comida del diario como plantilla, aplicarla a cualquier
 * día y comida, y gestionarlas. Como el resto del diario, todo funciona
 * con formularios POST normales y responde JSON si la petición llega
 * por fetch.
 */

declare(strict_types=1);

final class MealTemplateController extends Controller
{
    protected string $activeNav = 'nutrition';

    /** GET /nutricion/plantillas */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $templates = [];

        foreach (MealTemplate::listForUser($userId) as $row) {
            $full = MealTemplate::withItems((int) $row['id'], $userId);

            if ($full !== null) {
                $templates[] = $full;
            }
        }

        $this->pageTitle = 'Plantillas de comidas';
        $this->render('nutrition/templates', [
            'templates' => $templates,
            'today'     => today(),
            'mealNow'   => MealTemplate::mealTypeForNow(),
        ]);
    }

    /**
     * POST /nutricion/plantillas — guardar una comida del diario como plantilla.
     * Llega entry_date + meal_type (qué bloque copiar) y name.
     */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        $date = $v->date('entry_date') ?? today();
        $meal = (string) $v->value('meal_type', 'breakfast');

        if (!isset(MealEntry::MEAL_TYPES[$meal])) {
            $meal = 'breakfast';
        }

        $back = '/nutricion?fecha=' . $date . '#comida-' . $meal;

        $v->required('name', 'Ponle un nombre a la plantilla.')->maxLength('name', 120);

        if ($v->fails()) {
            $this->respond(false, (string) $v->firstError(), $back);
        }

        // La comida por defecto de la plantilla es la del bloque copiado,
        // salvo que se indique otra.
        $default = (string) $v->value('default_meal_type', $meal);

        if (!isset(MealEntry::MEAL_TYPES[$default])) {
            $default = $meal;
        }

        $result = MealTemplate::createFromDay($userId, $date, $meal, $v->string('name'), $default);

        if ($result['id'] === null) {
            $this->respond(
                false,
                'No hay nada que guardar: las entradas estimadas por foto, las rápidas y las de un plan '
                . 'no tienen un alimento de la base detrás, así que no pueden ir en una plantilla.',
                $back
            );
        }

        $message = 'Plantilla «' . $v->string('name') . '» guardada con '
            . plural($result['saved'], 'alimento', 'alimentos') . '.';

        if ($result['skipped'] > 0) {
            $message .= ' Se han dejado fuera ' . plural($result['skipped'], 'entrada estimada', 'entradas estimadas')
                . ' (foto, rápida o plan): no tienen alimento asociado.';
        }

        Logger::info('Plantilla de comida creada', ['user_id' => $userId, 'template_id' => $result['id']]);

        if (is_json_request()) {
            $this->jsonOk(['message' => $message, 'template_id' => $result['id']]);
        }

        flash($result['skipped'] > 0 ? 'warning' : 'success', $message);
        redirect($back);
    }

    /**
     * POST /nutricion/plantillas/{id}/aplicar — volcar la plantilla al diario.
     * entry_date y meal_type son opcionales: hoy y la comida por defecto.
     */
    public function apply(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $template = MealTemplate::findForUser((int) $id, $userId);

        if ($template === null) {
            $this->respond(false, 'Esa plantilla no existe.', '/nutricion/plantillas');
        }

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);

        $date = $v->date('entry_date') ?? today();
        $meal = (string) $v->value('meal_type', (string) $template['meal_type']);

        if (!isset(MealEntry::MEAL_TYPES[$meal])) {
            $meal = (string) $template['meal_type'];
        }

        // Desde el inicio se vuelve al inicio; desde el diario, al diario.
        $returnTo = (string) $v->value('return_to', '');
        $returnTo = ($returnTo !== '' && is_safe_internal_path($returnTo))
            ? $returnTo
            : '/nutricion?fecha=' . $date . '#comida-' . $meal;

        $result = MealTemplate::apply((int) $id, $userId, $date, $meal);

        if ($result === null) {
            $this->respond(false, 'Esa plantilla no existe.', '/nutricion/plantillas');
        }

        if ($result['added'] === 0) {
            $this->respond(
                false,
                'No se ha añadido nada: los alimentos de esa plantilla ya no están disponibles.',
                $returnTo
            );
        }

        $message = '«' . $template['name'] . '» añadida a ' . mb_strtolower(MealEntry::mealLabel($meal))
            . ': ' . plural($result['added'], 'alimento', 'alimentos') . '.';

        if ($result['skipped'] > 0) {
            $message .= ' ' . plural($result['skipped'], 'fila saltada', 'filas saltadas')
                . ' porque su alimento ya no existe.';
        }

        if (is_json_request()) {
            $this->jsonOk([
                'message' => $message,
                'added'   => $result['added'],
                'skipped' => $result['skipped'],
                'totals'  => MealEntry::dayTotals($userId, $date),
                'meals'   => MealEntry::forDay($userId, $date),
            ]);
        }

        flash($result['skipped'] > 0 ? 'warning' : 'success', $message);
        redirect($returnTo);
    }

    /** POST /nutricion/plantillas/{id} — renombrar y cambiar la comida por defecto */
    public function update(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        if (MealTemplate::findForUser((int) $id, $userId) === null) {
            $this->respond(false, 'Esa plantilla no existe.', '/nutricion/plantillas');
        }

        $data = is_json_request() && $_POST === [] ? $this->jsonInput() : $_POST;
        $v    = new Validator($data);
        $v->required('name', 'Ponle un nombre a la plantilla.')->maxLength('name', 120);
        $v->in('meal_type', array_keys(MealEntry::MEAL_TYPES), 'Comida no válida.');

        if ($v->fails()) {
            $this->respond(false, (string) $v->firstError(), '/nutricion/plantillas');
        }

        MealTemplate::rename((int) $id, $userId, $v->string('name'), (string) $v->value('meal_type', 'breakfast'));

        $this->respond(true, 'Plantilla actualizada.', '/nutricion/plantillas');
    }

    /** POST /nutricion/plantillas/{id}/borrar */
    public function destroy(string $id): void
    {
        $user = $this->requireAuth();

        if (!MealTemplate::deleteFor((int) $id, (int) $user['id'])) {
            $this->respond(false, 'Esa plantilla no existe.', '/nutricion/plantillas');
        }

        $this->respond(true, 'Plantilla eliminada. Lo que ya estaba en el diario se conserva.', '/nutricion/plantillas');
    }

    /** POST /nutricion/plantilla-items/{id}/borrar — quitar una fila */
    public function removeItem(string $id): void
    {
        $user = $this->requireAuth();

        if (!MealTemplate::removeItem((int) $id, (int) $user['id'])) {
            $this->respond(false, 'Esa fila no existe.', '/nutricion/plantillas');
        }

        $this->respond(true, 'Fila quitada de la plantilla.', '/nutricion/plantillas');
    }

    // -----------------------------------------------------------------

    /** Éxito o error, en JSON o con flash + redirección según cómo llegue la petición. */
    private function respond(bool $ok, string $message, string $fallbackUrl): never
    {
        if (is_json_request()) {
            $ok ? $this->jsonOk(['message' => $message]) : $this->jsonError($message, 422);
        }

        flash($ok ? 'success' : 'error', $message);
        redirect($fallbackUrl);
    }
}

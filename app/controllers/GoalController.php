<?php
/**
 * Fuerzalia - Metas explícitas (/metas).
 *
 * Un asistente sencillo por pasos (elige tipo -> pon el número y la
 * fecha) que crea una fila en `goals`. Todo el cálculo (progreso,
 * proyección, semáforo) lo hace GoalService; aquí solo se valida la
 * entrada y se pasan los datos a la vista.
 */

declare(strict_types=1);

final class GoalController extends Controller
{
    protected string $activeNav = 'metas';
    protected string $pageTitle = 'Tus metas';

    /** GET /metas */
    public function index(): void
    {
        $user = $this->requireAuth();
        $userId = (int) $user['id'];

        $active = GoalService::listForUser($userId, 'active');
        $finished = array_filter(
            GoalService::listForUser($userId),
            static fn (array $g): bool => $g['status'] !== 'active'
        );

        $withProgress = [];
        foreach ($active as $goal) {
            $withProgress[] = ['goal' => $goal, 'progress' => GoalService::progressData($goal)];
        }

        $this->render('goals/index', [
            'active'       => $withProgress,
            'finished'     => array_values($finished),
            'kinds'        => GoalService::KINDS,
            'exerciseGroups' => Exercise::groupedForSelect($userId),
        ]);
    }

    /** GET /metas/{id} */
    public function show(string $id): void
    {
        $user = $this->requireAuth();
        $goal = GoalService::find((int) $id, (int) $user['id']);

        if ($goal === null) {
            flash('error', 'No se encuentra esa meta.');
            redirect('/metas');
        }

        $progress = GoalService::progressData($goal);

        $this->pageTitle = GoalService::goalTitle($goal);
        $this->render('goals/show', [
            'goal'     => $goal,
            'progress' => $progress,
            'chart'    => GoalService::chartSvg($goal, $progress),
        ]);
    }

    /** POST /metas */
    public function store(): void
    {
        $user = $this->requireAuth();

        $v = new Validator($_POST);
        $v->required('kind', 'Elige un tipo de meta.')
            ->in('kind', array_keys(GoalService::KINDS), 'Ese tipo de meta no existe.');
        $v->required('target_value', 'Pon el valor objetivo.');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/metas');
        }

        $result = GoalService::create((int) $user['id'], [
            'kind'         => $v->string('kind'),
            'target_value' => input('target_value', ''),
            'target_date'  => input('target_date', ''),
            'weeks'        => input('weeks', ''),
            'exercise_id'  => input('exercise_id', ''),
            'label'        => input('label', ''),
            'unit'         => input('unit', ''),
            'start_value'  => input('start_value', ''),
        ]);

        if (!$result['ok']) {
            flash('error', $result['message']);
            redirect('/metas');
        }

        flash('success', 'Meta creada. Aquí puedes ver cómo vas.');
        redirect('/metas/' . $result['id']);
    }

    /** POST /metas/{id}/progreso (solo para metas de número personalizado) */
    public function checkin(string $id): void
    {
        $user = $this->requireAuth();
        $goal = GoalService::find((int) $id, (int) $user['id']);

        if ($goal === null || $goal['kind'] !== 'custom_number') {
            flash('error', 'Esta meta no admite progreso manual.');
            redirect('/metas');
        }

        $v = new Validator($_POST);
        $v->required('value', 'Pon un valor.');

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/metas/' . $id);
        }

        GoalService::recordCheckin((int) $id, (int) $user['id'], today(), (float) input('value', 0));

        flash('success', 'Progreso actualizado.');
        redirect('/metas/' . $id);
    }

    /** POST /metas/{id}/abandonar */
    public function abandon(string $id): void
    {
        $user = $this->requireAuth();

        if (GoalService::abandon((int) $id, (int) $user['id'])) {
            flash('success', 'Meta abandonada.');
        } else {
            flash('error', 'No se pudo abandonar esa meta.');
        }

        redirect('/metas');
    }
}

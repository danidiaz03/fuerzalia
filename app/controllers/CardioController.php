<?php
/**
 * Fuerzalia - Cardio y actividades.
 *
 * Registro rápido de lo que se mide en minutos y kilómetros: correr,
 * bici, nadar, caminar, remo, HIIT. Las calorías se estiman por MET
 * (ver MetCalculator) a partir del tipo, el ritmo y tu peso, salvo que
 * las anotes tú: si tu reloj te da una cifra, esa manda.
 */

declare(strict_types=1);

final class CardioController extends Controller
{
    protected string $activeNav = 'gym';

    /** GET /gym/cardio */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $this->pageTitle = 'Cardio';
        $this->render('gym/cardio', [
            'activities'  => Activity::recentFor($userId, 30),
            'week'        => Activity::summaryLastDays($userId, 7),
            'month'       => Activity::summaryLastDays($userId, 30),
            'weekMinutes' => Activity::minutesThisWeek($userId),
            'byKind'      => Activity::byKind($userId, 28),
            'weightKg'    => BodyWeight::latestWeight($userId),
            // Rediseño «Patio»: barras de minutos de las últimas 6 semanas.
            'weeks'       => Activity::weeklyMinutes($userId, 6),
        ]);
    }

    /** POST /gym/cardio */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);

        $kind = (string) $v->value('kind', 'other');
        $v->check('kind', MetCalculator::isKind($kind), 'Elige un tipo de actividad.');

        $v->required('duration_min', 'Indica cuánto ha durado.')
          ->numericBetween('duration_min', 1, 1440, 'La duración debe estar entre 1 y 1440 minutos.');

        $v->validDate('activity_date');

        $km = $v->float('distance_km');
        if ($km !== null) {
            $v->numericBetween('distance_km', 0.01, 500, 'La distancia debe estar entre 0,01 y 500 km.');
        }

        $hr = $v->int('avg_hr');
        if ($hr !== null) {
            $v->numericBetween('avg_hr', 30, 240, 'La frecuencia cardiaca media debe estar entre 30 y 240.');
        }

        $kcal = $v->int('kcal');
        if ($kcal !== null) {
            $v->numericBetween('kcal', 1, 10000, 'Las calorías deben estar entre 1 y 10000.');
        }

        $v->maxLength('notes', 255);

        $date = $v->date('activity_date') ?? today();

        if ($date > today()) {
            $v->check('activity_date', false, 'No puedes anotar una actividad con fecha futura.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/gym/cardio');
        }

        $seconds  = (int) round(((float) $v->float('duration_min')) * 60);
        $meters   = $km === null ? null : (int) round($km * 1000);
        $weightKg = BodyWeight::latestWeight($userId);

        // Sin calorías anotadas se estiman por MET: mejor un número
        // explicado que ninguno.
        $kcal ??= MetCalculator::kcal($kind, $seconds, $meters, $weightKg);

        Activity::record($userId, [
            'activity_date' => $date,
            'kind'          => $kind,
            'duration_sec'  => $seconds,
            'distance_m'    => $meters,
            'avg_hr'        => $hr,
            'kcal'          => $kcal,
            'source'        => 'manual',
            'notes'         => $v->string('notes') ?: null,
        ]);

        flash('success', sprintf(
            '%s anotado: %s y unas %s kcal.',
            MetCalculator::label($kind),
            plural((int) round($seconds / 60), 'minuto', 'minutos'),
            format_number($kcal, 0)
        ));
        redirect('/gym/cardio');
    }

    /** POST /gym/cardio/{id}/borrar */
    public function destroy(string $id): void
    {
        $user = $this->requireAuth();

        $row = Activity::findForUser((int) $id, (int) $user['id']);

        if ($row !== null && Activity::deleteForUser((int) $id, (int) $user['id']) > 0) {
            UndoService::remember('activities', $row);
        }

        flash('success', 'Actividad borrada.');
        redirect('/gym/cardio');
    }

    /**
     * GET /api/gym/cardio/semanas
     * Minutos por semana para la gráfica de /gym/cardio.
     */
    public function weeklySeries(): void
    {
        $user = $this->requireAuth();

        $rows = Activity::weeklyMinutes((int) $user['id'], (int) input('semanas', 12));

        $this->jsonOk([
            'labels' => array_map(
                static fn (array $r): string => format_date((string) $r['week_start'], 'd/m'),
                $rows
            ),
            'series' => [
                'minutes'  => array_map(static fn (array $r): int => (int) $r['minutes'], $rows),
                'sessions' => array_map(static fn (array $r): int => (int) $r['sessions'], $rows),
            ],
            'goal' => Activity::WHO_WEEKLY_MINUTES,
        ]);
    }
}

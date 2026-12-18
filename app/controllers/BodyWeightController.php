<?php
/**
 * Fuerzalia - Registro y evolución del peso corporal.
 */

declare(strict_types=1);

final class BodyWeightController extends Controller
{
    protected string $activeNav = 'gym';

    /** GET /gym/peso */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $profile = UserProfile::forUser($userId);
        $latest  = BodyWeight::latest($userId);
        $height  = (int) ($profile['height_cm'] ?? 0);
        $kg      = $latest === null ? null : (float) $latest['weight_kg'];

        // Un año de pesadas para la gráfica (1 mes, 3 meses y 1 año se
        // dibujan en el servidor, sin librerías) con su media de 7 días.
        $series = BodyWeight::history($userId, 366);

        $this->pageTitle = 'Peso';
        $this->render('gym/body-weight', [
            'series'   => $series,
            'trend'    => BodyWeight::movingAverage7($series),
            'trendChange30' => BodyWeight::trendChange($userId, 30),
            // La pesada que se acaba de guardar, para marcarla en la lista.
            'savedOn'  => is_string($_GET['guardado'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['guardado']) ? $_GET['guardado'] : null,
            'entries'  => Database::fetchAll(
                'SELECT * FROM body_weights WHERE user_id = ? ORDER BY measured_on DESC LIMIT 60',
                [$userId]
            ),
            'latest'   => $latest,
            'change7'  => BodyWeight::change($userId, 7),
            'change30' => BodyWeight::change($userId, 30),
            'change90' => BodyWeight::change($userId, 90),
            'bmi'      => ($kg !== null && $height > 0) ? NutritionCalculator::bmi($kg, $height) : null,
            // Tendencia: variación de la media móvil de 7 días, no del
            // peso puntual (que puede saltar de un día para otro).
            'trendChange7' => BodyWeight::trendChange($userId, 7),
            'goal'         => (string) ($profile['goal'] ?? 'maintain'),

            // cardio-y-salud: en fase lútea una subida de 1-2 kg suele ser
            // agua. Si la persona tiene el seguimiento del ciclo activado,
            // el aviso de tendencia lo tiene en cuenta.
            'cycle'        => CycleLog::isEnabledFor($user)
                ? CycleService::estimate(today(), CycleLog::listFor($userId, 12))
                : null,
        ]);
    }

    /** POST /gym/peso */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);
        $v->required('weight_kg', 'Indica el peso.')
          ->numericBetween('weight_kg', 25, 400, 'El peso debe estar entre 25 y 400 kg.');
        $v->validDate('measured_on');
        $v->maxLength('notes', 255);

        $bodyFat = $v->float('body_fat_pct');
        if ($bodyFat !== null) {
            $v->numericBetween('body_fat_pct', 2, 70, 'El porcentaje de grasa debe estar entre 2 y 70.');
        }

        $date = $v->date('measured_on') ?? today();

        if ($date > today()) {
            $v->check('measured_on', false, 'No puedes registrar un peso con fecha futura.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/gym/peso');
        }

        BodyWeight::record(
            $userId,
            $date,
            (float) $v->float('weight_kg'),
            $bodyFat,
            $v->string('notes') ?: null
        );

        // El peso alimenta el cálculo de calorías, así que lo recalculamos.
        UserProfile::recalculate($userId);

        foreach (AchievementService::check($userId, 'weight') as $achievement) {
            flash('success', 'Logro conseguido: ' . $achievement['title'] . '.');
        }

        flash('success', 'Guardado: ' . format_number((float) $v->float('weight_kg'), 1) . ' kg.');
        redirect('/gym/peso?guardado=' . $date);
    }

    /** POST /gym/peso/{id}/borrar */
    public function destroy(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $row = BodyWeight::findForUser((int) $id, $userId);

        if ($row !== null && BodyWeight::deleteForUser((int) $id, $userId) > 0) {
            UserProfile::recalculate($userId);
            UndoService::remember('body_weights', $row);
        }

        flash('success', 'Registro eliminado.');
        redirect('/gym/peso');
    }
}

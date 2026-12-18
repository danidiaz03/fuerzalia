<?php
/**
 * Fuerzalia - Test de fuerza inicial (entrenar-mejor).
 *
 * Vive en dos sitios, con la misma pantalla:
 *   /bienvenida/fuerza  paso opcional de la bienvenida, entre el objetivo
 *                       y la primera rutina
 *   /gym/maximos        «Calcular mis máximos», desde el gimnasio, para
 *                       repetirlo cuando quieras
 *
 * El usuario elige de 3 a 5 ejercicios básicos y dice, en cada uno, qué
 * peso puede levantar y cuántas veces. Con eso se estima el 1RM (Epley) y
 * se rellenan los pesos de arranque de su rutina activa.
 *
 * En /gym/maximos se ve además, por ejercicio, el mejor peso que has
 * levantado de verdad a 1, 3, 5, 8, 10 y 12 repeticiones (RepMaxService).
 */

declare(strict_types=1);

final class StrengthTestController extends Controller
{
    protected string $activeNav = 'gym';

    /** GET /gym/maximos */
    public function form(): void
    {
        $user = $this->requireAuth();

        $this->pageTitle = 'Calcular mis máximos';
        $this->render('gym/strength-test', [
            'exercises' => StrengthTestService::exercises((int) $user['id']),
            'onboard'   => false,
            'records'   => $this->latestTestRecords((int) $user['id']),
            // Mejor peso a 1, 3, 5, 8, 10 y 12 repeticiones, de tus series.
            'repMaxes'  => RepMaxService::forUser((int) $user['id']),
        ]);
    }

    /** GET /bienvenida/fuerza */
    public function onboardingForm(): void
    {
        $user = $this->requireAuth();

        $this->activeNav = 'onboarding';
        $this->pageTitle = 'Bienvenida · Tu punto de partida';
        $this->render('gym/strength-test', [
            'exercises' => StrengthTestService::exercises((int) $user['id']),
            'onboard'   => true,
            'records'   => [],
            'step'      => 3,
        ]);
    }

    /** POST /gym/maximos y POST /bienvenida/fuerza */
    public function save(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $onboarding = (string) input('onboarding', '') === '1';
        $destino    = $onboarding ? '/bienvenida/rutina' : '/gym/maximos';

        $disponibles = [];
        foreach (StrengthTestService::exercises($userId) as $exercise) {
            $disponibles[(int) $exercise['id']] = $exercise;
        }

        // El formulario manda peso[id] y reps[id]: nos quedamos con las
        // filas rellenas de ejercicios que de verdad se ofrecían.
        $pesos = is_array($_POST['peso'] ?? null) ? $_POST['peso'] : [];
        $reps  = is_array($_POST['reps'] ?? null) ? $_POST['reps'] : [];

        $respuestas = [];

        foreach ($pesos as $exerciseId => $peso) {
            $exerciseId = (int) $exerciseId;

            if (!isset($disponibles[$exerciseId])) {
                continue;
            }

            $peso      = (float) str_replace(',', '.', (string) $peso);
            $repeticion = (int) ($reps[$exerciseId] ?? 0);

            if ($peso <= 0 || $repeticion <= 0) {
                continue;
            }

            if ($peso > 1000 || $repeticion > 100) {
                flash('error', 'Revisa los números: el peso va hasta 1000 kg y las repeticiones hasta 100.');
                redirect($destino);
            }

            $respuestas[] = [
                'exercise_id' => $exerciseId,
                'weight_kg'   => $peso,
                'reps'        => $repeticion,
            ];
        }

        $estimaciones = StrengthTestService::estimate($respuestas);

        if (count($estimaciones) < StrengthTestService::MIN_EXERCISES) {
            flash('error', sprintf(
                'Rellena al menos %d ejercicios con un peso y unas repeticiones que puedas hacer de verdad (hasta 15 repeticiones).',
                StrengthTestService::MIN_EXERCISES
            ));
            redirect($destino);
        }

        // Nos quedamos con los primeros, por si se rellenan más de la cuenta.
        $estimaciones = array_slice($estimaciones, 0, StrengthTestService::MAX_EXERCISES);

        StrengthTestService::saveRecords($userId, $estimaciones);

        $rellenados = StrengthTestService::applyToActiveRoutine(
            $userId,
            StrengthTestService::startingLoads($estimaciones)
        );

        Logger::info('Test de fuerza guardado', [
            'user_id'     => $userId,
            'ejercicios'  => count($estimaciones),
            'rellenados'  => $rellenados,
        ]);

        $mensaje = 'Máximos calculados y guardados.';

        if ($rellenados > 0) {
            $mensaje .= ' Tu rutina activa ya tiene los pesos de arranque puestos en '
                . plural($rellenados, 'ejercicio', 'ejercicios') . '.';
        } else {
            $mensaje .= ' Cuando crees una rutina, los pesos de arranque saldrán de aquí.';
        }

        flash('success', $mensaje);
        redirect($onboarding ? '/bienvenida/rutina' : '/gym/maximos');
    }

    /**
     * Últimos 1RM estimados guardados, para enseñarlos bajo el formulario.
     *
     * @return array<int, array<string, mixed>>
     */
    private function latestTestRecords(int $userId): array
    {
        return Database::fetchAll(
            'SELECT pr.exercise_id, pr.value, pr.achieved_at, pr.source, e.name AS exercise_name
             FROM personal_records pr
             INNER JOIN exercises e ON e.id = pr.exercise_id
             WHERE pr.user_id = ? AND pr.kind = ' . "'e1rm'" . '
               AND pr.id = (SELECT MAX(p2.id) FROM personal_records p2
                            WHERE p2.user_id = pr.user_id AND p2.exercise_id = pr.exercise_id
                              AND p2.kind = ' . "'e1rm'" . ')
             ORDER BY pr.achieved_at DESC, pr.id DESC
             LIMIT 10',
            [$userId]
        );
    }
}

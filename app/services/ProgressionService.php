<?php
/**
 * Fuerzalia - Plan de progresión por ejercicio (entrenar-mejor).
 *
 * Cada ejercicio de una rutina puede llevar un plan que dice, con una
 * regla fija y explicable (sin IA), qué peso y qué repeticiones tocan hoy:
 *
 *   none     Sin plan. Se usa la sugerencia de siempre (StrengthCalculator).
 *   linear   Progresión lineal: cuando completas TODAS las series dentro
 *            del rango de repeticiones, subes 2,5 kg en tren superior y
 *            5 kg en pierna, glúteo e isquiotibiales. Si no, repites peso.
 *   double   Doble progresión: primero subes repeticiones hasta el máximo
 *            del rango; cuando llegas al máximo en todas las series, subes
 *            el peso y vuelves al mínimo del rango.
 *   wave531  Ciclo 5/3/1 de cuatro semanas sobre un «máximo de trabajo»
 *            (training max) que es el 90 % del 1RM:
 *              semana 1  65 / 75 / 85 %   a 5, 5 y 5+ repeticiones
 *              semana 2  70 / 80 / 90 %   a 3, 3 y 3+
 *              semana 3  75 / 85 / 95 %   a 5, 3 y 1+
 *              semana 4  40 / 50 / 60 %   descarga, sin apretar
 *            Al cerrar la semana 4 empieza un ciclo nuevo con el máximo de
 *            trabajo un escalón más alto.
 *
 * Descarga automática: si fallas DOS sesiones seguidas (alguna serie por
 * debajo del mínimo del rango), el plan propone bajar un 10 % y lo explica.
 *
 * Todo el cálculo vive en plan(), que es una función pura: recibe el
 * objetivo, el estado guardado y el historial, y no toca la base de datos.
 * Así se puede probar entera. next() es la envoltura que lee de la base.
 */

declare(strict_types=1);

final class ProgressionService
{
    /** Esquemas disponibles con su nombre para la interfaz. */
    public const SCHEMES = [
        'none'    => 'Sin plan',
        'linear'  => 'Progresión lineal',
        'double'  => 'Doble progresión',
        'wave531' => 'Ciclo 5/3/1',
    ];

    /** Explicación corta de cada esquema, para el editor de la rutina. */
    public const SCHEME_HINTS = [
        'none'    => 'La sugerencia de siempre: mira lo que hiciste la última vez y te propone repetir o subir.',
        'linear'  => 'Cuando completas todas las series dentro del rango, subes 2,5 kg (5 kg en pierna y glúteo). Lo más sencillo y lo que mejor funciona al principio.',
        'double'  => 'Primero subes repeticiones hasta el máximo del rango; cuando las sacas todas, subes el peso y vuelves al mínimo.',
        'wave531' => 'Ciclo de cuatro semanas (5/3/1) con una semana de descarga. Trabaja sobre el 90 % de tu 1RM y deja la última serie a tope.',
    ];

    /**
     * Las cuatro semanas del ciclo 5/3/1: porcentaje del máximo de trabajo
     * y repeticiones de cada serie. La última serie de las semanas 1 a 3
     * es «a tope»: las repeticiones indicadas son el mínimo.
     */
    public const CYCLE_531 = [
        1 => ['label' => 'Semana 1', 'sets' => [[65, 5], [75, 5], [85, 5]], 'amrap' => true,  'deload' => false],
        2 => ['label' => 'Semana 2', 'sets' => [[70, 3], [80, 3], [90, 3]], 'amrap' => true,  'deload' => false],
        3 => ['label' => 'Semana 3', 'sets' => [[75, 5], [85, 3], [95, 1]], 'amrap' => true,  'deload' => false],
        4 => ['label' => 'Semana 4', 'sets' => [[40, 5], [50, 5], [60, 5]], 'amrap' => false, 'deload' => true],
    ];

    /** El máximo de trabajo del 5/3/1 es el 90 % del 1RM. */
    public const TRAINING_MAX_PERCENT = 0.90;

    /** Sesiones falladas seguidas que disparan la descarga automática. */
    public const DELOAD_AFTER_FAILS = 2;

    /** Cuánto se baja en una descarga automática. */
    public const DELOAD_FACTOR = 0.90;

    /** Cuántas sesiones se miran hacia atrás (historial y mini-gráfica). */
    public const HISTORY_SESSIONS = 8;

    /** Rango de repeticiones que se asume si el ejercicio no lo trae. */
    private const DEFAULT_REPS_MIN = 8;
    private const DEFAULT_REPS_MAX = 12;

    // =================================================================
    // Cálculo puro
    // =================================================================

    /** ¿Es un nombre de esquema conocido? */
    public static function isScheme(string $scheme): bool
    {
        return isset(self::SCHEMES[$scheme]);
    }

    /** Nombre legible de un esquema. */
    public static function schemeLabel(string $scheme): string
    {
        return self::SCHEMES[$scheme] ?? self::SCHEMES['none'];
    }

    /**
     * Qué toca hoy en este ejercicio.
     *
     * @param string                            $scheme      none|linear|double|wave531
     * @param array<string, mixed>              $target      fila de routine_exercises (target_sets/reps_min/reps_max)
     * @param array<string, mixed>              $state       progression_state ya descodificado
     * @param array<int, array<string, mixed>>  $history     sesiones de la MÁS RECIENTE a la más antigua:
     *                                                       ['date' => 'Y-m-d', 'sets' => [ ['weight_kg','reps','rpe','is_warmup'], … ] ]
     * @param string                            $muscleGroup clave de Exercise::MUSCLE_GROUPS
     *
     * @return array{
     *   scheme:string, scheme_label:string, weight_kg:float, reps:int,
     *   reps_min:int, reps_max:int, sets_count:int,
     *   sets:array<int, array{weight_kg:float, reps:int, amrap:bool, label:string}>,
     *   text:string, deload:bool, week:int|null, training_max:float|null
     * }|null
     */
    public static function plan(
        string $scheme,
        array $target,
        array $state,
        array $history,
        string $muscleGroup
    ): ?array {
        if (!self::isScheme($scheme) || $scheme === 'none') {
            return null;
        }

        $repsMin = max(1, (int) ($target['target_reps_min'] ?? self::DEFAULT_REPS_MIN));
        $repsMax = max($repsMin, (int) ($target['target_reps_max'] ?? self::DEFAULT_REPS_MAX));
        $sets    = max(1, (int) ($target['target_sets'] ?? 3));

        $increment = self::increment($muscleGroup);
        $fails     = self::failStreak($history, $repsMin);

        if ($scheme === 'wave531') {
            return self::plan531($state, $history, $increment, $fails);
        }

        // El peso de partida: lo que se movió la última vez o, si aún no
        // hay historial, el que dejó el test de fuerza en el estado.
        $lastWork = self::workSets($history[0]['sets'] ?? []);
        $base     = $lastWork === [] ? self::stateWeight($state) : self::topWeight($lastWork);

        if ($base === null || $base <= 0) {
            return null;
        }

        // Descarga: dos sesiones seguidas sin llegar al mínimo del rango.
        if ($fails >= self::DELOAD_AFTER_FAILS) {
            $weight = StrengthCalculator::roundToPlate($base * self::DELOAD_FACTOR, StrengthCalculator::LOAD_STEP);

            return self::result($scheme, $weight, $repsMin, $repsMin, $repsMax, $sets, [], true, null, null, sprintf(
                'Descarga: llevas %s seguidas sin llegar a %d repeticiones en todas las series. '
                . 'Baja un 10 %%, hoy %s kg × %d, y vuelve a subir desde ahí con las series limpias.',
                plural($fails, 'sesión', 'sesiones'),
                $repsMin,
                self::kg($weight),
                $repsMin
            ));
        }

        if ($lastWork === []) {
            // Primer día con el peso que dejó el test de fuerza.
            $weight = StrengthCalculator::roundToPlate($base, StrengthCalculator::LOAD_STEP);

            return self::result($scheme, $weight, $repsMin, $repsMin, $repsMax, $sets, [], false, null, null, sprintf(
                '%s: empieza con %s kg, %d series de %d-%d repeticiones. Es el peso de arranque que salió de tu test de fuerza.',
                self::schemeLabel($scheme),
                self::kg($weight),
                $sets,
                $repsMin,
                $repsMax
            ));
        }

        return $scheme === 'linear'
            ? self::planLinear($lastWork, $base, $repsMin, $repsMax, $sets, $increment)
            : self::planDouble($lastWork, $base, $repsMin, $repsMax, $sets, $increment);
    }

    /**
     * Progresión lineal: se sube el peso solo si TODAS las series de la
     * última sesión cayeron dentro del rango (es decir, ninguna por
     * debajo del mínimo). Si alguna se quedó corta, se repite el peso.
     *
     * @param array<int, array<string, mixed>> $lastWork
     */
    private static function planLinear(
        array $lastWork,
        float $base,
        int $repsMin,
        int $repsMax,
        int $sets,
        float $increment
    ): array {
        $completo = self::allAtLeast($lastWork, $repsMin) && count($lastWork) >= $sets;

        if ($completo) {
            $weight = StrengthCalculator::roundToPlate($base + $increment, StrengthCalculator::LOAD_STEP);

            return self::result('linear', $weight, $repsMin, $repsMin, $repsMax, $sets, [], false, null, null, sprintf(
                'Progresión lineal: hoy %s kg, %d series de %d-%d. Subes %s kg porque la última vez completaste todas las series dentro del rango.',
                self::kg($weight),
                $sets,
                $repsMin,
                $repsMax,
                self::kg($increment)
            ));
        }

        $weight = StrengthCalculator::roundToPlate($base, StrengthCalculator::LOAD_STEP);

        return self::result('linear', $weight, $repsMin, $repsMin, $repsMax, $sets, [], false, null, null, sprintf(
            'Progresión lineal: repite %s kg, %d series de %d-%d. Cuando saques las %s con al menos %d repeticiones, subirás %s kg.',
            self::kg($weight),
            $sets,
            $repsMin,
            $repsMax,
            plural($sets, 'serie', 'series'),
            $repsMin,
            self::kg($increment)
        ));
    }

    /**
     * Doble progresión: primero se sube de repeticiones hasta el tope del
     * rango; cuando TODAS las series llegan al máximo, se sube el peso y
     * se vuelve al mínimo del rango.
     *
     * @param array<int, array<string, mixed>> $lastWork
     */
    private static function planDouble(
        array $lastWork,
        float $base,
        int $repsMin,
        int $repsMax,
        int $sets,
        float $increment
    ): array {
        $techo = self::allAtLeast($lastWork, $repsMax) && count($lastWork) >= $sets;

        if ($techo) {
            $weight = StrengthCalculator::roundToPlate($base + $increment, StrengthCalculator::LOAD_STEP);

            return self::result('double', $weight, $repsMin, $repsMin, $repsMax, $sets, [], false, null, null, sprintf(
                'Doble progresión: llegaste a %d repeticiones en todas las series, así que hoy subes a %s kg y vuelves a %d.',
                $repsMax,
                self::kg($weight),
                $repsMin
            ));
        }

        // Objetivo de hoy: una repetición más que la peor serie de la
        // última sesión, sin pasarse del techo del rango.
        $peor    = self::minReps($lastWork);
        $objetivo = max($repsMin, min($repsMax, $peor + 1));
        $weight   = StrengthCalculator::roundToPlate($base, StrengthCalculator::LOAD_STEP);

        return self::result('double', $weight, $objetivo, $repsMin, $repsMax, $sets, [], false, null, null, sprintf(
            'Doble progresión: mantén %s kg y busca %d repeticiones en las %s (la última vez te quedaste en %d). Cuando saques %d en todas, subes a %s kg y vuelves a %d.',
            self::kg($weight),
            $objetivo,
            plural($sets, 'serie', 'series'),
            $peor,
            $repsMax,
            self::kg(StrengthCalculator::roundToPlate($base + $increment, StrengthCalculator::LOAD_STEP)),
            $repsMin
        ));
    }

    /**
     * Ciclo 5/3/1. El estado guarda la semana (1-4) y el máximo de trabajo
     * (training max). Si todavía no hay máximo de trabajo, se estima con
     * el 90 % del mejor 1RM que haya en el historial.
     *
     * @param array<string, mixed>             $state
     * @param array<int, array<string, mixed>> $history
     */
    private static function plan531(array $state, array $history, float $increment, int $fails): ?array
    {
        $week = (int) ($state['week'] ?? 1);
        $week = $week >= 1 && $week <= 4 ? $week : 1;

        $trainingMax = isset($state['training_max']) ? (float) $state['training_max'] : 0.0;

        if ($trainingMax <= 0) {
            $trainingMax = self::estimateTrainingMax($history);
        }

        if ($trainingMax <= 0) {
            return null;
        }

        // Dos sesiones falladas seguidas: se recorta el máximo de trabajo.
        $descargaForzada = $fails >= self::DELOAD_AFTER_FAILS;
        if ($descargaForzada) {
            $trainingMax = StrengthCalculator::roundToPlate($trainingMax * self::DELOAD_FACTOR, StrengthCalculator::LOAD_STEP);
        }

        $semana = self::CYCLE_531[$week];
        $sets   = [];

        foreach ($semana['sets'] as $index => [$percent, $reps]) {
            $esUltima = $index === count($semana['sets']) - 1;

            $sets[] = [
                'weight_kg' => StrengthCalculator::roundToPlate($trainingMax * $percent / 100, StrengthCalculator::LOAD_STEP),
                'reps'      => $reps,
                'amrap'     => $semana['amrap'] && $esUltima,
                'label'     => $percent . ' %',
            ];
        }

        $ultima  = $sets[count($sets) - 1];
        $repsTop = (int) $ultima['reps'];

        if ($semana['deload']) {
            $texto = sprintf(
                'Semana 4 de 5/3/1: descarga. 3 series de 5 suaves (40 %%, 50 %% y 60 %%), la más alta a %s kg. '
                . 'No aprietes: esta semana sirve para llegar entero al ciclo siguiente.',
                self::kg((float) $ultima['weight_kg'])
            );
        } else {
            $texto = sprintf(
                'Semana %d de 5/3/1: 3 series de %d (%s), la última a %s kg y a tope (haz todas las repeticiones que puedas). Máximo de trabajo: %s kg.',
                $week,
                $repsTop,
                implode(', ', array_map(static fn (array $s): string => (string) $s['label'], $sets)),
                self::kg((float) $ultima['weight_kg']),
                self::kg($trainingMax)
            );
        }

        if ($descargaForzada) {
            $texto .= sprintf(
                ' Además, como llevas %s seguidas quedándote corto, se ha bajado un 10 %% el máximo de trabajo.',
                plural($fails, 'sesión', 'sesiones')
            );
        }

        return self::result(
            'wave531',
            (float) $ultima['weight_kg'],
            $repsTop,
            $repsTop,
            $repsTop,
            count($sets),
            $sets,
            $semana['deload'] || $descargaForzada,
            $week,
            $trainingMax,
            $texto
        );
    }

    // =================================================================
    // Estado entre sesiones
    // =================================================================

    /**
     * Estado siguiente después de cerrar una sesión de este ejercicio.
     *
     * En lineal y doble progresión solo se recuerda el peso que se movió
     * (así el plan tiene de dónde partir aunque el historial cambie). En
     * 5/3/1 se avanza la semana y, al cerrar la cuarta, empieza un ciclo
     * nuevo con el máximo de trabajo un escalón más alto.
     *
     * @param array<string, mixed>             $state    estado actual
     * @param array<int, array<string, mixed>> $sessionSets series de la sesión recién cerrada
     * @return array<string, mixed> estado nuevo
     */
    public static function advanceState(string $scheme, array $state, array $sessionSets, string $muscleGroup): array
    {
        if (!self::isScheme($scheme) || $scheme === 'none') {
            return $state;
        }

        $work = self::workSets($sessionSets);

        if ($scheme === 'wave531') {
            $week        = (int) ($state['week'] ?? 1);
            $week        = $week >= 1 && $week <= 4 ? $week : 1;
            $trainingMax = (float) ($state['training_max'] ?? 0);

            if ($trainingMax <= 0 && $work !== []) {
                $trainingMax = self::trainingMaxFromSets($work);
            }

            $siguiente = $week === 4 ? 1 : $week + 1;

            // Al cerrar el ciclo completo, el máximo de trabajo sube un escalón.
            if ($week === 4 && $trainingMax > 0) {
                $trainingMax = StrengthCalculator::roundToPlate(
                    $trainingMax + self::increment($muscleGroup),
                    StrengthCalculator::LOAD_STEP
                );
            }

            $state['week']        = $siguiente;
            $state['training_max'] = round($trainingMax, 2);
            $state['cycle']       = (int) ($state['cycle'] ?? 1) + ($week === 4 ? 1 : 0);

            return $state;
        }

        if ($work !== []) {
            $state['weight'] = round((float) self::topWeight($work), 2);
        }

        return $state;
    }

    /**
     * Estado inicial de un ejercicio al elegir esquema o al rellenar los
     * pesos de arranque desde el test de fuerza.
     *
     * @return array<string, mixed>
     */
    public static function initialState(string $scheme, float $oneRepMax, float $startWeight = 0.0): array
    {
        if ($scheme === 'wave531') {
            return [
                'week'         => 1,
                'cycle'        => 1,
                'training_max' => round(StrengthCalculator::roundToPlate(
                    $oneRepMax * self::TRAINING_MAX_PERCENT,
                    StrengthCalculator::LOAD_STEP
                ), 2),
            ];
        }

        if ($startWeight > 0) {
            return ['weight' => round($startWeight, 2)];
        }

        return [];
    }

    // =================================================================
    // Lectura de la base de datos
    // =================================================================

    /**
     * Plan de hoy para un ejercicio de una rutina. Devuelve null si el
     * ejercicio no es del usuario, no tiene plan o no hay con qué calcular.
     *
     * @return array<string, mixed>|null
     */
    public static function next(int $routineExerciseId, int $userId, ?int $excludeSessionId = null): ?array
    {
        $row = self::routineExercise($routineExerciseId, $userId);

        if ($row === null) {
            return null;
        }

        $history = self::history($userId, (int) $row['exercise_id'], self::HISTORY_SESSIONS, $excludeSessionId);

        return self::plan(
            (string) $row['progression'],
            $row,
            self::decodeState($row['progression_state'] ?? null),
            $history,
            (string) ($row['muscle_group'] ?? '')
        );
    }

    /**
     * Fila de routine_exercises con el grupo muscular del ejercicio,
     * comprobando que la rutina es del usuario.
     *
     * @return array<string, mixed>|null
     */
    public static function routineExercise(int $routineExerciseId, int $userId): ?array
    {
        return Database::fetch(
            'SELECT re.*, e.muscle_group, e.name AS exercise_name
             FROM routine_exercises re
             INNER JOIN routine_days d ON d.id = re.routine_day_id
             INNER JOIN routines r     ON r.id = d.routine_id
             INNER JOIN exercises e    ON e.id = re.exercise_id
             WHERE re.id = ? AND r.user_id = ?
             LIMIT 1',
            [$routineExerciseId, $userId]
        );
    }

    /**
     * Últimas sesiones del usuario en un ejercicio, de la más reciente a
     * la más antigua, con sus series efectivas. Lo usan el plan de
     * progresión y la mini-gráfica del entreno.
     *
     * @return array<int, array{session_id:int, date:string, sets:array<int, array<string, mixed>>}>
     */
    public static function history(int $userId, int $exerciseId, int $limit = self::HISTORY_SESSIONS, ?int $excludeSessionId = null): array
    {
        $limit = max(1, min(50, $limit));

        $sql = 'SELECT ws.session_id, s.session_date, ws.weight_kg, ws.assist_kg, ws.reps, ws.rpe, ws.estimated_1rm, ws.set_number
                FROM workout_sets ws
                INNER JOIN workout_sessions s ON s.id = ws.session_id
                WHERE ws.user_id = ? AND ws.exercise_id = ? AND ws.is_warmup = 0 AND ws.reps > 0';

        $params = [$userId, $exerciseId];

        if ($excludeSessionId !== null) {
            $sql     .= ' AND ws.session_id <> ?';
            $params[] = $excludeSessionId;
        }

        $sql .= ' ORDER BY s.session_date DESC, ws.session_id DESC, ws.set_number ASC, ws.id ASC';

        $rows     = Database::fetchAll($sql, $params);
        $sessions = [];

        foreach ($rows as $row) {
            $key = (int) $row['session_id'];

            if (!isset($sessions[$key])) {
                if (count($sessions) >= $limit) {
                    continue;
                }

                $sessions[$key] = [
                    'session_id' => $key,
                    'date'       => (string) $row['session_date'],
                    'sets'       => [],
                ];
            }

            $sessions[$key]['sets'][] = [
                'weight_kg'     => (float) $row['weight_kg'],
                'assist_kg'     => $row['assist_kg'] === null ? null : (float) $row['assist_kg'],
                'reps'          => (int) $row['reps'],
                'rpe'           => $row['rpe'] === null ? null : (float) $row['rpe'],
                'estimated_1rm' => $row['estimated_1rm'] === null ? null : (float) $row['estimated_1rm'],
                'is_warmup'     => 0,
            ];
        }

        return array_values($sessions);
    }

    /**
     * Avanza el estado de progresión de todos los ejercicios de la rutina
     * que se acaban de entrenar. Se llama al cerrar la sesión.
     *
     * @return int cuántos ejercicios han avanzado de estado
     */
    public static function advanceSession(int $userId, int $sessionId): int
    {
        $session = Database::fetch(
            'SELECT id, routine_day_id FROM workout_sessions WHERE id = ? AND user_id = ? LIMIT 1',
            [$sessionId, $userId]
        );

        if ($session === null || $session['routine_day_id'] === null) {
            return 0;
        }

        // Semana de descarga: el plan se queda donde estaba. Una semana
        // suave no es ni una subida ni un fallo.
        if (DeloadService::isActive($userId)) {
            return 0;
        }

        $items = Database::fetchAll(
            'SELECT re.id, re.exercise_id, re.progression, re.progression_state, e.muscle_group
             FROM routine_exercises re
             INNER JOIN exercises e ON e.id = re.exercise_id
             WHERE re.routine_day_id = ? AND re.progression <> ' . "'none'",
            [(int) $session['routine_day_id']]
        );

        if ($items === []) {
            return 0;
        }

        $cambiados = 0;

        foreach ($items as $item) {
            $sets = Database::fetchAll(
                'SELECT weight_kg, reps, rpe, is_warmup FROM workout_sets
                 WHERE session_id = ? AND exercise_id = ? AND user_id = ?',
                [$sessionId, (int) $item['exercise_id'], $userId]
            );

            // Si no se entrenó ese ejercicio en la sesión, el plan no avanza.
            if (self::workSets($sets) === []) {
                continue;
            }

            $nuevo = self::advanceState(
                (string) $item['progression'],
                self::decodeState($item['progression_state'] ?? null),
                $sets,
                (string) $item['muscle_group']
            );

            Database::update(
                'routine_exercises',
                ['progression_state' => self::encodeState($nuevo)],
                ['id' => (int) $item['id']]
            );

            $cambiados++;
        }

        return $cambiados;
    }

    /**
     * Guarda el esquema (y, si cambia, reinicia el estado) de un ejercicio.
     */
    public static function setScheme(int $routineExerciseId, int $userId, string $scheme, float $oneRepMax = 0.0): bool
    {
        $row = self::routineExercise($routineExerciseId, $userId);

        if ($row === null || !self::isScheme($scheme)) {
            return false;
        }

        if ((string) $row['progression'] === $scheme) {
            return true;
        }

        // Al cambiar de esquema el estado empieza de cero: la semana del
        // ciclo anterior no significa nada en el nuevo. Lo único que se
        // conserva es el peso de arranque, que vale para cualquiera.
        $anterior = self::decodeState($row['progression_state'] ?? null);
        $estado   = [];

        if ((float) ($anterior['weight'] ?? 0) > 0) {
            $estado['weight'] = (float) $anterior['weight'];
        }

        if ($scheme === 'wave531') {
            if ($oneRepMax <= 0) {
                $oneRepMax = self::bestOneRepMax($userId, (int) $row['exercise_id']);
            }

            $estado += self::initialState('wave531', $oneRepMax);
        }

        Database::update('routine_exercises', [
            'progression'       => $scheme,
            'progression_state' => $scheme === 'none' ? null : self::encodeState($estado),
        ], ['id' => $routineExerciseId]);

        return true;
    }

    /** Mejor 1RM estimado del usuario en un ejercicio (0 si no hay). */
    public static function bestOneRepMax(int $userId, int $exerciseId): float
    {
        return (float) Database::value(
            'SELECT COALESCE(MAX(estimated_1rm), 0) FROM workout_sets
             WHERE user_id = ? AND exercise_id = ? AND is_warmup = 0',
            [$userId, $exerciseId]
        );
    }

    // =================================================================
    // Utilidades
    // =================================================================

    /**
     * Descodifica progression_state. Acepta null, cadena JSON o array,
     * y nunca lanza: un estado ilegible se trata como estado vacío.
     *
     * @return array<string, mixed>
     */
    public static function decodeState(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string, mixed> $state */
    public static function encodeState(array $state): ?string
    {
        if ($state === []) {
            return null;
        }

        $json = json_encode($state, JSON_UNESCAPED_UNICODE);

        return $json === false ? null : $json;
    }

    /**
     * Series efectivas: fuera calentamientos y series sin repeticiones.
     *
     * @param array<int, array<string, mixed>> $sets
     * @return array<int, array<string, mixed>>
     */
    public static function workSets(array $sets): array
    {
        return array_values(array_filter($sets, static function (array $set): bool {
            return (int) ($set['is_warmup'] ?? 0) !== 1 && (int) ($set['reps'] ?? 0) > 0;
        }));
    }

    /**
     * Cuántas sesiones SEGUIDAS (empezando por la más reciente) se han
     * fallado: alguna serie efectiva por debajo del mínimo del rango.
     *
     * @param array<int, array<string, mixed>> $history
     */
    public static function failStreak(array $history, int $repsMin): int
    {
        $racha = 0;

        foreach ($history as $session) {
            $work = self::workSets($session['sets'] ?? []);

            // Una sesión en la que no se tocó el ejercicio no rompe la racha.
            if ($work === []) {
                continue;
            }

            if (self::allAtLeast($work, $repsMin)) {
                break;
            }

            $racha++;
        }

        return $racha;
    }

    /**
     * Incremento de carga según el grupo muscular (5 kg abajo, 2,5 arriba).
     */
    public static function increment(string $muscleGroup): float
    {
        return in_array($muscleGroup, ['legs', 'glutes', 'hamstrings'], true)
            ? StrengthCalculator::LOWER_BODY_INCREMENT
            : StrengthCalculator::UPPER_BODY_INCREMENT;
    }

    /** @param array<int, array<string, mixed>> $sets */
    private static function topWeight(array $sets): ?float
    {
        $top = null;

        foreach ($sets as $set) {
            $weight = (float) ($set['weight_kg'] ?? 0);

            if ($top === null || $weight > $top) {
                $top = $weight;
            }
        }

        return $top;
    }

    /** @param array<int, array<string, mixed>> $sets */
    private static function minReps(array $sets): int
    {
        $min = PHP_INT_MAX;

        foreach ($sets as $set) {
            $min = min($min, (int) ($set['reps'] ?? 0));
        }

        return $min === PHP_INT_MAX ? 0 : $min;
    }

    /** @param array<int, array<string, mixed>> $sets */
    private static function allAtLeast(array $sets, int $reps): bool
    {
        foreach ($sets as $set) {
            if ((int) ($set['reps'] ?? 0) < $reps) {
                return false;
            }
        }

        return $sets !== [];
    }

    /** Peso guardado por el test de fuerza, si lo hay. */
    private static function stateWeight(array $state): ?float
    {
        $weight = (float) ($state['weight'] ?? 0);

        return $weight > 0 ? $weight : null;
    }

    /**
     * Máximo de trabajo estimado a partir del historial: 90 % del mejor
     * 1RM (Epley) que aparezca en las sesiones que tenemos.
     *
     * @param array<int, array<string, mixed>> $history
     */
    private static function estimateTrainingMax(array $history): float
    {
        $mejor = 0.0;

        foreach ($history as $session) {
            $mejor = max($mejor, self::trainingMaxFromSets(self::workSets($session['sets'] ?? [])));
        }

        return $mejor;
    }

    /**
     * Máximo de trabajo (90 % del mejor 1RM) que sale de unas series.
     *
     * @param array<int, array<string, mixed>> $sets
     */
    private static function trainingMaxFromSets(array $sets): float
    {
        $mejor = 0.0;

        foreach ($sets as $set) {
            $oneRm = StrengthCalculator::epley1rm((float) ($set['weight_kg'] ?? 0), (int) ($set['reps'] ?? 0));

            if ($oneRm !== null) {
                $mejor = max($mejor, $oneRm);
            }
        }

        return $mejor > 0
            ? StrengthCalculator::roundToPlate($mejor * self::TRAINING_MAX_PERCENT, StrengthCalculator::LOAD_STEP)
            : 0.0;
    }

    /** Peso en texto, sin ceros de más: «82,5», «85». */
    private static function kg(float $value): string
    {
        $text = number_format($value, 1, ',', '.');

        return str_ends_with($text, ',0') ? substr($text, 0, -2) : $text;
    }

    /**
     * Da forma al resultado de plan().
     *
     * @param array<int, array{weight_kg:float, reps:int, amrap:bool, label:string}> $sets
     * @return array<string, mixed>
     */
    private static function result(
        string $scheme,
        float $weight,
        int $reps,
        int $repsMin,
        int $repsMax,
        int $setsCount,
        array $sets,
        bool $deload,
        ?int $week,
        ?float $trainingMax,
        string $text
    ): array {
        return [
            'scheme'       => $scheme,
            'scheme_label' => self::schemeLabel($scheme),
            'weight_kg'    => round($weight, 2),
            'reps'         => $reps,
            'reps_min'     => $repsMin,
            'reps_max'     => $repsMax,
            'sets_count'   => $setsCount,
            'sets'         => $sets,
            'text'         => $text,
            'deload'       => $deload,
            'week'         => $week,
            'training_max' => $trainingMax === null ? null : round($trainingMax, 2),
        ];
    }
}

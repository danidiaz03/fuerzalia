<?php
/**
 * Fuerzalia - Test de fuerza inicial (entrenar-mejor).
 *
 * El primer día nadie sabe con cuánto peso empezar, y poner un número al
 * azar es la forma más rápida de lesionarse o de aburrirse. El test lo
 * resuelve con una pregunta que cualquiera sabe contestar: «¿cuánto peso
 * puedes levantar y cuántas veces?».
 *
 * Con esa respuesta:
 *   1. se estima el 1RM con la fórmula de Epley (StrengthCalculator),
 *   2. se guarda como récord personal de tipo e1rm y origen 'test',
 *   3. se calculan los pesos de arranque de la rutina: un 70 % del 1RM,
 *      que es una carga con la que se hacen unas 10-12 repeticiones
 *      cómodas, redondeada al disco de 2,5 kg.
 *
 * Esos pesos de arranque se guardan en routine_exercises.progression_state
 * para que el plan de progresión tenga de dónde partir desde el primer día.
 */

declare(strict_types=1);

final class StrengthTestService
{
    /**
     * Porcentaje del 1RM que se propone como peso de arranque. Con el 70 %
     * salen unas 10-12 repeticiones: sobra margen para aprender la técnica
     * y para que la progresión tenga recorrido.
     */
    public const START_PERCENT = 0.70;

    /** Mínimo y máximo de ejercicios que se piden en el test. */
    public const MIN_EXERCISES = 3;
    public const MAX_EXERCISES = 5;

    /**
     * Ejercicios básicos que se ofrecen, por nombre del catálogo. Se
     * resuelven al vuelo: si una instalación no tiene alguno, sencillamente
     * no aparece.
     *
     * @var array<int, array{name:string, hint:string}>
     */
    public const BASICS = [
        ['name' => 'Sentadilla trasera',        'hint' => 'Con barra en la espalda. Si aún no la haces, usa la sentadilla goblet.'],
        ['name' => 'Press de banca con barra',  'hint' => 'Tumbado, bajando la barra al pecho con control.'],
        ['name' => 'Peso muerto convencional',  'hint' => 'Desde el suelo, con la espalda recta.'],
        ['name' => 'Press militar con barra',   'hint' => 'De pie, empujando por encima de la cabeza.'],
        ['name' => 'Remo con barra',            'hint' => 'Tronco inclinado, llevando la barra al ombligo.'],
        ['name' => 'Hip thrust',                'hint' => 'Espalda apoyada en un banco, empujando con el glúteo.'],
        ['name' => 'Sentadilla goblet',         'hint' => 'Con una mancuerna o pesa rusa contra el pecho.'],
    ];

    /**
     * Los ejercicios del test que existen en esta instalación, con su id.
     *
     * @return array<int, array{id:int, name:string, muscle_group:string, hint:string}>
     */
    public static function exercises(int $userId): array
    {
        $index = [];
        foreach (Exercise::available($userId) as $exercise) {
            $clave = normalize_text((string) $exercise['name']);

            if ($clave !== '' && !isset($index[$clave])) {
                $index[$clave] = $exercise;
            }
        }

        $salida = [];

        foreach (self::BASICS as $basic) {
            $clave = normalize_text($basic['name']);

            if (!isset($index[$clave])) {
                continue;
            }

            $salida[] = [
                'id'           => (int) $index[$clave]['id'],
                'name'         => (string) $index[$clave]['name'],
                'muscle_group' => (string) $index[$clave]['muscle_group'],
                'hint'         => $basic['hint'],
            ];
        }

        return $salida;
    }

    /**
     * Convierte las respuestas del formulario en estimaciones.
     *
     * Es una función pura: entra «peso × repeticiones» y sale el 1RM
     * estimado y el peso de arranque. Se descartan las filas vacías, las
     * de peso 0 y las de más de 15 repeticiones (ahí la fórmula de Epley
     * ya no es fiable y preferimos no inventar una marca).
     *
     * @param array<int, array{exercise_id:int, weight_kg:float, reps:int}> $answers
     * @return array<int, array{exercise_id:int, weight_kg:float, reps:int, one_rm:float, start_kg:float}>
     */
    public static function estimate(array $answers): array
    {
        $salida = [];

        foreach ($answers as $answer) {
            $exerciseId = (int) ($answer['exercise_id'] ?? 0);
            $weight     = (float) ($answer['weight_kg'] ?? 0);
            $reps       = (int) ($answer['reps'] ?? 0);

            if ($exerciseId <= 0 || $weight <= 0 || $reps <= 0) {
                continue;
            }

            $oneRm = StrengthCalculator::epley1rm($weight, $reps);

            if ($oneRm === null) {
                continue;
            }

            $salida[] = [
                'exercise_id' => $exerciseId,
                'weight_kg'   => round($weight, 2),
                'reps'        => $reps,
                'one_rm'      => $oneRm,
                'start_kg'    => self::startingLoad($oneRm),
            ];
        }

        return $salida;
    }

    /** Peso de arranque a partir de un 1RM: el 70 %, al disco de 2,5 kg. */
    public static function startingLoad(float $oneRepMax): float
    {
        return StrengthCalculator::roundToPlate(
            $oneRepMax * self::START_PERCENT,
            StrengthCalculator::LOAD_STEP
        );
    }

    /**
     * Guarda las estimaciones como récords personales de origen 'test'.
     *
     * No pisa lo anterior: si repites el test, queda una fila nueva con la
     * fecha de hoy, igual que pasa con los récords de los entrenos.
     *
     * @param array<int, array<string, mixed>> $estimates salida de estimate()
     * @return int cuántos se han guardado
     */
    public static function saveRecords(int $userId, array $estimates): int
    {
        $ahora    = date('Y-m-d H:i:s');
        $guardados = 0;

        foreach ($estimates as $estimate) {
            PersonalRecord::add(
                $userId,
                (int) $estimate['exercise_id'],
                'e1rm',
                (float) $estimate['one_rm'],
                null,
                $ahora,
                'test'
            );

            $guardados++;
        }

        return $guardados;
    }

    /**
     * Pesos de arranque por ejercicio, en el formato que espera
     * RoutineService::applyStartingLoads().
     *
     * @param array<int, array<string, mixed>> $estimates
     * @return array<int, float> exercise_id => peso de arranque
     */
    public static function startingLoads(array $estimates): array
    {
        $loads = [];

        foreach ($estimates as $estimate) {
            $loads[(int) $estimate['exercise_id']] = (float) $estimate['start_kg'];
        }

        return $loads;
    }

    /**
     * Rellena los pesos de arranque de la rutina ACTIVA del usuario.
     *
     * @param array<int, float> $startingLoads exercise_id => peso
     * @return int cuántos ejercicios se han rellenado
     */
    public static function applyToActiveRoutine(int $userId, array $startingLoads): int
    {
        if ($startingLoads === []) {
            return 0;
        }

        $routine = Database::fetch(
            'SELECT id FROM routines WHERE user_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1',
            [$userId]
        );

        if ($routine === null) {
            return 0;
        }

        return RoutineService::applyStartingLoads((int) $routine['id'], $startingLoads);
    }

    /**
     * Pesos de arranque guardados del último test de fuerza del usuario.
     *
     * Los usa la rutina generada por la IA para nacer ya con los pesos
     * puestos. Si el usuario nunca ha hecho el test, devuelve vacío.
     *
     * @return array<int, float> exercise_id => peso de arranque
     */
    public static function startingLoadsForUser(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT pr.exercise_id, pr.value
             FROM personal_records pr
             WHERE pr.user_id = ? AND pr.kind = ' . "'e1rm'" . ' AND pr.source = ' . "'test'" . '
               AND pr.id = (SELECT MAX(p2.id) FROM personal_records p2
                            WHERE p2.user_id = pr.user_id AND p2.exercise_id = pr.exercise_id
                              AND p2.kind = ' . "'e1rm'" . ' AND p2.source = ' . "'test'" . ')',
            [$userId]
        );

        $loads = [];

        foreach ($rows as $row) {
            $loads[(int) $row['exercise_id']] = self::startingLoad((float) $row['value']);
        }

        return $loads;
    }
}

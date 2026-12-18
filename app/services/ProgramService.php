<?php
/**
 * Fuerzalia - Programas de varias semanas (entrenador-y-grupos).
 *
 * El entrenador monta un bloque de 4 a 12 semanas diciendo qué rutina
 * suya toca cada semana (puede repetir la misma con una nota de
 * progresión del tipo «+2,5 kg en básicos») y se lo asigna a un cliente
 * DE GOLPE: no hay que acordarse de nada más.
 *
 * A partir de ahí manda el calendario: cada lunes el cron
 * (database/cron/avisos.php) llama a advance(), que sube la semana,
 * copia la rutina de esa semana a la cuenta del cliente marcándola
 * activa y le avisa al móvil. Cuando se pasa de la última semana el
 * programa se da por terminado.
 *
 * Lo que llega al cliente son SIEMPRE copias suyas (CoachService::
 * assignRoutine), así que puede editarlas y el entrenador no las toca.
 * Si la relación deja de estar activa, el programa se cancela solo.
 */

declare(strict_types=1);

final class ProgramService
{
    // =================================================================
    // 1. Montar el programa
    // =================================================================

    /**
     * Guarda lo que toca una semana. Solo admite rutinas y planes que
     * sean del propio entrenador.
     *
     * @return array{ok:bool, message:string}
     */
    public static function saveWeek(
        int $programId,
        int $coachId,
        int $weekNumber,
        ?int $routineId,
        ?int $dietPlanId,
        ?string $progressionNote,
        bool $checkinRequired
    ): array {
        $program = CoachProgram::findForCoach($programId, $coachId);

        if ($program === null) {
            return ['ok' => false, 'message' => 'Ese programa no es tuyo.'];
        }

        if ($weekNumber < 1 || $weekNumber > (int) $program['weeks']) {
            return ['ok' => false, 'message' => 'Esa semana no existe en el programa.'];
        }

        if ($routineId !== null && Routine::findForUser($routineId, $coachId) === null) {
            return ['ok' => false, 'message' => 'Esa rutina no es tuya o ya no existe.'];
        }

        if ($dietPlanId !== null && DietPlan::findForUser($dietPlanId, $coachId) === null) {
            return ['ok' => false, 'message' => 'Ese plan de dieta no es tuyo o ya no existe.'];
        }

        Database::update('coach_program_weeks', [
            'routine_id'       => $routineId,
            'diet_plan_id'     => $dietPlanId,
            'progression_note' => $progressionNote === null || trim($progressionNote) === ''
                ? null
                : mb_substr(trim($progressionNote), 0, 255),
            'checkin_required' => $checkinRequired ? 1 : 0,
        ], ['program_id' => $programId, 'week_number' => $weekNumber]);

        return ['ok' => true, 'message' => 'Semana ' . $weekNumber . ' guardada.'];
    }

    // =================================================================
    // 2. Asignarlo a un cliente
    // =================================================================

    /**
     * Asigna el programa entero a un cliente y le deja ya puesta la
     * rutina de la primera semana.
     *
     * @return array{ok:bool, message:string, assignment_id?:int}
     */
    public static function assign(
        int $programId,
        int $coachId,
        int $clientId,
        string $startedOn,
        string $coachName,
        array $extra = []
    ): array {
        $program = CoachProgram::findForCoach($programId, $coachId);

        if ($program === null) {
            return ['ok' => false, 'message' => 'Ese programa no es tuyo.'];
        }

        if (!CoachClient::isCoachOf($coachId, $clientId)) {
            return ['ok' => false, 'message' => 'Esa persona no es cliente tuyo.'];
        }

        if (ProgramAssignment::activeFor($programId, $clientId) !== null) {
            return ['ok' => false, 'message' => 'Ya está siguiendo este programa.'];
        }

        $semanasConRutina = (int) Database::value(
            'SELECT COUNT(*) FROM coach_program_weeks WHERE program_id = ? AND routine_id IS NOT NULL',
            [$programId]
        );

        if ($semanasConRutina === 0) {
            return ['ok' => false, 'message' => 'Ponle una rutina al menos a una semana antes de asignarlo.'];
        }

        $startedOn = self::validDate($startedOn);

        // alta-entrenador: objetivos, día del check-in y bienvenida.
        $kcal    = (int) ($extra['target_kcal'] ?? 0);
        $protein = (int) ($extra['target_protein_g'] ?? 0);
        $dia     = (int) ($extra['checkin_day'] ?? 0);
        $hola    = trim((string) ($extra['welcome_message'] ?? ''));

        $assignmentId = Database::insert('program_assignments', [
            'program_id'       => $programId,
            'client_id'        => $clientId,
            'started_on'       => $startedOn,
            'current_week'     => 1,
            'status'           => 'active',
            'last_advanced_on' => $startedOn,
            'target_kcal'      => $kcal >= 800 && $kcal <= 8000 ? $kcal : null,
            'target_protein_g' => $protein > 0 && $protein <= 500 ? $protein : null,
            'checkin_day'      => $dia >= 1 && $dia <= 7 ? $dia : null,
            'welcome_message'  => $hola === '' ? null : mb_substr($hola, 0, 1000),
        ]);

        // Si ya seguía otro programa de este entrenador, ese se para: se
        // sigue uno cada vez.
        Database::query(
            "UPDATE program_assignments a
             INNER JOIN coach_programs p ON p.id = a.program_id
             SET a.status = 'cancelled'
             WHERE a.client_id = ? AND p.coach_id = ? AND a.status = 'active' AND a.id <> ?",
            [$clientId, $coachId, $assignmentId]
        );

        if ($hola !== '') {
            CoachMessage::sendFrom($coachId, $clientId, $coachId, $hola);
        }

        self::applyWeek($assignmentId, $programId, $clientId, $coachId, $coachName, 1, (string) $program['name']);

        return [
            'ok'            => true,
            'message'       => 'Programa asignado. Ya tiene la rutina de la semana 1 en su cuenta.',
            'assignment_id' => $assignmentId,
        ];
    }

    /**
     * Copia a la cuenta del cliente lo que toca esa semana y le avisa.
     *
     * @return bool ¿se le ha copiado alguna rutina?
     */
    public static function applyWeek(
        int $assignmentId,
        int $programId,
        int $clientId,
        int $coachId,
        string $coachName,
        int $weekNumber,
        string $programName
    ): bool {
        $program = CoachProgram::find($programId);
        $week    = CoachProgram::weekFor(
            $programId,
            $weekNumber,
            (int) ($program['weeks'] ?? 0),
            (int) ($program['open_ended'] ?? 0) === 1
        );

        if ($week === null) {
            return false;
        }

        // En un «sin fin», pasada la plantilla no se vuelve a copiar la
        // rutina cada lunes: ya la tiene.
        if ((int) ($program['open_ended'] ?? 0) === 1 && $weekNumber > (int) ($program['weeks'] ?? 0)) {
            $week['routine_id']   = null;
            $week['diet_plan_id'] = null;
        }

        $nota = trim((string) ($week['progression_note'] ?? ''));
        $hecho = false;

        if ($week['routine_id'] !== null) {
            $resultado = CoachService::assignRoutine($coachId, $clientId, (int) $week['routine_id'], $coachName);
            $hecho     = (bool) $resultado['ok'];
        }

        if ($week['diet_plan_id'] !== null) {
            CoachService::assignDietPlan($coachId, $clientId, (int) $week['diet_plan_id'], $coachName);
        }

        CoachService::notify(
            $clientId,
            $programName . ' · semana ' . $weekNumber,
            $nota !== '' ? $nota : ($hecho
                ? 'Ya tienes la rutina de esta semana en tu cuenta.'
                : 'Empieza la semana ' . $weekNumber . ' de tu programa.'),
            '/mi-entrenador'
        );

        return $hecho;
    }

    // =================================================================
    // 3. El lunes: avanzar de semana
    // =================================================================

    /**
     * Sube una semana a todos los programas en marcha.
     *
     * Idempotente por fecha: si se llama dos veces el mismo día, la
     * segunda no hace nada (`last_advanced_on`). Quien decide que hoy es
     * lunes es el cron, no esta función, para poder probarla con
     * cualquier fecha.
     *
     * @return array{avanzados:int, terminados:int, cancelados:int}
     */
    public static function advance(?string $today = null): array
    {
        $hoy      = $today ?? today();
        $resumen  = ['avanzados' => 0, 'terminados' => 0, 'cancelados' => 0];

        foreach (ProgramAssignment::allActive() as $assignment) {
            $id = (int) $assignment['id'];

            // Ya se avanzó hoy (o el programa empieza hoy mismo).
            if ($assignment['last_advanced_on'] !== null && (string) $assignment['last_advanced_on'] >= $hoy) {
                continue;
            }

            // La relación con el entrenador se ha cortado: el programa para.
            if (!CoachClient::isCoachOf((int) $assignment['coach_id'], (int) $assignment['client_id'])) {
                Database::update('program_assignments', ['status' => 'cancelled'], ['id' => $id]);
                $resumen['cancelados']++;
                continue;
            }

            $siguiente = (int) $assignment['current_week'] + 1;

            if ((int) ($assignment['open_ended'] ?? 0) !== 1 && $siguiente > (int) $assignment['weeks']) {
                Database::update('program_assignments', [
                    'status'           => 'finished',
                    'last_advanced_on' => $hoy,
                ], ['id' => $id]);

                CoachService::notify(
                    (int) $assignment['client_id'],
                    'Has terminado ' . $assignment['program_name'],
                    '¡Programa completado! Habla con ' . $assignment['coach_name'] . ' para el siguiente bloque.',
                    '/mi-entrenador'
                );

                $resumen['terminados']++;
                continue;
            }

            Database::update('program_assignments', [
                'current_week'     => $siguiente,
                'last_advanced_on' => $hoy,
            ], ['id' => $id]);

            self::applyWeek(
                $id,
                (int) $assignment['program_id'],
                (int) $assignment['client_id'],
                (int) $assignment['coach_id'],
                (string) $assignment['coach_name'],
                $siguiente,
                (string) $assignment['program_name']
            );

            $resumen['avanzados']++;
        }

        return $resumen;
    }

    // =================================================================
    // 4. Check-in semanal
    // =================================================================

    /**
     * El check-in que le toca al cliente ahora mismo, o null si no le
     * toca ninguno (no tiene programa, esta semana no lo pide o ya lo
     * ha mandado).
     *
     * @return array<string, mixed>|null
     */
    public static function dueCheckin(int $clientId): ?array
    {
        $assignment = ProgramAssignment::activeForClient($clientId);

        if ($assignment === null) {
            return null;
        }

        $week = CoachProgram::weekFor(
            (int) $assignment['program_id'],
            (int) $assignment['current_week'],
            (int) $assignment['weeks'],
            (int) ($assignment['open_ended'] ?? 0) === 1
        );

        if ($week === null || (int) $week['checkin_required'] !== 1) {
            return null;
        }

        if (Checkin::forWeek((int) $assignment['id'], (int) $assignment['current_week']) !== null) {
            return null;
        }

        return ['assignment' => $assignment, 'week' => $week];
    }

    /**
     * Guarda el check-in del cliente y avisa a su entrenador.
     *
     * @param array<string, mixed> $data
     * @param int[]                $photoIds
     * @return array{ok:bool, message:string}
     */
    public static function saveCheckin(int $assignmentId, int $clientId, array $data, array $photoIds): array
    {
        $assignment = ProgramAssignment::withProgram($assignmentId);

        if ($assignment === null || (int) $assignment['client_id'] !== $clientId) {
            return ['ok' => false, 'message' => 'Ese check-in no es tuyo.'];
        }

        if ((string) $assignment['status'] !== 'active') {
            return ['ok' => false, 'message' => 'Ese programa ya no está en marcha.'];
        }

        // Solo se admiten fotos que sean suyas de verdad, y solo si deja
        // que su entrenador vea fotos (alta-entrenador).
        $fotos    = [];
        $relacion = CoachClient::between((int) $assignment['coach_id'], $clientId);

        if (!CoachClient::shares($relacion)['share_photos']) {
            $photoIds = [];
        }

        // Si no comparte su peso, el check-in tampoco lo lleva.
        if (!CoachClient::shares($relacion)['share_body']) {
            $data['weight_kg'] = null;
        }

        foreach ($photoIds as $photoId) {
            if (ProgressPhoto::findForUser((int) $photoId, $clientId) !== null) {
                $fotos[] = (int) $photoId;
            }
        }

        Checkin::save($assignmentId, (int) $assignment['current_week'], $data, array_slice($fotos, 0, 4));

        CoachService::notify(
            (int) $assignment['coach_id'],
            'Check-in de la semana ' . $assignment['current_week'],
            'Tu cliente ha mandado el parte semanal.',
            '/entrenador/clientes/' . $clientId
        );

        return ['ok' => true, 'message' => '¡Gracias! Tu entrenador ya lo tiene.'];
    }

    /**
     * Todos los check-ins de los programas que este entrenador le ha
     * asignado a un cliente, con su tendencia.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function checkinsFor(int $coachId, int $clientId): array
    {
        $bloques = [];

        foreach (ProgramAssignment::forCoachAndClient($coachId, $clientId) as $assignment) {
            $checkins = Checkin::forAssignment((int) $assignment['id']);

            $bloques[] = [
                'assignment' => $assignment,
                'checkins'   => $checkins,
                'trend'      => Checkin::trend($checkins),
            ];
        }

        return $bloques;
    }

    // =================================================================
    // Utilidades
    // =================================================================

    /** Fecha válida en formato Y-m-d; si no lo es, hoy. */
    private static function validDate(string $date): string
    {
        $dt = date_create_immutable($date);

        return $dt === false ? today() : $dt->format('Y-m-d');
    }
}

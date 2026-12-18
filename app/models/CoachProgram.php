<?php
/**
 * Fuerzalia - Programa del entrenador (entrenador-y-grupos).
 *
 * Un bloque de 4 a 12 semanas con una rutina por semana. El programa es
 * del entrenador y no sale de su cuenta: lo que llega al cliente son
 * COPIAS de la rutina de cada semana, igual que al asignar una rutina
 * suelta (ver ProgramService).
 */

declare(strict_types=1);

final class CoachProgram extends Model
{
    protected static string $table = 'coach_programs';

    /** Semanas que puede durar un programa. */
    public const MIN_SEMANAS = 4;
    public const MAX_SEMANAS = 12;

    /** Recorta la duración pedida al rango admitido. */
    public static function clampWeeks(int $weeks): int
    {
        return max(self::MIN_SEMANAS, min(self::MAX_SEMANAS, $weeks));
    }

    /** Programa de este entrenador, o null si no es suyo. */
    public static function findForCoach(int $id, int $coachId): ?array
    {
        return Database::fetch(
            'SELECT * FROM coach_programs WHERE id = ? AND coach_id = ? LIMIT 1',
            [$id, $coachId]
        );
    }

    /**
     * Programas de un entrenador con cuántas semanas tienen rutina y a
     * cuántos clientes se los ha asignado.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForCoach(int $coachId): array
    {
        return Database::fetchAll(
            "SELECT p.*,
                    (SELECT COUNT(*) FROM coach_program_weeks w
                      WHERE w.program_id = p.id AND w.routine_id IS NOT NULL) AS weeks_ready,
                    (SELECT COUNT(*) FROM program_assignments a
                      WHERE a.program_id = p.id AND a.status = 'active') AS active_assignments
             FROM coach_programs p
             WHERE p.coach_id = ?
             ORDER BY p.id DESC",
            [$coachId]
        );
    }

    /** Crea un programa vacío con sus semanas ya preparadas. */
    public static function createFor(int $coachId, string $name, int $weeks, ?string $description): int
    {
        $weeks = self::clampWeeks($weeks);

        return Database::transaction(static function () use ($coachId, $name, $weeks, $description): int {
            $id = Database::insert('coach_programs', [
                'coach_id'    => $coachId,
                'name'        => mb_substr(trim($name), 0, 120),
                'weeks'       => $weeks,
                'description' => $description === null || trim($description) === '' ? null : mb_substr(trim($description), 0, 2000),
            ]);

            for ($semana = 1; $semana <= $weeks; $semana++) {
                Database::insert('coach_program_weeks', [
                    'program_id'  => $id,
                    'week_number' => $semana,
                ]);
            }

            return $id;
        });
    }

    /**
     * Cambia el nombre, la descripción y la duración. Al alargarlo se
     * crean las semanas que faltan; al acortarlo se borran las de más.
     */
    public static function updateFor(int $id, int $coachId, string $name, int $weeks, ?string $description): bool
    {
        $program = self::findForCoach($id, $coachId);

        if ($program === null) {
            return false;
        }

        $weeks = self::clampWeeks($weeks);

        Database::transaction(static function () use ($id, $name, $weeks, $description): void {
            Database::update('coach_programs', [
                'name'        => mb_substr(trim($name), 0, 120),
                'weeks'       => $weeks,
                'description' => $description === null || trim($description) === '' ? null : mb_substr(trim($description), 0, 2000),
            ], ['id' => $id]);

            Database::query(
                'DELETE FROM coach_program_weeks WHERE program_id = ? AND week_number > ?',
                [$id, $weeks]
            );

            for ($semana = 1; $semana <= $weeks; $semana++) {
                Database::query(
                    'INSERT INTO coach_program_weeks (program_id, week_number)
                     VALUES (?, ?) ON DUPLICATE KEY UPDATE id = id',
                    [$id, $semana]
                );
            }
        });

        return true;
    }

    /**
     * Las semanas de un programa, con el nombre de la rutina y del plan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function weeksOf(int $programId): array
    {
        return Database::fetchAll(
            'SELECT w.*, r.name AS routine_name, d.name AS plan_name
             FROM coach_program_weeks w
             LEFT JOIN routines r ON r.id = w.routine_id
             LEFT JOIN diet_plans d ON d.id = w.diet_plan_id
             WHERE w.program_id = ?
             ORDER BY w.week_number ASC',
            [$programId]
        );
    }

    /**
     * alta-entrenador: el programa que se monta al mandar el primero a un
     * cliente nuevo. La rutina va en la semana 1 (se copia una sola vez:
     * las demás semanas solo avisan) y todas piden check-in. «Sin fin»
     * guarda 4 semanas de plantilla y no se termina nunca.
     */
    public static function createQuick(int $coachId, string $name, int $weeks, bool $openEnded, int $routineId): int
    {
        $id = self::createFor($coachId, $name, $openEnded ? self::MIN_SEMANAS : $weeks, null);

        if ($openEnded) {
            Database::update('coach_programs', ['open_ended' => 1], ['id' => $id]);
        }

        Database::update('coach_program_weeks', ['routine_id' => $routineId], ['program_id' => $id, 'week_number' => 1]);

        return $id;
    }

    /**
     * La semana de plantilla que toca en la semana N de una asignación.
     * En los «sin fin», pasada la última se repite la última.
     */
    public static function weekFor(int $programId, int $weekNumber, int $weeks, bool $openEnded): ?array
    {
        return self::week($programId, $openEnded ? min($weekNumber, max(1, $weeks)) : $weekNumber);
    }

    /** Una semana concreta del programa. */
    public static function week(int $programId, int $weekNumber): ?array
    {
        return Database::fetch(
            'SELECT * FROM coach_program_weeks WHERE program_id = ? AND week_number = ? LIMIT 1',
            [$programId, $weekNumber]
        );
    }
}

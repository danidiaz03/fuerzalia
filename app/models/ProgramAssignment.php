<?php
/**
 * Fuerzalia - Programa en marcha de un cliente (entrenador-y-grupos).
 *
 * Una fila por cliente y programa. `current_week` la sube el cron cada
 * lunes (ProgramService::advance) y `last_advanced_on` evita que una
 * segunda pasada del mismo día vuelva a subirla.
 */

declare(strict_types=1);

final class ProgramAssignment extends Model
{
    protected static string $table = 'program_assignments';

    /** Asignación con los datos del programa y del entrenador. */
    public static function withProgram(int $id): ?array
    {
        return Database::fetch(
            'SELECT a.*, p.name AS program_name, p.weeks, p.open_ended, p.coach_id, u.name AS coach_name
             FROM program_assignments a
             INNER JOIN coach_programs p ON p.id = a.program_id
             INNER JOIN users u ON u.id = p.coach_id
             WHERE a.id = ? LIMIT 1',
            [$id]
        );
    }

    /** El programa que está siguiendo ahora mismo un cliente, si lo hay. */
    public static function activeForClient(int $clientId): ?array
    {
        return Database::fetch(
            "SELECT a.*, p.name AS program_name, p.weeks, p.open_ended, p.coach_id, u.name AS coach_name
             FROM program_assignments a
             INNER JOIN coach_programs p ON p.id = a.program_id
             INNER JOIN users u ON u.id = p.coach_id
             INNER JOIN coach_clients cc
                 ON cc.coach_id = p.coach_id AND cc.client_id = a.client_id AND cc.status = 'active'
             WHERE a.client_id = ? AND a.status = 'active'
             ORDER BY a.id DESC LIMIT 1",
            [$clientId]
        );
    }

    /**
     * Programas de un cliente que ve su entrenador en la ficha.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forCoachAndClient(int $coachId, int $clientId): array
    {
        return Database::fetchAll(
            'SELECT a.*, p.name AS program_name, p.weeks, p.open_ended
             FROM program_assignments a
             INNER JOIN coach_programs p ON p.id = a.program_id
             WHERE p.coach_id = ? AND a.client_id = ?
             ORDER BY a.id DESC',
            [$coachId, $clientId]
        );
    }

    /**
     * Todas las asignaciones activas (las que recorre el cron).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allActive(): array
    {
        return Database::fetchAll(
            "SELECT a.*, p.name AS program_name, p.weeks, p.open_ended, p.coach_id, u.name AS coach_name
             FROM program_assignments a
             INNER JOIN coach_programs p ON p.id = a.program_id
             INNER JOIN users u ON u.id = p.coach_id
             WHERE a.status = 'active'
             ORDER BY a.id ASC"
        );
    }

    /** ¿Está este programa ya asignado y en marcha para este cliente? */
    public static function activeFor(int $programId, int $clientId): ?array
    {
        return Database::fetch(
            "SELECT * FROM program_assignments
             WHERE program_id = ? AND client_id = ? AND status = 'active' LIMIT 1",
            [$programId, $clientId]
        );
    }
}

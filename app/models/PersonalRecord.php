<?php
/**
 * Fuerzalia - Récords personales detectados al cerrar un entreno.
 *
 * Hay tres tipos («kind»), pensados para que cualquiera entienda qué ha
 * mejorado sin saber de fórmulas:
 *   weight  el peso más alto que has movido en una serie del ejercicio
 *   e1rm    el mejor 1RM estimado (Epley) del ejercicio
 *   volume  el mayor volumen (peso × reps) del ejercicio en una sesión
 *
 * Las filas las escribe WorkoutSummaryService al finalizar la sesión.
 * Aquí solo se guardan y se consultan.
 */

declare(strict_types=1);

final class PersonalRecord extends Model
{
    protected static string $table = 'personal_records';

    /** Tipos de récord con su etiqueta para la interfaz. */
    public const KINDS = [
        'weight' => 'Peso máximo',
        'e1rm'   => 'Fuerza estimada',
        'volume' => 'Kilos levantados en el ejercicio',
        // entrenar-mejor: récords REALES por rango de repeticiones, es
        // decir, el mejor peso levantado a N repeticiones o más.
        'rm1'    => 'Máximo a 1 repetición',
        'rm3'    => 'Máximo a 3 repeticiones',
        'rm5'    => 'Máximo a 5 repeticiones',
        'rm10'   => 'Máximo a 10 repeticiones',
        // Máquinas asistidas: aquí el récord es bajar, no subir.
        'assist' => 'Menos ayuda que nunca',
    ];

    /** Orden en el que se enseñan los tipos de récord. */
    public const KIND_ORDER = "'weight','e1rm','volume','rm1','rm3','rm5','rm10','assist'";

    /** Etiqueta legible de un tipo de récord. */
    public static function kindLabel(string $kind): string
    {
        return self::KINDS[$kind] ?? $kind;
    }

    /** Unidad en la que se mide cada tipo (todas son kg). */
    public static function kindUnit(string $kind): string
    {
        return 'kg';
    }

    /** Guarda un récord. */
    public static function add(
        int $userId,
        int $exerciseId,
        string $kind,
        float $value,
        ?int $sessionId,
        string $achievedAt,
        string $source = 'workout'
    ): int {
        if (!isset(self::KINDS[$kind])) {
            throw new InvalidArgumentException('Tipo de récord desconocido: ' . $kind);
        }

        return Database::insert('personal_records', [
            'user_id'     => $userId,
            'exercise_id' => $exerciseId,
            'kind'        => $kind,
            'value'       => round($value, 2),
            'session_id'  => $sessionId,
            'achieved_at' => $achievedAt,
            // entrenar-mejor: 'test' para lo que sale del test de fuerza.
            'source'      => $source === 'test' ? 'test' : 'workout',
        ]);
    }

    /**
     * Récords conseguidos en una sesión, con el nombre del ejercicio.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forSession(int $userId, int $sessionId): array
    {
        return Database::fetchAll(
            'SELECT pr.*, e.name AS exercise_name, e.muscle_group
             FROM personal_records pr
             INNER JOIN exercises e ON e.id = pr.exercise_id
             WHERE pr.user_id = ? AND pr.session_id = ?
             ORDER BY FIELD(pr.kind, ' . self::KIND_ORDER . '), e.name ASC',
            [$userId, $sessionId]
        );
    }

    /** Borra los récords anotados para una sesión (al recalcularlos). */
    public static function clearSession(int $userId, int $sessionId): int
    {
        return Database::delete('personal_records', ['user_id' => $userId, 'session_id' => $sessionId]);
    }

    /**
     * Último récord de cada tipo para un ejercicio.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function latestForExercise(int $userId, int $exerciseId): array
    {
        return Database::fetchAll(
            'SELECT pr.*
             FROM personal_records pr
             WHERE pr.user_id = ? AND pr.exercise_id = ?
               AND pr.id = (SELECT MAX(p2.id) FROM personal_records p2
                            WHERE p2.user_id = pr.user_id AND p2.exercise_id = pr.exercise_id
                              AND p2.kind = pr.kind)
             ORDER BY FIELD(pr.kind, ' . self::KIND_ORDER . ')',
            [$userId, $exerciseId]
        );
    }

    /**
     * El último récord de cada ejercicio del usuario, indexado por
     * ejercicio. Lo usa el catálogo para poner una etiqueta «PR».
     *
     * @return array<int, array<string, mixed>> exercise_id => récord
     */
    public static function latestByExercise(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT pr.*
             FROM personal_records pr
             WHERE pr.user_id = ?
               AND pr.id = (SELECT MAX(p2.id) FROM personal_records p2
                            WHERE p2.user_id = pr.user_id AND p2.exercise_id = pr.exercise_id)',
            [$userId]
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['exercise_id']] = $row;
        }

        return $map;
    }

    /**
     * Últimos récords conseguidos, para la pantalla de progreso.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentForUser(int $userId, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));

        return Database::fetchAll(
            'SELECT pr.*, e.name AS exercise_name, e.muscle_group
             FROM personal_records pr
             INNER JOIN exercises e ON e.id = pr.exercise_id
             WHERE pr.user_id = ?
             ORDER BY pr.achieved_at DESC, pr.id DESC
             LIMIT ' . $limit,
            [$userId]
        );
    }
}

<?php
/**
 * Fuerzalia - Notas propias de cada ejercicio.
 *
 * Son la chuleta que uno se apunta para no tener que recordarla («agarre
 * estrecho, banco en 2»): se escriben una vez y salen en todos los
 * entrenos. Hay como mucho una nota por usuario y ejercicio, así que
 * guardar es siempre «crea o actualiza».
 */

declare(strict_types=1);

final class ExerciseNote extends Model
{
    protected static string $table = 'exercise_notes';

    /** Longitud máxima de la nota (igual que la columna). */
    public const MAX_LENGTH = 500;

    /**
     * Nota de un ejercicio, o null si no hay ninguna.
     *
     * @return array<string, mixed>|null
     */
    public static function forExercise(int $userId, int $exerciseId): ?array
    {
        return Database::fetch(
            'SELECT * FROM exercise_notes WHERE user_id = ? AND exercise_id = ? LIMIT 1',
            [$userId, $exerciseId]
        );
    }

    /** Solo el texto de la nota (cadena vacía si no hay). */
    public static function textFor(int $userId, int $exerciseId): string
    {
        $row = self::forExercise($userId, $exerciseId);

        return $row === null ? '' : (string) $row['note'];
    }

    /**
     * Todas las notas del usuario indexadas por ejercicio.
     * Con esto la vista del entreno resuelve todas sus tarjetas de una
     * sola consulta, sin una por ejercicio.
     *
     * @return array<int, string> exercise_id => nota
     */
    public static function mapForUser(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT exercise_id, note FROM exercise_notes WHERE user_id = ?',
            [$userId]
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['exercise_id']] = (string) $row['note'];
        }

        return $map;
    }

    /**
     * Guarda la nota. Si llega vacía se borra: así el botón de guardar
     * sirve también para quitarla, sin un botón extra.
     *
     * @return string el texto que ha quedado guardado ('' si se borró)
     */
    public static function save(int $userId, int $exerciseId, string $note): string
    {
        $note = trim(mb_substr($note, 0, self::MAX_LENGTH));

        if ($note === '') {
            Database::delete('exercise_notes', ['user_id' => $userId, 'exercise_id' => $exerciseId]);

            return '';
        }

        if (self::forExercise($userId, $exerciseId) === null) {
            Database::insert('exercise_notes', [
                'user_id'     => $userId,
                'exercise_id' => $exerciseId,
                'note'        => $note,
            ]);
        } else {
            Database::update(
                'exercise_notes',
                ['note' => $note],
                ['user_id' => $userId, 'exercise_id' => $exerciseId]
            );
        }

        return $note;
    }
}

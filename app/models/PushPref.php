<?php
/**
 * Fuerzalia - Preferencias de avisos en el móvil.
 *
 * Van en su propia tabla y no en user_profiles a propósito: user_profiles
 * es el perfil «físico» (sexo, altura, objetivo) y se recalcula entero al
 * guardar el formulario del perfil. Mezclar ahí unas preferencias de
 * notificaciones obligaría a acordarse de conservarlas en cada cálculo.
 *
 * La fila se crea al vuelo la primera vez que hace falta, así que quien
 * nunca haya tocado nada tiene los valores por defecto de la tabla
 * (entreno y comidas activados, recordatorio a las 9).
 *
 * last_workout_on y last_meals_on son la memoria del cron: guardan el día
 * en que se envió cada tipo de aviso, para no repetirlo. Se prefieren a
 * una tabla de historial porque solo hace falta saber «¿ya se mandó hoy?»
 * y así el cron es un UPDATE, no un INSERT que crece sin parar.
 */

declare(strict_types=1);

final class PushPref extends Model
{
    protected static string $table = 'push_prefs';

    /** Valores por defecto, alineados con los DEFAULT de la tabla. */
    public const DEFAULTS = [
        'push_workout'         => 1,
        'push_meals'           => 1,
        'push_hour'            => 9,
        'last_workout_on'      => null,
        'last_meals_on'        => null,
        'water_reminder'       => 0,
        'water_reminder_hour'  => 17,
        'last_water_on'        => null,
        'fasting_reminder'     => 1,
    ];

    /** Horas a las que se puede pedir el recordatorio de entreno o de agua. */
    public const MIN_HOUR = 5;
    public const MAX_HOUR = 22;

    /** Hora a partir de la cual se avisa de que el diario está vacío. */
    public const MEALS_HOUR = 20;

    /**
     * Preferencias del usuario. Si nunca ha guardado nada devuelve los
     * valores por defecto, sin escribir en la base de datos.
     *
     * @return array<string, mixed>
     */
    public static function forUser(int $userId): array
    {
        $fila = Database::fetch('SELECT * FROM push_prefs WHERE user_id = ? LIMIT 1', [$userId]);

        return $fila ?? (self::DEFAULTS + ['user_id' => $userId]);
    }

    /**
     * Guarda las preferencias creando la fila si no existía.
     *
     * @param array<string, mixed> $data columnas a escribir
     */
    public static function saveFor(int $userId, array $data): void
    {
        $permitidas = [
            'push_workout', 'push_meals', 'push_hour', 'last_workout_on', 'last_meals_on',
            'water_reminder', 'water_reminder_hour', 'last_water_on', 'fasting_reminder',
        ];
        $data       = array_intersect_key($data, array_flip($permitidas));

        if ($data === []) {
            return;
        }

        $columnas = array_keys($data);
        $valores  = array_values($data);

        // Los nombres de columna salen de la lista blanca de arriba, nunca
        // del usuario: se pueden interpolar sin riesgo.
        $sql = 'INSERT INTO push_prefs (user_id, ' . implode(', ', $columnas) . ')
                VALUES (?' . str_repeat(', ?', count($columnas)) . ')
                ON DUPLICATE KEY UPDATE '
            . implode(', ', array_map(static fn (string $c): string => "{$c} = VALUES({$c})", $columnas));

        Database::query($sql, array_merge([$userId], $valores));
    }

    /** Deja la hora dentro del rango que ofrece el formulario. */
    public static function clampHour(int $hour): int
    {
        return max(self::MIN_HOUR, min(self::MAX_HOUR, $hour));
    }

    /** Etiqueta de una hora para los desplegables: «09:00». */
    public static function hourLabel(int $hour): string
    {
        return sprintf('%02d:00', $hour);
    }
}

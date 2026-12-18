<?php
/**
 * Fuerzalia - «¿Cómo te has sentido?» al terminar un entreno.
 *
 * Una escala corta del 1 al 5, de «Muy fácil» a «Al límite», que se
 * elige en el resumen y se guarda con el entreno (workout_sessions.feeling).
 * Se enseña después en el detalle del entreno y en el historial.
 *
 * Cada nivel lleva su icono (una cara), para que no dependa solo del
 * texto ni del color.
 */

declare(strict_types=1);

final class WorkoutFeelingService
{
    /**
     * Niveles: valor => [texto, trazo del icono].
     * Los trazos siguen el estilo de icon(): línea de 1,9 sobre 24×24.
     *
     * @var array<int, array{0:string, 1:string}>
     */
    public const LEVELS = [
        1 => ['Muy fácil', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM9 10h.01M15 10h.01M7.5 13.5a4.5 4.5 0 0 0 9 0Z'],
        2 => ['Fácil', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM9 10h.01M15 10h.01M8.5 14.5a4 4 0 0 0 7 0'],
        3 => ['Bien', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM9 10h.01M15 10h.01M9 15h6'],
        4 => ['Duro', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM8 9.5l2 1M16 9.5l-2 1M8.5 16a4 4 0 0 1 7 0'],
        5 => ['Al límite', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM8 8.5l2.5 2M10.5 8.5 8 10.5M13.5 8.5l2.5 2M16 8.5l-2.5 2M8 16.5c1.3-1 2.7-1 4 0s2.7 1 4 0'],
    ];

    /** Nivel válido o null (vacío, fuera de rango o texto). */
    public static function normalize(mixed $value): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $level = (int) $value;

        return isset(self::LEVELS[$level]) && (string) $level === trim((string) $value) ? $level : null;
    }

    /** Texto de un nivel, o '' si no hay. */
    public static function label(mixed $value): string
    {
        $level = self::normalize($value);

        return $level === null ? '' : self::LEVELS[$level][0];
    }

    /** Icono SVG de un nivel (decorativo: el texto va siempre al lado). */
    public static function icon(int $level, string $class = ''): string
    {
        $path = self::LEVELS[$level][1] ?? self::LEVELS[3][1];

        return '<svg class="icon' . ($class !== '' ? ' ' . e($class) : '') . '" viewBox="0 0 24 24" width="24" height="24"'
            . ' fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"'
            . ' aria-hidden="true" focusable="false"><path d="' . $path . '"/></svg>';
    }

    /**
     * Guarda cómo se ha sentido (o lo borra con null). Solo en entrenos
     * del propio usuario y ya terminados: en uno abierto aún no toca.
     */
    public static function save(int $userId, int $sessionId, ?int $level): bool
    {
        if ($level !== null && !isset(self::LEVELS[$level])) {
            return false;
        }

        $session = Database::fetch(
            'SELECT id, finished_at FROM workout_sessions WHERE id = ? AND user_id = ? LIMIT 1',
            [$sessionId, $userId]
        );

        if ($session === null || $session['finished_at'] === null) {
            return false;
        }

        Database::query(
            'UPDATE workout_sessions SET feeling = ? WHERE id = ? AND user_id = ?',
            [$level, $sessionId, $userId]
        );

        return true;
    }
}

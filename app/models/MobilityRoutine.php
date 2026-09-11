<?php
/**
 * Fuerzalia - Rutinas de movilidad y estiramientos (entrenar-mejor).
 *
 * Es un catálogo global: las mismas cuatro rutinas para todo el mundo
 * (calentamiento general, movilidad de cadera, hombros y columna, y
 * estiramientos post-entreno). No hay user_id, así que no hay nada que
 * filtrar por usuario aquí; lo que sí es del usuario es la sesión que se
 * guarda al terminar, y esa va en workout_sessions con kind = 'mobility'.
 *
 * Cada postura trae su duración (por lado cuando toca) y una explicación
 * en dos líneas de cómo se hace. exercise_hint es el nombre con el que se
 * busca una imagen o GIF en el catálogo de ejercicios: si lo hay, la
 * pantalla lo enseña; si no, pinta un icono.
 */

declare(strict_types=1);

final class MobilityRoutine extends Model
{
    protected static string $table = 'mobility_routines';

    /** Para qué sirve cada rutina, con su etiqueta y el momento de usarla. */
    public const PURPOSES = [
        'warmup'  => 'Antes de entrenar',
        'mobility' => 'Movilidad',
        'stretch' => 'Después de entrenar',
    ];

    /**
     * Todas las rutinas con el número de posturas y la duración total.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM mobility_poses p WHERE p.routine_id = r.id) AS poses_count,
                    (SELECT COALESCE(SUM(p.duration_sec * (1 + p.per_side)), 0)
                       FROM mobility_poses p WHERE p.routine_id = r.id) AS total_sec
             FROM mobility_routines r
             ORDER BY r.position ASC, r.id ASC'
        );
    }

    /**
     * Posturas de una rutina, en orden.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function poses(int $routineId): array
    {
        return Database::fetchAll(
            'SELECT * FROM mobility_poses WHERE routine_id = ? ORDER BY position ASC, id ASC',
            [$routineId]
        );
    }

    /**
     * Duración total de una lista de posturas, en segundos (las que son
     * por lado cuentan el doble).
     *
     * @param array<int, array<string, mixed>> $poses
     */
    public static function totalSeconds(array $poses): int
    {
        $total = 0;

        foreach ($poses as $pose) {
            $total += (int) $pose['duration_sec'] * (1 + (int) $pose['per_side']);
        }

        return $total;
    }

    /** Duración en texto corto: «8 min», «9 min 30 s». */
    public static function durationLabel(int $seconds): string
    {
        $minutos = intdiv($seconds, 60);
        $resto   = $seconds % 60;

        if ($minutos === 0) {
            return $resto . ' s';
        }

        return $resto === 0 ? $minutos . ' min' : $minutos . ' min ' . $resto . ' s';
    }

    /**
     * Imagen del catálogo de ejercicios para cada postura que la tenga.
     *
     * Se busca por nombre normalizado contra el catálogo global y el del
     * usuario. Devuelve solo las que de verdad tienen imagen: el resto se
     * pintan con un icono.
     *
     * @param array<int, array<string, mixed>> $poses
     * @return array<int, array<string, mixed>> pose_id => fila de exercises
     */
    public static function mediaForPoses(array $poses, int $userId): array
    {
        $hints = [];

        foreach ($poses as $pose) {
            $hint = trim((string) ($pose['exercise_hint'] ?? ''));

            if ($hint !== '') {
                $hints[normalize_text($hint)] = (int) $pose['id'];
            }
        }

        if ($hints === []) {
            return [];
        }

        $exercises = Database::fetchAll(
            'SELECT id, name, media_url, media_url_alt, media_credit
             FROM exercises
             WHERE (user_id IS NULL OR user_id = ?) AND media_url IS NOT NULL',
            [$userId]
        );

        $mapa = [];

        foreach ($exercises as $exercise) {
            $clave = normalize_text((string) $exercise['name']);

            if (isset($hints[$clave])) {
                $mapa[$hints[$clave]] = $exercise;
            }
        }

        return $mapa;
    }

    /**
     * Registra la rutina terminada como una sesión de tipo movilidad.
     * No lleva series: es tiempo, no carga, y por eso las cifras de fuerza
     * la ignoran.
     *
     * @return int id de la sesión creada
     */
    public static function logSession(int $userId, array $routine, int $seconds): int
    {
        $ahora  = date('Y-m-d H:i:s');
        $inicio = date('Y-m-d H:i:s', time() - max(0, min(7200, $seconds)));

        return Database::insert('workout_sessions', [
            'user_id'        => $userId,
            'routine_day_id' => null,
            'session_date'   => today(),
            'started_at'     => $inicio,
            'finished_at'    => $ahora,
            'title'          => mb_substr('Movilidad: ' . (string) $routine['name'], 0, 120),
            'kind'           => 'mobility',
        ]);
    }

    /**
     * Últimas sesiones de movilidad del usuario.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentSessions(int $userId, int $limit = 5): array
    {
        $limit = max(1, min(50, $limit));

        return Database::fetchAll(
            'SELECT id, title, session_date, started_at, finished_at
             FROM workout_sessions
             WHERE user_id = ? AND kind = ' . "'mobility'" . '
             ORDER BY session_date DESC, id DESC
             LIMIT ' . $limit,
            [$userId]
        );
    }
}

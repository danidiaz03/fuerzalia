<?php
/**
 * Fuerzalia - Ficha de un ejercicio («Ejercicio · técnica y ficha»).
 *
 * Reúne lo que se enseña en /gym/ejercicios/{id}: qué músculos trabaja,
 * la mejor marca de la persona en él y sus últimas sesiones. La técnica
 * (vídeo o imagen) la pinta la vista con los parciales de siempre.
 *
 * Los músculos salen del músculo principal del ejercicio: es lo único que
 * guarda el catálogo, así que el texto es el de su grupo.
 */

declare(strict_types=1);

final class ExerciseSheetService
{
    /** Cuántas sesiones recientes se enseñan. */
    public const RECENT_SESSIONS = 3;

    /**
     * Qué trabaja cada grupo muscular, en llano.
     *
     * @var array<string, string>
     */
    public const MUSCLES = [
        'chest'      => 'Sobre todo el pecho. También la parte delantera del hombro y los tríceps.',
        'back'       => 'Sobre todo la espalda: dorsales y la zona media. También los bíceps y la parte de atrás del hombro.',
        'shoulders'  => 'Sobre todo los hombros. También los tríceps y la parte alta de la espalda.',
        'biceps'     => 'Sobre todo los bíceps. También los antebrazos.',
        'triceps'    => 'Los tríceps, en la parte de atrás del brazo.',
        'legs'       => 'Sobre todo cuádriceps y glúteos. También aductores, espalda baja y abdomen.',
        'glutes'     => 'Sobre todo los glúteos. También los isquiotibiales y la espalda baja.',
        'hamstrings' => 'Sobre todo los isquiotibiales, en la parte de atrás del muslo. También glúteos y espalda baja.',
        'calves'     => 'Los gemelos y el sóleo, en la parte de atrás de la pierna.',
        'core'       => 'El abdomen y la zona media: oblicuos y espalda baja.',
        'forearms'   => 'Los antebrazos y la fuerza de agarre.',
        'full_body'  => 'Todo el cuerpo a la vez: piernas, espalda, hombros y abdomen.',
        'cardio'     => 'El corazón y los pulmones, además de las piernas.',
    ];

    /**
     * Rutas a las que se puede volver desde la ficha (?volver=). Lista
     * cerrada de rutas internas: nunca una URL de fuera.
     *
     * @var array<string, string> patrón => nombre del botón «volver»
     */
    private const BACK_TARGETS = [
        '#^/gym/entrenos/\d{1,10}$#'                   => 'Entreno',
        '#^/gym/biblioteca/\d{1,10}$#'                 => 'Rutina',
        '#^/gym/biblioteca/plantillas/[a-z0-9-]{1,60}$#' => 'Rutina',
        '#^/gym/biblioteca$#'                          => 'Biblioteca',
        '#^/gym/ejercicios$#'                          => 'Ejercicios',
    ];

    /** Texto de qué trabaja un grupo muscular. */
    public static function musclesText(?string $group): string
    {
        return self::MUSCLES[$group ?? ''] ?? '';
    }

    /**
     * A dónde vuelve el botón de la cabecera: la ruta pedida si está en la
     * lista cerrada; si no, el catálogo de ejercicios.
     *
     * @return array{0:string, 1:string} ruta y nombre
     */
    public static function backTarget(mixed $requested): array
    {
        $path = is_string($requested) ? trim($requested) : '';

        foreach (self::BACK_TARGETS as $pattern => $label) {
            if ($path !== '' && preg_match($pattern, $path) === 1) {
                return [$path, $label];
            }
        }

        return ['/gym/ejercicios', 'Ejercicios'];
    }

    /**
     * La mejor serie de siempre en el ejercicio, sin calentamientos: la de
     * más fuerza estimada o, si no se puede estimar (peso corporal, máquina
     * asistida), la de menos ayuda, más peso y más repeticiones.
     *
     * @return array{weight_kg:float, assist_kg:float|null, reps:int, estimated_1rm:float|null, date:string, session_id:int}|null
     */
    public static function bestSet(int $userId, int $exerciseId): ?array
    {
        $row = Database::fetch(
            'SELECT ws.weight_kg, ws.assist_kg, ws.reps, ws.estimated_1rm, ws.session_id, s.session_date
             FROM workout_sets ws
             INNER JOIN workout_sessions s ON s.id = ws.session_id
             WHERE ws.user_id = ? AND ws.exercise_id = ? AND ws.is_warmup = 0 AND ws.reps > 0
             ORDER BY ws.estimated_1rm DESC, ws.assist_kg ASC, ws.weight_kg DESC, ws.reps DESC, s.session_date DESC
             LIMIT 1',
            [$userId, $exerciseId]
        );

        if ($row === null) {
            return null;
        }

        return [
            'weight_kg'     => (float) $row['weight_kg'],
            'assist_kg'     => $row['assist_kg'] === null ? null : (float) $row['assist_kg'],
            'reps'          => (int) $row['reps'],
            'estimated_1rm' => $row['estimated_1rm'] === null ? null : (float) $row['estimated_1rm'],
            'date'          => (string) $row['session_date'],
            'session_id'    => (int) $row['session_id'],
        ];
    }

    /**
     * Todo lo de la persona en ese ejercicio.
     *
     * @return array{best:array<string, mixed>|null, recent:array<int, array<string, mixed>>, ranges:array<int, array<string, mixed>>, note:string}
     */
    public static function forUser(int $userId, int $exerciseId): array
    {
        return [
            'best'   => self::bestSet($userId, $exerciseId),
            'recent' => ProgressionService::history($userId, $exerciseId, self::RECENT_SESSIONS),
            'ranges' => RepRecordService::forExercise($userId, $exerciseId),
            'note'   => ExerciseNote::textFor($userId, $exerciseId),
        ];
    }
}

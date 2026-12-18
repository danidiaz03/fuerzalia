<?php
/**
 * Fuerzalia - Check-in semanal del cliente (entrenador-y-grupos).
 *
 * Un formulario de un minuto: el peso, cuatro caritas del 1 al 5
 * (energía, sueño, hambre y adherencia) y lo que quiera contar. Puede
 * adjuntar fotos de progreso que ya tenga: se guardan sus ids.
 */

declare(strict_types=1);

final class Checkin extends Model
{
    protected static string $table = 'checkins';

    /** Las cuatro escalas del 1 al 5, con su etiqueta y sus extremos. */
    public const ESCALAS = [
        'energy'    => ['label' => 'Energía',    'bajo' => 'Por los suelos', 'alto' => 'A tope'],
        'sleep'     => ['label' => 'Sueño',      'bajo' => 'Fatal',          'alto' => 'Genial'],
        'hunger'    => ['label' => 'Hambre',     'bajo' => 'Nada',           'alto' => 'Muchísima'],
        'adherence' => ['label' => 'Adherencia', 'bajo' => 'No he podido',   'alto' => 'Clavada'],
    ];

    /**
     * rediseño «Patio»: el check-in pregunta con tres respuestas por
     * escala, que se guardan como 1, 3 y 5 (la escala sigue siendo del 1
     * al 5, así que las tendencias y los check-ins antiguos valen igual).
     * Orden de las preguntas y sus textos.
     */
    public const PREGUNTAS = [
        'adherence' => ['¿Qué tal la semana?', 'Semana', ['Mal', 'Normal', 'Buena']],
        'energy'    => ['Energía', 'Energía', ['Baja', 'Normal', 'Alta']],
        'sleep'     => ['Sueño', 'Sueño', ['Malo', 'Regular', 'Bueno']],
        'hunger'    => ['Hambre', 'Hambre', ['Poca', 'Normal', 'Mucha']],
    ];

    /** Valor guardado (1..5) a palabra: 1-2 la baja, 3 la del medio, 4-5 la alta. */
    public static function word(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '' || !isset(self::PREGUNTAS[$field])) {
            return null;
        }

        $v = (int) $value;
        $i = $v <= 2 ? 0 : ($v === 3 ? 1 : 2);

        return mb_strtolower(self::PREGUNTAS[$field][2][$i]);
    }

    /** Deja un valor de escala en 1..5, o null si no lo han contestado. */
    public static function clampScale(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return max(1, min(5, (int) $value));
    }

    /**
     * Check-ins de una asignación, del más reciente al más antiguo.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forAssignment(int $assignmentId): array
    {
        return Database::fetchAll(
            'SELECT * FROM checkins WHERE assignment_id = ? ORDER BY week_number DESC',
            [$assignmentId]
        );
    }

    /** El check-in de una semana concreta, si ya lo ha mandado. */
    public static function forWeek(int $assignmentId, int $weekNumber): ?array
    {
        return Database::fetch(
            'SELECT * FROM checkins WHERE assignment_id = ? AND week_number = ? LIMIT 1',
            [$assignmentId, $weekNumber]
        );
    }

    /**
     * Guarda (o reescribe) el check-in de una semana.
     *
     * @param array<string, mixed> $data
     * @param int[]                $photoIds
     */
    public static function save(int $assignmentId, int $weekNumber, array $data, array $photoIds): int
    {
        $fila = [
            'assignment_id' => $assignmentId,
            'week_number'   => $weekNumber,
            'weight_kg'     => $data['weight_kg'] ?? null,
            'energy'        => self::clampScale($data['energy'] ?? null),
            'sleep'         => self::clampScale($data['sleep'] ?? null),
            'hunger'        => self::clampScale($data['hunger'] ?? null),
            'adherence'     => self::clampScale($data['adherence'] ?? null),
            'notes'         => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? mb_substr(trim((string) $data['notes']), 0, 2000)
                : null,
            'photo_ids'     => $photoIds === [] ? null : json_encode(array_values($photoIds)),
            'submitted_at'  => date('Y-m-d H:i:s'),
        ];

        $existente = self::forWeek($assignmentId, $weekNumber);

        if ($existente !== null) {
            Database::update('checkins', $fila, ['id' => (int) $existente['id']]);

            return (int) $existente['id'];
        }

        return Database::insert('checkins', $fila);
    }

    /**
     * Ids de fotos guardados en un check-in.
     *
     * @param array<string, mixed> $checkin
     * @return int[]
     */
    public static function photoIds(array $checkin): array
    {
        $raw = $checkin['photo_ids'] ?? null;

        if (!is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $decoded)));
    }

    /**
     * Tendencia entre el primer y el último check-in: cuánto ha cambiado
     * cada número. Sirve para que el entrenador lo vea de un vistazo.
     *
     * @param array<int, array<string, mixed>> $checkins más reciente primero
     * @return array<string, float|null>
     */
    public static function trend(array $checkins): array
    {
        if (count($checkins) < 2) {
            return ['weight_kg' => null, 'energy' => null, 'sleep' => null, 'hunger' => null, 'adherence' => null];
        }

        $ultimo  = $checkins[0];
        $primero = $checkins[count($checkins) - 1];
        $cambio  = [];

        foreach (['weight_kg', 'energy', 'sleep', 'hunger', 'adherence'] as $campo) {
            $cambio[$campo] = ($ultimo[$campo] === null || $primero[$campo] === null)
                ? null
                : round((float) $ultimo[$campo] - (float) $primero[$campo], 2);
        }

        return $cambio;
    }
}

<?php
/**
 * Fuerzalia - Medidas corporales (la cinta métrica).
 *
 * Un único registro por día: si se guarda dos veces el mismo día se
 * sobrescribe (ON DUPLICATE KEY UPDATE sobre el índice único), igual que
 * en body_weights.
 *
 * Todas las medidas son opcionales: casi nadie se mide las siete cosas.
 * Al actualizar un día que ya existía se conserva lo que ya hubiera en
 * los campos que se envíen vacíos (COALESCE), para que anotar solo la
 * cintura no borre el cuello de esa misma fecha.
 */

declare(strict_types=1);

final class BodyMeasurement extends Model
{
    protected static string $table = 'body_measurements';

    /**
     * Columnas de medida => etiqueta y ayuda para el formulario.
     * El orden es el de la ficha: de arriba abajo del cuerpo.
     *
     * @var array<string, array{label:string, hint:string}>
     */
    public const FIELDS = [
        'neck_cm'   => ['label' => 'Cuello',  'hint' => 'Por debajo de la nuez, con la cinta horizontal.'],
        'chest_cm'  => ['label' => 'Pecho',   'hint' => 'A la altura de los pezones, al soltar el aire.'],
        'waist_cm'  => ['label' => 'Cintura', 'hint' => 'A la altura del ombligo, sin meter tripa.'],
        'hips_cm'   => ['label' => 'Cadera',  'hint' => 'Por la parte más ancha de los glúteos.'],
        'arm_cm'    => ['label' => 'Brazo',   'hint' => 'Bíceps en contracción, el brazo que más uses.'],
        'thigh_cm'  => ['label' => 'Muslo',   'hint' => 'Por la parte más ancha, de pie y relajado.'],
        'calf_cm'   => ['label' => 'Gemelo',  'hint' => 'Por la parte más ancha, de pie.'],
    ];

    /** Límites admitidos en centímetros (los mismos para todas las medidas). */
    public const MIN_CM = 10.0;
    public const MAX_CM = 250.0;

    /** Etiqueta en español de una columna de medida. */
    public static function label(string $field): string
    {
        return self::FIELDS[$field]['label'] ?? $field;
    }

    /** ¿Es una de las columnas de medida? Filtra lo que llegue por URL. */
    public static function isField(string $field): bool
    {
        return isset(self::FIELDS[$field]);
    }

    /**
     * Guarda (o actualiza) las medidas de un día.
     *
     * @param array<string, float|null> $values columna => cm, o null
     */
    public static function record(int $userId, string $date, array $values, ?string $notes): void
    {
        $columns = array_keys(self::FIELDS);
        $params  = [$userId, $date];

        foreach ($columns as $column) {
            $params[] = $values[$column] ?? null;
        }

        $params[] = $notes;

        // COALESCE(VALUES(x), x): lo que llegue vacío no pisa lo que ya
        // había guardado ese día. Las notas sí se sustituyen siempre.
        $updates = [];
        foreach ($columns as $column) {
            $updates[] = sprintf('`%s` = COALESCE(VALUES(`%s`), `%s`)', $column, $column, $column);
        }
        $updates[] = '`notes` = VALUES(`notes`)';

        Database::query(
            'INSERT INTO body_measurements (user_id, measured_on, `'
                . implode('`, `', $columns) . '`, notes) VALUES ('
                . implode(', ', array_fill(0, count($columns) + 3, '?')) . ')
             ON DUPLICATE KEY UPDATE ' . implode(', ', $updates),
            $params
        );
    }

    /**
     * Último registro, o null si aún no hay ninguno.
     *
     * @return array<string, mixed>|null
     */
    public static function latest(int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM body_measurements WHERE user_id = ? ORDER BY measured_on DESC LIMIT 1',
            [$userId]
        );
    }

    /**
     * Último valor registrado de UNA medida concreta (puede venir de un
     * día distinto al del último registro: si hoy solo anotaste cintura,
     * el cuello sigue siendo el de la última vez que te lo mediste).
     */
    public static function latestValue(int $userId, string $field): ?float
    {
        if (!self::isField($field)) {
            return null;
        }

        // $field está validado contra la lista blanca de arriba, así que
        // se puede interpolar sin riesgo.
        $value = Database::value(
            sprintf(
                'SELECT `%s` FROM body_measurements
                  WHERE user_id = ? AND `%s` IS NOT NULL
                  ORDER BY measured_on DESC LIMIT 1',
                $field,
                $field
            ),
            [$userId]
        );

        return $value === null ? null : (float) $value;
    }

    /**
     * Historial completo, el más reciente primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function history(int $userId, int $limit = 60): array
    {
        $limit = max(1, min(500, $limit));

        return Database::fetchAll(
            'SELECT * FROM body_measurements WHERE user_id = ?
             ORDER BY measured_on DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * Serie de una medida para la gráfica, en orden cronológico.
     *
     * @return array<int, array{measured_on:string, value:float}>
     */
    public static function series(int $userId, string $field, int $days = 365): array
    {
        if (!self::isField($field)) {
            return [];
        }

        $days = max(7, min(1825, $days));

        $rows = Database::fetchAll(
            sprintf(
                'SELECT measured_on, `%s` AS value FROM body_measurements
                  WHERE user_id = ? AND `%s` IS NOT NULL
                    AND measured_on >= (CURDATE() - INTERVAL %d DAY)
                  ORDER BY measured_on ASC',
                $field,
                $field,
                $days
            ),
            [$userId]
        );

        return array_map(
            static fn (array $r): array => [
                'measured_on' => (string) $r['measured_on'],
                'value'       => (float) $r['value'],
            ],
            $rows
        );
    }

    /**
     * Qué medidas tienen al menos un valor registrado. Sirve para no
     * ofrecer en el desplegable de la gráfica medidas sin datos.
     *
     * @return array<int, string> columnas
     */
    public static function fieldsWithData(int $userId): array
    {
        $selects = [];
        foreach (array_keys(self::FIELDS) as $column) {
            $selects[] = sprintf('COUNT(`%s`) AS `%s`', $column, $column);
        }

        $row = Database::fetch(
            'SELECT ' . implode(', ', $selects) . ' FROM body_measurements WHERE user_id = ?',
            [$userId]
        ) ?? [];

        $withData = [];
        foreach (array_keys(self::FIELDS) as $column) {
            if ((int) ($row[$column] ?? 0) > 0) {
                $withData[] = $column;
            }
        }

        return $withData;
    }

    /**
     * Diferencia de una medida entre el último registro y el más antiguo
     * dentro de los últimos $days días. Negativo = ha bajado.
     */
    public static function change(int $userId, string $field, int $days = 90): ?float
    {
        $series = self::series($userId, $field, $days);

        if (count($series) < 2) {
            return null;
        }

        return round(end($series)['value'] - $series[0]['value'], 1);
    }
}

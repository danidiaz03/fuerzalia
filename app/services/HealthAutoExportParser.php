<?php
/**
 * Fuerzalia - Lector del JSON que manda Health Auto Export.
 *
 * Health Auto Export (una app de iPhone muy usada para sacar datos de
 * Salud automáticamente) envía por webhook algo así:
 *
 *   {
 *     "data": {
 *       "workouts": [
 *         {"name": "Running", "start": "2026-09-10 07:12:00 +0200",
 *          "end": "...", "duration": 1834,
 *          "distance": {"qty": 5.2, "units": "km"},
 *          "activeEnergyBurned": {"qty": 320, "units": "kcal"},
 *          "id": "C0FFEE-..." }
 *       ],
 *       "metrics": [
 *         {"name": "body_mass", "units": "kg",
 *          "data": [{"date": "2026-09-10 07:00:00 +0200", "qty": 80.4}]},
 *         {"name": "sleep_analysis",
 *          "data": [{"date": "...", "asleep": 7.2, "inBed": 8.1, "deep": 1.1, "rem": 1.4}]}
 *       ]
 *     }
 *   }
 *
 * La app ha cambiado de formato varias veces, así que aquí se lee «a la
 * defensiva»: cada número puede venir suelto o dentro de {qty, units},
 * las unidades pueden ser km o m, los minutos pueden llegar en horas o en
 * minutos, y lo que no se entienda se descarta en vez de reventar.
 *
 * La detección de formato es la que pide el brief: si el cuerpo trae
 * `data.workouts` o `data.metrics`, es de Health Auto Export.
 */

declare(strict_types=1);

final class HealthAutoExportParser
{
    /**
     * Nombres de métrica que nos interesan.
     * (La app usa snake_case; algunas versiones, camelCase.)
     */
    private const WEIGHT_METRICS = ['body_mass', 'weight_body_mass', 'bodymass'];
    private const SLEEP_METRICS  = ['sleep_analysis', 'sleepanalysis'];

    /**
     * Tipos de entreno de Apple/HAE => tipo de actividad de Fuerzalia.
     * Lo que no esté aquí y no sea de fuerza entra como 'other'.
     */
    private const KIND_MAP = [
        'running'          => 'run',
        'run'              => 'run',
        'trailrunning'     => 'run',
        'walking'          => 'walk',
        'walk'             => 'walk',
        'hiking'           => 'walk',
        'cycling'          => 'bike',
        'cycle'            => 'bike',
        'biking'           => 'bike',
        'indoorcycling'    => 'bike',
        'swimming'         => 'swim',
        'swim'             => 'swim',
        'openwaterswim'    => 'swim',
        'rowing'           => 'row',
        'row'              => 'row',
        'highintensityintervaltraining' => 'hiit',
        'hiit'             => 'hiit',
        'elliptical'       => 'other',
        'stairclimbing'    => 'other',
        'mixedcardio'      => 'other',
        'cardio'           => 'other',
    ];

    /**
     * Entrenos de FUERZA: no son cardio, así que si llegan se guardan
     * como sesión de gimnasio, no como actividad.
     */
    private const STRENGTH_KEYS = [
        'traditionalstrengthtraining',
        'functionalstrengthtraining',
        'strengthtraining',
        'coretraining',
        'weightlifting',
    ];

    /**
     * ¿Es este cuerpo un envío de Health Auto Export?
     *
     * @param array<string, mixed> $payload
     */
    public static function looksLikeHae(array $payload): bool
    {
        $data = $payload['data'] ?? null;

        if (!is_array($data)) {
            return false;
        }

        return isset($data['workouts']) || isset($data['metrics']);
    }

    /**
     * Convierte el cuerpo entero a las tres listas que sabemos guardar.
     *
     * @param array<string, mixed> $payload
     * @return array{
     *     activities: array<int, array<string, mixed>>,
     *     workouts:   array<int, array<string, mixed>>,
     *     sleep:      array<int, array<string, mixed>>,
     *     weights:    array<int, array{date:string, kg:float}>
     * }
     */
    public static function parse(array $payload): array
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        $result = [
            'activities' => [],
            'workouts'   => [],
            'sleep'      => [],
            'weights'    => [],
        ];

        foreach ((array) ($data['workouts'] ?? []) as $workout) {
            if (!is_array($workout)) {
                continue;
            }

            $parsed = self::parseWorkout($workout);

            if ($parsed === null) {
                continue;
            }

            $result[$parsed['is_strength'] ? 'workouts' : 'activities'][] = $parsed['row'];
        }

        foreach ((array) ($data['metrics'] ?? []) as $metric) {
            if (!is_array($metric)) {
                continue;
            }

            $name = strtolower(str_replace([' ', '-'], '_', (string) ($metric['name'] ?? '')));
            $rows = (array) ($metric['data'] ?? []);

            if (in_array($name, self::WEIGHT_METRICS, true)) {
                foreach ($rows as $row) {
                    $weight = is_array($row) ? self::parseWeight($row, (string) ($metric['units'] ?? 'kg')) : null;

                    if ($weight !== null) {
                        $result['weights'][] = $weight;
                    }
                }

                continue;
            }

            if (in_array($name, self::SLEEP_METRICS, true)) {
                foreach ($rows as $row) {
                    $sleep = is_array($row) ? self::parseSleep($row) : null;

                    if ($sleep !== null) {
                        $result['sleep'][] = $sleep;
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Un entreno de HAE. Devuelve la fila lista para guardar y si es de
     * fuerza (que entonces no va a `activities`).
     *
     * @param array<string, mixed> $workout
     * @return array{row: array<string, mixed>, is_strength: bool}|null
     */
    private static function parseWorkout(array $workout): ?array
    {
        $date = self::date((string) ($workout['start'] ?? $workout['date'] ?? ''));

        if ($date === null) {
            return null;
        }

        $rawName = (string) ($workout['name'] ?? $workout['workoutActivityType'] ?? '');
        $key     = self::normalizeKey($rawName);

        $seconds = self::durationSeconds($workout);

        if ($seconds === null || $seconds <= 0) {
            return null;
        }

        $externalId = self::externalId($workout);

        if (in_array($key, self::STRENGTH_KEYS, true)) {
            return [
                'is_strength' => true,
                'row' => [
                    'date'        => $date,
                    'title'       => mb_substr($rawName !== '' ? $rawName : 'Entreno', 0, 120),
                    'minutes'     => (int) round($seconds / 60),
                    'external_id' => $externalId,
                ],
            ];
        }

        return [
            'is_strength' => false,
            'row' => [
                'activity_date' => $date,
                'kind'          => self::KIND_MAP[$key] ?? 'other',
                'duration_sec'  => $seconds,
                'distance_m'    => self::distanceMeters($workout),
                'avg_hr'        => self::heartRate($workout),
                'kcal'          => self::kcal($workout),
                'external_id'   => $externalId,
                'notes'         => $rawName !== '' ? mb_substr($rawName, 0, 255) : null,
            ],
        ];
    }

    /**
     * Una noche de sueño. HAE manda las horas en decimal («7.2») en unas
     * versiones y los minutos en otras; se distingue por el orden de
     * magnitud (nadie duerme 430 horas).
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>|null
     */
    private static function parseSleep(array $row): ?array
    {
        // La fecha de la noche es la de levantarse: si viene `sleepEnd`
        // se usa esa; si no, la propia `date` del registro.
        $date = self::date((string) ($row['sleepEnd'] ?? $row['date'] ?? ''));

        if ($date === null) {
            return null;
        }

        $asleep = self::minutes($row, ['asleep', 'totalSleep', 'asleepCore', 'core']);
        $inBed  = self::minutes($row, ['inBed', 'in_bed']);
        $deep   = self::minutes($row, ['deep', 'asleepDeep']);
        $rem    = self::minutes($row, ['rem', 'asleepREM', 'asleepRem']);

        // Algunas versiones mandan las fases sueltas y ninguna suma: si no
        // hay «asleep», se suma lo que haya.
        if ($asleep === null && ($deep !== null || $rem !== null)) {
            $asleep = (int) ($deep ?? 0) + (int) ($rem ?? 0);
        }

        if ($asleep === null && $inBed === null) {
            return null;
        }

        return [
            'sleep_date' => $date,
            'in_bed_min' => $inBed ?? $asleep ?? 0,
            'asleep_min' => $asleep ?? $inBed ?? 0,
            'deep_min'   => $deep,
            'rem_min'    => $rem,
        ];
    }

    /**
     * Un pesaje.
     *
     * @param array<string, mixed> $row
     * @return array{date:string, kg:float}|null
     */
    private static function parseWeight(array $row, string $units): ?array
    {
        $date = self::date((string) ($row['date'] ?? ''));
        $qty  = self::number($row['qty'] ?? $row['value'] ?? null);

        if ($date === null || $qty === null) {
            return null;
        }

        $unit = strtolower(trim((string) ($row['units'] ?? $units)));

        $kg = match ($unit) {
            'lb', 'lbs' => $qty * 0.45359237,
            'st'        => $qty * 6.35029318,
            'g'         => $qty / 1000,
            default     => $qty,
        };

        $kg = round($kg, 2);

        return ($kg >= 25 && $kg <= 400) ? ['date' => $date, 'kg' => $kg] : null;
    }

    // -----------------------------------------------------------------
    // Lectura tolerante de campos sueltos
    // -----------------------------------------------------------------

    /**
     * Minutos leídos del primer campo que exista de la lista. Si el
     * número es pequeño (menos de 24) se entiende que son HORAS.
     *
     * @param array<string, mixed> $row
     * @param array<int, string>   $keys
     */
    private static function minutes(array $row, array $keys): ?int
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $row)) {
                continue;
            }

            $value = self::number($row[$key]);

            if ($value === null || $value < 0) {
                continue;
            }

            $minutes = $value <= 24 ? $value * 60 : $value;

            return (int) round(min(1440, $minutes));
        }

        return null;
    }

    /**
     * Duración de un entreno en segundos. HAE manda `duration` en
     * segundos casi siempre, pero alguna versión lo manda en minutos; si
     * hay `start` y `end` se comprueba con ellos.
     *
     * @param array<string, mixed> $workout
     */
    private static function durationSeconds(array $workout): ?int
    {
        $start = strtotime((string) ($workout['start'] ?? ''));
        $end   = strtotime((string) ($workout['end'] ?? ''));

        if ($start !== false && $end !== false && $end > $start) {
            $seconds = $end - $start;

            return ($seconds > 0 && $seconds <= 86400) ? $seconds : null;
        }

        $duration = self::number($workout['duration'] ?? null);

        if ($duration === null || $duration <= 0) {
            return null;
        }

        // Menos de 300 «unidades» no puede ser segundos en un entreno de
        // verdad medido por HAE (serían 5 minutos justos): son minutos.
        $seconds = $duration < 300 ? $duration * 60 : $duration;

        return ($seconds > 0 && $seconds <= 86400) ? (int) round($seconds) : null;
    }

    /** @param array<string, mixed> $workout */
    private static function distanceMeters(array $workout): ?int
    {
        $field = $workout['distance'] ?? $workout['totalDistance'] ?? null;

        if ($field === null) {
            return null;
        }

        $qty   = self::number(is_array($field) ? ($field['qty'] ?? null) : $field);
        $units = strtolower(trim((string) (is_array($field) ? ($field['units'] ?? 'km') : 'km')));

        if ($qty === null || $qty <= 0) {
            return null;
        }

        $meters = match ($units) {
            'm', 'meters' => $qty,
            'mi', 'miles' => $qty * 1609.344,
            'yd'          => $qty * 0.9144,
            default       => $qty * 1000, // km
        };

        return (int) round($meters);
    }

    /** @param array<string, mixed> $workout */
    private static function heartRate(array $workout): ?int
    {
        $field = $workout['avgHeartRate'] ?? $workout['heartRateAverage'] ?? $workout['avg_heart_rate'] ?? null;

        // Algunas versiones mandan {"average": 152, "min": ..., "max": ...}.
        if (is_array($field)) {
            $field = $field['average'] ?? $field['avg'] ?? $field['qty'] ?? null;
        }

        $value = self::number($field);

        return ($value !== null && $value >= 30 && $value <= 240) ? (int) round($value) : null;
    }

    /** @param array<string, mixed> $workout */
    private static function kcal(array $workout): ?int
    {
        $field = $workout['activeEnergyBurned'] ?? $workout['activeEnergy'] ?? $workout['totalEnergyBurned'] ?? null;

        $qty   = self::number(is_array($field) ? ($field['qty'] ?? null) : $field);
        $units = strtolower(trim((string) (is_array($field) ? ($field['units'] ?? 'kcal') : 'kcal')));

        if ($qty === null || $qty <= 0) {
            return null;
        }

        // kJ a kcal, por si el iPhone está en unidades del sistema internacional.
        $kcal = in_array($units, ['kj', 'kilojoules'], true) ? $qty / 4.184 : $qty;

        return ($kcal > 0 && $kcal <= 20000) ? (int) round($kcal) : null;
    }

    /** @param array<string, mixed> $workout */
    private static function externalId(array $workout): ?string
    {
        foreach (['id', 'uuid', 'workoutId'] as $key) {
            $value = $workout[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return mb_substr(trim($value), 0, 64);
            }
        }

        // Sin identificador propio se fabrica uno estable con lo que hay:
        // así, reenviar el mismo entreno no lo duplica.
        $seed = (string) ($workout['start'] ?? '') . '|' . (string) ($workout['name'] ?? '');

        return trim($seed, '|') === '' ? null : 'hae-' . substr(sha1($seed), 0, 32);
    }

    /** Número venga como venga (int, float o cadena con coma decimal). */
    private static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (!is_string($value)) {
            return null;
        }

        $clean = str_replace(',', '.', trim($value));

        return is_numeric($clean) ? (float) $clean : null;
    }

    /**
     * Fecha 'Y-m-d' de una marca de tiempo de HAE
     * («2026-09-10 07:12:00 +0200», ISO 8601 o lo que sea que entienda
     * strtotime). Se descartan las futuras y las de antes de 2000.
     */
    public static function date(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $ts = strtotime($value);

        if ($ts === false) {
            return null;
        }

        $date = date('Y-m-d', $ts);

        return ($date >= '2000-01-01' && $date <= today()) ? $date : null;
    }

    /** «Indoor Cycling» -> «indoorcycling», para casar con el mapa de tipos. */
    private static function normalizeKey(string $name): string
    {
        $key = str_replace('HKWorkoutActivityType', '', trim($name));
        $key = preg_replace('/[^a-z]/', '', strtolower($key)) ?? '';

        return $key;
    }
}

<?php
/**
 * Fuerzalia - API de salud con token personal.
 *
 * Cuatro endpoints para que el iPhone mande datos solo, sin abrir la
 * aplicación: desde un Atajo («cuando termine un entreno...») o desde
 * Health Auto Export.
 *
 *   POST /api/v1/salud/actividades   cardio (correr, bici, nadar...)
 *   POST /api/v1/salud/entrenos      entrenos de gimnasio
 *   POST /api/v1/salud/sueno         el sueño de una noche
 *   POST /api/v1/salud/peso          pesajes
 *
 * Todos se autentican con `Authorization: Bearer <token>` (ver el trait
 * ApiTokenAuth). No hay sesión ni CSRF: al otro lado no hay un navegador,
 * hay un Atajo. El límite es de 120 peticiones por hora y token.
 *
 * Cada endpoint acepta DOS formatos y los distingue solo:
 *   1. El JSON sencillo documentado en el README (claves en español).
 *   2. El que manda Health Auto Export, que se reconoce por traer
 *      `data.workouts` o `data.metrics` (HealthAutoExportParser).
 *
 * Nada se duplica: las actividades y los entrenos se deduplican por
 * `external_id`, y el sueño y el peso por su fecha (una fila por noche y
 * una por día, como en el resto de la aplicación).
 */

declare(strict_types=1);

final class HealthApiController extends Controller
{
    use ApiTokenAuth;

    /** Como mucho, esto se procesa de una vez. */
    private const MAX_ITEMS = 500;

    /**
     * A propósito NO se llama al constructor de Controller: el suyo exige
     * token CSRF en todo POST, y aquí la identidad la da el Bearer.
     */
    public function __construct()
    {
    }

    // =================================================================
    // Endpoints
    // =================================================================

    /**
     * GET|POST /api/v1/salud/ping
     * Solo dice que el token vale. Es lo que usa el botón «Probar
     * conexión» del Atajo de ejemplo.
     */
    public function ping(): void
    {
        $user = $this->requireApiToken();

        $this->json([
            'ok'        => true,
            'mensaje'   => 'Conexión correcta.',
            'usuario'   => (string) $user['name'],
            'restantes' => $this->apiRemaining(),
        ]);
    }

    /** POST /api/v1/salud/actividades */
    public function activities(): void
    {
        $user    = $this->requireApiToken();
        $payload = $this->payload();

        if (HealthAutoExportParser::looksLikeHae($payload)) {
            $parsed = HealthAutoExportParser::parse($payload);
            $items  = $parsed['activities'];
        } else {
            $items = $this->items($payload, ['actividades', 'activities', 'workouts']);
            $items = array_map([$this, 'normalizeActivity'], $items);
        }

        $this->respondWith($this->saveActivities((int) $user['id'], $items, 'api'));
    }

    /**
     * POST /api/v1/salud/entrenos
     *
     * Los entrenos de FUERZA entran como sesión de gimnasio (sin series,
     * igual que en la importación). Si lo que llega es cardio (correr,
     * bici...), se guarda como actividad: es donde tiene sentido.
     */
    public function workouts(): void
    {
        $user   = $this->requireApiToken();
        $userId = (int) $user['id'];

        $payload = $this->payload();

        if (HealthAutoExportParser::looksLikeHae($payload)) {
            $parsed     = HealthAutoExportParser::parse($payload);
            $activities = $parsed['activities'];
            $workouts   = $parsed['workouts'];
        } else {
            $activities = [];
            $workouts   = [];

            foreach ($this->items($payload, ['entrenos', 'workouts', 'sesiones']) as $item) {
                $kind = $this->field($item, ['tipo', 'kind', 'actividad']);

                if (is_string($kind) && MetCalculator::isKind($kind) && $kind !== 'other') {
                    $activities[] = $this->normalizeActivity($item);
                    continue;
                }

                $workouts[] = $this->normalizeWorkout($item);
            }
        }

        $result = $this->saveActivities($userId, $activities, 'api');
        $saved  = $this->saveWorkouts($userId, $workouts);

        $this->respondWith([
            'created' => $result['created'] + $saved['created'],
            'skipped' => $result['skipped'] + $saved['skipped'],
            'detail'  => ['actividades' => $result['created'], 'entrenos' => $saved['created']],
        ]);
    }

    /** POST /api/v1/salud/sueno */
    public function sleep(): void
    {
        $user   = $this->requireApiToken();
        $userId = (int) $user['id'];

        $payload = $this->payload();

        if (HealthAutoExportParser::looksLikeHae($payload)) {
            $items = HealthAutoExportParser::parse($payload)['sleep'];
        } else {
            $items = array_map(
                [$this, 'normalizeSleep'],
                $this->items($payload, ['suenos', 'sueno', 'sleep', 'sleeps'])
            );
        }

        $created = 0;
        $skipped = 0;

        foreach (array_slice(array_filter($items), 0, self::MAX_ITEMS) as $item) {
            $date = (string) ($item['sleep_date'] ?? '');

            if ($date === '' || ((int) ($item['asleep_min'] ?? 0) <= 0 && (int) ($item['in_bed_min'] ?? 0) <= 0)) {
                $skipped++;
                continue;
            }

            SleepLog::record($userId, $date, $item + ['source' => 'api']);
            $created++;
        }

        $this->respondWith(['created' => $created, 'skipped' => $skipped]);
    }

    /** POST /api/v1/salud/peso */
    public function weight(): void
    {
        $user   = $this->requireApiToken();
        $userId = (int) $user['id'];

        $payload = $this->payload();

        if (HealthAutoExportParser::looksLikeHae($payload)) {
            $items = HealthAutoExportParser::parse($payload)['weights'];
        } else {
            $items = [];

            foreach ($this->items($payload, ['pesos', 'peso', 'weights']) as $item) {
                $date = HealthAutoExportParser::date((string) ($this->field($item, ['fecha', 'date']) ?? today()));
                $kg   = $this->number($this->field($item, ['kg', 'peso', 'weight', 'weight_kg', 'qty']));

                if ($date === null || $kg === null || $kg < 25 || $kg > 400) {
                    continue;
                }

                $items[] = ['date' => $date, 'kg' => round($kg, 2)];
            }
        }

        $created = 0;

        foreach (array_slice($items, 0, self::MAX_ITEMS) as $item) {
            BodyWeight::record($userId, (string) $item['date'], (float) $item['kg'], null, 'Desde el iPhone');
            $created++;
        }

        if ($created > 0) {
            // El peso entra en la fórmula de las calorías objetivo.
            UserProfile::recalculate($userId);
        }

        $this->respondWith(['created' => $created, 'skipped' => 0]);
    }

    // =================================================================
    // Guardado
    // =================================================================

    /**
     * Guarda actividades saltándose las que ya estaban (por external_id).
     *
     * @param array<int, array<string, mixed>|null> $items
     * @return array{created:int, skipped:int}
     */
    private function saveActivities(int $userId, array $items, string $source): array
    {
        $items = array_slice(array_values(array_filter($items)), 0, self::MAX_ITEMS);

        if ($items === []) {
            return ['created' => 0, 'skipped' => 0];
        }

        $weight   = BodyWeight::latestWeight($userId);
        $existing = Activity::existingExternalIds(
            $userId,
            array_map(static fn (array $i): string => (string) ($i['external_id'] ?? ''), $items)
        );

        $created = 0;
        $skipped = 0;
        $seen    = [];

        foreach ($items as $item) {
            $externalId = isset($item['external_id']) && $item['external_id'] !== '' ? (string) $item['external_id'] : null;

            if ($externalId !== null && (isset($existing[$externalId]) || isset($seen[$externalId]))) {
                $skipped++;
                continue;
            }

            if ((int) ($item['duration_sec'] ?? 0) <= 0 || ($item['activity_date'] ?? '') === '') {
                $skipped++;
                continue;
            }

            // Si el reloj no manda las calorías, se estiman por MET.
            if (($item['kcal'] ?? null) === null) {
                $item['kcal'] = MetCalculator::kcal(
                    (string) $item['kind'],
                    (int) $item['duration_sec'],
                    $item['distance_m'] ?? null,
                    $weight
                );
            }

            $item['source'] = $source;

            if (Activity::record($userId, $item) === null) {
                $skipped++;
                continue;
            }

            if ($externalId !== null) {
                $seen[$externalId] = true;
            }

            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * Guarda entrenos de gimnasio sin series, como hace la importación.
     *
     * @param array<int, array<string, mixed>|null> $items
     * @return array{created:int, skipped:int}
     */
    private function saveWorkouts(int $userId, array $items): array
    {
        $items   = array_slice(array_values(array_filter($items)), 0, self::MAX_ITEMS);
        $created = 0;
        $skipped = 0;

        foreach ($items as $item) {
            $date  = (string) ($item['date'] ?? '');
            $title = mb_substr((string) ($item['title'] ?? 'Entreno'), 0, 120);

            if ($date === '') {
                $skipped++;
                continue;
            }

            // Sin external_id en workout_sessions, la clave de «ya está»
            // es la misma que usa la importación: fecha + título.
            $exists = Database::value(
                'SELECT id FROM workout_sessions WHERE user_id = ? AND session_date = ? AND title = ? LIMIT 1',
                [$userId, $date, $title]
            );

            if ($exists !== null) {
                $skipped++;
                continue;
            }

            $minutes = isset($item['minutes']) ? (int) $item['minutes'] : 0;

            Database::insert('workout_sessions', [
                'user_id'      => $userId,
                'session_date' => $date,
                'title'        => $title,
                'finished_at'  => $date . ' 12:00:00',
                'notes'        => $minutes > 0
                    ? 'Desde el iPhone, sin series. Duración: ' . $minutes . ' min.'
                    : 'Desde el iPhone, sin series.',
            ]);

            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    // =================================================================
    // Lectura del cuerpo de la petición
    // =================================================================

    /**
     * El cuerpo JSON de la petición. Si no es JSON válido, 400.
     *
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $raw = (string) file_get_contents('php://input');

        if (trim($raw) === '') {
            $this->apiFail('El cuerpo de la petición está vacío. Manda un JSON.', 400);
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            $this->apiFail('El cuerpo de la petición no es un JSON válido.', 400);
        }

        return $decoded;
    }

    /**
     * La lista de elementos del cuerpo: se busca bajo cualquiera de las
     * claves que sabemos, y si no hay ninguna se entiende que el propio
     * cuerpo es UN elemento suelto (el caso típico de un Atajo).
     *
     * @param array<string, mixed> $payload
     * @param array<int, string>   $keys
     * @return array<int, array<string, mixed>>
     */
    private function items(array $payload, array $keys): array
    {
        foreach ($keys as $key) {
            $value = $payload[$key] ?? null;

            if (is_array($value) && $value !== []) {
                // Puede ser una lista o un único objeto.
                return array_values(array_filter(
                    array_is_list($value) ? $value : [$value],
                    'is_array'
                ));
            }
        }

        return $payload === [] ? [] : [$payload];
    }

    /**
     * Primer valor presente de entre varios nombres de campo. Así el
     * mismo endpoint entiende «fecha» y «date» sin duplicar código.
     *
     * @param array<string, mixed> $item
     * @param array<int, string>   $names
     */
    private function field(array $item, array $names): mixed
    {
        foreach ($names as $name) {
            if (array_key_exists($name, $item) && $item[$name] !== null && $item[$name] !== '') {
                return $item[$name];
            }
        }

        return null;
    }

    /**
     * Una actividad del JSON sencillo, pasada al formato de la tabla.
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>|null
     */
    private function normalizeActivity(array $item): ?array
    {
        $date = HealthAutoExportParser::date((string) ($this->field($item, ['fecha', 'date', 'start']) ?? today()));

        if ($date === null) {
            return null;
        }

        $seconds = $this->number($this->field($item, ['duration_sec', 'segundos', 'duracion_seg']));

        if ($seconds === null) {
            $minutes = $this->number($this->field($item, ['minutos', 'duration_min', 'minutes', 'duracion']));
            $seconds = $minutes === null ? null : $minutes * 60;
        }

        if ($seconds === null || $seconds <= 0 || $seconds > 86400) {
            return null;
        }

        $meters = $this->number($this->field($item, ['distance_m', 'metros', 'distancia_m']));

        if ($meters === null) {
            $km     = $this->number($this->field($item, ['km', 'distancia_km', 'distance_km', 'distancia']));
            $meters = $km === null ? null : $km * 1000;
        }

        $kind = (string) ($this->field($item, ['tipo', 'kind', 'actividad', 'name']) ?? 'other');
        $hr   = $this->number($this->field($item, ['fc_media', 'avg_hr', 'pulso', 'heart_rate']));
        $kcal = $this->number($this->field($item, ['kcal', 'calorias', 'calories']));

        return [
            'activity_date' => $date,
            'kind'          => MetCalculator::isKind($kind) ? $kind : 'other',
            'duration_sec'  => (int) round($seconds),
            'distance_m'    => $meters === null || $meters <= 0 ? null : (int) round($meters),
            'avg_hr'        => ($hr !== null && $hr >= 30 && $hr <= 240) ? (int) round($hr) : null,
            'kcal'          => ($kcal !== null && $kcal > 0) ? (int) round($kcal) : null,
            'external_id'   => $this->externalId($item),
            'notes'         => ($n = $this->field($item, ['notas', 'notes'])) === null ? null : mb_substr((string) $n, 0, 255),
        ];
    }

    /**
     * Un entreno de gimnasio del JSON sencillo.
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>|null
     */
    private function normalizeWorkout(array $item): ?array
    {
        $date = HealthAutoExportParser::date((string) ($this->field($item, ['fecha', 'date', 'start']) ?? today()));

        if ($date === null) {
            return null;
        }

        $minutes = $this->number($this->field($item, ['minutos', 'duration_min', 'minutes']));

        if ($minutes === null) {
            $seconds = $this->number($this->field($item, ['duration_sec', 'segundos']));
            $minutes = $seconds === null ? null : $seconds / 60;
        }

        return [
            'date'        => $date,
            'title'       => (string) ($this->field($item, ['titulo', 'title', 'nombre', 'name']) ?? 'Entreno'),
            'minutes'     => $minutes === null ? 0 : (int) round($minutes),
            'external_id' => $this->externalId($item),
        ];
    }

    /**
     * Una noche del JSON sencillo. Admite minutos ya calculados o las
     * horas de acostarse y levantarse, que es lo que sabe dar un Atajo.
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>|null
     */
    private function normalizeSleep(array $item): ?array
    {
        $date = HealthAutoExportParser::date((string) ($this->field($item, ['fecha', 'date', 'sleep_date']) ?? today()));

        if ($date === null) {
            return null;
        }

        $asleep = $this->number($this->field($item, ['dormido_min', 'asleep_min', 'minutos']));
        $inBed  = $this->number($this->field($item, ['en_cama_min', 'in_bed_min']));

        // «Me acosté a las 23:30 y me levanté a las 7:00».
        if ($asleep === null && $inBed === null) {
            $from = (string) ($this->field($item, ['acostado', 'bedtime', 'desde']) ?? '');
            $to   = (string) ($this->field($item, ['levantado', 'wakeup', 'hasta']) ?? '');

            $minutes = ($from !== '' && $to !== '') ? SleepLog::minutesBetween($from, $to) : null;

            if ($minutes === null) {
                return null;
            }

            $inBed  = $minutes;
            $asleep = $minutes;
        }

        $quality = $this->number($this->field($item, ['sensacion', 'quality', 'calidad']));

        return [
            'sleep_date'  => $date,
            'in_bed_min'  => (int) round($inBed ?? $asleep ?? 0),
            'asleep_min'  => (int) round($asleep ?? $inBed ?? 0),
            'deep_min'    => ($v = $this->number($this->field($item, ['profundo_min', 'deep_min']))) === null ? null : (int) round($v),
            'rem_min'     => ($v = $this->number($this->field($item, ['rem_min', 'rem']))) === null ? null : (int) round($v),
            'quality'     => ($quality !== null && $quality >= 1 && $quality <= 5) ? (int) round($quality) : null,
            'external_id' => $this->externalId($item),
        ];
    }

    /** El identificador del registro en el origen, si lo trae. */
    private function externalId(array $item): ?string
    {
        $value = $this->field($item, ['id', 'external_id', 'uuid']);

        return is_scalar($value) && (string) $value !== '' ? mb_substr((string) $value, 0, 64) : null;
    }

    /** Número venga como venga. */
    private function number(mixed $value): ?float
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
     * Respuesta común: qué se ha creado y qué se ha saltado.
     *
     * @param array{created:int, skipped:int, detail?:array<string, mixed>} $result
     */
    private function respondWith(array $result): never
    {
        $payload = [
            'ok'        => true,
            'creados'   => $result['created'],
            'omitidos'  => $result['skipped'],
            'restantes' => $this->apiRemaining(),
        ];

        if (isset($result['detail'])) {
            $payload['detalle'] = $result['detail'];
        }

        $this->json($payload);
    }
}

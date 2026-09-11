<?php
/**
 * Fuerzalia - Importar datos de otras aplicaciones.
 *
 * Admite tres orígenes:
 *
 *   1. CSV de peso: dos columnas, fecha y kilos. Es el mínimo común
 *      denominador: casi cualquier báscula o app sabe exportarlo.
 *   2. Apple Salud: el export.xml (o el export.zip entero) que genera
 *      Salud > tu foto > Exportar todos los datos. De ahí se sacan los
 *      registros HKQuantityTypeIdentifierBodyMass (peso) y los HKWorkout
 *      (entrenos, que entran sin series y con el tipo de actividad como
 *      título).
 *   3. CSV de Google Fit: el «Datos de actividad diaria» exportado desde
 *      Google Takeout, que trae una columna de peso medio.
 *
 * Dos cosas importantes de cómo está hecho:
 *
 *   - El XML se lee con XMLReader, es decir, NODO A NODO. El export de
 *     Apple de alguien con años de datos pasa de 500 MB: cargarlo con
 *     SimpleXML se comería toda la memoria del hosting. Con XMLReader la
 *     memoria que se usa no depende del tamaño del archivo.
 *   - Nada se guarda hasta que la persona ve la previsualización y lo
 *     confirma. El archivo se deja mientras tanto en /logs/importaciones
 *     (carpeta privada, fuera de public) y se borra al terminar.
 */

declare(strict_types=1);

final class HealthImportService
{
    /** Formatos que sabemos leer => etiqueta. */
    public const SOURCES = [
        'auto'   => 'Detectarlo solo (recomendado)',
        'csv'    => 'CSV de peso (fecha y kilos)',
        'apple'  => 'Apple Salud (export.xml o export.zip)',
        'google' => 'CSV de Google Fit',
    ];

    /** Registros que se importan como máximo de una vez. */
    public const MAX_ROWS = 20000;

    /** Carpeta privada donde espera el archivo entre la vista previa y el «Importar». */
    public const TEMP_DIR = 'logs/importaciones';

    /** Horas que se conserva un archivo subido antes de barrerlo. */
    private const TEMP_TTL_HOURS = 6;

    /** Tamaño máximo admitido, configurable. */
    public static function maxBytes(): int
    {
        $mb = (int) config('import.max_mb', 60);

        return max(1, min(500, $mb)) * 1024 * 1024;
    }

    /** El máximo, en texto para la interfaz («60 MB»). */
    public static function maxLabel(): string
    {
        return (int) round(self::maxBytes() / (1024 * 1024)) . ' MB';
    }

    // =================================================================
    // Archivo temporal entre la vista previa y la importación
    // =================================================================

    /** Carpeta absoluta de los archivos en espera. */
    public static function tempDirectory(): string
    {
        return BASE_PATH . '/' . self::TEMP_DIR;
    }

    /**
     * Mueve el archivo subido a la carpeta privada y devuelve su ficha,
     * o null si no se pudo.
     *
     * @param array<string, mixed> $file una entrada de $_FILES
     * @return array{token:string, name:string, size:int}|null
     */
    public static function park(array $file): ?array
    {
        $dir = self::tempDirectory();

        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            return null;
        }

        self::sweep();

        $token = bin2hex(random_bytes(16));
        $dest  = $dir . '/' . $token . '.dat';

        if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
            return null;
        }

        @chmod($dest, 0600);

        return [
            'token' => $token,
            'name'  => mb_substr((string) ($file['name'] ?? 'archivo'), 0, 120),
            'size'  => (int) ($file['size'] ?? 0),
        ];
    }

    /** Ruta del archivo aparcado, o null si el token no vale. */
    public static function parkedPath(string $token): ?string
    {
        if (preg_match('/^[a-f0-9]{32}$/', $token) !== 1) {
            return null;
        }

        $path = self::tempDirectory() . '/' . $token . '.dat';

        return is_file($path) ? $path : null;
    }

    /** Borra un archivo aparcado. */
    public static function discard(string $token): void
    {
        $path = self::parkedPath($token);

        if ($path !== null) {
            @unlink($path);
        }
    }

    /** Borra los archivos que alguien subió y nunca confirmó. */
    public static function sweep(): void
    {
        $limit = time() - (self::TEMP_TTL_HOURS * 3600);

        foreach ((array) glob(self::tempDirectory() . '/*.dat') as $file) {
            if (is_string($file) && is_file($file) && (int) filemtime($file) < $limit) {
                @unlink($file);
            }
        }
    }

    // =================================================================
    // Lectura
    // =================================================================

    /**
     * Lee un archivo y devuelve lo que se podría importar.
     *
     * @return array{
     *     ok: bool,
     *     error: string|null,
     *     format: string,
     *     format_label: string,
     *     weights: array<string, float>,
     *     workouts: array<int, array{date:string, title:string, minutes:int|null}>,
     *     skipped: int
     * }
     */
    public static function read(string $path, string $source = 'auto'): array
    {
        $empty = [
            'ok'           => false,
            'error'        => null,
            'format'       => $source,
            'format_label' => '',
            'weights'      => [],
            'workouts'     => [],
            // cardio-y-salud: el export de Apple trae además cardio y sueño.
            'activities'   => [],
            'sleep'        => [],
            'skipped'      => 0,
        ];

        if (!is_file($path)) {
            $empty['error'] = 'El archivo ya no está. Vuelve a subirlo.';

            return $empty;
        }

        $format = $source === 'auto' ? self::detect($path) : $source;

        try {
            $result = match ($format) {
                'apple'  => self::readApple($path),
                'google' => self::readCsv($path, true),
                'csv'    => self::readCsv($path, false),
                default  => null,
            };
        } catch (Throwable $e) {
            Logger::warning('Importación fallida', ['error' => $e->getMessage()]);

            $result = null;
            $empty['error'] = 'No se ha podido leer el archivo. Comprueba que es el que exporta la aplicación, sin modificar.';
        }

        if ($result === null) {
            $empty['error'] ??= 'No reconozco este archivo. Sube un CSV de peso, el export de Apple Salud o el CSV de Google Fit.';

            return $empty;
        }

        $result['format']       = $format;
        $result['format_label'] = self::SOURCES[$format] ?? $format;

        return $result;
    }

    /**
     * Adivina el formato mirando el principio del archivo (y la
     * extensión solo como pista).
     */
    private static function detect(string $path): string
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return 'csv';
        }

        $head = (string) fread($handle, 4096);
        fclose($handle);

        // Un ZIP siempre empieza por PK: solo puede ser el de Apple.
        if (str_starts_with($head, "PK\x03\x04")) {
            return 'apple';
        }

        if (str_contains($head, '<HealthData') || str_contains($head, 'HKQuantityTypeIdentifier')) {
            return 'apple';
        }

        // Google Fit no trae una columna «peso» a secas: trae el peso
        // medio, el máximo y el mínimo de cada día. Esa es la pista.
        if (preg_match('/(peso|weight)[^,;\r\n]{0,30}(medio|average)|(medio|average)[^,;\r\n]{0,30}(peso|weight)/i', $head) === 1) {
            return 'google';
        }

        return 'csv';
    }

    // -----------------------------------------------------------------
    // CSV
    // -----------------------------------------------------------------

    /**
     * Lee un CSV de peso. Con $google = true busca además la columna
     * «Peso medio (kg)» del export de Google Fit.
     *
     * @return array<string, mixed>|null
     */
    private static function readCsv(string $path, bool $google): ?array
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return null;
        }

        $weights = [];
        $skipped = 0;
        $line    = 0;
        $dateCol = null;
        $kgCol   = null;

        // El separador se decide con la primera línea: Excel en español
        // escribe «;» y el resto del mundo «,».
        $first     = (string) fgets($handle);
        $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($handle);

        // El carácter de escape va explícito y vacío: es el
        // comportamiento estándar de CSV y el que PHP 8.5 pide indicar.
        while (($row = fgetcsv($handle, 0, $separator, '"', '')) !== false) {
            $line++;

            if ($row === [null] || $row === []) {
                continue;
            }

            $cells = array_map(static fn ($c): string => trim((string) $c), $row);

            // Cabecera: en la primera fila útil buscamos las columnas.
            if ($dateCol === null) {
                [$dateCol, $kgCol] = self::csvColumns($cells, $google);

                // Si la primera fila ya son datos (sin cabecera), se usa
                // el orden clásico: fecha, kilos.
                if ($dateCol === null) {
                    $dateCol = 0;
                    $kgCol   = 1;
                } else {
                    continue;
                }
            }

            $date = self::normalizeDate($cells[$dateCol] ?? '');
            $kg   = self::normalizeWeight($cells[$kgCol ?? 1] ?? '');

            if ($date === null || $kg === null) {
                $skipped++;
                continue;
            }

            $weights[$date] = $kg;

            if (count($weights) >= self::MAX_ROWS) {
                break;
            }
        }

        fclose($handle);

        if ($weights === [] && $line <= 1) {
            return null;
        }

        ksort($weights);

        return [
            'ok'         => true,
            'error'      => null,
            'weights'    => $weights,
            'workouts'   => [],
            'activities' => [],
            'sleep'      => [],
            'skipped'    => $skipped,
        ];
    }

    /**
     * Índices de la columna de fecha y de la de peso en una cabecera.
     *
     * @param array<int, string> $cells
     * @return array{0:int|null, 1:int|null}
     */
    private static function csvColumns(array $cells, bool $google): array
    {
        $dateCol  = null;
        $kgCol    = null;
        $anyKgCol = null;

        foreach ($cells as $index => $cell) {
            $name = normalize_text($cell);

            if ($name === '') {
                continue;
            }

            if ($dateCol === null && preg_match('/\b(fecha|date|dia|day)\b/', $name) === 1) {
                $dateCol = $index;
            }

            if (preg_match('/(peso|weight|kg)/', $name) !== 1) {
                continue;
            }

            $anyKgCol ??= $index;

            // En Google Fit hay tres columnas de peso (medio, máximo y
            // mínimo): nos quedamos con el medio. En cualquier otro CSV,
            // con la primera que hable de peso.
            $isAverage = str_contains($name, 'medio') || str_contains($name, 'average');

            if ($kgCol === null && (!$google || $isAverage)) {
                $kgCol = $index;
            }
        }

        // Un CSV normal que se haya confundido con uno de Google: mejor
        // una columna de peso cualquiera que ninguna.
        $kgCol ??= $anyKgCol;

        if ($dateCol === null || $kgCol === null) {
            return [null, null];
        }

        return [$dateCol, $kgCol];
    }

    // -----------------------------------------------------------------
    // Apple Salud
    // -----------------------------------------------------------------

    /**
     * Lee el export de Apple Salud, sea el XML suelto o el ZIP entero.
     *
     * @return array<string, mixed>|null
     */
    private static function readApple(string $path): ?array
    {
        $xmlPath  = $path;
        $extracted = null;

        $handle = @fopen($path, 'rb');
        $isZip  = $handle !== false && fread($handle, 4) === "PK\x03\x04";

        if ($handle !== false) {
            fclose($handle);
        }

        if ($isZip) {
            $extracted = self::extractAppleXml($path);

            if ($extracted === null) {
                return null;
            }

            $xmlPath = $extracted;
        }

        try {
            $result = self::parseAppleXml($xmlPath);
        } finally {
            if ($extracted !== null) {
                @unlink($extracted);
            }
        }

        return $result;
    }

    /**
     * Saca el export.xml de dentro del ZIP a un archivo temporal, en
     * trozos: el XML descomprimido puede ocupar cientos de megas y no
     * cabe en memoria.
     */
    private static function extractAppleXml(string $zipPath): ?string
    {
        if (!class_exists('ZipArchive')) {
            return null;
        }

        $zip = new ZipArchive();

        if ($zip->open($zipPath) !== true) {
            return null;
        }

        $entry = null;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);

            // «exportar.xml» es el nombre en un iPhone en español.
            if (preg_match('#(^|/)(export|exportar)\.xml$#i', $name) === 1) {
                $entry = $name;
                break;
            }
        }

        if ($entry === null) {
            $zip->close();

            return null;
        }

        $in  = $zip->getStream($entry);
        $out = self::tempDirectory() . '/' . bin2hex(random_bytes(8)) . '.xml';
        $fh  = @fopen($out, 'wb');

        if ($in === false || $fh === false) {
            $zip->close();

            return null;
        }

        while (!feof($in)) {
            fwrite($fh, (string) fread($in, 1024 * 256));
        }

        fclose($in);
        fclose($fh);
        $zip->close();

        return $out;
    }

    /**
     * Recorre el XML nodo a nodo quedándose con el peso y los entrenos.
     *
     * @return array<string, mixed>|null
     */
    private static function parseAppleXml(string $path): ?array
    {
        $reader = new XMLReader();

        // LIBXML_NONET y nada de sustituir entidades: los export de
        // Apple traen un DOCTYPE delante, y sin estas dos cosas un
        // archivo manipulado podría hacer que el servidor fuera a buscar
        // entidades a otro sitio o leyera archivos locales (XXE).
        if (@$reader->open($path, null, LIBXML_NONET) === false) {
            return null;
        }

        $weights    = [];
        $workouts   = [];
        $activities = [];
        $nights     = [];
        $skipped    = 0;
        $seen       = [];

        while (@$reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }

            if ($reader->name === 'Record') {
                $type = (string) $reader->getAttribute('type');

                // cardio-y-salud: el sueño viene como registros de
                // categoría, uno por tramo (en la cama, sueño profundo...).
                if ($type === 'HKCategoryTypeIdentifierSleepAnalysis') {
                    self::collectSleepSegment(
                        $nights,
                        (string) $reader->getAttribute('value'),
                        (string) $reader->getAttribute('startDate'),
                        (string) $reader->getAttribute('endDate')
                    );

                    continue;
                }

                if ($type !== 'HKQuantityTypeIdentifierBodyMass') {
                    continue;
                }

                $date = self::normalizeDate((string) $reader->getAttribute('startDate'));
                $kg   = self::appleWeight(
                    (string) $reader->getAttribute('value'),
                    (string) $reader->getAttribute('unit')
                );

                if ($date === null || $kg === null) {
                    $skipped++;
                    continue;
                }

                // Varios pesajes el mismo día: se queda el último.
                $weights[$date] = $kg;

                continue;
            }

            if ($reader->name === 'Workout') {
                $date = self::normalizeDate((string) $reader->getAttribute('startDate'));

                if ($date === null) {
                    $skipped++;
                    continue;
                }

                $rawType = (string) $reader->getAttribute('workoutActivityType');
                $minutes = self::appleMinutes(
                    (string) $reader->getAttribute('duration'),
                    (string) $reader->getAttribute('durationUnit')
                );

                // cardio-y-salud: lo que es cardio entra como ACTIVIDAD
                // (minutos, kilómetros y pulsaciones); lo que es fuerza,
                // como entreno sin series, igual que antes.
                $kind = self::appleKind($rawType);

                if ($kind !== null) {
                    $externalId = self::appleWorkoutId($reader, $rawType);

                    if (isset($seen[$externalId])) {
                        continue;
                    }

                    $seen[$externalId] = true;

                    $activities[] = [
                        'activity_date' => $date,
                        'kind'          => $kind,
                        'duration_sec'  => ($minutes ?? 0) * 60,
                        'distance_m'    => self::appleDistance(
                            (string) $reader->getAttribute('totalDistance'),
                            (string) $reader->getAttribute('totalDistanceUnit')
                        ),
                        'avg_hr'        => null,
                        'kcal'          => self::appleEnergy(
                            (string) $reader->getAttribute('totalEnergyBurned'),
                            (string) $reader->getAttribute('totalEnergyBurnedUnit')
                        ),
                        'external_id'   => $externalId,
                        'notes'         => self::appleActivity($rawType),
                    ];

                    continue;
                }

                $title = self::appleActivity($rawType);
                $key   = $date . '|' . $title;

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                $workouts[] = [
                    'date'    => $date,
                    'title'   => $title,
                    'minutes' => $minutes,
                ];
            }

            if (count($weights) + count($workouts) + count($activities) >= self::MAX_ROWS) {
                break;
            }
        }

        $reader->close();

        ksort($weights);
        usort($workouts, static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
        usort($activities, static fn (array $a, array $b): int => strcmp($a['activity_date'], $b['activity_date']));

        // Las actividades sin duración no sirven de nada: se descartan.
        $activities = array_values(array_filter(
            $activities,
            static fn (array $a): bool => (int) $a['duration_sec'] > 0
        ));

        return [
            'ok'         => true,
            'error'      => null,
            'weights'    => $weights,
            'workouts'   => $workouts,
            'activities' => $activities,
            'sleep'      => self::finishNights($nights),
            'skipped'    => $skipped,
        ];
    }

    /** Peso de Apple pasado a kilos (puede venir en libras o en stones). */
    private static function appleWeight(string $value, string $unit): ?float
    {
        $kg = self::normalizeWeight($value, false);

        if ($kg === null) {
            return null;
        }

        $kg = match (strtolower(trim($unit))) {
            'lb', 'lbs' => $kg * 0.45359237,
            'st'        => $kg * 6.35029318,
            'g'         => $kg / 1000,
            default     => $kg,
        };

        return ($kg >= 25 && $kg <= 400) ? round($kg, 2) : null;
    }

    /** Duración del entreno en minutos, si viene. */
    private static function appleMinutes(string $duration, string $unit): ?int
    {
        if (!is_numeric($duration)) {
            return null;
        }

        $minutes = match (strtolower(trim($unit))) {
            'sec', 's'  => (float) $duration / 60,
            'hour', 'h' => (float) $duration * 60,
            default     => (float) $duration,
        };

        $minutes = (int) round($minutes);

        return ($minutes > 0 && $minutes <= 1440) ? $minutes : null;
    }

    /**
     * Título legible del tipo de actividad de Apple.
     * Los que no conocemos se quedan con el nombre técnico sin el
     * prefijo, que ya se entiende bastante («Pilates», «Rowing»).
     */
    private static function appleActivity(string $type): string
    {
        $key = str_replace('HKWorkoutActivityType', '', trim($type));

        $labels = [
            'TraditionalStrengthTraining'  => 'Pesas',
            'FunctionalStrengthTraining'   => 'Fuerza funcional',
            'CoreTraining'                 => 'Core',
            'HighIntensityIntervalTraining' => 'HIIT',
            'Running'                      => 'Correr',
            'Walking'                      => 'Caminar',
            'Cycling'                      => 'Bici',
            'Swimming'                     => 'Natación',
            'Elliptical'                   => 'Elíptica',
            'Rowing'                       => 'Remo',
            'Yoga'                         => 'Yoga',
            'Pilates'                      => 'Pilates',
            'Hiking'                       => 'Senderismo',
            'StairClimbing'                => 'Escaleras',
            'Dance'                        => 'Baile',
            'Boxing'                       => 'Boxeo',
            'Cooldown'                     => 'Vuelta a la calma',
            'Flexibility'                  => 'Movilidad',
            'MixedCardio'                  => 'Cardio',
            'Other'                        => 'Otro',
        ];

        $label = $labels[$key] ?? ($key !== '' ? $key : 'Entreno');

        return mb_substr('Apple Salud: ' . $label, 0, 120);
    }

    // -----------------------------------------------------------------
    // Normalización de valores sueltos
    // -----------------------------------------------------------------

    /**
     * Convierte a 'AAAA-MM-DD' lo que venga: ISO, con hora y zona
     * horaria (Apple), o d/m/AAAA. Devuelve null si no es una fecha
     * razonable.
     */
    public static function normalizeDate(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        // AAAA-MM-DD al principio (con o sin hora detrás): el caso común.
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m) === 1) {
            $date = $m[1] . '-' . $m[2] . '-' . $m[3];

            return self::plausibleDate($date) ? $date : null;
        }

        // D/M/AAAA o D-M-AAAA.
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})#', $value, $m) === 1) {
            $date = sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);

            return self::plausibleDate($date) ? $date : null;
        }

        return null;
    }

    /** ¿Es una fecha real y de este siglo (y no futura)? */
    private static function plausibleDate(string $date): bool
    {
        [$y, $m, $d] = array_map('intval', explode('-', $date));

        return checkdate($m, $d, $y) && $y >= 2000 && $date <= today();
    }

    /**
     * Convierte «82,4», «82.4» o «82.4 kg» en 82.4. Con $clamp = true
     * (el caso de los CSV) descarta lo que no sea un peso humano.
     */
    public static function normalizeWeight(string $value, bool $clamp = true): ?float
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        // Se quita la unidad y se normaliza la coma decimal.
        $value = str_replace([' ', "\xc2\xa0"], '', $value);
        $value = preg_replace('/(kg|kgs|kilos?)$/i', '', $value) ?? $value;
        $value = str_replace(',', '.', $value);

        if (!is_numeric($value)) {
            return null;
        }

        $kg = round((float) $value, 2);

        if ($clamp && ($kg < 25 || $kg > 400)) {
            return null;
        }

        return $kg;
    }

    // =================================================================
    // Guardado
    // =================================================================

    /**
     * Qué fechas de las leídas ya existen en la cuenta. Sirve para
     * contarlas en la vista previa y para no duplicar al importar.
     *
     * @param array<string, float> $weights
     * @return array<string, true>
     */
    public static function existingWeightDates(int $userId, array $weights): array
    {
        if ($weights === []) {
            return [];
        }

        $dates = array_keys($weights);
        $marks = implode(',', array_fill(0, count($dates), '?'));

        $rows = Database::fetchAll(
            'SELECT measured_on FROM body_weights WHERE user_id = ? AND measured_on IN (' . $marks . ')',
            array_merge([$userId], $dates)
        );

        $existing = [];
        foreach ($rows as $row) {
            $existing[(string) $row['measured_on']] = true;
        }

        return $existing;
    }

    /**
     * Entrenos que ya están (misma fecha y mismo título).
     *
     * @param array<int, array{date:string, title:string, minutes:int|null}> $workouts
     * @return array<string, true> clave 'fecha|título'
     */
    public static function existingWorkoutKeys(int $userId, array $workouts): array
    {
        if ($workouts === []) {
            return [];
        }

        $dates = array_values(array_unique(array_column($workouts, 'date')));
        $marks = implode(',', array_fill(0, count($dates), '?'));

        $rows = Database::fetchAll(
            'SELECT session_date, title FROM workout_sessions
              WHERE user_id = ? AND session_date IN (' . $marks . ')',
            array_merge([$userId], $dates)
        );

        $existing = [];
        foreach ($rows as $row) {
            $existing[(string) $row['session_date'] . '|' . (string) $row['title']] = true;
        }

        return $existing;
    }

    /**
     * Guarda de verdad lo que no estuviera ya.
     *
     * @param array<string, float> $weights
     * @param array<int, array{date:string, title:string, minutes:int|null}> $workouts
     * @return array{weights:int, workouts:int, skipped:int}
     */
    public static function import(int $userId, array $weights, array $workouts, bool $withWorkouts): array
    {
        $existingWeights  = self::existingWeightDates($userId, $weights);
        $existingWorkouts = $withWorkouts ? self::existingWorkoutKeys($userId, $workouts) : [];

        $added   = 0;
        $skipped = 0;

        Database::transaction(static function () use (
            $userId,
            $weights,
            $existingWeights,
            &$added,
            &$skipped
        ): void {
            foreach ($weights as $date => $kg) {
                // Lo que ya tenías NO se toca: tus datos mandan sobre los
                // que llegan de fuera.
                if (isset($existingWeights[$date])) {
                    $skipped++;
                    continue;
                }

                BodyWeight::record($userId, (string) $date, (float) $kg, null, 'Importado');
                $added++;
            }
        });

        $addedWorkouts = 0;

        if ($withWorkouts && $workouts !== []) {
            Database::transaction(static function () use (
                $userId,
                $workouts,
                $existingWorkouts,
                &$addedWorkouts,
                &$skipped
            ): void {
                foreach ($workouts as $workout) {
                    $key = $workout['date'] . '|' . $workout['title'];

                    if (isset($existingWorkouts[$key])) {
                        $skipped++;
                        continue;
                    }

                    Database::insert('workout_sessions', [
                        'user_id'      => $userId,
                        'session_date' => $workout['date'],
                        'title'        => $workout['title'],
                        'finished_at'  => $workout['date'] . ' 12:00:00',
                        'notes'        => $workout['minutes'] === null
                            ? 'Importado, sin series.'
                            : 'Importado, sin series. Duración: ' . $workout['minutes'] . ' min.',
                    ]);

                    $addedWorkouts++;
                }
            });
        }

        // El peso nuevo puede cambiar las calorías objetivo.
        if ($added > 0) {
            UserProfile::recalculate($userId);
        }

        return ['weights' => $added, 'workouts' => $addedWorkouts, 'skipped' => $skipped];
    }

    // =================================================================
    // cardio-y-salud: cardio y sueño del export de Apple
    // =================================================================

    /**
     * Tipos de actividad de Apple que son CARDIO, y su equivalente en
     * Fuerzalia. Lo que no esté aquí (pesas, yoga, movilidad...) sigue
     * entrando como entreno sin series, como hasta ahora.
     */
    private const APPLE_CARDIO_KINDS = [
        'Running'                       => 'run',
        'TrailRunning'                  => 'run',
        'Walking'                       => 'walk',
        'Hiking'                        => 'walk',
        'Cycling'                       => 'bike',
        'IndoorCycling'                 => 'bike',
        'Swimming'                      => 'swim',
        'SwimBikeRun'                   => 'other',
        'Rowing'                        => 'row',
        'HighIntensityIntervalTraining' => 'hiit',
        'Elliptical'                    => 'other',
        'StairClimbing'                 => 'other',
        'MixedCardio'                   => 'other',
    ];

    /**
     * Valores de HKCategoryTypeIdentifierSleepAnalysis que nos importan.
     * «InBed» es el tiempo en la cama; el resto son tramos dormido.
     */
    private const APPLE_SLEEP_VALUES = [
        'HKCategoryValueSleepAnalysisInBed'              => 'in_bed',
        'HKCategoryValueSleepAnalysisAsleep'             => 'asleep',
        'HKCategoryValueSleepAnalysisAsleepUnspecified'  => 'asleep',
        'HKCategoryValueSleepAnalysisAsleepCore'         => 'asleep',
        'HKCategoryValueSleepAnalysisAsleepDeep'         => 'deep',
        'HKCategoryValueSleepAnalysisAsleepREM'          => 'rem',
    ];

    /** Hora a partir de la cual un tramo de sueño se cuenta en la noche SIGUIENTE. */
    private const NIGHT_CUTOFF_HOUR = 18;

    /** ¿Es cardio este tipo de entreno de Apple? Devuelve su equivalente o null. */
    private static function appleKind(string $type): ?string
    {
        $key = str_replace('HKWorkoutActivityType', '', trim($type));

        return self::APPLE_CARDIO_KINDS[$key] ?? null;
    }

    /**
     * Identificador estable de un entreno de Apple, para no duplicarlo si
     * se importa el export dos veces.
     *
     * El export.xml normalmente NO trae el UUID del registro como
     * atributo (está en los <MetadataEntry> hijos, y recorrerlos con
     * XMLReader obligaría a bajar un nivel por cada entreno). Si viene,
     * se usa; si no, se fabrica uno a partir de lo que identifica a ese
     * entreno de forma única: tipo, inicio y fin. El resultado es el
     * mismo cada vez que se lee el mismo archivo, que es justo lo que
     * hace falta para deduplicar.
     */
    private static function appleWorkoutId(XMLReader $reader, string $type): string
    {
        foreach (['HKExternalUUID', 'UUID', 'uuid'] as $attribute) {
            $value = $reader->getAttribute($attribute);

            if (is_string($value) && trim($value) !== '') {
                return mb_substr(trim($value), 0, 64);
            }
        }

        $seed = $type . '|' . (string) $reader->getAttribute('startDate')
            . '|' . (string) $reader->getAttribute('endDate');

        return 'apple-' . substr(sha1($seed), 0, 40);
    }

    /** Distancia de un entreno de Apple en metros. */
    private static function appleDistance(string $value, string $unit): ?int
    {
        if (!is_numeric($value) || (float) $value <= 0) {
            return null;
        }

        $meters = match (strtolower(trim($unit))) {
            'm'     => (float) $value,
            'mi'    => (float) $value * 1609.344,
            'yd'    => (float) $value * 0.9144,
            default => (float) $value * 1000, // km
        };

        return ($meters > 0 && $meters < 1000000) ? (int) round($meters) : null;
    }

    /** Calorías de un entreno de Apple. */
    private static function appleEnergy(string $value, string $unit): ?int
    {
        if (!is_numeric($value) || (float) $value <= 0) {
            return null;
        }

        $kcal = in_array(strtolower(trim($unit)), ['kj', 'kilojoules'], true)
            ? (float) $value / 4.184
            : (float) $value;

        return ($kcal > 0 && $kcal <= 20000) ? (int) round($kcal) : null;
    }

    /**
     * Suma un tramo de sueño a la noche que le toca.
     *
     * La noche es la del día en que TERMINA: un tramo que acaba a las
     * 7:00 del martes es de la noche del martes. Los tramos que terminan
     * después de las seis de la tarde (una siesta larga, o alguien que
     * duerme de día) se cuentan en la noche siguiente, que es donde los
     * pone también la propia app Salud.
     *
     * @param array<string, array<string, int>> $nights se modifica en sitio
     */
    private static function collectSleepSegment(array &$nights, string $value, string $start, string $end): void
    {
        $category = self::APPLE_SLEEP_VALUES[trim($value)] ?? null;

        if ($category === null) {
            return; // «Awake» y lo que no conocemos no suma.
        }

        $from = strtotime($start);
        $to   = strtotime($end);

        if ($from === false || $to === false || $to <= $from) {
            return;
        }

        $minutes = (int) round(($to - $from) / 60);

        if ($minutes <= 0 || $minutes > 1440) {
            return;
        }

        $night = (int) date('G', $to) >= self::NIGHT_CUTOFF_HOUR
            ? date('Y-m-d', strtotime('+1 day', $to))
            : date('Y-m-d', $to);

        if ($night > today()) {
            return;
        }

        $nights[$night] ??= ['in_bed' => 0, 'asleep' => 0, 'deep' => 0, 'rem' => 0];
        $nights[$night][$category] += $minutes;
    }

    /**
     * Cierra las noches acumuladas y las deja listas para guardar.
     *
     * El sueño profundo y el REM son tramos DENTRO del sueño, así que
     * suman al total de «dormido»: Apple los manda como categorías
     * distintas, no como un desglose aparte.
     *
     * @param array<string, array<string, int>> $nights
     * @return array<int, array<string, mixed>>
     */
    private static function finishNights(array $nights): array
    {
        ksort($nights);

        $rows = [];

        foreach ($nights as $date => $parts) {
            $asleep = min(1440, $parts['asleep'] + $parts['deep'] + $parts['rem']);
            $inBed  = min(1440, max($parts['in_bed'], $asleep));

            if ($asleep <= 0 && $inBed <= 0) {
                continue;
            }

            $rows[] = [
                'sleep_date' => (string) $date,
                'in_bed_min' => $inBed,
                'asleep_min' => $asleep,
                'deep_min'   => $parts['deep'] > 0 ? min(1440, $parts['deep']) : null,
                'rem_min'    => $parts['rem'] > 0 ? min(1440, $parts['rem']) : null,
            ];
        }

        return $rows;
    }

    /**
     * Cuántas de esas actividades son nuevas (por su external_id).
     *
     * @param array<int, array<string, mixed>> $activities
     * @return array<string, true>
     */
    public static function existingActivityIds(int $userId, array $activities): array
    {
        return Activity::existingExternalIds(
            $userId,
            array_map(static fn (array $a): string => (string) ($a['external_id'] ?? ''), $activities)
        );
    }

    /**
     * Cuántas de esas noches ya están anotadas.
     *
     * @param array<int, array<string, mixed>> $sleep
     * @return array<string, true>
     */
    public static function existingSleepDates(int $userId, array $sleep): array
    {
        $dates = array_values(array_unique(array_map(
            static fn (array $n): string => (string) $n['sleep_date'],
            $sleep
        )));

        if ($dates === []) {
            return [];
        }

        $existing = [];

        foreach (array_chunk($dates, 500) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $rows  = Database::fetchAll(
                'SELECT sleep_date FROM sleep_logs WHERE user_id = ? AND sleep_date IN (' . $marks . ')',
                array_merge([$userId], $chunk)
            );

            foreach ($rows as $row) {
                $existing[(string) $row['sleep_date']] = true;
            }
        }

        return $existing;
    }

    /**
     * Guarda el cardio y el sueño leídos del export. Va aparte de
     * import() para no cambiarle la firma a lo que ya funcionaba.
     *
     * @param array<int, array<string, mixed>> $activities
     * @param array<int, array<string, mixed>> $sleep
     * @return array{activities:int, sleep:int, skipped:int}
     */
    public static function importHealth(
        int $userId,
        array $activities,
        array $sleep,
        bool $withActivities = true,
        bool $withSleep = true
    ): array {
        $addedActivities = 0;
        $addedSleep      = 0;
        $skipped         = 0;

        if ($withActivities && $activities !== []) {
            $weightKg = BodyWeight::latestWeight($userId);
            $existing = self::existingActivityIds($userId, $activities);

            Database::transaction(static function () use (
                $userId,
                $activities,
                $existing,
                $weightKg,
                &$addedActivities,
                &$skipped
            ): void {
                foreach ($activities as $activity) {
                    $externalId = (string) ($activity['external_id'] ?? '');

                    if ($externalId !== '' && isset($existing[$externalId])) {
                        $skipped++;
                        continue;
                    }

                    // Si Apple no manda las calorías, se estiman por MET.
                    if (($activity['kcal'] ?? null) === null) {
                        $activity['kcal'] = MetCalculator::kcal(
                            (string) $activity['kind'],
                            (int) $activity['duration_sec'],
                            $activity['distance_m'] ?? null,
                            $weightKg
                        );
                    }

                    $activity['source'] = 'apple_health';

                    if (Activity::record($userId, $activity) === null) {
                        $skipped++;
                        continue;
                    }

                    $addedActivities++;
                }
            });
        }

        if ($withSleep && $sleep !== []) {
            $existing = self::existingSleepDates($userId, $sleep);

            Database::transaction(static function () use (
                $userId,
                $sleep,
                $existing,
                &$addedSleep,
                &$skipped
            ): void {
                foreach ($sleep as $night) {
                    // Lo que ya tenías NO se toca, igual que con el peso.
                    if (isset($existing[(string) $night['sleep_date']])) {
                        $skipped++;
                        continue;
                    }

                    SleepLog::record($userId, (string) $night['sleep_date'], $night + ['source' => 'apple_health']);
                    $addedSleep++;
                }
            });
        }

        return ['activities' => $addedActivities, 'sleep' => $addedSleep, 'skipped' => $skipped];
    }
}

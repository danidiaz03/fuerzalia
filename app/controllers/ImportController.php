<?php
/**
 * Fuerzalia - Importar datos de otras aplicaciones.
 *
 * Flujo en dos pasos, a propósito:
 *   1. Subes el archivo. Se aparca en una carpeta privada y se lee para
 *      contarte qué hay dentro y cuánto es nuevo. No se guarda nada.
 *   2. Confirmas. Solo entonces se escriben las filas que no estuvieran
 *      ya, y el archivo se borra.
 *
 * Así nadie se encuentra con quinientos pesos importados por sorpresa.
 * El trabajo de leer los archivos lo hace HealthImportService.
 */

declare(strict_types=1);

final class ImportController extends Controller
{
    protected string $activeNav = 'profile';

    /** Clave de sesión donde vive la ficha del archivo aparcado. */
    private const SESSION_KEY = 'import_file';

    /** GET /perfil/importar */
    public function form(): void
    {
        $this->requireAuth();

        $this->pageTitle = 'Importar datos';
        $this->render('profile/import', [
            'sources'    => HealthImportService::SOURCES,
            'maxLabel'   => HealthImportService::maxLabel(),
            'preview'    => null,
            'parked'     => null,
        ]);
    }

    /** POST /perfil/importar — sube el archivo y enseña la vista previa */
    public function preview(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $file   = $_FILES['file'] ?? null;
        $source = (string) input('source', 'auto');
        $source = isset(HealthImportService::SOURCES[$source]) ? $source : 'auto';

        $error = $this->uploadError($file);

        if ($error !== null) {
            flash('error', $error);
            redirect('/perfil/importar');
        }

        // Lo anterior que hubiera aparcado se tira: solo un archivo a la vez.
        $this->forgetParked();

        $parked = HealthImportService::park((array) $file);

        if ($parked === null) {
            flash('error', 'No se ha podido guardar el archivo mientras lo revisas. Revisa los permisos de la carpeta /logs.');
            redirect('/perfil/importar');
        }

        $path   = (string) HealthImportService::parkedPath($parked['token']);
        $result = HealthImportService::read($path, $source);

        if (!$result['ok']) {
            HealthImportService::discard($parked['token']);

            flash('error', (string) $result['error']);
            redirect('/perfil/importar');
        }

        Session::set(self::SESSION_KEY, [
            'token'  => $parked['token'],
            'name'   => $parked['name'],
            'source' => $source,
        ]);

        $existingWeights  = HealthImportService::existingWeightDates($userId, $result['weights']);
        $existingWorkouts = HealthImportService::existingWorkoutKeys($userId, $result['workouts']);

        $newWorkouts = 0;
        foreach ($result['workouts'] as $workout) {
            if (!isset($existingWorkouts[$workout['date'] . '|' . $workout['title']])) {
                $newWorkouts++;
            }
        }

        $dates = array_keys($result['weights']);

        // cardio-y-salud: el export de Apple trae además cardio y sueño.
        $existingActivities = HealthImportService::existingActivityIds($userId, $result['activities']);
        $existingSleep      = HealthImportService::existingSleepDates($userId, $result['sleep']);

        $newActivities = 0;
        foreach ($result['activities'] as $activity) {
            if (!isset($existingActivities[(string) ($activity['external_id'] ?? '')])) {
                $newActivities++;
            }
        }

        $newSleep = 0;
        foreach ($result['sleep'] as $night) {
            if (!isset($existingSleep[(string) $night['sleep_date']])) {
                $newSleep++;
            }
        }

        $this->pageTitle = 'Importar datos';
        $this->render('profile/import', [
            'sources'  => HealthImportService::SOURCES,
            'maxLabel' => HealthImportService::maxLabel(),
            'parked'   => $parked,
            'preview'  => [
                'format_label'    => $result['format_label'],
                'weights_total'   => count($result['weights']),
                'weights_new'     => count($result['weights']) - count($existingWeights),
                'weights_dup'     => count($existingWeights),
                'weights_first'   => $dates[0] ?? null,
                'weights_last'    => $dates === [] ? null : $dates[count($dates) - 1],
                'workouts_total'  => count($result['workouts']),
                'workouts_new'    => $newWorkouts,
                'activities_total' => count($result['activities']),
                'activities_new'   => $newActivities,
                'sleep_total'      => count($result['sleep']),
                'sleep_new'        => $newSleep,
                'skipped'         => $result['skipped'],
                'sample'          => array_slice($result['weights'], 0, 5, true),
            ],
        ]);
    }

    /** POST /perfil/importar/confirmar — guarda de verdad */
    public function confirm(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $parked = Session::get(self::SESSION_KEY);

        if (!is_array($parked) || !isset($parked['token'])) {
            flash('error', 'No hay ningún archivo esperando. Súbelo otra vez.');
            redirect('/perfil/importar');
        }

        $path = HealthImportService::parkedPath((string) $parked['token']);

        if ($path === null) {
            $this->forgetParked();

            flash('error', 'El archivo ya no está disponible. Súbelo otra vez.');
            redirect('/perfil/importar');
        }

        $result = HealthImportService::read($path, (string) ($parked['source'] ?? 'auto'));

        if (!$result['ok']) {
            $this->forgetParked();

            flash('error', (string) $result['error']);
            redirect('/perfil/importar');
        }

        $withWorkouts = (new Validator($_POST))->bool('with_workouts');

        $saved = HealthImportService::import($userId, $result['weights'], $result['workouts'], $withWorkouts);

        // cardio-y-salud: cardio y sueño del mismo archivo.
        $v            = new Validator($_POST);
        $savedHealth  = HealthImportService::importHealth(
            $userId,
            $result['activities'],
            $result['sleep'],
            $v->bool('with_activities'),
            $v->bool('with_sleep')
        );

        $this->forgetParked();

        Logger::info('Importación de datos', [
            'user_id'  => $userId,
            'formato'  => $result['format'],
            'pesos'    => $saved['weights'],
            'entrenos' => $saved['workouts'],
        ]);

        $parts = [];

        if ($saved['weights'] > 0) {
            $parts[] = plural($saved['weights'], 'peso nuevo', 'pesos nuevos');
        }

        if ($saved['workouts'] > 0) {
            $parts[] = plural($saved['workouts'], 'entreno nuevo', 'entrenos nuevos');
        }

        if ($savedHealth['activities'] > 0) {
            $parts[] = plural($savedHealth['activities'], 'actividad de cardio', 'actividades de cardio');
        }

        if ($savedHealth['sleep'] > 0) {
            $parts[] = plural($savedHealth['sleep'], 'noche de sueño', 'noches de sueño');
        }

        if ($parts === []) {
            flash('info', 'No había nada nuevo que importar: ya lo tenías todo.');
        } else {
            // Con más de dos cosas, «a, b y c» se lee mejor que «a y b y c».
            $last = array_pop($parts);
            $text = $parts === [] ? $last : implode(', ', $parts) . ' y ' . $last;

            flash('success', 'Importado: ' . $text . '.');
        }

        redirect('/perfil/importar');
    }

    /** POST /perfil/importar/cancelar */
    public function cancel(): void
    {
        $this->requireAuth();
        $this->forgetParked();

        flash('info', 'Importación cancelada. No se ha guardado nada.');
        redirect('/perfil/importar');
    }

    /** Borra el archivo aparcado y su rastro en la sesión. */
    private function forgetParked(): void
    {
        $parked = Session::get(self::SESSION_KEY);

        if (is_array($parked) && isset($parked['token'])) {
            HealthImportService::discard((string) $parked['token']);
        }

        Session::forget(self::SESSION_KEY);
    }

    /**
     * Comprueba la subida antes de tocar nada. Devuelve el mensaje de
     * error, o null si está bien.
     *
     * @param array<string, mixed>|null $file
     */
    private function uploadError(?array $file): ?string
    {
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'Elige un archivo primero.';
        }

        $code = (int) $file['error'];

        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            return 'El archivo pesa más de lo que admite este servidor ('
                . (string) ini_get('upload_max_filesize') . '). '
                . 'Si es el export de Apple Salud, sube solo el export.xml comprimido.';
        }

        if ($code !== UPLOAD_ERR_OK) {
            return 'No se ha podido subir el archivo. Inténtalo otra vez.';
        }

        if (!is_uploaded_file((string) $file['tmp_name'])) {
            return 'La subida no es válida.';
        }

        if ((int) $file['size'] <= 0) {
            return 'El archivo está vacío.';
        }

        if ((int) $file['size'] > HealthImportService::maxBytes()) {
            return 'El archivo supera el máximo de ' . HealthImportService::maxLabel() . '.';
        }

        return null;
    }
}

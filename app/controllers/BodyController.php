<?php
/**
 * Fuerzalia - Cuerpo: medidas con cinta métrica y fotos de progreso.
 *
 * La báscula sola engaña: puedes pesar lo mismo en marzo y en junio y
 * tener otro cuerpo. Aquí van las dos cosas que sí lo cuentan: los
 * perímetros y las fotos.
 *
 * Las fotos son lo más delicado que guarda la aplicación, así que NUNCA
 * se sirven por su URL: se piden a /cuerpo/fotos/{id}/ver, que comprueba
 * la sesión y que la foto sea de quien la pide (ver ProgressPhotoService).
 */

declare(strict_types=1);

final class BodyController extends Controller
{
    use ReadsImageInput;

    protected string $activeNav = 'gym';

    /** GET /cuerpo */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $profile = UserProfile::forUser($userId);
        $sex     = (string) ($profile['sex'] ?? 'm');
        $height  = (int) ($profile['height_cm'] ?? 0);

        // Para la grasa estimada se usa el ÚLTIMO valor de cada medida,
        // aunque venga de días distintos: si hoy solo te has medido la
        // cintura, el cuello de la semana pasada sigue valiendo.
        $neck  = BodyMeasurement::latestValue($userId, 'neck_cm');
        $waist = BodyMeasurement::latestValue($userId, 'waist_cm');
        $hips  = BodyMeasurement::latestValue($userId, 'hips_cm');

        $bodyFat = BodyCompositionService::navyBodyFat($sex, $height, $neck, $waist, $hips);

        $withData = BodyMeasurement::fieldsWithData($userId);

        // Medida elegida para la gráfica: la del parámetro si tiene
        // datos, si no la cintura, si no la primera que haya.
        $selected = (string) input('medida', '');

        if (!in_array($selected, $withData, true)) {
            $selected = in_array('waist_cm', $withData, true) ? 'waist_cm' : ($withData[0] ?? '');
        }

        $this->pageTitle = 'Cuerpo';
        $this->render('body/index', [
            'entries'        => BodyMeasurement::history($userId, 60),
            'latest'         => BodyMeasurement::latest($userId),
            'latestValues'   => ['neck_cm' => $neck, 'waist_cm' => $waist, 'hips_cm' => $hips],
            'fieldsWithData' => $withData,
            'selectedField'  => $selected,
            // La gráfica se dibuja en el servidor (SVG con los colores del tema).
            'chartSeries'    => $selected === '' ? [] : BodyMeasurement::series($userId, $selected, 365),
            'bodyFat'        => $bodyFat,
            'bodyFatLabel'   => BodyCompositionService::bodyFatLabel($bodyFat, $sex),
            'bodyFatMissing' => BodyCompositionService::missingFor($sex, $height, $neck, $waist, $hips),
            'waistChange'    => BodyMeasurement::change($userId, 'waist_cm', 90),
            'sex'            => $sex,
            'photos'         => ProgressPhoto::listFor($userId),
            'latestWeight'   => BodyWeight::latest($userId),
        ]);
    }

    /** POST /cuerpo/medidas */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);
        $v->validDate('measured_on');
        $v->maxLength('notes', 255);

        $values = [];
        $any    = false;

        foreach (array_keys(BodyMeasurement::FIELDS) as $field) {
            $value = $v->float($field);

            if ($value === null) {
                $values[$field] = null;
                continue;
            }

            $v->numericBetween(
                $field,
                BodyMeasurement::MIN_CM,
                BodyMeasurement::MAX_CM,
                sprintf(
                    '%s: la medida debe estar entre %d y %d cm.',
                    BodyMeasurement::label($field),
                    (int) BodyMeasurement::MIN_CM,
                    (int) BodyMeasurement::MAX_CM
                )
            );

            $values[$field] = $value;
            $any            = true;
        }

        if (!$any) {
            $v->check('waist_cm', false, 'Anota al menos una medida.');
        }

        $date = $v->date('measured_on') ?? today();

        if ($date > today()) {
            $v->check('measured_on', false, 'No puedes registrar una medida con fecha futura.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/cuerpo');
        }

        BodyMeasurement::record($userId, $date, $values, $v->string('notes') ?: null);

        flash('success', 'Medidas guardadas.');
        redirect('/cuerpo');
    }

    /** POST /cuerpo/medidas/{id}/borrar */
    public function destroy(string $id): void
    {
        $user = $this->requireAuth();

        $row = BodyMeasurement::findForUser((int) $id, (int) $user['id']);

        if ($row !== null && BodyMeasurement::deleteForUser((int) $id, (int) $user['id']) > 0) {
            UndoService::remember('body_measurements', $row);
        }

        flash('success', 'Registro de medidas eliminado.');
        redirect('/cuerpo');
    }

    /**
     * GET /api/cuerpo/medidas?medida=waist_cm&dias=365
     *
     * Los datos de la gráfica, como en el resto de gráficas de la app:
     * nunca se incrustan en el HTML, se piden a este endpoint, que solo
     * devuelve lo del usuario con la sesión iniciada.
     */
    public function series(): void
    {
        $user  = $this->requireAuth();
        $field = (string) input('medida', 'waist_cm');

        if (!BodyMeasurement::isField($field)) {
            $this->jsonError('Esa medida no existe.', 404);
        }

        $rows = BodyMeasurement::series((int) $user['id'], $field, (int) input('dias', 365));

        $this->jsonOk([
            'label'  => BodyMeasurement::label($field),
            'labels' => array_map(static fn (array $r): string => $r['measured_on'], $rows),
            'series' => [
                'value' => array_map(static fn (array $r): float => $r['value'], $rows),
            ],
        ]);
    }

    // =================================================================
    // Fotos de progreso
    // =================================================================

    /** GET /cuerpo/fotos */
    public function photos(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $this->pageTitle = 'Fotos de progreso';
        $this->render('body/photos', [
            'photos' => ProgressPhoto::listFor($userId),
            'poses'  => ProgressPhoto::POSES,
        ]);
    }

    /** POST /cuerpo/fotos */
    public function uploadPhoto(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        if (ProgressPhoto::countFor($userId) >= ProgressPhoto::MAX_PER_USER) {
            flash('error', sprintf(
                'Has llegado al máximo de %d fotos. Borra alguna antes de subir otra.',
                ProgressPhoto::MAX_PER_USER
            ));
            redirect('/cuerpo/fotos');
        }

        $v = new Validator($_POST);
        $v->validDate('taken_on');
        $v->maxLength('notes', 255);

        $date = $v->date('taken_on') ?? today();

        if ($date > today()) {
            $v->check('taken_on', false, 'No puedes subir una foto con fecha futura.');
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/cuerpo/fotos');
        }

        // Mismo trait que la foto de una comida: el tipo se deduce del
        // contenido del archivo, no de lo que diga el navegador.
        $image = $this->imageFromUpload('photo');

        if ($image === null) {
            flash('error', $this->imageError);
            redirect('/cuerpo/fotos');
        }

        $bytes = base64_decode($image['base64'], true);

        if ($bytes === false) {
            flash('error', 'No se ha podido leer la foto. Inténtalo otra vez.');
            redirect('/cuerpo/fotos');
        }

        $stored = ProgressPhotoService::store($bytes, $userId);

        if (!$stored['ok']) {
            flash('error', (string) $stored['error']);
            redirect('/cuerpo/fotos');
        }

        ProgressPhoto::add(
            $userId,
            $date,
            UserProfile::enumOr($v->string('pose'), array_keys(ProgressPhoto::POSES), 'front'),
            (string) $stored['path'],
            $v->string('notes') ?: null
        );

        flash('success', 'Foto guardada. Solo tú puedes verla.');
        redirect('/cuerpo/fotos');
    }

    /**
     * GET /cuerpo/fotos/{id}/ver
     *
     * La única puerta a las fotos. La carpeta del disco está cerrada con
     * su .htaccess, así que sin pasar por aquí no se ve nada: aquí se
     * comprueba que hay sesión y que la foto es de quien la pide.
     */
    public function showPhoto(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $photo = ProgressPhoto::findForUser((int) $id, $userId);

        if ($photo === null) {
            http_response_code(404);
            $this->render('errors/404', [], false);

            return;
        }

        $path = ProgressPhotoService::absolutePath((string) $photo['path'], $userId);

        if ($path === null || !is_file($path)) {
            http_response_code(404);
            $this->render('errors/404', [], false);

            return;
        }

        if (!headers_sent()) {
            header('Content-Type: image/jpeg');
            header('Content-Length: ' . (string) filesize($path));
            header('X-Content-Type-Options: nosniff');
            header('Content-Disposition: inline; filename="progreso-' . (string) $photo['taken_on'] . '.jpg"');
            // Privada y sin guardar en proxies: es una foto personal.
            header('Cache-Control: private, max-age=600, no-store');
        }

        readfile($path);
        exit;
    }

    /** POST /cuerpo/fotos/{id}/borrar */
    public function deletePhoto(string $id): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $photo = ProgressPhoto::findForUser((int) $id, $userId);

        if ($photo === null) {
            flash('error', 'Esa foto no existe o no es tuya.');
            redirect('/cuerpo/fotos');
        }

        ProgressPhotoService::remove((string) $photo['path'], $userId);
        ProgressPhoto::deleteForUser((int) $photo['id'], $userId);

        flash('success', 'Foto borrada.');
        redirect('/cuerpo/fotos');
    }

    /**
     * GET /cuerpo/comparar
     *
     * Dos fotos lado a lado, elegidas por fecha, con un deslizador que
     * funde la segunda sobre la primera. Es la forma más honesta de ver
     * el cambio: la báscula puede estar quieta y la foto no.
     */
    public function compare(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $photos = ProgressPhoto::listFor($userId);

        // Por defecto: la más antigua contra la más reciente.
        $ids     = array_map(static fn (array $p): int => (int) $p['id'], $photos);
        $leftId  = (int) input('antes', 0);
        $rightId = (int) input('despues', 0);

        if (!in_array($leftId, $ids, true)) {
            $leftId = (int) (end($photos)['id'] ?? 0);
        }

        if (!in_array($rightId, $ids, true)) {
            $rightId = (int) ($photos[0]['id'] ?? 0);
        }

        $byId = [];
        foreach ($photos as $photo) {
            $byId[(int) $photo['id']] = $photo;
        }

        $left  = $byId[$leftId] ?? null;
        $right = $byId[$rightId] ?? null;

        // Qué cambió entre las dos fechas: el peso y la cintura más
        // cercanos (ese día o antes) a cada foto.
        $changes = [];
        if ($left !== null && $right !== null) {
            $from = min((string) $left['taken_on'], (string) $right['taken_on']);
            $to   = max((string) $left['taken_on'], (string) $right['taken_on']);
            $near = static function (string $sql, string $date) use ($userId): ?float {
                $value = Database::value($sql, [$userId, $date]);

                return $value === null ? null : (float) $value;
            };
            $weightSql = 'SELECT weight_kg FROM body_weights WHERE user_id = ? AND measured_on <= ? ORDER BY measured_on DESC LIMIT 1';
            $waistSql  = 'SELECT waist_cm FROM body_measurements WHERE user_id = ? AND waist_cm IS NOT NULL AND measured_on <= ? ORDER BY measured_on DESC LIMIT 1';
            $changes = [
                'from'  => $from,
                'to'    => $to,
                'weight' => [$near($weightSql, $from), $near($weightSql, $to)],
                'waist'  => [$near($waistSql, $from), $near($waistSql, $to)],
            ];
        }

        $this->pageTitle = 'Comparar fotos';
        $this->render('body/compare', [
            'photos'  => $photos,
            'left'    => $left,
            'right'   => $right,
            'changes' => $changes,
        ]);
    }
}

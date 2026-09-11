<?php
/**
 * Fuerzalia - Alimentos: buscador, caché de Open Food Facts
 * y alimentos propios del usuario.
 */

declare(strict_types=1);

final class FoodController extends Controller
{
    use ReadsImageInput;

    protected string $activeNav = 'nutrition';

    /**
     * A partir de cuántos resultados locales ya no hace falta llamar a
     * Open Food Facts por nuestra cuenta: con menos, se pregunta también
     * a la API; con esto o más, solo si el usuario pulsa el botón.
     */
    private const LOCAL_ENOUGH = 5;

    /** GET /nutricion/alimentos */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $query   = mb_substr((string) input('q', ''), 0, 80);
        $results = $query !== '' ? Food::search($userId, $query, 25) : [];

        // Con menos de 5 resultados locales probamos también con Open Food
        // Facts, sin esperar a que el usuario pulse nada. Con 5 o más ya
        // hay para elegir: no salimos a internet solos, pero se ofrece el
        // botón «Buscar más en Open Food Facts» para pedirlo a propósito.
        $apiNotice    = null;
        $forcedRemote = $query !== '' && input('remoto') === '1';
        $fewResults   = count($results) < self::LOCAL_ENOUGH;

        if ($query !== '' && ($fewResults || $forcedRemote)) {
            $created = FoodApiService::searchAndCache($query, 15);

            if ($created !== []) {
                $results   = Food::search($userId, $query, 25);
                $apiNotice = count($created) . ' productos traídos de Open Food Facts y guardados en la base local.';
            } elseif ($results === []) {
                $apiNotice = FoodApiService::lastError() !== ''
                    ? FoodApiService::lastError()
                    : 'No se ha encontrado nada, ni en local ni en Open Food Facts.';
            }
        } elseif ($query !== '') {
            // Suficientes resultados locales: ni siquiera lo intentamos,
            // así que esta búsqueda cuenta como "resuelta sin red".
            FoodApiService::recordSearchResolution(false);
        }

        // La lectura de una etiqueta se muestra una sola vez: recargar no la repite.
        $labelAnalysis = Session::get('_label_analysis');
        Session::forget('_label_analysis');

        // «Sueles tomar a esta hora»: los alimentos y recetas que más
        // repite el usuario en la comida que toca según el reloj.
        $suggestedMeal = MealEntry::mealTypeForHour((int) date('G'));

        $this->pageTitle = 'Alimentos';
        $this->render('nutrition/foods', [
            'suggestedMeal' => $suggestedMeal,
            'suggestions'   => MealEntry::frequentForMeal($userId, $suggestedMeal, 6),
            'today'         => today(),
            'query'         => $query,
            'results'       => $results,
            'apiNotice'     => $apiNotice,
            // Con 5 o más resultados locales no se ha llamado a la API sola:
            // se ofrece el botón para pedirlo expresamente.
            'offerRemoteSearch' => $query !== '' && !$fewResults && !$forcedRemote,
            'ownFoods'      => Food::ownedBy($userId, 200),
            'apiReady'      => FoodApiService::isAvailable(),
            'labelAnalysis' => is_array($labelAnalysis) ? $labelAnalysis : null,
            'aiAvailable'   => AIService::isConfigured($userId),
            'aiReason'      => AIService::unavailableReason($userId),
            'labelQuota'    => AIService::quota($userId, 'label'),
            'maxBytes'      => AIService::IMAGE_MAX_BYTES,
        ]);
    }

    /**
     * POST /nutricion/alimentos/etiqueta
     *
     * Foto de la tabla nutricional de un envase. La IA la lee y devuelve
     * los valores por 100 g; aquí se dejan como «datos antiguos» del
     * formulario de crear alimento (old()), así que al volver a la página
     * aparece relleno para revisarlo y guardarlo con el POST normal.
     *
     * Con JavaScript llega un JSON con la imagen ya reducida y en base64;
     * sin él, un formulario multipart con el archivo tal cual. La imagen
     * no se guarda en ningún sitio.
     */
    public function analyzeLabel(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $isJson = is_json_request() && $_POST === [];
        $data   = $isJson ? $this->jsonInput() : $_POST;
        $back   = '/nutricion/alimentos#etiqueta';

        $image = $isJson
            ? $this->imageFromDataUrl((string) ($data['image'] ?? ''))
            : $this->imageFromUpload('label_photo');

        if ($image === null) {
            $this->failLabel($this->imageError, $back);
        }

        $result = AIService::analyzeNutritionLabel($userId, $image['base64'], $image['mime']);

        if (!$result['ok']) {
            $this->failLabel((string) $result['error'], $back);
        }

        $label = $result['label'];

        // Mismos nombres que los campos del formulario: old('kcal_100g'), etc.
        // Lo que la etiqueta no traía se queda vacío, no a cero.
        Session::setOldInput([
            'name'           => $label['name'],
            'brand'          => (string) $label['brand'],
            'kcal_100g'      => number_value($label['kcal_100g']),
            'protein_100g'   => number_value($label['protein_100g']),
            'carbs_100g'     => number_value($label['carbs_100g']),
            'fat_100g'       => number_value($label['fat_100g']),
            'fiber_100g'     => number_value($label['fiber_100g']),
            'sugar_100g'     => number_value($label['sugar_100g']),
            'saturated_100g' => number_value($label['saturated_100g']),
            'salt_100g'      => number_value($label['salt_100g']),
            'serving_g'      => $label['serving_g'] === null ? '' : (string) $label['serving_g'],
            'serving_label'  => (string) $label['serving_label'],
        ]);

        Session::set('_label_analysis', [
            'confidence' => $label['confidence'],
            'notes'      => $label['notes'],
            'name'       => $label['name'],
        ]);

        $target = '/nutricion/alimentos#crear';

        if ($isJson) {
            $this->jsonOk(['redirect' => url($target)]);
        }

        redirect($target);
    }

    /** POST /nutricion/alimentos — crear un alimento propio */
    public function store(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $v = new Validator($_POST);
        $v->required('name', 'Ponle un nombre al alimento.')->maxLength('name', 180);
        $v->maxLength('brand', 120);
        $v->required('kcal_100g', 'Indica las calorías por 100 g.')
          ->numericBetween('kcal_100g', 0, 9000);
        $v->numericBetween('protein_100g', 0, 100);
        $v->numericBetween('carbs_100g', 0, 100);
        $v->numericBetween('fat_100g', 0, 100);
        $v->numericBetween('fiber_100g', 0, 100);
        $v->numericBetween('sugar_100g', 0, 100);
        $v->numericBetween('saturated_100g', 0, 100);
        $v->numericBetween('salt_100g', 0, 100);
        $v->numericBetween('serving_g', 0, 2000);
        $v->maxLength('serving_label', 60);

        // Aviso, no error: los macros pueden no cuadrar con las kcal
        // declaradas por redondeos del fabricante.
        if ($v->passes()) {
            $protein = (float) ($v->float('protein_100g') ?? 0);
            $carbs   = (float) ($v->float('carbs_100g') ?? 0);
            $fat     = (float) ($v->float('fat_100g') ?? 0);

            $v->check(
                'protein_100g',
                ($protein + $carbs + $fat) <= 100.5,
                'Proteína + hidratos + grasa no pueden sumar más de 100 g por cada 100 g.'
            );
        }

        if ($v->fails()) {
            $this->backWithErrors($v->errors(), '/nutricion/alimentos');
        }

        $id = Food::createCustom($userId, [
            'name'           => $v->string('name'),
            'brand'          => $v->string('brand'),
            'kcal_100g'      => $v->float('kcal_100g') ?? 0,
            'protein_100g'   => $v->float('protein_100g') ?? 0,
            'carbs_100g'     => $v->float('carbs_100g') ?? 0,
            'fat_100g'       => $v->float('fat_100g') ?? 0,
            'fiber_100g'     => $v->float('fiber_100g'),
            'sugar_100g'     => $v->float('sugar_100g'),
            'saturated_100g' => $v->float('saturated_100g'),
            'salt_100g'      => $v->float('salt_100g'),
            // Se valida como número decimal, así que aquí se redondea:
            // con $v->int() un "150,5" se perdería en silencio.
            'serving_g'      => $v->float('serving_g') === null ? null : (int) round((float) $v->float('serving_g')),
            'serving_label'  => $v->string('serving_label'),
        ]);

        Logger::info('Alimento propio creado', ['user_id' => $userId, 'food_id' => $id]);

        flash('success', 'Alimento guardado. Ya puedes usarlo en el diario y en tus recetas.');
        redirect('/nutricion/alimentos');
    }

    /** POST /nutricion/alimentos/{id}/borrar */
    public function destroy(string $id): void
    {
        $user = $this->requireAuth();

        $deleted = Food::deleteCustom((int) $id, (int) $user['id']);

        if ($deleted) {
            flash('success', 'Alimento eliminado.');
        } else {
            flash(
                'error',
                'No se puede borrar: o no es un alimento tuyo, o lo estás usando en el diario o en alguna receta.'
            );
        }

        redirect('/nutricion/alimentos');
    }

    /** Error al leer la etiqueta, en el formato que corresponda. */
    private function failLabel(string $message, string $fallbackUrl): never
    {
        if (is_json_request()) {
            $this->jsonError($message, 422);
        }

        flash('error', $message);
        redirect($fallbackUrl);
    }

    // =================================================================
    // Endpoints JSON
    // =================================================================

    /**
     * GET /api/nutricion/alimentos?q=texto&remoto=1
     *
     * Busca primero en local. Solo sale a Open Food Facts si no hay
     * resultados o si se pide explícitamente con remoto=1.
     */
    public function search(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $query = mb_substr(trim((string) input('q', '')), 0, 80);

        if (mb_strlen($query) < 2) {
            $this->jsonOk(['results' => [], 'source' => 'local', 'notice' => null]);
        }

        $results = Food::search($userId, $query, 25);
        $source  = 'local';
        $notice  = null;

        $forceRemote = input('remoto') === '1';
        $fewResults  = count($results) < self::LOCAL_ENOUGH;

        if ($fewResults || $forceRemote) {
            $created = FoodApiService::searchAndCache($query, 15);

            if ($created !== []) {
                $results = Food::search($userId, $query, 25);
                $source  = 'openfoodfacts';
                $notice  = 'Resultados traídos de Open Food Facts y guardados en la base local.';
            } elseif ($results === []) {
                $notice = FoodApiService::lastError() !== ''
                    ? FoodApiService::lastError()
                    : 'Sin resultados.';
            }
        } else {
            // 5 o más resultados locales: no se ha llamado a la red.
            FoodApiService::recordSearchResolution(false);
        }

        $this->jsonOk([
            'source'       => $source,
            // Con 5 o más locales y sin forzar, el front puede ofrecer
            // «Buscar más en Open Food Facts» repitiendo esta llamada con remoto=1.
            'offer_remote' => !$fewResults && !$forceRemote,
            'notice'  => $notice,
            'results' => array_map(static fn (array $food): array => [
                'id'            => (int) $food['id'],
                'name'          => $food['name'],
                'brand'         => $food['brand'],
                'full_name'     => Food::fullName($food),
                'kcal_100g'     => (float) $food['kcal_100g'],
                'protein_100g'  => (float) $food['protein_100g'],
                'carbs_100g'    => (float) $food['carbs_100g'],
                'fat_100g'      => (float) $food['fat_100g'],
                'serving_g'     => $food['serving_g'] === null ? null : (int) $food['serving_g'],
                'serving_label' => $food['serving_label'],
                'is_own'        => $food['user_id'] !== null,
                'source'        => $food['source'],
            ], $results),
        ]);
    }

    /**
     * GET /api/nutricion/codigo?barcode=8410000000000
     * Busca un producto por código de barras y lo cachea.
     */
    public function barcode(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $barcode = trim((string) input('barcode', ''));

        if (!Food::looksLikeBarcode($barcode)) {
            $this->jsonError('El código de barras debe tener entre 8 y 14 dígitos.', 422);
        }

        // Primero la caché local.
        $food = Food::findByBarcode($barcode);

        if ($food !== null && !Food::isStale($food)) {
            $this->jsonOk(['food' => $food, 'source' => 'local']);
        }

        $id = FoodApiService::fetchByBarcodeAndCache($barcode);

        if ($id === null) {
            // Si la API falla pero teníamos una copia antigua, la devolvemos igual.
            if ($food !== null) {
                $this->jsonOk(['food' => $food, 'source' => 'local-cache']);
            }

            $this->jsonError(
                FoodApiService::lastError() !== '' ? FoodApiService::lastError() : 'Producto no encontrado.',
                404
            );
        }

        $this->jsonOk([
            'food'   => Food::findAvailable($id, $userId),
            'source' => 'openfoodfacts',
        ]);
    }
}

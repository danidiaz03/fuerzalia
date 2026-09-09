<?php
/**
 * Fuerzalia - Alimentos: buscador, caché de Open Food Facts
 * y alimentos propios del usuario.
 */

declare(strict_types=1);

final class FoodController extends Controller
{
    protected string $activeNav = 'nutrition';

    /** GET /nutricion/alimentos */
    public function index(): void
    {
        $user   = $this->requireAuth();
        $userId = (int) $user['id'];

        $query   = mb_substr((string) input('q', ''), 0, 80);
        $results = $query !== '' ? Food::search($userId, $query, 25) : [];

        // Sin resultados locales probamos con Open Food Facts.
        $apiNotice = null;

        if ($query !== '' && $results === []) {
            $created = FoodApiService::searchAndCache($query, 15);

            if ($created !== []) {
                $results   = Food::search($userId, $query, 25);
                $apiNotice = count($created) . ' productos traídos de Open Food Facts y guardados en la base local.';
            } else {
                $apiNotice = FoodApiService::lastError() !== ''
                    ? FoodApiService::lastError()
                    : 'No se ha encontrado nada, ni en local ni en Open Food Facts.';
            }
        }

        $this->pageTitle = 'Alimentos';
        $this->render('nutrition/foods', [
            'query'     => $query,
            'results'   => $results,
            'apiNotice' => $apiNotice,
            'ownFoods'  => Food::ownedBy($userId, 200),
            'apiReady'  => FoodApiService::isAvailable(),
        ]);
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

        if ($results === [] || $forceRemote) {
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
        }

        $this->jsonOk([
            'source'  => $source,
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

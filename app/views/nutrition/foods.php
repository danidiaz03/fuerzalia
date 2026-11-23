<?php
/**
 * Buscador de alimentos y alimentos propios.
 *
 * Con «Crear desde la etiqueta» se sube la foto de la tabla nutricional de
 * un envase y la IA rellena el formulario de crear alimento (vía old()),
 * que se abre solo para revisarlo y guardarlo con el POST de siempre.
 *
 * @var string      $query
 * @var array<int, array<string, mixed>> $results
 * @var string|null $apiNotice
 * @var array<int, array<string, mixed>> $ownFoods
 * @var bool        $apiReady
 * @var array{confidence:string, notes:string, name:string}|null $labelAnalysis
 * @var bool        $aiAvailable
 * @var string|null $aiReason
 * @var array{used:int, limit:int, left:int} $labelQuota
 * @var int         $maxBytes
 * @var string      $suggestedMeal comida que toca a esta hora
 * @var array<int, array<string, mixed>> $suggestions lo que sueles tomar en esa comida
 * @var string      $today
 */

$confidenceLabels = [
    'high'   => ['label' => 'Lectura fiable',      'class' => 'tag--success'],
    'medium' => ['label' => 'Lectura aproximada',  'class' => 'tag--warning'],
    'low'    => ['label' => 'Lectura poco fiable', 'class' => 'tag--danger'],
];
// Campos del formulario de crear alimento, en el orden en que aparecen.
// Se usan para dos cosas: abrir el bloque si algo falló al guardar (aunque
// sea un campo opcional) y saber si la etiqueta trajo datos opcionales.
$createFields   = ['name', 'brand', 'kcal_100g', 'protein_100g', 'carbs_100g', 'fat_100g'];
$optionalFields = ['fiber_100g', 'sugar_100g', 'saturated_100g', 'salt_100g', 'serving_g', 'serving_label'];

$hasError = false;
foreach (array_merge($createFields, $optionalFields) as $formField) {
    if (has_error($formField)) {
        $hasError = true;
    }
}

// Si la etiqueta (o un intento fallido) trajo algún dato opcional, ese
// bloque se abre también para que se vea lo que hay dentro.
$hasOptional = false;
foreach ($optionalFields as $optionalField) {
    if ((string) old($optionalField) !== '') {
        $hasOptional = true;
    }
}

$openCreate = $labelAnalysis !== null || $hasError;
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Diario') ?>
        <h1 class="page-title">Alimentos</h1>
        <p class="page-lead">Busca en la base local y en Open Food Facts (también por código de barras), o crea los tuyos con sus valores por 100 g.</p>
    </div>
</div>

<?php if (!$apiReady) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            Este servidor no tiene cURL habilitado, así que no se puede consultar Open Food Facts.
            Puedes seguir usando la base local y crear tus propios alimentos.
        </span>
    </div>
<?php endif; ?>

<!-- Sueles tomar a esta hora -->
<?php if ($suggestions !== []) : ?>
    <section class="card suggest-card">
        <h2 class="card__title">Sueles tomar a esta hora</h2>
        <p class="card__note">
            Lo que más repites en <?= e(mb_strtolower(MealEntry::mealLabel($suggestedMeal))) ?>,
            con tu cantidad habitual. Un toque y va al diario de hoy.
        </p>

        <div class="chip-row">
            <?php foreach ($suggestions as $suggestion) : ?>
                <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e($today) ?>">
                    <input type="hidden" name="meal_type" value="<?= e($suggestedMeal) ?>">
                    <?php if ($suggestion['kind'] === 'recipe') : ?>
                        <input type="hidden" name="recipe_id" value="<?= e((string) $suggestion['id']) ?>">
                        <input type="hidden" name="servings" value="<?= e(number_value((float) $suggestion['quantity'], 2)) ?>">
                    <?php else : ?>
                        <input type="hidden" name="food_id" value="<?= e((string) $suggestion['id']) ?>">
                        <input type="hidden" name="quantity_g" value="<?= e(number_value((float) $suggestion['quantity'], 0)) ?>">
                    <?php endif; ?>
                    <button type="submit" class="chip chip--suggest">
                        <?= icon('plus') ?> <?= e($suggestion['name']) ?>
                        <small>
                            <?php if ($suggestion['kind'] === 'recipe') : ?>
                                <?= e(plural((float) $suggestion['quantity'], 'ración', 'raciones', ((float) $suggestion['quantity']) == floor((float) $suggestion['quantity']) ? 0 : 2)) ?>
                            <?php else : ?>
                                <?= e(format_number((float) $suggestion['quantity'], 0)) ?> g
                            <?php endif; ?>
                            · ~<?= e(format_number((float) $suggestion['kcal'], 0)) ?> kcal
                        </small>
                    </button>
                </form>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Búsqueda -->
<section class="card">
    <h2 class="card__title">Buscar</h2>

    <form method="get" action="<?= e(url('/nutricion/alimentos')) ?>" class="filter-form">
        <div class="field field--wide">
            <label for="q">Nombre o código de barras</label>
            <input type="search" id="q" name="q" value="<?= e($query) ?>"
                   placeholder="Yogur griego, avena, 8410000000000…">
            <p class="field__hint">
                Se busca primero en la base local. Con menos de 5 resultados se consulta
                también Open Food Facts, y cada producto queda guardado para la próxima vez.
            </p>
        </div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--primary">Buscar</button>
            <!-- Solo aparece con JavaScript y cámara: lo destapa barcode-scanner.js -->
            <button type="button" class="btn btn--secondary" hidden
                    data-barcode-scan data-scan-target="q" data-scan-action="submit"
                    title="Escanear un código de barras con la cámara">
                <?= icon('barcode') ?> Escanear
            </button>
            <?php if ($query !== '') : ?>
                <a class="btn btn--ghost" href="<?= e(url('/nutricion/alimentos')) ?>">Limpiar</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="scanner" data-scanner-panel hidden></div>

    <?php if ($apiNotice !== null) : ?>
        <p class="card__note"><?= e($apiNotice) ?></p>
    <?php endif; ?>

    <?php if (!empty($offerRemoteSearch)) : ?>
        <p class="card__note">
            ¿No encuentras el que buscas entre estos <?= e((string) count($results)) ?>?
        </p>
        <a class="btn btn--secondary btn--sm"
           href="<?= e(url('/nutricion/alimentos') . '?' . http_build_query(['q' => $query, 'remoto' => '1'])) ?>">
            <?= icon('search') ?> Buscar más en Open Food Facts
        </a>
    <?php endif; ?>

    <?php if ($query !== '') : ?>
        <?php if ($results === []) : ?>
            <p class="empty-state">
                Sin resultados para «<?= e($query) ?>». Puedes crearlo tú mismo aquí abajo.
            </p>
        <?php else : ?>
            <table class="sets-table">
                <thead>
                    <tr>
                        <th scope="col">Alimento</th>
                        <th scope="col">kcal</th>
                        <th scope="col"><abbr title="Proteína">Prot.</abbr></th>
                        <th scope="col"><abbr title="Hidratos de carbono">Hidr.</abbr></th>
                        <th scope="col">Grasa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $food) : ?>
                        <tr>
                            <td>
                                <?= e($food['name']) ?>
                                <?php if (!empty($food['brand'])) : ?>
                                    <span class="list__meta"><?= e($food['brand']) ?></span>
                                <?php endif; ?>
                                <?php if ($food['user_id'] !== null) : ?>
                                    <span class="tag">propio</span>
                                <?php elseif ($food['source'] === 'off') : ?>
                                    <span class="tag tag--muted">OFF</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e(format_number((float) $food['kcal_100g'], 0)) ?></strong></td>
                            <td><?= e(format_number((float) $food['protein_100g'], 1)) ?></td>
                            <td><?= e(format_number((float) $food['carbs_100g'], 1)) ?></td>
                            <td><?= e(format_number((float) $food['fat_100g'], 1)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="card__note">
                Valores por 100 g. Para añadirlos a tu día, ve al
                <a href="<?= e(url('/nutricion')) ?>">diario</a> y búscalos allí.
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<!-- Crear desde la foto de la etiqueta -->
<section class="card" id="etiqueta">
    <h2 class="card__title">Crear desde la etiqueta</h2>
    <p class="field__hint">
        Haz una foto a la tabla de información nutricional del envase y la IA rellena el
        formulario de abajo con los valores por 100 g. Tú los revisas y guardas.
    </p>

    <?php if (!$aiAvailable) : ?>
        <div class="alert alert--warning mt-md" role="alert">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span>La lectura de etiquetas no está disponible. <?= e((string) $aiReason) ?> <a href="<?= e(url('/perfil')) ?>#ia">Ir al perfil</a></span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/nutricion/alimentos/etiqueta')) ?>" enctype="multipart/form-data"
          class="photo-form mt-md" data-photo-form data-submit-text="Leyendo la etiqueta…" novalidate>
        <?= csrf_field() ?>

        <label class="dropzone dropzone--label" for="label_photo" data-dropzone>
            <input type="file" id="label_photo" name="label_photo" accept="image/*" capture="environment"
                   class="dropzone__input" data-photo-input <?= $aiAvailable ? '' : 'disabled' ?>>
            <img class="dropzone__preview" alt="Vista previa de la etiqueta" hidden data-photo-preview>
            <span class="dropzone__idle" data-dropzone-idle>
                <span class="dropzone__icon" aria-hidden="true"><?= icon('label') ?></span>
                <span class="dropzone__title">Foto de la tabla nutricional</span>
                <span class="dropzone__hint">JPG, PNG o WebP · hasta <?= e((string) round($maxBytes / 1048576)) ?> MB</span>
            </span>
            <span class="dropzone__change" hidden data-dropzone-change>Cambiar la foto</span>
        </label>

        <p class="field__error" data-photo-error hidden></p>

        <div class="form-footer">
            <p class="quota">
                <?= e((string) $labelQuota['left']) ?> de <?= e((string) $labelQuota['limit']) ?> etiquetas disponibles hoy.
                <span class="quota__note">La foto se envía a la API para leerla y no se guarda en ningún sitio.</span>
            </p>
            <button type="submit" class="btn btn--primary" <?= $aiAvailable ? '' : 'disabled' ?> data-photo-submit>
                <?= icon('sparkles') ?> Leer la etiqueta
            </button>
        </div>
    </form>
</section>

<!-- Crear alimento propio -->
<section class="card" id="crear">
    <details <?= $openCreate ? 'open' : '' ?>>
        <summary class="details-summary">Crear un alimento propio</summary>

        <?php if ($labelAnalysis !== null) : ?>
            <?php $confidence = $confidenceLabels[$labelAnalysis['confidence']] ?? $confidenceLabels['medium']; ?>
            <div class="alert alert--info mt-md label-notice" role="status">
                <span class="alert__icon" aria-hidden="true"><?= icon('sparkles') ?></span>
                <span>
                    <span class="tag <?= e($confidence['class']) ?>"><?= e($confidence['label']) ?></span>
                    He rellenado el formulario con lo que he leído en la etiqueta. Compruébalo con el envase antes de guardar.
                    <?php if ($labelAnalysis['notes'] !== '') : ?>
                        <span class="label-notice__notes"><?= e($labelAnalysis['notes']) ?></span>
                    <?php endif; ?>
                </span>
            </div>
        <?php endif; ?>

        <p class="field__hint mt-md">
            Todos los valores son <strong>por 100 g de producto</strong>, como en las etiquetas.
        </p>

        <form method="post" action="<?= e(url('/nutricion/alimentos')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="field-row">
                <div class="field">
                    <label for="name">Nombre</label>
                    <input type="text" id="name" name="name" maxlength="180" required
                           value="<?= e(old('name')) ?>"
                           class="<?= has_error('name') ? 'has-error' : '' ?>">
                    <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="brand">Marca (opcional)</label>
                    <input type="text" id="brand" name="brand" maxlength="120" value="<?= e(old('brand')) ?>">
                </div>
            </div>

            <div class="field-row field-row--4">
                <div class="field">
                    <label for="kcal_100g">Calorías</label>
                    <input type="number" id="kcal_100g" name="kcal_100g" min="0" max="9000" step="1" required
                           value="<?= e(old('kcal_100g')) ?>"
                           class="<?= has_error('kcal_100g') ? 'has-error' : '' ?>">
                    <?php if (has_error('kcal_100g')) : ?><p class="field__error"><?= e(error_for('kcal_100g')) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="protein_100g">Proteína (g)</label>
                    <input type="number" id="protein_100g" name="protein_100g" min="0" max="100" step="0.1"
                           value="<?= e(old('protein_100g')) ?>"
                           class="<?= has_error('protein_100g') ? 'has-error' : '' ?>">
                    <?php if (has_error('protein_100g')) : ?><p class="field__error"><?= e(error_for('protein_100g')) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="carbs_100g">Hidratos (g)</label>
                    <input type="number" id="carbs_100g" name="carbs_100g" min="0" max="100" step="0.1"
                           value="<?= e(old('carbs_100g')) ?>">
                </div>
                <div class="field">
                    <label for="fat_100g">Grasa (g)</label>
                    <input type="number" id="fat_100g" name="fat_100g" min="0" max="100" step="0.1"
                           value="<?= e(old('fat_100g')) ?>">
                </div>
            </div>

            <details <?= $hasOptional || $hasError ? 'open' : '' ?>>
                <summary class="details-summary details-summary--sm">Más detalles</summary>

                <div class="field-row field-row--4 mt-md">
                    <div class="field">
                        <label for="fiber_100g">Fibra (g)</label>
                        <input type="number" id="fiber_100g" name="fiber_100g" min="0" max="100" step="0.1"
                               value="<?= e(old('fiber_100g')) ?>">
                    </div>
                    <div class="field">
                        <label for="sugar_100g">Azúcares (g)</label>
                        <input type="number" id="sugar_100g" name="sugar_100g" min="0" max="100" step="0.1"
                               value="<?= e(old('sugar_100g')) ?>">
                    </div>
                    <div class="field">
                        <label for="saturated_100g">Grasa saturada (g)</label>
                        <input type="number" id="saturated_100g" name="saturated_100g" min="0" max="100" step="0.1"
                               value="<?= e(old('saturated_100g')) ?>"
                               class="<?= has_error('saturated_100g') ? 'has-error' : '' ?>">
                        <?php if (has_error('saturated_100g')) : ?><p class="field__error"><?= e(error_for('saturated_100g')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="salt_100g">Sal (g)</label>
                        <input type="number" id="salt_100g" name="salt_100g" min="0" max="100" step="0.01"
                               value="<?= e(old('salt_100g')) ?>">
                    </div>
                </div>

                <div class="field-row mt-md">
                    <div class="field">
                        <label for="serving_g">Ración (g)</label>
                        <input type="number" id="serving_g" name="serving_g" min="0" max="2000" step="1"
                               value="<?= e(old('serving_g')) ?>">
                    </div>
                    <div class="field">
                        <label for="serving_label">Cómo se llama la ración</label>
                        <input type="text" id="serving_label" name="serving_label" maxlength="60"
                               placeholder="1 vaso, 1 rebanada…" value="<?= e(old('serving_label')) ?>">
                    </div>
                </div>

                <!-- comer-mejor: porción real, para registrar sin pesar -->
                <div class="field-row mt-md">
                    <div class="field">
                        <label for="portion_label">Porción (opcional)</label>
                        <input type="text" id="portion_label" name="portion_label" maxlength="60"
                               placeholder="1 huevo M, 1 rebanada…" value="<?= e(old('portion_label')) ?>">
                    </div>
                    <div class="field">
                        <label for="portion_grams">Gramos de esa porción</label>
                        <input type="number" id="portion_grams" name="portion_grams" min="0.1" max="2000" step="0.1"
                               inputmode="decimal" value="<?= e(old('portion_grams')) ?>">
                    </div>
                </div>
                <p class="field__hint">
                    Con esto podrás apuntar «2 rebanadas» en el diario y se traducirá solo a gramos.
                    Puedes añadir más porciones después.
                </p>
            </details>

            <button type="submit" class="btn btn--primary">Guardar alimento</button>
        </form>
    </details>
</section>

<!-- Mis alimentos -->
<section class="card">
    <h2 class="card__title">Mis alimentos (<?= e((string) count($ownFoods)) ?>)</h2>

    <?php if ($ownFoods === []) : ?>
        <p class="empty-state">Todavía no has creado ninguno.</p>
    <?php else : ?>
        <table class="sets-table">
            <thead>
                <tr>
                    <th scope="col">Alimento</th>
                    <th scope="col">kcal</th>
                    <th scope="col"><abbr title="Proteína">Prot.</abbr></th>
                    <th scope="col"><abbr title="Hidratos de carbono">Hidr.</abbr></th>
                    <th scope="col">Grasa</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ownFoods as $food) : ?>
                    <tr>
                        <td>
                            <?= e($food['name']) ?>
                            <?php if (!empty($food['brand'])) : ?>
                                <span class="list__meta"><?= e($food['brand']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= e(format_number((float) $food['kcal_100g'], 0)) ?></strong></td>
                        <td><?= e(format_number((float) $food['protein_100g'], 1)) ?></td>
                        <td><?= e(format_number((float) $food['carbs_100g'], 1)) ?></td>
                        <td><?= e(format_number((float) $food['fat_100g'], 1)) ?></td>
                        <td class="sets-table__actions">
                            <form method="post" action="<?= e(url('/nutricion/alimentos/' . $food['id'] . '/borrar')) ?>"
                                  class="inline-form"
                                  data-confirm="¿Borrar «<?= e($food['name']) ?>»?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar">×</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<!-- ============================================================ -->
<!-- comer-mejor: porciones reales de tus alimentos               -->
<!-- ============================================================ -->
<section class="card" id="mis-alimentos">
    <h2 class="card__title"><?= icon('utensils') ?> Porciones de tus alimentos</h2>
    <p class="card__note">
        Una porción es «cuánto pesa una de esas»: 1 huevo M son 60 g, una rebanada de pan 30 g.
        Definidas aquí, en el diario puedes apuntar «2 rebanadas» sin sacar la báscula.
    </p>

    <?php if ($ownFoods === []) : ?>
        <p class="empty-state">Crea antes un alimento propio y aquí podrás darle porciones.</p>
    <?php else : ?>
        <?php foreach ($ownFoods as $food) : ?>
            <?php $foodPortions = ($portions ?? [])[(int) $food['id']] ?? []; ?>
            <details class="portion-food">
                <summary class="details-summary details-summary--sm">
                    <?= e($food['name']) ?>
                    <small><?= e(plural(count($foodPortions), 'porción', 'porciones')) ?></small>
                </summary>

                <?php if ($foodPortions !== []) : ?>
                    <ul class="list">
                        <?php foreach ($foodPortions as $portion) : ?>
                            <li class="list__item">
                                <div>
                                    <span class="list__title"><?= e($portion['label']) ?></span>
                                    <p class="list__meta">
                                        <?= e(format_number((float) $portion['grams'], 0)) ?> g
                                        <?php if ((int) $portion['is_default'] === 1) : ?>
                                            <span class="tag tag--muted">por defecto</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <form method="post" action="<?= e(url('/nutricion/porciones/' . $portion['id'] . '/borrar')) ?>"
                                      class="inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn-link btn-link--danger"
                                            aria-label="Borrar la porción <?= e($portion['label']) ?>"
                                            title="Borrar porción"><?= icon('trash') ?></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form method="post" action="<?= e(url('/nutricion/alimentos/' . $food['id'] . '/porciones')) ?>"
                      class="target-form">
                    <?= csrf_field() ?>

                    <div class="field field--wide">
                        <label for="portion-label-<?= e((string) $food['id']) ?>">Cómo se llama</label>
                        <input type="text" id="portion-label-<?= e((string) $food['id']) ?>" name="label"
                               maxlength="60" required placeholder="1 rebanada">
                    </div>
                    <div class="field">
                        <label for="portion-grams-<?= e((string) $food['id']) ?>">Gramos</label>
                        <input type="number" id="portion-grams-<?= e((string) $food['id']) ?>" name="grams"
                               min="0.1" max="2000" step="0.1" inputmode="decimal" required placeholder="30">
                    </div>
                    <div class="field field--actions">
                        <label class="switch">
                            <input type="checkbox" name="is_default" value="1">
                            <span>Usar esta por defecto</span>
                        </label>
                        <button type="submit" class="btn btn--secondary btn--sm"><?= icon('plus') ?> Añadir porción</button>
                    </div>
                </form>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<script src="<?= e(asset('js/photo.js')) ?>" defer></script>
<script src="<?= e(asset('js/barcode-scanner.js')) ?>" defer></script>

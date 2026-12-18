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
 * @var array<int, array<string, mixed>> $favoriteFoods alimentos con estrella
 * @var array<int, true> $favoriteIds ids de los favoritos
 */
$favoriteFoods = $favoriteFoods ?? [];
$favoriteIds   = $favoriteIds ?? [];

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
        <?= back_link('/nutricion', 'Comida') ?>
        <h1 class="page-title">Alimentos</h1>
    </div>
</div>

<div class="nfo">
<?php if (!$apiReady) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            Este servidor no puede consultar Open Food Facts. Puedes seguir usando la base local y crear tus propios alimentos.
        </span>
    </div>
<?php endif; ?>

<div class="nfo-create-row">
    <!-- Crear desde la foto de la etiqueta -->
    <details class="sheet nd-sheet nfo-make" id="etiqueta">
        <summary class="sheet__trigger nd-add__ai-btn"><?= icon('camera') ?> Leer una etiqueta</summary>
        <div class="sheet__panel" role="dialog" aria-label="Leer una etiqueta">
            <div class="sheet__head nd-sheet__head">
                <span class="nd-sheet__titles">
                    <span class="nd-sheet__kicker">Nuevo alimento</span>
                    <h2 class="sheet__title">Leer una etiqueta</h2>
                </span>
                <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
            </div>
            <p class="field__hint">
                Haz una foto a la tabla nutricional del envase y la IA rellena los datos por 100 g. Tú los revisas y guardas.
            </p>
            <?php if (!$aiAvailable) : ?>
                <div class="alert alert--warning" role="alert">
                    <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
                    <span>La lectura de etiquetas no está disponible. <?= e((string) $aiReason) ?> <a href="<?= e(url('/perfil')) ?>#ia">Ir al perfil</a></span>
                </div>
            <?php endif; ?>
    <form method="post" action="<?= e(url('/nutricion/alimentos/etiqueta')) ?>" enctype="multipart/form-data"
          class="photo-form nd-form" data-photo-form data-submit-text="Leyendo la etiqueta…" novalidate>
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
            <span class="dropzone__change" hidden data-dropzone-change><?= icon('camera') ?> Cambiar la foto</span>
        </label>

        <p class="field__error" data-photo-error hidden></p>

        <button type="submit" class="btn btn--primary btn--block" <?= $aiAvailable ? '' : 'disabled' ?> data-photo-submit>
            <?= icon('sparkles') ?> Leer la etiqueta
        </button>
        <p class="field__hint">
            Te quedan <?= e((string) $labelQuota['left']) ?> de <?= e((string) $labelQuota['limit']) ?> etiquetas hoy.
            La foto solo se usa para leerla; no se guarda.
        </p>
    </form>
        </div>
    </details>

    <!-- Crear alimento propio -->
    <details class="sheet nd-sheet nfo-make" id="crear" <?= $openCreate ? 'open' : '' ?>>
        <summary class="sheet__trigger nd-add__ai-btn"><?= icon('edit') ?> Escribir los datos</summary>
        <div class="sheet__panel" role="dialog" aria-label="Nuevo alimento">
            <div class="sheet__head nd-sheet__head">
                <span class="nd-sheet__titles">
                    <span class="nd-sheet__kicker">Nuevo alimento</span>
                    <h2 class="sheet__title">Por cada 100 g</h2>
                </span>
                <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
            </div>
        <?php if ($labelAnalysis !== null) : ?>
            <?php $confidence = $confidenceLabels[$labelAnalysis['confidence']] ?? $confidenceLabels['medium']; ?>
            <div class="alert alert--info label-notice" role="status">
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

        <p class="field__hint">
            Todos los valores son <strong>por 100 g de producto</strong>, como en las etiquetas.
        </p>

        <form method="post" action="<?= e(url('/nutricion/alimentos')) ?>" class="nd-form nfo-create" novalidate>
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

            <details class="nd-fold" <?= $hasOptional || $hasError ? 'open' : '' ?>>
                <summary>Fibra, azúcares, sal, raciones y porciones</summary>

                <div class="field-row field-row--4">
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

                <div class="field-row">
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
                <div class="field-row">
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

            <button type="submit" class="btn btn--primary btn--block">Guardar alimento</button>
        </form>
            <?php if ($labelAnalysis !== null) : ?>
                <a class="btn btn--secondary btn--block" href="<?= e(url('/nutricion/alimentos')) ?>#etiqueta"><?= icon('camera') ?> Hacer otra foto de la etiqueta</a>
            <?php endif; ?>
        </div>
    </details>
</div>

<!-- Búsqueda -->
<form method="get" action="<?= e(url('/nutricion/alimentos')) ?>" class="nfo-search" role="search">
    <div class="nd-search">
        <label class="nd-search__box" for="q">
            <?= icon('search') ?>
            <span class="sr-only">Buscar un alimento o un código de barras</span>
            <input type="search" id="q" name="q" value="<?= e($query) ?>" enterkeyhint="search"
                   placeholder="Buscar un alimento o una marca">
        </label>
        <?php // Solo aparece con JavaScript y cámara: lo destapa barcode-scanner.js ?>
        <button type="button" class="nd-search__scan" hidden
                data-barcode-scan data-scan-target="q" data-scan-action="submit"
                aria-label="Escanear el código de barras" title="Escanear el código de barras">
            <?= icon('barcode') ?>
        </button>
    </div>
    <div class="scanner" data-scanner-panel hidden></div>
    <button type="submit" class="sr-only">Buscar</button>
</form>

<?php if ($query !== '') : ?>
    <section class="nfo-block" aria-labelledby="nfo-results">
        <div class="nfo-block__head">
            <h2 class="nd-h2" id="nfo-results">Resultados para «<?= e($query) ?>»</h2>
            <a class="nd-add__link" href="<?= e(url('/nutricion/alimentos')) ?>">Limpiar</a>
        </div>
        <?php if ($results === []) : ?>
            <p class="nfo-empty">No hay nada con ese nombre. Puedes crearlo con «Escribir los datos».</p>
        <?php else : ?>
            <ul class="nd-list nd-list--card">
                <?php foreach ($results as $food) : ?>
                    <li class="nd-list__row">
                        <span class="nd-list__main">
                            <span class="nd-list__t">
                                <?= e($food['name']) ?><?php if (!empty($food['brand'])) : ?> <span class="nfo-brand">· <?= e($food['brand']) ?></span><?php endif; ?>
                                <?php if ($food['user_id'] !== null) : ?><span class="tag">tuyo</span><?php endif; ?>
                            </span>
                            <span class="nd-list__s">
                                100 g · <?= e(format_number((float) $food['kcal_100g'], 0)) ?> kcal ·
                                proteína <?= e(format_number((float) $food['protein_100g'], 0)) ?> g
                            </span>
                        </span>
                        <?php
                        $favId = (int) $food['id'];
                        $favOn = isset($favoriteIds[$favId]);
                        $favName = Food::fullName($food);
                        $favBg = 'bg';
                        require __DIR__ . '/_fav-star.php';
                        ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="field__hint">Para apuntarlos, búscalos en «Añadir» de cada comida del diario.</p>
        <?php endif; ?>
        <?php if ($apiNotice !== null) : ?>
            <p class="field__hint"><?= e($apiNotice) ?></p>
        <?php endif; ?>
        <?php if (!empty($offerRemoteSearch)) : ?>
            <a class="btn btn--secondary btn--sm nfo-more"
               href="<?= e(url('/nutricion/alimentos') . '?' . http_build_query(['q' => $query, 'remoto' => '1'])) ?>">
                <?= icon('search') ?> Buscar más en Open Food Facts
            </a>
        <?php endif; ?>
    </section>
<?php endif; ?>

<!-- Sueles tomar a esta hora -->
<?php if ($suggestions !== [] && $query === '') : ?>
    <section class="nfo-block" aria-labelledby="nfo-usual">
        <h2 class="nd-h2" id="nfo-usual">Sueles tomar ahora</h2>
        <ul class="nd-list nd-list--card">
            <?php foreach ($suggestions as $suggestion) : ?>
                <li class="nd-list__row">
                    <span class="nd-list__main">
                        <span class="nd-list__t"><?= e($suggestion['name']) ?></span>
                        <span class="nd-list__s">
                            <?php if ($suggestion['kind'] === 'recipe') : ?>
                                <?= e(plural((float) $suggestion['quantity'], 'ración', 'raciones', ((float) $suggestion['quantity']) == floor((float) $suggestion['quantity']) ? 0 : 2)) ?>
                            <?php else : ?>
                                <?= e(format_number((float) $suggestion['quantity'], 0)) ?> g
                            <?php endif; ?>
                            · <?= e(format_number((float) $suggestion['kcal'], 0)) ?> kcal
                        </span>
                    </span>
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
                        <button type="submit" class="nd-sq nd-sq--bg nd-sq--ink"
                                aria-label="Añadir <?= e($suggestion['name']) ?> a <?= e(mb_strtolower(MealEntry::mealLabel($suggestedMeal))) ?> de hoy"><?= icon('plus') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<!-- Favoritos -->
<?php if ($query === '') : ?>
    <section class="nfo-block" id="favoritos" aria-labelledby="nfo-favs">
        <h2 class="nd-h2" id="nfo-favs">Favoritos</h2>
        <?php if ($favoriteFoods === []) : ?>
            <p class="nfo-empty">Marca un alimento con la estrella al buscarlo y saldrá aquí y el primero cuando añadas comida.</p>
        <?php else : ?>
            <ul class="nd-list nd-list--card">
                <?php foreach ($favoriteFoods as $food) : ?>
                    <?php $foodServing = (float) ($food['serving_g'] ?? 0); ?>
                    <li class="nd-list__row">
                        <span class="nd-list__main">
                            <span class="nd-list__t">
                                <?= e($food['name']) ?><?php if (!empty($food['brand'])) : ?> <span class="nfo-brand">· <?= e($food['brand']) ?></span><?php endif; ?>
                                <?php if ($food['user_id'] !== null) : ?><span class="tag">tuyo</span><?php endif; ?>
                            </span>
                            <span class="nd-list__s">
                                <?php if ($foodServing > 0) : ?>
                                    <?= e(format_number($foodServing, 0)) ?> g · <?= e(format_number((float) $food['kcal_100g'] * $foodServing / 100, 0)) ?> kcal
                                <?php else : ?>
                                    100 g · <?= e(format_number((float) $food['kcal_100g'], 0)) ?> kcal
                                <?php endif; ?>
                            </span>
                        </span>
                        <?php
                        $favId = (int) $food['id'];
                        $favOn = true;
                        $favName = Food::fullName($food);
                        $favBg = 'bg';
                        require __DIR__ . '/_fav-star.php';
                        ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>

<!-- Mis alimentos -->
<section class="nfo-block" id="mis-alimentos" aria-labelledby="nfo-own">
    <div class="nd-seg nfo-tabs" role="navigation" aria-label="Listas">
        <span class="is-active" aria-current="page" id="nfo-own">Creados por ti</span>
        <a href="<?= e(url('/nutricion/recetas')) ?>">Recetas</a>
        <a href="<?= e(url('/nutricion/plantillas')) ?>">Plantillas</a>
    </div>

    <?php if ($ownFoods === []) : ?>
        <p class="nfo-empty">Todavía no has creado ninguno. Lee una etiqueta o escribe los datos de un alimento que no encuentres.</p>
    <?php else : ?>
        <ul class="nd-list nd-list--card">
            <?php foreach ($ownFoods as $food) : ?>
                <?php
                $foodPortions = ($portions ?? [])[(int) $food['id']] ?? [];
                $foodServing  = (float) ($food['serving_g'] ?? 0);
                ?>
                <li class="nd-list__row">
                    <details class="sheet nd-sheet nfo-food">
                        <summary class="sheet__trigger nd-list__main">
                            <span class="nd-list__t"><?= e($food['name']) ?><?php if (!empty($food['brand'])) : ?> <span class="nfo-brand">· <?= e($food['brand']) ?></span><?php endif; ?></span>
                            <span class="nd-list__s">
                                <?php if ($foodServing > 0) : ?>
                                    <?= e(!empty($food['serving_label']) ? $food['serving_label'] . ' · ' : '') ?><?= e(format_number($foodServing, 0)) ?> g · <?= e(format_number((float) $food['kcal_100g'] * $foodServing / 100, 0)) ?> kcal
                                <?php else : ?>
                                    100 g · <?= e(format_number((float) $food['kcal_100g'], 0)) ?> kcal
                                <?php endif; ?>
                                <?php if ($foodPortions !== []) : ?> · <?= e(plural(count($foodPortions), 'porción', 'porciones')) ?><?php endif; ?>
                            </span>
                        </summary>
                        <div class="sheet__panel" role="dialog" aria-label="<?= e($food['name']) ?>">
                            <div class="sheet__head nd-sheet__head">
                                <span class="nd-sheet__titles">
                                    <span class="nd-sheet__kicker">Tu alimento</span>
                                    <h2 class="sheet__title"><?= e($food['name']) ?></h2>
                                </span>
                                <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                            </div>
                            <div class="nd-preview">
                                <div><strong><?= e(format_number((float) $food['kcal_100g'], 0)) ?></strong><span>kcal</span></div>
                                <div><strong><?= e(format_number((float) $food['protein_100g'], 1)) ?> g</strong><span>proteína</span></div>
                                <div><strong><?= e(format_number((float) $food['carbs_100g'], 1)) ?> g</strong><span>hidratos</span></div>
                                <div><strong><?= e(format_number((float) $food['fat_100g'], 1)) ?> g</strong><span>grasa</span></div>
                            </div>
                            <p class="field__hint">Cada 100 g.</p>
                            <h3 class="nd-label">Porciones</h3>
                            <p class="field__hint">Cuánto pesa «una de esas»: así apuntas «2 rebanadas» sin sacar la báscula.</p>
                <?php if ($foodPortions !== []) : ?>
                    <ul class="nd-list">
                        <?php foreach ($foodPortions as $portion) : ?>
                            <li class="nd-list__row">
                                <div class="nd-list__main">
                                    <span class="nd-list__t"><?= e($portion['label']) ?></span>
                                    <p class="nd-list__s">
                                        <?= e(format_number((float) $portion['grams'], 0)) ?> g
                                        <?php if ((int) $portion['is_default'] === 1) : ?>
                                            <span class="tag tag--muted">por defecto</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <form method="post" action="<?= e(url('/nutricion/porciones/' . $portion['id'] . '/borrar')) ?>"
                                      class="inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="nd-sq nd-sq--bg nd-sq--danger"
                                            aria-label="Borrar la porción <?= e($portion['label']) ?>"
                                            title="Borrar porción"><?= icon('trash') ?></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form method="post" action="<?= e(url('/nutricion/alimentos/' . $food['id'] . '/porciones')) ?>"
                      class="nd-form">
                    <?= csrf_field() ?>

                    <div class="field">
                        <label for="portion-label-<?= e((string) $food['id']) ?>">Cómo se llama</label>
                        <input type="text" id="portion-label-<?= e((string) $food['id']) ?>" name="label"
                               maxlength="60" required placeholder="1 rebanada">
                    </div>
                    <div class="field">
                        <label for="portion-grams-<?= e((string) $food['id']) ?>">Gramos</label>
                        <input type="number" id="portion-grams-<?= e((string) $food['id']) ?>" name="grams"
                               min="0.1" max="2000" step="0.1" inputmode="decimal" required placeholder="30">
                    </div>
                    <div class="nfo-portion-actions">
                        <label class="switch">
                            <input type="checkbox" name="is_default" value="1">
                            <span>Usar esta por defecto</span>
                        </label>
                        <button type="submit" class="btn btn--secondary btn--sm"><?= icon('plus') ?> Añadir porción</button>
                    </div>
                </form>
                            <form method="post" action="<?= e(url('/nutricion/alimentos/' . $food['id'] . '/borrar')) ?>"
                                  data-confirm="¿Borrar «<?= e($food['name']) ?>»?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--danger btn--block"><?= icon('trash') ?> Borrar este alimento</button>
                            </form>
                        </div>
                    </details>
                    <?php
                    $favId = (int) $food['id'];
                    $favOn = isset($favoriteIds[$favId]);
                    $favName = Food::fullName($food);
                    $favBg = 'bg';
                    require __DIR__ . '/_fav-star.php';
                    ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
</div>

<script src="<?= e(asset('js/photo.js')) ?>" defer></script>
<script src="<?= e(asset('js/barcode-scanner.js')) ?>" defer></script>
<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>

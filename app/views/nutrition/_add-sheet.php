<?php
/**
 * Hoja «Añadir a …» de una comida del diario (rediseño «Patio»).
 *
 * Dos pasos dentro de la misma hoja:
 *   1. Buscar: buscador con escáner, foto o descripción, y tus listas
 *      (frecuentes, plantillas y recetas) con «+» para añadir de un toque.
 *   2. Cantidad: el alimento elegido, cantidades rápidas (50/100/150/200 g),
 *      porciones reales, − / + de 10 g, lo que suma y en qué comida.
 * Sin JavaScript se ven los dos pasos a la vez y el formulario funciona.
 *
 * Se incluye desde index.php dentro del bucle de comidas.
 *
 * @var string $mealKey
 * @var array{label:string} $meal
 * @var string $mealLower
 * @var string $date
 * @var array<int, array<string, mixed>> $frequentFoods
 * @var array<int, array<string, mixed>> $favoriteFoods alimentos con estrella
 * @var array<int, true> $favoriteIds ids de los favoritos, para marcar las filas
 * @var array<int, array<string, mixed>> $recipes
 * @var array<int, array<string, mixed>>|null $templates
 * @var array<string, string> $mealOptions
 */
$photoUrl = url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $mealKey;
$favoriteFoods = $favoriteFoods ?? [];
$favoriteIds   = $favoriteIds ?? [];
// Con favoritos, la hoja se abre en ellos; si no, en los que más usas.
$firstTab = $favoriteFoods !== [] ? 'favoritos' : 'frecuentes';

/** Botón de una fila que lleva al paso «¿Cuánto?» con los datos del alimento. */
$pickButton = static function (array $food, array $favoriteIds): string {
    $name    = Food::fullName($food);
    $serving = (int) ($food['serving_g'] ?: 100);
    $kcal    = round(((float) $food['kcal_100g']) * $serving / 100);

    return '<button type="button" class="nd-list__main nd-list__pick"'
        . ' data-food-id="' . e((string) $food['id']) . '"'
        . ' data-food-name="' . e($name) . '"'
        . ' data-food-serving="' . e((string) $serving) . '"'
        . ' data-food-has-serving="' . ($food['serving_g'] ? '1' : '0') . '"'
        . ' data-food-kcal="' . e((string) (float) $food['kcal_100g']) . '"'
        . ' data-food-protein="' . e((string) (float) $food['protein_100g']) . '"'
        . ' data-food-carbs="' . e((string) (float) $food['carbs_100g']) . '"'
        . ' data-food-fat="' . e((string) (float) $food['fat_100g']) . '"'
        . ' data-food-favorite="' . (isset($favoriteIds[(int) $food['id']]) ? '1' : '0') . '">'
        . '<span class="nd-list__t">' . e($name) . '</span>'
        . '<span class="nd-list__s">' . e((string) $serving) . ' g · ' . e(format_number($kcal, 0)) . ' kcal</span>'
        . '</button>';
};
?>
<details class="sheet nd-sheet nd-add food-picker" data-meal="<?= e($mealKey) ?>" id="anadir-<?= e($mealKey) ?>">
    <summary class="sheet__trigger nd-add__trigger"><?= icon('plus') ?> Añadir a <?= e($mealLower) ?></summary>

    <div class="sheet__panel" role="dialog" aria-label="Añadir a <?= e($mealLower) ?>">
        <div class="sheet__head nd-sheet__head">
            <h3 class="sheet__title">Añadir a <?= e($mealLower) ?></h3>
            <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
        </div>

        <?php /* ---------------- Paso 1: buscar ---------------- */ ?>
        <div class="nd-add__search" data-picker-search>
            <div class="nd-search">
                <label class="nd-search__box" for="search-<?= e($mealKey) ?>">
                    <?= icon('search') ?>
                    <span class="sr-only">Buscar un alimento</span>
                    <input type="search" id="search-<?= e($mealKey) ?>" class="food-search__input"
                           placeholder="Alimento, plato o marca" autocomplete="off" enterkeyhint="search">
                </label>
                <?php // Solo aparece con JavaScript y cámara: lo destapa barcode-scanner.js ?>
                <button type="button" class="nd-search__scan" hidden
                        data-barcode-scan data-scan-target="search-<?= e($mealKey) ?>" data-scan-action="search"
                        aria-label="Escanear el código de barras" title="Escanear el código de barras">
                    <?= icon('barcode') ?>
                </button>
            </div>
            <div class="scanner" data-scanner-panel hidden></div>

            <div class="food-search__results" hidden></div>

            <div class="nd-add__ai">
                <a class="nd-add__ai-btn" href="<?= e($photoUrl) ?>"><?= icon('camera') ?> Hacer una foto</a>
                <a class="nd-add__ai-btn" href="<?= e($photoUrl) ?>#texto"><?= icon('text') ?> Describirla</a>
            </div>

            <div class="nd-tabs" data-tabs>
                <div class="nd-seg nd-tabs__list nd-tabs__list--4" role="tablist" aria-label="Tus listas" hidden data-tabs-list>
                    <button type="button" role="tab" aria-selected="<?= $firstTab === 'favoritos' ? 'true' : 'false' ?>" data-tab="favoritos">Favoritos</button>
                    <button type="button" role="tab" aria-selected="<?= $firstTab === 'frecuentes' ? 'true' : 'false' ?>" data-tab="frecuentes">Frecuentes</button>
                    <button type="button" role="tab" aria-selected="false" data-tab="plantillas">Plantillas</button>
                    <button type="button" role="tab" aria-selected="false" data-tab="recetas">Recetas</button>
                </div>

                <div class="nd-tabs__panel" role="tabpanel" data-tab-panel="favoritos" aria-label="Favoritos">
                    <h4 class="nd-label nd-tabs__title">Favoritos</h4>
                    <?php if ($favoriteFoods === []) : ?>
                        <p class="nd-add__empty">
                            Marca un alimento con la estrella al buscarlo o al elegir la cantidad y lo tendrás aquí, el primero.
                        </p>
                    <?php else : ?>
                        <ul class="nd-list" data-fav-list>
                            <?php foreach ($favoriteFoods as $food) : ?>
                                <?php
                                $foodName    = Food::fullName($food);
                                $foodServing = (int) ($food['serving_g'] ?: 100);
                                ?>
                                <li class="nd-list__row">
                                    <?= $pickButton($food, $favoriteIds) ?>
                                    <?php
                                    $favId = (int) $food['id'];
                                    $favOn = true;
                                    $favName = $foodName;
                                    $favBg = 'sf';
                                    require __DIR__ . '/_fav-star.php';
                                    ?>
                                    <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                                        <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                                        <input type="hidden" name="food_id" value="<?= e((string) $food['id']) ?>">
                                        <input type="hidden" name="quantity_g" value="<?= e((string) $foodServing) ?>">
                                        <button type="submit" class="nd-sq nd-sq--sf nd-sq--ink"
                                                aria-label="Añadir <?= e($foodName) ?>, <?= e((string) $foodServing) ?> g"><?= icon('plus') ?></button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="nd-tabs__panel" role="tabpanel" data-tab-panel="frecuentes" aria-label="Frecuentes">
                    <h4 class="nd-label nd-tabs__title">Los que más usas</h4>
                    <?php if ($frequentFoods === []) : ?>
                        <p class="nd-add__empty">Aquí saldrán los alimentos que más apuntes. Busca uno arriba para empezar.</p>
                    <?php else : ?>
                        <ul class="nd-list">
                            <?php foreach ($frequentFoods as $food) : ?>
                                <?php
                                $foodName    = Food::fullName($food);
                                $foodServing = (int) ($food['serving_g'] ?: 100);
                                ?>
                                <li class="nd-list__row">
                                    <?= $pickButton($food, $favoriteIds) ?>
                                    <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                                        <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                                        <input type="hidden" name="food_id" value="<?= e((string) $food['id']) ?>">
                                        <input type="hidden" name="quantity_g" value="<?= e((string) $foodServing) ?>">
                                        <button type="submit" class="nd-sq nd-sq--sf nd-sq--ink"
                                                aria-label="Añadir <?= e($foodName) ?>, <?= e((string) $foodServing) ?> g"><?= icon('plus') ?></button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="nd-tabs__panel" role="tabpanel" data-tab-panel="plantillas" aria-label="Plantillas">
                    <h4 class="nd-label nd-tabs__title">Tus plantillas</h4>
                    <?php if (($templates ?? []) === []) : ?>
                        <p class="nd-add__empty">
                            Guarda una comida con el marcapáginas y la tendrás aquí para añadirla entera de un toque.
                        </p>
                    <?php else : ?>
                        <ul class="nd-list">
                            <?php foreach ($templates as $template) : ?>
                                <li class="nd-list__row">
                                    <span class="nd-list__main">
                                        <span class="nd-list__t"><?= e($template['name']) ?></span>
                                        <span class="nd-list__s">
                                            <?= e(plural((int) $template['items_count'], 'alimento', 'alimentos')) ?>
                                            · <?= e(format_number((float) $template['kcal_estimate'], 0)) ?> kcal
                                        </span>
                                    </span>
                                    <form method="post" action="<?= e(url('/nutricion/plantillas/' . $template['id'] . '/aplicar')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                                        <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                                        <button type="submit" class="nd-sq nd-sq--sf nd-sq--ink"
                                                aria-label="Añadir la plantilla <?= e($template['name']) ?>"><?= icon('plus') ?></button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <a class="nd-add__link" href="<?= e(url('/nutricion/plantillas')) ?>">Gestionar las plantillas</a>
                </div>

                <div class="nd-tabs__panel" role="tabpanel" data-tab-panel="recetas" aria-label="Recetas">
                    <h4 class="nd-label nd-tabs__title">Tus recetas</h4>
                    <?php if ($recipes === []) : ?>
                        <p class="nd-add__empty">Todavía no tienes recetas.</p>
                    <?php else : ?>
                        <ul class="nd-list">
                            <?php foreach ($recipes as $recipe) : ?>
                                <?php $recipeKcal = ((float) $recipe['total_kcal']) / max(0.25, (float) $recipe['servings']); ?>
                                <li class="nd-list__row">
                                    <a class="nd-list__main" href="<?= e(url('/nutricion/recetas/' . $recipe['id'])) ?>">
                                        <span class="nd-list__t"><?= e($recipe['name']) ?></span>
                                        <span class="nd-list__s">1 ración · <?= e(format_number($recipeKcal, 0)) ?> kcal</span>
                                    </a>
                                    <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                                        <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                                        <input type="hidden" name="recipe_id" value="<?= e((string) $recipe['id']) ?>">
                                        <input type="hidden" name="servings" value="1">
                                        <button type="submit" class="nd-sq nd-sq--sf nd-sq--ink"
                                                aria-label="Añadir una ración de <?= e($recipe['name']) ?>"><?= icon('plus') ?></button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <a class="nd-add__link" href="<?= e(url('/nutricion/recetas')) ?>">Crear o cambiar recetas</a>
                </div>
            </div>

            <!-- Entrada rápida: cuando ya sabes las calorías y no quieres buscar -->
            <details class="nd-fold">
                <summary>Apuntar las calorías a mano</summary>
                <form method="post" action="<?= e(url('/nutricion/comidas/estimada')) ?>" class="nd-form" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                    <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                    <input type="hidden" name="source" value="quick">

                    <div class="field">
                        <label for="quick-name-<?= e($mealKey) ?>">Qué has comido</label>
                        <input type="text" id="quick-name-<?= e($mealKey) ?>" name="items[0][name]"
                               maxlength="180" required placeholder="Menú del día, un trozo de tarta…" enterkeyhint="next">
                    </div>
                    <div class="nd-form__two">
                        <div class="field">
                            <label for="quick-kcal-<?= e($mealKey) ?>">kcal</label>
                            <input type="number" id="quick-kcal-<?= e($mealKey) ?>" name="items[0][kcal]"
                                   min="0" max="99999" step="1" inputmode="numeric" required>
                        </div>
                        <div class="field">
                            <label for="quick-p-<?= e($mealKey) ?>">Proteína (g)</label>
                            <input type="number" id="quick-p-<?= e($mealKey) ?>" name="items[0][protein_g]"
                                   min="0" max="9999" step="0.1" inputmode="decimal" placeholder="0">
                        </div>
                        <div class="field">
                            <label for="quick-c-<?= e($mealKey) ?>">Hidratos (g)</label>
                            <input type="number" id="quick-c-<?= e($mealKey) ?>" name="items[0][carbs_g]"
                                   min="0" max="9999" step="0.1" inputmode="decimal" placeholder="0">
                        </div>
                        <div class="field">
                            <label for="quick-f-<?= e($mealKey) ?>">Grasa (g)</label>
                            <input type="number" id="quick-f-<?= e($mealKey) ?>" name="items[0][fat_g]"
                                   min="0" max="9999" step="0.1" inputmode="decimal" placeholder="0">
                        </div>
                    </div>
                    <button type="submit" class="btn btn--secondary btn--block"><?= icon('plus') ?> Apuntar</button>
                </form>
            </details>

            <!-- comer-mejor: comida de restaurante, con un solo número -->
            <details class="nd-fold">
                <summary>Comí fuera: apuntarlo a ojo</summary>
                <p class="field__hint">
                    Para un plato que no vas a desglosar. Pon las calorías que calcules (y la proteína si la sabes);
                    queda marcado «a ojo» para que luego sepas que la cifra era aproximada.
                </p>
                <form method="post" action="<?= e(url('/nutricion/estimacion')) ?>" class="nd-form" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                    <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                    <div class="field">
                        <label for="est-name-<?= e($mealKey) ?>">Qué era</label>
                        <input type="text" id="est-name-<?= e($mealKey) ?>" name="label" maxlength="180"
                               placeholder="Menú del bar, arroz del domingo…" enterkeyhint="next">
                    </div>
                    <div class="nd-form__two">
                        <div class="field">
                            <label for="est-kcal-<?= e($mealKey) ?>">kcal aproximadas</label>
                            <input type="number" id="est-kcal-<?= e($mealKey) ?>" name="kcal"
                                   min="1" max="99999" step="10" inputmode="numeric" required placeholder="800">
                        </div>
                        <div class="field">
                            <label for="est-p-<?= e($mealKey) ?>">Proteína (g)</label>
                            <input type="number" id="est-p-<?= e($mealKey) ?>" name="protein_g"
                                   min="0" max="9999" step="1" inputmode="decimal" placeholder="opcional">
                        </div>
                    </div>
                    <button type="submit" class="btn btn--secondary btn--block"><?= icon('plus') ?> Apuntar a ojo</button>
                </form>
            </details>

            <p class="field__hint">
                ¿No lo encuentras? <a href="<?= e(url('/nutricion/alimentos')) ?>">Créalo en tus alimentos</a>.
            </p>
        </div>

        <?php /* ---------------- Paso 2: cantidad ---------------- */ ?>
        <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="food-picker__form nd-qty" data-picker-qty>
            <?= csrf_field() ?>
            <input type="hidden" name="entry_date" value="<?= e($date) ?>">
            <input type="hidden" name="food_id" value="" class="food-picker__id">

            <div class="nd-qty__bar" data-picker-only hidden>
                <button type="button" class="nd-sq nd-sq--sf" data-picker-back aria-label="Volver a buscar"><?= icon('chevron-left') ?></button>
                <?php /* Estrella del alimento elegido (solo con JS: el alimento lo elige el JS). */ ?>
                <button type="button" class="nd-sq nd-sq--sf nd-fav" data-fav-toggle data-food-id="" aria-pressed="false"
                        aria-label="Guardar en favoritos" title="Guardar en favoritos">
                    <svg class="icon nd-fav__star" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>
                </button>
            </div>

            <div class="field" data-picker-nojs>
                <label for="chosen-<?= e($mealKey) ?>">Alimento elegido</label>
                <input type="text" id="chosen-<?= e($mealKey) ?>" class="food-picker__name" readonly placeholder="Ninguno todavía">
            </div>
            <div class="nd-qty__title" data-picker-only hidden>
                <h4 class="nd-qty__name" data-picked-name tabindex="-1"></h4>
                <p class="nd-qty__info" data-picked-info></p>
            </div>

            <div class="nd-qty__block">
                <span class="nd-label">¿Cuánto?</span>
                <?php /* Cantidades de un toque: las pone nutrition.js al elegir un alimento. */ ?>
                <div class="gram-chips" data-gram-chips hidden></div>

                <?php /* Porciones reales del alimento (porciones.js). */ ?>
                <div class="portion-box" data-portion-box hidden>
                    <div class="nd-seg portion-box__modes" role="group" aria-label="Unidad de la cantidad">
                        <button type="button" class="is-active" data-portion-mode="grams">Gramos</button>
                        <button type="button" data-portion-mode="portion">Porción</button>
                    </div>
                    <div class="portion-box__picker" data-portion-picker hidden>
                        <label class="sr-only" for="portion-<?= e($mealKey) ?>">Porción</label>
                        <select id="portion-<?= e($mealKey) ?>" name="portion_id" data-portion-select>
                            <option value="">Elige una porción</option>
                        </select>
                        <div class="portion-box__mult" role="group" aria-label="Cuántas porciones">
                            <?php foreach (FoodPortion::MULTIPLIERS as $multiplier) : ?>
                                <button type="button" class="chip"
                                        data-portion-mult="<?= e(number_value($multiplier, 2)) ?>">
                                    ×<?= e(format_number($multiplier, $multiplier == floor($multiplier) ? 0 : 1)) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <label class="sr-only" for="portion-units-<?= e($mealKey) ?>">Cuántas porciones</label>
                        <input type="number" id="portion-units-<?= e($mealKey) ?>" name="portion_units"
                               min="0.1" max="100" step="0.5" inputmode="decimal" value="1" data-portion-units>
                        <p class="field__hint" data-portion-hint></p>
                    </div>
                </div>

                <div class="nd-stepper nd-stepper--lg" data-stepper>
                    <button type="button" class="nd-stepper__btn" data-step="-10" aria-label="Quitar 10 g"><?= icon('minus') ?></button>
                    <label class="nd-stepper__field">
                        <span class="sr-only">Gramos</span>
                        <input type="number" id="grams-<?= e($mealKey) ?>" name="quantity_g"
                               min="1" max="20000" step="1" inputmode="decimal" enterkeyhint="done" value="100"
                               class="food-picker__grams">
                        <span class="nd-stepper__unit">g</span>
                    </label>
                    <button type="button" class="nd-stepper__btn" data-step="10" aria-label="Sumar 10 g"><?= icon('plus') ?></button>
                </div>
            </div>

            <div class="nd-preview" data-food-preview aria-live="polite" hidden>
                <div><strong data-pv="kcal">0</strong><span>kcal</span></div>
                <div><strong data-pv="protein">0 g</strong><span>proteína</span></div>
                <div><strong data-pv="carbs">0 g</strong><span>hidratos</span></div>
                <div><strong data-pv="fat">0 g</strong><span>grasa</span></div>
            </div>

            <fieldset class="nd-fieldset">
                <legend class="nd-label">¿En qué comida?</legend>
                <div class="nd-seg">
                    <?php foreach ($mealOptions as $optKey => $optLabel) : ?>
                        <label>
                            <input type="radio" name="meal_type" value="<?= e($optKey) ?>" <?= $optKey === $mealKey ? 'checked' : '' ?>>
                            <span><?= e($optLabel) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <button type="submit" class="btn btn--primary btn--block nd-qty__add">
                <span data-add-label>Añadir</span>
            </button>
        </form>
    </div>
</details>

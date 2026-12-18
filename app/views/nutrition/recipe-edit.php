<?php
/**
 * Una receta (rediseño «Patio»): lo que da cada ración, los ingredientes,
 * cuántas raciones te pones y «Añadir al diario». Cambiar el nombre o las
 * raciones, añadir un ingrediente o ajustar uno van en hojas.
 *
 * @var array<string, mixed> $recipe  incluye 'items' y 'per_serving'
 * @var array<int, array<string, mixed>> $frequentFoods
 */

$perServing = $recipe['per_serving'];
$rid        = (string) $recipe['id'];
$servings   = (float) $recipe['servings'];
$hour       = (int) date('G');
$mealNow    = $hour < 11 ? 'breakfast' : ($hour < 16 ? 'lunch' : ($hour < 19 ? 'snack' : 'dinner'));
?>
<div class="page-head">
    <div class="page-head__main nrc-head">
        <?= back_link('/nutricion/recetas', 'Recetas') ?>
        <span class="nrc-head__space"></span>
        <details class="sheet nd-sheet nrc-edit">
            <summary class="sheet__trigger btn btn--secondary btn--sm"><?= icon('edit') ?> Editar</summary>
            <div class="sheet__panel" role="dialog" aria-label="Editar la receta">
                <div class="sheet__head nd-sheet__head">
                    <h2 class="sheet__title">Editar la receta</h2>
                    <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                </div>
                <form method="post" action="<?= e(url('/nutricion/recetas/' . $rid)) ?>" class="nd-form" novalidate>
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="edit-name">Nombre</label>
                        <input type="text" id="edit-name" name="name" maxlength="180" required value="<?= e($recipe['name']) ?>" enterkeyhint="next">
                    </div>
                    <div class="field">
                        <label for="edit-servings">¿Cuántas raciones salen?</label>
                        <input type="number" id="edit-servings" name="servings" min="0.25" max="99" step="0.25" inputmode="decimal"
                               required value="<?= e(number_value($servings, 2)) ?>">
                    </div>
                    <div class="field">
                        <label for="edit-instructions">Cómo se hace</label>
                        <textarea id="edit-instructions" name="instructions" rows="4" maxlength="5000"><?= e($recipe['instructions'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
                </form>
            </div>
        </details>
    </div>
</div>

<div class="nrc nrc-one">
    <div class="nrc-title">
        <h1 class="page-title"><?= e($recipe['name']) ?></h1>
        <p class="ntp-lead">Receta tuya · salen <?= e(plural($servings, 'ración', 'raciones', $servings == floor($servings) ? 0 : 2)) ?></p>
    </div>

    <section class="nrc-per" aria-label="Cada ración">
        <span class="nd-label">Cada ración</span>
        <div class="nrc-per__grid">
            <div><strong><?= e(format_number($perServing['kcal'], 0)) ?></strong><span>kcal</span></div>
            <div><strong><?= e(format_number($perServing['protein_g'], 0)) ?> g</strong><span>proteína</span></div>
            <div><strong><?= e(format_number($perServing['carbs_g'], 0)) ?> g</strong><span>hidratos</span></div>
            <div><strong><?= e(format_number($perServing['fat_g'], 0)) ?> g</strong><span>grasa</span></div>
        </div>
        <p class="nrc-per__note">
            Entera: <?= e(format_number((float) $recipe['total_kcal'], 0)) ?> kcal en <?= e(format_number((float) $recipe['total_weight_g'], 0)) ?> g;
            cada ración pesa unos <?= e(format_number($perServing['grams'], 0)) ?> g.
        </p>
    </section>

    <section class="nfo-block" aria-labelledby="nrc-ing">
        <h2 class="nd-h2" id="nrc-ing">Ingredientes (para <?= e(format_number($servings, $servings == floor($servings) ? 0 : 2)) ?>)</h2>
        <?php if ($recipe['items'] === []) : ?>
            <p class="nfo-empty">Todavía no hay ingredientes. Añade el primero.</p>
        <?php else : ?>
            <ul class="nd-list nd-list--card">
                <?php foreach ($recipe['items'] as $item) : ?>
                    <?php $iid = (string) $item['id']; ?>
                    <li class="nd-list__row">
                        <details class="sheet nd-sheet nfo-food">
                            <summary class="sheet__trigger nd-list__main nrc-ing">
                                <span class="nd-list__t"><?= e($item['name']) ?><?php if (!empty($item['brand'])) : ?> <span class="nfo-brand">· <?= e($item['brand']) ?></span><?php endif; ?></span>
                                <span class="nd-list__s"><?= e(format_number((float) $item['grams'], 0)) ?> g · <?= e(format_number($item['macros']['kcal'], 0)) ?> kcal</span>
                            </summary>
                            <div class="sheet__panel" role="dialog" aria-label="<?= e($item['name']) ?>">
                                <div class="sheet__head nd-sheet__head">
                                    <span class="nd-sheet__titles">
                                        <span class="nd-sheet__kicker">Ingrediente</span>
                                        <h3 class="sheet__title"><?= e($item['name']) ?></h3>
                                    </span>
                                    <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                                </div>
                                <form method="post" action="<?= e(url('/nutricion/receta-items/' . $iid)) ?>" id="ing-<?= e($iid) ?>" class="nd-form">
                                    <?= csrf_field() ?>
                                    <div class="nd-stepper" data-stepper>
                                        <button type="button" class="nd-stepper__btn" data-step="-10" aria-label="10 gramos menos"><?= icon('minus') ?></button>
                                        <label class="nd-stepper__field"><span class="sr-only">Gramos</span>
                                            <input type="number" name="grams" min="0.1" max="20000" step="1" inputmode="decimal" enterkeyhint="done"
                                                   value="<?= e(number_value((float) $item['grams'], 0)) ?>">
                                            <span class="nd-stepper__unit">g</span></label>
                                        <button type="button" class="nd-stepper__btn" data-step="10" aria-label="10 gramos más"><?= icon('plus') ?></button>
                                    </div>
                                    <p class="nd-edit__macros">
                                        <?= e(format_number($item['macros']['kcal'], 0)) ?> kcal ·
                                        proteína <?= e(format_number($item['macros']['protein_g'], 0)) ?> g ·
                                        hidratos <?= e(format_number($item['macros']['carbs_g'], 0)) ?> g ·
                                        grasa <?= e(format_number($item['macros']['fat_g'], 0)) ?> g
                                    </p>
                                </form>
                                <div class="nd-edit__foot">
                                    <form method="post" action="<?= e(url('/nutricion/receta-items/' . $iid . '/borrar')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn--danger btn--block"><?= icon('trash') ?> Quitar</button>
                                    </form>
                                    <button type="submit" form="ing-<?= e($iid) ?>" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
                                </div>
                            </div>
                        </details>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php // Añadir ingrediente: el mismo buscador del diario (nutrition.js). ?>
        <details class="sheet nd-sheet nd-add food-picker" <?= has_error('food_id') ? 'open' : '' ?>>
            <summary class="sheet__trigger nd-add__trigger nrc-add"><?= icon('plus') ?> Añadir un ingrediente</summary>
            <div class="sheet__panel" role="dialog" aria-label="Añadir un ingrediente">
                <div class="sheet__head nd-sheet__head">
                    <h3 class="sheet__title">Añadir un ingrediente</h3>
                    <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                </div>
                <div class="nd-add__search" data-picker-search>
                    <label class="nd-search__box" for="search-recipe">
                        <?= icon('search') ?>
                        <span class="sr-only">Buscar un alimento</span>
                        <input type="search" id="search-recipe" class="food-search__input"
                               placeholder="Arroz, pollo, aceite…" autocomplete="off" enterkeyhint="search">
                    </label>
                    <div class="food-search__results" hidden></div>
                    <?php if ($frequentFoods !== []) : ?>
                        <h4 class="nd-label nd-tabs__title">Los que más usas (100 g)</h4>
                        <ul class="nd-list">
                            <?php foreach ($frequentFoods as $food) : ?>
                                <li class="nd-list__row">
                                    <span class="nd-list__main"><span class="nd-list__t"><?= e($food['name']) ?></span></span>
                                    <form method="post" action="<?= e(url('/nutricion/recetas/' . $rid . '/ingredientes')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="food_id" value="<?= e((string) $food['id']) ?>">
                                        <input type="hidden" name="grams" value="100">
                                        <button type="submit" class="nd-sq nd-sq--sf nd-sq--ink" aria-label="Añadir 100 g de <?= e($food['name']) ?>"><?= icon('plus') ?></button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <form method="post" action="<?= e(url('/nutricion/recetas/' . $rid . '/ingredientes')) ?>"
                      class="food-picker__form nd-qty" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="food_id" value="" class="food-picker__id">
                    <div class="nd-qty__bar" data-picker-only hidden>
                        <button type="button" class="nd-sq nd-sq--sf" data-picker-back aria-label="Volver a buscar"><?= icon('chevron-left') ?></button>
                    </div>
                    <div class="field" data-picker-nojs>
                        <label for="chosen-recipe">Alimento elegido</label>
                        <input type="text" id="chosen-recipe" class="food-picker__name" readonly placeholder="Ninguno todavía">
                    </div>
                    <?php if (has_error('food_id')) : ?>
                        <p class="field__error"><?= e(error_for('food_id')) ?></p>
                    <?php endif; ?>
                    <div class="nd-qty__title" data-picker-only hidden>
                        <h4 class="nd-qty__name" data-picked-name tabindex="-1"></h4>
                        <p class="nd-qty__info" data-picked-info></p>
                    </div>
                    <div class="nd-qty__block">
                        <span class="nd-label">¿Cuánto lleva la receta entera?</span>
                        <div class="gram-chips" data-gram-chips hidden></div>
                        <div class="nd-stepper nd-stepper--lg" data-stepper>
                            <button type="button" class="nd-stepper__btn" data-step="-10" aria-label="Quitar 10 g"><?= icon('minus') ?></button>
                            <label class="nd-stepper__field"><span class="sr-only">Gramos</span>
                                <input type="number" id="grams-recipe" name="grams" min="0.1" max="20000" step="1"
                                       inputmode="decimal" enterkeyhint="done" value="100" class="food-picker__grams">
                                <span class="nd-stepper__unit">g</span></label>
                            <button type="button" class="nd-stepper__btn" data-step="10" aria-label="Sumar 10 g"><?= icon('plus') ?></button>
                        </div>
                    </div>
                    <div class="nd-preview" data-food-preview aria-live="polite" hidden>
                        <div><strong data-pv="kcal">0</strong><span>kcal</span></div>
                        <div><strong data-pv="protein">0 g</strong><span>proteína</span></div>
                        <div><strong data-pv="carbs">0 g</strong><span>hidratos</span></div>
                        <div><strong data-pv="fat">0 g</strong><span>grasa</span></div>
                    </div>
                    <button type="submit" class="btn btn--primary btn--block nd-qty__add"><span data-add-label>Añadir</span></button>
                </form>
            </div>
        </details>
    </section>

    <?php if (!empty($recipe['instructions'])) : ?>
        <section class="nfo-block" aria-labelledby="nrc-how">
            <h2 class="nd-h2" id="nrc-how">Cómo se hace</h2>
            <p class="nrc-how"><?= nl2br(e((string) $recipe['instructions'])) ?></p>
        </section>
    <?php endif; ?>

    <!-- Añadir al diario -->
    <section class="nfo-block" aria-labelledby="nrc-diary">
        <h2 class="nd-h2" id="nrc-diary">¿Cuántas raciones te pones?</h2>
        <form method="post" action="<?= e(url('/nutricion/recetas/' . $rid . '/al-diario')) ?>" class="nd-form" data-edit-preview
              data-kcal="<?= e(number_value((float) $perServing['kcal'], 4)) ?>" data-protein="0" data-carbs="0" data-fat="0">
            <?= csrf_field() ?>
            <div class="nd-stepper" data-stepper>
                <button type="button" class="nd-stepper__btn" data-step="-0.5" aria-label="Media ración menos"><?= icon('minus') ?></button>
                <label class="nd-stepper__field"><span class="sr-only">Raciones</span>
                    <input type="number" id="diary-servings" name="servings" min="0.25" max="50" step="0.25" inputmode="decimal" value="1" data-preview-qty>
                    <span class="nd-stepper__unit">rac.</span></label>
                <button type="button" class="nd-stepper__btn" data-step="0.5" aria-label="Media ración más"><?= icon('plus') ?></button>
            </div>
            <fieldset class="nd-fieldset">
                <legend class="nd-label">¿En qué comida?</legend>
                <div class="nd-seg">
                    <?php foreach (MealEntry::MEAL_TYPES as $key => $label) : ?>
                        <label><input type="radio" name="meal_type" value="<?= e($key) ?>" <?= $key === $mealNow ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <details class="nd-fold">
                <summary>Otro día</summary>
                <div class="field">
                    <label for="entry_date">Día</label>
                    <input type="date" id="entry_date" name="entry_date" value="<?= e(today()) ?>">
                </div>
            </details>
            <button type="submit" class="btn btn--primary btn--block">
                <span>Añadir al diario · <span data-edit-text data-edit-kcal-only><?= e(format_number($perServing['kcal'], 0)) ?></span>&nbsp;kcal</span>
            </button>
        </form>
    </section>
</div>

<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>

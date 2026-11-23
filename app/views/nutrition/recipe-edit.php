<?php
/**
 * Editor de una receta: ingredientes y macros por ración.
 *
 * @var array<string, mixed> $recipe  incluye 'items' y 'per_serving'
 * @var array<int, array<string, mixed>> $frequentFoods
 */

$perServing = $recipe['per_serving'];
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion/recetas', 'Todas las recetas') ?>
        <h1 class="page-title"><?= e($recipe['name']) ?></h1>
        <p class="page-lead">Añade los ingredientes con sus gramos y los macros por ración se calculan solos.</p>
    </div>
</div>

<!-- Macros -->
<section class="card card--compact">
    <h2 class="card__title">Por ración</h2>

    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__label">Calorías</span>
            <span class="stat__value"><?= e(format_number($perServing['kcal'], 0)) ?></span>
            <span class="stat__unit">kcal</span>
        </div>
        <div class="stat">
            <span class="stat__label">Proteína</span>
            <span class="stat__value"><?= e(format_number($perServing['protein_g'], 1)) ?></span>
            <span class="stat__unit">g</span>
        </div>
        <div class="stat">
            <span class="stat__label">Hidratos</span>
            <span class="stat__value"><?= e(format_number($perServing['carbs_g'], 1)) ?></span>
            <span class="stat__unit">g</span>
        </div>
        <div class="stat">
            <span class="stat__label">Grasa</span>
            <span class="stat__value"><?= e(format_number($perServing['fat_g'], 1)) ?></span>
            <span class="stat__unit">g</span>
        </div>
    </div>

    <p class="card__note">
        Receta completa: <?= e(format_number((float) $recipe['total_kcal'], 0)) ?> kcal
        en <?= e(format_number((float) $recipe['total_weight_g'], 0)) ?> g
        · cada ración pesa <?= e(format_number($perServing['grams'], 0)) ?> g.
    </p>
</section>

<!-- Ingredientes -->
<section class="card">
    <h2 class="card__title">Ingredientes</h2>

    <?php if ($recipe['items'] === []) : ?>
        <p class="empty-state">Todavía no hay ingredientes. Añade el primero abajo.</p>
    <?php else : ?>
        <table class="sets-table">
            <thead>
                <tr>
                    <th scope="col">Alimento</th>
                    <th scope="col">Gramos</th>
                    <th scope="col">kcal</th>
                    <th scope="col"><abbr title="Proteína">Prot.</abbr></th>
                    <th scope="col"><abbr title="Hidratos de carbono">Hidr.</abbr></th>
                    <th scope="col">Grasa</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recipe['items'] as $item) : ?>
                    <tr>
                        <td>
                            <?= e($item['name']) ?>
                            <?php if (!empty($item['brand'])) : ?>
                                <span class="list__meta"><?= e($item['brand']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= e(url('/nutricion/receta-items/' . $item['id'])) ?>"
                                  class="qty-form">
                                <?= csrf_field() ?>
                                <label class="sr-only" for="g-<?= e((string) $item['id']) ?>">Gramos</label>
                                <input type="number" id="g-<?= e((string) $item['id']) ?>" name="grams"
                                       min="0.1" max="20000" step="1" inputmode="numeric"
                                       value="<?= e(number_value((float) $item['grams'], 1)) ?>">
                                <button type="submit" class="btn btn--ghost btn--sm">Ajustar</button>
                            </form>
                        </td>
                        <td><strong><?= e(format_number($item['macros']['kcal'], 0)) ?></strong></td>
                        <td><?= e(format_number($item['macros']['protein_g'], 1)) ?></td>
                        <td><?= e(format_number($item['macros']['carbs_g'], 1)) ?></td>
                        <td><?= e(format_number($item['macros']['fat_g'], 1)) ?></td>
                        <td class="sets-table__actions">
                            <form method="post" action="<?= e(url('/nutricion/receta-items/' . $item['id'] . '/borrar')) ?>"
                                  class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger" aria-label="Quitar ingrediente">×</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- Añadir ingrediente -->
    <div class="food-picker mt-md">
        <div class="field">
            <label for="search-recipe">Buscar alimento</label>
            <input type="search" id="search-recipe" class="food-search__input"
                   placeholder="Arroz, pollo, aceite…" autocomplete="off">
        </div>

        <div class="food-search__results" hidden></div>

        <form method="post" action="<?= e(url('/nutricion/recetas/' . $recipe['id'] . '/ingredientes')) ?>"
              class="target-form food-picker__form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="food_id" value="" class="food-picker__id">

            <div class="field field--wide">
                <label for="chosen-recipe">Alimento elegido</label>
                <input type="text" id="chosen-recipe" class="food-picker__name" readonly placeholder="Ninguno todavía">
                <?php if (has_error('food_id')) : ?>
                    <p class="field__error"><?= e(error_for('food_id')) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="grams-recipe">Gramos</label>
                <input type="number" id="grams-recipe" name="grams" min="0.1" max="20000" step="1"
                       inputmode="numeric" value="100" class="food-picker__grams">
            </div>

            <div class="field field--actions">
                <button type="submit" class="btn btn--primary btn--sm">Añadir</button>
            </div>
        </form>

        <?php if ($frequentFoods !== []) : ?>
            <p class="field__hint mt-md">Los que más usas:</p>
            <div class="chip-row">
                <?php foreach ($frequentFoods as $food) : ?>
                    <form method="post" action="<?= e(url('/nutricion/recetas/' . $recipe['id'] . '/ingredientes')) ?>"
                          class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="food_id" value="<?= e((string) $food['id']) ?>">
                        <input type="hidden" name="grams" value="100">
                        <button type="submit" class="chip"><?= e($food['name']) ?> <small>100 g</small></button>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Añadir al diario -->
<section class="card">
    <h2 class="card__title">Añadir al diario</h2>

    <form method="post" action="<?= e(url('/nutricion/recetas/' . $recipe['id'] . '/al-diario')) ?>" class="target-form">
        <?= csrf_field() ?>

        <div class="field">
            <label for="entry_date">Día</label>
            <input type="date" id="entry_date" name="entry_date" value="<?= e(today()) ?>">
        </div>

        <div class="field">
            <label for="meal_type">Comida</label>
            <select id="meal_type" name="meal_type">
                <?php foreach (MealEntry::MEAL_TYPES as $key => $label) : ?>
                    <option value="<?= e($key) ?>" <?= $key === 'lunch' ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="diary-servings">Raciones</label>
            <input type="number" id="diary-servings" name="servings" min="0.25" max="50" step="0.25" value="1">
        </div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--primary btn--sm">Añadir</button>
        </div>
    </form>
</section>

<!-- Datos de la receta -->
<section class="card">
    <details>
        <summary class="details-summary">Nombre, raciones y preparación</summary>

        <form method="post" action="<?= e(url('/nutricion/recetas/' . $recipe['id'])) ?>" class="mt-md" novalidate>
            <?= csrf_field() ?>

            <div class="field-row">
                <div class="field">
                    <label for="edit-name">Nombre</label>
                    <input type="text" id="edit-name" name="name" maxlength="180" required value="<?= e($recipe['name']) ?>">
                </div>
                <div class="field">
                    <label for="edit-servings">Raciones</label>
                    <input type="number" id="edit-servings" name="servings" min="0.25" max="99" step="0.25"
                           required value="<?= e(number_value((float) $recipe['servings'], 2)) ?>">
                </div>
            </div>

            <div class="field">
                <label for="edit-instructions">Preparación</label>
                <textarea id="edit-instructions" name="instructions" rows="4" maxlength="5000"><?= e($recipe['instructions'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn--primary">Guardar</button>
        </form>
    </details>
</section>

<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>

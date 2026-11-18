<?php
/**
 * Registro rápido en el inicio: tus plantillas y los alimentos que más
 * usas, con un toque a la comida que toca según la hora. Formularios
 * POST normales: funciona sin JavaScript.
 *
 * Se incluye con require dentro de la tarjeta «Calorías de hoy», así que
 * comparte el scope de la vista; las variables llevan prefijo quick*.
 *
 * @var array<int, array<string, mixed>> $quickTemplates de MealTemplate::listForUser()
 * @var array<int, array<string, mixed>> $quickFoods     de Food::frequentFor()
 * @var string                           $quickMeal      comida que toca ahora
 */

$quickTemplates = $quickTemplates ?? [];
$quickFoods     = $quickFoods ?? [];
$quickMeal      = isset($quickMeal, MealEntry::MEAL_TYPES[$quickMeal]) ? $quickMeal : 'snack';
$quickMealLabel = mb_strtolower(MealEntry::mealLabel($quickMeal));
?>
<div class="quick-log">
    <div class="quick-log__head">
        <p class="quick-log__title">
            <?= icon('bolt') ?> Añadir con un toque
            <span class="list__meta">a <?= e($quickMealLabel) ?>, que es lo que toca ahora</span>
        </p>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/nutricion/plantillas')) ?>"><?= icon('bookmark') ?> Plantillas</a>
    </div>

    <?php if ($quickTemplates === [] && $quickFoods === []) : ?>
        <p class="card__note">
            Cuando guardes una comida como plantilla o repitas alimentos en el
            <a href="<?= e(url('/nutricion')) ?>">diario</a>, aparecerán aquí para añadirlos con un toque.
        </p>
    <?php else : ?>
        <div class="chip-row">
            <?php foreach ($quickTemplates as $quickTemplate) : ?>
                <form method="post" action="<?= e(url('/nutricion/plantillas/' . $quickTemplate['id'] . '/aplicar')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e(today()) ?>">
                    <input type="hidden" name="meal_type" value="<?= e($quickMeal) ?>">
                    <button type="submit" class="chip chip--template"
                            title="Añadir «<?= e($quickTemplate['name']) ?>» a <?= e($quickMealLabel) ?>">
                        <?= icon('bookmark') ?> <?= e($quickTemplate['name']) ?>
                        <small>~<?= e(format_number((float) $quickTemplate['kcal_estimate'], 0)) ?> kcal</small>
                    </button>
                </form>
            <?php endforeach; ?>

            <?php foreach ($quickFoods as $quickFood) : ?>
                <?php $quickGrams = (int) ($quickFood['serving_g'] ?: 100); ?>
                <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e(today()) ?>">
                    <input type="hidden" name="meal_type" value="<?= e($quickMeal) ?>">
                    <input type="hidden" name="food_id" value="<?= e((string) $quickFood['id']) ?>">
                    <input type="hidden" name="quantity_g" value="<?= e((string) $quickGrams) ?>">
                    <button type="submit" class="chip"
                            title="Añadir <?= e((string) $quickGrams) ?> g de <?= e($quickFood['name']) ?> a <?= e($quickMealLabel) ?>">
                        <?= e($quickFood['name']) ?>
                        <small><?= e((string) $quickGrams) ?> g</small>
                    </button>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

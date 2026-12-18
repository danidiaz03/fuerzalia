<?php
/**
 * Planificador semanal de menús.
 *
 * En el móvil la semana se lee como una lista de días; en escritorio, en
 * una rejilla de siete columnas. Es el MISMO HTML: solo cambia el CSS.
 *
 * Sin JavaScript funciona entero: «Añadir aquí» lleva al formulario de
 * abajo con el día y la comida ya puestos. Con JavaScript, además, las
 * fichas se arrastran de una casilla a otra.
 *
 * @var string $monday
 * @var array<int, string> $dates
 * @var array<int, string> $weekdays
 * @var array<string, array<string, array<int, array<string, mixed>>>> $grid
 * @var array<string, string> $mealTypes
 * @var array<int, array<string, mixed>> $recipes
 * @var array<int, array<string, mixed>> $templates
 * @var string $previousWeek
 * @var string $nextWeek
 * @var string $thisWeek
 * @var string $today
 * @var int    $slots
 * @var string $pickDate
 * @var string $pickMeal
 * @var int    $plannedToday
 * @var array<string, mixed>|null $budget
 */

$weekUrl = static fn (string $mondayDate): string => url('/nutricion/plan-semanal') . '?semana=' . $mondayDate;
$sunday  = $dates[6];
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Comida') ?>
        <h1 class="page-title">Plan semanal</h1>
    </div>
</div>

<div class="npl">
<p class="ntp-lead">
    Pon recetas, plantillas y alimentos en cada comida. Cada mañana, lo del día aparece en el diario como
    «planificado»: no cuenta hasta que digas que te lo has comido.
</p>

<!-- Semana que se está viendo -->
<nav class="nw-nav" aria-label="Cambiar de semana">
    <a class="nd-sq nd-sq--sf" href="<?= e($weekUrl($previousWeek)) ?>" aria-label="Semana anterior"><?= icon('chevron-left') ?></a>
    <p class="nw-nav__range">
        <?= e(format_date($monday, 'd/m')) ?> – <?= e(format_date($sunday, 'd/m')) ?>
        <?php if ($monday === $thisWeek) : ?>· esta semana<?php else : ?>· <a href="<?= e($weekUrl($thisWeek)) ?>">ir a esta</a><?php endif; ?>
    </p>
    <a class="nd-sq nd-sq--sf" href="<?= e($weekUrl($nextWeek)) ?>" aria-label="Semana siguiente"><?= icon('chevron-right') ?></a>
</nav>

<?php // Días como pestañas en el móvil (plan-semanal.js); sin JS se ven todos. ?>
<div class="npl-days" role="tablist" aria-label="Día" data-plan-tabs hidden>
    <?php foreach ($dates as $index => $date) : ?>
        <button type="button" role="tab" aria-selected="false" data-plan-tab="<?= e($date) ?>"
                aria-label="<?= e($weekdays[$index]) ?> <?= e(format_date($date, 'd/m')) ?>">
            <span><?= e(['L', 'M', 'X', 'J', 'V', 'S', 'D'][$index]) ?></span>
            <span><?= e(date('j', (int) strtotime($date))) ?></span>
        </button>
    <?php endforeach; ?>
</div>

<?php if ($budget !== null) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('target') ?></span>
        <span><?= e($budget['sentence']) ?> · objetivo de hoy <?= e(format_number((float) $budget['day_target'], 0)) ?> kcal.</span>
    </div>
<?php endif; ?>

<!-- Acciones de la semana -->
<section class="npl-actions">
    <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/plan-semanal/compra') . '?semana=' . $monday) ?>">
        <?= icon('cart') ?> Lista de la compra
    </a>
    <div class="npl-actions__row">
        <form method="post" action="<?= e(url('/nutricion/plan-semanal/copiar')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="semana" value="<?= e($monday) ?>">
            <button type="submit" class="btn btn--secondary btn--sm">
                <?= icon('copy') ?> Copiar semana anterior
            </button>
        </form>

        <form method="post" action="<?= e(url('/nutricion/plan-semanal/al-diario')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="plan_date" value="<?= e($today) ?>">
            <button type="submit" class="btn btn--secondary btn--sm">
                <?= icon('arrow-right') ?> Pasar el plan de hoy al diario
            </button>
        </form>

        <?php if ($slots > 0) : ?>
            <form method="post" action="<?= e(url('/nutricion/plan-semanal/vaciar')) ?>" class="inline-form"
                  data-confirm="Esto quita las <?= e((string) $slots) ?> casillas de esta semana. ¿Seguro?">
                <?= csrf_field() ?>
                <input type="hidden" name="semana" value="<?= e($monday) ?>">
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('trash') ?> Vaciar la semana</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($plannedToday > 0) : ?>
        <p class="card__note">
            Hoy tienes <?= e(plural($plannedToday, 'comida planificada', 'comidas planificadas')) ?> en el diario
            esperando a que confirmes. <a href="<?= e(url('/nutricion')) ?>">Ir al diario</a>
        </p>
    <?php endif; ?>
</section>

<?php if ($slots === 0) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>
            La semana está vacía. Toca «+» en la comida que quieras, o copia la semana anterior
            de un toque.
        </span>
    </div>
<?php endif; ?>

<!-- Rejilla de la semana -->
<div class="plan-grid" data-plan-grid>
    <?php foreach ($dates as $index => $date) : ?>
        <section class="plan-day<?= $date === $today ? ' plan-day--today' : '' ?>" data-plan-day="<?= e($date) ?>" role="tabpanel"
                 aria-label="<?= e($weekdays[$index]) ?> <?= e(format_date($date, 'd/m')) ?>">
            <h2 class="plan-day__title">
                <?= e($weekdays[$index]) ?> <?= e(date('j', (int) strtotime($date))) ?>
                <?php if ($date === $today) : ?><span class="plan-day__today">· hoy</span><?php endif; ?>
            </h2>

            <?php foreach ($mealTypes as $mealKey => $mealLabel) : ?>
                <?php $cell = $grid[$date][$mealKey] ?? []; ?>
                <div class="plan-cell" id="casilla-<?= e($date) ?>-<?= e($mealKey) ?>"
                     data-plan-cell data-date="<?= e($date) ?>" data-meal="<?= e($mealKey) ?>">
                    <div class="plan-cell__head">
                        <h3 class="plan-cell__title"><?= e($mealLabel) ?></h3>
                        <a class="nd-sq nd-sq--bg nd-sq--ink plan-cell__plus"
                           href="<?= e(url('/nutricion/plan-semanal') . '?semana=' . $monday . '&dia=' . $date . '&comida=' . $mealKey) ?>#anadir"
                           aria-label="Añadir a <?= e(mb_strtolower($mealLabel)) ?> del <?= e($weekdays[$index]) ?>"><?= icon('plus') ?></a>
                    </div>

                    <?php if ($cell === []) : ?>
                        <p class="plan-cell__empty">Sin nada previsto</p>
                    <?php else : ?>
                        <ul class="plan-cell__list">
                            <?php foreach ($cell as $slot) : ?>
                                <li class="plan-chip<?= $slot['sent_on'] !== null ? ' plan-chip--sent' : '' ?>"
                                    draggable="true" data-plan-slot="<?= e((string) $slot['id']) ?>">
                                    <span class="plan-chip__icon" aria-hidden="true">
                                        <?php if ($slot['recipe_id'] !== null) : ?>
                                            <?= icon('utensils') ?>
                                        <?php elseif ($slot['template_id'] !== null) : ?>
                                            <?= icon('bookmark') ?>
                                        <?php else : ?>
                                            <?= icon('salad') ?>
                                        <?php endif; ?>
                                    </span>
                                    <span class="plan-chip__body">
                                        <span class="plan-chip__name"><?= e($slot['label']) ?></span>
                                        <small class="plan-chip__meta">
                                            <?php if ($slot['servings'] !== null) : ?>
                                                <?= e(plural((float) $slot['servings'], 'ración', 'raciones', ((float) $slot['servings']) == floor((float) $slot['servings']) ? 0 : 2)) ?>
                                            <?php elseif ($slot['quantity_g'] !== null) : ?>
                                                <?= e(format_number((float) $slot['quantity_g'], 0)) ?> g
                                            <?php else : ?>
                                                plantilla
                                            <?php endif; ?>
                                            <?php if ($slot['sent_on'] !== null) : ?> · ya en el diario<?php endif; ?>
                                        </small>
                                    </span>

                                    <form method="post"
                                          action="<?= e(url('/nutricion/plan-semanal/casillas/' . $slot['id'] . '/borrar')) ?>"
                                          class="inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="nd-sq nd-sq--danger"
                                                aria-label="Quitar <?= e($slot['label']) ?> del plan"
                                                title="Quitar del plan"><?= icon('x') ?></button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</div>

<p class="field__hint plan-hint">
    <?= icon('info') ?>
    En un ordenador puedes arrastrar algo de una comida a otra. En el móvil, quítalo y añádelo con «+».
</p>

<!-- Añadir a una casilla -->
<section class="card food-picker npl-add" id="anadir">
    <h2 class="card__title"><?= icon('plus') ?> Añadir al plan</h2>
    <p class="card__note">
        Se añadirá a <strong><?= e($weekdays[(int) array_search($pickDate, $dates, true)] ?? '') ?>
        <?= e(format_date($pickDate, 'd/m')) ?> · <?= e(MealEntry::mealLabel($pickMeal)) ?></strong>.
        Cámbialo abajo si te has equivocado de casilla.
    </p>

    <form method="post" action="<?= e(url('/nutricion/plan-semanal/casillas')) ?>" class="target-form food-picker__form">
        <?= csrf_field() ?>

        <div class="field">
            <label for="plan_date">Día</label>
            <select id="plan_date" name="plan_date">
                <?php foreach ($dates as $index => $date) : ?>
                    <option value="<?= e($date) ?>" <?= $date === $pickDate ? 'selected' : '' ?>>
                        <?= e($weekdays[$index]) ?> <?= e(format_date($date, 'd/m')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="meal_type">Comida</label>
            <select id="meal_type" name="meal_type">
                <?php foreach ($mealTypes as $mealKey => $mealLabel) : ?>
                    <option value="<?= e($mealKey) ?>" <?= $mealKey === $pickMeal ? 'selected' : '' ?>>
                        <?= e($mealLabel) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field field--wide">
            <label for="plan_recipe">Receta</label>
            <select id="plan_recipe" name="recipe_id">
                <option value="">Ninguna</option>
                <?php foreach ($recipes as $recipe) : ?>
                    <option value="<?= e((string) $recipe['id']) ?>">
                        <?= e($recipe['name']) ?>
                        (<?= e(format_number(((float) $recipe['total_kcal']) / max(0.25, (float) $recipe['servings']), 0)) ?> kcal/ración)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="plan_servings">Raciones</label>
            <input type="number" id="plan_servings" name="servings" min="0.1" max="50" step="0.25"
                   inputmode="decimal" value="1">
        </div>

        <div class="field field--wide">
            <label for="plan_template">…o una plantilla de comida</label>
            <select id="plan_template" name="template_id">
                <option value="">Ninguna</option>
                <?php foreach ($templates as $template) : ?>
                    <option value="<?= e((string) $template['id']) ?>">
                        <?= e($template['name']) ?>
                        (<?= e(plural((int) $template['items_count'], 'alimento', 'alimentos')) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Alimento suelto: mismo buscador que el diario -->
        <div class="field field--wide">
            <label for="plan-search">…o busca un alimento</label>
            <input type="search" id="plan-search" class="food-search__input"
                   placeholder="Pollo, avena, 8410000000000…" autocomplete="off">
            <div class="food-search__results" hidden></div>
            <input type="hidden" name="food_id" value="" class="food-picker__id">
            <input type="text" class="food-picker__name mt-sm" readonly placeholder="Ningún alimento elegido"
                   aria-label="Alimento elegido">
        </div>

        <div class="field">
            <label for="plan_grams">Gramos del alimento</label>
            <input type="number" id="plan_grams" name="quantity_g" min="1" max="20000" step="1"
                   inputmode="numeric" value="100" class="food-picker__grams">
        </div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--primary btn--sm"><?= icon('plus') ?> Añadir al plan</button>
        </div>
    </form>

    <p class="field__hint">
        Elige solo una cosa: si marcas receta y plantilla a la vez, manda la receta.
        <?php if ($recipes === [] && $templates === []) : ?>
            Todavía no tienes recetas ni plantillas: créalas en
            <a href="<?= e(url('/nutricion/recetas')) ?>">Recetas</a> y
            <a href="<?= e(url('/nutricion/plantillas')) ?>">Plantillas</a>.
        <?php endif; ?>
    </p>
</section>

</div>

<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>
<script src="<?= e(asset('js/plan-semanal.js')) ?>" defer></script>

<?php
/**
 * Diario de comidas de un día.
 *
 * @var string $date
 * @var string $previousDate
 * @var string $nextDate
 * @var bool   $isToday
 * @var array<string, array{label:string, entries:array, totals:array}> $meals
 * @var array<string, float> $totals
 * @var array<string, int>   $targets
 * @var bool   $profileReady
 * @var array<int, array<string, mixed>> $frequentFoods
 * @var array<int, array<string, mixed>> $recipes
 * @var array<int, array<string, mixed>> $templates plantillas de comidas (MealTemplate::listForUser)
 * @var array<int, array{text:string, tone:string}> $advice avisos suaves de micronutrientes
 * @var string|null $suggestedMeal comida que toca a esta hora (null en un día pasado)
 * @var array<int, array<string, mixed>> $suggestions lo que sueles tomar en esa comida
 * @var array{ml:int, goal:int, percent:float, has_entries:bool} $water
 * @var bool $waterEditable
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <h1 class="page-title">Diario de comidas</h1>
        <p class="page-lead">Apunta lo que comes por comidas y compáralo con tu objetivo.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/semana')) ?>"><?= icon('chart') ?> Semana</a>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/alimentos')) ?>"><?= icon('search') ?> Alimentos</a>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/recetas')) ?>"><?= icon('utensils') ?> Recetas</a>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/plantillas')) ?>"><?= icon('bookmark') ?> Plantillas</a>
    </div>
</div>

<!-- Navegación por días -->
<nav class="day-nav" aria-label="Cambiar de día">
    <a class="btn btn--ghost btn--sm" href="<?= e(url('/nutricion') . '?fecha=' . $previousDate) ?>"
       aria-label="Día anterior">&larr;</a>

    <form method="get" action="<?= e(url('/nutricion')) ?>" class="day-nav__form">
        <label class="sr-only" for="fecha">Fecha</label>
        <input type="date" id="fecha" name="fecha" value="<?= e($date) ?>"
               max="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>">
        <button type="submit" class="btn btn--secondary btn--sm">Ir</button>
    </form>

    <a class="btn btn--ghost btn--sm" href="<?= e(url('/nutricion') . '?fecha=' . $nextDate) ?>"
       aria-label="Día siguiente">&rarr;</a>
</nav>

<p class="card__note day-nav__label">
    <?= e(format_date_long($date)) ?>
    <?php if ($isToday) : ?><span class="tag">hoy</span><?php endif; ?>
    <?php if (!$isToday) : ?>
        · <a href="<?= e(url('/nutricion')) ?>">Volver a hoy</a>
    <?php endif; ?>
</p>

<?php if (!$profileReady) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            No tienes calorías objetivo calculadas, así que no puedo mostrarte el progreso.
            <a href="<?= e(url('/perfil')) ?>">Completa tu perfil</a>.
        </span>
    </div>
<?php endif; ?>

<!-- Resumen del día -->
<section class="card">
    <h2 class="card__title">Resumen del día</h2>

    <?php
    $barTotals  = $totals;
    $barTargets = $targets;
    require VIEWS_PATH . '/partials/macro-bars.php';
    ?>

    <?php
    // Micronutrientes: discretos, debajo de los macros. Solo se enseñan
    // si hay algo apuntado; con el día vacío no dicen nada.
    $microSaturatedPct = NutrientAdvice::saturatedPercent($totals);
    $microMissing      = NutrientAdvice::missingCount($totals);
    ?>
    <?php if ((int) $totals['entries'] > 0) : ?>
        <ul class="micro-row">
            <li class="micro">
                <span class="micro__label">Fibra</span>
                <span class="micro__value"><?= e(format_number((float) $totals['fiber_g'], 1)) ?> g</span>
            </li>
            <li class="micro">
                <span class="micro__label">Azúcares</span>
                <span class="micro__value"><?= e(format_number((float) $totals['sugar_g'], 1)) ?> g</span>
            </li>
            <li class="micro">
                <span class="micro__label">Sal</span>
                <span class="micro__value"><?= e(format_number((float) $totals['salt_g'], 1)) ?> g</span>
            </li>
            <li class="micro">
                <span class="micro__label">Saturada</span>
                <span class="micro__value">
                    <?= e(format_number((float) $totals['saturated_fat_g'], 1)) ?> g
                    <?php if ($microSaturatedPct !== null) : ?>
                        <small><?= e(format_number($microSaturatedPct, 0)) ?> %</small>
                    <?php endif; ?>
                </span>
            </li>
        </ul>

        <?php foreach ($advice as $microNote) : ?>
            <p class="micro-note micro-note--<?= e($microNote['tone']) ?>">
                <?= icon('info') ?> <?= e($microNote['text']) ?>
            </p>
        <?php endforeach; ?>

        <?php if ($microMissing > 0) : ?>
            <p class="field__hint">
                <?= e(plural($microMissing, 'entrada no trae', 'entradas no traen')) ?> estos datos,
                así que la suma se queda corta.
            </p>
        <?php endif; ?>

        <p class="field__hint">
            Referencias generales de la OMS y la EFSA para una persona adulta sana
            (sal menos de 5 g, azúcares menos de 50 g, fibra 25 g y grasa saturada por debajo del 10 % de las calorías).
            No es consejo médico ni nutricional.
        </p>
    <?php endif; ?>

    <p class="card__note">
        <?= e(plural((int) $totals['entries'], 'entrada registrada', 'entradas registradas')) ?> ·
        <a href="<?= e(url('/nutricion/semana')) ?>">ver resumen semanal</a>
    </p>
</section>

<!-- Sueles tomar a esta hora -->
<?php if ($suggestedMeal !== null && $suggestions !== []) : ?>
    <section class="card suggest-card">
        <h2 class="card__title">Sueles tomar a esta hora</h2>
        <p class="card__note">
            Lo que más repites en <?= e(mb_strtolower(MealEntry::mealLabel($suggestedMeal))) ?>
            en los últimos 60 días, con tu cantidad habitual. Un toque y va al diario.
        </p>

        <div class="chip-row">
            <?php foreach ($suggestions as $suggestion) : ?>
                <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                    <input type="hidden" name="meal_type" value="<?= e($suggestedMeal) ?>">
                    <?php if ($suggestion['kind'] === 'recipe') : ?>
                        <input type="hidden" name="recipe_id" value="<?= e((string) $suggestion['id']) ?>">
                        <input type="hidden" name="servings" value="<?= e(number_value((float) $suggestion['quantity'], 2)) ?>">
                    <?php else : ?>
                        <input type="hidden" name="food_id" value="<?= e((string) $suggestion['id']) ?>">
                        <input type="hidden" name="quantity_g" value="<?= e(number_value((float) $suggestion['quantity'], 0)) ?>">
                    <?php endif; ?>
                    <button type="submit" class="chip chip--suggest"
                            title="Añadir a <?= e(mb_strtolower(MealEntry::mealLabel($suggestedMeal))) ?>">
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

<?php require VIEWS_PATH . '/partials/water-card.php'; ?>

<!-- Comidas -->
<?php foreach ($meals as $mealKey => $meal) : ?>
    <section class="card" id="comida-<?= e($mealKey) ?>">
        <div class="card__header">
            <div>
                <h2 class="card__title"><?= e($meal['label']) ?></h2>
                <span class="list__meta">
                    <?= e(format_number($meal['totals']['kcal'], 0)) ?> kcal
                    <?php if ($meal['entries'] !== []) : ?>
                        · P <?= e(format_number($meal['totals']['protein_g'], 0)) ?> g
                        · HC <?= e(format_number($meal['totals']['carbs_g'], 0)) ?> g
                        · G <?= e(format_number($meal['totals']['fat_g'], 0)) ?> g
                    <?php endif; ?>
                </span>
            </div>
            <a class="btn btn--secondary btn--sm"
               href="<?= e(url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $mealKey) ?>"
               title="Hacer una foto y que la IA estime las calorías">
                <?= icon('camera') ?> Foto
            </a>
        </div>

        <?php if ($meal['entries'] === []) : ?>
            <p class="empty-state empty-state--sm">Nada registrado todavía.</p>
        <?php else : ?>
            <ul class="list">
                <?php foreach ($meal['entries'] as $entry) : ?>
                    <?php
                    $isRecipe    = $entry['recipe_id'] !== null;
                    $hasQuantity = $isRecipe || $entry['quantity_g'] !== null;
                    $sourceTag   = match ((string) $entry['source']) {
                        'recipe'    => ['receta', 'tag--muted'],
                        'diet_plan' => ['plan', 'tag--info'],
                        'ai_photo'  => ['foto', 'tag--info'],
                        'ai_text'   => ['texto', 'tag--info'],
                        'quick'     => ['rápida', 'tag--muted'],
                        default     => null,
                    };
                    ?>
                    <?php /* experiencia: deslizar para borrar en el móvil. */ ?>
                    <li class="list__item list__item--stacked"
                        data-swipe-delete="form[action$='/borrar']">
                        <div>
                            <span class="list__title"><?= e($entry['label']) ?></span>
                            <?php if ($sourceTag !== null) : ?>
                                <span class="tag <?= e($sourceTag[1]) ?>"><?= e($sourceTag[0]) ?></span>
                            <?php endif; ?>

                            <p class="list__meta">
                                <?php if ($isRecipe) : ?>
                                    <?= e(plural((float) $entry['servings'], 'ración', 'raciones', ((float) $entry['servings']) == floor((float) $entry['servings']) ? 0 : 2)) ?>
                                <?php elseif ($entry['quantity_g'] !== null) : ?>
                                    <?= e(format_number((float) $entry['quantity_g'], 0)) ?> g
                                <?php endif; ?>
                                · <strong><?= e(format_number((float) $entry['kcal'], 0)) ?> kcal</strong>
                                · P <?= e(format_number((float) $entry['protein_g'], 1)) ?>
                                · HC <?= e(format_number((float) $entry['carbs_g'], 1)) ?>
                                · G <?= e(format_number((float) $entry['fat_g'], 1)) ?>
                            </p>
                        </div>

                        <div class="list__actions">
                            <?php if ($hasQuantity) : ?>
                            <form method="post" action="<?= e(url('/nutricion/comidas/' . $entry['id'])) ?>"
                                  class="qty-form">
                                <?= csrf_field() ?>
                                <label class="sr-only" for="qty-<?= e((string) $entry['id']) ?>">
                                    <?= $isRecipe ? 'Raciones' : 'Gramos' ?>
                                </label>
                                <input type="number" id="qty-<?= e((string) $entry['id']) ?>" name="quantity"
                                       min="0.1" max="<?= $isRecipe ? '50' : '20000' ?>"
                                       step="<?= $isRecipe ? '0.25' : '1' ?>"
                                       inputmode="decimal"
                                       value="<?= e(number_value($isRecipe ? (float) $entry['servings'] : (float) $entry['quantity_g'], $isRecipe ? 2 : 0)) ?>">
                                <button type="submit" class="btn btn--ghost btn--sm">Ajustar</button>
                            </form>
                            <?php endif; ?>

                            <a class="btn-link"
                               href="<?= e(url('/ia/alternativas') . '?comida=' . $entry['id']) ?>"
                               title="Pedirle alternativas al asistente">Cambiar</a>

                            <form method="post" action="<?= e(url('/nutricion/comidas/' . $entry['id'] . '/borrar')) ?>"
                                  class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger" aria-label="Quitar del diario" title="Quitar del diario"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Guardar esta comida como plantilla (solo lo que apunta a un alimento o receta) -->
            <?php
            $savable = count(array_filter(
                $meal['entries'],
                static fn (array $entry): bool => $entry['food_id'] !== null || $entry['recipe_id'] !== null
            ));
            $estimated = count($meal['entries']) - $savable;
            ?>
            <details class="tpl-save">
                <summary class="btn-link tpl-save__summary"><?= icon('bookmark') ?> Guardar como plantilla</summary>

                <?php if ($savable === 0) : ?>
                    <p class="field__hint tpl-save__body">
                        Aquí no hay nada que guardar: las entradas estimadas por foto, las rápidas y las de un plan
                        no tienen un alimento de la base detrás, y una plantilla necesita recalcular los macros al aplicarla.
                    </p>
                <?php else : ?>
                    <form method="post" action="<?= e(url('/nutricion/plantillas')) ?>" class="tpl-save__form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                        <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">

                        <div class="field tpl-save__name">
                            <label for="tpl-name-<?= e($mealKey) ?>">Nombre de la plantilla</label>
                            <input type="text" id="tpl-name-<?= e($mealKey) ?>" name="name" maxlength="120" required
                                   placeholder="<?= e($meal['label']) ?> de siempre">
                        </div>

                        <button type="submit" class="btn btn--secondary btn--sm">Guardar</button>

                        <p class="field__hint tpl-save__hint">
                            Se guardan <?= e(plural($savable, 'entrada', 'entradas')) ?> con sus cantidades.
                            <?php if ($estimated > 0) : ?>
                                <?= e(plural($estimated, 'entrada estimada (foto, rápida o plan) se queda fuera', 'entradas estimadas (foto, rápida o plan) se quedan fuera')) ?>: no tienen alimento asociado.
                            <?php endif; ?>
                        </p>
                    </form>
                <?php endif; ?>
            </details>
        <?php endif; ?>

        <!-- Añadir a esta comida -->
        <details class="mt-md food-picker" data-meal="<?= e($mealKey) ?>">
            <summary class="details-summary details-summary--sm">Añadir a <?= e(mb_strtolower($meal['label'])) ?></summary>

            <!-- Buscador (se activa con JavaScript; sin él, el enlace de abajo) -->
            <div class="field mt-md">
                <label for="search-<?= e($mealKey) ?>">Buscar alimento</label>
                <div class="food-search__row">
                    <input type="search" id="search-<?= e($mealKey) ?>" class="food-search__input"
                           placeholder="Pollo, avena, 8410000000000…" autocomplete="off">
                    <!-- Solo aparece con JavaScript y cámara: lo destapa barcode-scanner.js -->
                    <button type="button" class="btn btn--secondary btn--sm" hidden
                            data-barcode-scan data-scan-target="search-<?= e($mealKey) ?>" data-scan-action="search"
                            title="Escanear un código de barras con la cámara">
                        <?= icon('barcode') ?> Escanear
                    </button>
                </div>
                <div class="scanner" data-scanner-panel hidden></div>
                <p class="field__hint">
                    Busca primero en la base local; si no encuentra nada, consulta Open Food Facts.
                    También puedes escribir un código de barras.
                </p>
            </div>

            <div class="food-search__results" hidden></div>

            <!-- Formulario real: es el que envía los datos, con o sin JS -->
            <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="target-form food-picker__form">
                <?= csrf_field() ?>
                <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                <input type="hidden" name="food_id" value="" class="food-picker__id">

                <div class="field field--wide">
                    <label for="chosen-<?= e($mealKey) ?>">Alimento elegido</label>
                    <input type="text" id="chosen-<?= e($mealKey) ?>" class="food-picker__name"
                           readonly placeholder="Ninguno todavía">
                </div>

                <div class="field">
                    <label for="grams-<?= e($mealKey) ?>">Gramos</label>
                    <input type="number" id="grams-<?= e($mealKey) ?>" name="quantity_g"
                           min="1" max="20000" step="1" inputmode="numeric" value="100"
                           class="food-picker__grams">
                </div>

                <div class="field field--actions">
                    <button type="submit" class="btn btn--primary btn--sm">Añadir</button>
                </div>
            </form>

            <!-- Tus plantillas: cada chip vuelca la plantilla entera a esta comida -->
            <p class="field__hint mt-md">
                Tus plantillas
                · <a href="<?= e(url('/nutricion/plantillas')) ?>">gestionar</a>
                <?php if (($templates ?? []) === []) : ?>
                    · guarda una comida con «Guardar como plantilla» y aparecerá aquí.
                <?php endif; ?>
            </p>
            <?php if (($templates ?? []) !== []) : ?>
                <div class="chip-row">
                    <?php foreach ($templates as $template) : ?>
                        <form method="post" action="<?= e(url('/nutricion/plantillas/' . $template['id'] . '/aplicar')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                            <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                            <button type="submit" class="chip chip--template"
                                    title="Añadir «<?= e($template['name']) ?>» a <?= e(mb_strtolower($meal['label'])) ?>">
                                <?= icon('bookmark') ?> <?= e($template['name']) ?>
                                <small>
                                    <?= e(plural((int) $template['items_count'], 'alimento', 'alimentos')) ?>
                                    · ~<?= e(format_number((float) $template['kcal_estimate'], 0)) ?> kcal
                                </small>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Alimentos frecuentes -->
            <?php if ($frequentFoods !== []) : ?>
                <p class="field__hint mt-md">Los que más usas:</p>
                <div class="chip-row">
                    <?php foreach ($frequentFoods as $food) : ?>
                        <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                            <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                            <input type="hidden" name="food_id" value="<?= e((string) $food['id']) ?>">
                            <input type="hidden" name="quantity_g" value="<?= e((string) ($food['serving_g'] ?: 100)) ?>">
                            <button type="submit" class="chip">
                                <?= e($food['name']) ?>
                                <small><?= e((string) ($food['serving_g'] ?: 100)) ?> g</small>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Recetas -->
            <?php if ($recipes !== []) : ?>
                <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="target-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                    <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">

                    <div class="field field--wide">
                        <label for="recipe-<?= e($mealKey) ?>">Mis recetas (raciones con decimales, p. ej. 1,5)</label>
                        <select id="recipe-<?= e($mealKey) ?>" name="recipe_id">
                            <option value="">Elige una…</option>
                            <?php foreach ($recipes as $recipe) : ?>
                                <option value="<?= e((string) $recipe['id']) ?>">
                                    <?= e($recipe['name']) ?>
                                    (<?= e(format_number(((float) $recipe['total_kcal']) / max(0.25, (float) $recipe['servings']), 0)) ?> kcal/ración)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="servings-<?= e($mealKey) ?>">Raciones</label>
                        <input type="number" id="servings-<?= e($mealKey) ?>" name="servings"
                               min="0.1" max="50" step="0.1" inputmode="decimal" value="1">
                    </div>

                    <div class="field field--actions">
                        <button type="submit" class="btn btn--secondary btn--sm">Añadir receta</button>
                    </div>
                </form>
            <?php endif; ?>

            <!-- Entrada rápida: cuando ya sabes las calorías y no quieres buscar -->
            <details class="mt-md quick-entry">
                <summary class="details-summary details-summary--sm">Entrada rápida: apuntar calorías a mano</summary>

                <form method="post" action="<?= e(url('/nutricion/comidas/estimada')) ?>" class="target-form" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                    <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                    <input type="hidden" name="source" value="quick">

                    <div class="field field--wide">
                        <label for="quick-name-<?= e($mealKey) ?>">Qué has comido</label>
                        <input type="text" id="quick-name-<?= e($mealKey) ?>" name="items[0][name]"
                               maxlength="180" required placeholder="Menú del día, un trozo de tarta…">
                    </div>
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
                    <div class="field field--actions">
                        <button type="submit" class="btn btn--secondary btn--sm">Apuntar</button>
                    </div>
                </form>
            </details>

            <p class="field__hint mt-md">
                ¿No lo encuentras?
                <a href="<?= e(url('/nutricion/alimentos')) ?>">Búscalo o créalo en la sección de alimentos</a>,
                <a href="<?= e(url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $mealKey) ?>">hazle una foto</a>
                o <a href="<?= e(url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $mealKey) ?>#texto">descríbelo con palabras</a>.
            </p>
        </details>
    </section>
<?php endforeach; ?>

<!-- Copiar otro día -->
<section class="card">
    <h2 class="card__title">Repetir un menú</h2>

    <form method="post" action="<?= e(url('/nutricion/copiar')) ?>" class="target-form">
        <?= csrf_field() ?>
        <input type="hidden" name="entry_date" value="<?= e($date) ?>">

        <div class="field field--wide">
            <label for="from_date">Copiar todas las comidas de este día</label>
            <input type="date" id="from_date" name="from_date"
                   value="<?= e($previousDate) ?>" max="<?= e(today()) ?>">
        </div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--secondary btn--sm">Copiar a <?= e(format_date($date)) ?></button>
        </div>
    </form>
</section>

<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>
<script src="<?= e(asset('js/barcode-scanner.js')) ?>" defer></script>
<script src="<?= e(asset('js/agua.js')) ?>" defer></script>
<script src="<?= e(asset('js/gestos.js')) ?>" defer></script>

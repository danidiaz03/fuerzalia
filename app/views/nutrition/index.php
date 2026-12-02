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
 * @var array{days: array<int, array<string, mixed>>, prevWeek: string, nextWeek: ?string} $dayStrip
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <h1 class="page-title">Diario de comidas</h1>
    </div>
    <?php // Lo secundario, en una sola fila que se desliza en el móvil. ?>
    <div class="page-head__actions subnav">
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/plan-semanal')) ?>"><?= icon('calendar') ?> Plan semanal</a>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/semana')) ?>"><?= icon('chart') ?> Semana</a>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/alimentos')) ?>"><?= icon('search') ?> Alimentos</a>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/recetas')) ?>"><?= icon('utensils') ?> Recetas</a>
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/plantillas')) ?>"><?= icon('bookmark') ?> Plantillas</a>
    </div>
</div>

<!-- Navegación por días: la semana en una tira de siete botones, cada uno
     con un anillo de las calorías que apuntaste. Deslizar de lado sigue
     cambiando de día (gestos.js) y el calendario lleva a cualquier fecha. -->
<?php // data-swipe-nav: en el móvil, deslizar de lado cambia de día (gestos.js). ?>
<nav class="day-strip" aria-label="Cambiar de día" data-swipe-nav
     data-swipe-prev="<?= e(url('/nutricion') . '?fecha=' . $previousDate) ?>"
     data-swipe-next="<?= e(url('/nutricion') . '?fecha=' . $nextDate) ?>">
    <div class="day-strip__head">
        <p class="day-strip__title">
            <?php // Sin el año si es el de ahora: cabe en una línea en el móvil. ?>
            <?= e(ucfirst(str_replace(' de ' . date('Y'), '', format_date_long($date)))) ?>
            <?php if ($isToday) : ?><span class="tag">hoy</span><?php endif; ?>
        </p>
        <div class="day-strip__tools">
            <?php if (!$isToday) : ?>
                <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion')) ?>"><?= icon('arrow-left') ?> Hoy</a>
            <?php endif; ?>
            <form method="get" action="<?= e(url('/nutricion')) ?>" class="day-strip__picker" data-date-picker>
                <label class="icon-btn" for="fecha" title="Elegir otra fecha">
                    <?= icon('calendar') ?><span class="sr-only">Elegir otra fecha</span>
                </label>
                <input type="date" id="fecha" name="fecha" value="<?= e($date) ?>"
                       max="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>" data-autosubmit>
                <button type="submit" class="btn btn--secondary btn--sm" data-autosubmit-button>Ir</button>
            </form>
        </div>
    </div>
    <div class="day-strip__row">
        <a class="day-strip__arrow" href="<?= e(url('/nutricion') . '?fecha=' . $dayStrip['prevWeek']) ?>"
           aria-label="Semana anterior"><?= icon('chevron-left') ?></a>
        <ol class="day-strip__days">
            <?php foreach ($dayStrip['days'] as $stripDay) : ?>
                <?php
                $stripClass = 'day-strip__day'
                    . ($stripDay['selected'] ? ' is-selected' : '')
                    . ($stripDay['today'] ? ' is-today' : '')
                    . ($stripDay['kcal'] > 0 ? ' has-food' : '');
                $stripLabel = format_date_long((string) $stripDay['date'])
                    . ($stripDay['kcal'] > 0 ? ', ' . format_number($stripDay['kcal'], 0) . ' kcal' : ', sin comidas');
                ?>
                <li>
                    <?php if ($stripDay['disabled']) : ?>
                        <span class="<?= e($stripClass) ?> is-disabled" aria-hidden="true">
                            <span class="day-strip__letter"><?= e($stripDay['letter']) ?></span>
                            <span class="day-strip__ring"><span><?= e((string) $stripDay['number']) ?></span></span>
                        </span>
                    <?php else : ?>
                        <a class="<?= e($stripClass) ?>" href="<?= e(url('/nutricion') . '?fecha=' . $stripDay['date']) ?>"
                           style="--pct: <?= e((string) $stripDay['pct']) ?>"
                           aria-label="<?= e($stripLabel) ?>"<?= $stripDay['selected'] ? ' aria-current="date"' : '' ?>>
                            <span class="day-strip__letter" aria-hidden="true"><?= e($stripDay['letter']) ?></span>
                            <span class="day-strip__ring" aria-hidden="true"><span><?= e((string) $stripDay['number']) ?></span></span>
                        </a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php if ($dayStrip['nextWeek'] !== null) : ?>
            <a class="day-strip__arrow" href="<?= e(url('/nutricion') . '?fecha=' . $dayStrip['nextWeek']) ?>"
               aria-label="Semana siguiente"><?= icon('chevron-right') ?></a>
        <?php else : ?>
            <span class="day-strip__arrow is-disabled" aria-hidden="true"><?= icon('chevron-right') ?></span>
        <?php endif; ?>
    </div>
    <p class="day-nav__hint">Toca un día o desliza de lado para cambiar.</p>
</nav>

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

    // comer-mejor: con el presupuesto semanal, el objetivo del día no es
    // el fijo del perfil sino el que toca según lo comido estos días.
    if (($budget ?? null) !== null) {
        $barTargets['kcal'] = (int) $budget['day_target'];
    }

    require VIEWS_PATH . '/partials/macro-bars.php';
    ?>

    <?php if (($budget ?? null) !== null) : ?>
        <?php // La frase a la vista; el cálculo, plegado para quien lo quiera. ?>
        <details class="budget-line budget-line--fold">
            <summary>
                <?= icon('target') ?>
                <strong><?= e($budget['sentence']) ?></strong>
                <span class="budget-line__why">¿Por qué?</span>
            </summary>
            <small>
                Cuentas las calorías por semana, no por día: tienes <?= e(format_number((float) $budget['budget'], 0)) ?> kcal
                de lunes a domingo. Hoy te tocan <?= e(format_number((float) $budget['day_target'], 0)) ?> kcal
                <?php if ($budget['adjusted']) : ?>(en vez de <?= e(format_number((float) $budget['base_target'], 0)) ?>,
                    por lo que comiste los días anteriores)<?php endif; ?>.
                <a href="<?= e(url('/perfil')) ?>#objetivo-semanal">Cambiar</a>
            </small>
        </details>
    <?php endif; ?>

    <?php
    // Micronutrientes: discretos, debajo de los macros. Solo se enseñan
    // si hay algo apuntado; con el día vacío no dicen nada.
    $microSaturatedPct = NutrientAdvice::saturatedPercent($totals);
    $microMissing      = NutrientAdvice::missingCount($totals);
    ?>
    <?php if ((int) $totals['entries'] > 0) : ?>
        <details class="micro-details">
        <summary class="details-summary details-summary--sm">Fibra, azúcares, sal y grasa saturada</summary>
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
        </details>

        <?php foreach ($advice as $microNote) : ?>
            <p class="micro-note micro-note--<?= e($microNote['tone']) ?>">
                <?= icon('info') ?> <?= e($microNote['text']) ?>
            </p>
        <?php endforeach; ?>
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

<!-- Comidas -->
<?php foreach ($meals as $mealKey => $meal) : ?>
    <section class="card" id="comida-<?= e($mealKey) ?>">
        <div class="card__header">
            <div>
                <h2 class="card__title"><?= e($meal['label']) ?></h2>
                <span class="list__meta">
                    <strong><?= e(format_number($meal['totals']['kcal'], 0)) ?> kcal</strong>
                    <?php if ($meal['entries'] !== []) : ?>
                        · <?= e(format_number($meal['totals']['protein_g'], 0)) ?> g de proteína
                    <?php endif; ?>
                </span>
            </div>
            <a class="btn btn--secondary btn--sm"
               href="<?= e(url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $mealKey) ?>"
               title="Hacer una foto y que la IA estime las calorías">
                <?= icon('camera') ?> Foto
            </a>
        </div>

        <?php // Vacía: sin recuadro de «nada registrado»; el botón de añadir
              // que va justo debajo ya lo dice todo. ?>
        <?php if ($meal['entries'] !== []) : ?>
            <ul class="food-entries">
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
                        'estimate'  => ['estimación', 'tag--info'],
                        default     => null,
                    };
                    // comer-mejor: lo planificado se ve pero no cuenta.
                    $isPlanned = (string) ($entry['status'] ?? 'logged') === 'planned';
                    ?>
                    <?php
                    // Cantidad en palabras: «1 huevo M (55 g)», «2 raciones» o «150 g».
                    if (!empty($entry['portion_label'])) {
                        $entryQty = FoodPortion::describe((string) $entry['portion_label'], (float) $entry['portion_units'])
                            . ' (' . format_number((float) $entry['quantity_g'], 0) . ' g)';
                    } elseif ($isRecipe) {
                        $entryQty = plural((float) $entry['servings'], 'ración', 'raciones', ((float) $entry['servings']) == floor((float) $entry['servings']) ? 0 : 2);
                    } elseif ($entry['quantity_g'] !== null) {
                        $entryQty = format_number((float) $entry['quantity_g'], 0) . ' g';
                    } else {
                        $entryQty = '';
                    }
                    ?>
                    <?php /* Una fila limpia (nombre, cantidad, kcal); al tocarla se abren
                             los macros y las opciones. Se puede borrar deslizando. */ ?>
                    <li class="food-entry<?= $isPlanned ? ' food-entry--planned' : '' ?>"
                        data-swipe-delete="form[action$='/borrar']">
                        <details class="food-entry__details">
                            <summary class="food-entry__row">
                                <span class="food-entry__main">
                                    <span class="food-entry__name"><?= e($entry['label']) ?></span>
                                    <span class="food-entry__sub">
                                        <?= e($entryQty) ?>
                                        <?php if ($sourceTag !== null) : ?>
                                            <span class="tag <?= e($sourceTag[1]) ?>"><?= e($sourceTag[0]) ?></span>
                                        <?php endif; ?>
                                        <?php if ($isPlanned) : ?>
                                            <span class="tag tag--planned">planificado</span>
                                        <?php endif; ?>
                                    </span>
                                </span>
                                <span class="food-entry__kcal"><strong><?= e(format_number((float) $entry['kcal'], 0)) ?></strong> kcal</span>
                                <span class="food-entry__chevron" aria-hidden="true"><?= icon('chevron') ?></span>
                            </summary>

                            <div class="food-entry__edit">
                                <p class="food-entry__macros">
                                    <?= e(format_number((float) $entry['protein_g'], 0)) ?> g de proteína ·
                                    <?= e(format_number((float) $entry['carbs_g'], 0)) ?> g de hidratos ·
                                    <?= e(format_number((float) $entry['fat_g'], 0)) ?> g de grasa
                                </p>

                                <div class="food-entry__actions">
                                    <?php if ($hasQuantity) : ?>
                                    <form method="post" action="<?= e(url('/nutricion/comidas/' . $entry['id'])) ?>"
                                          class="qty-form">
                                        <?= csrf_field() ?>
                                        <label for="qty-<?= e((string) $entry['id']) ?>">
                                            <?= $isRecipe ? 'Raciones' : 'Gramos' ?>
                                        </label>
                                        <input type="number" id="qty-<?= e((string) $entry['id']) ?>" name="quantity"
                                               min="0.1" max="<?= $isRecipe ? '50' : '20000' ?>"
                                               step="<?= $isRecipe ? '0.25' : '1' ?>"
                                               inputmode="decimal"
                                               value="<?= e(number_value($isRecipe ? (float) $entry['servings'] : (float) $entry['quantity_g'], $isRecipe ? 2 : 0)) ?>">
                                        <button type="submit" class="btn btn--secondary btn--sm"><?= icon('check') ?> Guardar</button>
                                    </form>
                                    <?php endif; ?>

                                    <a class="btn btn--ghost btn--sm"
                                       href="<?= e(url('/ia/alternativas') . '?comida=' . $entry['id']) ?>"
                                       title="Pedirle al asistente algo parecido que encaje mejor"><?= icon('repeat') ?> Algo parecido</a>

                                    <form method="post" action="<?= e(url('/nutricion/comidas/' . $entry['id'] . '/borrar')) ?>"
                                          class="inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn--ghost btn--sm btn--danger-text"><?= icon('trash') ?> Quitar</button>
                                    </form>
                                </div>
                            </div>
                        </details>

                        <?php if ($isPlanned) : ?>
                            <form method="post"
                                  action="<?= e(url('/nutricion/comidas/' . $entry['id'] . '/comido')) ?>"
                                  class="inline-form food-entry__eaten">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--primary btn--sm">
                                    <?= icon('check') ?> Lo he comido
                                </button>
                            </form>
                        <?php endif; ?>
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
        <?php // En el móvil se abre como panel inferior (.sheet, app.js); en
              // escritorio se despliega dentro de la página, como siempre. ?>
        <details class="mt-md food-picker sheet" data-meal="<?= e($mealKey) ?>">
            <summary class="sheet__trigger btn btn--secondary"><?= icon('plus') ?> Añadir a <?= e(mb_strtolower($meal['label'])) ?></summary>

            <div class="sheet__panel" role="dialog" aria-label="Añadir a <?= e(mb_strtolower($meal['label'])) ?>">
            <div class="sheet__head">
                <h3 class="sheet__title">Añadir a <?= e(mb_strtolower($meal['label'])) ?></h3>
                <button type="button" class="icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
            </div>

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
                    Escribe un alimento o una marca, o escanea el código de barras del paquete.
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

                <!-- comer-mejor: cantidad en gramos o en porciones reales.
                     Sin JavaScript solo se ven los gramos, que es lo que
                     siempre ha funcionado; con él aparece el selector de
                     porciones del alimento elegido. -->
                <div class="field">
                    <label for="grams-<?= e($mealKey) ?>">Gramos</label>
                    <input type="number" id="grams-<?= e($mealKey) ?>" name="quantity_g"
                           min="1" max="20000" step="1" inputmode="numeric" value="100"
                           class="food-picker__grams">
                </div>

                <?php /* Cantidades de un toque y lo que vas a sumar: los pone
                         nutrition.js al elegir un alimento. */ ?>
                <div class="field field--wide gram-chips" data-gram-chips hidden></div>
                <p class="field--wide food-preview" data-food-preview aria-live="polite" hidden></p>

                <div class="field field--wide portion-box" data-portion-box hidden>
                    <span class="portion-box__label">Cantidad en</span>
                    <div class="portion-box__modes" role="group" aria-label="Unidad de la cantidad">
                        <button type="button" class="btn btn--ghost btn--sm is-active" data-portion-mode="grams">
                            <?= icon('scale') ?> Gramos
                        </button>
                        <button type="button" class="btn btn--ghost btn--sm" data-portion-mode="portion">
                            <?= icon('utensils') ?> Porción
                        </button>
                    </div>

                    <div class="portion-box__picker" data-portion-picker hidden>
                        <label class="sr-only" for="portion-<?= e($mealKey) ?>">Porción</label>
                        <select id="portion-<?= e($mealKey) ?>" name="portion_id" data-portion-select>
                            <option value="">Elige una porción</option>
                        </select>

                        <div class="portion-box__mult" role="group" aria-label="Cuántas porciones">
                            <?php foreach (FoodPortion::MULTIPLIERS as $multiplier) : ?>
                                <button type="button" class="btn btn--ghost btn--sm"
                                        data-portion-mult="<?= e(number_value($multiplier, 2)) ?>">
                                    ×<?= e(format_number($multiplier, $multiplier == floor($multiplier) ? 0 : 1)) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <label class="sr-only" for="portion-units-<?= e($mealKey) ?>">Cuántas porciones</label>
                        <input type="number" id="portion-units-<?= e($mealKey) ?>" name="portion_units"
                               min="0.1" max="100" step="0.5" inputmode="decimal" value="1"
                               data-portion-units>
                        <p class="field__hint" data-portion-hint></p>
                    </div>
                </div>

                <div class="field field--actions field--wide">
                    <button type="submit" class="btn btn--primary btn--block add-food-btn">
                        <?= icon('plus') ?> <span data-add-label>Añadir</span>
                    </button>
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
                        <label for="recipe-<?= e($mealKey) ?>">Mis recetas</label>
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

            <!-- comer-mejor: comida estimada de restaurante, con un solo número -->
            <details class="mt-md quick-entry">
                <summary class="details-summary details-summary--sm">Comí fuera: apuntarlo a ojo</summary>

                <p class="field__hint">
                    Para un plato de restaurante que no vas a desglosar. Pon las calorías que calcules
                    (y la proteína si la sabes) y queda marcado como «estimación», para que luego sepas
                    que esa cifra era aproximada.
                </p>

                <form method="post" action="<?= e(url('/nutricion/estimacion')) ?>" class="target-form" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                    <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">

                    <div class="field field--wide">
                        <label for="est-name-<?= e($mealKey) ?>">Qué era</label>
                        <input type="text" id="est-name-<?= e($mealKey) ?>" name="label" maxlength="180"
                               placeholder="Menú del bar, arroz del domingo…">
                    </div>
                    <div class="field">
                        <label for="est-kcal-<?= e($mealKey) ?>">kcal aproximadas</label>
                        <input type="number" id="est-kcal-<?= e($mealKey) ?>" name="kcal"
                               min="1" max="99999" step="10" inputmode="numeric" required placeholder="800">
                    </div>
                    <div class="field">
                        <label for="est-p-<?= e($mealKey) ?>">Proteína (g, opcional)</label>
                        <input type="number" id="est-p-<?= e($mealKey) ?>" name="protein_g"
                               min="0" max="9999" step="1" inputmode="decimal" placeholder="—">
                    </div>
                    <div class="field field--actions">
                        <button type="submit" class="btn btn--secondary btn--sm"><?= icon('plus') ?> Apuntar estimación</button>
                    </div>
                </form>
            </details>

            <p class="field__hint mt-md">
                ¿No lo encuentras?
                <a href="<?= e(url('/nutricion/alimentos')) ?>">Búscalo o créalo en la sección de alimentos</a>,
                <a href="<?= e(url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $mealKey) ?>">hazle una foto</a>
                o <a href="<?= e(url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $mealKey) ?>#texto">descríbelo con palabras</a>.
            </p>
            </div>
        </details>
    </section>
<?php endforeach; ?>

<?php // El agua, después de las comidas: lo principal del diario va primero. ?>
<?php require VIEWS_PATH . '/partials/water-card.php'; ?>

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

<!-- ============================================================ -->
<!-- comer-mejor: cafeína y alcohol                               -->
<!-- ============================================================ -->
<section class="card" id="estimulantes">
    <div class="card__header">
        <div>
            <h2 class="card__title"><?= icon('bolt') ?> Cafeína y alcohol</h2>
            <span class="list__meta">
                <?= e(format_number((float) $stimulants['caffeine_mg'], 0)) ?> mg de cafeína
                · <?= e(format_number((float) $stimulants['alcohol_g'], 0)) ?> g de alcohol
                <?php if ((float) $stimulants['kcal'] > 0) : ?>
                    · <?= e(format_number((float) $stimulants['kcal'], 0)) ?> kcal ya contadas arriba
                <?php endif; ?>
            </span>
        </div>
    </div>

    <p class="card__note">
        Un toque para apuntar lo que has tomado. Lo del alcohol suma calorías al día
        (7 kcal por gramo); lo de la cafeína no, solo se apunta por el sueño.
    </p>

    <p class="field__hint">Con cafeína</p>
    <div class="chip-row">
        <?php foreach (StimulantLog::CAFFEINE_PRESETS as $presetKey => $preset) : ?>
            <form method="post" action="<?= e(url('/nutricion/estimulantes')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="log_date" value="<?= e($date) ?>">
                <input type="hidden" name="kind" value="caffeine">
                <input type="hidden" name="preset" value="<?= e($presetKey) ?>">
                <button type="submit" class="chip">
                    <?= icon('plus') ?> <?= e($preset['label']) ?>
                    <small><?= e((string) $preset['mg']) ?> mg</small>
                </button>
            </form>
        <?php endforeach; ?>
    </div>

    <p class="field__hint mt-md">Con alcohol</p>
    <div class="chip-row">
        <?php foreach (StimulantLog::ALCOHOL_PRESETS as $presetKey => $preset) : ?>
            <form method="post" action="<?= e(url('/nutricion/estimulantes')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="log_date" value="<?= e($date) ?>">
                <input type="hidden" name="kind" value="alcohol">
                <input type="hidden" name="preset" value="<?= e($presetKey) ?>">
                <button type="submit" class="chip">
                    <?= icon('plus') ?> <?= e($preset['label']) ?>
                    <small><?= e(format_number((float) $preset['alcohol_g'], 0)) ?> g · <?= e((string) $preset['kcal']) ?> kcal</small>
                </button>
            </form>
        <?php endforeach; ?>
    </div>

    <?php if ($stimulants['rows'] !== []) : ?>
        <ul class="list mt-md">
            <?php foreach ($stimulants['rows'] as $log) : ?>
                <li class="list__item">
                    <div>
                        <span class="list__title"><?= e($log['label']) ?></span>
                        <p class="list__meta">
                            <?= e(date('H:i', (int) strtotime((string) $log['logged_at']))) ?>
                            · <?= e(format_number((float) $log['amount'], 0)) ?> <?= e($log['unit']) ?>
                            <?php if ((float) $log['kcal'] > 0) : ?>
                                · <?= e(format_number((float) $log['kcal'], 0)) ?> kcal
                            <?php endif; ?>
                        </p>
                    </div>
                    <form method="post" action="<?= e(url('/nutricion/estimulantes/' . $log['id'] . '/borrar')) ?>"
                          class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-link btn-link--danger"
                                aria-label="Borrar <?= e($log['label']) ?>" title="Borrar"><?= icon('trash') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php foreach (StimulantLog::notesFor($stimulants) as $note) : ?>
        <p class="micro-note micro-note--<?= e($note['tone']) ?>">
            <?= icon('info') ?> <?= e($note['text']) ?>
            <small><?= e($note['source']) ?></small>
        </p>
    <?php endforeach; ?>

    <details class="mt-md">
        <summary class="details-summary details-summary--sm">Otra cantidad</summary>
        <form method="post" action="<?= e(url('/nutricion/estimulantes')) ?>" class="target-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="log_date" value="<?= e($date) ?>">

            <div class="field">
                <label for="stim-kind">Qué es</label>
                <select id="stim-kind" name="kind">
                    <option value="caffeine">Cafeína (mg)</option>
                    <option value="alcohol">Alcohol (g)</option>
                </select>
            </div>
            <div class="field field--wide">
                <label for="stim-label">Nombre</label>
                <input type="text" id="stim-label" name="label" maxlength="60" placeholder="Café de la máquina">
            </div>
            <div class="field">
                <label for="stim-amount">Cantidad</label>
                <input type="number" id="stim-amount" name="amount" min="1" max="2000" step="1"
                       inputmode="decimal" required placeholder="90">
            </div>
            <div class="field">
                <label for="stim-kcal">kcal (solo alcohol)</label>
                <input type="number" id="stim-kcal" name="kcal" min="0" max="5000" step="1"
                       inputmode="numeric" placeholder="se calcula solo">
            </div>
            <div class="field field--actions">
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('plus') ?> Apuntar</button>
            </div>
        </form>
    </details>
</section>

<?php if (($planned ?? 0) > 0) : ?>
    <!-- comer-mejor: quitar de golpe lo planificado que al final no se comió -->
    <section class="card">
        <h2 class="card__title"><?= icon('calendar') ?> Lo que tenías planificado</h2>
        <p class="card__note">
            Quedan <?= e(plural((int) $planned, 'comida planificada', 'comidas planificadas')) ?> sin confirmar.
            Confírmalas con «Lo he comido» o quítalas todas si al final comiste otra cosa.
        </p>
        <div class="actions-row">
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/plan-semanal')) ?>">
                <?= icon('calendar') ?> Ver el plan de la semana
            </a>
            <form method="post" action="<?= e(url('/nutricion/planificadas/borrar')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                <button type="submit" class="btn btn--ghost btn--sm"><?= icon('trash') ?> Quitar lo planificado</button>
            </form>
        </div>
    </section>
<?php endif; ?>

<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>
<script src="<?= e(asset('js/barcode-scanner.js')) ?>" defer></script>
<script src="<?= e(asset('js/agua.js')) ?>" defer></script>
<script src="<?= e(asset('js/gestos.js')) ?>" defer></script>
<script src="<?= e(asset('js/porciones.js')) ?>" defer></script>

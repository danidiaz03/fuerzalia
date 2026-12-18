<?php
/**
 * Listado de recetas y buscador por los ingredientes que tienes en casa.
 *
 * @var array<int, array<string, mixed>> $recipes
 * @var array<int, string>               $ingredients lo que el usuario ha escrito
 * @var array<int, array<string, mixed>> $matches     recetas propias que más encajan
 * @var array<int, array<string, mixed>>|null $ideas  propuestas de la IA (una sola vez)
 * @var string $goal        objetivo del perfil
 * @var bool   $aiAvailable
 * @var string|null $aiReason
 * @var array{used:int, limit:int, left:int} $aiQuota
 * @var array<string, string> $mealTypes
 * @var string $today
 * @var string $defaultMeal
 */
$fridgeText = implode(', ', $ingredients);
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Comida') ?>
        <h1 class="page-title">Recetas</h1>
    </div>
</div>

<div class="nrc">
    <p class="ntp-lead">Una receta junta varios alimentos y calcula cada ración. Luego la añades al diario de una vez.</p>

    <details class="sheet nd-sheet nrc-new" <?= has_error('name') || has_error('servings') ? 'open' : '' ?>>
        <summary class="sheet__trigger btn btn--primary btn--block"><?= icon('plus') ?> Nueva receta</summary>
        <div class="sheet__panel" role="dialog" aria-label="Nueva receta">
            <div class="sheet__head nd-sheet__head">
                <h2 class="sheet__title">Nueva receta</h2>
                <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
            </div>
            <form method="post" action="<?= e(url('/nutricion/recetas')) ?>" class="nd-form" novalidate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="name">Nombre</label>
                    <input type="text" id="name" name="name" maxlength="180" required enterkeyhint="next"
                           placeholder="Tuppers de pollo con arroz"
                           value="<?= e(old('name')) ?>"
                           class="<?= has_error('name') ? 'has-error' : '' ?>">
                    <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="servings">¿Cuántas raciones salen?</label>
                    <input type="number" id="servings" name="servings" min="0.25" max="99" step="0.25" required inputmode="decimal"
                           value="<?= e(old('servings', '4')) ?>"
                           class="<?= has_error('servings') ? 'has-error' : '' ?>">
                    <?php if (has_error('servings')) : ?><p class="field__error"><?= e(error_for('servings')) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="instructions">Cómo se hace (opcional)</label>
                    <textarea id="instructions" name="instructions" rows="3" maxlength="5000"><?= e(old('instructions')) ?></textarea>
                </div>
                <button type="submit" class="btn btn--primary btn--block">Crear y añadir ingredientes</button>
            </form>
        </div>
    </details>

    <section class="nfo-block" aria-labelledby="nrc-saved">
        <h2 class="nd-h2" id="nrc-saved">Tus recetas</h2>
        <?php if ($recipes === []) : ?>
            <p class="nfo-empty">Todavía no tienes recetas.</p>
        <?php else : ?>
            <ul class="nd-list nd-list--card">
                <?php foreach ($recipes as $recipe) : ?>
                    <?php
                    $rid       = (string) $recipe['id'];
                    $servings  = max(0.25, (float) $recipe['servings']);
                    $perKcal   = ((float) $recipe['total_kcal']) / $servings;
                    $batch     = ($batches ?? [])[(int) $recipe['id']] ?? null;
                    ?>
                    <li class="nd-list__row" id="receta-<?= e($rid) ?>">
                        <a class="nd-list__main" href="<?= e(url('/nutricion/recetas/' . $rid)) ?>">
                            <span class="nd-list__t"><?= e($recipe['name']) ?></span>
                            <span class="nd-list__s">
                                1 ración · <?= e(format_number($perKcal, 0)) ?> kcal
                                · salen <?= e(format_number($servings, $servings == floor($servings) ? 0 : 2)) ?>
                            </span>
                            <?php if ($batch !== null) : ?>
                                <span class="nrc-batch<?= $batch['stale'] ? ' is-stale' : '' ?>">
                                    <?= icon($batch['stale'] ? 'alert' : 'check') ?>
                                    <?= e(RecipeBatch::describe($batch)) ?><?php if ($batch['stale']) : ?> · lleva <?= e(plural((int) $batch['days'], 'día', 'días')) ?> hecha<?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <details class="sheet nd-sheet nrc-more">
                            <summary class="sheet__trigger nd-sq nd-sq--bg" aria-label="Opciones de <?= e($recipe['name']) ?>"><?= icon('more') ?></summary>
                            <div class="sheet__panel" role="dialog" aria-label="Opciones de <?= e($recipe['name']) ?>">
                                <div class="sheet__head nd-sheet__head">
                                    <span class="nd-sheet__titles">
                                        <span class="nd-sheet__kicker">Receta</span>
                                        <h3 class="sheet__title"><?= e($recipe['name']) ?></h3>
                                    </span>
                                    <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                                </div>
                                <form method="post" action="<?= e(url('/nutricion/recetas/' . $rid . '/al-diario')) ?>" class="nd-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="entry_date" value="<?= e($today) ?>">
                                    <fieldset class="nd-fieldset">
                                        <legend class="nd-label">¿En qué comida?</legend>
                                        <div class="nd-seg">
                                            <?php foreach ($mealTypes as $mealKey => $mealLabel) : ?>
                                                <label><input type="radio" name="meal_type" value="<?= e($mealKey) ?>" <?= $mealKey === $defaultMeal ? 'checked' : '' ?>><span><?= e($mealLabel) ?></span></label>
                                            <?php endforeach; ?>
                                        </div>
                                    </fieldset>
                                    <span class="nd-label">¿Cuántas raciones?</span>
                                    <div class="nd-stepper" data-stepper>
                                        <button type="button" class="nd-stepper__btn" data-step="-0.5" aria-label="Media ración menos"><?= icon('minus') ?></button>
                                        <label class="nd-stepper__field"><span class="sr-only">Raciones</span>
                                            <input type="number" name="servings" min="0.1" max="50" step="0.1" inputmode="decimal" value="1">
                                            <span class="nd-stepper__unit">rac.</span></label>
                                        <button type="button" class="nd-stepper__btn" data-step="0.5" aria-label="Media ración más"><?= icon('plus') ?></button>
                                    </div>
                                    <button type="submit" class="btn btn--primary btn--block"><?= icon('plus') ?> Añadir al diario de hoy</button>
                                </form>
                                <a class="btn btn--secondary btn--block" href="<?= e(url('/nutricion/recetas/' . $rid)) ?>"><?= icon('edit') ?> Ver y cambiar la receta</a>
                                <details class="nd-fold">
                                    <summary>La he cocinado</summary>
                                    <form method="post" action="<?= e(url('/nutricion/recetas/' . $rid . '/cocinada')) ?>" class="nd-form">
                                        <?= csrf_field() ?>
                                        <div class="nd-form__two">
                                            <div class="field">
                                                <label for="batch-serv-<?= e($rid) ?>">Raciones hechas</label>
                                                <input type="number" id="batch-serv-<?= e($rid) ?>" name="servings_total" min="0.25" max="99" step="0.25" inputmode="decimal"
                                                       value="<?= e(number_value($servings, 2)) ?>">
                                            </div>
                                            <div class="field">
                                                <label for="batch-day-<?= e($rid) ?>">Día</label>
                                                <input type="date" id="batch-day-<?= e($rid) ?>" name="cooked_on" value="<?= e($today) ?>" max="<?= e($today) ?>">
                                            </div>
                                        </div>
                                        <p class="field__hint">Cada vez que la apuntes en el diario se descuentan raciones.</p>
                                        <button type="submit" class="btn btn--secondary btn--block"><?= icon('check') ?> Guardar la tanda</button>
                                    </form>
                                </details>
                                <form method="post" action="<?= e(url('/nutricion/recetas/' . $rid . '/borrar')) ?>"
                                      data-confirm="Se borrará la receta «<?= e($recipe['name']) ?>». Las comidas ya registradas en el diario se conservan. ¿Continuar?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--danger btn--block"><?= icon('trash') ?> Borrar la receta</button>
                                </form>
                            </div>
                        </details>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

<!-- ¿Qué tienes en la nevera? -->
<section class="nrc-fridge fridge" id="nevera" aria-labelledby="nevera-title">
    <h2 class="nd-h2" id="nevera-title">¿Qué tienes en la nevera?</h2>
    <p class="field__hint">
        Escribe los ingredientes separados por comas. Primero busco entre tus recetas
        las que más aprovechan lo que tienes.
    </p>

    <form method="get" action="<?= e(url('/nutricion/recetas')) ?>" class="fridge__form nd-form" data-fridge>
        <div class="field">
            <label for="tengo">Ingredientes</label>
            <input type="text" id="tengo" name="tengo" maxlength="500" autocomplete="off"
                   placeholder="huevo, arroz, calabacín…" value="<?= e($fridgeText) ?>"
                   data-fridge-input>
            <p class="field__hint">Puedes poner hasta 20. Separa con comas.</p>
        </div>

        <!-- Los chips los pinta nutricion-avanzada.js; sin JavaScript se ve el texto tal cual -->
        <div class="chip-row fridge__chips" data-fridge-chips hidden></div>

        <div>
            <button type="submit" class="btn btn--secondary btn--block"><?= icon('search') ?> Buscar recetas</button>
        </div>
    </form>

    <?php if ($ingredients !== []) : ?>
        <?php if ($matches === []) : ?>
            <p class="empty-state empty-state--sm">
                Ninguna de tus recetas usa eso todavía. Prueba a pedirle ideas a la IA aquí abajo.
            </p>
        <?php else : ?>
            <ul class="list mt-md">
                <?php foreach ($matches as $match) : ?>
                    <li class="list__item list__item--stacked">
                        <div>
                            <a class="list__title" href="<?= e(url('/nutricion/recetas/' . $match['id'])) ?>">
                                <?= e($match['name']) ?>
                            </a>
                            <span class="tag tag--info">
                                <?= e(plural(count($match['matched']), 'coincidencia', 'coincidencias')) ?>
                            </span>
                            <p class="list__meta">
                                <?= e(format_number(((float) $match['total_kcal']) / max(0.25, (float) $match['servings']), 0)) ?> kcal/ración
                                <?php if ($match['missing'] !== []) : ?>
                                    · te falta: <?= e(implode(', ', array_slice($match['missing'], 0, 4))) ?><?= count($match['missing']) > 4 ? '…' : '' ?>
                                <?php else : ?>
                                    · lo tienes todo
                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="list__actions">
                            <form method="post" action="<?= e(url('/nutricion/recetas/' . $match['id'] . '/al-diario')) ?>"
                                  class="target-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="entry_date" value="<?= e($today) ?>">
                                <input type="hidden" name="meal_type" value="<?= e($defaultMeal) ?>">
                                <input type="hidden" name="servings" value="1">
                                <button type="submit" class="btn btn--secondary btn--sm">
                                    <?= icon('plus') ?> Al diario
                                </button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Ideas de la IA -->
    <div class="fridge__ai" id="ideas">
        <?php if (!$aiAvailable) : ?>
            <p class="field__hint"><?= e((string) $aiReason) ?></p>
        <?php else : ?>
            <form method="post" action="<?= e(url('/nutricion/recetas/ideas')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="tengo" value="<?= e($fridgeText) ?>">
                <button type="submit" class="btn btn--secondary btn--sm" <?= $ingredients === [] || $aiQuota['left'] <= 0 ? 'disabled' : '' ?>>
                    <?= icon('sparkles') ?> Pedir ideas a la IA
                </button>
            </form>
            <p class="field__hint">
                Te quedan <?= e(plural($aiQuota['left'], 'petición', 'peticiones')) ?> hoy
                de <?= e((string) $aiQuota['limit']) ?>.
                Las recetas se ajustan a tu objetivo: <?= e(mb_strtolower(NutritionCalculator::GOAL_LABELS[$goal] ?? 'mantener')) ?>.
                <?php if ($ingredients === []) : ?>
                    Escribe antes qué tienes.
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>

    <?php if ($ideas !== null) : ?>
        <?php foreach ($ideas as $idea) : ?>
            <article class="idea">
                <h3 class="idea__title"><?= e($idea['name']) ?></h3>
                <p class="idea__meta">
                    <?= e(plural((float) $idea['servings'], 'ración', 'raciones', ((float) $idea['servings']) == floor((float) $idea['servings']) ? 0 : 2)) ?>
                    · <strong><?= e(format_number((float) $idea['per_serving']['kcal'], 0)) ?> kcal/ración</strong>
                    · proteína <?= e(format_number((float) $idea['per_serving']['protein_g'], 0)) ?> g
                    · hidratos <?= e(format_number((float) $idea['per_serving']['carbs_g'], 0)) ?> g
                    · grasa <?= e(format_number((float) $idea['per_serving']['fat_g'], 0)) ?> g
                </p>

                <?php if ($idea['why'] !== '') : ?>
                    <p class="idea__why"><?= e($idea['why']) ?></p>
                <?php endif; ?>

                <p class="idea__label">Ingredientes (receta entera)</p>
                <ul class="idea__list">
                    <?php foreach ($idea['ingredients'] as $ingredient) : ?>
                        <li><?= e($ingredient['name']) ?> · <?= e(format_number((float) $ingredient['grams'], 0)) ?> g</li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($idea['steps'] !== []) : ?>
                    <p class="idea__label">Pasos</p>
                    <ol class="idea__list">
                        <?php foreach ($idea['steps'] as $step) : ?>
                            <li><?= e($step) ?></li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <form method="post" action="<?= e(url('/nutricion/recetas/guardar-idea')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="idea" value="<?= e((string) json_encode($idea, JSON_UNESCAPED_UNICODE)) ?>">
                    <button type="submit" class="btn btn--primary btn--sm">
                        <?= icon('bookmark') ?> Guardar como receta mía
                    </button>
                </form>
            </article>
        <?php endforeach; ?>

        <p class="field__hint">
            Las cantidades y los valores nutricionales son una estimación de la IA: al guardarla
            se crean los alimentos que falten y podrás corregirlos en la receta.
        </p>
    <?php endif; ?>
</section>

</div>

<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>
<script src="<?= e(asset('js/nutricion-avanzada.js')) ?>" defer></script>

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
        <?= back_link('/nutricion', 'Diario') ?>
        <h1 class="page-title">Mis recetas</h1>
        <p class="page-lead">Una receta agrupa varios alimentos y calcula los macros por ración. Después la añades al diario de una sola vez.</p>
    </div>
</div>

<!-- ¿Qué tienes en la nevera? -->
<section class="card fridge" id="nevera">
    <h2 class="card__title">¿Qué tienes en la nevera?</h2>
    <p class="card__note">
        Escribe los ingredientes separados por comas. Primero busco entre tus recetas
        las que más aprovechan lo que tienes.
    </p>

    <form method="get" action="<?= e(url('/nutricion/recetas')) ?>" class="fridge__form" data-fridge>
        <div class="field field--wide">
            <label for="tengo">Ingredientes</label>
            <input type="text" id="tengo" name="tengo" maxlength="500" autocomplete="off"
                   placeholder="huevo, arroz, calabacín…" value="<?= e($fridgeText) ?>"
                   data-fridge-input>
            <p class="field__hint">Puedes poner hasta 20. Separa con comas.</p>
        </div>

        <!-- Los chips los pinta nutricion-avanzada.js; sin JavaScript se ve el texto tal cual -->
        <div class="chip-row fridge__chips" data-fridge-chips hidden></div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--primary btn--sm"><?= icon('search') ?> Buscar recetas</button>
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

<section class="card">
    <h2 class="card__title">Nueva receta</h2>

    <form method="post" action="<?= e(url('/nutricion/recetas')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field-row">
            <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" maxlength="180" required
                       placeholder="Tuppers de pollo con arroz"
                       value="<?= e(old('name')) ?>"
                       class="<?= has_error('name') ? 'has-error' : '' ?>">
                <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="servings">¿En cuántas raciones sale?</label>
                <input type="number" id="servings" name="servings" min="0.25" max="99" step="0.25" required
                       value="<?= e(old('servings', '4')) ?>"
                       class="<?= has_error('servings') ? 'has-error' : '' ?>">
                <?php if (has_error('servings')) : ?><p class="field__error"><?= e(error_for('servings')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="instructions">Preparación (opcional)</label>
            <textarea id="instructions" name="instructions" rows="3" maxlength="5000"><?= e(old('instructions')) ?></textarea>
        </div>

        <button type="submit" class="btn btn--primary">Crear receta</button>
    </form>
</section>

<section class="card">
    <h2 class="card__title">Guardadas</h2>

    <?php if ($recipes === []) : ?>
        <p class="empty-state">Todavía no tienes recetas.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($recipes as $recipe) : ?>
                <?php
                $servings  = max(0.25, (float) $recipe['servings']);
                $perKcal   = ((float) $recipe['total_kcal']) / $servings;
                $perWeight = ((float) $recipe['total_weight_g']) / $servings;
                ?>
                <?php $batch = ($batches ?? [])[(int) $recipe['id']] ?? null; ?>
                <li class="list__item list__item--stacked" id="receta-<?= e((string) $recipe['id']) ?>">
                    <div>
                        <a class="list__title" href="<?= e(url('/nutricion/recetas/' . $recipe['id'])) ?>">
                            <?= e($recipe['name']) ?>
                        </a>
                        <p class="list__meta">
                            <?= e(plural((int) $recipe['items_count'], 'ingrediente', 'ingredientes')) ?>
                            · <?= e(plural($servings, 'ración', 'raciones', $servings == floor($servings) ? 0 : 2)) ?>
                            · <strong><?= e(format_number($perKcal, 0)) ?> kcal/ración</strong>
                            (<?= e(format_number($perWeight, 0)) ?> g)
                        </p>

                        <!-- comer-mejor: batch cooking -->
                        <?php if ($batch !== null) : ?>
                            <p class="batch-note<?= $batch['stale'] ? ' batch-note--stale' : '' ?>">
                                <?= icon($batch['stale'] ? 'alert' : 'check-circle') ?>
                                <?= e(RecipeBatch::describe($batch)) ?><?php if ($batch['stale']) : ?>.
                                    Lleva <?= e(plural((int) $batch['days'], 'día', 'días')) ?> hecha: échale un ojo antes de comértela<?php endif; ?>.
                            </p>
                        <?php endif; ?>

                        <details class="batch-form">
                            <summary class="btn-link"><?= icon('flame') ?> Marcar como cocinada</summary>
                            <form method="post" action="<?= e(url('/nutricion/recetas/' . $recipe['id'] . '/cocinada')) ?>"
                                  class="target-form">
                                <?= csrf_field() ?>

                                <div class="field">
                                    <label for="batch-serv-<?= e((string) $recipe['id']) ?>">Raciones cocinadas</label>
                                    <input type="number" id="batch-serv-<?= e((string) $recipe['id']) ?>"
                                           name="servings_total" min="0.25" max="99" step="0.25" inputmode="decimal"
                                           value="<?= e(number_value($servings, 2)) ?>">
                                </div>

                                <div class="field">
                                    <label for="batch-day-<?= e((string) $recipe['id']) ?>">Día</label>
                                    <input type="date" id="batch-day-<?= e((string) $recipe['id']) ?>"
                                           name="cooked_on" value="<?= e($today) ?>" max="<?= e($today) ?>">
                                </div>

                                <div class="field field--actions">
                                    <button type="submit" class="btn btn--secondary btn--sm">Guardar tanda</button>
                                </div>

                                <p class="field__hint">
                                    Cada vez que registres esta receta en el diario se irán descontando raciones.
                                </p>
                            </form>
                        </details>
                    </div>

                    <div class="list__actions">
                        <form method="post" action="<?= e(url('/nutricion/recetas/' . $recipe['id'] . '/al-diario')) ?>"
                              class="target-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="entry_date" value="<?= e($today) ?>">

                            <div class="field">
                                <label class="sr-only" for="meal-<?= e((string) $recipe['id']) ?>">Comida</label>
                                <select id="meal-<?= e((string) $recipe['id']) ?>" name="meal_type">
                                    <?php foreach ($mealTypes as $mealKey => $mealLabel) : ?>
                                        <option value="<?= e($mealKey) ?>" <?= $mealKey === $defaultMeal ? 'selected' : '' ?>>
                                            <?= e($mealLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label class="sr-only" for="serv-<?= e((string) $recipe['id']) ?>">Raciones</label>
                                <input type="number" id="serv-<?= e((string) $recipe['id']) ?>" name="servings"
                                       min="0.1" max="50" step="0.1" inputmode="decimal" value="1">
                            </div>

                            <button type="submit" class="btn btn--secondary btn--sm">
                                <?= icon('plus') ?> Al diario
                            </button>
                        </form>

                        <a class="btn btn--ghost btn--sm" href="<?= e(url('/nutricion/recetas/' . $recipe['id'])) ?>"><?= icon('edit') ?> Editar</a>

                        <form method="post" action="<?= e(url('/nutricion/recetas/' . $recipe['id'] . '/borrar')) ?>"
                              class="inline-form"
                              data-confirm="Se borrará la receta «<?= e($recipe['name']) ?>». Las comidas ya registradas en el diario se conservan. ¿Continuar?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar receta" title="Borrar receta"><?= icon('trash') ?></button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<script src="<?= e(asset('js/nutricion-avanzada.js')) ?>" defer></script>

<?php
/**
 * Plantillas de comidas: lista con su contenido, aplicar, renombrar y borrar.
 *
 * @var array<int, array<string, mixed>> $templates cada una con 'items' y 'kcal_estimate'
 * @var string $today
 * @var string $mealNow comida que toca según la hora
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Diario') ?>
        <h1 class="page-title">Plantillas de comidas</h1>
        <p class="page-lead">Tu desayuno de siempre, el tupper del trabajo… Guarda una comida y vuélcala al diario con un toque. Los macros se calculan al aplicarla, con los datos actuales de cada alimento.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion')) ?>"><?= icon('utensils') ?> Diario</a>
    </div>
</div>

<?php if ($templates === []) : ?>
    <section class="card">
        <p class="empty-state">
            Todavía no tienes plantillas.<br>
            En el <a href="<?= e(url('/nutricion')) ?>">diario</a>, cada comida con entradas tiene un botón
            <strong>«Guardar como plantilla»</strong>: se copian sus alimentos y recetas con sus cantidades.
        </p>
    </section>
<?php else : ?>
    <?php foreach ($templates as $template) : ?>
        <?php
        $templateId = (int) $template['id'];
        $missing    = count(array_filter($template['items'], static fn (array $item): bool => (bool) $item['missing']));
        ?>
        <section class="card" id="plantilla-<?= e((string) $templateId) ?>">
            <div class="card__header">
                <div>
                    <h2 class="card__title"><?= icon('bookmark') ?> <?= e($template['name']) ?></h2>
                    <span class="list__meta">
                        <span class="tag tag--muted"><?= e(MealEntry::mealLabel((string) $template['meal_type'])) ?></span>
                        <?= e(plural(count($template['items']), 'alimento', 'alimentos')) ?>
                        · <strong>~<?= e(format_number((float) $template['kcal_estimate'], 0)) ?> kcal</strong>
                    </span>
                </div>

                <form method="post" action="<?= e(url('/nutricion/plantillas/' . $templateId . '/borrar')) ?>"
                      class="inline-form"
                      data-confirm="Se borrará la plantilla «<?= e($template['name']) ?>». Lo que ya está en el diario se conserva. ¿Continuar?">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-link btn-link--danger"><?= icon('trash') ?> Borrar</button>
                </form>
            </div>

            <?php if ($template['items'] === []) : ?>
                <p class="empty-state empty-state--sm">Esta plantilla se ha quedado sin filas. Puedes borrarla.</p>
            <?php else : ?>
                <ul class="list list--compact">
                    <?php foreach ($template['items'] as $item) : ?>
                        <li class="list__item">
                            <span>
                                <?= e($item['label']) ?>
                                <?php if ($item['missing']) : ?>
                                    <span class="tag tag--warning">ya no existe</span>
                                <?php endif; ?>
                            </span>
                            <span class="list__meta">
                                <?php if ($item['recipe_id'] !== null || ($item['missing'] && $item['servings'] !== null)) : ?>
                                    <?= e(plural((float) $item['servings'], 'ración', 'raciones', ((float) $item['servings']) == floor((float) $item['servings']) ? 0 : 2)) ?>
                                <?php elseif ($item['quantity_g'] !== null) : ?>
                                    <?= e(format_number((float) $item['quantity_g'], 0)) ?> g
                                <?php endif; ?>
                                <?php if (!$item['missing']) : ?>
                                    · <strong><?= e(format_number((float) $item['kcal'], 0)) ?> kcal</strong>
                                <?php endif; ?>
                                <form method="post" action="<?= e(url('/nutricion/plantilla-items/' . $item['id'] . '/borrar')) ?>"
                                      class="inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn-link btn-link--danger" aria-label="Quitar «<?= e($item['label']) ?>» de la plantilla" title="Quitar de la plantilla"><?= icon('x') ?></button>
                                </form>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($missing > 0) : ?>
                    <p class="field__hint mt-md">
                        <?= e(plural($missing, 'fila', 'filas')) ?> con el alimento borrado: al aplicar la plantilla se saltan.
                        Quítalas para que no aparezcan más.
                    </p>
                <?php endif; ?>

                <!-- Aplicar -->
                <form method="post" action="<?= e(url('/nutricion/plantillas/' . $templateId . '/aplicar')) ?>" class="target-form">
                    <?= csrf_field() ?>

                    <div class="field">
                        <label for="tpl-date-<?= e((string) $templateId) ?>">Día</label>
                        <input type="date" id="tpl-date-<?= e((string) $templateId) ?>" name="entry_date"
                               value="<?= e($today) ?>" max="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>">
                    </div>

                    <div class="field">
                        <label for="tpl-meal-<?= e((string) $templateId) ?>">Comida</label>
                        <select id="tpl-meal-<?= e((string) $templateId) ?>" name="meal_type">
                            <?php foreach (MealEntry::MEAL_TYPES as $key => $label) : ?>
                                <option value="<?= e($key) ?>" <?= $key === $template['meal_type'] ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field field--actions">
                        <button type="submit" class="btn btn--primary btn--sm"><?= icon('plus') ?> Añadir al diario</button>
                    </div>
                </form>
            <?php endif; ?>

            <!-- Renombrar / comida por defecto -->
            <details class="mt-md">
                <summary class="details-summary details-summary--sm"><?= icon('edit') ?> Renombrar o cambiar la comida por defecto</summary>

                <form method="post" action="<?= e(url('/nutricion/plantillas/' . $templateId)) ?>" class="target-form" novalidate>
                    <?= csrf_field() ?>

                    <div class="field field--wide">
                        <label for="tpl-name-<?= e((string) $templateId) ?>">Nombre</label>
                        <input type="text" id="tpl-name-<?= e((string) $templateId) ?>" name="name"
                               maxlength="120" required value="<?= e($template['name']) ?>">
                    </div>

                    <div class="field">
                        <label for="tpl-default-<?= e((string) $templateId) ?>">Comida por defecto</label>
                        <select id="tpl-default-<?= e((string) $templateId) ?>" name="meal_type">
                            <?php foreach (MealEntry::MEAL_TYPES as $key => $label) : ?>
                                <option value="<?= e($key) ?>" <?= $key === $template['meal_type'] ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field__hint">Es la comida a la que va desde el registro rápido del inicio.</p>
                    </div>

                    <div class="field field--actions">
                        <button type="submit" class="btn btn--secondary btn--sm">Guardar cambios</button>
                    </div>
                </form>
            </details>
        </section>
    <?php endforeach; ?>

    <p class="card__note">
        Para crear otra, ve al <a href="<?= e(url('/nutricion')) ?>">diario</a> y pulsa «Guardar como plantilla» en la comida que quieras repetir.
    </p>
<?php endif; ?>

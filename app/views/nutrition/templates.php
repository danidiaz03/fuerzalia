<?php
/**
 * Plantillas de comidas (rediseño «Patio»): una tarjeta por plantilla con
 * lo que lleva y «Añadir a … de hoy» de un toque. Lo demás (otro día u
 * otra comida, renombrar, quitar filas, borrar) va en su hoja de opciones.
 *
 * @var array<int, array<string, mixed>> $templates cada una con 'items' y 'kcal_estimate'
 * @var string $today
 * @var string $mealNow comida que toca según la hora
 */

$itemQty = static function (array $item): string {
    if ($item['recipe_id'] !== null || ($item['missing'] && $item['servings'] !== null)) {
        return plural((float) $item['servings'], 'ración', 'raciones', ((float) $item['servings']) == floor((float) $item['servings']) ? 0 : 2);
    }

    return $item['quantity_g'] !== null ? format_number((float) $item['quantity_g'], 0) . ' g' : '';
};
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Comida') ?>
        <h1 class="page-title">Plantillas</h1>
    </div>
</div>

<div class="ntp">
    <p class="ntp-lead">Comidas que repites. Se crean desde el diario con el marcapáginas de cada comida («Guardar como plantilla»).</p>

    <?php if ($templates === []) : ?>
        <section class="nfo-empty">
            <p>Todavía no tienes plantillas.</p>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion')) ?>"><?= icon('utensils') ?> Ir al diario</a>
        </section>
    <?php else : ?>
        <div class="ntp-grid">
        <?php foreach ($templates as $template) : ?>
            <?php
            $templateId = (int) $template['id'];
            $tid        = (string) $templateId;
            $missing    = count(array_filter($template['items'], static fn (array $item): bool => (bool) $item['missing']));
            $mealLower  = mb_strtolower(MealEntry::mealLabel((string) $template['meal_type']));
            $summary    = implode(' · ', array_map(
                static fn (array $item): string => trim($item['label'] . ' ' . $itemQty($item)),
                $template['items']
            ));
            ?>
            <section class="ntp-card" id="plantilla-<?= e($tid) ?>" aria-labelledby="tpl-title-<?= e($tid) ?>">
                <div class="ntp-card__head">
                    <span class="ntp-card__titles">
                        <h2 class="ntp-card__title" id="tpl-title-<?= e($tid) ?>"><?= e($template['name']) ?></h2>
                        <span class="ntp-card__meta">
                            <?= e(format_number((float) $template['kcal_estimate'], 0)) ?> kcal
                            · <?= e(plural(count($template['items']), 'alimento', 'alimentos')) ?>
                        </span>
                    </span>

                    <details class="sheet nd-sheet ntp-more">
                        <summary class="sheet__trigger nd-sq nd-sq--bg" aria-label="Más opciones de <?= e($template['name']) ?>"><?= icon('more') ?></summary>
                        <div class="sheet__panel" role="dialog" aria-label="Opciones de <?= e($template['name']) ?>">
                            <div class="sheet__head nd-sheet__head">
                                <span class="nd-sheet__titles">
                                    <span class="nd-sheet__kicker">Plantilla</span>
                                    <h3 class="sheet__title"><?= e($template['name']) ?></h3>
                                </span>
                                <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                            </div>

                            <?php if ($template['items'] !== []) : ?>
                                <form method="post" action="<?= e(url('/nutricion/plantillas/' . $tid . '/aplicar')) ?>" class="nd-form">
                                    <?= csrf_field() ?>
                                    <h4 class="nd-label">Añadir otro día</h4>
                                    <div class="field">
                                        <label for="tpl-date-<?= e($tid) ?>">Día</label>
                                        <input type="date" id="tpl-date-<?= e($tid) ?>" name="entry_date"
                                               value="<?= e($today) ?>" max="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>">
                                    </div>
                                    <fieldset class="nd-fieldset">
                                        <legend class="nd-label">¿En qué comida?</legend>
                                        <div class="nd-seg">
                                            <?php foreach (MealEntry::MEAL_TYPES as $key => $label) : ?>
                                                <label><input type="radio" name="meal_type" value="<?= e($key) ?>" <?= $key === $template['meal_type'] ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
                                            <?php endforeach; ?>
                                        </div>
                                    </fieldset>
                                    <button type="submit" class="btn btn--secondary btn--block"><?= icon('plus') ?> Añadir al diario</button>
                                </form>

                                <div class="ntp-items">
                                    <h4 class="nd-label">Lo que lleva</h4>
                                    <ul class="nd-list">
                                        <?php foreach ($template['items'] as $item) : ?>
                                            <li class="nd-list__row">
                                                <span class="nd-list__main">
                                                    <span class="nd-list__t"><?= e($item['label']) ?></span>
                                                    <span class="nd-list__s">
                                                        <?php if ($item['missing']) : ?>
                                                            <?= icon('alert') ?> Ya no existe: se salta al aplicarla
                                                        <?php else : ?>
                                                            <?= e($itemQty($item)) ?> · <?= e(format_number((float) $item['kcal'], 0)) ?> kcal
                                                        <?php endif; ?>
                                                    </span>
                                                </span>
                                                <form method="post" action="<?= e(url('/nutricion/plantilla-items/' . $item['id'] . '/borrar')) ?>" class="inline-form">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="nd-sq nd-sq--bg nd-sq--danger"
                                                            aria-label="Quitar «<?= e($item['label']) ?>» de la plantilla" title="Quitar de la plantilla"><?= icon('x') ?></button>
                                                </form>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <details class="nd-fold">
                                <summary>Renombrar o cambiar su comida</summary>
                                <form method="post" action="<?= e(url('/nutricion/plantillas/' . $tid)) ?>" class="nd-form" novalidate>
                                    <?= csrf_field() ?>
                                    <div class="field">
                                        <label for="tpl-name-<?= e($tid) ?>">Nombre</label>
                                        <input type="text" id="tpl-name-<?= e($tid) ?>" name="name" maxlength="120" required
                                               value="<?= e($template['name']) ?>" enterkeyhint="done">
                                    </div>
                                    <div class="field">
                                        <label for="tpl-default-<?= e($tid) ?>">Comida de siempre</label>
                                        <select id="tpl-default-<?= e($tid) ?>" name="meal_type">
                                            <?php foreach (MealEntry::MEAL_TYPES as $key => $label) : ?>
                                                <option value="<?= e($key) ?>" <?= $key === $template['meal_type'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <p class="field__hint">Es a la que va desde el botón de la tarjeta y desde el inicio.</p>
                                    </div>
                                    <button type="submit" class="btn btn--secondary btn--block"><?= icon('check') ?> Guardar cambios</button>
                                </form>
                            </details>

                            <form method="post" action="<?= e(url('/nutricion/plantillas/' . $tid . '/borrar')) ?>"
                                  data-confirm="Se borrará la plantilla «<?= e($template['name']) ?>». Lo que ya está en el diario se conserva. ¿Continuar?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--danger btn--block"><?= icon('trash') ?> Borrar la plantilla</button>
                            </form>
                        </div>
                    </details>
                </div>

                <?php if ($template['items'] === []) : ?>
                    <p class="ntp-card__items">Se ha quedado sin alimentos. Puedes borrarla desde sus opciones.</p>
                <?php else : ?>
                    <p class="ntp-card__items"><?= e($summary) ?></p>
                    <?php if ($missing > 0) : ?>
                        <p class="ntp-card__warn"><?= icon('alert') ?> <?= e(plural($missing, 'alimento ya no existe', 'alimentos ya no existen')) ?>: se saltan al aplicarla.</p>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('/nutricion/plantillas/' . $tid . '/aplicar')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="entry_date" value="<?= e($today) ?>">
                        <input type="hidden" name="meal_type" value="<?= e((string) $template['meal_type']) ?>">
                        <button type="submit" class="btn btn--secondary btn--block ntp-card__add"><?= icon('plus') ?> Añadir a <?= e($mealLower) ?> de hoy</button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>

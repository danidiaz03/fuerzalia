<?php
/**
 * Una ficha de la revisión de la foto (o de la descripción): incluir o no,
 * nombre, gramos con − / +, calorías y macros. Al cambiar los gramos,
 * photo.js recalcula las cifras en proporción; se pueden corregir a mano.
 *
 * @var int|string $i
 * @var array{name:string, grams:float|int, kcal:float|int, protein_g:float|int, carbs_g:float|int, fat_g:float|int} $item
 * @var bool|null $isNewItem
 */
$isNewItem = $isNewItem ?? false;
$rowId     = 'est-' . $i;
?>
<div class="nf-item" data-estimate-row>
    <div class="nf-item__top">
        <input type="hidden" name="items[<?= e((string) $i) ?>][include]" value="0">
        <label class="nf-check">
            <input type="checkbox" name="items[<?= e((string) $i) ?>][include]" value="1" checked data-row-include>
            <span class="nf-check__box" aria-hidden="true"><?= icon('check') ?></span>
            <span class="sr-only">Incluir <?= e($item['name'] !== '' ? $item['name'] : 'este alimento') ?></span>
        </label>
        <span class="nf-item__name" data-row-name><?= e($item['name'] !== '' ? $item['name'] : 'Algo que falte') ?></span>
        <span class="nf-item__kcal"><span data-row-kcal><?= e(format_number((float) $item['kcal'], 0)) ?></span> kcal</span>
    </div>
    <div class="nd-stepper nf-item__qty" data-stepper>
        <button type="button" class="nd-stepper__btn" data-step="-10" aria-label="Menos cantidad"><?= icon('minus') ?></button>
        <label class="nd-stepper__field">
            <span class="sr-only">Gramos</span>
            <input type="number" name="items[<?= e((string) $i) ?>][grams]" value="<?= e(number_value((float) $item['grams'], 0)) ?>"
                   min="0" max="20000" step="1" inputmode="decimal" enterkeyhint="done" data-row-grams>
            <span class="nd-stepper__unit">g</span>
        </label>
        <button type="button" class="nd-stepper__btn" data-step="10" aria-label="Más cantidad"><?= icon('plus') ?></button>
    </div>
    <details class="nf-item__fix"<?= $isNewItem ? ' open' : '' ?>>
        <summary data-row-macros-text>
            proteína <?= e(format_number((float) $item['protein_g'], 0)) ?> g · hidratos <?= e(format_number((float) $item['carbs_g'], 0)) ?> g · grasa <?= e(format_number((float) $item['fat_g'], 0)) ?> g
        </summary>
        <div class="nf-item__fields">
            <label class="nf-item__wide"><span>Nombre</span><input type="text" name="items[<?= e((string) $i) ?>][name]" value="<?= e($item['name']) ?>" maxlength="180" required
                   <?= $isNewItem ? 'placeholder="Qué era"' : '' ?> enterkeyhint="done" data-row-name-input></label>
            <label><span>kcal</span><input type="number" name="items[<?= e((string) $i) ?>][kcal]" value="<?= e(number_value((float) $item['kcal'], 0)) ?>" min="0" max="99999" step="1" inputmode="numeric" required data-row-macro="kcal"></label>
            <label><span>Proteína</span><input type="number" name="items[<?= e((string) $i) ?>][protein_g]" value="<?= e(number_value((float) $item['protein_g'], 1)) ?>" min="0" max="9999" step="0.1" inputmode="decimal" data-row-macro="protein_g"></label>
            <label><span>Hidratos</span><input type="number" name="items[<?= e((string) $i) ?>][carbs_g]" value="<?= e(number_value((float) $item['carbs_g'], 1)) ?>" min="0" max="9999" step="0.1" inputmode="decimal" data-row-macro="carbs_g"></label>
            <label><span>Grasa</span><input type="number" name="items[<?= e((string) $i) ?>][fat_g]" value="<?= e(number_value((float) $item['fat_g'], 1)) ?>" min="0" max="9999" step="0.1" inputmode="decimal" data-row-macro="fat_g"></label>
        </div>
    </details>
</div>

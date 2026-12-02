<?php
/**
 * Foto de una comida: la IA estima alimentos, gramos y macros, el usuario
 * revisa la tabla y la vuelca al diario.
 *
 * Funciona sin JavaScript (subida multipart normal). Con él, photo.js
 * reduce la foto en el navegador antes de enviarla, muestra la vista previa
 * y recalcula los totales al editar la tabla.
 *
 * Debajo de la foto hay una segunda vía: describir la comida con palabras.
 * El análisis tiene la misma forma y se revisa en la misma tabla; $analysis
 * trae kind = 'photo' | 'text' para saber de dónde vino.
 *
 * @var string      $date
 * @var string      $meal
 * @var bool        $available
 * @var string|null $reason
 * @var array{used:int, limit:int, left:int} $quota     fotos
 * @var array{used:int, limit:int, left:int} $textQuota comidas por texto
 * @var array<string, mixed>|null $analysis
 * @var int         $maxBytes
 * @var int         $textMax
 */

$confidenceLabels = [
    'high'   => ['label' => 'Estimación fiable',       'class' => 'tag--success'],
    'medium' => ['label' => 'Estimación aproximada',   'class' => 'tag--warning'],
    'low'    => ['label' => 'Estimación poco fiable',  'class' => 'tag--danger'],
];
$diaryUrl = url('/nutricion') . '?fecha=' . $date;
$fromText = $analysis !== null && ($analysis['kind'] ?? 'photo') === 'text';
$formUrl  = url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $meal;
?>
<div class="page-head">
    <div class="page-head__main">
        <a class="back-link" href="<?= e($diaryUrl) ?>"><?= icon('arrow-left') ?> Diario</a>
        <?php if ($fromText) : ?>
            <h1 class="page-title">Comida descrita con palabras</h1>
            <p class="page-lead">
                La IA ha desglosado tu descripción en alimentos, gramos y calorías.
                Revisa los números antes de guardarlos.
            </p>
        <?php else : ?>
            <h1 class="page-title">Foto de una comida</h1>
            <p class="page-lead">
                Haz una foto al plato, o descríbelo con palabras, y la IA estima qué hay, cuánto pesa y sus calorías.
                Tú revisas los números antes de guardarlos.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php if (!$available) : ?>
    <div class="alert alert--warning" role="alert">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>El análisis con IA no está disponible. <?= e((string) $reason) ?> <a href="<?= e(url('/perfil')) ?>#ia">Ir al perfil</a></span>
    </div>
<?php endif; ?>

<?php if ($analysis === null) : ?>
    <!-- Paso 1: la foto -->
    <section class="card">
        <form method="post" action="<?= e(url('/nutricion/foto')) ?>" enctype="multipart/form-data"
              class="photo-form" data-photo-form data-submit-text="Analizando la foto…" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="entry_date" value="<?= e($date) ?>">

            <label class="dropzone" for="photo" data-dropzone>
                <input type="file" id="photo" name="photo" accept="image/*" capture="environment"
                       class="dropzone__input" data-photo-input <?= $available ? '' : 'disabled' ?>>
                <img class="dropzone__preview" alt="Vista previa de la foto" hidden data-photo-preview>
                <span class="dropzone__idle" data-dropzone-idle>
                    <span class="dropzone__icon" aria-hidden="true"><?= icon('camera') ?></span>
                    <span class="dropzone__title">Hacer o elegir una foto</span>
                    <span class="dropzone__hint">JPG, PNG o WebP · hasta <?= e((string) round($maxBytes / 1048576)) ?> MB</span>
                </span>
                <span class="dropzone__change" hidden data-dropzone-change>Cambiar la foto</span>
            </label>

            <div class="field-row mt-md">
                <div class="field">
                    <label for="meal_type">Comida</label>
                    <select id="meal_type" name="meal_type">
                        <?php foreach (MealEntry::MEAL_TYPES as $key => $label) : ?>
                            <option value="<?= e($key) ?>" <?= $key === $meal ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="hint">Pistas para la IA <span class="field__optional">(opcional)</span></label>
                    <input type="text" id="hint" name="hint" maxlength="500"
                           placeholder="«Es pechuga de pavo», «el plato es pequeño», «sin aceite»…">
                </div>
            </div>

            <p class="field__error" data-photo-error hidden></p>

            <div class="form-footer">
                <p class="quota">
                    <?= e((string) $quota['left']) ?> de <?= e((string) $quota['limit']) ?> fotos disponibles hoy.
                    <span class="quota__note">La foto se envía a la API para analizarla y no se guarda en ningún sitio.</span>
                </p>
                <button type="submit" class="btn btn--primary" <?= $available ? '' : 'disabled' ?> data-photo-submit>
                    <?= icon('sparkles') ?> Analizar la foto
                </button>
            </div>
        </form>
    </section>

    <!-- Alternativa: describir la comida con palabras -->
    <section class="card" id="texto">
        <h2 class="card__title">…o descríbelo con palabras</h2>
        <p class="field__hint">
            Escribe qué has comido, con cantidades si las sabes. La IA lo desglosa en alimentos y
            estima los gramos habituales de lo que no indiques.
        </p>

        <form method="post" action="<?= e(url('/nutricion/texto')) ?>"
              class="text-meal-form mt-md" data-text-form data-submit-text="Analizando…" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="entry_date" value="<?= e($date) ?>">

            <div class="field">
                <label for="text">Qué has comido</label>
                <textarea id="text" name="text" rows="3" maxlength="<?= e((string) $textMax) ?>" required
                          placeholder="Dos huevos revueltos, una tostada con aceite y un café con leche"
                          data-text-input <?= $available ? '' : 'disabled' ?>><?= e(old('text')) ?></textarea>
            </div>

            <div class="field">
                <label for="text_meal_type">Comida</label>
                <select id="text_meal_type" name="meal_type">
                    <?php foreach (MealEntry::MEAL_TYPES as $key => $label) : ?>
                        <option value="<?= e($key) ?>" <?= $key === $meal ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <p class="field__error" data-text-error hidden></p>

            <div class="form-footer">
                <p class="quota">
                    <?= e((string) $textQuota['left']) ?> de <?= e((string) $textQuota['limit']) ?> descripciones disponibles hoy.
                </p>
                <button type="submit" class="btn btn--primary" <?= $available ? '' : 'disabled' ?> data-text-submit>
                    <?= icon('sparkles') ?> Analizar el texto
                </button>
            </div>
        </form>
    </section>

    <section class="card card--muted">
        <h2 class="card__title">Para que salga mejor</h2>
        <ul class="tips">
            <li>Foto desde arriba, con luz, y que se vea el plato entero y algo de referencia (cubiertos, la mesa).</li>
            <li>Si algo no se ve (salsa, aceite, azúcar), díselo en las pistas: la IA no puede adivinarlo.</li>
            <li>Si lo describes con palabras, pon cantidades cuando las sepas («dos huevos», «200 ml de leche»); sin ellas la IA usa las raciones habituales.</li>
            <li>Los números son una estimación. Si has pesado algo, corrige los gramos antes de guardar.</li>
        </ul>
    </section>

<?php else : ?>
    <!-- Paso 2: revisar -->
    <?php $confidence = $confidenceLabels[$analysis['confidence']] ?? $confidenceLabels['medium']; ?>
    <section class="card">
        <div class="card__header">
            <div>
                <h2 class="card__title"><?= e($analysis['title']) ?></h2>
                <span class="tag <?= e($confidence['class']) ?>"><?= e($confidence['label']) ?></span>
            </div>
            <?php if ($fromText) : ?>
                <a class="btn btn--ghost btn--sm" href="<?= e($formUrl) ?>#texto">
                    <?= icon('text') ?> Describir otra
                </a>
            <?php else : ?>
                <a class="btn btn--ghost btn--sm" href="<?= e($formUrl) ?>">
                    <?= icon('camera') ?> Otra foto
                </a>
            <?php endif; ?>
        </div>

        <?php if ($analysis['notes'] !== '') : ?>
            <p class="analysis-notes"><?= e($analysis['notes']) ?></p>
        <?php endif; ?>

        <?php if ($fromText && !empty($analysis['text'])) : ?>
            <p class="card__note analysis-source">Tu descripción: «<?= e($analysis['text']) ?>»</p>
        <?php elseif (!empty($analysis['hint'])) : ?>
            <p class="card__note">Tus pistas: «<?= e($analysis['hint']) ?>»</p>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/nutricion/comidas/estimada')) ?>" data-estimate-form>
            <?= csrf_field() ?>
            <input type="hidden" name="entry_date" value="<?= e($date) ?>">
            <input type="hidden" name="source" value="<?= $fromText ? 'ai_text' : 'ai_photo' ?>">
            <input type="hidden" name="title" value="<?= e($analysis['title']) ?>">

            <?php // Lo que se quería saber, en grande y lo primero. Se recalcula al editar. ?>
            <div class="estimate-summary" aria-live="polite">
                <p class="estimate-summary__kcal">
                    <span class="estimate-summary__approx" aria-hidden="true">≈</span>
                    <strong data-total="kcal" data-count-up><?= e(format_number($analysis['total']['kcal'], 0)) ?></strong>
                    <span>kcal</span>
                </p>
                <ul class="estimate-summary__macros">
                    <li><span>Proteína</span> <strong><span data-total="protein_g"><?= e(format_number($analysis['total']['protein_g'], 1)) ?></span>&nbsp;g</strong></li>
                    <li><span>Hidratos</span> <strong><span data-total="carbs_g"><?= e(format_number($analysis['total']['carbs_g'], 1)) ?></span>&nbsp;g</strong></li>
                    <li><span>Grasa</span> <strong><span data-total="fat_g"><?= e(format_number($analysis['total']['fat_g'], 1)) ?></span>&nbsp;g</strong></li>
                </ul>
            </div>

            <div class="table-scroll estimate-table">
                <table class="data-table data-table--editable" data-estimate-table>
                    <thead>
                        <tr>
                            <th scope="col"><span class="sr-only">Incluir</span></th>
                            <th scope="col">Alimento</th>
                            <th scope="col" class="is-num">Gramos</th>
                            <th scope="col" class="is-num">kcal</th>
                            <th scope="col" class="is-num">Prot.</th>
                            <th scope="col" class="is-num">Hidr.</th>
                            <th scope="col" class="is-num">Grasa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($analysis['items'] as $i => $item) : ?>
                            <tr data-estimate-row>
                                <td class="estimate-table__check">
                                    <input type="hidden" name="items[<?= $i ?>][include]" value="0">
                                    <input type="checkbox" name="items[<?= $i ?>][include]" value="1" checked
                                           aria-label="Incluir <?= e($item['name']) ?>" data-row-include>
                                </td>
                                <td class="estimate-table__name"><input type="text" name="items[<?= $i ?>][name]" value="<?= e($item['name']) ?>" maxlength="180" required aria-label="Nombre"></td>
                                <td class="is-num" data-label="Gramos"><input type="number" name="items[<?= $i ?>][grams]" value="<?= e(number_value($item['grams'], 0)) ?>" min="0" max="20000" step="1" inputmode="numeric" aria-label="Gramos"></td>
                                <td class="is-num" data-label="kcal"><input type="number" name="items[<?= $i ?>][kcal]" value="<?= e(number_value($item['kcal'], 0)) ?>" min="0" max="99999" step="1" inputmode="numeric" required aria-label="Calorías" data-row-macro="kcal"></td>
                                <td class="is-num" data-label="Proteína"><input type="number" name="items[<?= $i ?>][protein_g]" value="<?= e(number_value($item['protein_g'], 1)) ?>" min="0" max="9999" step="0.1" inputmode="decimal" aria-label="Proteína" data-row-macro="protein_g"></td>
                                <td class="is-num" data-label="Hidratos"><input type="number" name="items[<?= $i ?>][carbs_g]" value="<?= e(number_value($item['carbs_g'], 1)) ?>" min="0" max="9999" step="0.1" inputmode="decimal" aria-label="Hidratos" data-row-macro="carbs_g"></td>
                                <td class="is-num" data-label="Grasa"><input type="number" name="items[<?= $i ?>][fat_g]" value="<?= e(number_value($item['fat_g'], 1)) ?>" min="0" max="9999" step="0.1" inputmode="decimal" aria-label="Grasa" data-row-macro="fat_g"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td></td>
                            <th scope="row">Total</th>
                            <td class="is-num" data-total="grams"><?= e(format_number($analysis['total']['grams'], 0)) ?></td>
                            <td class="is-num" data-total="kcal"><strong><?= e(format_number($analysis['total']['kcal'], 0)) ?></strong></td>
                            <td class="is-num" data-total="protein_g"><?= e(format_number($analysis['total']['protein_g'], 1)) ?></td>
                            <td class="is-num" data-total="carbs_g"><?= e(format_number($analysis['total']['carbs_g'], 1)) ?></td>
                            <td class="is-num" data-total="fat_g"><?= e(format_number($analysis['total']['fat_g'], 1)) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p class="field__hint">Desmarca lo que no comiste y corrige gramos o calorías si hace falta.</p>

            <div class="field-row mt-md">
                <div class="field">
                    <label for="meal_type">Añadir a</label>
                    <select id="meal_type" name="meal_type">
                        <?php foreach (MealEntry::MEAL_TYPES as $key => $label) : ?>
                            <option value="<?= e($key) ?>" <?= $key === $meal ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field field--check">
                    <label class="switch">
                        <input type="checkbox" name="as_single" value="1">
                        <span>Guardar como un solo plato («<?= e($analysis['title']) ?>»)</span>
                    </label>
                </div>
            </div>

            <div class="form-footer">
                <p class="card__note">Se guardará con la etiqueta «<?= $fromText ? 'texto' : 'foto' ?>» para distinguirlo de lo que has pesado.</p>
                <button type="submit" class="btn btn--primary"><?= icon('check') ?> Añadir al diario</button>
            </div>
        </form>
    </section>

    <?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>
<?php endif; ?>

<script src="<?= e(asset('js/photo.js')) ?>" defer></script>

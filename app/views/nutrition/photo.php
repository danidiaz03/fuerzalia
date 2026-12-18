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
    'high'   => ['label' => 'Bastante seguro',       'class' => 'tag--success'],
    'medium' => ['label' => 'Más o menos seguro',   'class' => 'tag--warning'],
    'low'    => ['label' => 'Poco seguro',  'class' => 'tag--danger'],
];
$diaryUrl = url('/nutricion') . '?fecha=' . $date;
$fromText = $analysis !== null && ($analysis['kind'] ?? 'photo') === 'text';
$formUrl  = url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $meal;
?>
<?php
$mealSegment = static function (string $name, string $current, string $idPrefix): string {
    $html = '<fieldset class="nd-fieldset"><legend class="nd-label">¿En qué comida?</legend><div class="nd-seg">';
    foreach (MealEntry::MEAL_TYPES as $key => $label) {
        $html .= '<label><input type="radio" name="' . e($name) . '" id="' . e($idPrefix . $key) . '" value="' . e($key) . '"'
            . ($key === $current ? ' checked' : '') . '><span>' . e($label) . '</span></label>';
    }

    return $html . '</div></fieldset>';
};
?>
<div class="page-head">
    <div class="page-head__main">
        <a class="back-link" href="<?= e($diaryUrl) ?>" aria-label="Volver a Comida"><?= icon('chevron-left') ?><span class="back-link__label">Comida</span></a>
        <h1 class="page-title"><?= $analysis === null ? 'Foto de la comida' : e($analysis['title']) ?></h1>
    </div>
</div>

<?php if (!$available) : ?>
    <div class="alert alert--warning" role="alert">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>El análisis con IA no está disponible. <?= e((string) $reason) ?> <a href="<?= e(url('/perfil')) ?>#ia">Ir al perfil</a></span>
    </div>
<?php endif; ?>

<div class="nf">
<?php if ($analysis === null) : ?>
    <!-- Paso 1: la foto -->
    <section class="nf-step" aria-label="Hacer una foto">
        <form method="post" action="<?= e(url('/nutricion/foto')) ?>" enctype="multipart/form-data"
              class="photo-form nf-form" data-photo-form data-submit-text="Analizando la foto…" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="entry_date" value="<?= e($date) ?>">

            <label class="dropzone nf-drop" for="photo" data-dropzone>
                <input type="file" id="photo" name="photo" accept="image/*" capture="environment"
                       class="dropzone__input" data-photo-input <?= $available ? '' : 'disabled' ?>>
                <img class="dropzone__preview" alt="Vista previa de la foto" hidden data-photo-preview>
                <span class="dropzone__idle" data-dropzone-idle>
                    <span class="dropzone__icon" aria-hidden="true"><?= icon('camera') ?></span>
                    <span class="dropzone__title">Hacer o elegir una foto</span>
                    <span class="dropzone__hint">Desde arriba, con luz y el plato entero</span>
                </span>
                <span class="dropzone__change" hidden data-dropzone-change><?= icon('camera') ?> Cambiar la foto</span>
                <span class="nf-drop__scan" aria-hidden="true"></span>
            </label>

            <p class="nf-busy" role="status">
                <span class="nf-busy__spin" aria-hidden="true"></span>
                <span><strong>Analizando la foto…</strong><span>Suele tardar unos segundos.</span></span>
            </p>

            <div class="field">
                <label for="hint">Una pista, si quieres</label>
                <input type="text" id="hint" name="hint" maxlength="500" enterkeyhint="done"
                       placeholder="Es media ración, lleva nata…">
                <span class="field__hint">Ayuda a acertar con la cantidad o con lo que no se ve.</span>
            </div>

            <?= $mealSegment('meal_type', $meal, 'meal-photo-') ?>

            <p class="field__error" data-photo-error hidden></p>

            <button type="submit" class="btn btn--primary btn--block" <?= $available ? '' : 'disabled' ?> data-photo-submit>
                <?= icon('sparkles') ?> Analizar la foto
            </button>
            <p class="nf-note">
                Te quedan <?= e((string) $quota['left']) ?> de <?= e((string) $quota['limit']) ?> fotos hoy.
                La foto solo se usa para analizarla; no se guarda.
            </p>
        </form>
    </section>

    <!-- Alternativa: describir la comida con palabras -->
    <section class="nf-step" id="texto" aria-labelledby="texto-title">
        <h2 class="nf-h" id="texto-title">¿Qué has comido?</h2>
        <form method="post" action="<?= e(url('/nutricion/texto')) ?>"
              class="text-meal-form nf-form" data-text-form data-submit-text="Calculando…" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="entry_date" value="<?= e($date) ?>">

            <div class="field">
                <label for="text">Cuéntalo con palabras</label>
                <textarea id="text" name="text" rows="4" maxlength="<?= e((string) $textMax) ?>" required
                          placeholder="Dos huevos fritos y una tostada de pan con aceite"
                          data-text-input <?= $available ? '' : 'disabled' ?>><?= e(old('text')) ?></textarea>
                <span class="field__hint">Cuanto más detalle (cantidades, cómo está hecho), mejor.</span>
            </div>

            <?= $mealSegment('meal_type', $meal, 'meal-text-') ?>

            <p class="field__error" data-text-error hidden></p>

            <button type="submit" class="btn btn--primary btn--block" <?= $available ? '' : 'disabled' ?> data-text-submit>
                Calcular
            </button>
            <p class="nf-note">Te quedan <?= e((string) $textQuota['left']) ?> de <?= e((string) $textQuota['limit']) ?> descripciones hoy.</p>
        </form>
    </section>

<?php else : ?>
    <!-- Paso 2: revisar -->
    <?php
    $confidence = $confidenceLabels[$analysis['confidence']] ?? $confidenceLabels['medium'];
    $confIcon   = ($analysis['confidence'] ?? 'medium') === 'high' ? 'check' : (($analysis['confidence'] ?? '') === 'low' ? 'alert' : 'info');
    ?>
    <div class="nf-result">
        <p class="nf-conf nf-conf--<?= e((string) ($analysis['confidence'] ?? 'medium')) ?>">
            <?= icon($confIcon) ?> <?= e($confidence['label']) ?> · revisa las cantidades
        </p>

        <?php if ($analysis['notes'] !== '') : ?>
            <p class="nf-note"><?= e($analysis['notes']) ?></p>
        <?php endif; ?>
        <?php if ($fromText && !empty($analysis['text'])) : ?>
            <p class="nf-note">Tu descripción: «<?= e($analysis['text']) ?>»</p>
        <?php elseif (!empty($analysis['hint'])) : ?>
            <p class="nf-note">Tu pista: «<?= e($analysis['hint']) ?>»</p>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/nutricion/comidas/estimada')) ?>" class="nf-form" data-estimate-form>
            <?= csrf_field() ?>
            <input type="hidden" name="entry_date" value="<?= e($date) ?>">
            <input type="hidden" name="source" value="<?= $fromText ? 'ai_text' : 'ai_photo' ?>">
            <input type="hidden" name="title" value="<?= e($analysis['title']) ?>">

            <?php // Lo que se quería saber, en grande y lo primero. Se recalcula al editar. ?>
            <section class="nf-total" aria-label="Total" aria-live="polite">
                <p class="nf-total__kcal">
                    <span>≈&nbsp;<strong data-total="kcal"><?= e(format_number($analysis['total']['kcal'], 0)) ?></strong></span>
                    <span class="nf-total__unit">kcal</span>
                </p>
                <div class="nf-total__macros">
                    <div><strong><span data-total="protein_g"><?= e(format_number($analysis['total']['protein_g'], 0)) ?></span>&nbsp;g</strong><span>proteína</span></div>
                    <div><strong><span data-total="carbs_g"><?= e(format_number($analysis['total']['carbs_g'], 0)) ?></span>&nbsp;g</strong><span>hidratos</span></div>
                    <div><strong><span data-total="fat_g"><?= e(format_number($analysis['total']['fat_g'], 0)) ?></span>&nbsp;g</strong><span>grasa</span></div>
                </div>
            </section>

            <section class="nf-items" aria-labelledby="nf-items-title">
                <h2 class="nf-h" id="nf-items-title">Lo que vemos en el plato</h2>
                <div class="nf-items__list" data-estimate-table>
                    <?php foreach ($analysis['items'] as $i => $item) : ?>
                        <?php require VIEWS_PATH . '/nutrition/_estimate-item.php'; ?>
                    <?php endforeach; ?>
                </div>
                <template data-estimate-template>
                    <?php
                    $i    = '__N__';
                    $item = ['name' => '', 'grams' => 100, 'kcal' => 0, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0];
                    $isNewItem = true;
                    require VIEWS_PATH . '/nutrition/_estimate-item.php';
                    $isNewItem = false;
                    ?>
                </template>
                <button type="button" class="nf-add-item" data-estimate-add hidden><?= icon('plus') ?> Añadir algo que falte</button>
                <p class="field__hint" data-total-grams-wrap>En total, unos <span data-total="grams"><?= e(format_number($analysis['total']['grams'], 0)) ?></span> g.</p>
            </section>

            <?= $mealSegment('meal_type', $meal, 'meal-save-') ?>

            <label class="nf-switch switch">
                <span>Guardarlo como un solo plato («<?= e($analysis['title']) ?>»)</span>
                <input type="checkbox" name="as_single" value="1">
            </label>

            <div class="nf-actions">
                <button type="submit" class="btn btn--primary btn--block">
                    <span>Añadir al diario · <span data-total="kcal"><?= e(format_number($analysis['total']['kcal'], 0)) ?></span>&nbsp;kcal</span>
                </button>
                <?php if ($fromText) : ?>
                    <a class="btn btn--secondary btn--block" href="<?= e($formUrl) ?>"><?= icon('camera') ?> Mejor con una foto</a>
                <?php else : ?>
                    <a class="btn btn--secondary btn--block" href="<?= e($formUrl) ?>#texto"><?= icon('text') ?> No es esto: describirla con palabras</a>
                <?php endif; ?>
                <p class="nf-note">Es una estimación hecha con IA<?= $fromText ? '' : ' a partir de la foto' ?>. Las cantidades pueden variar. Se guarda marcado «<?= $fromText ? 'descrito con palabras' : 'desde una foto' ?>».</p>
            </div>
        </form>
    </div>

    <?php require VIEWS_PATH . '/partials/ai-disclaimer.php'; ?>
<?php endif; ?>
</div>

<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>
<script src="<?= e(asset('js/photo.js')) ?>" defer></script>

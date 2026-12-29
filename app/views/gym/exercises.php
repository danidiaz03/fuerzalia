<?php
/**
 * Ejercicios (rediseño «Patio»): buscador, filtros por músculo y material
 * (filtro-ejercicios.js; sin JavaScript, enlaces normales) y la lista
 * agrupada (los tuyos primero y luego por letra). Cada fila se despliega
 * con la técnica en vídeo, la imagen, tus récords y tu nota. «Crear» abre
 * una hoja con el formulario del ejercicio propio.
 *
 * @var array<int, array<string, mixed>> $exercises
 * @var string|null                      $group
 * @var string                           $search
 * @var string|null                      $equipment
 * @var array<int, string>               $notes    chuleta del usuario por ejercicio
 * @var array<int, array<string, mixed>> $records  último récord por ejercicio
 * @var array<int, array<int, array<string, mixed>>> $repRecords entrenar-mejor: récords por rango
 */

$esAdmin = (string) (Auth::user()['role'] ?? 'user') === 'admin';

// Grupos de la lista: «Creados por ti» y luego por la inicial.
$gyGroups = [];
foreach ($exercises as $exercise) {
    if ((int) $exercise['is_custom'] === 1) {
        $gyGroups['Creados por ti'][] = $exercise;
        continue;
    }
    $letter = mb_strtoupper(mb_substr(normalize_text((string) $exercise['name']), 0, 1)) ?: '#';
    $gyGroups[$letter][] = $exercise;
}
$gyCustom = $gyGroups['Creados por ti'] ?? null;
unset($gyGroups['Creados por ti']);
ksort($gyGroups, SORT_STRING);
if ($gyCustom !== null) {
    $gyGroups = ['Creados por ti' => $gyCustom] + $gyGroups;
}

$gyCreateOpen = has_error('name');
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gym') ?>
        <h1 class="page-title">Ejercicios</h1>
        <details class="sheet gy-sheet gy-head-act" data-ex-create-sheet<?= $gyCreateOpen ? ' open' : '' ?>>
            <summary class="sheet__trigger btn btn--primary gy-head-act"><?= icon('plus') ?> Crear</summary>
            <div class="sheet__panel" role="dialog" aria-labelledby="gy-newex-title">
                <div class="sheet__head">
                    <h2 class="sheet__title" id="gy-newex-title">Nuevo ejercicio</h2>
                    <button type="button" class="gy-icon-btn" data-sheet-close aria-label="Cancelar"><?= icon('x') ?></button>
                </div>
                <form method="post" action="<?= e(url('/gym/ejercicios')) ?>" class="gy-sheet__body" novalidate>
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="name">Nombre</label>
                        <input type="text" id="name" name="name" maxlength="120" required enterkeyhint="next"
                               placeholder="Remo en la máquina del gym"
                               value="<?= e(old('name')) ?>" class="<?= has_error('name') ? 'has-error' : '' ?>">
                        <?php if (has_error('name')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('name')) ?></p><?php endif; ?>
                    </div>

                    <fieldset class="gy-pick">
                        <legend>Músculo principal</legend>
                        <?php foreach (Exercise::MUSCLE_GROUPS as $key => $label) : ?>
                            <label>
                                <input type="radio" name="muscle_group" value="<?= e($key) ?>" <?= old('muscle_group', 'chest') === $key ? 'checked' : '' ?>>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <fieldset class="gy-pick">
                        <legend>Material</legend>
                        <?php $firstEquipment = array_key_first(Exercise::EQUIPMENT); ?>
                        <?php foreach (Exercise::EQUIPMENT as $key => $label) : ?>
                            <label>
                                <input type="radio" name="equipment" value="<?= e($key) ?>" <?= old('equipment', $firstEquipment) === $key ? 'checked' : '' ?>>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <label class="switch gy-switch-row">
                        <span>Se hace con cada lado por separado</span>
                        <input type="checkbox" name="is_unilateral" value="1">
                    </label>

                    <div class="field">
                        <label for="notes">Nota (opcional)</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="Agarre, ajuste de la máquina…"><?= e(old('notes')) ?></textarea>
                    </div>

                    <p class="gy-note">La foto o el vídeo de la técnica se añaden después, desde la lista.</p>
                    <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
                </form>
            </div>
        </details>
    </div>
</div>

<?php
// Enlaces de las fichas: cambian un filtro y conservan los otros (sin JS).
$gyFilterUrl = static fn (array $change): string => url('/gym/ejercicios') . rtrim('?' . http_build_query(array_filter(
    array_merge(['q' => $search, 'grupo' => $group, 'material' => $equipment], $change),
    static fn ($v): bool => (string) $v !== ''
)), '?');
$gyMatches = [];
foreach ($exercises as $exercise) {
    if (Exercise::matches($exercise, $search, $group, $equipment)) {
        $gyMatches[(int) $exercise['id']] = true;
    }
}
$gyFiltered = $search !== '' || $group !== null || $equipment !== null;
$gyChipRows = [
    ['grupo', 'Músculo', 'Todos los músculos', Exercise::MUSCLE_GROUPS, $group, 'data-ex-groups'],
    ['material', 'Material', 'Todo el material', Exercise::EQUIPMENT, $equipment, 'data-ex-equipment'],
];
?>
<div class="gy-page gy-narrow gy-exs" data-ex-catalogue data-group="<?= e((string) $group) ?>" data-equipment="<?= e((string) $equipment) ?>">
    <div class="gy-exfilter">
        <form method="get" action="<?= e(url('/gym/ejercicios')) ?>" role="search">
            <label class="gy-search">
                <?= icon('search') ?>
                <span class="sr-only">Buscar un ejercicio</span>
                <input type="search" name="q" value="<?= e($search) ?>" autocomplete="off" enterkeyhint="search" placeholder="Nombre, músculo o material">
            </label>
            <?php if ($group !== null) : ?><input type="hidden" name="grupo" value="<?= e($group) ?>"><?php endif; ?>
            <?php if ($equipment !== null) : ?><input type="hidden" name="material" value="<?= e($equipment) ?>"><?php endif; ?>
        </form>
        <?php foreach ($gyChipRows as [$gyParam, $gyRowLabel, $gyAll, $gyOptions, $gyChosen, $gyAttr]) : ?>
            <div class="gy-chips" role="group" aria-label="<?= e($gyRowLabel) ?>" <?= $gyAttr ?>>
                <?php foreach (['' => $gyAll] + $gyOptions as $key => $label) : ?>
                    <?php $gyOn = (string) $gyChosen === (string) $key; ?>
                    <a class="chip<?= $gyOn ? ' is-active' : '' ?>" data-value="<?= e((string) $key) ?>" <?= $gyOn ? 'aria-current="true"' : '' ?>
                       href="<?= e($gyFilterUrl([$gyParam => (string) $key])) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="gy-excount">
        <p class="gy-note" role="status" data-ex-count><?= e(plural(count($gyMatches), 'ejercicio', 'ejercicios')) ?></p>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/ejercicios')) ?>" data-ex-clear<?= $gyFiltered ? '' : ' hidden' ?>><?= icon('x') ?> Quitar filtros</a>
    </div>

    <div class="gy-empty" data-ex-empty<?= $gyMatches === [] ? '' : ' hidden' ?>>
        <p>No hay ejercicios que coincidan. Prueba con menos filtros o créalo tú.</p>
        <button type="button" class="btn btn--primary" data-ex-create hidden><?= icon('plus') ?> Crear este ejercicio</button>
        <a class="btn btn--secondary" href="<?= e(url('/gym/ejercicios')) ?>" data-ex-clear-too><?= icon('x') ?> Quitar filtros</a>
    </div>

    <?php foreach ($gyGroups as $gyTitle => $gyItems) : ?>
        <?php $gyAny = array_filter($gyItems, static fn (array $x): bool => isset($gyMatches[(int) $x['id']])) !== []; ?>
        <section class="gy-sec" aria-label="<?= e((string) $gyTitle) ?>" data-ex-section<?= $gyAny ? '' : ' hidden' ?>>
            <h2 class="gy-sec__title"><?= e((string) $gyTitle) ?></h2>
            <div class="gy-list gy-list--ex">
                <?php foreach ($gyItems as $exercise) : ?>
                    <?php
                    $esPropio  = (int) $exercise['is_custom'] === 1;
                    $tieneFoto = Exercise::hasMedia($exercise);
                    $fotoLia   = ExercisePatternService::thumbnail($exercise);
                    $campoId   = (string) $exercise['id'];
                    $nota      = $notes[(int) $exercise['id']] ?? '';
                    $record    = $records[(int) $exercise['id']] ?? null;
                    $rangos    = $repRecords[(int) $exercise['id']] ?? [];
                    $tieneVideo = ExerciseVideoService::isValid($exercise['video_url'] ?? null);
                    ?>
                    <details class="gy-exitem" id="ej-<?= e($campoId) ?>" data-ex-item
                             data-group="<?= e((string) $exercise['muscle_group']) ?>" data-equipment="<?= e((string) $exercise['equipment']) ?>"
                             data-text="<?= e(Exercise::searchText($exercise)) ?>"<?= isset($gyMatches[(int) $exercise['id']]) ? '' : ' hidden' ?>>
                        <summary class="gy-row">
                            <span class="gy-exthumb">
                                <?php if ($fotoLia !== null) : ?>
                                    <img class="lia-thumb" src="<?= e(asset($fotoLia)) ?>" alt="" width="44" height="44" loading="lazy" decoding="async">
                                <?php elseif ($tieneFoto) : ?>
                                    <?php $mediaSize = 'sm'; require VIEWS_PATH . '/partials/exercise-media.php'; ?>
                                <?php else : ?>
                                    <?= icon($tieneVideo ? 'play' : 'dumbbell') ?>
                                <?php endif; ?>
                            </span>
                            <span class="gy-row__main">
                                <span class="gy-row__t"><?= e($exercise['name']) ?></span>
                                <span class="gy-row__s">
                                    <?= e(Exercise::groupLabel($exercise['muscle_group'])) ?>
                                    · <?= e(mb_strtolower(Exercise::equipmentLabel($exercise['equipment']))) ?>
                                    <?php if ((int) $exercise['is_unilateral'] === 1) : ?> · por lado<?php endif; ?>
                                </span>
                            </span>
                            <?php if ($record !== null) : ?>
                                <span class="gy-row__pr" title="Tienes récord"><?= icon('trophy') ?><span class="sr-only">Con récord</span></span>
                            <?php endif; ?>
                            <span class="gy-row__chev gy-exitem__chev"><?= icon('chevron-down') ?></span>
                        </summary>

                        <div class="gy-exitem__body">
                            <?php if ($tieneFoto && $fotoLia === null) : ?>
                                <?php $mediaSize = 'md'; require VIEWS_PATH . '/partials/exercise-media.php'; ?>
                            <?php endif; ?>

                            <?php if ($record !== null) : ?>
                                <p class="gy-flag gy-flag--ok"><?= icon('trophy') ?>
                                    Récord: <?= e(PersonalRecord::kindLabel((string) $record['kind'])) ?>
                                    <?= e(format_number((float) $record['value'], 1)) ?> kg
                                    · <?= e(format_date(substr((string) $record['achieved_at'], 0, 10))) ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($rangos !== []) : ?>
                                <div class="gy-rm">
                                    <p class="gy-note">Lo más que has levantado de verdad a cada número de repeticiones:</p>
                                    <ul class="gy-rm__list">
                                        <?php foreach ($rangos as $rango) : ?>
                                            <li><span><?= e((string) $rango['label']) ?></span><strong><?= e(format_number((float) $rango['value'], 1)) ?> kg</strong></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <?php if ($nota !== '') : ?>
                                <p class="gy-note"><?= icon('edit') ?> Tu nota: <?= e($nota) ?></p>
                            <?php endif; ?>

                            <div class="gy-exitem__video">
                                <?php if (ExercisePatternService::replacesVideo($exercise)) : ?>
                                    <?php $liaVideo = ExercisePatternService::video((string) $exercise['name'], (string) $exercise['muscle_group'], (string) $exercise['equipment']); ?>
                                    <?php require VIEWS_PATH . '/partials/lia-video.php'; ?>
                                <?php else : ?>
                                    <?php $videoCompact = false; require VIEWS_PATH . '/partials/exercise-video.php'; ?>
                                <?php endif; ?>
                            </div>

                            <a class="gy-act" href="<?= e(url('/gym/ejercicios/' . $exercise['id'])) ?>">
                                <span class="gy-act__icon"><?= icon('book') ?></span>
                                <span class="gy-act__text"><span class="gy-act__t">Técnica y ficha completa</span><span class="gy-act__s">Qué trabaja, tu mejor marca y tus últimas series</span></span>
                                <?= icon('chevron-right', 'gy-sub__chev') ?>
                            </a>

                            <?php if ($esPropio || $esAdmin) : ?>
                                <details class="gy-sub">
                                    <summary class="gy-act">
                                        <span class="gy-act__icon"><?= icon('video') ?></span>
                                        <span class="gy-act__text"><span class="gy-act__t"><?= $tieneVideo ? 'Cambiar el vídeo' : 'Añadir un vídeo' ?></span><span class="gy-act__s">Enlace de YouTube o Vimeo</span></span>
                                        <?= icon('chevron-down', 'gy-sub__chev') ?>
                                    </summary>
                                    <form method="post" class="gy-sub__body" action="<?= e(url('/gym/ejercicios/' . $exercise['id'] . '/video')) ?>">
                                        <?= csrf_field() ?>
                                        <div class="field">
                                            <label for="video-<?= e($campoId) ?>">Enlace del vídeo</label>
                                            <input type="url" id="video-<?= e($campoId) ?>" name="video_url" inputmode="url"
                                                   value="<?= e($exercise['video_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=…">
                                            <p class="field__hint">Vacío y guardar quita el vídeo.<?= $esAdmin && !$esPropio ? ' Como administrador lo cambias para todo el mundo.' : '' ?></p>
                                        </div>
                                        <button type="submit" class="btn btn--secondary btn--sm"><?= icon('check') ?> Guardar vídeo</button>
                                    </form>
                                </details>
                            <?php endif; ?>

                            <?php if ($esPropio) : ?>
                                <details class="gy-sub">
                                    <summary class="gy-act">
                                        <span class="gy-act__icon"><?= icon('image') ?></span>
                                        <span class="gy-act__text"><span class="gy-act__t"><?= $tieneFoto ? 'Cambiar la imagen' : 'Añadir una imagen o GIF' ?></span><span class="gy-act__s">Hasta 3 MB: GIF, JPG, PNG o WEBP</span></span>
                                        <?= icon('chevron-down', 'gy-sub__chev') ?>
                                    </summary>
                                    <div class="gy-sub__body">
                                        <form method="post" class="gy-sheet__body" enctype="multipart/form-data"
                                              action="<?= e(url('/gym/ejercicios/' . $exercise['id'] . '/imagen')) ?>">
                                            <?= csrf_field() ?>
                                            <div class="field">
                                                <label for="media-<?= e($campoId) ?>">Imagen o GIF</label>
                                                <input type="file" id="media-<?= e($campoId) ?>" name="media" accept="image/gif,image/jpeg,image/png,image/webp">
                                            </div>
                                            <div class="field">
                                                <label for="media-alt-<?= e($campoId) ?>">Segunda foto (opcional)</label>
                                                <input type="file" id="media-alt-<?= e($campoId) ?>" name="media_alt" accept="image/gif,image/jpeg,image/png,image/webp">
                                                <p class="field__hint">Con dos fotos (posición inicial y final) se alternan y se ve el movimiento.</p>
                                            </div>
                                            <div class="field">
                                                <label for="credit-<?= e($campoId) ?>">Autoría (opcional)</label>
                                                <input type="text" id="credit-<?= e($campoId) ?>" name="media_credit" maxlength="180"
                                                       value="<?= e($exercise['media_credit'] ?? '') ?>" placeholder="De dónde sale la imagen">
                                            </div>
                                            <button type="submit" class="btn btn--secondary btn--sm"><?= icon('check') ?> Guardar imagen</button>
                                        </form>
                                        <?php if ($tieneFoto) : ?>
                                            <form method="post" action="<?= e(url('/gym/ejercicios/' . $exercise['id'] . '/imagen/quitar')) ?>"
                                                  data-confirm="Se borrará la imagen de «<?= e($exercise['name']) ?>». ¿Continuar?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn--sm gy-btn-danger-text"><?= icon('trash') ?> Quitar la imagen</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </details>

                                <form method="post" action="<?= e(url('/gym/ejercicios/' . $exercise['id'] . '/borrar')) ?>"
                                      data-confirm="¿Seguro que quieres borrar «<?= e($exercise['name']) ?>»?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="gy-act gy-act--danger">
                                        <span class="gy-act__icon"><?= icon('trash') ?></span>
                                        <span class="gy-act__text"><span class="gy-act__t">Borrar este ejercicio</span><span class="gy-act__s">Tus entrenos con él se conservan</span></span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
<script src="<?= e(asset('js/filtro-ejercicios.js')) ?>" defer></script>
<script src="<?= e(asset('js/video.js')) ?>" defer></script>

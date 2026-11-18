<?php
/**
 * Catálogo de ejercicios: globales y personalizados.
 *
 * @var array<int, array<string, mixed>> $exercises
 * @var string|null                      $group
 * @var string                           $search
 * @var int                              $customCount
 * @var array<int, string>               $notes    chuleta del usuario por ejercicio
 * @var array<int, array<string, mixed>> $records  último récord por ejercicio
 * @var array<int, array<int, array<string, mixed>>> $repRecords entrenar-mejor: récords por rango
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym', 'Gimnasio') ?>
        <h1 class="page-title">Ejercicios</h1>
        <p class="page-lead">
            <?= e(plural(count($exercises), 'ejercicio visible', 'ejercicios visibles')) ?> · <?= e(plural((int) $customCount, 'creado por ti', 'creados por ti')) ?>.
            Los del catálogo son comunes a todos; los tuyos llevan la etiqueta «propio».
        </p>
    </div>
</div>

<!-- Filtros -->
<section class="card">
    <form method="get" action="<?= e(url('/gym/ejercicios')) ?>" class="filter-form">
        <div class="field">
            <label for="q">Buscar</label>
            <input type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Press, sentadilla…">
        </div>

        <div class="field">
            <label for="grupo">Grupo muscular</label>
            <select id="grupo" name="grupo">
                <option value="">Todos</option>
                <?php foreach (Exercise::MUSCLE_GROUPS as $key => $label) : ?>
                    <option value="<?= e($key) ?>" <?= $group === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field field--actions">
            <button type="submit" class="btn btn--secondary">Filtrar</button>
            <?php if ($search !== '' || $group !== null) : ?>
                <a class="btn btn--ghost" href="<?= e(url('/gym/ejercicios')) ?>">Limpiar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- Crear ejercicio propio -->
<section class="card">
    <details <?= has_error('name') ? 'open' : '' ?>>
        <summary class="details-summary">Añadir un ejercicio propio</summary>

        <form method="post" action="<?= e(url('/gym/ejercicios')) ?>" class="mt-md" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" maxlength="120" required
                       value="<?= e(old('name')) ?>"
                       class="<?= has_error('name') ? 'has-error' : '' ?>">
                <?php if (has_error('name')) : ?><p class="field__error"><?= e(error_for('name')) ?></p><?php endif; ?>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="muscle_group">Grupo muscular</label>
                    <select id="muscle_group" name="muscle_group">
                        <?php foreach (Exercise::MUSCLE_GROUPS as $key => $label) : ?>
                            <option value="<?= e($key) ?>" <?= old('muscle_group') === $key ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="equipment">Material</label>
                    <select id="equipment" name="equipment">
                        <?php foreach (Exercise::EQUIPMENT as $key => $label) : ?>
                            <option value="<?= e($key) ?>" <?= old('equipment') === $key ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <label class="switch">
                <input type="checkbox" name="is_unilateral" value="1">
                <span>Es unilateral (se registra por lado)</span>
            </label>

            <div class="field mt-md">
                <label for="notes">Notas (opcional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="500"><?= e(old('notes')) ?></textarea>
            </div>

            <button type="submit" class="btn btn--primary">Añadir ejercicio</button>
        </form>
    </details>
</section>

<!-- Listado -->
<section class="card">
    <?php if ($exercises === []) : ?>
        <div class="empty-state">
            <p>No hay ejercicios que coincidan con el filtro.</p>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/gym/ejercicios')) ?>"><?= icon('x') ?> Quitar el filtro</a>
        </div>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($exercises as $exercise) : ?>
                <?php
                $esPropio  = (int) $exercise['is_custom'] === 1;
                $esAdmin   = (string) (Auth::user()['role'] ?? 'user') === 'admin';
                $tieneFoto = Exercise::hasMedia($exercise);
                $campoId   = (string) $exercise['id'];
                $nota      = $notes[(int) $exercise['id']] ?? '';
                $record    = $records[(int) $exercise['id']] ?? null;
                // entrenar-mejor: ficha con los récords por rango de repeticiones.
                $rangos    = $repRecords[(int) $exercise['id']] ?? [];
                ?>
                <li class="list__item list__item--media" id="ej-<?= e($campoId) ?>">
                    <?php
                    // Miniatura del movimiento, si el ejercicio tiene imagen.
                    $mediaSize = 'sm';
                    require VIEWS_PATH . '/partials/exercise-media.php';
                    ?>

                    <div class="list__body">
                        <span>
                            <?= e($exercise['name']) ?>
                            <?php if ($esPropio) : ?>
                                <span class="tag">propio</span>
                            <?php endif; ?>
                            <?php if ((int) $exercise['is_unilateral'] === 1) : ?>
                                <span class="tag tag--muted">unilateral</span>
                            <?php endif; ?>
                        </span>

                        <?php if ($record !== null) : ?>
                            <span class="tag tag--success">
                                Récord: <?= e(PersonalRecord::kindLabel((string) $record['kind'])) ?>
                                <?= e(format_number((float) $record['value'], 1)) ?> kg
                                · <?= e(format_date(substr((string) $record['achieved_at'], 0, 10))) ?>
                            </span>
                        <?php endif; ?>

                        <?php if ($rangos !== []) : ?>
                            <!-- entrenar-mejor: ficha de récords por rango -->
                            <details class="rm-card">
                                <summary class="details-summary details-summary--sm">
                                    <?= icon('trophy') ?> Ficha de récords
                                </summary>
                                <p class="field__hint">
                                    El mejor peso que has levantado de verdad a cada número de
                                    repeticiones o más. No es una estimación.
                                </p>
                                <ul class="rm-list">
                                    <?php foreach ($rangos as $rango) : ?>
                                        <li class="rm-list__item">
                                            <span class="rm-list__label"><?= e((string) $rango['label']) ?></span>
                                            <strong><?= e(format_number((float) $rango['value'], 1)) ?> kg</strong>
                                            <small>a <?= e((string) $rango['reps']) ?> repeticiones o más</small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                        <?php endif; ?>

                        <?php if ($nota !== '') : ?>
                            <span class="exercise-note-chip">
                                <?= icon('edit') ?> <?= e($nota) ?>
                            </span>
                        <?php endif; ?>

                        <span class="list__meta">
                            <?= e(Exercise::groupLabel($exercise['muscle_group'])) ?>
                            · <?= e(Exercise::equipmentLabel($exercise['equipment'])) ?>

                            <?php if ($esPropio) : ?>
                                <form method="post"
                                      action="<?= e(url('/gym/ejercicios/' . $exercise['id'] . '/borrar')) ?>"
                                      class="inline-form"
                                      data-confirm="¿Seguro que quieres borrar «<?= e($exercise['name']) ?>»?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn-link btn-link--danger"><?= icon('trash') ?> Borrar</button>
                                </form>
                            <?php endif; ?>
                        </span>

                        <!-- Vídeo de la técnica: fachada que solo carga el reproductor al pulsar -->
                        <details class="video-details">
                            <summary class="details-summary details-summary--sm">
                                <?= icon('video') ?> <?= ExerciseVideoService::isValid($exercise['video_url'] ?? null) ? 'Ver cómo se hace' : 'Vídeo de la técnica' ?>
                            </summary>
                            <?php $videoCompact = false; require VIEWS_PATH . '/partials/exercise-video.php'; ?>

                            <?php if ($esPropio || $esAdmin) : ?>
                                <form method="post" class="video-form mt-md"
                                      action="<?= e(url('/gym/ejercicios/' . $exercise['id'] . '/video')) ?>">
                                    <?= csrf_field() ?>
                                    <div class="field">
                                        <label for="video-<?= e($campoId) ?>">Enlace del vídeo (YouTube o Vimeo)</label>
                                        <input type="url" id="video-<?= e($campoId) ?>" name="video_url"
                                               value="<?= e($exercise['video_url'] ?? '') ?>"
                                               placeholder="https://www.youtube.com/watch?v=…">
                                        <p class="field__hint">Déjalo vacío y guarda para quitar el vídeo.<?= $esAdmin && !$esPropio ? ' Como administrador cambias el vídeo del catálogo para todo el mundo.' : '' ?></p>
                                    </div>
                                    <button type="submit" class="btn btn--secondary btn--sm"><?= icon('check') ?> Guardar vídeo</button>
                                </form>
                            <?php endif; ?>
                        </details>

                        <?php if ($esPropio) : ?>
                            <details class="media-editor">
                                <summary class="details-summary details-summary--sm">
                                    <?= icon('image') ?>
                                    <?= $tieneFoto ? 'Cambiar la imagen' : 'Añadir una imagen o GIF' ?>
                                </summary>

                                <form method="post" class="mt-md"
                                      action="<?= e(url('/gym/ejercicios/' . $exercise['id'] . '/imagen')) ?>"
                                      enctype="multipart/form-data">
                                    <?= csrf_field() ?>

                                    <div class="field">
                                        <label for="media-<?= e($campoId) ?>">Imagen o GIF</label>
                                        <input type="file" id="media-<?= e($campoId) ?>" name="media"
                                               accept="image/gif,image/jpeg,image/png,image/webp">
                                    </div>

                                    <div class="field">
                                        <label for="media-alt-<?= e($campoId) ?>">Segunda foto (opcional)</label>
                                        <input type="file" id="media-alt-<?= e($campoId) ?>" name="media_alt"
                                               accept="image/gif,image/jpeg,image/png,image/webp">
                                        <p class="field__hint">
                                            Con un GIF basta. Si subes dos fotos (posición inicial y final),
                                            se alternan solas y se ve el movimiento.
                                        </p>
                                    </div>

                                    <div class="field">
                                        <label for="credit-<?= e($campoId) ?>">Autoría (opcional)</label>
                                        <input type="text" id="credit-<?= e($campoId) ?>" name="media_credit"
                                               maxlength="180" value="<?= e($exercise['media_credit'] ?? '') ?>"
                                               placeholder="De dónde sale la imagen, si hay que citarla">
                                    </div>

                                    <p class="field__hint">Máximo 3 MB. Formatos: GIF, JPG, PNG o WEBP.</p>

                                    <button type="submit" class="btn btn--primary btn--sm">Guardar imagen</button>
                                </form>

                                <?php if ($tieneFoto) : ?>
                                    <form method="post" class="mt-sm"
                                          action="<?= e(url('/gym/ejercicios/' . $exercise['id'] . '/imagen/quitar')) ?>"
                                          data-confirm="Se borrará la imagen de «<?= e($exercise['name']) ?>». ¿Continuar?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn-link btn-link--danger">Quitar la imagen</button>
                                    </form>
                                <?php endif; ?>
                            </details>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<script src="<?= e(asset('js/video.js')) ?>" defer></script>

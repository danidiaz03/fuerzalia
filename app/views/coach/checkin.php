<?php
/**
 * Check-in semanal del cliente: un minuto de formulario.
 *
 * Tres respuestas por pregunta (se guardan como 1, 3 y 5 en la escala de
 * siempre), el peso, fotos de progreso si deja que su entrenador las vea
 * y lo que quiera contarle.
 *
 * @var array<string, mixed>|null $due
 * @var array<string, mixed>|null $assignment
 * @var array<int, array<string, mixed>> $photos
 * @var array<string, mixed>|null $lastWeight
 * @var bool $sharePhotos
 * @var bool $shareBody
 */

$coach = $due !== null ? explode(' ', trim((string) $due['assignment']['coach_name']))[0] : '';
?>
<div class="soc soc--flow">
    <div class="page-head soc-flow-head">
        <div class="page-head__main">
            <a class="back-link" href="<?= e(url('/mi-entrenador')) ?>" aria-label="Cerrar el check-in">
                <?= icon('x') ?><span class="back-link__label">Cerrar</span>
            </a>
            <span class="soc-headtext">
                <strong>Check-in semanal</strong>
                <?php if ($due !== null) : ?>
                    <span class="soc-muted">Para <?= e($coach) ?>, tu entrenador</span>
                <?php endif; ?>
            </span>
        </div>
    </div>
    <h1 class="soc-sr">Check-in semanal</h1>

    <?php if ($due === null) : ?>
        <section class="soc-tint soc-empty">
            <span class="soc-empty__icon"><?= icon('check') ?></span>
            <strong><?= $assignment === null ? 'No sigues ningún programa' : 'Esta semana ya está' ?></strong>
            <span class="soc-muted">
                <?= $assignment === null
                    ? 'Cuando tu entrenador te mande uno, el check-in aparecerá aquí.'
                    : 'Esta semana no toca check-in o ya lo mandaste. ¡Gracias!' ?>
            </span>
            <a class="btn btn--secondary" href="<?= e(url('/mi-entrenador')) ?>">Volver a Mi entrenador</a>
        </section>
    <?php else : ?>
        <form method="post" action="<?= e(url('/mi-programa/checkin')) ?>" class="soc-form" novalidate>
            <?= csrf_field() ?>

            <?php if ($shareBody) : ?>
            <label class="soc-tint soc-weight">
                <span>Peso de esta semana</span>
                <span class="soc-unit soc-unit--inline">
                    <input type="text" id="weight_kg" name="weight_kg" inputmode="decimal" maxlength="6"
                           placeholder="—" aria-label="Peso de esta semana en kilos"
                           value="<?= e($lastWeight !== null ? number_value((float) $lastWeight['weight_kg'], 1) : '') ?>">
                    <span aria-hidden="true">kg</span>
                </span>
            </label>
            <?php endif; ?>

            <?php foreach (Checkin::PREGUNTAS as $campo => [$pregunta, , $opciones]) : ?>
                <fieldset class="soc-fieldset">
                    <legend class="soc-legend"><?= e($pregunta) ?></legend>
                    <div class="soc-pick soc-pick--3">
                        <?php foreach ($opciones as $i => $opcion) : ?>
                            <?php $valor = [1, 3, 5][$i]; ?>
                            <label class="soc-pick__item">
                                <input type="radio" name="<?= e($campo) ?>" value="<?= e((string) $valor) ?>"
                                    <?= $valor === 3 ? 'checked' : '' ?>>
                                <span><?= e($opcion) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>

            <?php if ($sharePhotos) : ?>
                <fieldset class="soc-fieldset">
                    <legend class="soc-legend">Fotos (solo las ve <?= e($coach) ?>)</legend>
                    <?php if ($photos === []) : ?>
                        <a class="soc-photo-add" href="<?= e(url('/cuerpo/fotos')) ?>">
                            <?= icon('camera') ?> Hacer fotos de progreso
                        </a>
                    <?php else : ?>
                        <div class="soc-photo-pick">
                            <?php foreach (array_slice($photos, 0, 9) as $photo) : ?>
                                <label class="soc-photo-pick__item">
                                    <input type="checkbox" name="photo_ids[]" value="<?= e((string) $photo['id']) ?>">
                                    <img src="<?= e(url('/cuerpo/fotos/' . $photo['id'] . '/ver')) ?>" alt="" loading="lazy">
                                    <span class="soc-photo-pick__label">
                                        <?= e(ProgressPhoto::poseLabel((string) $photo['pose'])) ?> ·
                                        <?= e(format_date((string) $photo['taken_on'])) ?>
                                    </span>
                                    <span class="soc-photo-pick__tick" aria-hidden="true"><?= icon('check') ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="field__hint">Hasta 4. <a href="<?= e(url('/cuerpo/fotos')) ?>">Hacer fotos nuevas</a></p>
                    <?php endif; ?>
                </fieldset>
            <?php endif; ?>

            <div class="field">
                <label for="notes" class="soc-legend">Algo que quieras contarle</label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000"
                          placeholder="Me ha costado llegar a las calorías el martes y el miércoles."></textarea>
            </div>

            <div class="soc-cta">
                <button type="submit" class="btn btn--primary btn--block">Enviar check-in</button>
            </div>
        </form>
    <?php endif; ?>
</div>

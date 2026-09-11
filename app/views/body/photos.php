<?php
/**
 * Fotos de progreso: subir, ver y borrar.
 *
 * @var array<int, array<string, mixed>> $photos
 * @var array<string, string>            $poses
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/cuerpo', 'Cuerpo') ?>
        <h1 class="page-title">Fotos de progreso</h1>
        <p class="page-lead">
            Una foto cada dos o tres semanas, con la misma luz y en la misma postura, cuenta más que cualquier número.
        </p>
    </div>
</div>

<div class="alert alert--info">
    <span class="alert__icon" aria-hidden="true"><?= icon('shield') ?></span>
    <span>
        Son privadas. Se guardan en una carpeta cerrada del servidor, con un nombre aleatorio,
        y solo se ven a través de esta página con tu sesión iniciada: aunque alguien tuviera el enlace, no vería nada.
        Al guardarlas se les quitan los datos ocultos de la foto, incluida la ubicación.
    </span>
</div>

<!-- Subir -->
<section class="card">
    <h2 class="card__title">Subir una foto</h2>

    <form method="post" action="<?= e(url('/cuerpo/fotos')) ?>" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="photo">Foto</label>
            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" required>
            <p class="field__hint">JPG, PNG o WebP, hasta 3 MB. Se reduce y se recomprime al guardarla.</p>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="taken_on">Fecha</label>
                <input type="date" id="taken_on" name="taken_on" max="<?= e(today()) ?>"
                       value="<?= e(old('taken_on', today())) ?>"
                       class="<?= has_error('taken_on') ? 'has-error' : '' ?>">
                <?php if (has_error('taken_on')) : ?><p class="field__error"><?= e(error_for('taken_on')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="pose">Pose</label>
                <select id="pose" name="pose">
                    <?php foreach ($poses as $key => $label) : ?>
                        <option value="<?= e($key) ?>" <?= old('pose') === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="field">
            <label for="notes">Notas — opcional</label>
            <input type="text" id="notes" name="notes" maxlength="255" value="<?= e(old('notes')) ?>"
                   placeholder="Semana 4 de definición, por la mañana…">
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('camera') ?> Guardar foto</button>
    </form>
</section>

<!-- Galería -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Tus fotos</h2>
        <?php if (count($photos) > 1) : ?>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/cuerpo/comparar')) ?>"><?= icon('image') ?> Comparar</a>
        <?php endif; ?>
    </div>

    <?php if ($photos === []) : ?>
        <p class="empty-state">Todavía no hay ninguna foto.</p>
    <?php else : ?>
        <ul class="photo-grid">
            <?php foreach ($photos as $photo) : ?>
                <li class="photo-grid__item">
                    <img class="photo-grid__img" loading="lazy"
                         src="<?= e(url('/cuerpo/fotos/' . $photo['id'] . '/ver')) ?>"
                         alt="Foto de progreso del <?= e(format_date($photo['taken_on'])) ?>, <?= e(ProgressPhoto::poseLabel((string) $photo['pose'])) ?>">

                    <div class="photo-grid__meta">
                        <strong><?= e(format_date($photo['taken_on'])) ?></strong>
                        <span class="tag tag--muted"><?= e(ProgressPhoto::poseLabel((string) $photo['pose'])) ?></span>
                    </div>

                    <?php if (!empty($photo['notes'])) : ?>
                        <p class="photo-grid__notes"><?= e($photo['notes']) ?></p>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('/cuerpo/fotos/' . $photo['id'] . '/borrar')) ?>"
                          class="inline-form" data-confirm="¿Borrar esta foto? No se puede deshacer.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--ghost btn--sm btn--danger">
                            <?= icon('trash') ?> Borrar
                        </button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>

        <p class="card__note">
            Guardadas <?= e(plural(count($photos), 'foto', 'fotos')) ?> de un máximo de <?= e((string) ProgressPhoto::MAX_PER_USER) ?>.
            También salen en la exportación de tus datos (Perfil &gt; Tus datos).
        </p>
    <?php endif; ?>
</section>

<?php
/**
 * Fotos de progreso: subir, ver y borrar.
 *
 * @var array<int, array<string, mixed>> $photos
 * @var array<string, string>            $poses
 */

$months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$longDate = static function (string $date) use ($months): string {
    $ts = strtotime($date);

    return date('j', $ts) . ' de ' . $months[(int) date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' de ' . date('Y', $ts) : '');
};
$short = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$shortDate = static function (string $date) use ($short): string {
    $ts = strtotime($date);

    return date('j', $ts) . ' ' . $short[(int) date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' ' . date('Y', $ts) : '');
};
$lockIcon = '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3"/></svg>';
$compareIcon = '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 5h7v14H4zM13 5h7v14h-7z"/></svg>';
$pose = (string) old('pose', 'front');
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/cuerpo', 'Cuerpo') ?>
        <h1 class="page-title">Fotos de progreso</h1>
    </div>
</div>

<div class="cu-layout">
<div class="cu-layout__main">

<!-- Galería -->
<section class="cu-section" aria-labelledby="tus-fotos">
    <div class="cu-section__head">
        <h2 class="cu-section__title" id="tus-fotos">Tus fotos</h2>
        <span class="cu-section__meta"><?= $lockIcon ?> Solo las ves tú</span>
    </div>

    <?php if ($photos === []) : ?>
        <p class="cu-empty">Todavía no hay ninguna foto. Una cada dos o tres semanas, con la misma luz y en la misma postura, cuenta más que cualquier número.</p>
    <?php else : ?>
        <?php if (count($photos) > 1) : ?>
            <a class="btn btn--secondary btn--block" href="<?= e(url('/cuerpo/comparar')) ?>"><?= $compareIcon ?> Comparar dos fotos</a>
        <?php endif; ?>

        <ul class="cu-gallery">
            <?php foreach ($photos as $photo) : ?>
                <li class="cu-gallery__item">
                    <img class="cu-gallery__img" loading="lazy"
                         src="<?= e(url('/cuerpo/fotos/' . $photo['id'] . '/ver')) ?>"
                         alt="Foto del <?= e($longDate((string) $photo['taken_on'])) ?>, <?= e(mb_strtolower(ProgressPhoto::poseLabel((string) $photo['pose']))) ?>">
                    <div class="cu-gallery__meta">
                        <span class="cu-gallery__text">
                            <strong><?= e($shortDate((string) $photo['taken_on'])) ?></strong>
                            <span><?= e(ProgressPhoto::poseLabel((string) $photo['pose'])) ?><?= !empty($photo['notes']) ? ' · ' . e((string) $photo['notes']) : '' ?></span>
                        </span>
                        <form method="post" action="<?= e(url('/cuerpo/fotos/' . $photo['id'] . '/borrar')) ?>"
                              class="cu-list__action" data-confirm="¿Borrar esta foto? No se puede deshacer.">
                            <?= csrf_field() ?>
                            <button type="submit" class="icon-btn cu-del" aria-label="Borrar la foto del <?= e($longDate((string) $photo['taken_on'])) ?>">
                                <?= icon('trash') ?>
                            </button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <p class="cu-note cu-note--pad">
            <?= e(plural(count($photos), 'foto guardada', 'fotos guardadas')) ?> de un máximo de <?= e((string) ProgressPhoto::MAX_PER_USER) ?>.
            También salen en la descarga de tus datos (Perfil, Tus datos).
        </p>
    <?php endif; ?>
</section>

</div>
<div class="cu-layout__side">

<!-- Subir -->
<section class="card cu-upload" id="subir" aria-labelledby="subir-titulo">
    <h2 class="cu-section__title" id="subir-titulo">Añadir una foto</h2>

    <form method="post" action="<?= e(url('/cuerpo/fotos')) ?>" enctype="multipart/form-data" novalidate class="cu-weigh">
        <?= csrf_field() ?>

        <label class="cu-file" for="photo">
            <?= icon('camera') ?>
            <span class="cu-file__text">
                <strong>Hacer o elegir foto</strong>
                <span>JPG, PNG o WebP, hasta 3 MB</span>
            </span>
            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" required>
        </label>

        <fieldset class="cu-fieldset">
            <legend class="cu-legend-title">Postura</legend>
            <div class="cu-seg">
                <?php foreach ($poses as $key => $label) : ?>
                    <label class="cu-seg__item">
                        <input type="radio" name="pose" value="<?= e($key) ?>" <?= $pose === $key ? 'checked' : '' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <label class="cu-when" for="taken_on">
            <?= icon('calendar') ?>
            <span class="cu-when__text">Día</span>
            <input type="date" id="taken_on" name="taken_on" max="<?= e(today()) ?>"
                   value="<?= e(old('taken_on', today())) ?>"
                   class="<?= has_error('taken_on') ? 'has-error' : '' ?>">
        </label>
        <?php if (has_error('taken_on')) : ?><p class="field__error"><?= e(error_for('taken_on')) ?></p><?php endif; ?>

        <div class="field">
            <label for="notes">Nota (si quieres)</label>
            <input type="text" id="notes" name="notes" maxlength="255" enterkeyhint="done" value="<?= e(old('notes')) ?>"
                   placeholder="Semana 4, por la mañana…">
        </div>

        <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar foto</button>

        <p class="cu-note">
            Se guardan en una carpeta cerrada, con un nombre al azar, y solo se ven con tu sesión iniciada.
            Al guardarlas se les quitan los datos ocultos de la foto, también la ubicación.
        </p>
    </form>
</section>

</div>
</div>

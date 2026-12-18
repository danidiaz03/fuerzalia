<?php
/**
 * Compartir tu semana: vista previa de la imagen (la genera el servidor,
 * /compartir/semana.png), qué datos se ven, compartir y guardar.
 *
 * Sin JavaScript, las casillas «Qué se ve» se aplican con su botón;
 * compartir.js las aplica al momento, pone el color de tu acento y
 * enseña «Compartir» si el navegador sabe compartir imágenes.
 *
 * @var bool               $gdAvailable
 * @var array<int, string> $parts  datos elegidos
 */

$query = 'ver=' . implode(',', $parts);
$imageUrl = url('/compartir/semana.png') . '?' . $query;
$check = icon('check');
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Compartir tu semana</h1>
    </div>
</div>

<div class="cu-narrow cu-share">
<?php if (!$gdAvailable) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>Este servidor no tiene la extensión GD de PHP, así que no se puede dibujar la imagen.</span>
    </div>
<?php else : ?>
    <figure class="cu-share__preview">
        <img src="<?= e($imageUrl) ?>" alt="Vista previa de la imagen con tu semana en Fuerzalia" class="share-preview" data-share-preview
             width="1080" height="1350">
    </figure>

    <form method="get" action="<?= e(url('/compartir')) ?>" class="cu-share__form" data-share-form>
        <fieldset class="cu-fieldset">
            <legend class="cu-legend-title">Qué se ve</legend>
            <div class="cu-toggles">
                <?php foreach (ShareCardService::PARTS as $key => $label) : ?>
                    <label class="cu-toggle">
                        <input type="checkbox" name="ver[]" value="<?= e($key) ?>" <?= in_array($key, $parts, true) ? 'checked' : '' ?>>
                        <span><span class="cu-toggle__check"><?= $check ?></span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <button type="submit" class="btn btn--secondary btn--block" data-share-apply>Ver cómo queda</button>
    </form>

    <div class="cu-share__actions">
        <button type="button" class="btn btn--primary" id="btn-compartir" hidden><?= icon('share') ?> Compartir</button>
        <a class="btn btn--secondary" href="<?= e($imageUrl) ?>" download="fuerzalia-semana.png" data-share-download><?= icon('download') ?> Guardar imagen</a>
    </div>
    <p class="cu-note cu-note--pad">Se hace al momento con tus datos de los últimos 7 días y no se guarda en ningún sitio. Nunca lleva tu peso.</p>

    <script src="<?= e(asset('js/compartir.js')) ?>" defer></script>
<?php endif; ?>
</div>

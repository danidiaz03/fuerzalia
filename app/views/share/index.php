<?php
/**
 * Vista previa de la tarjeta de progreso semanal, con descarga y
 * compartir (si el navegador lo permite).
 *
 * @var bool $gdAvailable
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Compartir mi semana</h1>
        <p class="page-lead">Una imagen con tus entrenos, tu volumen y tus calorías de los últimos 7 días.</p>
    </div>
</div>

<?php if (!$gdAvailable) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            Tu hosting no tiene instalada la extensión GD de PHP, así que no podemos generar la imagen.
            (Hostinger la trae de serie en todos sus planes.)
        </span>
    </div>
<?php else : ?>
    <section class="card share-card">
        <img src="<?= e(url('/compartir/semana.png')) ?>" alt="Tarjeta con tu semana en Fuerzalia" class="share-preview">

        <div class="actions-row">
            <a class="btn btn--secondary" href="<?= e(url('/compartir/semana.png')) ?>" download="fuerzalia-semana.png">
                <?= icon('image') ?> Descargar
            </a>
            <button type="button" class="btn btn--primary" id="btn-compartir" hidden>
                <?= icon('share') ?> Compartir
            </button>
        </div>
        <p class="card__note">Se genera al momento con tus datos de los últimos 7 días: no se guarda en ningún sitio.</p>
    </section>

    <script src="<?= e(asset('js/compartir.js')) ?>" defer></script>
<?php endif; ?>

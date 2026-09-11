<?php
/**
 * Comparar dos fotos de progreso.
 *
 * Sin JavaScript se ven las dos, una al lado de la otra, y el formulario
 * de elegirlas funciona con su botón. Con JavaScript (body.js) aparece
 * además el deslizador que funde la segunda sobre la primera.
 *
 * @var array<int, array<string, mixed>> $photos
 * @var array<string, mixed>|null        $left
 * @var array<string, mixed>|null        $right
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/cuerpo/fotos', 'Fotos de progreso') ?>
        <h1 class="page-title">Comparar</h1>
        <p class="page-lead">Elige dos fechas y mira el cambio. Es lo que la báscula no te cuenta.</p>
    </div>
</div>

<?php if (count($photos) < 2) : ?>
    <section class="card">
        <p class="empty-state">
            Hacen falta al menos dos fotos para comparar.
            <a href="<?= e(url('/cuerpo/fotos')) ?>">Sube otra</a> y vuelve por aquí.
        </p>
    </section>
<?php else : ?>

    <section class="card">
        <form method="get" action="<?= e(url('/cuerpo/comparar')) ?>">
            <div class="field-row">
                <div class="field">
                    <label for="antes">Antes</label>
                    <select id="antes" name="antes">
                        <?php foreach ($photos as $photo) : ?>
                            <option value="<?= e((string) $photo['id']) ?>"
                                <?= $left !== null && (int) $left['id'] === (int) $photo['id'] ? 'selected' : '' ?>>
                                <?= e(ProgressPhoto::optionLabel($photo)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="despues">Después</label>
                    <select id="despues" name="despues">
                        <?php foreach ($photos as $photo) : ?>
                            <option value="<?= e((string) $photo['id']) ?>"
                                <?= $right !== null && (int) $right['id'] === (int) $photo['id'] ? 'selected' : '' ?>>
                                <?= e(ProgressPhoto::optionLabel($photo)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn--primary"><?= icon('repeat') ?> Ver la comparación</button>
        </form>
    </section>

    <?php if ($left !== null && $right !== null) : ?>
        <section class="card" data-compare>
            <h2 class="card__title">Lado a lado</h2>

            <div class="compare">
                <figure class="compare__side">
                    <img class="compare__img"
                         src="<?= e(url('/cuerpo/fotos/' . $left['id'] . '/ver')) ?>"
                         alt="Foto del <?= e(format_date($left['taken_on'])) ?>">
                    <figcaption class="compare__caption">
                        <strong>Antes</strong> · <?= e(format_date($left['taken_on'])) ?>
                        <span class="tag tag--muted"><?= e(ProgressPhoto::poseLabel((string) $left['pose'])) ?></span>
                    </figcaption>
                </figure>

                <figure class="compare__side">
                    <img class="compare__img"
                         src="<?= e(url('/cuerpo/fotos/' . $right['id'] . '/ver')) ?>"
                         alt="Foto del <?= e(format_date($right['taken_on'])) ?>">
                    <figcaption class="compare__caption">
                        <strong>Después</strong> · <?= e(format_date($right['taken_on'])) ?>
                        <span class="tag tag--muted"><?= e(ProgressPhoto::poseLabel((string) $right['pose'])) ?></span>
                    </figcaption>
                </figure>
            </div>

            <!-- El fundido solo aparece si body.js está activo (lo destapa él). -->
            <div class="compare-fade" data-compare-fade hidden>
                <h3 class="card__subtitle">Una encima de otra</h3>

                <div class="compare-fade__stage">
                    <img class="compare-fade__img"
                         src="<?= e(url('/cuerpo/fotos/' . $left['id'] . '/ver')) ?>"
                         alt="Foto del <?= e(format_date($left['taken_on'])) ?>">
                    <img class="compare-fade__img compare-fade__img--top" data-compare-top
                         src="<?= e(url('/cuerpo/fotos/' . $right['id'] . '/ver')) ?>"
                         alt="Foto del <?= e(format_date($right['taken_on'])) ?>">
                </div>

                <div class="field">
                    <label for="compare-range">
                        Mezcla: <?= e(format_date($left['taken_on'])) ?> → <?= e(format_date($right['taken_on'])) ?>
                    </label>
                    <input type="range" id="compare-range" data-compare-range
                           min="0" max="100" step="1" value="50">
                    <p class="field__hint">
                        Arrastra para pasar de la foto de antes a la de después. Funciona mejor si las dos son de la misma pose.
                    </p>
                </div>
            </div>

            <?php if ((string) $left['pose'] !== (string) $right['pose']) : ?>
                <p class="card__note">
                    <?= icon('info') ?>
                    Estás comparando dos poses distintas
                    (<?= e(ProgressPhoto::poseLabel((string) $left['pose'])) ?> y
                    <?= e(ProgressPhoto::poseLabel((string) $right['pose'])) ?>): se ve mejor con la misma.
                </p>
            <?php endif; ?>
        </section>

        <script src="<?= e(asset('js/body.js')) ?>" defer></script>
    <?php endif; ?>

<?php endif; ?>

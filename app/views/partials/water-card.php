<?php
/**
 * Tarjeta compacta «Agua»: progreso hacia el objetivo diario y accesos
 * rápidos para sumar 250/500 ml o deshacer el último registro. Se usa
 * en el inicio y en el diario de nutrición (siempre para el día de hoy:
 * en el diario, si se mira otro día, se enseña sin botones).
 *
 * agua.js intercepta los formularios y actualiza esta tarjeta por fetch,
 * sin recargar la página; sin JavaScript funcionan igual como POST normal.
 *
 * @var array{ml:int, goal:int, percent:float, has_entries:bool} $water
 * @var bool|null $waterEditable
 */
$waterEditable = $waterEditable ?? true;
?>
<section class="card card--compact water-card" id="agua" data-water-card>
    <div class="card__header">
        <h2 class="card__title"><?= icon('droplet') ?> Agua</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/perfil#datos')) ?>">Objetivo</a>
    </div>

    <div class="water-bar" role="img"
         aria-label="<?= e((string) $water['ml']) ?> de <?= e((string) $water['goal']) ?> ml">
        <div class="water-bar__fill" style="width: <?= e((string) round($water['percent'], 1)) ?>%" data-water-fill></div>
    </div>
    <p class="water-card__amount">
        <strong data-water-ml><?= e((string) $water['ml']) ?></strong> / <?= e((string) $water['goal']) ?> ml
    </p>

    <?php if ($waterEditable) : ?>
        <div class="actions-row water-card__actions">
            <form method="post" action="<?= e(url('/nutricion/agua')) ?>" class="inline-form" data-water-add>
                <?= csrf_field() ?>
                <input type="hidden" name="ml" value="250">
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('plus') ?> 250 ml</button>
            </form>
            <form method="post" action="<?= e(url('/nutricion/agua')) ?>" class="inline-form" data-water-add>
                <?= csrf_field() ?>
                <input type="hidden" name="ml" value="500">
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('plus') ?> 500 ml</button>
            </form>
            <form method="post" action="<?= e(url('/nutricion/agua/deshacer')) ?>" class="inline-form" data-water-undo>
                <?= csrf_field() ?>
                <button type="submit" class="btn-link" data-water-undo-btn <?= $water['has_entries'] ? '' : 'disabled' ?>>
                    Deshacer último
                </button>
            </form>
        </div>
    <?php else : ?>
        <p class="card__note">Los botones de agua solo están disponibles para hoy.</p>
    <?php endif; ?>
</section>

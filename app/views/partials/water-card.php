<?php
/**
 * Tarjeta «Agua»: litros de hoy frente al objetivo, un vaso por cada
 * 250 ml y accesos rápidos para sumar 250/500 ml o deshacer el último
 * registro. Se usa en el inicio y en el diario de nutrición (siempre para
 * el día de hoy: en el diario, si se mira otro día, se enseña sin botones).
 *
 * agua.js intercepta los formularios y actualiza esta tarjeta por fetch,
 * sin recargar la página; sin JavaScript funcionan igual como POST normal.
 *
 * @var array{ml:int, goal:int, percent:float, has_entries:bool} $water
 * @var bool|null $waterEditable
 */
$waterEditable = $waterEditable ?? true;
$waterGoal     = max(0, (int) $water['goal']);
$waterMl       = max(0, (int) $water['ml']);
// Un vaso son 250 ml; entre 4 y 12 vasos para que la fila quepa siempre.
$waterGlasses  = max(4, min(12, (int) round(($waterGoal > 0 ? $waterGoal : 2000) / 250)));
$waterFull     = min($waterGlasses, intdiv($waterMl, 250));
$waterLitres   = static fn (int $ml): string => format_number($ml / 1000, 1);
?>
<section class="card card--compact water-card" id="agua" data-water-card data-water-goal="<?= e((string) $waterGoal) ?>">
    <div class="water-card__head">
        <span class="water-card__icon" aria-hidden="true"><?= icon('droplet') ?></span>
        <h2 class="water-card__title">Agua</h2>
        <p class="water-card__amount">
            <strong data-water-l><?= e($waterLitres($waterMl)) ?></strong>
            <span>de <?= e($waterLitres($waterGoal)) ?> L</span>
            <?php // Lo que leía agua.js antes: los mililitros exactos. ?>
            <span class="sr-only"><span data-water-ml><?= e((string) $waterMl) ?></span> ml</span>
        </p>
    </div>

    <div class="water-glasses" role="img" data-water-glasses
         aria-label="<?= e(plural($waterFull, 'vaso', 'vasos')) ?> de <?= e((string) $waterGlasses) ?>">
        <?php for ($i = 0; $i < $waterGlasses; $i++) : ?>
            <span class="water-glass<?= $i < $waterFull ? ' is-full' : '' ?>"></span>
        <?php endfor; ?>
    </div>

    <?php if ($waterEditable) : ?>
        <div class="water-card__actions">
            <form method="post" action="<?= e(url('/nutricion/agua')) ?>" class="inline-form" data-water-add>
                <?= csrf_field() ?>
                <input type="hidden" name="ml" value="250">
                <button type="submit" class="btn btn--secondary btn--sm">+250 ml</button>
            </form>
            <form method="post" action="<?= e(url('/nutricion/agua')) ?>" class="inline-form" data-water-add>
                <?= csrf_field() ?>
                <input type="hidden" name="ml" value="500">
                <button type="submit" class="btn btn--secondary btn--sm">+500 ml</button>
            </form>
            <form method="post" action="<?= e(url('/nutricion/agua/deshacer')) ?>" class="inline-form" data-water-undo>
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary btn--sm water-card__undo" data-water-undo-btn
                        aria-label="Deshacer el último vaso" title="Deshacer el último vaso"
                        <?= $water['has_entries'] ? '' : 'disabled' ?>><?= icon('undo') ?></button>
            </form>
        </div>
    <?php else : ?>
        <p class="card__note">Los botones de agua solo están disponibles para hoy.</p>
    <?php endif; ?>
</section>

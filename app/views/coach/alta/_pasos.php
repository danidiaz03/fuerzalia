<?php
/**
 * Cabecera común del alta de entrenador: volver, «Paso N de 3», la barra
 * de tres tramos y el título.
 *
 * @var int    $paso
 * @var string $titulo
 * @var string $volver
 * @var string $volverTexto
 */
?>
<div class="page-head soc-flow-head">
    <div class="page-head__main">
        <?= back_link($volver, $volverTexto) ?>
        <span class="soc-kicker">Paso <?= e((string) $paso) ?> de 3</span>
    </div>
</div>

<div class="soc-steps" role="progressbar" aria-label="Alta de entrenador"
     aria-valuemin="1" aria-valuemax="3" aria-valuenow="<?= e((string) $paso) ?>"
     aria-valuetext="Paso <?= e((string) $paso) ?> de 3">
    <?php for ($n = 1; $n <= 3; $n++) : ?>
        <span class="<?= $n <= $paso ? 'is-on' : '' ?>"></span>
    <?php endfor; ?>
</div>

<h1 class="page-title soc-flow-title"><?= e($titulo) ?></h1>

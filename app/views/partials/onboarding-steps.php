<?php
/**
 * Cabecera de la bienvenida: «volver» al paso anterior, «Paso N de 4»,
 * «Saltar» si el paso es opcional y la barra de progreso en cuatro
 * tramos (datos → objetivo → pesos → rutina).
 *
 * @var int         $step      paso actual (1 a 4)
 * @var string|null $stepBack  ruta del paso anterior (sin «volver» si es null)
 * @var string|null $stepSkip  ruta a la que lleva «Saltar» (solo pasos opcionales)
 */
$onboardLabels = ['Tus datos', 'Tu objetivo', 'Tus pesos', 'Tu primera rutina'];
$onboardTotal  = count($onboardLabels);
$stepBack      = $stepBack ?? null;
$stepSkip      = $stepSkip ?? null;
?>
<div class="ac-steps">
    <div class="ac-steps__row">
        <?php if ($stepBack !== null) : ?>
            <?= back_link($stepBack, $onboardLabels[$step - 2] ?? 'Para qué la usas') ?>
        <?php endif; ?>
        <span class="ac-steps__count">Paso <?= e((string) $step) ?> de <?= e((string) $onboardTotal) ?></span>
        <?php if ($stepSkip !== null) : ?>
            <a class="ac-steps__skip" href="<?= e(url($stepSkip)) ?>">Saltar</a>
        <?php endif; ?>
    </div>
    <div class="ac-steps__bar" role="progressbar" aria-label="Progreso de la bienvenida"
        aria-valuemin="1" aria-valuemax="<?= e((string) $onboardTotal) ?>" aria-valuenow="<?= e((string) $step) ?>"
        aria-valuetext="Paso <?= e((string) $step) ?> de <?= e((string) $onboardTotal) ?>: <?= e($onboardLabels[$step - 1] ?? '') ?>">
        <?php foreach ($onboardLabels as $index => $label) : ?>
            <span class="<?= $index < $step ? 'is-done' : '' ?>"></span>
        <?php endforeach; ?>
    </div>
</div>

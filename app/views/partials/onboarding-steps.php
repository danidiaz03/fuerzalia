<?php
/**
 * Indicador de pasos de la bienvenida: datos → objetivo → pesos (opcional,
 * el test de fuerza) → rutina. Cabe en una fila incluso a 320 px: el paso
 * actual lleva número y nombre; los demás, solo el número (el nombre va
 * para el lector de pantalla).
 *
 * @var int $step paso actual (1 a 4)
 */
$onboardLabels = ['Datos', 'Objetivo', 'Pesos', 'Rutina'];
$onboardTotal  = count($onboardLabels);
?>
<p class="sr-only">Paso <?= e((string) $step) ?> de <?= e((string) $onboardTotal) ?>: <?= e($onboardLabels[$step - 1] ?? '') ?></p>
<ol class="onboard-steps" aria-hidden="true">
    <?php foreach ($onboardLabels as $index => $label) : ?>
        <?php $number = $index + 1; ?>
        <li class="onboard-steps__item<?= $number === $step ? ' onboard-steps__item--current' : '' ?><?= $number < $step ? ' onboard-steps__item--done' : '' ?>">
            <span class="onboard-steps__num"><?= $number < $step ? icon('check') : e((string) $number) ?></span>
            <?php if ($number === $step) : ?>
                <span class="onboard-steps__label"><?= e($label) ?> <small><?= e((string) $number) ?> de <?= e((string) $onboardTotal) ?></small></span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>

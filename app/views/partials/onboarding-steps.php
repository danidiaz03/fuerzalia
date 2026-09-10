<?php
/**
 * Indicador de pasos de la bienvenida (1/3, 2/3, 3/3).
 *
 * @var int $step paso actual (1, 2 o 3)
 */
$onboardLabels = ['Tus datos', 'Tu objetivo', 'Tu primera rutina'];
?>
<ol class="onboard-steps" aria-label="Progreso de la bienvenida">
    <?php foreach ($onboardLabels as $index => $label) : ?>
        <?php $number = $index + 1; ?>
        <li class="onboard-steps__item
                   <?= $number === $step ? 'onboard-steps__item--current' : '' ?>
                   <?= $number < $step ? 'onboard-steps__item--done' : '' ?>">
            <span class="onboard-steps__num"><?= $number < $step ? icon('check') : e((string) $number) ?></span>
            <span class="onboard-steps__label"><?= e($label) ?> <span class="onboard-steps__of"><?= e((string) $number) ?>/3</span></span>
        </li>
    <?php endforeach; ?>
</ol>

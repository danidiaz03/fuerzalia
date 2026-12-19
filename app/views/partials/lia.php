<?php
/**
 * Lía, la entrenadora de Fuerzalia (marketing/lia/personaje.md).
 *
 * SVG en línea para que la camiseta tome el color de acento de cada persona
 * (var(--acc)). Es decorativa: quien la usa pone el texto al lado.
 *
 * @var string $liaPose   'saluda' | 'explica' | 'celebra'
 * @var int    $liaSize   px de ancho y alto (por defecto 64)
 * @var string $liaClass  clases extra
 */
$liaPose  = in_array($liaPose ?? '', ['saluda', 'explica', 'celebra'], true) ? $liaPose : 'saluda';
$liaSize  = (int) ($liaSize ?? 64);
$liaClass = trim('lia ' . ($liaClass ?? ''));
$piel   = '#d9a07c';
$sombra = '#c4875f';
$pelo   = '#2b1d16';
?>
<svg class="<?= e($liaClass) ?>" width="<?= $liaSize ?>" height="<?= $liaSize ?>" viewBox="0 0 160 160" aria-hidden="true" focusable="false">
    <circle cx="80" cy="80" r="80" class="lia__fondo"/>
    <g>
        <!-- coleta -->
        <path d="M98 40c22-6 32 14 26 40-3 14-10 22-17 22 7-16 8-38-5-52z" fill="<?= $pelo ?>"/>
        <rect x="95" y="38" width="9" height="12" rx="4" transform="rotate(-30 99 44)" class="lia__goma"/>
        <!-- cuerpo -->
        <path d="M26 164c0-30 22-46 54-46s54 16 54 46z" class="lia__camiseta"/>
        <path d="M68 118l12 13 12-13" fill="none" stroke="rgba(0,0,0,.18)" stroke-width="3" stroke-linejoin="round"/>
        <rect x="71" y="96" width="18" height="24" rx="6" fill="<?= $sombra ?>"/>
        <!-- cabeza -->
        <circle cx="53" cy="76" r="6" fill="<?= $piel ?>"/>
        <circle cx="107" cy="76" r="6" fill="<?= $piel ?>"/>
        <ellipse cx="80" cy="72" rx="27" ry="30" fill="<?= $piel ?>"/>
        <path d="M52 74c-3-26 10-38 28-38s32 10 28 38c-5-12-14-20-28-20-10 0-17 4-22 10-2 3-4 6-6 10z" fill="<?= $pelo ?>"/>
        <path d="M56 54c8-9 16-12 24-12s17 3 24 12" fill="none" class="lia__cinta" stroke-width="4" stroke-linecap="round"/>
        <!-- cara -->
        <path d="M63 66q6-4 12 0M85 66q6-4 12 0" fill="none" stroke="<?= $pelo ?>" stroke-width="2.6" stroke-linecap="round"/>
        <ellipse cx="69" cy="75" rx="3.2" ry="3.8" fill="#1f1512"/>
        <ellipse cx="91" cy="75" rx="3.2" ry="3.8" fill="#1f1512"/>
        <circle cx="70" cy="73.6" r="1" fill="#fff"/>
        <circle cx="92" cy="73.6" r="1" fill="#fff"/>
        <path d="M80 77q-3 6 0 8" fill="none" stroke="<?= $sombra ?>" stroke-width="2.2" stroke-linecap="round"/>
        <circle cx="62" cy="85" r="5" fill="#e8806b" opacity=".35"/>
        <circle cx="98" cy="85" r="5" fill="#e8806b" opacity=".35"/>
        <?php if ($liaPose === 'celebra') : ?>
            <path d="M69 88q11 14 22 0z" fill="#7a2e2a"/>
            <path d="M71 88.5h18q-1 3-3 4h-12q-2-1-3-4z" fill="#fff"/>
        <?php else : ?>
            <path d="M70 88q10 9 20 0" fill="none" stroke="#7a2e2a" stroke-width="2.8" stroke-linecap="round"/>
        <?php endif; ?>
        <!-- brazo y gesto -->
        <?php if ($liaPose === 'saluda') : ?>
            <path d="M118 132l14-38" stroke="<?= $piel ?>" stroke-width="14" stroke-linecap="round"/>
            <path d="M110 134q6-14 18-12l-4 16z" class="lia__camiseta"/>
            <rect x="124" y="64" width="20" height="24" rx="9" fill="<?= $piel ?>"/>
            <path d="M127 66v-8M132 64v-10M137 64v-9M142 67v-6" stroke="<?= $piel ?>" stroke-width="5" stroke-linecap="round"/>
            <path d="M124 78l-7-6" stroke="<?= $piel ?>" stroke-width="5" stroke-linecap="round"/>
        <?php elseif ($liaPose === 'explica') : ?>
            <path d="M42 132l-12-36" stroke="<?= $piel ?>" stroke-width="14" stroke-linecap="round"/>
            <path d="M50 134q-6-14-18-12l4 16z" class="lia__camiseta"/>
            <rect x="20" y="78" width="20" height="18" rx="8" fill="<?= $piel ?>"/>
            <path d="M33 80V58" stroke="<?= $piel ?>" stroke-width="6" stroke-linecap="round"/>
        <?php else : ?>
            <path d="M118 132l14-46" stroke="<?= $piel ?>" stroke-width="14" stroke-linecap="round"/>
            <path d="M110 134q6-14 18-12l-4 16z" class="lia__camiseta"/>
            <rect x="122" y="60" width="22" height="22" rx="9" fill="<?= $piel ?>"/>
            <path d="M126 66h14M126 72h14" stroke="<?= $sombra ?>" stroke-width="1.6" stroke-linecap="round"/>
        <?php endif; ?>
    </g>
</svg>

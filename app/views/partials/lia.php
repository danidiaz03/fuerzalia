<?php
/**
 * Lía, la entrenadora de Fuerzalia (marketing/lia/personaje.md).
 *
 * Recorte redondo de sus imágenes de referencia (marketing/lia/referencias/),
 * en 192 px y 512 px. Es decorativa: quien la usa pone el texto al lado.
 *
 * @var string $liaPose   'saluda' | 'explica' | 'celebra'
 * @var int    $liaSize   px de ancho y alto (por defecto 64)
 * @var string $liaClass  clases extra
 */
$liaPose  = in_array($liaPose ?? '', ['saluda', 'explica', 'celebra'], true) ? $liaPose : 'saluda';
$liaSize  = (int) ($liaSize ?? 64);
$liaClass = trim('lia ' . ($liaClass ?? ''));
?>
<img class="<?= e($liaClass) ?>" width="<?= $liaSize ?>" height="<?= $liaSize ?>" alt="" loading="lazy" decoding="async"
     src="<?= e(asset('img/lia/lia-' . $liaPose . '.jpg')) ?>"
     srcset="<?= e(asset('img/lia/lia-' . $liaPose . '.jpg')) ?> 192w, <?= e(asset('img/lia/lia-' . $liaPose . '-512.jpg')) ?> 512w"
     sizes="<?= $liaSize ?>px">

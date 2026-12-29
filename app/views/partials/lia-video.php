<?php
/**
 * Los dos vídeos de Lía de un ejercicio, con su selector: «Movimiento» y
 * «Explicación». Puede salir varias veces en la misma página.
 *
 * @var array{movimiento:array<string, string>, explicacion:array<string, string>} $liaVideo
 */
$liaMov  = $liaVideo['movimiento'];
$liaExp  = $liaVideo['explicacion'];
$liaVez  = ($liaVez ?? 0) + 1;
$liaName = 'lia-video-' . $liaVez;
?>
<!-- El gesto solo (en bucle; lo arranca app.js al verse) o la explicación. El cambio funciona sin JavaScript (:has) -->
<div class="lia-vid" data-lia-videos>
    <div class="segmented lia-vid__sel" role="radiogroup" aria-label="Vídeo de Lía">
        <label class="segmented__item"><input type="radio" name="<?= e($liaName) ?>" value="movimiento" autocomplete="off" checked><span>Movimiento</span></label>
        <label class="segmented__item"><input type="radio" name="<?= e($liaName) ?>" value="explicacion" autocomplete="off"><span>Explicación</span></label>
    </div>
    <figure class="lia-vid__fig lia-vid__fig--mov">
        <video controls muted loop playsinline preload="none" width="540" height="810"
               poster="<?= e(asset($liaMov['poster'])) ?>" src="<?= e(asset($liaMov['src'])) ?>"
               aria-label="<?= e($liaMov['alt']) ?>" data-lia-video></video>
        <figcaption><?= e($liaMov['nota']) ?></figcaption>
    </figure>
    <figure class="lia-vid__fig lia-vid__fig--exp">
        <video controls playsinline preload="none" width="540" height="960"
               poster="<?= e(asset($liaExp['poster'])) ?>" src="<?= e(asset($liaExp['src'])) ?>"
               aria-label="<?= e($liaExp['alt']) ?>" data-lia-explica></video>
        <figcaption><?= e($liaExp['nota']) ?></figcaption>
    </figure>
</div>

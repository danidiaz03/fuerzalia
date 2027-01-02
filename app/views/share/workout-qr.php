<?php
/**
 * La hoja de compartir como página, para quien no tiene JavaScript.
 *
 * @var string $sheet HTML de partials/compartir-entreno.php
 */
?>
<div class="wl-page">
    <?= back_link('/gym', 'Gym') ?>
    <?= $sheet ?>
</div>
<script src="<?= e(asset('js/compartir-entreno.js')) ?>" defer></script>

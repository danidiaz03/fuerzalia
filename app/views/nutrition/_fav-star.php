<?php
/**
 * Estrella de favorito de un alimento: un formulario POST normal (funciona
 * sin JavaScript) que nutrition.js intercepta para marcar sin recargar.
 * Se manda el estado que se quiere (favorito=1 o 0), no «cambiar».
 *
 * @var int    $favId   id del alimento
 * @var bool   $favOn   ¿ya es favorito?
 * @var string $favName nombre para el lector de pantalla
 * @var string $favBg   'sf' o 'bg': fondo del botón según dónde va
 */
$favBg = ($favBg ?? 'sf') === 'bg' ? 'bg' : 'sf';
?>
<form method="post" action="<?= e(url('/nutricion/alimentos/' . $favId . '/favorito')) ?>" class="inline-form" data-fav-form data-food-id="<?= e((string) $favId) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="favorito" value="<?= $favOn ? '0' : '1' ?>" data-fav-value>
    <button type="submit" class="nd-sq nd-sq--<?= e($favBg) ?> nd-fav" aria-pressed="<?= $favOn ? 'true' : 'false' ?>"
            aria-label="Guardar <?= e($favName) ?> en favoritos"
            title="<?= $favOn ? 'Quitar de favoritos' : 'Guardar en favoritos' ?>">
        <svg class="icon nd-fav__star" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>
    </button>
</form>

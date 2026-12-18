<?php
/**
 * Requisitos de la contraseña (registro, restablecer, guardar cuenta).
 * acceso.js marca con ✓ los que ya se cumplen mientras se escribe; son
 * las mismas reglas que Validator::password (8 o más, letras y números).
 *
 * @var string|null $passField id del campo de contraseña (por defecto «password»)
 */
$passField = $passField ?? 'password';
$reqIcons  = '<svg class="ac-reqs__no" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="7"/></svg>'
    . '<svg class="ac-reqs__ok" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
?>
<ul class="ac-reqs" id="<?= e($passField) ?>-reqs" data-pass-reqs="<?= e($passField) ?>">
    <li data-req="len"><?= $reqIcons ?>8 caracteres o más</li>
    <li data-req="mix"><?= $reqIcons ?>Letras y números</li>
</ul>

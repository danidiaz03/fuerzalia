<?php
/**
 * Mensajes flash de la petición anterior.
 * Se consumen aquí: solo se muestran una vez.
 */

$flashes = Session::takeFlash();

$styles = [
    'success' => ['class' => 'alert--success', 'icon' => 'check'],
    'error'   => ['class' => 'alert--error',   'icon' => 'x'],
    'warning' => ['class' => 'alert--warning', 'icon' => 'alert'],
    'info'    => ['class' => 'alert--info',    'icon' => 'info'],
];
?>
<?php if ($flashes === []) { return; } ?>
<?php // Flotan sobre la barra inferior (.toasts): se ven aunque la página
      // salte a un ancla (#ej-…, #comida-…) tras guardar. ?>
<div class="toasts" data-toasts>
<?php foreach ($flashes as $type => $messages) : ?>
    <?php
    $style = $styles[$type] ?? $styles['info'];
    foreach ($messages as $message) :
        ?>
        <?php // Errores y avisos interrumpen (alert); lo demás se anuncia sin cortar (status). ?>
        <div class="alert toast <?= e($style['class']) ?>" role="<?= in_array($type, ['error', 'warning'], true) ? 'alert' : 'status' ?>">
            <span class="alert__icon" aria-hidden="true"><?= icon($style['icon']) ?></span>
            <span class="toast__text"><?= e($message) ?></span>
            <button type="button" class="toast__close" data-toast-close aria-label="Cerrar aviso" hidden><?= icon('x') ?></button>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>
</div>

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
<?php foreach ($flashes as $type => $messages) : ?>
    <?php
    $style = $styles[$type] ?? $styles['info'];
    foreach ($messages as $message) :
        ?>
        <?php // Errores y avisos interrumpen (alert); lo demás se anuncia sin cortar (status). ?>
        <div class="alert <?= e($style['class']) ?>" role="<?= in_array($type, ['error', 'warning'], true) ? 'alert' : 'status' ?>">
            <span class="alert__icon" aria-hidden="true"><?= icon($style['icon']) ?></span>
            <span><?= e($message) ?></span>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>

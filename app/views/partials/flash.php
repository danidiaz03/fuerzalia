<?php
/**
 * Mensajes flash de la petición anterior.
 * Se consumen aquí: solo se muestran una vez.
 */

$flashes = Session::takeFlash();

// «Deshacer» ofrecido por la acción anterior (offer_undo()): va en el
// primer aviso de éxito y solo se ofrece una vez.
$undoOffer = Session::get('_undo_offer');
Session::forget('_undo_offer');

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
            <?php if ($type === 'success' && is_array($undoOffer)) : ?>
                <form method="post" action="<?= e(url((string) $undoOffer['path'])) ?>" class="inline-form toast__undo">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--secondary btn--sm"><?= icon('arrow-left') ?> <?= e((string) $undoOffer['label']) ?></button>
                </form>
                <?php $undoOffer = null; ?>
            <?php endif; ?>
            <button type="button" class="toast__close" data-toast-close aria-label="Cerrar aviso" hidden><?= icon('x') ?></button>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>
</div>

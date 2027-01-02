<?php
/**
 * Hoja «Compartir este entreno»: el QR, el enlace y dejar de compartir.
 * Va dentro del <dialog> que abre compartir-entreno.js o, sin
 * JavaScript, en su propia página (share/workout-qr.php).
 *
 * @var array<string, mixed> $link
 * @var string               $url  el enlace, con dominio
 * @var string               $qr   SVG
 */

$action = url('/r/' . $link['token']);
?>
<div class="wl-sheet" data-wl-sheet>
    <h2 class="wl-sheet__title" id="wl-title" tabindex="-1">Compartir este entreno</h2>
    <p class="wl-sheet__lead">Que tu compañero lo escanee con la cámara del móvil.</p>

    <div class="wl-qr"><?= $qr ?></div>

    <p class="wl-sheet__day">
        <strong><?= e($link['name']) ?></strong>
        <span><?= e(plural(count($link['exercises']), 'ejercicio', 'ejercicios')) ?></span>
    </p>

    <div class="wl-link">
        <a class="wl-link__url" href="<?= e($url) ?>" data-wl-url><?= e($url) ?></a>
        <button type="button" class="wl-link__copy" data-wl-copy aria-label="Copiar el enlace" hidden><?= icon('copy') ?></button>
    </div>
    <p class="wl-sheet__status" role="status" data-wl-status></p>

    <div class="wl-sheet__main">
        <button type="button" class="btn btn--primary btn--block" data-wl-send hidden
                data-title="<?= e(WorkoutLink::headline($link)) ?>"><?= icon('share') ?> Compartir enlace</button>
        <button type="button" class="btn btn--secondary btn--block" data-wl-close hidden>Cerrar</button>
    </div>

    <form method="post" action="<?= e($action . '/nombre') ?>" data-wl-name>
        <?= csrf_field() ?>
        <label class="switch wl-name">
            <span class="wl-name__text">
                <strong>Que vea que es de <?= e($link['first_name'] !== '' ? $link['first_name'] : 'ti') ?></strong>
                <small>Solo tu nombre de pila. Tus kilos y tus notas no se ven nunca.</small>
            </span>
            <input type="checkbox" name="show" value="1"<?= (int) $link['show_name'] === 1 ? ' checked' : '' ?>>
        </label>
        <noscript><button type="submit" class="btn btn--secondary btn--sm">Guardar</button></noscript>
    </form>

    <form method="post" action="<?= e($action . '/dejar') ?>" class="wl-stop" data-wl-stop>
        <?= csrf_field() ?>
        <p>El enlace caduca solo el <?= e(format_date(substr((string) $link['expires_at'], 0, 10))) ?>.</p>
        <button type="submit" class="btn btn--danger btn--sm">Dejar de compartir</button>
    </form>
</div>

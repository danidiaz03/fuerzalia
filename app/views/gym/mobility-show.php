<?php
/**
 * Una rutina de movilidad con su temporizador guiado (entrenar-mejor).
 *
 * Sin JavaScript se ve como una lista: cada postura con su duración y su
 * explicación, que ya sirve para hacerla con un reloj al lado. Con
 * JavaScript, mobility.js convierte esa misma lista en un temporizador a
 * pantalla completa: cuenta atrás, aviso al cambiar (pitido y vibración),
 * siguiente, anterior y pausa. Todos los datos que necesita van en
 * atributos data-*, porque la CSP no permite scripts en línea.
 *
 * @var array<string, mixed>             $routine
 * @var array<int, array<string, mixed>> $poses
 * @var array<int, array<string, mixed>> $media    pose_id => ejercicio con imagen
 * @var int                              $totalSec
 * @var string                           $backTo
 */

$volver = $backTo !== '' ? $backTo : '/gym/movilidad';
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym/movilidad', 'Movilidad') ?>
        <h1 class="page-title"><?= e($routine['name']) ?></h1>
    </div>
</div>

<div class="gy-page gy-narrow gy-mob">
<section class="gy-hero gy-mob-hero">
    <p class="gy-hero__sub">
        <?= e(plural(count($poses), 'postura', 'posturas')) ?> · <?= e(MobilityRoutine::durationLabel($totalSec)) ?> · sin material
    </p>
    <?php if (!empty($routine['description'])) : ?>
        <p class="gy-body"><?= e($routine['description']) ?></p>
    <?php endif; ?>

    <!-- Solo tiene sentido con JavaScript: mobility.js lo muestra. -->
    <div class="gy-mob-start" data-mobility-start hidden>
        <button type="button" class="btn btn--primary gy-hero__btn" data-mobility-play>
            <?= icon('play') ?> Empezar guiada
        </button>
        <p class="gy-note">Te avisa al cambiar de postura y de lado con un pitido y una vibración corta.</p>
    </div>
</section>

<!-- =====================================================================
     El temporizador a pantalla completa. Está vacío en el HTML y lo
     rellena mobility.js con los datos de la lista de abajo.
     ===================================================================== -->
<section class="gy-player" data-mobility-player hidden aria-live="polite" aria-label="Sesión guiada">
    <div class="gy-player__top">
        <button type="button" class="gy-icon-btn" data-mobility-stop aria-label="Salir de la sesión"><?= icon('x') ?></button>
        <div class="gy-player__segs" data-mobility-segs aria-hidden="true"></div>
        <p class="gy-player__step" data-mobility-step></p>
    </div>

    <div class="gy-player__media" data-mobility-media></div>

    <div class="gy-player__text">
        <h2 class="gy-player__name" data-mobility-name></h2>
        <p class="gy-player__desc" data-mobility-desc></p>
    </div>

    <div class="gy-player__clock">
        <p class="gy-player__time" data-mobility-time role="timer">--</p>
        <p class="gy-player__side" data-mobility-side></p>
    </div>
    <div class="gy-player__bar" aria-hidden="true"><span data-mobility-bar></span></div>

    <div class="gy-player__controls">
        <button type="button" class="gy-round" data-mobility-prev aria-label="Postura anterior"><?= icon('chevron-left') ?></button>
        <button type="button" class="btn btn--primary gy-player__pause" data-mobility-pause aria-pressed="false">
            <?= icon('clock') ?> <span data-mobility-pause-label>Pausar</span>
        </button>
        <button type="button" class="gy-round" data-mobility-next aria-label="Siguiente postura"><?= icon('chevron-right') ?></button>
    </div>
</section>

<!-- Las posturas, una a una -->
<section class="gy-sec" data-mobility-list aria-labelledby="gy-poses">
    <h2 class="gy-sec__title" id="gy-poses">Las posturas, paso a paso</h2>

    <ol class="gy-poses">
        <?php foreach ($poses as $index => $pose) : ?>
            <?php $exercise = $media[(int) $pose['id']] ?? null; ?>
            <li class="gy-pose" data-mobility-pose
                data-name="<?= e((string) $pose['name']) ?>"
                data-desc="<?= e((string) $pose['description']) ?>"
                data-seconds="<?= e((string) $pose['duration_sec']) ?>"
                data-per-side="<?= (int) $pose['per_side'] === 1 ? '1' : '0' ?>"
                data-image="<?= e($exercise === null ? '' : (string) (ExerciseMediaService::publicUrl($exercise['media_url']) ?? '')) ?>">

                <div class="gy-pose__media">
                    <?php if ($exercise !== null) : ?>
                        <?php
                        $mediaSize = 'sm';
                        require VIEWS_PATH . '/partials/exercise-media.php';
                        ?>
                    <?php else : ?>
                        <span class="gy-pose__n" aria-hidden="true"><?= e((string) ($index + 1)) ?></span>
                    <?php endif; ?>
                </div>

                <div class="gy-pose__body">
                    <p class="gy-pose__name"><?= e((string) $pose['name']) ?></p>
                    <p class="gy-pose__time">
                        <?= icon('clock') ?>
                        <?= e((string) $pose['duration_sec']) ?> s
                        <?= (int) $pose['per_side'] === 1 ? 'por lado' : '' ?>
                    </p>
                    <p class="gy-pose__desc"><?= e((string) $pose['description']) ?></p>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<!-- Registrar la sesión -->
<section class="gy-card">
    <h2 class="gy-card__title">Al terminar</h2>
    <p class="gy-note">
        Se guarda como sesión de movilidad en tu historial. No cuenta como entreno de
        fuerza, así que no te descuadra las cifras ni las gráficas de volumen.
    </p>

    <form method="post" action="<?= e(url('/gym/movilidad/' . $routine['id'] . '/terminar')) ?>"
          data-mobility-finish>
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= e($volver) ?>">
        <input type="hidden" name="seconds" value="<?= e((string) $totalSec) ?>" data-mobility-seconds>

        <button type="submit" class="btn btn--primary btn--block">
            <?= icon('check') ?> He terminado
        </button>
    </form>
</section>
</div>

<script src="<?= e(asset('js/mobility.js')) ?>" defer></script>

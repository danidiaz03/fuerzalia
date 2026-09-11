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
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/movilidad', 'Movilidad') ?>
        <h1 class="page-title"><?= e($routine['name']) ?></h1>
        <p class="page-lead">
            <?= e($routine['description']) ?>
        </p>
    </div>
</div>

<section class="card card--compact">
    <div class="stats">
        <div class="stat">
            <span class="stat__label">Posturas</span>
            <span class="stat__value"><?= e((string) count($poses)) ?></span>
        </div>
        <div class="stat stat--highlight">
            <span class="stat__label">Duración</span>
            <span class="stat__value"><?= e(MobilityRoutine::durationLabel($totalSec)) ?></span>
        </div>
    </div>

    <!-- Solo tiene sentido con JavaScript: mobility.js lo muestra. -->
    <div class="mobility-start" data-mobility-start hidden>
        <button type="button" class="btn btn--primary" data-mobility-play>
            <?= icon('timer') ?> Empezar con el temporizador
        </button>
        <p class="card__note">
            Te avisa al cambiar de postura y de lado con un pitido y una vibración corta.
            Puedes pausar o saltar en cualquier momento.
        </p>
    </div>
</section>

<!-- =====================================================================
     El temporizador. Está vacío en el HTML y lo rellena mobility.js con
     los datos de la lista de abajo, así que sin JavaScript no estorba.
     ===================================================================== -->
<section class="mobility-player" data-mobility-player hidden aria-live="polite">
    <p class="mobility-player__step" data-mobility-step></p>
    <h2 class="mobility-player__name" data-mobility-name></h2>
    <p class="mobility-player__side" data-mobility-side></p>

    <div class="mobility-player__media" data-mobility-media></div>

    <p class="mobility-player__time" data-mobility-time>--</p>

    <div class="mobility-player__bar" aria-hidden="true">
        <span class="mobility-player__bar-fill" data-mobility-bar></span>
    </div>

    <p class="mobility-player__desc" data-mobility-desc></p>

    <div class="mobility-player__controls">
        <button type="button" class="btn btn--secondary" data-mobility-prev>
            <?= icon('arrow-left') ?> Anterior
        </button>
        <button type="button" class="btn btn--primary" data-mobility-pause aria-pressed="false">
            <?= icon('clock') ?> <span data-mobility-pause-label>Pausar</span>
        </button>
        <button type="button" class="btn btn--secondary" data-mobility-next>
            Siguiente <?= icon('arrow-right') ?>
        </button>
    </div>

    <button type="button" class="btn-link" data-mobility-stop>
        <?= icon('x') ?> Salir del temporizador
    </button>
</section>

<!-- Las posturas, una a una -->
<section class="card" data-mobility-list>
    <h2 class="card__title">Las posturas, paso a paso</h2>

    <ol class="mobility-poses">
        <?php foreach ($poses as $index => $pose) : ?>
            <?php $exercise = $media[(int) $pose['id']] ?? null; ?>
            <li class="mobility-pose" data-mobility-pose
                data-name="<?= e((string) $pose['name']) ?>"
                data-desc="<?= e((string) $pose['description']) ?>"
                data-seconds="<?= e((string) $pose['duration_sec']) ?>"
                data-per-side="<?= (int) $pose['per_side'] === 1 ? '1' : '0' ?>"
                data-image="<?= e($exercise === null ? '' : (string) (ExerciseMediaService::publicUrl($exercise['media_url']) ?? '')) ?>">

                <div class="mobility-pose__media">
                    <?php if ($exercise !== null) : ?>
                        <?php
                        $mediaSize = 'sm';
                        require VIEWS_PATH . '/partials/exercise-media.php';
                        ?>
                    <?php else : ?>
                        <span class="mobility-pose__icon" aria-hidden="true"><?= icon('repeat') ?></span>
                    <?php endif; ?>
                </div>

                <div class="mobility-pose__body">
                    <p class="mobility-pose__name">
                        <span class="mobility-pose__n"><?= e((string) ($index + 1)) ?></span>
                        <?= e((string) $pose['name']) ?>
                    </p>
                    <p class="mobility-pose__time">
                        <?= icon('clock') ?>
                        <?= e((string) $pose['duration_sec']) ?> s
                        <?= (int) $pose['per_side'] === 1 ? 'por lado' : '' ?>
                    </p>
                    <p class="mobility-pose__desc"><?= e((string) $pose['description']) ?></p>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<!-- Registrar la sesión -->
<section class="card">
    <h2 class="card__title">Al terminar</h2>
    <p class="card__note">
        Se guarda como sesión de movilidad en tu historial. No cuenta como entreno de
        fuerza, así que no te descuadra las cifras ni las gráficas de volumen.
    </p>

    <form method="post" action="<?= e(url('/gym/movilidad/' . $routine['id'] . '/terminar')) ?>"
          data-mobility-finish>
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= e($volver) ?>">
        <input type="hidden" name="seconds" value="<?= e((string) $totalSec) ?>" data-mobility-seconds>

        <button type="submit" class="btn btn--primary">
            <?= icon('check') ?> He terminado
        </button>
    </form>
</section>

<script src="<?= e(asset('js/mobility.js')) ?>" defer></script>

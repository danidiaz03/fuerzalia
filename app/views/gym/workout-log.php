<?php
/**
 * Registro de un entreno: series por ejercicio (rediseño «Patio»).
 *
 * La página es modo foco (body.is-focus): sin cabecera ni barra de la
 * app, así que la cabecera la pone esta vista. Con el entreno abierto:
 * salir (sigue en marcha), nombre, cronómetro, «Terminar», el progreso y
 * las fichas de los ejercicios. Con el entreno ya cerrado se ve el
 * detalle de lo que se hizo (DetalleEntreno), con la misma ruta.
 *
 * Funciona sin JavaScript (formularios POST normales). Si hay JS,
 * workout.js envía por fetch a la misma ruta y actualiza la tabla de
 * series, y entreno-foco.js pinta encima la vista «un ejercicio cada vez»
 * (filas Serie · Antes · kg · Reps · ✓) que rellena y envía el
 * formulario de siempre. offline.js y «Repetir última serie» leen esa
 * tabla de series: se conserva tal cual, oculta.
 *
 * @var array<string, mixed>              $session
 * @var array<int, array<string, mixed>>  $blocks
 * @var array<int, array|null>            $lastPerformance
 * @var array<int, array|null>            $suggestions      carga sugerida por ejercicio (StrengthCalculator::suggestNextLoad)
 * @var array<string, array<int, array<string, mixed>>> $groupedExercises
 * @var array<int, string>                $exerciseNotes    chuleta del usuario por ejercicio
 * @var array<int, array|null>            $progressions     entrenar-mejor: plan de progresión por ejercicio
 * @var array<int, array>                 $histories        entrenar-mejor: últimas 8 sesiones por ejercicio
 * @var array<int, array>                 $repRecords       entrenar-mejor: récords por rango de repeticiones
 * @var array<int, array<string, mixed>>  $mobilityRoutines entrenar-mejor: rutinas de movilidad sugeridas
 * @var array<int, array<int, array<string, mixed>>> $alternatives alternativas para «Cambiar ejercicio», por ejercicio
 * @var array<string, mixed>              $deload           semana de descarga (DeloadService::status())
 * @var array<int, array<string, mixed>>  $records          récords del entreno (solo si está cerrado)
 *
 * Todo lo que necesita workout.js (descanso objetivo, nombre del ejercicio,
 * hora de la última serie, sugerencia) va en atributos data-* de la vista:
 * la CSP no permite scripts en línea.
 */

$isFinished = $session['finished_at'] !== null;
$sessionUrl = url('/gym/entrenos/' . $session['id']);
$nombreEntreno = trim((string) ($session['day_name'] ?? '')) !== ''
    ? (string) $session['day_name']
    : ((string) ($session['title'] ?? '') !== '' ? (string) $session['title'] : 'Entreno');

// Entreno ya cerrado: el detalle, sin formularios de series.
if ($isFinished) {
    require __DIR__ . '/workout-detail.php';
    return;
}

// entrenar-mejor: la rutina de calentamiento y la de estiramientos que se
// ofrecen desde aquí. Al terminarlas se vuelve a este mismo entreno.
$rutinaCalentar = null;
$rutinaEstirar  = null;
foreach ($mobilityRoutines ?? [] as $rutinaMovilidad) {
    if ($rutinaCalentar === null && $rutinaMovilidad['purpose'] === 'warmup') {
        $rutinaCalentar = $rutinaMovilidad;
    }
    if ($rutinaEstirar === null && $rutinaMovilidad['purpose'] === 'stretch') {
        $rutinaEstirar = $rutinaMovilidad;
    }
}
$volverAqui = '/gym/entrenos/' . $session['id'];

// Series previstas en total (las de la rutina) y hechas, sin calentamiento:
// es lo que llena la barra de arriba. workout.js la actualiza al guardar.
$plannedSets = 0;
$doneSets    = 0;
foreach ($blocks as $countBlock) {
    $countPlan    = $progressions[(int) $countBlock['exercise_id']] ?? null;
    $plannedSets += $countPlan !== null && !empty($countPlan['sets'])
        ? count($countPlan['sets'])
        : max(0, (int) ($countBlock['target']['target_sets'] ?? 0));
    foreach ($countBlock['sets'] as $countSet) {
        $doneSets += (int) $countSet['is_warmup'] === 1 ? 0 : 1;
    }
}
$plannedSets = max($plannedSets, $doneSets);
$progressPct = $plannedSets > 0 ? min(100, $doneSets / $plannedSets * 100) : 0;

// Cronómetro: lo que lleva el entreno al pintar la página (entreno-foco.js
// lo hace correr). Sin JavaScript se queda como referencia.
$startedTs = strtotime((string) ($session['started_at'] ?? '')) ?: 0;
$elapsed   = $startedTs > 0 ? max(0, time() - $startedTs) : 0;
$clockText = $elapsed >= 3600
    ? intdiv($elapsed, 3600) . ':' . str_pad((string) intdiv($elapsed % 3600, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) ($elapsed % 60), 2, '0', STR_PAD_LEFT)
    : str_pad((string) intdiv($elapsed, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) ($elapsed % 60), 2, '0', STR_PAD_LEFT);
?>
<div class="wk" data-wk>

<!-- Cabecera propia del modo foco: salir, nombre, cronómetro, terminar,
     progreso y (con JS) las fichas de los ejercicios. -->
<header class="wk-head<?= $plannedSets > 0 && $doneSets >= $plannedSets ? ' is-all-done' : '' ?>" data-workout-progress
        data-planned="<?= e((string) $plannedSets) ?>"
        data-started-at="<?= e((string) ($startedTs ?: '')) ?>">
    <div class="wk-head__bar">
        <a class="wk-head__exit" href="<?= e(url('/')) ?>">
            <span class="wk-head__exit-icon wk-only-mobile"><?= icon('chevron') ?></span>
            <span class="wk-head__exit-icon wk-only-desk"><?= icon('chevron-left') ?></span>
            <span class="wk-head__exit-text">Salir <span class="wk-head__exit-more">(sigue en marcha)</span></span>
            <span class="sr-only wk-only-mobile">Ocultar el entreno (sigue en marcha)</span>
        </a>
        <div class="wk-head__title">
            <span class="wk-head__name"><?= e($nombreEntreno) ?></span>
            <span class="wk-head__clock" role="timer" aria-label="Tiempo de entreno" data-foco-clock><?= e($clockText) ?></span>
        </div>
        <div class="wk-head__progress">
            <p class="wk-head__count">
                <strong><span data-summary="sets"><?= e((string) $session['summary']['sets']) ?></span><?php if ($plannedSets > 0) : ?>
                    de <span data-progress-planned><?= e((string) $plannedSets) ?></span><?php endif; ?> series</strong>
                <span class="wk-head__kg">· <span data-summary="volume"><?= e(format_number($session['summary']['volume'], 0)) ?></span> kg levantados</span>
                <span class="wk-head__unsent" data-wk-unsent hidden><?= icon('wifi-off') ?> <span data-wk-unsent-n>0</span> sin enviar</span>
            </p>
            <?php if ($plannedSets > 0) : ?>
                <span class="wk-head__track" aria-hidden="true">
                    <span data-progress-bar style="width: <?= e((string) round($progressPct, 1)) ?>%"></span>
                </span>
            <?php endif; ?>
        </div>
        <div class="wk-head__actions">
            <form method="post" action="<?= e($sessionUrl . '/compartir') ?>" data-wl-open>
                <?= csrf_field() ?>
                <button type="submit" class="wk-head__share" aria-label="Compartir este entreno" title="Compartir este entreno"><?= icon('share') ?></button>
            </form>
            <a class="wk-head__finish" href="#terminar" data-wk-finish>Terminar <span class="wk-only-desk">entreno</span></a>
        </div>
    </div>
    <nav class="wk-chips" data-foco-chips aria-label="Ejercicios de hoy" hidden></nav>
</header>

<!-- Sin conexión: se ve solo sin red (entreno-foco.js). -->
<p class="wk-offline" role="status" data-wk-offline hidden>
    <?= icon('wifi-off') ?>
    <span><strong>Sin conexión.</strong> Sigue entrenando: las series se guardan en el móvil y se envían solas al volver la red.</span>
</p>

<div class="wk-layout">

<nav class="wk-list" data-foco-list aria-label="Ejercicios del entreno" hidden></nav>

<div class="wk-main">

<?php if (($warmup ?? null) !== null) : ?>
    <!-- Calentamiento de hoy (WarmupService): abierto hasta la primera serie -->
    <details class="wk-warm"<?= $doneSets === 0 ? ' open' : '' ?>>
        <summary class="wk-warm__sum">
            <?php $liaPose = 'explica'; $liaSize = 44; $liaClass = 'wk-warm__lia'; require VIEWS_PATH . '/partials/lia.php'; ?>
            <span class="wk-warm__head">
                <span class="wk-warm__title">Calentamiento de <?= e(mb_strtolower($warmup['label'])) ?></span>
                <span class="wk-warm__sub">Unos <?= (int) $warmup['minutes'] ?> min · Lía lo ha preparado con tus pesos</span>
            </span>
            <span class="wk-warm__chev" aria-hidden="true"><?= icon('chevron-down') ?></span>
        </summary>
        <div class="wk-warm__body">
            <ol class="wk-warm__steps">
                <li class="wk-warm__step">
                    <span class="wk-warm__n" aria-hidden="true">1</span>
                    <div class="wk-warm__stepbody">
                        <h3 class="wk-warm__h">Entra en calor</h3>
                        <p class="wk-warm__p"><?= e($warmup['general']) ?></p>
                    </div>
                </li>
                <li class="wk-warm__step">
                    <span class="wk-warm__n" aria-hidden="true">2</span>
                    <div class="wk-warm__stepbody">
                        <h3 class="wk-warm__h">Movilidad para <?= e(mb_strtolower($warmup['label'])) ?></h3>
                        <ul class="wk-warm__list">
                            <?php foreach ($warmup['drills'] as $drill) : ?>
                                <li class="wk-warm__item">
                                    <span class="wk-warm__iname"><?= e($drill['name']) ?></span>
                                    <span class="wk-warm__idose"><?= e($drill['dose']) ?></span>
                                    <span class="wk-warm__iwhy"><?= e($drill['why']) ?></span>
                                    <?php $liaVideo = ExercisePatternService::video((string) $drill['name'], '', 'bodyweight'); ?>
                                    <?php if ($liaVideo !== null) : ?>
                                        <details class="wk-warm__video">
                                            <summary><?= icon('play') ?> Ver cómo se hace</summary>
                                            <?php require VIEWS_PATH . '/partials/lia-video.php'; ?>
                                        </details>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($rutinaCalentar !== null) : ?>
                            <a class="btn btn--secondary btn--sm wk-warm__timer"
                               href="<?= e(url('/gym/movilidad/' . $rutinaCalentar['id'] . '?volver=' . rawurlencode($volverAqui))) ?>">
                                <?= icon('timer') ?> Con temporizador
                            </a>
                        <?php endif; ?>
                    </div>
                </li>
                <?php if ($warmup['ramps'] !== []) : ?>
                    <li class="wk-warm__step">
                        <span class="wk-warm__n" aria-hidden="true">3</span>
                        <div class="wk-warm__stepbody">
                            <h3 class="wk-warm__h">Series de aproximación</h3>
                            <p class="wk-warm__p">Subiendo poco a poco hasta tu peso de hoy. Descansa lo justo (30–60 s) y no las apuntes como series de trabajo.</p>
                            <?php foreach ($warmup['ramps'] as $ramp) : ?>
                                <div class="wk-warm__ramp">
                                    <p class="wk-warm__rname">
                                        <?= e($ramp['name']) ?>
                                        <?php if ($ramp['work_kg'] !== null) : ?>
                                            <span class="wk-warm__rwork">hoy <?= e(format_number((float) $ramp['work_kg'], 1)) ?> kg</span>
                                        <?php endif; ?>
                                    </p>
                                    <ul class="wk-warm__sets">
                                        <?php foreach ($ramp['sets'] as $rs) : ?>
                                            <li class="wk-warm__set">
                                                <strong><?= $rs['kg'] !== null ? e(format_number((float) $rs['kg'], 1)) . ' kg' : e($rs['label']) ?></strong>
                                                <span>× <?= (int) $rs['reps'] ?></span>
                                                <?php if ($rs['kg'] !== null) : ?><small><?= e($rs['label']) ?></small><?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </li>
                <?php endif; ?>
            </ol>
        </div>
    </details>
<?php elseif ($rutinaCalentar !== null) : ?>
    <!-- entrenar-mejor: calentar antes de la primera serie -->
    <section class="wk-nudge mobility-nudge">
        <span class="wk-nudge__icon" aria-hidden="true"><?= icon('flame') ?></span>
        <p class="wk-nudge__text">
            <strong>¿Calentamos antes?</strong>
            <?= e((string) $rutinaCalentar['name']) ?>, <?= e(MobilityRoutine::durationLabel((int) $rutinaCalentar['total_sec'])) ?>
            con temporizador. Vuelves aquí al terminar.
        </p>
        <a class="btn btn--sm wk-nudge__btn"
           href="<?= e(url('/gym/movilidad/' . $rutinaCalentar['id'] . '?volver=' . rawurlencode($volverAqui))) ?>">
            <?= icon('timer') ?> Calentar
        </a>
    </section>
<?php endif; ?>

<?php
// Semana de descarga: aquí solo el aviso de que está en curso; la
// propuesta se hace en la portada del gimnasio, no a mitad de entreno.
// cardio-y-salud: si no, cómo llegas hoy (sueño y, si toca, ciclo).
?>
<div class="wk-today">
    <?php
    if (($deload['state'] ?? 'none') === 'active') {
        require VIEWS_PATH . '/partials/descarga.php';
    } else {
        require VIEWS_PATH . '/partials/recuperacion-hoy.php';
    }
    ?>
</div>

<?php if ($blocks === []) : ?>
    <section class="wk-empty">
        <span class="wk-empty__icon" aria-hidden="true"><?= icon('dumbbell') ?></span>
        <h1 class="wk-empty__title">Añade el primer ejercicio</h1>
        <p class="wk-empty__text">Es un entreno libre: elige un ejercicio y apunta su primera serie.</p>
        <a class="btn btn--primary" href="#anadir-ejercicio" data-wk-add-open><?= icon('plus') ?> Añadir ejercicio</a>
    </section>
<?php endif; ?>

<!-- Bloques de ejercicio -->
<?php foreach ($blocks as $block) : ?>
    <?php
    $exerciseId = (int) $block['exercise_id'];
    $last       = $lastPerformance[$exerciseId] ?? null;
    $target     = $block['target'];
    $suggestion = $suggestions[$exerciseId] ?? null;

    // entrenar-mejor: plan de progresión, historial y récords por rango.
    $plan       = $progressions[$exerciseId] ?? null;
    $historia   = $histories[$exerciseId] ?? [];
    $rangos     = $repRecords[$exerciseId] ?? [];
    $miniGrafica = SparklineService::svg(
        SparklineService::seriesFromHistory($historia),
        'Evolución de ' . (string) $block['exercise_name'] . ' en las últimas sesiones'
    );

    // Descanso objetivo para el temporizador: el de la rutina o 90 s.
    $restSec = (int) ($target['target_rest_sec'] ?? 0) > 0 ? (int) $target['target_rest_sec'] : 90;

    // Hora de la última serie guardada: si la página se acaba de recargar
    // tras un POST normal, workout.js arranca el descanso a partir de ella.
    $lastSetAt = '';
    if ($block['sets'] !== []) {
        $lastSetRow = end($block['sets']);
        $lastSetTs  = strtotime((string) ($lastSetRow['created_at'] ?? ''));
        $lastSetAt  = $lastSetTs === false ? '' : (string) $lastSetTs;
    }

    // Superserie: los ejercicios del mismo grupo se pintan unidos y, al
    // entrenar, se encadenan (workout.js salta al siguiente en vez de
    // proponer descanso hasta que se cierra la vuelta).
    $enSuperserie = (int) $block['superset_size'] > 1;
    $clasesBloque = 'card exercise-block';
    if ($enSuperserie) {
        $clasesBloque .= ' superset-block'
            . ($block['superset_first'] ? ' superset-block--first' : '')
            . ($block['superset_last'] ? ' superset-block--last' : '');
    }

    $nota = $exerciseNotes[$exerciseId] ?? '';

    // Máquina asistida: los kilos que se apuntan son la ayuda.
    $asistido = Exercise::isAssisted($exerciseId);

    // Lista de series: las hechas (sin calentamiento) frente a las previstas.
    // Con plan de progresión (5/3/1, lineal…) manda el número de series del plan.
    $targetSets = $plan !== null && !empty($plan['sets'])
        ? count($plan['sets'])
        : max(0, (int) ($target['target_sets'] ?? 0));
    $blockDone  = 0;
    foreach ($block['sets'] as $blockSet) {
        $blockDone += (int) $blockSet['is_warmup'] === 1 ? 0 : 1;
    }
    if ($targetSets > 0 && $blockDone >= $targetSets) {
        $clasesBloque .= ' is-complete';
    }

    // Vídeo de la técnica (o buscarlo, si el ejercicio no tiene).
    $videoUrl = Exercise::videoFor($exerciseId);

    // Datos para el registro «un ejercicio cada vez» (entreno-foco.js): lo
    // que se hizo la última vez, el plan de progresión y la sugerencia, para
    // prellenar cada fila sin tener que leerlos del texto.
    $focoData = [
        'assisted' => $asistido,
        'target'  => $targetSets,
        'repsMin' => (int) ($target['target_reps_min'] ?? 0),
        'repsMax' => (int) ($target['target_reps_max'] ?? 0),
        'rest'    => $restSec,
        'group'   => Exercise::groupLabel($block['muscle_group']),
        'last'    => array_map(static fn (array $ls): array => ['w' => WorkoutSet::enteredKg($ls), 'r' => (int) $ls['reps']], $last['sets'] ?? []),
        'lastDate' => $last !== null ? format_date((string) $last['date']) : '',
        'plan'    => $plan !== null ? array_map(static fn (array $ps): array => ['w' => (float) $ps['weight_kg'], 'r' => (int) $ps['reps'], 'amrap' => (bool) $ps['amrap']], $plan['sets'] ?? []) : [],
        'planText' => $plan !== null
            ? trim((string) ($plan['scheme_label'] ?? '')
                . ($plan['week'] !== null ? ' · semana ' . $plan['week'] . ' de 4' : '')
                . (!empty(array_filter($plan['sets'] ?? [], static fn (array $ps): bool => (bool) $ps['amrap'])) ? ' · la del «+», todas las que puedas' : '')
                . (!empty($plan['deload']) ? ' · semana suave' : ''))
            : '',
        'suggest' => $suggestion !== null && $plan === null ? ['w' => (float) $suggestion['weight_kg'], 'r' => (int) $suggestion['reps_min'], 'action' => (string) $suggestion['action']] : null,
        'superset' => $enSuperserie
            ? 'Superserie ' . $block['superset_group'] . ' · ' . $block['superset_index'] . ' de ' . $block['superset_size']
                . ($block['superset_last'] ? ' · descansa al terminar' : ' · sigue sin descanso')
            : '',
    ];
    ?>
    <section class="<?= e($clasesBloque) ?>" id="ej-<?= e((string) $exerciseId) ?>"
             data-target-sets="<?= e((string) $targetSets) ?>"
             data-foco="<?= e((string) json_encode($focoData, JSON_UNESCAPED_UNICODE)) ?>"
             data-exercise-id="<?= e((string) $exerciseId) ?>"
             <?= $asistido ? 'data-assisted' : '' ?>
             data-exercise-name="<?= e($block['exercise_name']) ?>"
             data-rest="<?= e((string) $restSec) ?>"
             data-last-set-at="<?= e($lastSetAt) ?>"
             <?php if ($enSuperserie) : ?>
                 data-superset-group="<?= e((string) $block['superset_group']) ?>"
                 data-superset-index="<?= e((string) $block['superset_index']) ?>"
                 data-superset-size="<?= e((string) $block['superset_size']) ?>"
                 <?= $block['superset_last'] ? 'data-superset-last' : '' ?>
             <?php endif; ?>>

        <?php if ($enSuperserie) : ?>
            <p class="superset-tag superset-tag--block">
                <?= icon('repeat') ?>
                Superserie <?= e((string) $block['superset_group']) ?>
                · ejercicio <?= e((string) $block['superset_index']) ?> de <?= e((string) $block['superset_size']) ?>
                <?php if ($block['superset_last']) : ?>
                    · descansa al terminar
                <?php else : ?>
                    · sigue sin descanso
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <div class="exercise-block__head">
            <h2 class="exercise-block__title">
                <span class="exercise-block__check" aria-hidden="true"><?= icon('check') ?></span>
                <?= e($block['exercise_name']) ?>
            </h2>
            <span class="exercise-block__group"><?= e(Exercise::groupLabel($block['muscle_group'])) ?></span>
        </div>

        <?php
        // Cambiar ejercicio (WorkoutSwapService): solo en huecos de la rutina.
        $alternativas = $alternatives[$exerciseId] ?? null;
        $huecoId      = $block['routine_exercise_id'] ?? null;
        ?>
        <?php if (!empty($block['swapped_from'])) : ?>
            <div class="swap-note">
                <span><?= icon('repeat') ?> Hoy en lugar de <strong><?= e((string) $block['swapped_from']) ?></strong>. La rutina no cambia.</span>
                <form method="post" action="<?= e(url('/gym/entrenos/' . $session['id'] . '/cambiar/deshacer')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="routine_exercise_id" value="<?= e((string) $huecoId) ?>">
                    <button type="submit" class="btn btn--sm"><?= icon('undo') ?> Volver a <?= e((string) $block['swapped_from']) ?></button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($target !== null) : ?>
            <?php
            $repsMin  = (int) $target['target_reps_min'];
            $repsMax  = (int) $target['target_reps_max'];
            $repsText = $repsMax > $repsMin ? $repsMin . ' a ' . $repsMax : (string) $repsMin;
            $restTxt  = (int) $target['target_rest_sec'];
            $restTxt  = $restTxt >= 60 ? intdiv($restTxt, 60) . ':' . str_pad((string) ($restTxt % 60), 2, '0', STR_PAD_LEFT) . ' min' : $restTxt . ' s';
            ?>
            <p class="exercise-target">
                <?= e(plural((int) $target['target_sets'], 'serie', 'series')) ?> de <?= e($repsText) ?> repeticiones
                · descansa <?= e($restTxt) ?>
                <?php if (!empty($target['notes'])) : ?>
                    · <?= e($target['notes']) ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <!-- Qué hizo la última vez -->
        <?php if ($last !== null && $last['sets'] !== []) : ?>
            <div class="last-time">
                <span class="last-time__label">Última vez (<?= e(format_date($last['date'])) ?>):</span>
                <span class="last-time__sets">
                    <?php foreach ($last['sets'] as $set) : ?>
                        <span class="last-time__set">
                            <?= e(WorkoutSet::loadLabel($set)) ?> × <?= e((string) $set['reps']) ?>
                            <?php if ($set['rpe'] !== null) : ?>
                                <small>@<?= e(format_number((float) $set['rpe'], 1)) ?></small>
                            <?php endif; ?>
                        </span>
                    <?php endforeach; ?>
                </span>
            </div>

            <?php if ($suggestion !== null && $plan === null) : ?>
                <!-- Progresión sugerida (regla fija, sin IA). El botón «Usar» lo añade workout.js. -->
                <div class="suggestion suggestion--<?= e($suggestion['action']) ?>" data-suggestion
                     data-weight="<?= e(number_value((float) $suggestion['weight_kg'])) ?>"
                     data-reps="<?= e((string) $suggestion['reps_min']) ?>">
                    <?= icon($suggestion['action'] === 'increase' ? 'arrow-up' : ($suggestion['action'] === 'deload' ? 'shield' : 'target')) ?>
                    <span class="suggestion__text">
                        <span class="suggestion__label">Hoy toca:</span>
                        <strong><?= e(format_number((float) $suggestion['weight_kg'], 1)) ?> kg<?= $asistido ? ' de ayuda' : '' ?>
                            × <?= e((string) $suggestion['reps_min']) ?>-<?= e((string) $suggestion['reps_max']) ?></strong>
                        · <?= e($suggestion['reason']) ?>
                    </span>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <p class="card__note">Primera vez que apuntas este ejercicio.</p>
        <?php endif; ?>

        <?php if ($plan !== null) : ?>
            <!-- entrenar-mejor: plan de progresión -->
            <div class="progression<?= $plan['deload'] ? ' progression--deload' : '' ?>" data-progression
                 data-weight="<?= e(number_value((float) $plan['weight_kg'])) ?>"
                 data-reps="<?= e((string) $plan['reps']) ?>">
                <p class="progression__head">
                    <?= icon($plan['deload'] ? 'shield' : 'target') ?>
                    <span class="progression__scheme"><?= e((string) $plan['scheme_label']) ?></span>
                    <?php if ($plan['week'] !== null) : ?>
                        <span class="tag">semana <?= e((string) $plan['week']) ?> de 4</span>
                    <?php endif; ?>
                    <?php if ($plan['deload']) : ?>
                        <span class="tag tag--warning">descarga</span>
                    <?php endif; ?>
                </p>

                <p class="progression__text"><?= e((string) $plan['text']) ?></p>

                <?php if ($plan['sets'] !== []) : ?>
                    <ul class="progression__sets">
                        <?php foreach ($plan['sets'] as $numero => $serie) : ?>
                            <li class="progression__set<?= $serie['amrap'] ? ' progression__set--amrap' : '' ?>">
                                <span class="progression__set-n"><?= e((string) ($numero + 1)) ?>ª</span>
                                <strong><?= e(format_number((float) $serie['weight_kg'], 1)) ?> kg</strong>
                                × <?= e((string) $serie['reps']) ?><?= $serie['amrap'] ? '+' : '' ?>
                                <small><?= e((string) $serie['label']) ?><?= $serie['amrap'] ? ' · a tope' : '' ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Series de hoy. Es el estado que leen workout.js, offline.js y
             «Repetir última serie»: con JS queda oculta y entreno-foco.js
             pinta las filas a partir de ella. -->
        <div data-sets-container>
            <?php if ($block['sets'] === []) : ?>
                <p class="empty-state empty-state--sm">Sin series todavía.</p>
            <?php else : ?>
                <table class="sets-table sets-table--check">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col"><?= $asistido ? 'Ayuda' : 'Peso' ?></th>
                            <th scope="col">Reps</th>
                            <th scope="col">RPE</th>
                            <th scope="col">1RM est.</th>
                            <th scope="col"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($block['sets'] as $set) : ?>
                            <?php /* experiencia: deslizar para borrar en el móvil. */ ?>
                            <tr class="<?= (int) $set['is_warmup'] === 1 ? 'is-warmup' : '' ?>"
                                data-swipe-delete="form[data-delete-set]">
                                <td>
                                    <span class="sets-table__tick" aria-hidden="true"><?= icon('check') ?></span>
                                    <?= e((string) $set['set_number']) ?>
                                    <?php if ((int) $set['is_warmup'] === 1) : ?>
                                        <span class="tag">cal.</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(WorkoutSet::loadLabel($set)) ?></td>
                                <td><?= e((string) $set['reps']) ?></td>
                                <td><?= $set['rpe'] === null ? '—' : e(format_number((float) $set['rpe'], 1)) ?></td>
                                <td><?= $set['estimated_1rm'] === null ? '—' : e(format_number((float) $set['estimated_1rm'], 1)) ?></td>
                                <td class="sets-table__actions">
                                    <form method="post" action="<?= e(url('/gym/series/' . $set['id'] . '/borrar')) ?>"
                                          class="inline-form" data-delete-set>
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar serie"><?= icon('trash') ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Añadir serie (sin JS es el formulario de siempre) -->
        <?php
        // Prellenamos con la última serie de hoy o, si no hay, con la de la sesión anterior.
        $reference = $block['sets'] !== [] ? end($block['sets']) : ($last['sets'][0] ?? null);
        $prefWeight = $reference === null ? '' : rtrim(rtrim(number_format(WorkoutSet::enteredKg($reference), 2, '.', ''), '0'), '.');
        $prefReps   = $reference === null ? ($target['target_reps_min'] ?? '') : $reference['reps'];

        // Las que faltan, en gris: «Serie 3 · 80 kg × 6». workout.js las
        // vuelve a pintar al guardar cada serie.
        $pendingSets = max(0, $targetSets - $blockDone);
        ?>
        <ol class="sets-pending" data-sets-pending aria-label="Series que faltan">
            <?php for ($k = 1; $k <= $pendingSets; $k++) : ?>
                <li class="sets-pending__row<?= $k === 1 ? ' is-next' : '' ?>">
                    <span class="sets-pending__circle" aria-hidden="true"></span>
                    <span>Serie <?= e((string) ($blockDone + $k)) ?></span>
                    <?php if ($prefWeight !== '' || $prefReps !== '') : ?>
                        <span class="sets-pending__plan">
                            <?= $prefWeight !== '' ? e(format_number((float) $prefWeight, 1)) . ($asistido ? ' kg de ayuda × ' : ' kg × ') : '' ?><?= e((string) $prefReps) ?>
                        </span>
                    <?php endif; ?>
                </li>
            <?php endfor; ?>
        </ol>
        <form method="post" action="<?= e($sessionUrl . '/series') ?>" class="set-form" data-set-form>
            <?= csrf_field() ?>
            <input type="hidden" name="exercise_id" value="<?= e((string) $exerciseId) ?>">

            <div class="field field--weight" data-weight-field>
                <label for="w-<?= e((string) $exerciseId) ?>"><?= $asistido ? 'Ayuda (kg)' : 'Peso (kg)' ?></label>
                <input type="number" id="w-<?= e((string) $exerciseId) ?>" name="weight_kg"
                       min="0" max="1000" step="0.01" inputmode="decimal" enterkeyhint="next"
                       value="<?= e((string) $prefWeight) ?>">
            </div>

            <div class="field field--reps" data-reps-field>
                <label for="r-<?= e((string) $exerciseId) ?>">Reps</label>
                <input type="number" id="r-<?= e((string) $exerciseId) ?>" name="reps"
                       min="0" max="1000" step="1" inputmode="numeric" enterkeyhint="done" required
                       value="<?= e((string) $prefReps) ?>">
            </div>

            <details class="set-more">
                <summary class="set-more__summary">Más opciones</summary>
                <div class="set-more__body">
                    <div class="field">
                        <label for="rpe-<?= e((string) $exerciseId) ?>">Esfuerzo (1 a 10)</label>
                        <input type="number" id="rpe-<?= e((string) $exerciseId) ?>" name="rpe"
                               min="1" max="10" step="0.5" inputmode="decimal" placeholder="—"
                               aria-describedby="rpe-hint-<?= e((string) $exerciseId) ?>">
                        <p class="field__hint" id="rpe-hint-<?= e((string) $exerciseId) ?>">10 = no podías hacer ni una más. Opcional.</p>
                    </div>

                    <div class="field field--check">
                        <label class="switch">
                            <input type="checkbox" name="is_warmup" value="1">
                            <span>Es de calentamiento (no cuenta)</span>
                        </label>
                    </div>
                </div>
            </details>

            <div class="field field--actions">
                <button type="submit" class="btn btn--primary set-done-btn">
                    <?= icon('check') ?>
                    <span data-set-label><?= $targetSets > 0 && $blockDone < $targetSets
                        ? 'Hecha · serie ' . e((string) ($blockDone + 1)) . ' de ' . e((string) $targetSets)
                        : 'Guardar serie' ?></span>
                </button>
                <!-- El botón de micrófono solo lo añade voz.js, y solo si el
                     navegador tiene Web Speech API (Firefox no la tiene). -->
                <span data-voice-slot></span>
            </div>

            <p class="field__error" data-set-error hidden></p>
        </form>
        <?php // Con el ejercicio completo el formulario se pliega (workout.js); esto lo vuelve a abrir. ?>
        <button type="button" class="btn btn--sm add-more-set" data-add-more hidden>
            <?= icon('plus') ?> Otra serie
        </button>

        <!-- Opciones del ejercicio: nota, cambiarlo, técnica y récords. Sin
             JS se ven aquí; con JS van a la hoja «Más opciones». -->
        <div class="ex-options" data-ex-options data-exercise-note>
            <p class="exercise-note__text<?= $nota === '' ? ' is-empty' : '' ?>" data-note-text>
                <?= $nota === '' ? 'Sin nota. Apunta aquí lo que no quieras volver a recordar.' : nl2br(e($nota)) ?>
            </p>

            <!-- Chuleta del ejercicio: se guarda y acompaña a todos los entrenos -->
            <details class="tool ex-option exercise-note__editor">
                <summary class="tool__summary ex-option__summary">
                    <span class="ex-option__icon" aria-hidden="true"><?= icon('edit') ?></span>
                    <span class="ex-option__text">
                        <span class="ex-option__title"><?= $nota === '' ? 'Añadir una nota' : 'Editar la nota' ?></span>
                        <?php if ($nota !== '') : ?><span class="ex-option__sub"><?= e(mb_strimwidth($nota, 0, 60, '…')) ?></span><?php endif; ?>
                    </span>
                </summary>

                <form method="post" action="<?= e(url('/gym/ejercicios/' . $exerciseId . '/nota')) ?>"
                      class="exercise-note__form ex-option__body" data-note-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_to" value="/gym/entrenos/<?= e((string) $session['id']) ?>#ej-<?= e((string) $exerciseId) ?>">

                    <div class="field">
                        <label for="nota-<?= e((string) $exerciseId) ?>">
                            Tu nota para <?= e($block['exercise_name']) ?>
                        </label>
                        <textarea id="nota-<?= e((string) $exerciseId) ?>" name="note" rows="2"
                                  maxlength="500"
                                  placeholder="Agarre estrecho, banco en 2…"><?= e($nota) ?></textarea>
                        <p class="field__hint">Si la dejas vacía, se borra.</p>
                    </div>

                    <div class="ex-option__actions">
                        <button type="submit" class="btn btn--sm">
                            <?= icon('check') ?> Guardar nota
                        </button>
                        <span class="exercise-note__saved" data-note-saved hidden>Guardada</span>
                    </div>
                </form>
            </details>

            <?php if ($huecoId !== null && $alternativas !== null) : ?>
                <details class="tool ex-option swap-details">
                    <summary class="tool__summary ex-option__summary">
                        <span class="ex-option__icon" aria-hidden="true"><?= icon('repeat') ?></span>
                        <span class="ex-option__text">
                            <span class="ex-option__title">Cambiar por otro ejercicio</span>
                            <?php if ($alternativas !== []) : ?>
                                <span class="ex-option__sub">Parecidos: <?= e(implode(', ', array_map(static fn (array $a): string => mb_strtolower((string) $a['name']), array_slice($alternativas, 0, 2)))) ?></span>
                            <?php endif; ?>
                        </span>
                    </summary>

                    <div class="ex-option__body">
                    <?php if ($alternativas === []) : ?>
                        <p class="card__note">No hay otros ejercicios de <?= e(mb_strtolower(Exercise::groupLabel($block['muscle_group']))) ?> en tu catálogo.</p>
                    <?php else : ?>
                        <form method="post" action="<?= e(url('/gym/entrenos/' . $session['id'] . '/cambiar')) ?>" class="swap-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="routine_exercise_id" value="<?= e((string) $huecoId) ?>">

                            <p class="card__note">
                                ¿Máquina ocupada o hoy molesta? Elige otro de
                                <?= e(mb_strtolower(Exercise::groupLabel($block['muscle_group']))) ?>.
                                Se quedan las series y repeticiones objetivo.
                            </p>

                            <div class="swap-options">
                                <?php foreach (array_slice($alternativas, 0, WorkoutSwapService::SUGGESTIONS) as $alt) : ?>
                                    <button type="submit" name="exercise_id" value="<?= e((string) $alt['id']) ?>" class="swap-option">
                                        <span class="swap-option__name"><?= e($alt['name']) ?></span>
                                        <span class="swap-option__meta">
                                            <?= e(Exercise::equipmentLabel((string) $alt['equipment'])) ?>
                                            <?php if ((int) $alt['times_done'] > 0) : ?>
                                                · lo has hecho <?= e(plural((int) $alt['times_done'], 'vez', 'veces')) ?>
                                            <?php endif; ?>
                                        </span>
                                    </button>
                                <?php endforeach; ?>
                            </div>

                            <?php if (count($alternativas) > WorkoutSwapService::SUGGESTIONS) : ?>
                                <div class="field mt-md">
                                    <label for="swap-<?= e((string) $huecoId) ?>">Otro de la lista</label>
                                    <div class="swap-more">
                                        <select id="swap-<?= e((string) $huecoId) ?>" name="exercise_id_more">
                                            <?php foreach (array_slice($alternativas, WorkoutSwapService::SUGGESTIONS) as $alt) : ?>
                                                <option value="<?= e((string) $alt['id']) ?>"><?= e($alt['name']) ?> · <?= e(Exercise::equipmentLabel((string) $alt['equipment'])) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="use_more" value="1" class="btn btn--sm"><?= icon('repeat') ?> Cambiar</button>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <label class="switch mt-md">
                                <input type="checkbox" name="also_routine" value="1">
                                <span>Cambiarlo también en la rutina, para siempre</span>
                            </label>
                        </form>
                    <?php endif; ?>
                    </div>
                </details>
            <?php endif; ?>

            <?php $exercise = ['name' => $block['exercise_name'], 'media_url' => $block['media_url'] ?? null, 'video_url' => $videoUrl]; ?>
            <?php
            $fila     = Exercise::videoRow((int) $exerciseId);
            $liaVideo = $fila !== null && ExercisePatternService::replacesVideo($fila)
                ? ExercisePatternService::video((string) $fila['name'], (string) $fila['muscle_group'], (string) $fila['equipment'])
                : null;
            ?>
            <details class="tool ex-option video-details" data-ex-technique>
                <summary class="tool__summary ex-option__summary">
                    <span class="ex-option__icon" aria-hidden="true"><?= icon('play') ?></span>
                    <span class="ex-option__text">
                        <span class="ex-option__title">Ver la técnica</span>
                        <?php if ($liaVideo !== null) : ?><span class="ex-option__sub">Con Lía: el movimiento y la explicación</span><?php elseif ($videoUrl === null) : ?><span class="ex-option__sub">Este ejercicio aún no tiene vídeo: lo buscamos en YouTube</span><?php endif; ?>
                    </span>
                </summary>
                <div class="ex-option__body">
                    <?php if ($liaVideo !== null) : ?>
                        <?php require VIEWS_PATH . '/partials/lia-video.php'; ?>
                    <?php else : ?>
                        <?php $videoCompact = false; require VIEWS_PATH . '/partials/exercise-video.php'; ?>
                    <?php endif; ?>
                    <a class="btn btn--secondary btn--sm ex-option__more"
                       href="<?= e(url('/gym/ejercicios/' . $exerciseId) . '?volver=' . rawurlencode('/gym/entrenos/' . (int) $session['id'])) ?>">
                        <?= icon('book') ?> Técnica y ficha completa
                    </a>
                </div>
            </details>

            <?php if ($miniGrafica !== '' || $rangos !== []) : ?>
                <?php $mejorRango = $rangos[0] ?? null; ?>
                <details class="tool ex-option history-details">
                    <summary class="tool__summary ex-option__summary">
                        <span class="ex-option__icon" aria-hidden="true"><?= icon('trophy') ?></span>
                        <span class="ex-option__text">
                            <span class="ex-option__title">Récords e historial</span>
                            <?php if ($mejorRango !== null) : ?>
                                <span class="ex-option__sub"><?= e((string) $mejorRango['label']) ?>: <?= e(format_number((float) $mejorRango['value'], 1)) ?> kg</span>
                            <?php endif; ?>
                        </span>
                    </summary>
                    <div class="exercise-history ex-option__body">
                        <?php if ($miniGrafica !== '') : ?>
                            <div class="exercise-history__chart">
                                <p class="exercise-history__title">
                                    Últimas <?= e((string) count($historia)) ?> sesiones
                                    <small>tu mejor serie de cada día, en fuerza estimada</small>
                                </p>
                                <?= $miniGrafica ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($rangos !== []) : ?>
                            <div class="exercise-history__records">
                                <p class="exercise-history__title">Tus récords</p>
                                <ul class="rm-list">
                                    <?php foreach ($rangos as $rango) : ?>
                                        <li class="rm-list__item">
                                            <span class="rm-list__label"><?= e((string) $rango['label']) ?></span>
                                            <strong><?= e(format_number((float) $rango['value'], 1)) ?> kg</strong>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endif; ?>

            <?php
            // «Quitar de este entreno» (WorkoutRemovalService): sus series de
            // hoy se borran y, si viene de la rutina, no vuelve a salir hoy.
            $seriesHoy = count($block['sets']);
            $avisoQuitar = '¿Quitar «' . $block['exercise_name'] . '» de este entreno? '
                . ($seriesHoy === 1 ? 'Se borra su serie de hoy. ' : ($seriesHoy > 1 ? 'Se borran sus ' . $seriesHoy . ' series de hoy. ' : ''))
                . 'La rutina no cambia.';
            ?>
            <form method="post" action="<?= e($sessionUrl . '/quitar') ?>" class="ex-option ex-option--remove"
                  data-ex-remove data-confirm="<?= e($avisoQuitar) ?>" data-confirm-ok="Sí, quitar">
                <?= csrf_field() ?>
                <input type="hidden" name="exercise_id" value="<?= e((string) $exerciseId) ?>">
                <button type="submit" class="ex-option__summary ex-option__btn">
                    <span class="ex-option__icon" aria-hidden="true"><?= icon('trash') ?></span>
                    <span class="ex-option__text">
                        <span class="ex-option__title">Quitar de este entreno</span>
                        <span class="ex-option__sub">Solo hoy: la rutina no cambia</span>
                    </span>
                </button>
            </form>
        </div>
    </section>
<?php endforeach; ?>

<!-- Añadir otro ejercicio al entreno: hoja en el móvil. Con JS, buscador
     y lista; sin JS, el selector de siempre. -->
<details class="sheet wk-add" id="anadir-ejercicio" data-wk-add>
    <summary class="sheet__trigger wk-add__trigger"><?= icon('plus') ?> Añadir ejercicio</summary>
    <div class="sheet__panel wk-sheet__panel">
        <div class="sheet__head wk-sheet__head">
            <h2 class="sheet__title wk-sheet__title">Añadir ejercicio</h2>
            <button type="button" class="wk-sheet__close" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
        </div>

        <div data-exercise-picker>
            <div class="wk-pick" data-wk-pick hidden>
                <label class="wk-pick__search">
                    <?= icon('search') ?>
                    <span class="sr-only">Buscar un ejercicio</span>
                    <input type="search" placeholder="Nombre, músculo o material" autocomplete="off" enterkeyhint="search" data-wk-pick-q>
                </label>
                <div class="wk-pick__groups" role="group" aria-label="Músculo" data-wk-pick-groups></div>
                <div class="wk-pick__groups" role="group" aria-label="Material" data-wk-pick-equipment></div>
                <ul class="wk-pick__list" data-wk-pick-list></ul>
                <p class="wk-pick__none" data-wk-pick-none hidden>No hay ejercicios que coincidan. Prueba con menos filtros o créalo abajo.</p>
            </div>

            <form method="post" action="<?= e($sessionUrl . '/series') ?>" class="target-form wk-add__form" novalidate data-wk-add-form>
                <?= csrf_field() ?>

                <p class="wk-add__chosen" data-wk-add-chosen hidden></p>

                <div class="field field--wide" data-wk-add-select>
                    <label for="extra-exercise">Ejercicio</label>
                    <select id="extra-exercise" name="exercise_id" required>
                        <option value="">Elige uno…</option>
                        <?php foreach ($groupedExercises as $groupKey => $groupExercises) : ?>
                            <optgroup label="<?= e(Exercise::groupLabel($groupKey)) ?>" data-group="<?= e($groupKey) ?>">
                                <?php foreach ($groupExercises as $option) : ?>
                                    <option value="<?= e((string) $option['id']) ?>" data-equipment="<?= e((string) $option['equipment']) ?>" data-equipment-label="<?= e(Exercise::equipmentLabel((string) $option['equipment'])) ?>"<?= (int) $option['is_assisted'] === 1 ? ' data-assisted' : '' ?>><?= e($option['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="wk-add__set" data-wk-add-set>
                    <div class="field">
                        <label for="extra-weight" data-wk-add-kg>Kilos</label>
                        <input type="number" id="extra-weight" name="weight_kg" min="0" max="1000" step="0.01" value="0" inputmode="decimal" enterkeyhint="next">
                    </div>

                    <div class="field">
                        <label for="extra-reps">Repeticiones</label>
                        <input type="number" id="extra-reps" name="reps" min="0" max="1000" step="1" required value="10" inputmode="numeric" enterkeyhint="done">
                    </div>
                </div>

                <button type="submit" class="btn btn--primary btn--block" data-wk-add-submit><?= icon('plus') ?> Añadir con esta serie</button>
            </form>

            <?php
            $quickId  = 'entreno';
            $returnTo = '/gym/entrenos/' . $session['id'] . '#extra-exercise';
            require VIEWS_PATH . '/partials/exercise-quick-create.php';
            ?>
        </div>
    </div>
</details>

<!-- Terminar el entreno: hoja en el móvil -->
<details class="sheet wk-finish" id="terminar" data-wk-finish-sheet>
    <summary class="sheet__trigger wk-finish__trigger"><?= icon('check') ?> Terminar el entreno</summary>
    <div class="sheet__panel wk-sheet__panel">
        <div class="sheet__head wk-sheet__head">
            <h2 class="sheet__title wk-sheet__title">Terminar el entreno</h2>
            <button type="button" class="wk-sheet__close" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
        </div>

        <p class="wk-finish__lead" data-wk-finish-lead>Al terminar verás el resumen con tus cifras y tus récords.</p>

        <form method="post" action="<?= e($sessionUrl . '/finalizar') ?>" class="wk-finish__form">
            <?= csrf_field() ?>

            <div class="field">
                <label for="notes">Notas del entreno (opcional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="2000"
                          placeholder="Sensaciones, molestias, ajustes para la próxima…"><?= e($session['notes'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Terminar y ver el resumen</button>
        </form>

        <?php if ($rutinaEstirar !== null) : ?>
            <!-- entrenar-mejor: estirar al terminar -->
            <a class="btn btn--block wk-finish__stretch"
               href="<?= e(url('/gym/movilidad/' . $rutinaEstirar['id'] . '?volver=' . rawurlencode($volverAqui))) ?>">
                <?= icon('mobility') ?> Estirar cinco minutos antes
            </a>
        <?php endif; ?>

        <form method="post" action="<?= e($sessionUrl . '/borrar') ?>" class="wk-finish__delete"
              data-confirm="Se borrará el entreno completo con todas sus series. Esta acción no se puede deshacer. ¿Continuar?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--sm btn--danger"><?= icon('trash') ?> Borrar este entreno</button>
        </form>
    </div>
</details>

</div><!-- /.wk-main -->

<aside class="wk-aside">
    <!-- En escritorio el descanso va aquí (workout.js lo mete en este hueco). -->
    <div class="wk-rest-slot" data-rest-slot>
        <section class="wk-rest-idle" data-rest-idle>
            <span class="wk-rest-idle__label">Descanso</span>
            <span class="wk-rest-idle__icon" aria-hidden="true"><?= icon('timer') ?></span>
            <p class="wk-rest-idle__text">Empieza solo al marcar una serie.</p>
        </section>
    </div>

    <!-- Herramientas que solo tienen sentido con JavaScript: workout.js las muestra. -->
    <div class="wk-tools workout-tools" data-workout-tools
         data-session-id="<?= e((string) $session['id']) ?>"
         data-server-now="<?= e((string) time()) ?>" hidden>
        <label class="switch wk-tools__switch">
            <input type="checkbox" data-rest-auto checked>
            <span>Descanso automático al marcar una serie</span>
        </label>
    </div>

    <button type="button" class="wk-tech" data-wk-tech hidden>
        <span class="wk-tech__thumb" aria-hidden="true"><?= icon('play') ?></span>
        <span class="wk-tech__text">
            <span class="wk-tech__title">Ver la técnica</span>
            <span class="wk-tech__sub" data-wk-tech-name></span>
        </span>
    </button>
</aside>

</div><!-- /.wk-layout -->

<!-- Barra sobre el teclado del móvil al apuntar una serie (entreno-foco.js) -->
<div class="wk-kbbar patio-dock" data-wk-kbbar hidden>
    <span class="wk-kbbar__label" data-wk-kbbar-label></span>
    <button type="button" class="wk-kbbar__btn" data-wk-kbbar-step="-1">−2,5</button>
    <button type="button" class="wk-kbbar__btn" data-wk-kbbar-step="1">+2,5</button>
    <button type="button" class="wk-kbbar__btn wk-kbbar__btn--go" data-wk-kbbar-next>Siguiente</button>
</div>

</div><!-- /.wk -->

<script src="<?= e(asset('js/workout.js')) ?>" defer></script>
<script src="<?= e(asset('js/filtro-ejercicios.js')) ?>" defer></script>
<script src="<?= e(asset('js/entreno-foco.js')) ?>" defer></script>
<script src="<?= e(asset('js/exercises.js')) ?>" defer></script>
<script src="<?= e(asset('js/compartir-entreno.js')) ?>" defer></script>
<script src="<?= e(asset('js/voz.js')) ?>" defer></script>
<script src="<?= e(asset('js/gestos.js')) ?>" defer></script>
<script src="<?= e(asset('js/video.js')) ?>" defer></script>

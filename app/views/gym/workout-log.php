<?php
/**
 * Registro de un entreno: series por ejercicio.
 *
 * Funciona sin JavaScript (formularios POST normales). Si hay JS,
 * workout.js envía por fetch a la misma ruta y actualiza la tabla.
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
 *
 * Todo lo que necesita workout.js (descanso objetivo, nombre del ejercicio,
 * hora de la última serie, sugerencia) va en atributos data-* de la vista:
 * la CSP no permite scripts en línea.
 */

$isFinished = $session['finished_at'] !== null;
$sessionUrl = url('/gym/entrenos/' . $session['id']);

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
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/historial', 'Historial') ?>
        <h1 class="page-title"><?= e(trim((string) ($session['day_name'] ?? '')) !== '' ? $session['day_name'] : ($session['title'] ?: 'Entreno')) ?></h1>
        <p class="page-lead">
            <?= e(format_date_long($session['session_date'])) ?>
            <?php if (!empty($session['routine_name'])) : ?>
                · <?= e($session['routine_name']) ?>
            <?php endif; ?>
            <?php if ($isFinished) : ?>
                · <span class="tag tag--success">finalizado</span>
            <?php else : ?>
                · <span class="tag tag--warning">en curso</span>
            <?php endif; ?>
        </p>
    </div>

    <?php if (!$isFinished) : ?>
        <!-- Herramientas que solo tienen sentido con JavaScript: workout.js las muestra. -->
        <div class="page-head__actions workout-tools" data-workout-tools
             data-session-id="<?= e((string) $session['id']) ?>"
             data-server-now="<?= e((string) time()) ?>" hidden>
            <label class="switch workout-tools__switch">
                <input type="checkbox" data-rest-auto checked>
                <span><?= icon('clock') ?> Temporizador automático</span>
            </label>
            <?php /* El antiguo «Modo entreno» (botones grandes, menos ruido) ya
                     es como se ve siempre la lista de series: sin interruptor. */ ?>
        </div>
    <?php endif; ?>
</div>

<?php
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
?>
<!-- Progreso del entreno: lo único que hace falta ver arriba mientras entrenas -->
<section class="workout-progress<?= $isFinished ? ' is-finished' : '' ?>" data-workout-progress
         data-planned="<?= e((string) $plannedSets) ?>"
         data-started-at="<?= e((string) (strtotime((string) ($session['started_at'] ?? '')) ?: '')) ?>">
    <div class="workout-progress__text">
        <strong>
            <span data-summary="sets"><?= e((string) $session['summary']['sets']) ?></span><?php if ($plannedSets > 0) : ?>
                de <span data-progress-planned><?= e((string) $plannedSets) ?></span><?php endif; ?> series
        </strong>
        <span class="workout-progress__sub">
            <span data-summary="volume"><?= e(format_number($session['summary']['volume'], 0)) ?></span> kg levantados
        </span>
    </div>
    <?php if ($plannedSets > 0) : ?>
        <div class="workout-progress__bar" aria-hidden="true">
            <span data-progress-bar style="width: <?= e((string) round($progressPct, 1)) ?>%"></span>
        </div>
    <?php endif; ?>
    <?php if (!$isFinished) : ?>
        <a class="btn btn--secondary btn--sm workout-progress__finish" href="#terminar"><?= icon('check') ?> Terminar</a>
    <?php endif; ?>
</section>

<?php if (!$isFinished && $rutinaCalentar !== null) : ?>
    <!-- entrenar-mejor: calentar antes de la primera serie -->
    <section class="card card--compact mobility-nudge">
        <p class="mobility-nudge__text">
            <?= icon('flame') ?>
            <span>
                <strong>¿Calentamos?</strong>
                <?= e((string) $rutinaCalentar['name']) ?>: <?= e(MobilityRoutine::durationLabel((int) $rutinaCalentar['total_sec'])) ?>
                con temporizador guiado. Volverás aquí al terminar.
            </span>
        </p>
        <a class="btn btn--secondary btn--sm"
           href="<?= e(url('/gym/movilidad/' . $rutinaCalentar['id'] . '?volver=' . rawurlencode($volverAqui))) ?>">
            <?= icon('timer') ?> Calentar antes
        </a>
    </section>
<?php endif; ?>

<?php if ($blocks === []) : ?>
    <section class="card">
        <p class="empty-state">
            Este entreno no tiene ejercicios todavía. Añade uno con el selector del final.
        </p>
    </section>
<?php endif; ?>

<?php /* cardio-y-salud: cómo llegas hoy (sueño y, si toca, fase del ciclo). */ ?>
<?php
// Semana de descarga: aquí solo el aviso de que está en curso; la
// propuesta se hace en la portada del gimnasio, no a mitad de entreno.
if (($deload['state'] ?? 'none') === 'active' && empty($session['finished_at'])) {
    require VIEWS_PATH . '/partials/descarga.php';
} else {
    require VIEWS_PATH . '/partials/recuperacion-hoy.php';
}
?>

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

    // Datos para el registro «un ejercicio cada vez» (entreno-foco.js): lo
    // que se hizo la última vez, el plan de progresión y la sugerencia, para
    // prellenar cada fila sin tener que leerlos del texto.
    $focoData = [
        'target'  => $targetSets,
        'repsMin' => (int) ($target['target_reps_min'] ?? 0),
        'repsMax' => (int) ($target['target_reps_max'] ?? 0),
        'rest'    => $restSec,
        'group'   => Exercise::groupLabel($block['muscle_group']),
        'last'    => array_map(static fn (array $ls): array => ['w' => (float) $ls['weight_kg'], 'r' => (int) $ls['reps']], $last['sets'] ?? []),
        'plan'    => $plan !== null ? array_map(static fn (array $ps): array => ['w' => (float) $ps['weight_kg'], 'r' => (int) $ps['reps'], 'amrap' => (bool) $ps['amrap']], $plan['sets'] ?? []) : [],
        'planText' => $plan !== null
            ? trim((string) ($plan['scheme_label'] ?? '')
                . ($plan['week'] !== null ? ' · semana ' . $plan['week'] . ' de 4' : '')
                . (!empty(array_filter($plan['sets'] ?? [], static fn (array $ps): bool => (bool) $ps['amrap'])) ? ' · la del «+», todas las que puedas' : '')
                . (!empty($plan['deload']) ? ' · semana suave' : ''))
            : '',
        'suggest' => $suggestion !== null && $plan === null ? ['w' => (float) $suggestion['weight_kg'], 'r' => (int) $suggestion['reps_min'], 'action' => (string) $suggestion['action']] : null,
    ];
    ?>
    <section class="<?= e($clasesBloque) ?>" id="ej-<?= e((string) $exerciseId) ?>"
             data-target-sets="<?= e((string) $targetSets) ?>"
             data-foco="<?= e((string) json_encode($focoData, JSON_UNESCAPED_UNICODE)) ?>"
             data-exercise-id="<?= e((string) $exerciseId) ?>"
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

        <div class="card__header exercise-block__head">
            <h2 class="card__title">
                <span class="exercise-block__check" aria-hidden="true"><?= icon('check') ?></span>
                <?= e($block['exercise_name']) ?>
            </h2>
            <span class="tag tag--muted"><?= e(Exercise::groupLabel($block['muscle_group'])) ?></span>
        </div>

        <?php
        // Cambiar ejercicio (WorkoutSwapService): solo en huecos de la
        // rutina y con el entreno abierto.
        $alternativas = $alternatives[$exerciseId] ?? null;
        $huecoId      = $block['routine_exercise_id'] ?? null;
        ?>
        <?php if (!empty($block['swapped_from'])) : ?>
            <div class="swap-note">
                <span><?= icon('repeat') ?> Hoy en lugar de <strong><?= e((string) $block['swapped_from']) ?></strong>. La rutina no cambia.</span>
                <?php if (!$isFinished) : ?>
                    <form method="post" action="<?= e(url('/gym/entrenos/' . $session['id'] . '/cambiar/deshacer')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="routine_exercise_id" value="<?= e((string) $huecoId) ?>">
                        <button type="submit" class="btn btn--ghost btn--sm"><?= icon('arrow-left') ?> Volver a <?= e((string) $block['swapped_from']) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Herramientas del ejercicio en una fila compacta: cambiarlo, ver
             la técnica y la nota propia. Lo que importa (anotar la serie)
             queda arriba, no debajo de tres desplegables. -->
        <div class="exercise-extras" data-exercise-note>
            <p class="exercise-note__text<?= $nota === '' ? ' is-empty' : '' ?>" data-note-text>
                <?= $nota === '' ? 'Sin nota. Apunta aquí lo que no quieras volver a recordar.' : nl2br(e($nota)) ?>
            </p>

            <div class="exercise-tools">
        <?php if (!$isFinished && $huecoId !== null && $alternativas !== null) : ?>
            <details class="tool swap-details">
                <summary class="tool__summary"><?= icon('repeat') ?> Cambiar</summary>

                <?php if ($alternativas === []) : ?>
                    <p class="card__note mt-md">No hay otros ejercicios de <?= e(mb_strtolower(Exercise::groupLabel($block['muscle_group']))) ?> en tu catálogo.</p>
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
                                    <button type="submit" name="use_more" value="1" class="btn btn--secondary btn--sm"><?= icon('repeat') ?> Cambiar</button>
                                </div>
                            </div>
                        <?php endif; ?>

                        <label class="switch mt-md">
                            <input type="checkbox" name="also_routine" value="1">
                            <span>Cambiarlo también en la rutina, para siempre</span>
                        </label>
                    </form>
                <?php endif; ?>
            </details>
        <?php endif; ?>

        <?php
        // Vídeo de la técnica, plegado para no ocupar sitio mientras entrenas.
        $videoUrl = Exercise::videoFor((int) $block['exercise_id']);
        if ($videoUrl !== null) :
            $exercise = ['name' => $block['exercise_name'], 'media_url' => $block['media_url'] ?? null, 'video_url' => $videoUrl];
        ?>
            <details class="tool video-details">
                <summary class="tool__summary"><?= icon('video') ?> Técnica</summary>
                <?php $videoCompact = false; require VIEWS_PATH . '/partials/exercise-video.php'; ?>
            </details>
        <?php endif; ?>

        <!-- Chuleta del ejercicio: se guarda y acompaña a todos los entrenos -->
            <?php if (!$isFinished) : ?>
                <details class="tool exercise-note__editor">
                    <summary class="tool__summary">
                        <?= icon('edit') ?> Nota
                    </summary>

                    <form method="post" action="<?= e(url('/gym/ejercicios/' . $exerciseId . '/nota')) ?>"
                          class="exercise-note__form" data-note-form>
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

                        <button type="submit" class="btn btn--secondary btn--sm">
                            <?= icon('check') ?> Guardar nota
                        </button>
                        <span class="exercise-note__saved" data-note-saved hidden>Guardada</span>
                    </form>
                </details>
            <?php endif; ?>
            </div>
        </div>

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
                        <span class="pill">
                            <?= e(format_number((float) $set['weight_kg'], 1)) ?> kg × <?= e((string) $set['reps']) ?>
                            <?php if ($set['rpe'] !== null) : ?>
                                <small>@<?= e(format_number((float) $set['rpe'], 1)) ?></small>
                            <?php endif; ?>
                        </span>
                    <?php endforeach; ?>
                </span>
            </div>

            <?php if (!$isFinished && $suggestion !== null && $plan === null) : ?>
                <!-- Progresión sugerida (regla fija, sin IA). El botón «Usar» lo añade workout.js. -->
                <div class="suggestion suggestion--<?= e($suggestion['action']) ?>" data-suggestion
                     data-weight="<?= e(number_value((float) $suggestion['weight_kg'])) ?>"
                     data-reps="<?= e((string) $suggestion['reps_min']) ?>">
                    <?= icon($suggestion['action'] === 'increase' ? 'arrow-up' : ($suggestion['action'] === 'deload' ? 'shield' : 'sparkles')) ?>
                    <span class="suggestion__text">
                        <span class="suggestion__label">Sugerencia:</span>
                        <strong><?= e(format_number((float) $suggestion['weight_kg'], 1)) ?> kg
                            × <?= e((string) $suggestion['reps_min']) ?>-<?= e((string) $suggestion['reps_max']) ?></strong>
                        · <?= e($suggestion['reason']) ?>
                    </span>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <p class="card__note">Primera vez que registras este ejercicio.</p>
        <?php endif; ?>

        <!-- =============================================================
             entrenar-mejor: plan de progresión, mini-gráfica de las
             últimas sesiones y récords por rango de repeticiones.
             ============================================================= -->
        <?php if (!$isFinished && $plan !== null) : ?>
            <div class="progression<?= $plan['deload'] ? ' progression--deload' : '' ?>" data-progression
                 data-weight="<?= e(number_value((float) $plan['weight_kg'])) ?>"
                 data-reps="<?= e((string) $plan['reps']) ?>">
                <p class="progression__head">
                    <?= icon($plan['deload'] ? 'shield' : 'target') ?>
                    <span class="progression__scheme"><?= e((string) $plan['scheme_label']) ?></span>
                    <?php if ($plan['week'] !== null) : ?>
                        <span class="tag tag--muted">semana <?= e((string) $plan['week']) ?> de 4</span>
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

        <?php if ($miniGrafica !== '' || $rangos !== []) : ?>
            <?php
            // Plegado: mientras entrenas lo que importa es la serie de hoy.
            // En el botón queda a la vista el mejor récord (el primero).
            $mejorRango = $rangos[0] ?? null;
            ?>
            <details class="tool history-details">
                <summary class="tool__summary">
                    <?= icon('trophy') ?> Récords e historial
                    <?php if ($mejorRango !== null) : ?>
                        <span class="tool__extra">· <?= e(format_number((float) $mejorRango['value'], 1)) ?> kg</span>
                    <?php endif; ?>
                </summary>
            <div class="exercise-history">
                <?php if ($miniGrafica !== '') : ?>
                    <div class="exercise-history__chart">
                        <p class="exercise-history__title">
                            <?= icon('chart') ?> Últimas <?= e((string) count($historia)) ?> sesiones
                            <small>tu mejor serie de cada día, en fuerza estimada</small>
                        </p>
                        <?= $miniGrafica ?>
                    </div>
                <?php endif; ?>

                <?php if ($rangos !== []) : ?>
                    <div class="exercise-history__records">
                        <p class="exercise-history__title"><?= icon('trophy') ?> Tus récords</p>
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

        <!-- Series de hoy -->
        <div data-sets-container>
            <?php if ($block['sets'] === []) : ?>
                <p class="empty-state empty-state--sm">Sin series todavía.</p>
            <?php else : ?>
                <table class="sets-table sets-table--check">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Peso</th>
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
                                        <span class="tag tag--muted">cal.</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(format_number((float) $set['weight_kg'], 1)) ?> kg</td>
                                <td><?= e((string) $set['reps']) ?></td>
                                <td><?= $set['rpe'] === null ? '—' : e(format_number((float) $set['rpe'], 1)) ?></td>
                                <td><?= $set['estimated_1rm'] === null ? '—' : e(format_number((float) $set['estimated_1rm'], 1)) ?></td>
                                <td class="sets-table__actions">
                                    <?php if (!$isFinished) : ?>
                                        <form method="post" action="<?= e(url('/gym/series/' . $set['id'] . '/borrar')) ?>"
                                              class="inline-form" data-delete-set>
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar serie">×</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Añadir serie -->
        <?php if (!$isFinished) : ?>
            <?php
            // Prellenamos con la última serie de hoy o, si no hay, con la de la sesión anterior.
            $reference = $block['sets'] !== [] ? end($block['sets']) : ($last['sets'][0] ?? null);
            $prefWeight = $reference === null ? '' : rtrim(rtrim(number_format((float) $reference['weight_kg'], 2, '.', ''), '0'), '.');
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
                                <?= $prefWeight !== '' ? e(format_number((float) $prefWeight, 1)) . ' kg × ' : '' ?><?= e((string) $prefReps) ?>
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endfor; ?>
            </ol>
            <form method="post" action="<?= e($sessionUrl . '/series') ?>" class="set-form" data-set-form>
                <?= csrf_field() ?>
                <input type="hidden" name="exercise_id" value="<?= e((string) $exerciseId) ?>">

                <div class="field field--weight" data-weight-field>
                    <label for="w-<?= e((string) $exerciseId) ?>">Peso (kg)</label>
                    <input type="number" id="w-<?= e((string) $exerciseId) ?>" name="weight_kg"
                           min="0" max="1000" step="0.5" inputmode="decimal"
                           value="<?= e((string) $prefWeight) ?>">
                </div>

                <div class="field field--reps" data-reps-field>
                    <label for="r-<?= e((string) $exerciseId) ?>">Reps</label>
                    <input type="number" id="r-<?= e((string) $exerciseId) ?>" name="reps"
                           min="0" max="1000" step="1" inputmode="numeric" required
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
            <button type="button" class="btn btn--secondary btn--sm add-more-set" data-add-more hidden>
                <?= icon('plus') ?> Otra serie
            </button>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<!-- Añadir otro ejercicio al entreno -->
<?php if (!$isFinished) : ?>
    <section class="card add-exercise-card">
        <h2 class="card__title">Añadir otro ejercicio</h2>
        <p class="card__note">
            Registra una primera serie y el ejercicio aparecerá arriba con su historial.
        </p>

        <div data-exercise-picker>
        <form method="post" action="<?= e($sessionUrl . '/series') ?>" class="target-form" novalidate>
            <?= csrf_field() ?>

            <div class="field field--wide">
                <label for="extra-exercise">Ejercicio</label>
                <select id="extra-exercise" name="exercise_id" required>
                    <option value="">Elige uno…</option>
                    <?php foreach ($groupedExercises as $groupKey => $groupExercises) : ?>
                        <optgroup label="<?= e(Exercise::groupLabel($groupKey)) ?>" data-group="<?= e($groupKey) ?>">
                            <?php foreach ($groupExercises as $option) : ?>
                                <option value="<?= e((string) $option['id']) ?>"><?= e($option['name']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="extra-weight">Peso (kg)</label>
                <input type="number" id="extra-weight" name="weight_kg" min="0" max="1000" step="0.5" value="0">
            </div>

            <div class="field">
                <label for="extra-reps">Reps</label>
                <input type="number" id="extra-reps" name="reps" min="0" max="1000" step="1" required value="10">
            </div>

            <div class="field field--actions">
                <button type="submit" class="btn btn--secondary">Añadir</button>
            </div>
        </form>

        <?php
        $quickId  = 'entreno';
        $returnTo = '/gym/entrenos/' . $session['id'] . '#extra-exercise';
        require VIEWS_PATH . '/partials/exercise-quick-create.php';
        ?>
        </div>
    </section>
<?php endif; ?>

<!-- Cerrar el entreno -->
<section class="card finish-card" id="terminar">
    <?php if ($isFinished) : ?>
        <h2 class="card__title">Entreno finalizado</h2>

        <?php $duration = WorkoutSession::durationMinutes($session); ?>
        <?php if ($duration !== null) : ?>
            <p class="card__note">Duración: <?= e((string) $duration) ?> minutos.</p>
        <?php endif; ?>

        <?php if (!empty($session['notes'])) : ?>
            <p><?= nl2br(e($session['notes'])) ?></p>
        <?php endif; ?>

        <div class="actions-row">
            <form method="post" action="<?= e($sessionUrl . '/reabrir') ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary">Reabrir para editar</button>
            </form>

            <a class="btn btn--ghost" href="<?= e(url('/gym/historial')) ?>">Ver historial</a>
        </div>
    <?php else : ?>
        <h2 class="card__title">Terminar</h2>

        <form method="post" action="<?= e($sessionUrl . '/finalizar') ?>">
            <?= csrf_field() ?>

            <div class="field">
                <label for="notes">Notas del entreno (opcional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="2000"
                          placeholder="Sensaciones, molestias, ajustes para la próxima…"><?= e($session['notes'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn--primary">Finalizar entreno</button>
        </form>
    <?php endif; ?>

    <?php if ($rutinaEstirar !== null) : ?>
        <!-- entrenar-mejor: estirar al terminar -->
        <p class="card__note mt-md">
            Al acabar, cinco minutos de estiramientos ayudan a que mañana no vayas a remolque.
        </p>
        <a class="btn btn--secondary"
           href="<?= e(url('/gym/movilidad/' . $rutinaEstirar['id'] . '?volver=' . rawurlencode($volverAqui))) ?>">
            <?= icon('timer') ?> Estirar
        </a>
    <?php endif; ?>

    <form method="post" action="<?= e($sessionUrl . '/borrar') ?>" class="mt-md delete-session-form"
          data-confirm="Se borrará el entreno completo con todas sus series. Esta acción no se puede deshacer. ¿Continuar?">
        <?= csrf_field() ?>
        <button type="submit" class="btn-link btn-link--danger"><?= icon('trash') ?> Borrar este entreno</button>
    </form>
</section>

<script src="<?= e(asset('js/workout.js')) ?>" defer></script>
<script src="<?= e(asset('js/entreno-foco.js')) ?>" defer></script>
<script src="<?= e(asset('js/exercises.js')) ?>" defer></script>
<script src="<?= e(asset('js/voz.js')) ?>" defer></script>
<script src="<?= e(asset('js/gestos.js')) ?>" defer></script>
<script src="<?= e(asset('js/video.js')) ?>" defer></script>

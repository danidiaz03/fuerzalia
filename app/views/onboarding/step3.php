<?php
/**
 * Bienvenida, paso 4 (de 4): tu primera rutina.
 *
 * Tres plantillas clásicas (RoutineTemplateService::TEMPLATES) con la
 * semana sugerida. Al elegir una se crea entera con sus días y
 * ejercicios; «La elegiré después» termina sin crear ninguna.
 *
 * @var int $step
 * @var array<string, array{name:string, days_label:string, summary:string, for:string,
 *      days:array<int, array{name:string, exercises:array<int, array{0:string,1:int,2:int,3:int,4:int}>}>}> $templates
 */
$step     = 4;
$stepBack = '/bienvenida/fuerza';
$stepSkip = null;

// Reparto orientativo de la semana según cuántos días tiene la rutina.
$semana   = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
$nombres  = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
$repartos = [
    2 => [0, 3], 3 => [0, 2, 4], 4 => [0, 1, 3, 4], 5 => [0, 1, 2, 3, 4], 6 => [0, 1, 2, 3, 4, 5], 7 => [0, 1, 2, 3, 4, 5, 6],
];
$primera = array_key_first($templates);
?>
<div class="ac-screen">
    <?php require VIEWS_PATH . '/partials/onboarding-steps.php'; ?>

    <div class="ac-head">
        <h1 class="ac-title">Elige tu primera rutina</h1>
        <p class="ac-sub">Cada día te diremos qué toca. Puedes cambiarla cuando quieras.</p>
    </div>

    <form method="post" action="<?= e(url('/bienvenida/rutina')) ?>" novalidate>
        <?= csrf_field() ?>

        <fieldset class="ac-choices">
            <legend class="sr-only">Tu primera rutina</legend>
            <?php foreach ($templates as $key => $template) : ?>
                <?php
                $dias    = count($template['days']);
                $activos = $repartos[$dias] ?? array_slice([0, 2, 4, 1, 3, 5, 6], 0, $dias);
                $textoDias = implode(', ', array_map(static fn (int $i): string => $nombres[$i], $activos));
                ?>
                <label class="ac-opt ac-opt--plan">
                    <input type="radio" name="template" value="<?= e($key) ?>" <?= $key === $primera ? 'checked' : '' ?>>
                    <span class="ac-opt__head">
                        <span class="ac-opt__title"><?= e($template['name']) ?></span>
                        <span class="ac-opt__check" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                        </span>
                    </span>
                    <span class="ac-opt__desc"><?= e($template['summary']) ?></span>
                    <span class="ac-opt__desc"><?= e($template['for']) ?>.</span>
                    <span class="sr-only">Por ejemplo: <?= e($textoDias) ?>.</span>
                    <span class="ac-week" aria-hidden="true">
                        <?php foreach ($semana as $i => $letra) : ?>
                            <span class="<?= in_array($i, $activos, true) ? 'is-on' : '' ?>"><?= e($letra) ?></span>
                        <?php endforeach; ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <div class="ac-dock ac-dock--two patio-dock">
            <button type="submit" class="btn btn--primary">Empezar a usar Fuerzalia</button>
            <button type="submit" class="ac-link-btn ac-dock__extra" name="template" value="" formnovalidate>La elegiré después</button>
        </div>
    </form>
</div>

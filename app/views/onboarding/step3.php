<?php
/**
 * Bienvenida, paso 3: tu primera rutina.
 *
 * Tres plantillas clásicas (RoutineTemplateService::TEMPLATES) con un
 * resumen de ejercicios por día. Al elegir una se crea entera con sus
 * días y ejercicios; "Ahora no" termina la bienvenida sin crear ninguna.
 *
 * @var int $step
 * @var array<string, array{name:string, days_label:string, summary:string, for:string,
 *      days:array<int, array{name:string, exercises:array<int, array{0:string,1:int,2:int,3:int,4:int}>}>}> $templates
 */
require VIEWS_PATH . '/partials/onboarding-steps.php';
?>
<div class="page-head">
    <div class="page-head__main">
        <h1 class="page-title">Tu primera rutina</h1>
        <p class="page-lead">Elige una plantilla para empezar hoy mismo. Podrás cambiarla entera cuando quieras.</p>
    </div>
</div>

<section class="card">
    <form method="post" action="<?= e(url('/bienvenida/rutina')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="onboard-templates">
            <?php foreach ($templates as $key => $template) : ?>
                <label class="radio-card onboard-template">
                    <input type="radio" name="template" value="<?= e($key) ?>">
                    <span>
                        <span class="onboard-template__head">
                            <strong><?= e($template['name']) ?></strong>
                            <span class="tag tag--muted"><?= e($template['days_label']) ?></span>
                        </span>
                        <span class="radio-card__meta"><?= e($template['summary']) ?></span>
                        <span class="radio-card__meta"><em><?= e($template['for']) ?></em></span>

                        <details class="onboard-template__details">
                            <summary>Ver los días</summary>
                            <ul class="list list--compact">
                                <?php foreach ($template['days'] as $day) : ?>
                                    <li class="list__item">
                                        <span><?= e($day['name']) ?></span>
                                        <span class="list__meta"><?= e(plural(count($day['exercises']), 'ejercicio', 'ejercicios')) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="onboard-actions">
            <button type="submit" class="btn btn--primary">Crear esta rutina y terminar</button>
            <button type="submit" class="btn btn--secondary" name="template" value="" formnovalidate>Ahora no</button>
        </div>
    </form>
</section>

<form method="post" action="<?= e(url('/bienvenida/saltar')) ?>" class="onboard-skip">
    <?= csrf_field() ?>
    <button type="submit" class="btn-link">Lo hago después</button>
</form>

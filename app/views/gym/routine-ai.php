<?php
/**
 * Rutina con IA (rediseño «Patio»): unas pocas preguntas con fichas y un
 * campo libre. Funciona sin JavaScript: es un POST normal que acaba en el
 * editor de la rutina recién creada.
 *
 * @var bool                    $available
 * @var string|null             $reason
 * @var array{used:int, limit:int, left:int} $quota
 * @var string                  $goal       objetivo precargado del perfil
 * @var array<string, string>   $equipment  clave => etiqueta
 * @var array<string, string>   $levels     clave => etiqueta
 * @var array<int, int>         $minutes
 */

// Se puede pedir si hay clave configurada y queda cuota.
$canAsk = $available && $quota['left'] > 0;
$off    = $canAsk ? '' : 'disabled';

// Al volver de un error se respeta lo que había marcado; la primera vez
// se marca todo el material, que es el caso más habitual (un gimnasio).
$oldEquipment  = old('equipment', null);
$checkedGroups = is_array($oldEquipment) ? array_map('strval', $oldEquipment) : array_keys($equipment);

$selectedGoal    = (string) old('goal', $goal);
$selectedLevel   = (string) old('level', 'intermediate');
$selectedDays    = (string) old('days_per_week', '3');
$selectedMinutes = (string) old('minutes', '60');

$goalLabels = NutritionCalculator::GOAL_LABELS;
$minLabel   = static fn (int $m): string => $m >= 60 && $m % 60 === 0 ? ($m === 60 ? '1 hora' : ($m / 60) . ' horas') : $m . ' min';
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym/rutinas', 'Mis rutinas') ?>
        <h1 class="page-title">Rutina con IA</h1>
    </div>
</div>

<div class="gy-page gy-narrow gy-ai">
    <p class="gy-lead">Ya sabe tu objetivo y tu nivel. Cuéntale lo demás y te monta una rutina con sus días, series y descansos.</p>

    <?php if (!$available) : ?>
        <div class="alert alert--warning">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span><?= e((string) $reason) ?> <a href="<?= e(url('/perfil')) ?>#ia">Ir al perfil</a></span>
        </div>
    <?php elseif ($quota['left'] <= 0) : ?>
        <div class="alert alert--warning">
            <span class="alert__icon" aria-hidden="true"><?= icon('clock') ?></span>
            <span>Has hecho todas las rutinas de hoy (<?= e((string) $quota['limit']) ?>). Vuelve mañana.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/gym/rutinas/ia')) ?>" class="gy-ai__form" novalidate>
        <?= csrf_field() ?>

        <fieldset class="gy-pick">
            <legend>¿Cuántos días puedes entrenar?</legend>
            <?php for ($d = 2; $d <= 6; $d++) : ?>
                <label>
                    <input type="radio" name="days_per_week" value="<?= e((string) $d) ?>" <?= $selectedDays === (string) $d ? 'checked' : '' ?> <?= $off ?>>
                    <span><?= e((string) $d) ?></span>
                </label>
            <?php endfor; ?>
            <?php if (has_error('days_per_week')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('days_per_week')) ?></p><?php endif; ?>
        </fieldset>

        <fieldset class="gy-pick">
            <legend>¿Cuánto tiempo cada día?</legend>
            <?php foreach ($minutes as $value) : ?>
                <label>
                    <input type="radio" name="minutes" value="<?= e((string) $value) ?>" <?= $selectedMinutes === (string) $value ? 'checked' : '' ?> <?= $off ?>>
                    <span><?= e($minLabel((int) $value)) ?></span>
                </label>
            <?php endforeach; ?>
            <p class="field__hint">Con el calentamiento incluido.</p>
            <?php if (has_error('minutes')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('minutes')) ?></p><?php endif; ?>
        </fieldset>

        <fieldset class="gy-pick">
            <legend>¿Qué material tienes?</legend>
            <?php foreach ($equipment as $key => $label) : ?>
                <label>
                    <input type="checkbox" name="equipment[]" value="<?= e($key) ?>" <?= in_array($key, $checkedGroups, true) ? 'checked' : '' ?> <?= $off ?>>
                    <span><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
            <p class="field__hint">Quita lo que no tengas. Si no marcas nada, se da por hecho que tienes de todo.</p>
        </fieldset>

        <fieldset class="gy-pick">
            <legend>Tu objetivo</legend>
            <?php foreach (UserProfile::GOALS as $value) : ?>
                <label>
                    <input type="radio" name="goal" value="<?= e($value) ?>" <?= $selectedGoal === $value ? 'checked' : '' ?> <?= $off ?>>
                    <span><?= e($goalLabels[$value] ?? $value) ?></span>
                </label>
            <?php endforeach; ?>
            <?php if (has_error('goal')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('goal')) ?></p><?php endif; ?>
        </fieldset>

        <fieldset class="gy-pick">
            <legend>Tu nivel</legend>
            <?php foreach ($levels as $key => $label) : ?>
                <label>
                    <input type="radio" name="level" value="<?= e($key) ?>" <?= $selectedLevel === $key ? 'checked' : '' ?> <?= $off ?>>
                    <span><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
            <?php if (has_error('level')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('level')) ?></p><?php endif; ?>
        </fieldset>

        <div class="field">
            <label for="notes">¿Algo más? (opcional)</label>
            <textarea id="notes" name="notes" rows="3" maxlength="500"
                      placeholder="Me molesta un poco el hombro derecho. Quiero más glúteo."
                      class="<?= has_error('notes') ? 'has-error' : '' ?>" <?= $off ?>><?= e((string) old('notes')) ?></textarea>
            <?php if (has_error('notes')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('notes')) ?></p><?php endif; ?>
        </div>

        <div class="gy-cta">
            <button type="submit" class="btn btn--primary btn--block" <?= $off ?>><?= icon('chat') ?> Crear mi rutina</button>
            <p class="gy-note">
                Tarda unos segundos. Podrás revisarla y cambiarla antes de usarla.
                Te quedan <?= e((string) $quota['left']) ?> de <?= e((string) $quota['limit']) ?> hoy.
            </p>
        </div>
    </form>

    <details class="gy-more">
        <summary class="btn btn--secondary"><?= icon('info') ?> Antes de seguirla <?= icon('chevron-down', 'gy-more__chev') ?></summary>
        <div class="gy-card">
            <p class="gy-body">
                <strong>No es un entrenador personal.</strong> La propone un modelo de lenguaje que no ha visto cómo te mueves:
                empieza con cargas cómodas y revisa la técnica antes de subir peso. Si tienes una lesión, dolor o alguna
                patología, consúltalo antes con un fisioterapeuta o un médico.
            </p>
            <p class="gy-note">Usa tu perfil (edad, peso, objetivo) y tu catálogo de ejercicios. Si un ejercicio no existe, se crea como tuyo. Series, repeticiones y descansos se acotan antes de guardarse.</p>
        </div>
    </details>
</div>

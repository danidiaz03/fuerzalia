<?php
/**
 * Formulario para generar una rutina con la IA.
 *
 * Funciona sin JavaScript: es un POST normal que acaba redirigiendo al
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
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/rutinas', 'Mis rutinas') ?>
        <h1 class="page-title">Generar una rutina con IA</h1>
        <p class="page-lead">
            Dile con qué cuentas y qué buscas, y te monta una rutina completa con sus días,
            ejercicios, series y descansos. Se guarda como una rutina tuya más: puedes editarla entera.
        </p>
    </div>
</div>

<div class="disclaimer" role="note">
    <strong>Esto no es un entrenador personal.</strong>
    La rutina la propone un modelo de lenguaje y no ha visto cómo te mueves. Empieza
    conservador, con cargas cómodas las primeras semanas, y revisa la técnica antes de
    subir peso. Si tienes una lesión, dolor o alguna patología, consúltalo con un
    fisioterapeuta o un médico antes de seguirla.
</div>

<?php if (!$available) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span><?= e((string) $reason) ?> <a href="<?= e(url('/perfil')) ?>#ia">Ir al perfil</a></span>
    </div>
<?php endif; ?>

<section class="card">
    <div class="card__header">
        <h2 class="card__title">Cómo la quieres</h2>
        <span class="quota"><?= e((string) $quota['left']) ?> de <?= e((string) $quota['limit']) ?> rutinas hoy</span>
    </div>

    <form method="post" action="<?= e(url('/gym/rutinas/ia')) ?>" novalidate>
        <?= csrf_field() ?>

        <fieldset class="field">
            <legend>Objetivo</legend>
            <div class="radio-group">
                <?php foreach (UserProfile::GOALS as $value) : ?>
                    <label class="radio-card">
                        <input type="radio" name="goal" value="<?= e($value) ?>"
                               <?= $selectedGoal === $value ? 'checked' : '' ?> <?= $off ?>>
                        <span><?= e($goalLabels[$value] ?? $value) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="field__hint">Viene precargado con el objetivo de tu perfil.</p>
            <?php if (has_error('goal')) : ?><p class="field__error"><?= e(error_for('goal')) ?></p><?php endif; ?>
        </fieldset>

        <div class="field-row">
            <div class="field">
                <label for="days_per_week">Días por semana</label>
                <select id="days_per_week" name="days_per_week" <?= $off ?>>
                    <?php for ($d = 2; $d <= 6; $d++) : ?>
                        <option value="<?= e((string) $d) ?>" <?= $selectedDays === (string) $d ? 'selected' : '' ?>>
                            <?= e((string) $d) ?> días
                        </option>
                    <?php endfor; ?>
                </select>
                <?php if (has_error('days_per_week')) : ?>
                    <p class="field__error"><?= e(error_for('days_per_week')) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="minutes">Minutos por sesión</label>
                <select id="minutes" name="minutes" <?= $off ?>>
                    <?php foreach ($minutes as $value) : ?>
                        <option value="<?= e((string) $value) ?>" <?= $selectedMinutes === (string) $value ? 'selected' : '' ?>>
                            <?= e((string) $value) ?> minutos
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="field__hint">Calentamiento incluido.</p>
                <?php if (has_error('minutes')) : ?>
                    <p class="field__error"><?= e(error_for('minutes')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="level">Nivel</label>
            <select id="level" name="level" <?= $off ?>>
                <?php foreach ($levels as $key => $label) : ?>
                    <option value="<?= e($key) ?>" <?= $selectedLevel === $key ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (has_error('level')) : ?><p class="field__error"><?= e(error_for('level')) ?></p><?php endif; ?>
        </div>

        <fieldset class="field">
            <legend>Material disponible</legend>
            <div class="checkbox-grid">
                <?php foreach ($equipment as $key => $label) : ?>
                    <label class="switch">
                        <input type="checkbox" name="equipment[]" value="<?= e($key) ?>"
                               <?= in_array($key, $checkedGroups, true) ? 'checked' : '' ?> <?= $off ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="field__hint">
                Desmarca lo que no tengas. Si no marcas nada se asume que dispones de todo.
            </p>
        </fieldset>

        <div class="field">
            <label for="notes">Lesiones, preferencias y otras notas <span class="field__optional">(opcional)</span></label>
            <textarea id="notes" name="notes" rows="3" maxlength="500"
                      placeholder="Hombro derecho delicado, nada por encima de la cabeza. Me gustan las dominadas y odio el burpee."
                      class="<?= has_error('notes') ? 'has-error' : '' ?>" <?= $off ?>><?= e((string) old('notes')) ?></textarea>
            <p class="field__hint">Máximo 500 caracteres.</p>
            <?php if (has_error('notes')) : ?><p class="field__error"><?= e(error_for('notes')) ?></p><?php endif; ?>
        </div>

        <div class="form-footer">
            <p class="card__note">
                Tarda unos segundos. La rutina se crea activa y se abre en el editor para que la revises.
            </p>
            <button type="submit" class="btn btn--primary" <?= $off ?>>
                <?= icon('target') ?> Generar rutina
            </button>
        </div>

        <?php if ($available && $quota['left'] <= 0) : ?>
            <p class="field__hint">Has agotado las rutinas de hoy. Vuelve mañana.</p>
        <?php endif; ?>
    </form>
</section>

<section class="card card--compact">
    <h2 class="card__title">Qué hace exactamente</h2>
    <ul class="list list--compact">
        <li class="list__item">Le pasa tu perfil (sexo, edad, peso, objetivo y nivel de actividad) y el catálogo de ejercicios que tienes disponible.</li>
        <li class="list__item">Cuando el ejercicio existe en tu catálogo se reutiliza, así se enlaza con tu historial y tus récords.</li>
        <li class="list__item">Lo que no existe se crea como ejercicio propio tuyo, con su grupo muscular y su material.</li>
        <li class="list__item">Series, repeticiones y descansos se acotan antes de guardarse: nada de 40 series ni descansos de una hora.</li>
    </ul>
</section>

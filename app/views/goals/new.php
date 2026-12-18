<?php
/**
 * /metas/nueva - Crear una meta: tipo, número y fecha. Lo que no toca
 * al tipo elegido se esconde con CSS (:has), sin JavaScript.
 *
 * @var array<string, array{label:string, unit:string, icon:string}> $kinds
 * @var array<string, array<int, array<string, mixed>>> $exerciseGroups
 * @var array<string, float|null> $current  dónde estás ahora (peso, entrenos/semana, racha, cintura)
 */

['num' => $num] = require VIEWS_PATH . '/goals/_helpers.php';

// Nombres cortos para las baldosas; el valor que se envía es el de siempre.
$names = [
    'weight'            => 'Peso corporal',
    'e1rm'              => 'Un récord',
    'exercise_weight'   => 'Peso en un ejercicio',
    'workouts_per_week' => 'Entrenos por semana',
    'streak'            => 'Una racha',
    'waist_cm'          => 'Cintura',
    'custom_number'     => 'Otro número',
];
$order = array_values(array_filter(array_keys($names), static fn (string $k): bool => isset($kinds[$k])));
foreach (array_keys($kinds) as $k) {
    if (!in_array($k, $order, true)) {
        $order[] = $k;
    }
}

$targetLabels = [
    'weight'            => 'Quiero pesar',
    'exercise_weight'   => 'Quiero mover',
    'e1rm'              => 'Quiero levantar',
    'workouts_per_week' => 'Entrenos cada semana',
    'streak'            => 'Días seguidos',
    'waist_cm'          => 'Quiero medir',
    'custom_number'     => 'Quiero llegar a',
];

$hints = [
    'weight'            => $current['weight'] ?? null,
    'workouts_per_week' => $current['workouts_per_week'] ?? null,
    'streak'            => $current['streak'] ?? null,
    'waist_cm'          => $current['waist_cm'] ?? null,
];
$hintText = [
    'weight'            => static fn (float $v): string => 'Ahora pesas ' . $num($v) . ' kg. Para bajar grasa sin perder músculo, medio kilo por semana es un buen ritmo.',
    'workouts_per_week' => static fn (float $v): string => 'Esta semana llevas ' . $num($v) . '. Pon también cuántas semanas quieres mantenerlo.',
    'streak'            => static fn (float $v): string => 'Ahora llevas ' . plural((int) $v, 'día seguido', 'días seguidos') . ' apuntando algo.',
    'waist_cm'          => static fn (float $v): string => 'Tu última cintura: ' . $num($v) . ' cm. Bajar 1 cm al mes ya es un buen avance.',
];

$kind = (string) old('kind', 'e1rm');
if (!isset($kinds[$kind])) {
    $kind = (string) array_key_first($kinds);
}
?>
<div class="page-head">
    <div class="page-head__main">
        <a class="back-link cu-cancel" href="<?= e(url('/metas')) ?>" aria-label="Cancelar y volver a Metas"><?= icon('x') ?><span class="back-link__label">Cancelar</span></a>
        <h1 class="page-title">Nueva meta</h1>
    </div>
</div>

<form method="post" action="<?= e(url('/metas')) ?>" novalidate class="cu-narrow cu-newgoal">
    <?= csrf_field() ?>

    <?php if (has_error('goal')) : ?>
        <div class="alert alert--error" role="alert">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span><?= e(error_for('goal')) ?></span>
        </div>
    <?php endif; ?>

    <fieldset class="cu-fieldset">
        <legend class="cu-legend-title">¿Qué quieres conseguir?</legend>
        <div class="cu-kinds">
            <?php foreach ($order as $key) : ?>
                <label class="cu-kind">
                    <input type="radio" name="kind" value="<?= e($key) ?>" <?= $kind === $key ? 'checked' : '' ?>>
                    <span class="cu-kind__box">
                        <?= icon($kinds[$key]['icon']) ?>
                        <span><?= e($names[$key] ?? $kinds[$key]['label']) ?></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if (has_error('kind')) : ?><p class="field__error"><?= e(error_for('kind')) ?></p><?php endif; ?>
    </fieldset>

    <section class="card cu-newgoal__card">
        <div class="field cu-only cu-only--exercise">
            <label for="exercise_id">Ejercicio</label>
            <select id="exercise_id" name="exercise_id">
                <option value="">Elige un ejercicio</option>
                <?php foreach ($exerciseGroups as $group => $exercises) : ?>
                    <optgroup label="<?= e(Exercise::groupLabel($group)) ?>">
                        <?php foreach ($exercises as $exercise) : ?>
                            <option value="<?= e((string) $exercise['id']) ?>" <?= (string) old('exercise_id') === (string) $exercise['id'] ? 'selected' : '' ?>>
                                <?= e($exercise['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="cu-only cu-only--custom cu-two">
            <div class="field">
                <label for="label">Nombre de tu meta</label>
                <input type="text" id="label" name="label" maxlength="150" placeholder="Vueltas al parque" enterkeyhint="next"
                       value="<?= e(old('label')) ?>">
            </div>
            <div class="field">
                <label for="unit">Unidad</label>
                <input type="text" id="unit" name="unit" maxlength="20" placeholder="vueltas, km…" enterkeyhint="next"
                       value="<?= e(old('unit')) ?>">
            </div>
        </div>

        <div class="cu-two">
            <div class="field">
                <label for="target_value">
                    <?php foreach ($targetLabels as $key => $text) : ?>
                        <span class="cu-for" data-for="<?= e($key) ?>"><?= e($text) ?></span>
                    <?php endforeach; ?>
                </label>
                <span class="cu-input-unit">
                    <input type="text" id="target_value" name="target_value" inputmode="decimal" enterkeyhint="next"
                           autocomplete="off" maxlength="10" required value="<?= e(old('target_value')) ?>"
                           class="<?= has_error('target_value') ? 'has-error' : '' ?>">
                    <?php foreach ($kinds as $key => $meta) : ?>
                        <?php if ($meta['unit'] !== '') : ?>
                            <span class="cu-for cu-input-unit__unit" data-for="<?= e($key) ?>" aria-hidden="true"><?= e($meta['unit'] === 'entrenos/semana' ? 'por semana' : $meta['unit']) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </span>
                <?php if (has_error('target_value')) : ?><p class="field__error"><?= e(error_for('target_value')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="target_date">Antes del</label>
                <input type="date" id="target_date" name="target_date" min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>"
                       value="<?= e(old('target_date')) ?>">
            </div>
        </div>

        <div class="cu-two">
            <div class="field">
                <label for="weeks">O durante (semanas)</label>
                <input type="text" id="weeks" name="weeks" inputmode="numeric" pattern="[0-9]*" maxlength="3" enterkeyhint="next"
                       placeholder="8" value="<?= e(old('weeks')) ?>">
            </div>
            <div class="field cu-only cu-only--custom">
                <label for="start_value">Dónde estás ahora</label>
                <input type="text" id="start_value" name="start_value" inputmode="decimal" maxlength="10" enterkeyhint="done"
                       value="<?= e(old('start_value')) ?>">
            </div>
        </div>

        <?php foreach ($hints as $key => $value) : ?>
            <?php if ($value !== null) : ?>
                <p class="cu-tip cu-for" data-for="<?= e($key) ?>"><?= e($hintText[$key]((float) $value)) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
        <p class="cu-tip cu-for" data-for="e1rm">El 1RM es lo que podrías levantar una sola vez; lo calculamos con tus series, sin que tengas que probarlo.</p>
        <p class="cu-tip cu-for" data-for="exercise_weight">Cuenta el peso más alto que muevas en una serie de ese ejercicio.</p>
    </section>

    <div class="cu-newgoal__foot">
        <button type="submit" class="btn btn--primary btn--block"><?= icon('target') ?> Crear la meta</button>
    </div>
</form>

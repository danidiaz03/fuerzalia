<?php
/**
 * Bienvenida, paso 1: tus datos.
 *
 * Los mismos campos y reglas que /perfil (UserProfile::validateBody):
 * sexo, fecha de nacimiento, altura, peso actual y nivel de actividad.
 *
 * @var int                     $step
 * @var array<string, mixed>    $profile
 */
$stepBack = '/bienvenida/uso';
$stepSkip = null;

// Sin fecha de nacimiento es que aún no ha rellenado sus datos: el sexo
// no se da por supuesto (la columna trae 'm' por defecto), se elige.
$sexoElegido = old('sex', empty($profile['birth_date']) ? '' : (string) ($profile['sex'] ?? ''));

// Los niveles de actividad en palabras de calle (mismo orden y claves
// que NutritionCalculator::ACTIVITY_LABELS).
$actividad = [
    'sedentary'   => ['Poco', 'Paso casi todo el día sin moverme'],
    'light'       => ['Algo', 'Ando a diario o entreno 1 a 3 días'],
    'moderate'    => ['Bastante', 'Entreno 3 a 5 días por semana'],
    'active'      => ['Mucho', 'Entreno 6 o 7 días por semana'],
    'very_active' => ['Muchísimo', 'Trabajo físico o entreno fuerte a diario'],
];
$actividadElegida = old('activity_level', $profile['activity_level'] ?? 'moderate');
?>
<div class="ac-screen">
    <?php require VIEWS_PATH . '/partials/onboarding-steps.php'; ?>

    <div class="ac-head">
        <h1 class="ac-title">Cuéntanos de ti</h1>
        <p class="ac-sub">Con esto calculamos cuánto deberías comer. Nadie más lo ve.</p>
    </div>

    <form method="post" action="<?= e(url('/bienvenida/datos')) ?>" novalidate>
        <?= csrf_field() ?>

        <fieldset class="ac-seg">
            <legend>Sexo <span class="sr-only">(solo cambia el cálculo de calorías)</span></legend>
            <div class="ac-seg__track">
                <label class="ac-seg__item">
                    <input type="radio" name="sex" value="f" required <?= $sexoElegido === 'f' ? 'checked' : '' ?>>
                    <span>Mujer</span>
                </label>
                <label class="ac-seg__item">
                    <input type="radio" name="sex" value="m" <?= $sexoElegido === 'm' ? 'checked' : '' ?>>
                    <span>Hombre</span>
                </label>
            </div>
            <?php if (has_error('sex')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('sex')) ?></p><?php endif; ?>
        </fieldset>

        <div class="ac-grid">
            <div class="field field--full">
                <label for="birth_date">Nacimiento</label>
                <input type="date" id="birth_date" name="birth_date" required
                       max="<?= e(date('Y-m-d', strtotime('-14 years'))) ?>"
                       value="<?= e(old('birth_date', $profile['birth_date'] ?? '')) ?>"
                       class="<?= has_error('birth_date') ? 'has-error' : '' ?>">
                <?php if (has_error('birth_date')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('birth_date')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="height_cm">Altura</label>
                <span class="ac-unit">
                    <input type="number" id="height_cm" name="height_cm" min="100" max="250" step="1" required
                           inputmode="numeric" enterkeyhint="next"
                           value="<?= e(old('height_cm', $profile['height_cm'] ?? '')) ?>"
                           class="<?= has_error('height_cm') ? 'has-error' : '' ?>">
                    <span class="ac-unit__suffix" aria-hidden="true">cm</span>
                </span>
                <?php if (has_error('height_cm')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('height_cm')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="weight_kg">Peso</label>
                <span class="ac-unit">
                    <input type="number" id="weight_kg" name="weight_kg" min="25" max="400" step="0.1" required
                           inputmode="decimal" enterkeyhint="done"
                           value="<?= e(old('weight_kg')) ?>"
                           class="<?= has_error('weight_kg') ? 'has-error' : '' ?>">
                    <span class="ac-unit__suffix" aria-hidden="true">kg</span>
                </span>
                <?php if (has_error('weight_kg')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('weight_kg')) ?></p><?php endif; ?>
            </div>
        </div>

        <fieldset class="ac-choices">
            <legend>¿Cuánto te mueves en un día normal?</legend>
            <?php foreach (NutritionCalculator::ACTIVITY_LABELS as $value => $label) : ?>
                <?php [$actTitle, $actMeta] = $actividad[$value] ?? [$label, '']; ?>
                <label class="ac-opt">
                    <input type="radio" name="activity_level" value="<?= e($value) ?>" <?= $actividadElegida === $value ? 'checked' : '' ?>>
                    <span class="ac-opt__dot" aria-hidden="true"></span>
                    <span class="ac-opt__text">
                        <span class="ac-opt__title"><?= e($actTitle) ?></span>
                        <?php if ($actMeta !== '') : ?><span class="ac-opt__desc"><?= e($actMeta) ?></span><?php endif; ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <div class="ac-dock patio-dock">
            <button type="submit" class="btn btn--primary">Siguiente</button>
        </div>
    </form>

    <?php /* experiencia: probar la app llena antes de registrar nada. */ ?>
    <?php if (!DemoDataService::hasDemoData((int) $user['id'])) : ?>
        <form method="post" action="<?= e(url('/demo/cargar')) ?>" class="ac-demo">
            <?= csrf_field() ?>
            <p class="ac-note">¿Prefieres verlo antes con datos? Cargamos una semana de ejemplo y la borras cuando quieras.</p>
            <button type="submit" class="btn btn--secondary"><?= icon('sparkles') ?> Cargar una semana de ejemplo</button>
        </form>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/bienvenida/saltar')) ?>" class="ac-skip-all">
        <?= csrf_field() ?>
        <button type="submit" class="ac-link-btn">Lo hago después</button>
    </form>
</div>

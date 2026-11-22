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
require VIEWS_PATH . '/partials/onboarding-steps.php';

// Saludo neutro y con su nombre de pila.
$nombrePila = preg_split('/\s+/u', trim((string) ($user['name'] ?? '')))[0] ?? '';

// Sin fecha de nacimiento es que aún no ha rellenado sus datos: el sexo
// no se da por supuesto (la columna trae 'm' por defecto), se elige.
$sexoElegido = old('sex', empty($profile['birth_date']) ? '' : (string) ($profile['sex'] ?? ''));
?>
<div class="page-head">
    <div class="page-head__main">
        <h1 class="page-title">¡Hola<?= $nombrePila !== '' ? ', ' . e($nombrePila) : '' ?>!</h1>
        <p class="page-lead">Tres pasos rápidos y tendrás tus calorías, tus macros y una rutina listas para empezar.</p>
    </div>
</div>

<section class="card">
    <h2 class="card__title">Tus datos</h2>
    <p class="card__note mb-md">Con esto calculamos tu metabolismo basal y tu gasto calórico diario.</p>

    <form method="post" action="<?= e(url('/bienvenida/datos')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field-row">
            <div class="field">
                <label for="sex">Sexo</label>
                <select id="sex" name="sex" required class="<?= has_error('sex') ? 'has-error' : '' ?>">
                    <?php if ($sexoElegido === '') : ?>
                        <option value="" selected disabled>Elige una opción</option>
                    <?php endif; ?>
                    <option value="f" <?= $sexoElegido === 'f' ? 'selected' : '' ?>>Mujer</option>
                    <option value="m" <?= $sexoElegido === 'm' ? 'selected' : '' ?>>Hombre</option>
                </select>
                <?php if (has_error('sex')) : ?><p class="field__error"><?= e(error_for('sex')) ?></p><?php endif; ?>
                <p class="field__hint">Se usa solo en la fórmula del metabolismo basal.</p>
            </div>

            <div class="field">
                <label for="birth_date">Fecha de nacimiento</label>
                <input type="date" id="birth_date" name="birth_date" required
                       max="<?= e(date('Y-m-d', strtotime('-14 years'))) ?>"
                       value="<?= e(old('birth_date', $profile['birth_date'] ?? '')) ?>"
                       class="<?= has_error('birth_date') ? 'has-error' : '' ?>">
                <?php if (has_error('birth_date')) : ?><p class="field__error"><?= e(error_for('birth_date')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="height_cm">Altura (cm)</label>
                <input type="number" id="height_cm" name="height_cm" min="100" max="250" step="1" required
                       value="<?= e(old('height_cm', $profile['height_cm'] ?? '')) ?>"
                       class="<?= has_error('height_cm') ? 'has-error' : '' ?>">
                <?php if (has_error('height_cm')) : ?><p class="field__error"><?= e(error_for('height_cm')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="weight_kg">Peso actual (kg)</label>
                <input type="number" id="weight_kg" name="weight_kg" min="25" max="400" step="0.1" required
                       value="<?= e(old('weight_kg')) ?>"
                       class="<?= has_error('weight_kg') ? 'has-error' : '' ?>">
                <p class="field__hint">Empieza tu histórico de peso.</p>
                <?php if (has_error('weight_kg')) : ?><p class="field__error"><?= e(error_for('weight_kg')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="activity_level">Nivel de actividad</label>
            <select id="activity_level" name="activity_level">
                <?php foreach (NutritionCalculator::ACTIVITY_LABELS as $value => $label) : ?>
                    <option value="<?= e($value) ?>" <?= old('activity_level', $profile['activity_level'] ?? 'moderate') === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="onboard-actions">
            <button type="submit" class="btn btn--primary">Continuar <?= icon('arrow-right') ?></button>
        </div>
    </form>
</section>

<?php /* experiencia: probar la app llena antes de registrar nada. */ ?>
<?php if (!DemoDataService::hasDemoData((int) $user['id'])) : ?>
    <section class="card card--muted">
        <h2 class="card__title"><?= icon('sparkles') ?> ¿Prefieres verlo con datos?</h2>
        <p class="card__note mb-md">
            Te cargamos una semana de ejemplo (una rutina, cinco entrenos, siete días de
            comidas, pesos, agua y un ayuno) para que veas cómo queda todo funcionando.
            Sale un aviso arriba mientras la tengas puesta y la borras con un botón cuando
            quieras. No cuenta para tus logros ni para tus retos.
        </p>
        <form method="post" action="<?= e(url('/demo/cargar')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--secondary">
                <?= icon('sparkles') ?> Cargar una semana de ejemplo
            </button>
        </form>
    </section>
<?php endif; ?>

<form method="post" action="<?= e(url('/bienvenida/saltar')) ?>" class="onboard-skip">
    <?= csrf_field() ?>
    <button type="submit" class="btn-link">Lo hago después</button>
</form>

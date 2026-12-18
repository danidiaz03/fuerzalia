<?php
/**
 * Bienvenida, paso 2: tu objetivo.
 *
 * Tres opciones y, debajo, «Tus números»: las kcal y macros que salen con
 * el objetivo elegido (se cambia solo con CSS, :has(), sin JavaScript).
 *
 * @var int                                    $step
 * @var array<string, mixed>                   $profile
 * @var array<string, array<string, int>>      $previews vacío si aún falta peso, altura o edad
 */
$stepBack = '/bienvenida/datos';
$stepSkip = null;

$objetivos = [
    'lose_fat'    => ['Comer algo menos de lo que gastas', 'M12 5v14M6 13l6 6 6-6',
        'Algo menos de lo que gastas y bastante proteína, para perder grasa sin perder músculo.'],
    'maintain'    => ['Comer lo que gastas y ganar fuerza', 'M5 12h14',
        'Lo que gastas, para ganar fuerza y forma sin cambiar de peso.'],
    'gain_muscle' => ['Comer un poco más y mucha proteína', 'M12 19V5M6 11l6-6 6 6',
        'Un poco más de lo que gastas y bastante proteína, para ganar músculo sin coger mucha grasa.'],
];
$objetivoElegido = old('goal', $profile['goal'] ?? 'maintain');
?>
<div class="ac-screen">
    <?php require VIEWS_PATH . '/partials/onboarding-steps.php'; ?>

    <div class="ac-head">
        <h1 class="ac-title">¿Qué quieres conseguir?</h1>
        <p class="ac-sub">Elige uno. Ajustamos tus calorías y tu proteína a ese objetivo.</p>
    </div>

    <form method="post" action="<?= e(url('/bienvenida/objetivo')) ?>" class="ac-goal-form" novalidate>
        <?= csrf_field() ?>

        <fieldset class="ac-choices">
            <legend class="sr-only">Tu objetivo</legend>
            <?php foreach (NutritionCalculator::GOAL_LABELS as $value => $label) : ?>
                <?php [$desc, $path] = $objetivos[$value] ?? [NutritionCalculator::GOAL_DESCRIPTIONS[$value] ?? '', 'M5 12h14']; ?>
                <label class="ac-opt ac-opt--goal">
                    <input type="radio" name="goal" value="<?= e($value) ?>" <?= $objetivoElegido === $value ? 'checked' : '' ?>>
                    <span class="ac-opt__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="<?= e($path) ?>"/></svg>
                    </span>
                    <span class="ac-opt__text">
                        <span class="ac-opt__title"><?= e($value === 'maintain' ? 'Mantenerme' : $label) ?></span>
                        <span class="ac-opt__desc"><?= e($desc) ?></span>
                    </span>
                    <span class="ac-opt__check" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    </span>
                </label>
            <?php endforeach; ?>
            <?php if (has_error('goal')) : ?><p class="field__error"><?= icon('alert') ?> <?= e(error_for('goal')) ?></p><?php endif; ?>
        </fieldset>

        <?php if ($previews === []) : ?>
            <div class="alert alert--info">
                <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
                <span>Nos falta algún dato del paso anterior, así que aún no podemos calcular tus números. Saldrán en cuanto lo completes.</span>
            </div>
        <?php else : ?>
            <?php foreach ($previews as $value => $preview) : ?>
                <section class="ac-numbers" data-goal="<?= e($value) ?>" aria-live="polite">
                    <h2 class="ac-numbers__label">Tus números</h2>
                    <p class="ac-numbers__kcal">
                        <strong><?= e(format_number((float) $preview['target_kcal'], 0)) ?></strong>
                        <span>kcal al día</span>
                    </p>
                    <p class="ac-numbers__macros">
                        Proteína <?= e((string) $preview['target_protein_g']) ?> g ·
                        hidratos <?= e((string) $preview['target_carbs_g']) ?> g ·
                        grasa <?= e((string) $preview['target_fat_g']) ?> g
                    </p>
                    <p class="ac-numbers__why"><?= e($objetivos[$value][2] ?? '') ?> Lo puedes cambiar cuando quieras.</p>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="ac-dock patio-dock">
            <button type="submit" class="btn btn--primary">Siguiente</button>
        </div>
    </form>

    <form method="post" action="<?= e(url('/bienvenida/saltar')) ?>" class="ac-skip-all">
        <?= csrf_field() ?>
        <button type="submit" class="ac-link-btn">Lo hago después</button>
    </form>
</div>

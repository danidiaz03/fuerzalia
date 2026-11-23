<?php
/**
 * Bienvenida, paso 2: tu objetivo.
 *
 * Las tres tarjetas de siempre, con una vista previa de las kcal y macros
 * que saldrían con cada una si se elige ahora mismo.
 *
 * @var int                                    $step
 * @var array<string, mixed>                   $profile
 * @var array<string, array<string, int>>      $previews vacío si aún falta peso, altura o edad
 */
require VIEWS_PATH . '/partials/onboarding-steps.php';
?>
<div class="page-head">
    <div class="page-head__main">
        <h1 class="page-title">¿Qué quieres conseguir?</h1>
        <p class="page-lead">Con esto ajustamos lo que te toca comer cada día. Lo puedes cambiar cuando quieras.</p>
    </div>
</div>

<section class="card">
    <?php if ($previews === []) : ?>
        <div class="alert alert--info">
            <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
            <span>Nos falta algún dato del paso anterior, así que aquí no podemos calcular una vista previa. Se calculará en cuanto lo completes.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/bienvenida/objetivo')) ?>" novalidate>
        <?= csrf_field() ?>

        <fieldset class="field">
            <legend class="sr-only">Tu objetivo</legend>
            <div class="radio-group onboard-goals">
                <?php foreach (NutritionCalculator::GOAL_LABELS as $value => $label) : ?>
                    <label class="radio-card">
                        <input type="radio" name="goal" value="<?= e($value) ?>"
                            <?= old('goal', $profile['goal'] ?? 'maintain') === $value ? 'checked' : '' ?>>
                        <span>
                            <?= e($label) ?>
                            <span class="radio-card__meta"><?= e(NutritionCalculator::GOAL_DESCRIPTIONS[$value] ?? '') ?></span>

                            <?php if (isset($previews[$value])) : ?>
                                <span class="onboard-goal-preview">
                                    <strong><?= e(format_number((float) $previews[$value]['target_kcal'], 0)) ?> kcal al día</strong>
                                    <span class="onboard-goal-preview__macros">
                                        Proteína <?= e((string) $previews[$value]['target_protein_g']) ?> g ·
                                        hidratos <?= e((string) $previews[$value]['target_carbs_g']) ?> g ·
                                        grasa <?= e((string) $previews[$value]['target_fat_g']) ?> g
                                    </span>
                                </span>
                            <?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (has_error('goal')) : ?><p class="field__error"><?= e(error_for('goal')) ?></p><?php endif; ?>
        </fieldset>

        <div class="onboard-actions">
            <button type="submit" class="btn btn--primary">Continuar <?= icon('arrow-right') ?></button>
        </div>
    </form>
</section>

<form method="post" action="<?= e(url('/bienvenida/saltar')) ?>" class="onboard-skip">
    <?= csrf_field() ?>
    <button type="submit" class="btn-link">Lo hago después</button>
</form>

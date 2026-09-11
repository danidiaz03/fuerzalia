<?php
/**
 * Tarjeta «Tu gasto real».
 *
 * La comparten el inicio y el perfil, así que no da nada por sentado:
 * lee $energy (lo que devuelve EnergyBalanceService::estimate) y $profile
 * si existen, y si no hay nada que enseñar no pinta nada.
 *
 * @var array<string, mixed>|null $energy
 * @var array<string, mixed>|null $profile
 */

$energy  = isset($energy) && is_array($energy) ? $energy : null;
$usando  = isset($profile) && is_array($profile) && UserProfile::usesRealTdee($profile);
$compact = isset($gastoRealCompact) && $gastoRealCompact === true;

// Sin datos y sin haberlo activado nunca, la tarjeta solo estorbaría en
// el inicio; en el perfil sí se explica qué falta.
if ($energy === null || (!$energy['ok'] && $compact && !$usando)) {
    return;
}
?>
<section class="card energy-card" id="gasto-real">
    <div class="card__header">
        <h2 class="card__title"><?= icon('flame') ?> Tu gasto real</h2>
        <?php if ($energy['ok']) : ?>
            <span class="tag tag--<?= $energy['confidence'] === 'alta' ? 'success' : ($energy['confidence'] === 'media' ? 'info' : 'warning') ?>">
                <?= e($energy['confidence_label']) ?>
            </span>
        <?php endif; ?>
    </div>

    <?php if (!$energy['ok']) : ?>
        <p class="empty-state"><?= e((string) ($energy['reason'] ?? 'Todavía no hay datos suficientes.')) ?></p>
        <p class="card__note">
            Apunta las comidas y pésate unas cuantas veces durante un mes y podré decirte cuánto gastas de verdad.
        </p>
    <?php else : ?>
        <p class="big-number">
            <?= e(format_number((float) $energy['real_tdee'], 0)) ?><span class="big-number__unit">kcal al día</span>
        </p>

        <div class="stats">
            <div class="stat">
                <span class="stat__label">Comes de media</span>
                <span class="stat__value"><?= e(format_number((float) $energy['avg_kcal'], 0)) ?></span>
                <span class="stat__unit">kcal</span>
            </div>
            <div class="stat">
                <span class="stat__label">Peso en <?= e((string) $energy['span_days']) ?> días</span>
                <span class="stat__value <?= $energy['weight_change'] < 0 ? 'trend--down' : ($energy['weight_change'] > 0 ? 'trend--up' : '') ?>">
                    <?= $energy['weight_change'] > 0 ? '+' : '' ?><?= e(format_number((float) $energy['weight_change'], 2)) ?>
                </span>
                <span class="stat__unit">kg</span>
            </div>
            <?php if ((int) $energy['theoretical_tdee'] > 0) : ?>
                <div class="stat">
                    <span class="stat__label">La fórmula decía</span>
                    <span class="stat__value"><?= e(format_number((float) $energy['theoretical_tdee'], 0)) ?></span>
                    <span class="stat__unit">
                        kcal
                        <?php if ($energy['difference'] !== 0) : ?>
                            (<?= $energy['difference'] > 0 ? '+' : '' ?><?= e(format_number((float) $energy['difference'], 0)) ?>)
                        <?php endif; ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <p class="card__note"><?= e(EnergyBalanceService::WHY_TEXT) ?></p>
        <p class="card__note">
            <?= e(EnergyBalanceService::confidenceHint(
                (string) $energy['confidence'],
                (int) $energy['meal_days'],
                (int) $energy['span_days']
            )) ?>
        </p>

        <?php if ($usando) : ?>
            <div class="alert alert--success">
                <span class="alert__icon" aria-hidden="true"><?= icon('check-circle') ?></span>
                <span>
                    Tus objetivos ya se calculan con tu gasto real.
                    Tu objetivo de hoy son <?= e(format_number((float) $energy['current_target'], 0)) ?> kcal.
                </span>
            </div>

            <form method="post" action="<?= e(url('/perfil/gasto-real/quitar')) ?>" class="inline-form"
                  data-confirm="¿Volver a la cifra teórica de la fórmula?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--sm">
                    <?= icon('repeat') ?> Volver a la cifra teórica
                </button>
            </form>
        <?php else : ?>
            <?php if ($energy['suggested_target'] !== null) : ?>
                <p class="card__note">
                    Con tu objetivo de <?= e(NutritionCalculator::GOAL_LABELS[(string) ($profile['goal'] ?? 'maintain')] ?? 'mantener') ?>,
                    tu meta diaria pasaría de
                    <strong><?= e(format_number((float) $energy['current_target'], 0)) ?></strong> a
                    <strong><?= e(format_number((float) $energy['suggested_target'], 0)) ?> kcal</strong>.
                </p>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/perfil/gasto-real')) ?>" class="inline-form"
                  data-confirm="¿Ajustar tu objetivo de calorías a tu gasto real? Puedes deshacerlo cuando quieras.">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--primary">
                    <?= icon('target') ?> Ajustar mi objetivo
                </button>
            </form>
        <?php endif; ?>

        <?php if ($compact) : ?>
            <p class="card__note">
                <a class="btn-link" href="<?= e(url('/perfil#gasto-real')) ?>">Ver el detalle en tu perfil</a>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>

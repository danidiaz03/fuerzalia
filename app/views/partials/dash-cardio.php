<?php
/**
 * Tarjeta compacta «Cardio» del inicio: los minutos de esta semana
 * (de lunes a hoy) frente a los 150 que recomienda la OMS de actividad
 * moderada a la semana.
 *
 * La barra no es un juicio: 40 minutos son mejor que ninguno, y el texto
 * lo dice así.
 *
 * @var int $cardioWeekMinutes
 */
$meta    = Activity::WHO_WEEKLY_MINUTES;
$percent = $meta > 0 ? min(100, round(($cardioWeekMinutes / $meta) * 100, 1)) : 0.0;
$faltan  = max(0, $meta - $cardioWeekMinutes);
?>
<section class="card card--compact cardio-card">
    <div class="card__header">
        <h2 class="card__title"><?= icon('flame') ?> Cardio</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/cardio')) ?>">Anotar</a>
    </div>

    <p class="big-number">
        <?= e((string) $cardioWeekMinutes) ?><span class="big-number__unit">min esta semana</span>
    </p>

    <div class="cardio-bar" role="img"
         aria-label="<?= e((string) $cardioWeekMinutes) ?> de <?= e((string) $meta) ?> minutos recomendados">
        <div class="cardio-bar__fill<?= $cardioWeekMinutes >= $meta ? ' cardio-bar__fill--done' : '' ?>"
             style="width: <?= e((string) $percent) ?>%"></div>
    </div>

    <p class="card__note">
        <?php if ($cardioWeekMinutes >= $meta) : ?>
            Ya has pasado los <?= e((string) $meta) ?> min a la semana que recomienda la OMS. Bien.
        <?php elseif ($cardioWeekMinutes > 0) : ?>
            Te faltan <?= e(plural($faltan, 'minuto', 'minutos')) ?> para los <?= e((string) $meta) ?> que
            recomienda la OMS. Un paseo rápido también cuenta.
        <?php else : ?>
            La OMS recomienda <?= e((string) $meta) ?> min de actividad moderada a la semana. Andar cuenta.
        <?php endif; ?>
    </p>
</section>

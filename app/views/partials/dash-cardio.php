<?php
/**
 * Tarjeta «Cardio» del inicio: los minutos de esta semana (de lunes a
 * hoy) frente a los 150 que recomienda la OMS de actividad moderada.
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
<section class="card home-card">
    <div class="home-card__head">
        <span class="home-card__icon" aria-hidden="true"><?= icon('heart') ?></span>
        <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/gym/cardio')) ?>">Cardio</a></h2>
        <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </div>

    <p class="home-card__value">
        <span class="home-card__num"><?= e((string) $cardioWeekMinutes) ?></span>
        <span class="home-card__unit">de <?= e((string) $meta) ?> min esta semana</span>
    </p>

    <div class="bar" role="img"
         aria-label="<?= e((string) $cardioWeekMinutes) ?> de <?= e((string) $meta) ?> minutos recomendados">
        <span class="bar__fill<?= $cardioWeekMinutes >= $meta ? ' home-card__fill--ok' : '' ?>" style="width: <?= e((string) $percent) ?>%"></span>
    </div>

    <p class="home-card__detail">
        <?php if ($cardioWeekMinutes >= $meta) : ?>
            <?= icon('check') ?> Ya pasas lo que recomienda la OMS. Bien.
        <?php elseif ($cardioWeekMinutes > 0) : ?>
            Te faltan <strong><?= e(plural($faltan, 'minuto', 'minutos')) ?></strong>. Un paseo rápido también cuenta.
        <?php else : ?>
            La OMS recomienda <?= e((string) $meta) ?> min a la semana. Andar cuenta.
        <?php endif; ?>
    </p>
</section>

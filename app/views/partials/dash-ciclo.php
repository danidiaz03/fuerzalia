<?php
/**
 * Fase del ciclo en el inicio, discreta: una tarjeta corta, sin alarmas.
 * Solo se pinta si la persona tiene el seguimiento activado y hay alguna
 * regla anotada.
 *
 * @var array<string, mixed>|null $cycle CycleService::estimate()
 */
$cycle = $cycle ?? null;

if (!is_array($cycle) || ($cycle['phase'] ?? null) === null) {
    return;
}
?>
<section class="card home-card">
    <div class="home-card__head">
        <span class="home-card__icon" aria-hidden="true"><?= icon('calendar') ?></span>
        <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/salud/ciclo')) ?>"><?= e((string) $cycle['label']) ?></a></h2>
        <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
    </div>
    <p class="home-card__value">
        <span class="home-card__num">Día <?= e((string) $cycle['day']) ?></span>
        <span class="home-card__unit">de <?= e((string) $cycle['cycle_length']) ?></span>
    </p>
    <p class="home-card__detail"><?= e((string) $cycle['note']) ?></p>
</section>

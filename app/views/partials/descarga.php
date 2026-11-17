<?php
/**
 * Semana de descarga: la propuesta («llevas 6 semanas seguidas...») o el
 * aviso de que está en curso. No pinta nada si no hay nada que decir.
 *
 * @var array<string, mixed>|null $deload lo que devuelve DeloadService::status()
 */

$deload = $deload ?? null;

if (!is_array($deload) || $deload['state'] === 'none') {
    return;
}
?>
<?php if ($deload['state'] === 'active') : ?>
    <section class="card card--compact deload-card deload-card--active" id="descarga">
        <div class="deload-card__body">
            <span class="deload-card__icon" aria-hidden="true"><?= icon('shield') ?></span>
            <div>
                <h2 class="card__title">Semana de descarga</h2>
                <p class="card__note">
                    <?= $deload['days_left'] === 1 ? 'Hoy es el último día.' : 'Quedan ' . e((string) $deload['days_left']) . ' días.' ?>
                    90 % del peso, la mitad de series y sin llegar al fallo. Tu plan de progresión
                    se queda quieto hasta que termine.
                </p>
            </div>
        </div>
        <form method="post" action="<?= e(url('/gym/descarga/terminar')) ?>" class="inline-form"
              data-confirm="¿Terminar la semana de descarga y volver a las cargas de tu plan desde hoy?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--secondary btn--sm"><?= icon('x') ?> Terminar la descarga</button>
        </form>
    </section>
<?php else : ?>
    <section class="card card--compact deload-card" id="descarga">
        <div class="deload-card__body">
            <span class="deload-card__icon" aria-hidden="true"><?= icon('shield') ?></span>
            <div>
                <h2 class="card__title">¿Una semana de descarga?</h2>
                <p class="card__note"><?= e((string) $deload['reason']) ?></p>
                <p class="card__note">
                    Durante siete días: el mismo entreno con el 90 % del peso y la mitad de series.
                    El plan de progresión no avanza ni cuenta fallos.
                </p>
            </div>
        </div>
        <div class="actions-row">
            <form method="post" action="<?= e(url('/gym/descarga')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--primary btn--sm"><?= icon('shield') ?> Empezar la descarga</button>
            </form>
            <form method="post" action="<?= e(url('/gym/descarga/posponer')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--sm"><?= icon('clock') ?> Ahora no</button>
            </form>
        </div>
    </section>
<?php endif; ?>

<?php
/**
 * Tarjeta «Recuperación» del inicio.
 *
 * Por la mañana, si la noche de hoy aún no está anotada, enseña el
 * registro rápido: a qué hora te acostaste, a qué hora te levantaste y
 * cómo te has levantado. Con eso ya hay nota de recuperación.
 *
 * Se envía como un POST normal a /salud/sueno: sin JavaScript funciona
 * igual, como el resto de la aplicación.
 *
 * @var array<string, mixed>      $recovery  RecoveryService::score()
 * @var array<string, mixed>|null $lastNight fila de sleep_logs de hoy, o null
 */
$hasSleep = $lastNight !== null;
?>
<section class="card card--compact recovery-card" id="recuperacion">
    <div class="card__header">
        <h2 class="card__title"><?= icon('moon') ?> Recuperación</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/salud/sueno')) ?>">
            <?= icon('chart') ?> Sueño
        </a>
    </div>

    <?php if ($recovery['has_data']) : ?>
        <div class="recovery-score">
            <div class="recovery-gauge recovery-gauge--<?= e((string) $recovery['tone']) ?>"
                 role="img"
                 aria-label="Recuperación <?= e((string) $recovery['score']) ?> sobre 100">
                <div class="recovery-gauge__fill" style="width: <?= e((string) max(2, (int) $recovery['score'])) ?>%"></div>
            </div>
            <p class="recovery-score__number">
                <strong><?= e((string) $recovery['score']) ?></strong><span class="recovery-score__max">/100</span>
                <span class="tag tag--<?= e((string) $recovery['tone']) ?>"><?= e((string) $recovery['label']) ?></span>
            </p>
        </div>

        <p class="card__note"><?= e((string) $recovery['advice']) ?></p>

        <?php if ($recovery['sleep_hours'] !== null) : ?>
            <p class="card__note">
                Anoche: <strong><?= e(format_number((float) $recovery['sleep_hours'], 1)) ?> h</strong>
                <?php if ($recovery['quality'] !== null) : ?>
                    · te levantaste «<?= e(SleepLog::QUALITY_LABELS[(int) $recovery['quality']] ?? '') ?>»
                <?php endif; ?>
                <?php if ($recovery['sets_yesterday'] > 0) : ?>
                    · ayer, <?= e(plural((int) $recovery['sets_yesterday'], 'serie', 'series')) ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!$hasSleep) : ?>
        <form method="post" action="<?= e(url('/salud/sueno')) ?>" class="sleep-quick" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="sleep_date" value="<?= e(today()) ?>">

            <p class="sleep-quick__lead">¿Cómo has dormido esta noche?</p>

            <div class="sleep-quick__times">
                <label class="sleep-quick__time">
                    <span><?= icon('moon') ?> Me acosté</span>
                    <input type="time" name="bedtime" value="<?= e(old('bedtime', '23:30')) ?>" required>
                </label>
                <label class="sleep-quick__time">
                    <span><?= icon('sun') ?> Me levanté</span>
                    <input type="time" name="wakeup" value="<?= e(old('wakeup', '07:00')) ?>" required>
                </label>
            </div>

            <fieldset class="sleep-quick__quality">
                <legend class="sleep-quick__legend">Cómo te has levantado</legend>
                <div class="segmented">
                <?php foreach (SleepLog::QUALITY_LABELS as $value => $label) : ?>
                    <label class="segmented__item">
                        <input type="radio" name="quality" value="<?= e((string) $value) ?>"
                               <?= (int) $value === 3 ? 'checked' : '' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
                </div>
            </fieldset>

            <button type="submit" class="btn btn--primary btn--sm">
                <?= icon('check') ?> Guardar la noche
            </button>
        </form>
    <?php endif; ?>
</section>

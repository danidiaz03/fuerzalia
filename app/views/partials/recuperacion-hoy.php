<?php
/**
 * Aviso de «cómo llegas hoy» en la pantalla de entreno.
 *
 * Solo aparece si hay algo que decir: la nota de recuperación cuando se
 * ha anotado el sueño, y la fase del ciclo cuando la persona tiene ese
 * seguimiento activado. Si no hay nada de eso, no se pinta nada: una
 * pantalla de entreno llena de avisos es una pantalla que no se lee.
 *
 * @var array<string, mixed>|null $recovery lo que devuelve RecoveryService::score()
 * @var array<string, mixed>|null $cycle    lo que devuelve CycleService::estimate()
 */

$recovery = $recovery ?? null;
$cycle    = $cycle ?? null;

$showRecovery = is_array($recovery) && !empty($recovery['has_data']);
$showCycle    = is_array($cycle) && ($cycle['phase'] ?? null) !== null;
?>
<?php if ($showRecovery || $showCycle) : ?>
    <section class="card card--compact recovery-note">
        <?php if ($showRecovery) : ?>
            <?php
            $recoveryTone = (string) $recovery['tone'];
            $recoveryIcon = $recoveryTone === 'success' ? 'check' : (in_array($recoveryTone, ['warning', 'danger'], true) ? 'alert' : 'moon');
            ?>
            <div class="recovery-note__row">
                <span class="recovery-note__icon recovery-note__icon--<?= e($recoveryTone) ?>" aria-hidden="true"><?= icon($recoveryIcon) ?></span>
                <p class="recovery-note__text">
                    <strong>Recuperación <?= e(mb_strtolower((string) $recovery['label'])) ?></strong>
                    (<?= e((string) $recovery['score']) ?> de 100).
                    <?= e((string) $recovery['advice']) ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if ($showCycle) : ?>
            <div class="recovery-note__row">
                <span class="recovery-note__icon" aria-hidden="true"><?= icon('calendar') ?></span>
                <p class="recovery-note__text">
                    <strong><?= e((string) $cycle['label']) ?></strong>
                    (día <?= e((string) $cycle['day']) ?> del ciclo).
                    <?= e((string) $cycle['note']) ?>
                    <?php if (($cycle['tip'] ?? '') !== '') : ?>
                        <span class="recovery-note__tip"><?= e((string) $cycle['tip']) ?></span>
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

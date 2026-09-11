<?php
/**
 * Fase del ciclo en el inicio, discreta: una línea, sin alarmas y sin
 * ocupar media pantalla. Solo se pinta si la persona tiene el
 * seguimiento activado y hay alguna regla anotada.
 *
 * @var array<string, mixed>|null $cycle CycleService::estimate()
 */
$cycle = $cycle ?? null;

if (!is_array($cycle) || ($cycle['phase'] ?? null) === null) {
    return;
}
?>
<p class="cycle-line">
    <span class="cycle-line__dot" aria-hidden="true"></span>
    <span>
        <strong><?= e((string) $cycle['label']) ?></strong> · día <?= e((string) $cycle['day']) ?>
        de un ciclo de <?= e((string) $cycle['cycle_length']) ?> días.
        <?= e((string) $cycle['note']) ?>
    </span>
    <a class="btn-link" href="<?= e(url('/salud/ciclo')) ?>">Anotar</a>
</p>

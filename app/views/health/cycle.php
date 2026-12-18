<?php
/**
 * Ciclo menstrual: en qué fase estás (estimada por calendario), apuntar
 * el inicio y el final de la regla y las reglas anotadas. Opcional: esta
 * página solo existe si el interruptor de Perfil > Salud está encendido.
 *
 * @var array<int, array<string, mixed>> $periods
 * @var array<string, mixed>|null        $estimate
 * @var array<string, mixed>|null        $open   la regla que está sin cerrar, si la hay
 */

$months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$longDate = static function (string $date) use ($months): string {
    $ts = strtotime($date);

    return date('j', $ts) . ' de ' . $months[(int) date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' de ' . date('Y', $ts) : '');
};
$lockIcon = '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3"/></svg>';
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/perfil#salud', 'Mi perfil') ?>
        <h1 class="page-title">Ciclo</h1>
    </div>
</div>

<div class="cu-layout">
<div class="cu-layout__main">

<?php if ($estimate !== null && ($estimate['phase'] ?? null) !== null) : ?>
    <section class="cu-hero" aria-labelledby="fase-titulo">
        <span class="cu-hero__label">Día <?= e((string) $estimate['day']) ?> del ciclo</span>
        <h2 class="cu-hero__value cu-hero__value--text" id="fase-titulo"><?= e((string) $estimate['label']) ?></h2>
        <p class="cu-hero__text"><?= e((string) $estimate['note']) ?></p>
        <?php if (($estimate['tip'] ?? '') !== '') : ?>
            <p class="cu-hero__text"><strong><?= e((string) $estimate['tip']) ?></strong></p>
        <?php endif; ?>
    </section>

    <section class="cu-facts cu-facts--two" aria-label="Tu ciclo">
        <div class="cu-fact">
            <span class="cu-fact__value"><?= e((string) $estimate['cycle_length']) ?> días</span>
            <span class="cu-fact__label">dura tu ciclo de media</span>
        </div>
        <div class="cu-fact">
            <span class="cu-fact__value"><?= ($estimate['next_period'] ?? null) === null ? '—' : e(date('j', strtotime((string) $estimate['next_period'])) . ' ' . mb_substr($months[(int) date('n', strtotime((string) $estimate['next_period']))], 0, 3)) ?></span>
            <span class="cu-fact__label">siguiente regla, más o menos</span>
        </div>
    </section>
<?php else : ?>
    <section class="cu-hero">
        <span class="cu-hero__name">¿En qué fase estás?</span>
        <p class="cu-hero__text">
            <?= $estimate !== null
                ? e((string) $estimate['note'])
                : 'Apunta el inicio de tu última regla y te diremos en qué fase estás. Con dos o tres ciclos, se afina.' ?>
        </p>
    </section>
<?php endif; ?>

<section class="card cu-upload" aria-labelledby="apuntar-ciclo">
    <h2 class="cu-section__title" id="apuntar-ciclo">Apuntar</h2>

    <?php if ($open === null) : ?>
        <form method="post" action="<?= e(url('/salud/ciclo/empezar')) ?>" novalidate class="cu-weigh">
            <?= csrf_field() ?>
            <label class="cu-when" for="period_start">
                <?= icon('calendar') ?>
                <span class="cu-when__text">Empieza la regla</span>
                <input type="date" id="period_start" name="period_start" max="<?= e(today()) ?>"
                       value="<?= e(old('period_start', today())) ?>"
                       class="<?= has_error('period_start') ? 'has-error' : '' ?>">
            </label>
            <?php if (has_error('period_start')) : ?><p class="field__error"><?= e(error_for('period_start')) ?></p><?php endif; ?>
            <div class="field">
                <label for="notes">Nota (si quieres)</label>
                <input type="text" id="notes" name="notes" maxlength="255" enterkeyhint="done" value="<?= e(old('notes')) ?>">
            </div>
            <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Apuntar el inicio</button>
        </form>
    <?php else : ?>
        <form method="post" action="<?= e(url('/salud/ciclo/terminar')) ?>" novalidate class="cu-weigh">
            <?= csrf_field() ?>
            <p class="cu-note">Tienes abierta la regla que empezó el <?= e($longDate((string) $open['period_start'])) ?>.</p>
            <label class="cu-when" for="period_end">
                <?= icon('calendar') ?>
                <span class="cu-when__text">Termina la regla</span>
                <input type="date" id="period_end" name="period_end" max="<?= e(today()) ?>"
                       value="<?= e(old('period_end', today())) ?>"
                       class="<?= has_error('period_end') ? 'has-error' : '' ?>">
            </label>
            <?php if (has_error('period_end')) : ?><p class="field__error"><?= e(error_for('period_end')) ?></p><?php endif; ?>
            <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Apuntar el final</button>
        </form>

        <details class="cu-more">
            <summary><?= icon('plus') ?> Apuntar otro inicio</summary>
            <form method="post" action="<?= e(url('/salud/ciclo/empezar')) ?>" novalidate class="cu-weigh">
                <?= csrf_field() ?>
                <label class="cu-when" for="period_start">
                    <?= icon('calendar') ?>
                    <span class="cu-when__text">Empieza la regla</span>
                    <input type="date" id="period_start" name="period_start" max="<?= e(today()) ?>"
                           value="<?= e(old('period_start', today())) ?>">
                </label>
                <?php if (has_error('period_start')) : ?><p class="field__error"><?= e(error_for('period_start')) ?></p><?php endif; ?>
                <button type="submit" class="btn btn--secondary btn--block"><?= icon('check') ?> Apuntar el inicio</button>
            </form>
        </details>
    <?php endif; ?>
</section>

</div>
<div class="cu-layout__side">

<section class="cu-section" aria-labelledby="reglas-titulo">
    <div class="cu-section__head">
        <h2 class="cu-section__title" id="reglas-titulo">Reglas apuntadas</h2>
        <span class="cu-section__meta"><?= $lockIcon ?> Solo lo ves tú</span>
    </div>
    <?php if ($periods === []) : ?>
        <p class="cu-empty">Todavía no hay nada apuntado.</p>
    <?php else : ?>
        <ul class="cu-list">
            <?php foreach ($periods as $period) :
                $start = (string) $period['period_start'];
                $end = $period['period_end'] === null ? null : (string) $period['period_end'];
                $length = $end === null ? null : (int) round((strtotime($end) - strtotime($start)) / 86400) + 1;
            ?>
                <li class="cu-list__row">
                    <span class="cu-list__main">
                        <span class="cu-list__title"><?= e($longDate($start)) ?></span>
                        <span class="cu-list__sub">
                            <?= $end === null ? 'sin cerrar' : 'hasta el ' . e($longDate($end)) ?><?= ($period['notes'] ?? '') !== '' ? ' · ' . e((string) $period['notes']) : '' ?>
                        </span>
                    </span>
                    <?php if ($length !== null) : ?>
                        <span class="cu-list__value"><?= e(plural($length, 'día', 'días')) ?></span>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('/salud/ciclo/' . $period['id'] . '/borrar')) ?>"
                          class="cu-list__action" data-confirm="¿Borrar este registro?">
                        <?= csrf_field() ?>
                        <button type="submit" class="icon-btn cu-del" aria-label="Borrar la regla del <?= e($longDate($start)) ?>"><?= icon('trash') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p class="cu-note cu-note--pad">
        No lo ve nadie más: ni tu entrenador, ni tu perfil público, ni sale en lo que compartes.
        Puedes apagarlo en <a href="<?= e(url('/perfil#salud')) ?>">Perfil, Salud</a> cuando quieras.
        Es una estimación de calendario, no una prueba médica.
    </p>
</section>

</div>
</div>

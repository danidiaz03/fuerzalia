<?php
/**
 * Ciclo menstrual: anotar el inicio y el final de la regla, y ver en qué
 * fase estás. Opcional: esta página solo existe si el interruptor de
 * Perfil > Salud está encendido.
 *
 * @var array<int, array<string, mixed>> $periods
 * @var array<string, mixed>|null        $estimate
 * @var array<string, mixed>|null        $open   la regla que está sin cerrar, si la hay
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/perfil#salud', 'Mi perfil') ?>
        <h1 class="page-title">Ciclo</h1>
        <p class="page-lead">
            Anotando cuándo empieza y termina la regla se puede estimar en qué fase estás, y con eso
            ajustar lo que esperas de un entreno o de la báscula. Es una estimación de calendario,
            no una prueba médica.
        </p>
    </div>
</div>

<!-- Fase estimada -->
<?php if ($estimate !== null && ($estimate['phase'] ?? null) !== null) : ?>
    <section class="card cycle-phase">
        <div class="card__header">
            <h2 class="card__title"><?= icon('calendar') ?> <?= e((string) $estimate['label']) ?></h2>
            <span class="tag tag--info">día <?= e((string) $estimate['day']) ?></span>
        </div>

        <p class="card__note"><?= e((string) $estimate['note']) ?></p>
        <?php if (($estimate['tip'] ?? '') !== '') : ?>
            <p class="card__note"><strong><?= e((string) $estimate['tip']) ?></strong></p>
        <?php endif; ?>

        <div class="stats">
            <div class="stat">
                <span class="stat__label">Ciclo medio</span>
                <span class="stat__value"><?= e((string) $estimate['cycle_length']) ?></span>
                <span class="stat__unit">días</span>
            </div>
            <?php if (($estimate['next_period'] ?? null) !== null) : ?>
                <div class="stat">
                    <span class="stat__label">Siguiente regla</span>
                    <span class="stat__value stat__value--date"><?= e(format_date((string) $estimate['next_period'])) ?></span>
                    <span class="stat__unit">estimada</span>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php elseif ($estimate !== null) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span><?= e((string) $estimate['note']) ?></span>
    </div>
<?php else : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>Anota el inicio de tu última regla y ya puedo estimar la fase. Con dos o tres ciclos, la estimación mejora.</span>
    </div>
<?php endif; ?>

<!-- Anotar -->
<section class="card">
    <h2 class="card__title"><?= icon('plus') ?> Anotar</h2>

    <div class="grid grid--cards">
        <form method="post" action="<?= e(url('/salud/ciclo/empezar')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="period_start">Empieza la regla</label>
                <input type="date" id="period_start" name="period_start" max="<?= e(today()) ?>"
                       value="<?= e(old('period_start', today())) ?>"
                       class="<?= has_error('period_start') ? 'has-error' : '' ?>">
                <?php if (has_error('period_start')) : ?><p class="field__error"><?= e(error_for('period_start')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="notes">Notas — opcional</label>
                <input type="text" id="notes" name="notes" maxlength="255" value="<?= e(old('notes')) ?>">
            </div>

            <button type="submit" class="btn btn--primary"><?= icon('check') ?> Anotar inicio</button>
        </form>

        <form method="post" action="<?= e(url('/salud/ciclo/terminar')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="period_end">Termina la regla</label>
                <input type="date" id="period_end" name="period_end" max="<?= e(today()) ?>"
                       value="<?= e(old('period_end', today())) ?>"
                       class="<?= has_error('period_end') ? 'has-error' : '' ?>">
                <p class="field__hint">
                    <?= $open === null
                        ? 'No hay ninguna regla abierta ahora mismo.'
                        : 'Cierra la que empezó el ' . e(format_date((string) $open['period_start'])) . '.' ?>
                </p>
                <?php if (has_error('period_end')) : ?><p class="field__error"><?= e(error_for('period_end')) ?></p><?php endif; ?>
            </div>

            <button type="submit" class="btn btn--secondary" <?= $open === null ? 'disabled' : '' ?>>
                <?= icon('check') ?> Anotar final
            </button>
        </form>
    </div>
</section>

<!-- Histórico -->
<section class="card">
    <h2 class="card__title">Reglas anotadas</h2>

    <?php if ($periods === []) : ?>
        <p class="empty-state">Todavía no hay nada anotado.</p>
    <?php else : ?>
        <table class="sets-table sets-table--wrap">
            <thead>
                <tr>
                    <th scope="col">Empezó</th>
                    <th scope="col">Terminó</th>
                    <th scope="col">Notas</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($periods as $period) : ?>
                    <tr>
                        <td><strong><?= e(format_date((string) $period['period_start'])) ?></strong></td>
                        <td><?= $period['period_end'] === null ? '—' : e(format_date((string) $period['period_end'])) ?></td>
                        <td><?= e((string) ($period['notes'] ?? '')) ?></td>
                        <td class="sets-table__actions">
                            <form method="post" action="<?= e(url('/salud/ciclo/' . $period['id'] . '/borrar')) ?>"
                                  class="inline-form" data-confirm="¿Borrar este registro?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar registro">×</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p class="card__note">
        <?= icon('shield') ?>
        Esto no lo ve nadie más: ni tu entrenador, ni tu perfil público, ni aparece en las tarjetas
        que se comparten. Puedes apagar el seguimiento en
        <a href="<?= e(url('/perfil#salud')) ?>">Perfil → Salud</a> cuando quieras.
    </p>
</section>

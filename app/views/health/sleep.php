<?php
/**
 * Sueño: registro, gráfica de 30 días y media.
 *
 * @var array<int, array<string, mixed>> $history  de la noche más reciente a la más antigua
 * @var array<string, mixed>|null        $lastNight
 * @var float|null $average7
 * @var float|null $average30
 * @var int        $nights30
 * @var array<string, mixed> $recovery
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Sueño</h1>
        <p class="page-lead">
            Dormir es la mitad del entrenamiento: es cuando el cuerpo repara lo que rompiste en el gimnasio.
            Anota la hora a la que te acuestas y a la que te levantas, y ya está.
        </p>
    </div>
</div>

<div class="actions-row">
    <a class="btn btn--secondary" href="<?= e(url('/gym/cardio')) ?>"><?= icon('flame') ?> Cardio</a>
    <a class="btn btn--secondary" href="<?= e(url('/perfil/conexiones')) ?>"><?= icon('smartphone') ?> Traerlo del iPhone</a>
</div>

<!-- Resumen -->
<section class="card card--compact">
    <div class="stats">
        <div class="stat stat--highlight">
            <span class="stat__label">Anoche</span>
            <span class="stat__value">
                <?= $lastNight === null ? '—' : e(format_number(((int) $lastNight['asleep_min']) / 60, 1)) ?>
            </span>
            <span class="stat__unit">horas</span>
        </div>
        <div class="stat">
            <span class="stat__label">Media 7 días</span>
            <span class="stat__value"><?= $average7 === null ? '—' : e(format_number($average7, 1)) ?></span>
            <span class="stat__unit">horas</span>
        </div>
        <div class="stat">
            <span class="stat__label">Media 30 días</span>
            <span class="stat__value"><?= $average30 === null ? '—' : e(format_number($average30, 1)) ?></span>
            <span class="stat__unit">horas</span>
        </div>
        <div class="stat">
            <span class="stat__label">Recuperación</span>
            <span class="stat__value"><?= $recovery['has_data'] ? e((string) $recovery['score']) : '—' ?></span>
            <span class="stat__unit"><?= e((string) $recovery['label']) ?></span>
        </div>
    </div>

    <p class="card__note"><?= e((string) $recovery['advice']) ?></p>
</section>

<!-- Anotar una noche -->
<section class="card">
    <h2 class="card__title"><?= icon('moon') ?> Anotar una noche</h2>

    <form method="post" action="<?= e(url('/salud/sueno')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field-row">
            <div class="field">
                <label for="sleep_date">Noche que termina el</label>
                <input type="date" id="sleep_date" name="sleep_date" max="<?= e(today()) ?>"
                       value="<?= e(old('sleep_date', today())) ?>"
                       class="<?= has_error('sleep_date') ? 'has-error' : '' ?>">
                <p class="field__hint">Si te acostaste ayer y te levantaste hoy, la noche es la de hoy.</p>
                <?php if (has_error('sleep_date')) : ?><p class="field__error"><?= e(error_for('sleep_date')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="bedtime">Me acosté</label>
                <input type="time" id="bedtime" name="bedtime" value="<?= e(old('bedtime', '23:30')) ?>"
                       class="<?= has_error('bedtime') ? 'has-error' : '' ?>">
                <?php if (has_error('bedtime')) : ?><p class="field__error"><?= e(error_for('bedtime')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="wakeup">Me levanté</label>
                <input type="time" id="wakeup" name="wakeup" value="<?= e(old('wakeup', '07:00')) ?>">
            </div>
        </div>

        <fieldset class="field">
            <legend>Cómo te has levantado</legend>
            <div class="radio-group radio-group--tight">
                <?php foreach (SleepLog::QUALITY_LABELS as $value => $label) : ?>
                    <label class="radio-card radio-card--sm">
                        <input type="radio" name="quality" value="<?= e((string) $value) ?>"
                               <?= (int) old('quality', '3') === (int) $value ? 'checked' : '' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <details class="help-details">
            <summary>Lo tengo medido con un reloj: quiero poner los minutos exactos</summary>
            <div class="field-row mt-sm">
                <div class="field">
                    <label for="asleep_min">Minutos dormido</label>
                    <input type="number" id="asleep_min" name="asleep_min" min="0" max="1440" step="1"
                           inputmode="numeric" value="<?= e(old('asleep_min')) ?>"
                           class="<?= has_error('asleep_min') ? 'has-error' : '' ?>">
                    <?php if (has_error('asleep_min')) : ?><p class="field__error"><?= e(error_for('asleep_min')) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="in_bed_min">Minutos en la cama</label>
                    <input type="number" id="in_bed_min" name="in_bed_min" min="0" max="1440" step="1"
                           inputmode="numeric" value="<?= e(old('in_bed_min')) ?>">
                </div>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="deep_min">Sueño profundo (min)</label>
                    <input type="number" id="deep_min" name="deep_min" min="0" max="1440" step="1"
                           inputmode="numeric" value="<?= e(old('deep_min')) ?>">
                </div>
                <div class="field">
                    <label for="rem_min">Sueño REM (min)</label>
                    <input type="number" id="rem_min" name="rem_min" min="0" max="1440" step="1"
                           inputmode="numeric" value="<?= e(old('rem_min')) ?>">
                </div>
            </div>
            <p class="card__note">
                Si rellenas los minutos, mandan ellos sobre las horas de arriba.
            </p>
        </details>

        <button type="submit" class="btn btn--primary mt-md"><?= icon('check') ?> Guardar la noche</button>
    </form>
</section>

<!-- Gráfica -->
<?php if ($nights30 > 1) : ?>
    <section class="card">
        <h2 class="card__title">Últimos 30 días</h2>
        <div class="chart-wrap">
            <canvas id="chart-sleep" height="240" aria-label="Horas dormidas en los últimos 30 días"></canvas>
        </div>
        <p class="card__note">
            La línea de puntos es tu media del periodo. Para una persona adulta se recomiendan
            entre 7 y 9 horas: si tu media anda por debajo, ahí tienes la palanca más barata
            para entrenar mejor.
        </p>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script src="<?= e(asset('js/salud.js')) ?>" defer></script>
<?php endif; ?>

<!-- Histórico -->
<section class="card">
    <h2 class="card__title">Noches anotadas</h2>

    <?php if ($history === []) : ?>
        <p class="empty-state">Todavía no has anotado ninguna noche.</p>
    <?php else : ?>
        <table class="sets-table sets-table--wrap">
            <thead>
                <tr>
                    <th scope="col">Noche</th>
                    <th scope="col">Dormido</th>
                    <th scope="col">En la cama</th>
                    <th scope="col">Sensación</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $night) : ?>
                    <tr>
                        <td><?= e(format_date((string) $night['sleep_date'])) ?></td>
                        <td><strong><?= e(SleepLog::durationLabel((int) $night['asleep_min'])) ?></strong></td>
                        <td><?= e(SleepLog::durationLabel((int) $night['in_bed_min'])) ?></td>
                        <td>
                            <?= $night['quality'] === null
                                ? '—'
                                : e(SleepLog::QUALITY_LABELS[(int) $night['quality']] ?? '') ?>
                            <?php if ((string) $night['source'] !== 'manual') : ?>
                                <span class="tag tag--info">iPhone</span>
                            <?php endif; ?>
                        </td>
                        <td class="sets-table__actions">
                            <form method="post" action="<?= e(url('/salud/sueno/' . $night['id'] . '/borrar')) ?>"
                                  class="inline-form" data-confirm="¿Borrar esta noche?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-link btn-link--danger" aria-label="Borrar noche">×</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

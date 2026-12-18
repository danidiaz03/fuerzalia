<?php
/**
 * Sueño: la noche de anoche, medias, recuperación, gráfica de 30 días y
 * noches apuntadas. «Apuntar una noche» abre una hoja en el móvil.
 *
 * @var array<int, array<string, mixed>> $history  de la noche más reciente a la más antigua
 * @var array<string, mixed>|null        $lastNight
 * @var float|null $average7
 * @var float|null $average30
 * @var int        $nights30
 * @var array<string, mixed> $recovery
 */

$months = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$nightLabel = static function (string $date) use ($months): string {
    $days = (int) round((strtotime(today()) - strtotime($date)) / 86400);
    if ($days === 0) {
        return 'Anoche';
    }
    if ($days === 1) {
        return 'La noche de ayer';
    }
    $ts = strtotime($date);

    return date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' ' . date('Y', $ts) : '');
};
$hours = static fn (?float $h): string => $h === null ? '—' : format_number($h, 1) . ' h';

$fields = ['sleep_date', 'bedtime', 'asleep_min'];
$openSheet = false;
foreach ($fields as $f) {
    $openSheet = $openSheet || has_error($f);
}
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Sueño</h1>
    </div>
</div>

<div class="cu-layout">
<div class="cu-layout__main">

<section class="cu-hero" aria-labelledby="sueno-hoy">
    <span class="cu-hero__label" id="sueno-hoy"><?= $lastNight === null ? 'Todavía sin noches' : e($nightLabel((string) $lastNight['sleep_date'])) ?></span>
    <span class="cu-hero__value">
        <?= $lastNight === null ? '— h' : e(SleepLog::durationLabel((int) $lastNight['asleep_min'])) ?>
    </span>
    <span class="cu-hero__text"><?= e((string) $recovery['advice']) ?></span>

    <details class="sheet cu-sheet" <?= $openSheet ? 'open' : '' ?>>
        <summary class="sheet__trigger btn btn--primary btn--block cu-hero__btn"><?= icon('plus') ?> Apuntar una noche</summary>

        <div class="sheet__panel cu-sheet__panel" role="dialog" aria-labelledby="apuntar-noche-titulo">
            <span class="cu-sheet__handle" aria-hidden="true"></span>
            <div class="cu-sheet__head">
                <h2 class="cu-sheet__title" id="apuntar-noche-titulo">Apuntar una noche</h2>
                <button type="button" class="icon-btn" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
            </div>

            <form method="post" action="<?= e(url('/salud/sueno')) ?>" novalidate class="cu-weigh">
                <?= csrf_field() ?>

                <div class="cu-two">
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

                <label class="cu-when" for="sleep_date">
                    <?= icon('calendar') ?>
                    <span class="cu-when__text">Me levanté el</span>
                    <input type="date" id="sleep_date" name="sleep_date" max="<?= e(today()) ?>"
                           value="<?= e(old('sleep_date', today())) ?>"
                           class="<?= has_error('sleep_date') ? 'has-error' : '' ?>">
                </label>
                <?php if (has_error('sleep_date')) : ?><p class="field__error"><?= e(error_for('sleep_date')) ?></p><?php endif; ?>

                <fieldset class="cu-fieldset">
                    <legend class="cu-legend-title">¿Cómo te has levantado?</legend>
                    <div class="cu-seg cu-seg--quality">
                        <?php foreach (SleepLog::QUALITY_LABELS as $value => $label) : ?>
                            <label class="cu-seg__item">
                                <input type="radio" name="quality" value="<?= e((string) $value) ?>"
                                       <?= (int) old('quality', '3') === (int) $value ? 'checked' : '' ?>>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <details class="cu-more" <?= has_error('asleep_min') ? 'open' : '' ?>>
                    <summary><?= icon('plus') ?> Lo tengo medido con un reloj</summary>
                    <div class="cu-two">
                        <div class="field">
                            <label for="asleep_min">Minutos dormido</label>
                            <input type="text" id="asleep_min" name="asleep_min" inputmode="numeric" pattern="[0-9]*" maxlength="4"
                                   value="<?= e(old('asleep_min')) ?>" class="<?= has_error('asleep_min') ? 'has-error' : '' ?>">
                            <?php if (has_error('asleep_min')) : ?><p class="field__error"><?= e(error_for('asleep_min')) ?></p><?php endif; ?>
                        </div>
                        <div class="field">
                            <label for="in_bed_min">Minutos en la cama</label>
                            <input type="text" id="in_bed_min" name="in_bed_min" inputmode="numeric" pattern="[0-9]*" maxlength="4" value="<?= e(old('in_bed_min')) ?>">
                        </div>
                        <div class="field">
                            <label for="deep_min">Sueño profundo (min)</label>
                            <input type="text" id="deep_min" name="deep_min" inputmode="numeric" pattern="[0-9]*" maxlength="4" value="<?= e(old('deep_min')) ?>">
                        </div>
                        <div class="field">
                            <label for="rem_min">Sueño REM (min)</label>
                            <input type="text" id="rem_min" name="rem_min" inputmode="numeric" pattern="[0-9]*" maxlength="4" value="<?= e(old('rem_min')) ?>">
                        </div>
                    </div>
                    <p class="cu-note">Si pones los minutos, cuentan ellos y no las horas de arriba.</p>
                </details>

                <button type="submit" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar la noche</button>
            </form>
        </div>
    </details>
</section>

<section class="cu-facts" aria-label="Medias y recuperación">
    <div class="cu-fact">
        <span class="cu-fact__value"><?= e($hours($average7)) ?></span>
        <span class="cu-fact__label">de media, 7 días</span>
    </div>
    <div class="cu-fact">
        <span class="cu-fact__value"><?= e($hours($average30)) ?></span>
        <span class="cu-fact__label">de media, 30 días</span>
    </div>
    <div class="cu-fact">
        <span class="cu-fact__value"><?= $recovery['has_data'] ? e((string) $recovery['score']) : '—' ?></span>
        <span class="cu-fact__label">recuperación · <?= e(mb_strtolower((string) $recovery['label'])) ?></span>
    </div>
</section>

<?php if ($nights30 > 1) : ?>
    <section class="card cu-chart" aria-labelledby="sueno-30">
        <h2 class="cu-section__title" id="sueno-30">Últimos 30 días</h2>
        <div class="chart-wrap">
            <canvas id="chart-sleep" height="240" aria-label="Horas dormidas en los últimos 30 días"></canvas>
        </div>
        <p class="cu-note">La línea de puntos es tu media. A una persona adulta le van bien entre 7 y 9 horas: si andas por debajo, ahí tienes la forma más barata de entrenar mejor.</p>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script src="<?= e(asset('js/salud.js')) ?>" defer></script>
<?php endif; ?>

</div>
<div class="cu-layout__side">

<section class="cu-section" aria-labelledby="noches-titulo">
    <h2 class="cu-section__title" id="noches-titulo">Noches apuntadas</h2>
    <?php if ($history === []) : ?>
        <p class="cu-empty">Todavía no has apuntado ninguna noche.</p>
    <?php else : ?>
        <ul class="cu-list">
            <?php foreach ($history as $night) :
                $sub = array_filter([
                    'en la cama ' . SleepLog::durationLabel((int) $night['in_bed_min']),
                    $night['quality'] === null ? null : mb_strtolower((string) (SleepLog::QUALITY_LABELS[(int) $night['quality']] ?? '')),
                    (string) $night['source'] !== 'manual' ? 'del iPhone' : null,
                ]);
            ?>
                <li class="cu-list__row">
                    <span class="cu-list__main">
                        <span class="cu-list__title"><?= e($nightLabel((string) $night['sleep_date'])) ?></span>
                        <span class="cu-list__sub"><?= e(implode(' · ', $sub)) ?></span>
                    </span>
                    <span class="cu-list__value"><?= e(SleepLog::durationLabel((int) $night['asleep_min'])) ?></span>
                    <form method="post" action="<?= e(url('/salud/sueno/' . $night['id'] . '/borrar')) ?>" class="cu-list__action">
                        <?= csrf_field() ?>
                        <button type="submit" class="icon-btn cu-del" aria-label="Borrar la noche: <?= e(mb_strtolower($nightLabel((string) $night['sleep_date']))) ?>"><?= icon('trash') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<nav class="cu-links" aria-label="Relacionado">
    <a class="cu-link" href="<?= e(url('/gym/cardio')) ?>">
        <span class="cu-link__icon"><?= icon('heart') ?></span>
        <span class="cu-link__text">Cardio</span>
        <?= icon('chevron-right') ?>
    </a>
    <a class="cu-link" href="<?= e(url('/perfil/conexiones')) ?>">
        <span class="cu-link__icon"><?= icon('link') ?></span>
        <span class="cu-link__text">Traer el sueño del iPhone</span>
        <?= icon('chevron-right') ?>
    </a>
</nav>

</div>
</div>

<?php
/**
 * Ayuno intermitente (rediseño «Patio»): eliges las horas, el anillo con
 * lo que llevas y a qué hora puedes comer, empezar o terminar, y la
 * semana con las horas de cada día.
 *
 * El temporizador es JS propio (ayuno.js): sin JavaScript la página
 * sigue funcionando, solo que lo transcurrido no se refresca solo.
 *
 * @var string $protocol
 * @var string $protocolLabel
 * @var float|null $target
 * @var array<string, mixed>|null $open
 * @var array<int, array<string, mixed>> $history
 * @var int $customHours
 */

$targetHours  = $open !== null ? (float) $open['target_hours'] : ($target ?? 16.0);
$elapsedHours = $open !== null ? FastingWindow::elapsedHours($open) : 0.0;
$percent      = $targetHours > 0 ? min(100, ($elapsedHours / $targetHours) * 100) : 0.0;
$hhmm         = static fn (float $h): string => sprintf('%d:%02d', (int) floor($h), (int) floor(fmod($h, 1) * 60));
$whenText     = static function (int $ts): string {
    $day = date('Y-m-d', $ts);
    $pre = $day === today() ? 'Hoy' : ($day === date('Y-m-d', strtotime('-1 day')) ? 'Ayer' : ($day === date('Y-m-d', strtotime('+1 day')) ? 'Mañana' : format_date($day)));

    return $pre . ', ' . date('H:i', $ts);
};

$protocols = [
    '14_10'  => ['14:10', 'suave'],
    '16_8'   => ['16:8', 'el habitual'],
    '18_6'   => ['18:6', 'exigente'],
    '20_4'   => ['20:4', 'muy exigente'],
    'custom' => ['Otro', $protocol === 'custom' && $customHours > 0 ? $customHours . ' horas' : 'a tu medida'],
];

// La semana (lunes a domingo): las horas del ayuno más largo de cada día.
$monday   = date('Y-m-d', strtotime('monday this week'));
$weekHrs  = array_fill(0, 7, null);
$weekMet  = array_fill(0, 7, false);
$weekDone = 0;
foreach ($history as $window) {
    $day = date('Y-m-d', (int) strtotime((string) $window['started_at']));
    $i   = (int) ((strtotime($day) - strtotime($monday)) / 86400);
    if ($i < 0 || $i > 6) {
        continue;
    }
    $h = FastingWindow::elapsedHours($window);
    if ($weekHrs[$i] === null || $h > $weekHrs[$i]) {
        $weekHrs[$i] = $h;
        $weekMet[$i] = $window['ended_at'] !== null && FastingWindow::metGoal($window);
    }
}
$weekDone = count(array_filter($weekMet));
$todayIdx = (int) date('N') - 1;
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/nutricion', 'Comida') ?>
        <h1 class="page-title">Ayuno</h1>
    </div>
</div>

<div class="nay">
    <form method="post" action="<?= e(url('/nutricion/ayuno/protocolo')) ?>" class="nay-proto">
        <?= csrf_field() ?>
        <fieldset class="nd-fieldset">
            <legend class="sr-only">Horas de ayuno</legend>
            <div class="nay-proto__grid">
                <?php foreach ($protocols as $key => [$title, $sub]) : ?>
                    <label class="nay-proto__opt">
                        <input type="radio" name="fasting_protocol" value="<?= e($key) ?>" <?= $protocol === $key ? 'checked' : '' ?>
                               <?= $key !== 'custom' ? 'data-autosubmit' : '' ?>>
                        <span><strong><?= e($title) ?></strong><small><?= e($sub) ?></small></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <details class="nd-fold nay-custom" <?= $protocol === 'custom' ? '' : 'hidden' ?>>
            <summary>Otro número de horas</summary>
            <div class="nd-form">
                <div class="field">
                    <label for="fasting_custom_hours">Horas de ayuno</label>
                    <input type="number" id="fasting_custom_hours" name="fasting_custom_hours"
                           min="<?= e((string) FastingWindow::MIN_CUSTOM_HOURS) ?>" max="<?= e((string) FastingWindow::MAX_CUSTOM_HOURS) ?>"
                           step="1" inputmode="numeric" value="<?= e((string) ($customHours > 0 ? $customHours : 14)) ?>">
                </div>
                <button type="submit" class="btn btn--secondary btn--block" name="fasting_protocol" value="custom">Usar estas horas</button>
            </div>
        </details>
        <button type="submit" class="btn btn--secondary btn--sm" data-autosubmit-button>Guardar</button>
    </form>

    <?php if ($protocol === 'none') : ?>
        <p class="nd-tip nd-tip--plain"><?= icon('info') ?> <span>Elige arriba cuántas horas quieres ayunar para poder empezar.</span></p>
    <?php endif; ?>

    <section class="nay-timer" aria-label="Ayuno en marcha">
        <div class="fasting-timer nay-ring" data-fasting-timer
             data-started-at="<?= e($open !== null ? (string) strtotime((string) $open['started_at']) : '') ?>"
             data-target-hours="<?= e((string) $targetHours) ?>">
            <svg class="fasting-ring" viewBox="0 0 200 200" aria-hidden="true">
                <circle class="fasting-ring__bg" cx="100" cy="100" r="88"></circle>
                <circle class="fasting-ring__progress" cx="100" cy="100" r="88" data-fasting-circle
                        style="--pct: <?= e((string) round($percent, 1)) ?>"></circle>
            </svg>
            <div class="fasting-ring__inner">
                <?php if ($open !== null) : ?>
                    <span class="fasting-ring__label">Llevas</span>
                    <strong class="fasting-ring__value" data-fasting-elapsed><?= e($hhmm($elapsedHours)) ?></strong>
                    <span class="fasting-ring__label">de <?= e(format_number($targetHours, 0)) ?> horas</span>
                <?php else : ?>
                    <span class="fasting-ring__label">Sin empezar</span>
                    <strong class="fasting-ring__value"><?= e(format_number($targetHours, 0)) ?> h</strong>
                    <span class="fasting-ring__label">de ayuno</span>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($open !== null) : ?>
            <?php $endTs = (int) strtotime((string) $open['started_at']) + (int) round($targetHours * 3600); ?>
            <p class="nay-timer__eat">Puedes comer a partir de las <strong><?= e(date('H:i', $endTs)) ?></strong><?= date('Y-m-d', $endTs) !== today() ? ' (' . e(mb_strtolower(explode(',', $whenText($endTs))[0])) . ')' : '' ?></p>
        <?php endif; ?>
    </section>

    <?php if ($open !== null) : ?>
        <div class="nay-times">
            <div><span>Empezaste</span><strong><?= e($whenText((int) strtotime((string) $open['started_at']))) ?></strong></div>
            <div><span>Terminas</span><strong><?= e($whenText($endTs)) ?></strong></div>
        </div>
        <form method="post" action="<?= e(url('/nutricion/ayuno/terminar')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--secondary btn--block nay-stop">Terminar el ayuno ahora</button>
        </form>
    <?php elseif ($protocol !== 'none') : ?>
        <form method="post" action="<?= e(url('/nutricion/ayuno/empezar')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--primary btn--block"><?= icon('play') ?> Empezar el ayuno</button>
        </form>
    <?php endif; ?>

    <section class="nay-week" aria-labelledby="nay-week-title">
        <h2 class="nd-h2" id="nay-week-title">Esta semana</h2>
        <div class="nay-week__days">
            <?php foreach (['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $i => $letter) : ?>
                <?php
                $hrs   = $weekHrs[$i];
                $class = $weekMet[$i] ? 'is-met' : ($hrs !== null ? 'is-some' : ($i > $todayIdx ? 'is-future' : 'is-none'));
                $label = $hrs === null ? 'sin ayuno' : format_number($hrs, 0) . ' horas' . ($weekMet[$i] ? ', objetivo cumplido' : '');
                ?>
                <div class="nay-day">
                    <span class="nay-day__l"><?= e($letter) ?></span>
                    <span class="nay-day__v <?= e($class) ?>" aria-label="<?= e($label) ?>">
                        <?php if ($weekMet[$i]) : ?><?= icon('check') ?><?php endif; ?>
                        <?= $hrs !== null ? e(format_number($hrs, 0)) . ' h' : '' ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="field__hint">
            <?= $weekDone > 0 ? e(plural($weekDone, 'ayuno completo', 'ayunos completos')) . ' esta semana.' : 'Todavía ningún ayuno completo esta semana.' ?>
        </p>
    </section>

    <?php if ($history !== []) : ?>
        <details class="nd-fold">
            <summary>Los últimos <?= e((string) count($history)) ?></summary>
            <ul class="nd-list">
                <?php foreach ($history as $window) : ?>
                    <?php
                    $hours   = FastingWindow::elapsedHours($window);
                    $ongoing = $window['ended_at'] === null;
                    $met     = !$ongoing && FastingWindow::metGoal($window);
                    ?>
                    <li class="nd-list__row">
                        <span class="nd-list__main">
                            <span class="nd-list__t"><?= e(format_date(date('Y-m-d', (int) strtotime((string) $window['started_at'])))) ?></span>
                            <span class="nd-list__s">
                                <?= e(format_number($hours, 1)) ?> de <?= e(format_number((float) $window['target_hours'], 0)) ?> horas
                                · <?= $ongoing ? 'en marcha' : ($met ? 'cumplido' : 'sin llegar') ?>
                            </span>
                        </span>
                        <span class="nay-hist <?= $met ? 'is-met' : '' ?>" aria-hidden="true"><?= $ongoing ? icon('clock') : ($met ? icon('check') : icon('minus')) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
</div>

<script src="<?= e(asset('js/ayuno.js')) ?>" defer></script>

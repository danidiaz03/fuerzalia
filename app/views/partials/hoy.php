<?php
/**
 * «Hoy»: lo primero que se ve al abrir la aplicación (y arriba de /gym).
 *
 * Una sola cosa que hacer en una tarjeta tintada (el entreno que toca, el
 * que va a medias, la enhorabuena si ya está hecho o elegir rutina), las
 * fichas para cambiar de día debajo, y al lado (o debajo en el móvil) la
 * semana en cuadrados y los tres objetivos del día como anillos.
 *
 * Variables opcionales que pone el inicio:
 *   $hoyAside  HTML que va al final de la columna lateral («Apuntar rápido»)
 *   $hoyAfter  HTML que va debajo de la tarjeta, en la columna principal
 *   $hoyFirst  true si la cuenta aún no ha entrenado nunca
 *
 * @var array<string, mixed> $today   TodayService::forUser()
 * @var int                  $streak  días seguidos registrando algo
 */

$hoyWorkout = $today['workout'];
$hoyWeek    = $today['week'];
$hoyState   = (string) $hoyWorkout['state'];
$hoyRings   = $today['rings'] ?? [];
$hoyAside   = $hoyAside ?? '';
$hoyAfter   = $hoyAfter ?? '';
$hoyFirst   = $hoyFirst ?? false;
$hoyStreak  = (int) ($streak ?? 0);

// «Viernes 18» (y «de diciembre» a partir de tableta).
$hoyDays   = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$hoyMonths = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$hoyTs     = strtotime(today());
$hoyDay    = $hoyDays[(int) date('w', $hoyTs)];
$hoyDay    = mb_strtoupper(mb_substr($hoyDay, 0, 1)) . mb_substr($hoyDay, 1) . ' ' . date('j', $hoyTs);
$hoyMonth  = ' de ' . $hoyMonths[(int) date('n', $hoyTs)];

$hoyFirstName = trim((string) (preg_split('/\s+/u', trim((string) ($user['name'] ?? '')))[0] ?? ''));
$hoyWeekLeft  = max(0, (int) $hoyWeek['goal'] - (int) $hoyWeek['trained']);

// Ejercicios a la vista: hasta cuatro y «y N más».
$hoyItems = $hoyWorkout['items'] ?? [];
$hoyShown = array_slice($hoyItems, 0, 4);
$hoyMore  = count($hoyItems) - count($hoyShown);

// Anillo SVG: r = 26 → circunferencia 163,4.
$hoyCirc = 2 * M_PI * 26;
?>
<div class="hoy-layout<?= $hoyRings === [] && $hoyAside === '' ? ' hoy-layout--solo' : '' ?>">
<div class="hoy-layout__main">
<section class="hoy hoy--<?= e($hoyState) ?>" aria-labelledby="hoy-title" data-hoy>
    <div class="hoy__top">
        <p class="hoy__date"><?= e($hoyDay) ?><span class="hoy__date-month"><?= e($hoyMonth) ?></span></p>
        <?php if ($hoyStreak > 0 && $hoyState !== 'none') : ?>
            <p class="hoy__streak" title="Días seguidos registrando entrenos o comidas">
                <?= icon('flame') ?> Racha de <?= e(plural($hoyStreak, 'día', 'días')) ?>
            </p>
        <?php endif; ?>
    </div>

    <?php if ($hoyState === 'planned') : ?>
        <p class="hoy__kicker"><?= $hoyFirst ? 'Tu primer entreno' : 'Hoy toca' ?></p>
        <h2 id="hoy-title" class="hoy__title"><?= e($hoyWorkout['name']) ?></h2>
        <p class="hoy__meta">
            <?= e(plural(count($hoyWorkout['exercises']), 'ejercicio', 'ejercicios')) ?><?php if ($hoyWorkout['minutes'] !== null) : ?> · unos <?= e((string) $hoyWorkout['minutes']) ?> minutos<?php endif; ?>
        </p>
        <?php if ($hoyShown !== []) : ?>
            <ul class="hoy__list" aria-label="Ejercicios">
                <?php foreach ($hoyShown as $hoyItem) : ?>
                    <li class="hoy__ex">
                        <?= icon('dumbbell') ?>
                        <span class="hoy__ex-name"><?= e($hoyItem['name']) ?></span>
                        <span class="hoy__ex-scheme"><?= e((string) ($hoyItem['scheme'] ?? '')) ?></span>
                        <?php if (!empty($hoyItem['hint'])) : ?>
                            <span class="hoy__ex-hint"><?= e((string) $hoyItem['hint']) ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
                <?php if ($hoyMore > 0) : ?>
                    <li class="hoy__ex hoy__ex--more">y <?= e(plural($hoyMore, 'ejercicio más', 'ejercicios más')) ?></li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/gym/entrenar')) ?>" class="hoy__actions" id="hoy-start">
            <?= csrf_field() ?>
            <input type="hidden" name="session_date" value="<?= e(today()) ?>">
            <button type="submit" class="hoy__cta" name="routine_day_id" value="<?= e((string) $hoyWorkout['day_id']) ?>"><?= icon('play') ?> Empezar entreno</button>
        </form>

    <?php elseif ($hoyState === 'in_progress') : ?>
        <?php
        $hoyDone   = (int) $hoyWorkout['sets_done'];
        $hoyTarget = (int) $hoyWorkout['sets_target'];
        $hoyPct    = $hoyTarget > 0 ? min(100, $hoyDone / $hoyTarget * 100) : 0;
        ?>
        <p class="hoy__kicker"><?= icon('clock') ?> Entreno en marcha<?php if (($hoyWorkout['minutes'] ?? null) !== null) : ?> · <?= e((string) $hoyWorkout['minutes']) ?> min<?php endif; ?></p>
        <h2 id="hoy-title" class="hoy__title"><?= e($hoyWorkout['name']) ?></h2>
        <div class="hoy__count">
            <strong><?= e((string) $hoyDone) ?> de <?= e(plural($hoyTarget, 'serie', 'series')) ?></strong>
            <?php if ($hoyTarget > $hoyDone) : ?><span>quedan <?= e((string) ($hoyTarget - $hoyDone)) ?></span><?php endif; ?>
        </div>
        <div class="hoy__progress" role="img" aria-label="<?= e((string) $hoyDone) ?> de <?= e((string) $hoyTarget) ?> series hechas">
            <span style="width: <?= e((string) round($hoyPct, 1)) ?>%"></span>
        </div>
        <?php if (!empty($hoyWorkout['now'])) : ?>
            <p class="hoy__now">
                <span>Ahora toca</span>
                <strong><?= e($hoyWorkout['now']['name']) ?> · serie <?= e((string) $hoyWorkout['now']['set']) ?> de <?= e((string) $hoyWorkout['now']['of']) ?></strong>
            </p>
        <?php endif; ?>
        <div class="hoy__actions">
            <a class="hoy__cta" href="<?= e(url('/gym/entrenos/' . $hoyWorkout['session_id'])) ?>"><?= icon('play') ?> Seguir entrenando</a>
        </div>

    <?php elseif ($hoyState === 'done') : ?>
        <span class="hoy__done-mark" aria-hidden="true"><?= icon('check') ?></span>
        <h2 id="hoy-title" class="hoy__title hoy__title--done">¡Bien hecho<?= $hoyFirstName !== '' ? ', ' . e($hoyFirstName) : '' ?>!</h2>
        <p class="hoy__meta"><?= e($hoyWorkout['name']) ?> terminado</p>
        <dl class="hoy__stats">
            <?php if (($hoyWorkout['minutes'] ?? null) !== null) : ?>
                <div><dt>duración</dt><dd><?= e((string) $hoyWorkout['minutes']) ?> min</dd></div>
            <?php endif; ?>
            <div><dt><?= (int) $hoyWorkout['sets_done'] === 1 ? 'serie' : 'series' ?></dt><dd><?= e((string) (int) $hoyWorkout['sets_done']) ?></dd></div>
            <div><dt><?= (int) ($hoyWorkout['records'] ?? 0) === 1 ? 'récord nuevo' : 'récords nuevos' ?></dt><dd><?= e((string) (int) ($hoyWorkout['records'] ?? 0)) ?></dd></div>
        </dl>
        <?php if (!empty($hoyWorkout['best_record'])) : ?>
            <p class="hoy__record"><?= icon('trophy') ?> <?= e((string) $hoyWorkout['best_record']) ?></p>
        <?php elseif (!empty($hoyWorkout['next_name'])) : ?>
            <p class="hoy__record hoy__record--next"><?= icon('calendar') ?> La próxima vez: <?= e((string) $hoyWorkout['next_name']) ?></p>
        <?php endif; ?>
        <div class="hoy__actions">
            <a class="hoy__cta" href="<?= e(url('/nutricion')) ?>"><?= icon('utensils') ?> Apuntar lo que comes</a>
            <a class="hoy__alt" href="<?= e(url('/gym/entrenos/' . $hoyWorkout['session_id'] . '/resumen')) ?>">Ver el resumen del entreno</a>
        </div>

    <?php else : ?>
        <?php $hoyTemplate = RoutineTemplateService::TEMPLATES['fullbody3'] ?? null; ?>
        <h2 id="hoy-title" class="hoy__title hoy__title--done">Elige tu rutina</h2>
        <p class="hoy__lead">Con una rutina, cada día te diremos qué toca y con cuántos kilos. Puedes cambiarla cuando quieras.</p>
        <?php if ($hoyTemplate !== null) : ?>
            <form method="post" action="<?= e(url('/gym/biblioteca/plantillas/fullbody3')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="hoy__pick">
                    <span class="hoy__pick-text">
                        <span>Para empezar te va bien</span>
                        <strong><?= e(preg_replace('/\s*·.*$/u', '', (string) $hoyTemplate['name'])) ?> · <?= e((string) $hoyTemplate['days_label']) ?></strong>
                    </span>
                    <?= icon('chevron-right') ?>
                </button>
            </form>
        <?php endif; ?>
        <div class="hoy__actions">
            <a class="hoy__cta" href="<?= e(url('/gym/biblioteca')) ?>"><?= icon('book') ?> Elegir mi rutina</a>
            <a class="hoy__alt" href="<?= e(url('/gym/entrenar')) ?>">Hoy, entreno libre</a>
        </div>
    <?php endif; ?>
</section>

<?php if ($hoyState === 'planned') : ?>
    <?php // Si hoy apetece otro día de la rutina, se empieza de un toque (mismo POST). ?>
    <section class="hoy-swap" aria-labelledby="hoy-swap-title">
        <p class="hoy-swap__label" id="hoy-swap-title">¿Hoy prefieres otro?</p>
        <div class="hoy-swap__list">
            <?php foreach ($hoyWorkout['other_days'] ?? [] as $hoyOther) : ?>
                <button type="submit" form="hoy-start" class="hoy-swap__chip" name="routine_day_id" value="<?= e((string) $hoyOther['id']) ?>"
                        aria-label="Empezar <?= e($hoyOther['name']) ?>"><?= e($hoyOther['name']) ?></button>
            <?php endforeach; ?>
            <button type="submit" form="hoy-start" class="hoy-swap__chip" name="routine_day_id" value="0"><?= icon('plus') ?> Libre</button>
            <a class="hoy-swap__chip" href="<?= e(url('/gym/entrenar')) ?>">Otra rutina o fecha</a>
        </div>
    </section>
<?php endif; ?>
<?= $hoyAfter ?>
</div>

<div class="hoy-layout__side">
    <section class="hoy-week" aria-labelledby="hoy-week-title">
        <h2 class="sr-only" id="hoy-week-title">Tu semana</h2>
        <ol class="hoy-week__days">
            <?php foreach ($hoyWeek['days'] as $hoyWeekDay) : ?>
                <?php
                $hoyDayClass = 'hoy-week__day'
                    . ($hoyWeekDay['trained'] ? ' is-trained' : '')
                    . ($hoyWeekDay['today'] ? ' is-today' : '')
                    . ($hoyWeekDay['future'] ? ' is-future' : '');
                $hoyDayLabel = format_date((string) $hoyWeekDay['date'])
                    . ($hoyWeekDay['today'] ? ' (hoy)' : '')
                    . ($hoyWeekDay['trained'] ? ': entrenaste' : ($hoyWeekDay['ate'] ? ': apuntaste comida' : ''));
                ?>
                <li class="<?= e($hoyDayClass) ?>" aria-label="<?= e($hoyDayLabel) ?>"<?= $hoyWeekDay['today'] ? ' aria-current="date"' : '' ?>>
                    <span aria-hidden="true"><?= e($hoyWeekDay['letter']) ?></span>
                    <?php if ($hoyWeekDay['trained']) : ?><?= icon('check') ?><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
        <p class="hoy-week__note">
            <?php if ($hoyState === 'none' && (int) $hoyWeek['trained'] === 0) : ?>
                Cuando elijas rutina, aquí verás qué días te tocan.
            <?php elseif ($hoyWeekLeft === 0) : ?>
                <?= icon('check') ?> ¡Semana cumplida! <?= e((string) $hoyWeek['trained']) ?> de <?= e(plural((int) $hoyWeek['goal'], 'entreno', 'entrenos')) ?>.
            <?php elseif ((int) $hoyWeek['trained'] === 0) : ?>
                Tu objetivo: <strong><?= e(plural((int) $hoyWeek['goal'], 'entreno', 'entrenos')) ?></strong> esta semana.
            <?php else : ?>
                Te <?= $hoyWeekLeft === 1 ? 'falta' : 'faltan' ?> <strong><?= e(plural($hoyWeekLeft, 'entreno', 'entrenos')) ?></strong> para cumplir la semana.
            <?php endif; ?>
        </p>
    </section>

    <?php if ($hoyRings !== []) : ?>
        <ul class="hoy-rings" aria-label="Tu día">
            <?php foreach ($hoyRings as $hoyRing) : ?>
                <?php
                $hoyRingHref = match ($hoyRing['key']) {
                    'entreno' => url('/gym'),
                    'comida'  => url('/nutricion'),
                    default   => '#agua',
                };
                $hoyRingFull = $hoyRing['pct'] >= 100;
                $hoyRingDash = round($hoyCirc * min(100, max(0, (float) $hoyRing['pct'])) / 100, 1);
                ?>
                <li>
                    <a class="hoy-ring hoy-ring--<?= e($hoyRing['key']) ?><?= $hoyRingFull ? ' is-full' : '' ?>" href="<?= e($hoyRingHref) ?>">
                        <span class="hoy-ring__circle">
                            <svg viewBox="0 0 64 64" role="img" aria-label="<?= e((string) ($hoyRing['aria'] ?? $hoyRing['label'] . ': ' . $hoyRing['value'])) ?>">
                                <circle class="hoy-ring__track" cx="32" cy="32" r="26"/>
                                <?php if ($hoyRingDash > 0) : ?>
                                    <circle class="hoy-ring__fill" cx="32" cy="32" r="26" transform="rotate(-90 32 32)"
                                            style="stroke-dasharray: <?= e((string) $hoyRingDash) ?> <?= e((string) round($hoyCirc, 1)) ?>"/>
                                <?php endif; ?>
                            </svg>
                            <?php if ($hoyRingFull) : ?><?= icon('check') ?><?php endif; ?>
                        </span>
                        <span class="hoy-ring__label"><?= e($hoyRing['label']) ?></span>
                        <span class="hoy-ring__value"><?= e($hoyRing['value']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?= $hoyAside ?>
</div>
</div>

<?php
/**
 * «Hoy»: lo primero que se ve al abrir la aplicación.
 *
 * Una sola cosa que hacer (el entreno que toca, el que va a medias o la
 * enhorabuena si ya está hecho), la semana de un vistazo y los tres
 * objetivos del día como anillos que se van llenando.
 *
 * @var array<string, mixed> $today   TodayService::forUser()
 * @var int                  $streak  días seguidos registrando algo
 */

$hoyWorkout = $today['workout'];
$hoyWeek    = $today['week'];
$hoyState   = (string) $hoyWorkout['state'];

// «Sentadilla, press de banca, remo y 2 más»
$hoyExerciseLine = '';
if ($hoyState === 'planned' && !empty($hoyWorkout['exercises'])) {
    $hoyNames = array_map(static fn (string $n): string => mb_strtolower(mb_substr($n, 0, 1)) . mb_substr($n, 1), $hoyWorkout['exercises']);
    $hoyNames[0] = mb_strtoupper(mb_substr($hoyNames[0], 0, 1)) . mb_substr($hoyNames[0], 1);
    $hoyShown = array_slice($hoyNames, 0, 3);
    $hoyRest  = count($hoyNames) - count($hoyShown);
    $hoyExerciseLine = implode(', ', $hoyShown) . ($hoyRest > 0 ? ' y ' . $hoyRest . ' más' : '');
}

$hoyWeekLeft = max(0, (int) $hoyWeek['goal'] - (int) $hoyWeek['trained']);
?>
<section class="hoy hoy--<?= e($hoyState) ?>" aria-labelledby="hoy-title" data-hoy>
    <div class="hoy__top">
        <?php $hoyDate = format_date_long(today()); ?>
        <p class="hoy__date"><?= e(mb_strtoupper(mb_substr($hoyDate, 0, 1)) . mb_substr($hoyDate, 1)) ?></p>
        <?php if ($streak > 0) : ?>
            <span class="hoy__streak" title="Días seguidos registrando entrenos o comidas">
                <?= icon('flame') ?> <?= e(plural($streak, 'día', 'días')) ?>
            </span>
        <?php endif; ?>
    </div>

    <div class="hoy__main">
        <?php if ($hoyState === 'planned') : ?>
            <p class="hoy__kicker">Hoy toca</p>
            <h2 id="hoy-title" class="hoy__title"><?= e($hoyWorkout['name']) ?></h2>
            <p class="hoy__meta">
                <?= e(plural(count($hoyWorkout['exercises']), 'ejercicio', 'ejercicios')) ?>
                <?php if ($hoyWorkout['minutes'] !== null) : ?> · unos <?= e((string) $hoyWorkout['minutes']) ?> min<?php endif; ?>
            </p>
            <?php if ($hoyExerciseLine !== '') : ?>
                <p class="hoy__list"><?= e($hoyExerciseLine) ?></p>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/gym/entrenar')) ?>" class="hoy__actions">
                <?= csrf_field() ?>
                <input type="hidden" name="session_date" value="<?= e(today()) ?>">
                <button type="submit" class="hoy__cta" name="routine_day_id" value="<?= e((string) $hoyWorkout['day_id']) ?>"><?= icon('play') ?> Empezar entreno</button>
                <?php // Si hoy apetece otro día de la rutina, se cambia de un toque. ?>
                <div class="hoy__swap">
                    <p class="hoy__swap-label">¿Hoy prefieres otro?</p>
                    <div class="hoy__swap-list">
                        <?php foreach ($hoyWorkout['other_days'] ?? [] as $hoyOther) : ?>
                            <button type="submit" class="hoy__chip" name="routine_day_id" value="<?= e((string) $hoyOther['id']) ?>"
                                    aria-label="Empezar <?= e($hoyOther['name']) ?>"><?= e($hoyOther['name']) ?></button>
                        <?php endforeach; ?>
                        <button type="submit" class="hoy__chip" name="routine_day_id" value="0"><?= icon('plus') ?> Libre</button>
                        <a class="hoy__chip hoy__chip--ghost" href="<?= e(url('/gym/entrenar')) ?>">Otra rutina o fecha</a>
                    </div>
                </div>
            </form>

        <?php elseif ($hoyState === 'in_progress') : ?>
            <?php $hoyPct = $hoyWorkout['sets_target'] > 0 ? min(100, $hoyWorkout['sets_done'] / $hoyWorkout['sets_target'] * 100) : 0; ?>
            <p class="hoy__kicker">Entreno en marcha</p>
            <h2 id="hoy-title" class="hoy__title"><?= e($hoyWorkout['name']) ?></h2>
            <div class="hoy__progress" role="img"
                 aria-label="<?= e((string) $hoyWorkout['sets_done']) ?> de <?= e((string) $hoyWorkout['sets_target']) ?> series">
                <span style="width: <?= e((string) round($hoyPct, 1)) ?>%"></span>
            </div>
            <p class="hoy__meta">
                <?= e((string) $hoyWorkout['sets_done']) ?> de <?= e(plural((int) $hoyWorkout['sets_target'], 'serie', 'series')) ?>
                <?php if (($hoyWorkout['exercises_total'] ?? 0) > 0) : ?>
                    · <?= e((string) $hoyWorkout['exercises_done']) ?> de <?= e(plural((int) $hoyWorkout['exercises_total'], 'ejercicio', 'ejercicios')) ?>
                <?php endif; ?>
            </p>
            <div class="hoy__actions">
                <a class="hoy__cta" href="<?= e(url('/gym/entrenos/' . $hoyWorkout['session_id'])) ?>"><?= icon('play') ?> Seguir entrenando</a>
            </div>

        <?php elseif ($hoyState === 'done') : ?>
            <p class="hoy__kicker"><?= icon('check-circle') ?> Entreno hecho</p>
            <h2 id="hoy-title" class="hoy__title">¡Bien hecho!</h2>
            <p class="hoy__meta">
                <?= e($hoyWorkout['name']) ?> · <?= e(plural((int) $hoyWorkout['sets_done'], 'serie', 'series')) ?>.
                <?php if (!empty($hoyWorkout['next_name'])) : ?>La próxima vez: <?= e($hoyWorkout['next_name']) ?>.<?php endif; ?>
            </p>
            <div class="hoy__actions">
                <a class="hoy__cta hoy__cta--soft" href="<?= e(url('/nutricion')) ?>"><?= icon('utensils') ?> Apuntar lo que comes</a>
                <a class="hoy__alt" href="<?= e(url('/gym/entrenos/' . $hoyWorkout['session_id'] . '/resumen')) ?>">Ver el resumen</a>
            </div>

        <?php else : ?>
            <p class="hoy__kicker">Empieza aquí</p>
            <h2 id="hoy-title" class="hoy__title">Elige tu rutina</h2>
            <p class="hoy__meta">Hay rutinas listas para empezar: eliges una y cada día te decimos qué toca.</p>
            <div class="hoy__actions">
                <a class="hoy__cta" href="<?= e(url('/gym/biblioteca')) ?>"><?= icon('book') ?> Ver rutinas</a>
                <a class="hoy__alt" href="<?= e(url('/gym/entrenar')) ?>">Entrenar sin rutina</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="hoy__week">
        <div class="hoy__week-head">
            <span>Esta semana</span>
            <strong>
                <?= e((string) $hoyWeek['trained']) ?> de <?= e(plural((int) $hoyWeek['goal'], 'entreno', 'entrenos')) ?>
            </strong>
        </div>
        <ol class="week-strip" aria-label="Días entrenados esta semana">
            <?php foreach ($hoyWeek['days'] as $hoyDay) : ?>
                <?php
                $hoyDayClass = 'week-strip__day'
                    . ($hoyDay['trained'] ? ' is-trained' : '')
                    . ($hoyDay['ate'] ? ' is-logged' : '')
                    . ($hoyDay['today'] ? ' is-today' : '')
                    . ($hoyDay['future'] ? ' is-future' : '');
                $hoyDayLabel = format_date((string) $hoyDay['date'])
                    . ($hoyDay['trained'] ? ': entrenaste' : ($hoyDay['ate'] ? ': apuntaste comida' : ''));
                ?>
                <li class="<?= e($hoyDayClass) ?>" aria-label="<?= e($hoyDayLabel) ?>">
                    <span class="week-strip__letter" aria-hidden="true"><?= e($hoyDay['letter']) ?></span>
                    <span class="week-strip__dot" aria-hidden="true"><?= $hoyDay['trained'] ? icon('check') : '' ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
        <p class="hoy__week-note">
            <?php if ($hoyWeekLeft === 0) : ?>
                Objetivo de la semana cumplido. Lo que hagas ahora es extra.
            <?php elseif ((int) $hoyWeek['trained'] === 0) : ?>
                Tu objetivo: <?= e(plural((int) $hoyWeek['goal'], 'entreno', 'entrenos')) ?> esta semana.
            <?php else : ?>
                Te <?= $hoyWeekLeft === 1 ? 'falta' : 'faltan' ?> <?= e(plural($hoyWeekLeft, 'entreno', 'entrenos')) ?> para cumplir la semana.
            <?php endif; ?>
        </p>
    </div>

    <?php if ($today['rings'] !== []) : ?>
    <ul class="day-rings" aria-label="Objetivos de hoy">
        <?php foreach ($today['rings'] as $hoyRing) : ?>
            <?php
            $hoyRingHref = match ($hoyRing['key']) {
                'entreno' => $hoyState === 'in_progress' || $hoyState === 'done'
                    ? url('/gym/entrenos/' . $hoyWorkout['session_id'])
                    : url('/gym/entrenar'),
                'comida'  => url('/nutricion'),
                default   => '#agua',
            };
            ?>
            <li>
                <a class="day-ring day-ring--<?= e($hoyRing['key']) ?><?= $hoyRing['pct'] >= 100 ? ' is-full' : '' ?>"
                   href="<?= e($hoyRingHref) ?>"
                   style="--pct: <?= e((string) $hoyRing['pct']) ?>">
                    <span class="day-ring__circle" aria-hidden="true">
                        <?= $hoyRing['pct'] >= 100 ? icon('check') : '<span>' . e((string) (int) round($hoyRing['pct'])) . '%</span>' ?>
                    </span>
                    <span class="day-ring__label"><?= e($hoyRing['label']) ?></span>
                    <span class="day-ring__value"><?= e($hoyRing['value']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

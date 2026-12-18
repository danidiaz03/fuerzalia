<?php
/**
 * Diario de comidas de un día (rediseño «Patio»).
 *
 * Móvil: cabecera «Comida», accesos a lo secundario, la semana en una tira
 * con anillos, el resumen del día, lo que sueles tomar, las cuatro comidas,
 * el agua y tres accesos (repetir un menú, cafeína y alcohol).
 * Escritorio (≥ 900 px): un lateral de 400 px con el resumen, el agua y los
 * accesos, y las comidas en una cuadrícula 2 × 2.
 *
 * Todo lo que se abre (añadir, editar una entrada, guardar como plantilla,
 * fibra y sal, repetir un menú, bebidas) es un <details class="sheet">: en
 * el móvil sube como hoja desde abajo y en escritorio sale centrado. Sin
 * JavaScript se despliega en su sitio y los formularios funcionan igual.
 *
 * @var string $date
 * @var string $previousDate
 * @var string $nextDate
 * @var bool   $isToday
 * @var array<string, array{label:string, entries:array, totals:array}> $meals
 * @var array<string, float> $totals
 * @var array<string, int>   $targets
 * @var bool   $profileReady
 * @var array<int, array<string, mixed>> $frequentFoods
 * @var array<int, array<string, mixed>> $recipes
 * @var array<int, array<string, mixed>> $templates plantillas de comidas (MealTemplate::listForUser)
 * @var array<int, array{text:string, tone:string}> $advice avisos suaves de micronutrientes
 * @var string|null $suggestedMeal comida que toca a esta hora (null en un día pasado)
 * @var array<int, array<string, mixed>> $suggestions lo que sueles tomar en esa comida
 * @var array{ml:int, goal:int, percent:float, has_entries:bool} $water
 * @var bool $waterEditable
 * @var array{days: array<int, array<string, mixed>>, prevWeek: string, nextWeek: ?string} $dayStrip
 * @var array<int, array{date:string, kcal:int}> $recentDays
 */

$diaryUrl = static fn (string $day): string => url('/nutricion') . '?fecha=' . $day;
$weekdays = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$months   = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
             'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
// «Hoy, viernes 18», «Ayer, jueves 17» o «Lunes 14 de diciembre».
$dayName = static function (string $day) use ($weekdays, $months): string {
    $ts   = (int) strtotime($day);
    $base = $weekdays[(int) date('w', $ts)] . ' ' . date('j', $ts);

    if ($day === today()) {
        return 'Hoy, ' . $base;
    }
    if ($day === date('Y-m-d', strtotime('-1 day'))) {
        return 'Ayer, ' . $base;
    }

    return ucfirst($base) . ' de ' . $months[(int) date('n', $ts)];
};

// Objetivo del día: el del perfil o, con presupuesto semanal, el que toca hoy.
$barTotals  = $totals;
$barTargets = $targets;
if (($budget ?? null) !== null) {
    $barTargets['kcal'] = (int) $budget['day_target'];
}
$kcalEaten  = (float) $totals['kcal'];
$kcalTarget = (float) $barTargets['kcal'];
$kcalLeft   = $kcalTarget - $kcalEaten;
$ringC      = 2 * M_PI * 27;
$ringFill   = $kcalTarget > 0 ? min(1, $kcalEaten / $kcalTarget) : ($kcalEaten > 0 ? 1 : 0);

// Comida que toca ahora (o la merienda en un día pasado): a ella va la lupa.
$addMeal = $suggestedMeal ?? 'snack';

// «Sueles cenar», «Sueles desayunar»…
$usualTitle = [
    'breakfast' => 'Sueles desayunar',
    'lunch'     => 'Sueles comer',
    'dinner'    => 'Sueles cenar',
    'snack'     => 'Sueles picar',
];

// Fibra, azúcares, sal y grasa saturada frente a las referencias generales.
$microSatMax = ($kcalTarget > 0 ? $kcalTarget : max(2000.0, $kcalEaten)) * NutrientAdvice::THRESHOLDS['saturated_pct'] / 100 / 9;
$microRows   = [
    ['name' => 'Fibra',          'value' => (float) $totals['fiber_g'],         'ref' => NutrientAdvice::THRESHOLDS['fiber_g'], 'min' => true,  'dec' => 0],
    ['name' => 'Azúcares',       'value' => (float) $totals['sugar_g'],         'ref' => NutrientAdvice::THRESHOLDS['sugar_g'], 'min' => false, 'dec' => 0],
    ['name' => 'Sal',            'value' => (float) $totals['salt_g'],          'ref' => NutrientAdvice::THRESHOLDS['salt_g'],  'min' => false, 'dec' => 1],
    ['name' => 'Grasa saturada', 'value' => (float) $totals['saturated_fat_g'], 'ref' => round($microSatMax),                     'min' => false, 'dec' => 0],
];
$microMissing = NutrientAdvice::missingCount($totals);

$mealOptions = MealEntry::MEAL_TYPES;
?>
<div class="nd" data-diary>

<?php /* ================= Lateral (en el móvil, arriba) ================= */ ?>
<div class="nd__side">

    <header class="nd-head">
        <div class="nd-head__row">
            <h1 class="page-title nd-head__title">Comida</h1>
            <form method="get" action="<?= e(url('/nutricion')) ?>" class="nd-picker day-strip__picker" data-date-picker>
                <label class="nd-sq nd-sq--sf" for="fecha" title="Ir a otra fecha">
                    <?= icon('calendar') ?><span class="sr-only">Ir a otra fecha</span>
                </label>
                <input type="date" id="fecha" name="fecha" value="<?= e($date) ?>"
                       max="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>" data-autosubmit>
                <button type="submit" class="btn btn--secondary btn--sm" data-autosubmit-button>Ir</button>
            </form>
            <a class="nd-sq" href="<?= e(url('/nutricion/alimentos')) ?>" data-open-add="<?= e($addMeal) ?>"
               aria-label="Buscar un alimento" title="Buscar un alimento"><?= icon('search') ?></a>
        </div>
        <div class="nd-head__day">
            <a class="nd-sq nd-sq--sf nd-head__arrow" href="<?= e($diaryUrl($previousDate)) ?>" aria-label="Día anterior"><?= icon('chevron-left') ?></a>
            <p class="nd-head__date"><?= e($dayName($date)) ?></p>
            <?php if ($nextDate <= date('Y-m-d', strtotime('+7 days'))) : ?>
                <a class="nd-sq nd-sq--sf nd-head__arrow" href="<?= e($diaryUrl($nextDate)) ?>" aria-label="Día siguiente"><?= icon('chevron-right') ?></a>
            <?php endif; ?>
            <?php if (!$isToday) : ?>
                <a class="btn btn--secondary btn--sm nd-head__today" href="<?= e(url('/nutricion')) ?>">Ir a hoy</a>
            <?php endif; ?>
        </div>
    </header>

    <?php // Lo secundario, en una fila que se desliza en el móvil. ?>
    <nav class="nd-more subnav" aria-label="Más de comida">
        <a href="<?= e(url('/nutricion/plan-semanal')) ?>">Plan semanal</a>
        <a href="<?= e(url('/nutricion/semana')) ?>">Semana</a>
        <a href="<?= e(url('/nutricion/alimentos')) ?>">Alimentos</a>
        <a href="<?= e(url('/nutricion/recetas')) ?>">Recetas</a>
        <a href="<?= e(url('/nutricion/plantillas')) ?>">Plantillas</a>
        <a href="<?= e(url('/nutricion/ayuno')) ?>">Ayuno</a>
    </nav>

    <?php // La semana: siete días con el anillo de lo comido. Deslizar de lado
          // cambia de día (gestos.js) y el calendario lleva a cualquier fecha. ?>
    <nav class="nd-week" aria-label="Días de la semana" data-swipe-nav
         data-swipe-prev="<?= e($diaryUrl($previousDate)) ?>"
         data-swipe-next="<?= e($diaryUrl($nextDate)) ?>">
        <ol class="nd-week__days">
            <?php foreach ($dayStrip['days'] as $stripDay) : ?>
                <?php
                $stripPct   = max(0, min(100, (int) $stripDay['pct']));
                $stripC     = 2 * M_PI * 26;
                $stripEmpty = (int) $stripDay['kcal'] <= 0;
                $stripLabel = $weekdays[(int) date('w', (int) strtotime((string) $stripDay['date']))] . ' ' . $stripDay['number']
                    . ($stripEmpty ? ', sin comidas' : ', ' . format_number((float) $stripDay['kcal'], 0) . ' kcal');
                $stripClass = 'nd-day' . ($stripDay['selected'] ? ' is-selected' : '')
                    . ($stripDay['today'] ? ' is-today' : '') . ($stripEmpty ? ' is-empty' : '');
                $stripRing  = '<svg class="nd-day__ring" viewBox="0 0 64 64" aria-hidden="true">'
                    . '<circle class="nd-day__track" cx="32" cy="32" r="26"/>'
                    . ($stripEmpty ? '' : '<circle class="nd-day__fill" cx="32" cy="32" r="26" stroke-dasharray="'
                        . round($stripC * $stripPct / 100, 1) . ' ' . round($stripC, 1) . '" transform="rotate(-90 32 32)"/>')
                    . '</svg>';
                ?>
                <li>
                    <?php if ($stripDay['disabled']) : ?>
                        <span class="<?= e($stripClass) ?> is-disabled" aria-hidden="true">
                            <span class="nd-day__l"><?= e($stripDay['letter']) ?></span><?= $stripRing ?><span class="nd-day__n"><?= e((string) $stripDay['number']) ?></span>
                        </span>
                    <?php else : ?>
                        <a class="<?= e($stripClass) ?>" href="<?= e($diaryUrl((string) $stripDay['date'])) ?>"
                           aria-label="<?= e($stripLabel) ?>"<?= $stripDay['selected'] ? ' aria-current="date"' : '' ?>>
                            <span class="nd-day__l" aria-hidden="true"><?= e($stripDay['letter']) ?></span><?= $stripRing ?><span class="nd-day__n" aria-hidden="true"><?= e((string) $stripDay['number']) ?></span>
                        </a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
        <p class="day-nav__hint">Toca un día o desliza de lado para cambiar.</p>
    </nav>

    <?php if (!$profileReady) : ?>
        <div class="alert alert--warning">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <span>
                No tienes calorías objetivo calculadas, así que no puedo mostrarte el progreso.
                <a href="<?= e(url('/perfil')) ?>">Completa tu perfil</a>.
            </span>
        </div>
    <?php endif; ?>

    <?php /* ---------------- Resumen del día ---------------- */ ?>
    <section class="nd-sum" aria-label="Resumen del día">
        <div class="nd-sum__top">
            <div class="nd-ring">
                <svg viewBox="0 0 64 64" role="img"
                     aria-label="<?= e(format_number($kcalEaten, 0)) ?><?= $kcalTarget > 0 ? ' de ' . e(format_number($kcalTarget, 0)) : '' ?> kcal">
                    <circle class="nd-ring__track" cx="32" cy="32" r="27"/>
                    <?php if ($ringFill > 0) : ?>
                        <circle class="nd-ring__fill<?= $kcalLeft < 0 && $kcalTarget > 0 ? ' is-over' : '' ?>" cx="32" cy="32" r="27"
                                stroke-dasharray="<?= e(round($ringC * $ringFill, 1) . ' ' . round($ringC, 1)) ?>"
                                style="--ring-c: <?= e((string) round($ringC, 1)) ?>"
                                transform="rotate(-90 32 32)"/>
                    <?php endif; ?>
                </svg>
                <span class="nd-ring__in">
                    <?php if ($kcalTarget > 0) : ?>
                        <strong data-count-up><?= e(format_number(abs($kcalLeft), 0)) ?></strong>
                        <span><?= $kcalLeft >= 0 ? 'quedan' : 'de más' ?></span>
                    <?php else : ?>
                        <strong><?= icon('flame') ?></strong>
                    <?php endif; ?>
                </span>
            </div>
            <div class="nd-sum__eaten">
                <span>Has comido</span>
                <strong data-count-up><?= e(format_number($kcalEaten, 0)) ?></strong>
                <span><?= $kcalTarget > 0 ? 'de ' . e(format_number($kcalTarget, 0)) . ' kcal' : 'kcal' ?></span>
            </div>
        </div>

        <?php
        $macroBarsSkipKcal = true;
        $macroBarsHideLeft = true;
        require VIEWS_PATH . '/partials/macro-bars.php';
        ?>

        <?php foreach ($advice as $microNote) : ?>
            <p class="nd-tip nd-tip--<?= e($microNote['tone']) ?>">
                <?php if ($microNote['tone'] === 'over') : ?>
                    <?= icon('alert') ?>
                <?php else : ?>
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19c0-8 5-13 14-14-1 9-6 14-14 14zM5 19l7-7"/></svg>
                <?php endif; ?>
                <span><?= e($microNote['text']) ?></span>
            </p>
        <?php endforeach; ?>

        <?php if (($budget ?? null) !== null) : ?>
            <?php // La frase a la vista; el cálculo, plegado para quien lo quiera. ?>
            <details class="nd-budget">
                <summary>
                    <?= icon('target') ?>
                    <span><?= e($budget['sentence']) ?></span>
                    <span class="nd-budget__why">¿Por qué?</span>
                </summary>
                <p>
                    Cuentas las calorías por semana, no por día: tienes <?= e(format_number((float) $budget['budget'], 0)) ?> kcal
                    de lunes a domingo. Hoy te tocan <?= e(format_number((float) $budget['day_target'], 0)) ?> kcal
                    <?php if ($budget['adjusted']) : ?>(en vez de <?= e(format_number((float) $budget['base_target'], 0)) ?>,
                        por lo que comiste los días anteriores)<?php endif; ?>.
                    <a href="<?= e(url('/perfil')) ?>#objetivo-semanal">Cambiar</a>
                </p>
            </details>
        <?php endif; ?>

        <?php if ((int) $totals['entries'] > 0) : ?>
            <details class="sheet nd-sheet nd-micros">
                <summary class="sheet__trigger nd-sum__more">
                    Fibra, azúcares, sal y grasa saturada <?= icon('chevron-down') ?>
                </summary>
                <div class="sheet__panel" role="dialog" aria-label="Fibra, azúcares, sal y grasa saturada">
                    <div class="sheet__head nd-sheet__head">
                        <span class="nd-sheet__titles">
                            <span class="nd-sheet__kicker"><?= e($isToday ? 'Hoy' : $dayName($date)) ?></span>
                            <h2 class="sheet__title">Fibra, azúcares y sal</h2>
                        </span>
                        <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                    </div>
                    <div class="nd-micro-list">
                        <?php foreach ($microRows as $micro) : ?>
                            <?php
                            $microPct  = $micro['ref'] > 0 ? min(100, $micro['value'] / $micro['ref'] * 100) : 0;
                            $microBad  = $micro['min'] ? $micro['value'] < $micro['ref'] : $micro['value'] > $micro['ref'];
                            $microText = $micro['min']
                                ? ($microBad ? 'Vas corto: fruta, verdura, legumbre o integrales suman rápido.' : 'Bien: ya llegas a la referencia.')
                                : ($microBad ? 'Por encima de la referencia general.' : 'Bien, sin pasarte.');
                            ?>
                            <div class="nd-micro">
                                <div class="nd-micro__head">
                                    <span class="nd-micro__name"><?= e($micro['name']) ?></span>
                                    <span class="nd-micro__val"><?= e(format_number($micro['value'], $micro['dec'])) ?> de <?= e(format_number((float) $micro['ref'], $micro['dec'])) ?> g</span>
                                </div>
                                <span class="bar" role="img"
                                      aria-label="<?= e($micro['name']) ?>: <?= e(format_number($micro['value'], $micro['dec'])) ?> de <?= e(format_number((float) $micro['ref'], $micro['dec'])) ?> gramos<?= $micro['min'] ? '' : ' como máximo' ?>">
                                    <span class="bar__fill<?= $microBad && !$micro['min'] ? ' is-over' : '' ?>" style="width: <?= e((string) round($microPct, 1)) ?>%"></span>
                                </span>
                                <span class="nd-micro__note<?= $microBad ? ' is-bad' : ' is-ok' ?>">
                                    <?= $microBad ? icon('alert') : icon('check') ?> <?= e($microText) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($microMissing > 0) : ?>
                        <p class="field__hint">
                            <?= e(plural($microMissing, 'entrada no trae', 'entradas no traen')) ?> estos datos,
                            así que la suma se queda corta.
                        </p>
                    <?php endif; ?>
                    <p class="field__hint">
                        Referencias generales de la OMS y la EFSA para una persona adulta sana
                        (fibra 25 g, azúcares menos de 50 g, sal menos de 5 g y grasa saturada por debajo del 10 % de las calorías).
                        No es consejo médico ni nutricional.
                    </p>
                </div>
            </details>
        <?php endif; ?>
    </section>

    <?php // El agua, en el lateral de escritorio; en el móvil va tras las comidas. ?>
    <div class="nd__water">
        <?php require VIEWS_PATH . '/partials/water-card.php'; ?>
    </div>

    <?php /* ---------------- Repetir un menú, cafeína y alcohol ---------------- */ ?>
    <div class="nd-tiles">
        <details class="sheet nd-sheet nd-tile">
            <summary class="sheet__trigger nd-tile__btn"><?= icon('repeat') ?><span>Repetir un menú</span></summary>
            <div class="sheet__panel" role="dialog" aria-label="Copiar las comidas de otro día">
                <div class="sheet__head nd-sheet__head">
                    <span class="nd-sheet__titles">
                        <span class="nd-sheet__kicker">Repetir un menú</span>
                        <h2 class="sheet__title">Copiar las comidas de otro día</h2>
                    </span>
                    <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                </div>
                <form method="post" action="<?= e(url('/nutricion/copiar')) ?>" class="nd-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                    <fieldset class="nd-fieldset">
                        <legend class="nd-label">¿De qué día?</legend>
                        <div class="nd-options">
                            <?php foreach ($recentDays as $i => $recent) : ?>
                                <label class="nd-option">
                                    <input type="radio" name="from_date" value="<?= e($recent['date']) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                                    <span class="nd-option__t"><?= e($dayName($recent['date'])) ?></span>
                                    <span class="nd-option__s"><?= $recent['kcal'] > 0 ? e(format_number((float) $recent['kcal'], 0)) . ' kcal' : 'sin comidas' ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <?php // Solo con JavaScript: el campo toma el nombre al elegir una fecha. ?>
                    <details class="nd-fold" data-copy-other-wrap hidden>
                        <summary>Otro día</summary>
                        <div class="field">
                            <label for="from_date_other">Copiar todas las comidas de este día</label>
                            <input type="date" id="from_date_other" max="<?= e(today()) ?>" data-copy-other>
                        </div>
                    </details>
                    <p class="field__hint">Se copian todas las comidas de ese día a <?= e(mb_strtolower($dayName($date))) ?>.</p>
                    <button type="submit" class="btn btn--primary btn--block">Copiar a <?= e(mb_strtolower($dayName($date))) ?></button>
                </form>
            </div>
        </details>

        <?php foreach (['caffeine' => 'Cafeína', 'alcohol' => 'Alcohol'] as $stimKind => $stimTitle) : ?>
            <?php $stimPresets = $stimKind === 'caffeine' ? StimulantLog::CAFFEINE_PRESETS : StimulantLog::ALCOHOL_PRESETS; ?>
            <details class="sheet nd-sheet nd-tile" id="<?= $stimKind === 'caffeine' ? 'estimulantes' : 'alcohol' ?>">
                <summary class="sheet__trigger nd-tile__btn">
                    <?php if ($stimKind === 'caffeine') : ?>
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h11v6a5 5 0 0 1-5 5h-1a5 5 0 0 1-5-5zM16 10h2a2 2 0 0 1 0 4h-2M8 3v2M12 3v2"/></svg>
                    <?php else : ?>
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h10l-1 8a4 4 0 0 1-8 0zM12 15v6M8 21h8"/></svg>
                    <?php endif; ?>
                    <span><?= e($stimTitle) ?></span>
                </summary>
                <div class="sheet__panel" role="dialog" aria-label="Apuntar <?= e(mb_strtolower($stimTitle)) ?>">
                    <div class="sheet__head nd-sheet__head">
                        <span class="nd-sheet__titles">
                            <span class="nd-sheet__kicker">Cafeína y alcohol</span>
                            <h2 class="sheet__title"><?= $stimKind === 'caffeine' ? 'Apuntar un café o un té' : 'Apuntar una bebida con alcohol' ?></h2>
                        </span>
                        <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                    </div>
                    <div class="nd-drinks">
                        <?php foreach ($stimPresets as $presetKey => $preset) : ?>
                            <form method="post" action="<?= e(url('/nutricion/estimulantes')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="log_date" value="<?= e($date) ?>">
                                <input type="hidden" name="kind" value="<?= e($stimKind) ?>">
                                <input type="hidden" name="preset" value="<?= e($presetKey) ?>">
                                <button type="submit" class="nd-drink">
                                    <span class="nd-drink__t"><?= e($preset['label']) ?></span>
                                    <span class="nd-drink__s">
                                        <?= $stimKind === 'caffeine'
                                            ? e((string) $preset['mg']) . ' mg'
                                            : e(format_number((float) $preset['alcohol_g'], 0)) . ' g · ' . e((string) $preset['kcal']) . ' kcal' ?>
                                    </span>
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                    <p class="field__hint">
                        <?php if ($stimKind === 'caffeine') : ?>
                            Hoy llevas <?= e(format_number((float) $stimulants['caffeine_mg'], 0)) ?> mg de cafeína.
                            No suma calorías: se apunta por el sueño. Lo habitual es no pasar de 400 mg al día.
                        <?php else : ?>
                            Hoy llevas <?= e(format_number((float) $stimulants['alcohol_g'], 0)) ?> g de alcohol.
                            Suma calorías al día (7 kcal por gramo).
                        <?php endif; ?>
                    </p>
                    <details class="nd-fold">
                        <summary>Otra cantidad</summary>
                        <form method="post" action="<?= e(url('/nutricion/estimulantes')) ?>" class="nd-form" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="log_date" value="<?= e($date) ?>">
                            <input type="hidden" name="kind" value="<?= e($stimKind) ?>">
                            <div class="field">
                                <label for="stim-label-<?= e($stimKind) ?>">Nombre</label>
                                <input type="text" id="stim-label-<?= e($stimKind) ?>" name="label" maxlength="60"
                                       placeholder="<?= $stimKind === 'caffeine' ? 'Café de la máquina' : 'Sidra' ?>" enterkeyhint="next">
                            </div>
                            <div class="nd-form__two">
                                <div class="field">
                                    <label for="stim-amount-<?= e($stimKind) ?>"><?= $stimKind === 'caffeine' ? 'Cafeína (mg)' : 'Alcohol (g)' ?></label>
                                    <input type="number" id="stim-amount-<?= e($stimKind) ?>" name="amount" min="1" max="2000" step="1"
                                           inputmode="decimal" required placeholder="<?= $stimKind === 'caffeine' ? '90' : '10' ?>">
                                </div>
                                <?php if ($stimKind === 'alcohol') : ?>
                                    <div class="field">
                                        <label for="stim-kcal">kcal</label>
                                        <input type="number" id="stim-kcal" name="kcal" min="0" max="5000" step="1"
                                               inputmode="numeric" placeholder="se calcula solo">
                                    </div>
                                <?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn--secondary btn--block"><?= icon('plus') ?> Apuntar</button>
                        </form>
                    </details>
                </div>
            </details>
        <?php endforeach; ?>
    </div>

    <?php if ($stimulants['rows'] !== []) : ?>
        <section class="nd-stims" aria-label="Cafeína y alcohol de este día">
            <h2 class="nd-h2">Cafeína y alcohol</h2>
            <ul class="nd-list">
                <?php foreach ($stimulants['rows'] as $log) : ?>
                    <li class="nd-list__row">
                        <span class="nd-list__main">
                            <span class="nd-list__t"><?= e($log['label']) ?></span>
                            <span class="nd-list__s">
                                <?= e(date('H:i', (int) strtotime((string) $log['logged_at']))) ?>
                                · <?= e(format_number((float) $log['amount'], 0)) ?> <?= e($log['unit']) ?>
                                <?php if ((float) $log['kcal'] > 0) : ?>
                                    · <?= e(format_number((float) $log['kcal'], 0)) ?> kcal
                                <?php endif; ?>
                            </span>
                        </span>
                        <form method="post" action="<?= e(url('/nutricion/estimulantes/' . $log['id'] . '/borrar')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="nd-sq nd-sq--bg nd-sq--danger"
                                    aria-label="Borrar <?= e($log['label']) ?>" title="Borrar"><?= icon('trash') ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php foreach (StimulantLog::notesFor($stimulants) as $note) : ?>
                <p class="nd-tip nd-tip--plain"><?= icon('info') ?> <span><?= e($note['text']) ?> <small><?= e($note['source']) ?></small></span></p>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>

<?php /* ================= Principal: lo que sueles tomar y las comidas ================= */ ?>
<div class="nd__main">

    <?php if ($suggestedMeal !== null && $suggestions !== []) : ?>
        <section class="nd-usual" aria-label="<?= e($usualTitle[$suggestedMeal] ?? 'Sueles tomar') ?>">
            <h2 class="nd-h2"><?= e($usualTitle[$suggestedMeal] ?? 'Sueles tomar') ?></h2>
            <ul class="nd-list nd-list--card">
                <?php foreach (array_slice($suggestions, 0, 4) as $suggestion) : ?>
                    <?php
                    $suggestionQty = $suggestion['kind'] === 'recipe'
                        ? plural((float) $suggestion['quantity'], 'ración', 'raciones', ((float) $suggestion['quantity']) == floor((float) $suggestion['quantity']) ? 0 : 2)
                        : format_number((float) $suggestion['quantity'], 0) . ' g';
                    ?>
                    <li class="nd-list__row">
                        <span class="nd-list__main">
                            <span class="nd-list__t"><?= e($suggestion['name']) ?></span>
                            <span class="nd-list__s"><?= e($suggestionQty) ?> · <?= e(format_number((float) $suggestion['kcal'], 0)) ?> kcal</span>
                        </span>
                        <form method="post" action="<?= e(url('/nutricion/comidas')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                            <input type="hidden" name="meal_type" value="<?= e($suggestedMeal) ?>">
                            <?php if ($suggestion['kind'] === 'recipe') : ?>
                                <input type="hidden" name="recipe_id" value="<?= e((string) $suggestion['id']) ?>">
                                <input type="hidden" name="servings" value="<?= e(number_value((float) $suggestion['quantity'], 2)) ?>">
                            <?php else : ?>
                                <input type="hidden" name="food_id" value="<?= e((string) $suggestion['id']) ?>">
                                <input type="hidden" name="quantity_g" value="<?= e(number_value((float) $suggestion['quantity'], 0)) ?>">
                            <?php endif; ?>
                            <button type="submit" class="nd-sq nd-sq--bg nd-sq--ink"
                                    aria-label="Añadir <?= e($suggestion['name']) ?> a <?= e(mb_strtolower(MealEntry::mealLabel($suggestedMeal))) ?>"><?= icon('plus') ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <div class="nd-meals">
    <?php foreach ($meals as $mealKey => $meal) : ?>
        <?php $mealLower = mb_strtolower($meal['label']); ?>
        <section class="nd-meal" id="comida-<?= e($mealKey) ?>" aria-label="<?= e($meal['label']) ?>">
            <div class="nd-meal__head">
                <h2 class="nd-h2"><?= e($meal['label']) ?></h2>
                <span class="nd-meal__total"><?= e(format_number($meal['totals']['kcal'], 0)) ?> kcal</span>
            </div>

            <div class="nd-meal__card">
                <?php if ($meal['entries'] === []) : ?>
                    <p class="nd-meal__empty">
                        Todavía no has apuntado nada.<?php if ($kcalTarget > 0 && $kcalLeft > 0) : ?> Te quedan <?= e(format_number($kcalLeft, 0)) ?> kcal.<?php endif; ?>
                    </p>
                <?php else : ?>
                    <ul class="nd-entries">
                        <?php foreach ($meal['entries'] as $entry) : ?>
                            <?php
                            $isRecipe    = $entry['recipe_id'] !== null;
                            $hasQuantity = $isRecipe || $entry['quantity_g'] !== null;
                            $sourceText  = match ((string) $entry['source']) {
                                'recipe'    => 'receta',
                                'diet_plan' => 'del plan',
                                'ai_photo'  => 'desde una foto',
                                'ai_text'   => 'descrito con palabras',
                                'quick'     => 'a mano',
                                'estimate'  => 'a ojo',
                                default     => null,
                            };
                            // comer-mejor: lo planificado se ve pero no cuenta.
                            $isPlanned = (string) ($entry['status'] ?? 'logged') === 'planned';
                            // Cantidad en palabras: «1 huevo M · 55 g», «2 raciones» o «150 g».
                            if (!empty($entry['portion_label'])) {
                                $entryQty = FoodPortion::describe((string) $entry['portion_label'], (float) $entry['portion_units'])
                                    . ' · ' . format_number((float) $entry['quantity_g'], 0) . ' g';
                            } elseif ($isRecipe) {
                                $entryQty = plural((float) $entry['servings'], 'ración', 'raciones', ((float) $entry['servings']) == floor((float) $entry['servings']) ? 0 : 2);
                            } elseif ($entry['quantity_g'] !== null) {
                                $entryQty = format_number((float) $entry['quantity_g'], 0) . ' g';
                            } else {
                                $entryQty = '';
                            }
                            $entrySub  = implode(' · ', array_filter([$entryQty, $sourceText, $isPlanned ? 'planificado' : null]));
                            $entryId   = (string) $entry['id'];
                            $qtyNow    = $isRecipe ? (float) $entry['servings'] : (float) $entry['quantity_g'];
                            $perUnit   = static fn (string $k): string => $hasQuantity && $qtyNow > 0
                                ? number_value(((float) $entry[$k]) / $qtyNow, 4) : '0';
                            ?>
                            <li class="nd-entry<?= $isPlanned ? ' is-planned' : '' ?>" data-swipe-delete="form[action$='/borrar']">
                                <details class="sheet nd-sheet nd-entry__sheet">
                                    <summary class="sheet__trigger nd-entry__row"
                                             aria-label="<?= e($entry['label']) ?>, <?= e($entrySub) ?>, <?= e(format_number((float) $entry['kcal'], 0)) ?> kcal. Tocar para cambiarlo">
                                        <span class="nd-entry__main">
                                            <span class="nd-entry__name"><?= e($entry['label']) ?></span>
                                            <?php if ($entrySub !== '') : ?><span class="nd-entry__sub"><?= e($entrySub) ?></span><?php endif; ?>
                                        </span>
                                        <span class="nd-entry__kcal"><?= e(format_number((float) $entry['kcal'], 0)) ?></span>
                                    </summary>

                                    <div class="sheet__panel" role="dialog" aria-label="Cambiar <?= e($entry['label']) ?>">
                                        <div class="sheet__head nd-sheet__head">
                                            <span class="nd-sheet__titles">
                                                <span class="nd-sheet__kicker"><?= e($meal['label']) ?></span>
                                                <h3 class="sheet__title"><?= e($entry['label']) ?></h3>
                                            </span>
                                            <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                                        </div>

                                        <form method="post" action="<?= e(url('/nutricion/comidas/' . $entryId)) ?>"
                                              id="edit-<?= e($entryId) ?>" class="nd-form" data-edit-preview
                                              data-kcal="<?= e($perUnit('kcal')) ?>" data-protein="<?= e($perUnit('protein_g')) ?>"
                                              data-carbs="<?= e($perUnit('carbs_g')) ?>" data-fat="<?= e($perUnit('fat_g')) ?>">
                                            <?= csrf_field() ?>
                                            <?php if ($hasQuantity) : ?>
                                                <div class="nd-stepper" data-stepper>
                                                    <button type="button" class="nd-stepper__btn" data-step="<?= $isRecipe ? '-0.5' : '-10' ?>"
                                                            aria-label="<?= $isRecipe ? 'Media ración menos' : '10 gramos menos' ?>"><?= icon('minus') ?></button>
                                                    <label class="nd-stepper__field">
                                                        <span class="sr-only"><?= $isRecipe ? 'Raciones' : 'Gramos' ?></span>
                                                        <input type="number" name="quantity" id="qty-<?= e($entryId) ?>"
                                                               min="0.1" max="<?= $isRecipe ? '50' : '20000' ?>"
                                                               step="<?= $isRecipe ? '0.25' : '1' ?>" inputmode="decimal" enterkeyhint="done"
                                                               value="<?= e(number_value($qtyNow, $isRecipe ? 2 : 0)) ?>">
                                                        <span class="nd-stepper__unit"><?= $isRecipe ? 'rac.' : 'g' ?></span>
                                                    </label>
                                                    <button type="button" class="nd-stepper__btn" data-step="<?= $isRecipe ? '0.5' : '10' ?>"
                                                            aria-label="<?= $isRecipe ? 'Media ración más' : '10 gramos más' ?>"><?= icon('plus') ?></button>
                                                </div>
                                            <?php endif; ?>
                                            <p class="nd-edit__macros" data-edit-text aria-live="polite">
                                                <?= e(format_number((float) $entry['kcal'], 0)) ?> kcal ·
                                                proteína <?= e(format_number((float) $entry['protein_g'], 0)) ?> g ·
                                                hidratos <?= e(format_number((float) $entry['carbs_g'], 0)) ?> g ·
                                                grasa <?= e(format_number((float) $entry['fat_g'], 0)) ?> g
                                            </p>
                                            <fieldset class="nd-fieldset">
                                                <legend class="nd-label">En qué comida</legend>
                                                <div class="nd-seg">
                                                    <?php foreach ($mealOptions as $optKey => $optLabel) : ?>
                                                        <label>
                                                            <input type="radio" name="meal_type" value="<?= e($optKey) ?>" <?= $optKey === $mealKey ? 'checked' : '' ?>>
                                                            <span><?= e($optLabel) ?></span>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </fieldset>
                                        </form>

                                        <div class="nd-edit__foot">
                                            <form method="post" action="<?= e(url('/nutricion/comidas/' . $entryId . '/borrar')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn--danger btn--block"><?= icon('trash') ?> Quitar</button>
                                            </form>
                                            <button type="submit" form="edit-<?= e($entryId) ?>" class="btn btn--primary btn--block"><?= icon('check') ?> Guardar</button>
                                        </div>
                                        <a class="btn btn--secondary btn--block nd-edit__alt"
                                           href="<?= e(url('/ia/alternativas') . '?comida=' . $entryId) ?>"><?= icon('repeat') ?> Buscar algo parecido que encaje mejor</a>
                                    </div>
                                </details>

                                <?php if ($isPlanned) : ?>
                                    <form method="post" action="<?= e(url('/nutricion/comidas/' . $entryId . '/comido')) ?>"
                                          class="inline-form nd-entry__eaten">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn--primary btn--sm"><?= icon('check') ?> Lo he comido</button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="nd-meal__actions">
                    <?php require VIEWS_PATH . '/nutrition/_add-sheet.php'; ?>

                    <a class="nd-sq nd-sq--bg" href="<?= e(url('/nutricion/foto') . '?fecha=' . $date . '&comida=' . $mealKey) ?>"
                       aria-label="Apuntar <?= e($mealLower) ?> con una foto" title="Con una foto"><?= icon('camera') ?></a>

                    <?php if ($meal['entries'] !== []) : ?>
                        <?php
                        // Solo se guarda lo que apunta a un alimento o receta.
                        $savable = count(array_filter(
                            $meal['entries'],
                            static fn (array $entry): bool => $entry['food_id'] !== null || $entry['recipe_id'] !== null
                        ));
                        $estimated = count($meal['entries']) - $savable;
                        ?>
                        <details class="sheet nd-sheet nd-save">
                            <summary class="sheet__trigger nd-sq nd-sq--bg" aria-label="Guardar <?= e($mealLower) ?> como plantilla"
                                     title="Guardar como plantilla"><?= icon('bookmark') ?></summary>
                            <div class="sheet__panel" role="dialog" aria-label="Guardar <?= e($mealLower) ?> como plantilla">
                                <div class="sheet__head nd-sheet__head">
                                    <span class="nd-sheet__titles">
                                        <span class="nd-sheet__kicker"><?= e($meal['label']) ?></span>
                                        <h3 class="sheet__title">Guardar como plantilla</h3>
                                    </span>
                                    <button type="button" class="nd-sq nd-sq--sf" data-sheet-close aria-label="Cerrar"><?= icon('x') ?></button>
                                </div>
                                <?php if ($savable === 0) : ?>
                                    <p class="field__hint">
                                        Aquí no hay nada que guardar: lo estimado por foto, lo apuntado a mano y lo de un plan
                                        no tiene un alimento de la base detrás, y una plantilla necesita recalcular los macros al aplicarla.
                                    </p>
                                <?php else : ?>
                                    <form method="post" action="<?= e(url('/nutricion/plantillas')) ?>" class="nd-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                                        <input type="hidden" name="meal_type" value="<?= e($mealKey) ?>">
                                        <div class="field">
                                            <label for="tpl-name-<?= e($mealKey) ?>">Nombre de la plantilla</label>
                                            <input type="text" id="tpl-name-<?= e($mealKey) ?>" name="name" maxlength="120" required
                                                   enterkeyhint="done" placeholder="<?= e($meal['label']) ?> de siempre">
                                        </div>
                                        <p class="field__hint">
                                            Se guardan <?= e(plural($savable, 'alimento', 'alimentos')) ?> con sus cantidades.
                                            <?php if ($estimated > 0) : ?>
                                                <?= e(plural($estimated, 'entrada estimada se queda fuera', 'entradas estimadas se quedan fuera')) ?>: no tienen alimento detrás.
                                            <?php endif; ?>
                                        </p>
                                        <button type="submit" class="btn btn--primary btn--block"><?= icon('bookmark') ?> Guardar plantilla</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endforeach; ?>
    </div>

    <?php if (($planned ?? 0) > 0) : ?>
        <!-- comer-mejor: quitar de golpe lo planificado que al final no se comió -->
        <section class="card nd-planned">
            <h2 class="nd-h2"><?= icon('calendar') ?> Lo que tenías planificado</h2>
            <p class="card__note">
                Quedan <?= e(plural((int) $planned, 'comida planificada', 'comidas planificadas')) ?> sin confirmar.
                Confírmalas con «Lo he comido» o quítalas todas si al final comiste otra cosa.
            </p>
            <div class="nd-planned__actions">
                <a class="btn btn--secondary btn--sm" href="<?= e(url('/nutricion/plan-semanal')) ?>">
                    <?= icon('calendar') ?> Ver el plan de la semana
                </a>
                <form method="post" action="<?= e(url('/nutricion/planificadas/borrar')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_date" value="<?= e($date) ?>">
                    <button type="submit" class="btn btn--secondary btn--sm"><?= icon('trash') ?> Quitar lo planificado</button>
                </form>
            </div>
        </section>
    <?php endif; ?>
</div>

</div>

<script src="<?= e(asset('js/nutrition.js')) ?>" defer></script>
<script src="<?= e(asset('js/barcode-scanner.js')) ?>" defer></script>
<script src="<?= e(asset('js/agua.js')) ?>" defer></script>
<script src="<?= e(asset('js/gestos.js')) ?>" defer></script>
<script src="<?= e(asset('js/porciones.js')) ?>" defer></script>

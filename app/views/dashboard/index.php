<?php
/**
 * Inicio: resumen del día.
 *
 * Arriba «Hoy» (partials/hoy.php): la tarjeta con lo que toca, la semana,
 * los tres anillos del día y «Apuntar rápido». Debajo, «Tus tarjetas»:
 * todas con la misma forma (icono en un cuadrado tintado, título, cifra
 * grande, una línea de detalle y como mucho dos acciones; la tarjeta
 * entera abre su apartado), en el orden que elija cada persona.
 *
 * @var array<string, mixed>      $profile
 * @var bool                      $profileReady
 * @var array<string, float>      $todayTotals
 * @var array<string, mixed>|null $planToday
 * @var array<string, mixed>|null $openSession
 * @var array<string, mixed>|null $suggestedDay
 * @var array<string, mixed>|null $lastSession
 * @var int                       $weekSessions
 * @var array<int, array<string, mixed>> $recentRecords
 * @var array<string, mixed>|null $latestWeight
 * @var float|null                $weightChange30
 * @var int                       $streak
 * @var array<string, mixed>      $user
 * @var array{items:array<int, array<string, mixed>>, done:int, total:int, resume_onboarding:bool}|null $checklist
 * @var array{ml:int, goal:int, percent:float, has_entries:bool} $water
 * @var string $fastingProtocol
 * @var float|null $fastingTarget
 * @var array<string, mixed>|null $fastingOpen
 * @var array{order:string[], hidden:string[]} $widgetLayout  (experiencia)
 * @var bool                      $hasDemoData                (experiencia)
 */

$targetKcal = (int) ($profile['target_kcal'] ?? 0);

// comer-mejor: con el presupuesto semanal, el objetivo de hoy no es el
// fijo del perfil sino el que toca según lo comido estos días.
if (($weeklyBudget ?? null) !== null) {
    $targetKcal = (int) $weeklyBudget['day_target'];
}
$eaten      = (float) $todayTotals['kcal'];
$remaining  = $targetKcal > 0 ? $targetKcal - $eaten : null;

// Saludo según la hora, que cuesta poco y se agradece.
$hour     = (int) date('G');
$greeting = $hour < 6 ? 'Buenas noches' : ($hour < 14 ? 'Buenos días' : ($hour < 21 ? 'Buenas tardes' : 'Buenas noches'));

// experiencia: cada tarjeta se pinta a un búfer con su clave y al final
// se colocan todas en el orden que haya elegido la persona. Así se puede
// reordenar y ocultar sin tocar por dentro ninguna tarjeta.
/** @var array<string, string> $widgetHtml */
$widgetHtml   = [];
$widgetLayout = $widgetLayout ?? DashboardWidgets::normalize(null);

// «Apuntar rápido»: cuatro botones grandes, en la columna de «Hoy».
ob_start();
?>
<section class="apuntar" aria-labelledby="apuntar-title">
    <h2 class="apuntar__title" id="apuntar-title">Apuntar rápido</h2>
    <div class="apuntar__grid">
        <a class="apuntar__item" href="<?= e(url('/nutricion')) ?>">
            <span class="apuntar__icon" aria-hidden="true"><?= icon('utensils') ?></span> Comida
        </a>
        <a class="apuntar__item" href="<?= e(url('/nutricion/foto')) ?>">
            <span class="apuntar__icon" aria-hidden="true"><?= icon('camera') ?></span> Foto
        </a>
        <a class="apuntar__item" href="<?= e(url('/gym/peso')) ?>">
            <span class="apuntar__icon" aria-hidden="true"><?= icon('scale') ?></span> Peso
        </a>
        <a class="apuntar__item" href="<?= e(url('/ia')) ?>">
            <span class="apuntar__icon" aria-hidden="true"><?= icon('chat') ?></span> Preguntar
        </a>
    </div>
</section>
<?php
$hoyAside = (string) ob_get_clean();

// «Empieza bien» va pegada a «Hoy» mientras la cuenta es nueva: tiene su
// propio «Ocultar esta tarjeta» y no entra en «Personalizar inicio».
ob_start();
if (!in_array('checklist', $widgetLayout['hidden'], true)) {
    require VIEWS_PATH . '/partials/dash-checklist.php';
}
$hoyAfter = trim((string) ob_get_clean());
$hoyFirst = $lastSession === null;
?>
<h1 class="sr-only"><?= e($greeting) ?>, <?= e(preg_split('/\s+/u', trim((string) $user['name']))[0] ?? '') ?></h1>

<?php require VIEWS_PATH . '/partials/hoy.php'; ?>

<?php if (!$profileReady) : ?>
    <div class="alert alert--warning dash-alert">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            Aún no tenemos tus calorías objetivo.
            <a href="<?= e(url('/perfil')) ?>">Completa tu perfil</a> y todo lo demás cobrará sentido.
        </span>
    </div>
<?php endif; ?>

<?php ob_start(); require VIEWS_PATH . '/partials/dash-entrenador.php'; $widgetHtml['entrenador'] = trim((string) ob_get_clean()); ?>

<?php require VIEWS_PATH . '/partials/instalar-app.php'; ?>

<?php ob_start(); ?>
    <!-- Calorías de hoy -->
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('utensils') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/nutricion')) ?>">Calorías de hoy</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>

        <p class="home-card__value">
            <span class="home-card__num"><?= e(format_number($eaten, 0)) ?></span>
            <span class="home-card__unit"><?= $targetKcal > 0 ? 'de ' . e(format_number($targetKcal, 0)) . ' kcal' : 'kcal' ?></span>
        </p>

        <?php if ($remaining !== null) : ?>
            <?php $kcalPct = min(100, ($eaten / $targetKcal) * 100); ?>
            <div class="bar" role="img" aria-label="<?= e((string) round($kcalPct)) ?> % del objetivo">
                <span class="bar__fill<?= $remaining < 0 ? ' bar__fill--over' : '' ?>" style="width: <?= e((string) round($kcalPct, 1)) ?>%"></span>
            </div>
            <p class="home-card__detail">
                <?php if ($remaining >= 0) : ?>
                    Quedan <strong><?= e(format_number($remaining, 0)) ?> kcal</strong>
                <?php else : ?>
                    <?= icon('alert') ?> <strong><?= e(format_number(abs($remaining), 0)) ?> kcal</strong> por encima
                <?php endif; ?>
                <?php if (($weeklyBudget ?? null) !== null) : ?>
                    · <?= e($weeklyBudget['sentence']) ?>
                <?php endif; ?>
            </p>
        <?php else : ?>
            <p class="home-card__detail">Completa tu perfil para ver lo que te queda.</p>
        <?php endif; ?>

        <?php if (!empty($quickTemplates) || !empty($quickFoods)) : ?>
            <details class="home-card__more">
                <summary><?= icon('plus') ?> Añadir con un toque</summary>
                <?php require VIEWS_PATH . '/partials/dash-registro-rapido.php'; ?>
            </details>
        <?php endif; ?>
    </section>
<?php $widgetHtml['calorias'] = trim((string) ob_get_clean()); ?>

<?php $widgetHtml['entreno'] = ''; // ya lo dice la tarjeta «Hoy» ?>

<?php ob_start(); ?>
    <!-- Agua: agua.js manda los formularios por fetch y actualiza los litros -->
    <section class="card home-card" id="agua" data-water-card>
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('droplet') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/nutricion')) ?>">Agua</a></h2>
            <p class="home-card__value home-card__value--side">
                <span class="home-card__num" data-water-l><?= e(format_number($water['ml'] / 1000, 1)) ?></span>
                <span class="home-card__unit">de <?= e(format_number($water['goal'] / 1000, 1)) ?> L</span>
            </p>
        </div>
        <div class="home-card__actions home-card__actions--water">
            <form method="post" action="<?= e(url('/nutricion/agua')) ?>" data-water-add>
                <?= csrf_field() ?>
                <input type="hidden" name="ml" value="250">
                <button type="submit" class="btn btn--secondary btn--sm">+250 ml</button>
            </form>
            <form method="post" action="<?= e(url('/nutricion/agua')) ?>" data-water-add>
                <?= csrf_field() ?>
                <input type="hidden" name="ml" value="500">
                <button type="submit" class="btn btn--secondary btn--sm">+500 ml</button>
            </form>
            <form method="post" action="<?= e(url('/nutricion/agua/deshacer')) ?>" data-water-undo>
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary btn--sm home-card__icon-btn" data-water-undo-btn
                        aria-label="Deshacer el último vaso" title="Deshacer el último vaso" <?= $water['has_entries'] ? '' : 'disabled' ?>>
                    <?= icon('undo') ?>
                </button>
            </form>
        </div>
    </section>
<?php $widgetHtml['agua'] = trim((string) ob_get_clean()); ?>

<?php ob_start(); require VIEWS_PATH . '/partials/dash-sugerencias.php'; $widgetHtml['sugerencias'] = trim((string) ob_get_clean()); ?>

<?php ob_start(); ?>
    <!-- Ayuno intermitente: solo si hay un protocolo activo -->
    <?php if ($fastingProtocol !== 'none') : ?>
        <section class="card home-card">
            <div class="home-card__head">
                <span class="home-card__icon" aria-hidden="true"><?= icon('hourglass') ?></span>
                <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/nutricion/ayuno')) ?>">Ayuno</a></h2>
                <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
            </div>

            <?php if ($fastingOpen !== null) : ?>
                <?php $elapsed = FastingWindow::elapsedHours($fastingOpen); ?>
                <p class="home-card__value">
                    <span class="home-card__num"><?= e(format_number($elapsed, 1)) ?></span>
                    <span class="home-card__unit">de <?= e(format_number((float) $fastingOpen['target_hours'], 0)) ?> h</span>
                </p>
                <p class="home-card__detail"><?= icon('clock') ?> En curso</p>
            <?php else : ?>
                <p class="home-card__value"><span class="home-card__num">—</span></p>
                <p class="home-card__detail">
                    Sin ayuno en marcha · <?= e(FastingWindow::PROTOCOL_LABELS[$fastingProtocol] ?? $fastingProtocol) ?><?php if ($fastingTarget !== null) : ?>, <?= e(format_number($fastingTarget, 0)) ?> h<?php endif; ?>
                </p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php $widgetHtml['ayuno'] = trim((string) ob_get_clean()); ?>

<?php ob_start(); ?>
<!-- Plan de dieta de hoy -->
<?php if ($planToday !== null) : ?>
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('file-text') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/ia/dietas/' . $planToday['plan']['id'])) ?>">Tu plan para hoy</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>
        <p class="home-card__value">
            <span class="home-card__num"><?= e(format_number($planToday['kcal'], 0)) ?></span>
            <span class="home-card__unit">kcal en <?= e(plural(count($planToday['meals']), 'comida', 'comidas')) ?></span>
        </p>
        <p class="home-card__detail">
            <?= e($planToday['day_name']) ?>: <?= e(implode(' · ', array_map(static fn (array $m): string => (string) $m['title'], $planToday['meals']))) ?>
        </p>
        <div class="home-card__actions">
            <form method="post" action="<?= e(url('/ia/dietas/' . $planToday['plan']['id'] . '/aplicar')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="day_number" value="<?= e((string) $planToday['day_number']) ?>">
                <input type="hidden" name="entry_date" value="<?= e(today()) ?>">
                <button type="submit" class="btn btn--secondary btn--sm"><?= icon('download') ?> Volcar a mi diario</button>
            </form>
        </div>
    </section>
<?php endif; ?>
<?php $widgetHtml['plan'] = trim((string) ob_get_clean()); ?>

<?php
// Tu gasto real, en versión corta: el detalle completo está en el perfil.
ob_start();
$gastoRealCompact = true;
require VIEWS_PATH . '/partials/gasto-real.php';
$gastoRealCompact = false;
$widgetHtml['gasto-real'] = trim((string) ob_get_clean());
?>
<?php ob_start(); require VIEWS_PATH . '/partials/dash-coach.php'; $widgetHtml['coach'] = trim((string) ob_get_clean()); ?>

<?php ob_start(); ?>
    <!-- Peso -->
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('scale') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/gym/peso')) ?>">Peso corporal</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>
        <p class="home-card__value">
            <span class="home-card__num"><?= $latestWeight === null ? '—' : e(format_number((float) $latestWeight['weight_kg'], 1)) ?></span>
            <span class="home-card__unit">kg</span>
        </p>
        <p class="home-card__detail">
            <?php if ($weightChange30 !== null) : ?>
                <?= $weightChange30 > 0 ? '+' : '' ?><?= e(format_number($weightChange30, 1)) ?> kg en 30 días
            <?php elseif ($latestWeight !== null) : ?>
                Medido el <?= e(format_date($latestWeight['measured_on'])) ?>
            <?php else : ?>
                Aún no has anotado ningún peso.
            <?php endif; ?>
        </p>
    </section>
<?php $widgetHtml['peso'] = trim((string) ob_get_clean()); ob_start(); ?>

    <!-- Récords -->
    <section class="card home-card">
        <div class="home-card__head">
            <span class="home-card__icon" aria-hidden="true"><?= icon('trophy') ?></span>
            <h2 class="home-card__title"><a class="home-card__link" href="<?= e(url('/gym/progreso')) ?>">Últimos récords</a></h2>
            <span class="home-card__go" aria-hidden="true"><?= icon('chevron-right') ?></span>
        </div>

        <?php if ($recentRecords === []) : ?>
            <p class="home-card__value"><span class="home-card__num">—</span></p>
            <p class="home-card__detail">Registra algunos entrenos y aquí verás tus mejores marcas.</p>
        <?php else : ?>
            <?php $topRecord = $recentRecords[0]; ?>
            <p class="home-card__value">
                <span class="home-card__num"><?= e(format_number((float) $topRecord['estimated_1rm'], 1)) ?></span>
                <span class="home-card__unit">kg de 1RM</span>
            </p>
            <p class="home-card__detail">
                <?= e($topRecord['exercise_name']) ?>, <?= e(format_date($topRecord['session_date'])) ?><?php if (count($recentRecords) > 1) : ?> · y <?= e((string) (count($recentRecords) - 1)) ?> más<?php endif; ?>
            </p>
        <?php endif; ?>
    </section>
<?php $widgetHtml['records'] = trim((string) ob_get_clean()); ?>

<?php ob_start(); require VIEWS_PATH . '/partials/dash-retos.php'; $widgetHtml['retos'] = trim((string) ob_get_clean()); ?>
<?php ob_start(); require VIEWS_PATH . '/partials/dash-logros.php'; $widgetHtml['logros'] = trim((string) ob_get_clean()); ?>
<?php ob_start(); require VIEWS_PATH . '/partials/dash-compartir.php'; $widgetHtml['compartir'] = trim((string) ob_get_clean()); ?>

<?php ob_start(); require VIEWS_PATH . '/partials/dash-cardio.php'; $widgetHtml['cardio'] = trim((string) ob_get_clean()); ?>
<?php ob_start(); require VIEWS_PATH . '/partials/dash-recuperacion.php'; $widgetHtml['recuperacion'] = trim((string) ob_get_clean()); ?>
<?php ob_start(); require VIEWS_PATH . '/partials/dash-ciclo.php'; $widgetHtml['ciclo'] = trim((string) ob_get_clean()); ?>
<?php ob_start(); require VIEWS_PATH . '/partials/dash-metas.php'; $widgetHtml['metas'] = trim((string) ob_get_clean()); ?>
<?php ob_start(); require VIEWS_PATH . '/partials/dash-chat-programa.php'; $widgetHtml['programa'] = trim((string) ob_get_clean()); ?>

<?php
// «Empieza bien» ya va arriba, pegada a «Hoy».
$widgetHtml['checklist'] = '';

// Una tarjeta que solo ha dejado un comentario HTML (ayuno sin protocolo,
// sin plan de dieta…) no ha pintado nada: que no ocupe un hueco.
$widgetHtml = array_map(
    static fn (string $html): string => trim((string) preg_replace('/<!--.*?-->/s', '', $html)) === '' ? '' : $html,
    $widgetHtml
);

// Tarjetas con contenido que están ocultas: para el pie del inicio.
$widgetsOcultos = array_values(array_filter(
    $widgetLayout['order'],
    static fn (string $key): bool => ($widgetHtml[$key] ?? '') !== '' && in_array($key, $widgetLayout['hidden'], true)
));
?>
<section class="dash-cards" aria-labelledby="dash-cards-title">
    <div class="dash-cards__head">
        <h2 class="dash-cards__title" id="dash-cards-title">Tus tarjetas</h2>
        <?php // Lo enciende inicio.js; sin JavaScript el botón no aparece. ?>
        <button type="button" class="btn btn--secondary btn--sm" data-dash-customize hidden>
            <?= icon('sliders') ?> Personalizar inicio
        </button>
    </div>

    <?php // ---------- experiencia: aquí se colocan todas las tarjetas ---------- ?>
    <div class="dash-widgets" data-dash-widgets
         data-dash-save="<?= e(url('/inicio/tarjetas')) ?>">
        <?php foreach ($widgetLayout['order'] as $widgetKey) : ?>
            <?php
            $widgetBody = $widgetHtml[$widgetKey] ?? '';

            // Una tarjeta que no ha pintado nada (no toca, o no hay datos)
            // no ocupa sitio ni sale en la lista de «Personalizar inicio».
            if ($widgetBody === '') {
                continue;
            }

            $widgetIsHidden = in_array($widgetKey, $widgetLayout['hidden'], true);
            ?>
            <div class="dash-widget<?= DashboardWidgets::isWide($widgetKey) ? ' dash-widget--wide' : '' ?><?= $widgetIsHidden ? ' dash-widget--off' : '' ?>"
                 data-widget="<?= e($widgetKey) ?>"
                 data-widget-label="<?= e(DashboardWidgets::label($widgetKey)) ?>"
                 data-widget-hint="<?= e(DashboardWidgets::hint($widgetKey)) ?>"
                 <?= $widgetIsHidden ? 'data-widget-hidden="1"' : '' ?>>
                <?= $widgetBody ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($widgetsOcultos !== []) : ?>
        <p class="dash-cards__foot" data-dash-hidden-note>
            <?= e(plural(count($widgetsOcultos), 'tarjeta más', 'tarjetas más')) ?> sin mostrar:
            <?= e(implode(', ', array_map(static fn (string $k): string => mb_strtolower(DashboardWidgets::label($k)), $widgetsOcultos))) ?>.
        </p>
    <?php endif; ?>
</section>

<?php // «Personalizar inicio»: hoja que rellena inicio.js con las tarjetas de arriba. ?>
<dialog class="dash-custom" data-dash-panel aria-labelledby="dash-custom-title">
    <div class="dash-custom__head">
        <h2 class="dash-custom__title" id="dash-custom-title">Tu inicio</h2>
        <button type="button" class="btn btn--primary btn--sm" data-dash-done><?= icon('check') ?> Listo</button>
    </div>
    <p class="dash-custom__lead">«Hoy» siempre va arriba. Elige qué tarjetas ver debajo y arrástralas para ordenarlas.</p>
    <section class="dash-custom__group">
        <h3 class="dash-custom__group-title">Se ven en tu inicio</h3>
        <ul class="dash-custom__list" data-dash-list="on"></ul>
    </section>
    <section class="dash-custom__group">
        <h3 class="dash-custom__group-title">Ocultas</h3>
        <ul class="dash-custom__list" data-dash-list="off"></ul>
    </section>
    <p class="dash-custom__status" role="status" data-dash-status></p>
</dialog>

<script src="<?= e(asset('js/agua.js')) ?>" defer></script>
<script src="<?= e(asset('js/inicio.js')) ?>" defer></script>
<script src="<?= e(asset('js/instalar.js')) ?>" defer></script>

<?php
/**
 * Inicio: resumen del día.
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
?>
<div class="dash-head">
    <?php // Nombre de pila: el completo partía el saludo en dos líneas. ?>
    <h1 class="page-title"><?= e($greeting) ?>, <?= e(preg_split('/\s+/u', trim((string) $user['name']))[0] ?? '') ?></h1>
    <?php if ($streak > 1) : ?>
        <span class="streak" title="Días seguidos registrando entrenos o comidas">
            <?= icon('flame') ?> <?= e((string) $streak) ?> días seguidos
        </span>
    <?php endif; ?>
</div>

<div class="dash-date-row">
    <p class="card__note dash-date"><?= e(format_date_long(today())) ?></p>
</div>

<?php if (!$profileReady) : ?>
    <div class="alert alert--warning">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span>
            Aún no tenemos tus calorías objetivo.
            <a href="<?= e(url('/perfil')) ?>">Completa tu perfil</a> y todo lo demás cobrará sentido.
        </span>
    </div>
<?php endif; ?>

<?php if ($openSession !== null) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>
            Tienes un entreno de hoy sin cerrar.
            <a href="<?= e(url('/gym/entrenos/' . $openSession['id'])) ?>">Continuar</a>
        </span>
    </div>
<?php endif; ?>

<?php ob_start(); require VIEWS_PATH . '/partials/dash-checklist.php'; $widgetHtml['checklist'] = trim((string) ob_get_clean()); ?>

<?php ob_start(); require VIEWS_PATH . '/partials/dash-entrenador.php'; $widgetHtml['entrenador'] = trim((string) ob_get_clean()); ?>

<?php require VIEWS_PATH . '/partials/instalar-app.php'; ?>

<!-- Accesos rápidos -->
<nav class="quick-actions" aria-label="Accesos rápidos">
    <a class="quick-action quick-action--primary" href="<?= e(url('/gym/entrenar')) ?>">
        <span class="quick-action__icon"><?= icon('dumbbell') ?></span> Registrar entreno
    </a>
    <a class="quick-action" href="<?= e(url('/nutricion')) ?>">
        <span class="quick-action__icon"><?= icon('utensils') ?></span> Añadir comida
    </a>
    <a class="quick-action" href="<?= e(url('/nutricion/foto')) ?>">
        <span class="quick-action__icon"><?= icon('camera') ?></span> Foto de comida
    </a>
    <a class="quick-action" href="<?= e(url('/gym/peso')) ?>">
        <span class="quick-action__icon"><?= icon('scale') ?></span> Anotar peso
    </a>
    <a class="quick-action" href="<?= e(url('/ia')) ?>">
        <span class="quick-action__icon"><?= icon('sparkles') ?></span> Preguntar a la IA
    </a>
</nav>

<?php ob_start(); ?>
    <!-- Calorías de hoy -->
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title">Calorías de hoy</h2>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/nutricion')) ?>">Diario</a>
        </div>

        <?php if ($remaining === null) : ?>
            <p class="big-number">—<span class="big-number__unit">kcal</span></p>
        <?php else : ?>
            <?php
            $isOver  = $remaining < 0;
            $percent = min(100, ($eaten / $targetKcal) * 100);
            ?>
            <div class="ring-card">
                <div class="ring <?= $isOver ? 'ring--over' : '' ?>"
                     style="--pct: <?= e((string) round($percent, 1)) ?>" role="img"
                     aria-label="Has comido <?= e(format_number($eaten, 0)) ?> de <?= e(format_number($targetKcal, 0)) ?> kcal">
                    <div class="ring__inner">
                        <strong class="ring__value"><?= e(format_number(abs($remaining), 0)) ?></strong>
                        <span class="ring__label"><?= $isOver ? 'kcal de más' : 'kcal restantes' ?></span>
                    </div>
                </div>
                <div class="ring-card__side">
                    <div class="kpi">
                        <span class="kpi__label">Comido</span>
                        <span><strong><?= e(format_number($eaten, 0)) ?></strong> <small>kcal</small></span>
                    </div>
                    <div class="kpi">
                        <span class="kpi__label">Objetivo</span>
                        <span><strong><?= e(format_number($targetKcal, 0)) ?></strong> <small>kcal</small></span>
                    </div>
                    <div class="kpi">
                        <span class="kpi__label">Registros</span>
                        <span><strong><?= e((string) ($todayTotals['entries'] ?? 0)) ?></strong> <small>hoy</small></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (($weeklyBudget ?? null) !== null) : ?>
            <!-- comer-mejor: presupuesto semanal en vez de objetivo diario fijo -->
            <p class="budget-line">
                <?= icon('target') ?>
                <strong><?= e($weeklyBudget['sentence']) ?></strong>
                <small>
                    De lunes a domingo tienes <?= e(format_number((float) $weeklyBudget['budget'], 0)) ?> kcal.
                    Hoy te tocan <?= e(format_number((float) $weeklyBudget['day_target'], 0)) ?>.
                </small>
            </p>
        <?php endif; ?>

        <?php if ($targetKcal > 0) : ?>
            <?php
            $barTotals = $todayTotals;
            $barTargets = [
                'kcal'    => $targetKcal,
                'protein' => (int) ($profile['target_protein_g'] ?? 0),
                'carbs'   => (int) ($profile['target_carbs_g'] ?? 0),
                'fat'     => (int) ($profile['target_fat_g'] ?? 0),
            ];
            require VIEWS_PATH . '/partials/macro-bars.php';
            require VIEWS_PATH . '/partials/dash-registro-rapido.php';
            ?>
        <?php else : ?>
            <p class="card__note">Completa tu perfil para ver el progreso.</p>
        <?php endif; ?>
    </section>
<?php $widgetHtml['calorias'] = trim((string) ob_get_clean()); ob_start(); ?>

    <!-- Entreno de hoy -->
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title">Entreno de hoy</h2>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym')) ?>">Gym</a>
        </div>

        <?php if ($suggestedDay !== null) : ?>
            <p class="dash-suggestion">
                <strong><?= e($suggestedDay['name']) ?></strong>
                <span class="list__meta"><?= e($suggestedDay['routine_name']) ?></span>
            </p>

            <?php if (!empty($suggestedDay['last_session_date'])) : ?>
                <p class="card__note">
                    Último entreno con rutina: <?= e(format_date($suggestedDay['last_session_date'])) ?>
                </p>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/gym/entrenar')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="routine_day_id" value="<?= e((string) $suggestedDay['id']) ?>">
                <input type="hidden" name="session_date" value="<?= e(today()) ?>">
                <button type="submit" class="btn btn--primary btn--sm">Empezar este entreno</button>
            </form>
        <?php else : ?>
            <p class="empty-state empty-state--sm">
                No tienes rutinas activas con días.
                <a href="<?= e(url('/gym/rutinas')) ?>">Crea una</a> o entrena libre.
            </p>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/gym/entrenar')) ?>">Entreno libre</a>
        <?php endif; ?>

        <p class="card__note">
            <?= e((string) $weekSessions) ?> entreno<?= $weekSessions === 1 ? '' : 's' ?> en los últimos 7 días.
        </p>
    </section>
<?php $widgetHtml['entreno'] = trim((string) ob_get_clean()); ?>

    <?php ob_start(); require VIEWS_PATH . '/partials/water-card.php'; $widgetHtml['agua'] = trim((string) ob_get_clean()); ?>

    <?php ob_start(); require VIEWS_PATH . '/partials/dash-sugerencias.php'; $widgetHtml['sugerencias'] = trim((string) ob_get_clean()); ?>

    <?php ob_start(); ?>
    <!-- Ayuno intermitente: solo si hay un protocolo activo -->
    <?php if ($fastingProtocol !== 'none') : ?>
        <section class="card card--compact">
            <div class="card__header">
                <h2 class="card__title"><?= icon('hourglass') ?> Ayuno</h2>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('/nutricion/ayuno')) ?>">Ver</a>
            </div>

            <?php if ($fastingOpen !== null) : ?>
                <?php $elapsed = FastingWindow::elapsedHours($fastingOpen); ?>
                <p class="big-number">
                    <?= e(format_number($elapsed, 1)) ?><span class="big-number__unit">h</span>
                </p>
                <p class="card__note">
                    de <?= e(format_number((float) $fastingOpen['target_hours'], 0)) ?> h objetivo · en curso
                </p>
            <?php else : ?>
                <p class="empty-state empty-state--sm">No tienes ningún ayuno en marcha.</p>
                <p class="card__note">
                    Protocolo: <?= e(FastingWindow::PROTOCOL_LABELS[$fastingProtocol] ?? $fastingProtocol) ?>
                    <?php if ($fastingTarget !== null) : ?> · objetivo <?= e(format_number($fastingTarget, 0)) ?> h<?php endif; ?>
                </p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php $widgetHtml['ayuno'] = trim((string) ob_get_clean()); ?>

<?php ob_start(); ?>
<!-- Plan de dieta de hoy -->
<?php if ($planToday !== null) : ?>
    <section class="card">
        <div class="card__header">
            <h2 class="card__title">Tu plan para hoy · <?= e($planToday['day_name']) ?></h2>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/ia/dietas/' . $planToday['plan']['id'])) ?>">
                Ver plan
            </a>
        </div>

        <p class="card__note">
            <?= e($planToday['plan']['name']) ?> ·
            <?= e(format_number($planToday['kcal'], 0)) ?> kcal en <?= e(plural(count($planToday['meals']), 'comida', 'comidas')) ?>
        </p>

        <ul class="list list--compact">
            <?php foreach ($planToday['meals'] as $meal) : ?>
                <li class="list__item">
                    <span>
                        <span class="tag tag--muted"><?= e(MealEntry::mealLabel((string) $meal['meal_type'])) ?></span>
                        <?= e($meal['title']) ?>
                    </span>
                    <span class="list__meta"><?= e(format_number((float) $meal['kcal'], 0)) ?> kcal</span>
                </li>
            <?php endforeach; ?>
        </ul>

        <form method="post" action="<?= e(url('/ia/dietas/' . $planToday['plan']['id'] . '/aplicar')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="day_number" value="<?= e((string) $planToday['day_number']) ?>">
            <input type="hidden" name="entry_date" value="<?= e(today()) ?>">
            <button type="submit" class="btn btn--secondary btn--sm">Volcar este día a mi diario</button>
        </form>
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
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title">Peso corporal</h2>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/peso')) ?>">Anotar</a>
        </div>

        <p class="big-number">
            <?= $latestWeight === null ? '—' : e(format_number((float) $latestWeight['weight_kg'], 1)) ?>
            <span class="big-number__unit">kg</span>
        </p>

        <?php if ($latestWeight !== null) : ?>
            <p class="card__note">Medido el <?= e(format_date($latestWeight['measured_on'])) ?></p>
        <?php else : ?>
            <p class="card__note">Aún no has anotado ningún peso.</p>
        <?php endif; ?>

        <?php if ($weightChange30 !== null) : ?>
            <p class="trend <?= $weightChange30 < 0 ? 'trend--down' : ($weightChange30 > 0 ? 'trend--up' : '') ?>">
                <?= $weightChange30 > 0 ? '+' : '' ?><?= e(format_number($weightChange30, 2)) ?> kg en 30 días
            </p>
        <?php endif; ?>
    </section>
<?php $widgetHtml['peso'] = trim((string) ob_get_clean()); ob_start(); ?>

    <!-- Récords -->
    <section class="card card--compact">
        <div class="card__header">
            <h2 class="card__title">Últimos récords</h2>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/progreso')) ?>">Progreso</a>
        </div>

        <?php if ($recentRecords === []) : ?>
            <p class="empty-state empty-state--sm">
                Registra algunos entrenos y aquí verás tus mejores marcas.
            </p>
        <?php else : ?>
            <ul class="list list--compact">
                <?php foreach ($recentRecords as $record) : ?>
                    <li class="list__item">
                        <span><?= e($record['exercise_name']) ?></span>
                        <span class="list__meta">
                            <strong><?= e(format_number((float) $record['estimated_1rm'], 1)) ?> kg</strong>
                            1RM · <?= e(format_date($record['session_date'])) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($lastSession !== null) : ?>
            <p class="card__note">
                Último entreno:
                <a href="<?= e(url('/gym/entrenos/' . $lastSession['id'])) ?>">
                    <?= e($lastSession['title'] ?: ($lastSession['day_name'] ?? 'Entreno')) ?>
                </a>
                · <?= e(format_date($lastSession['session_date'])) ?>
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
// Tarjetas con contenido que están ocultas: para el pie del inicio.
$widgetsOcultos = array_values(array_filter(
    $widgetLayout['order'],
    static fn (string $key): bool => ($widgetHtml[$key] ?? '') !== '' && in_array($key, $widgetLayout['hidden'], true)
));
?>
<?php // ---------- experiencia: aquí se colocan todas las tarjetas ---------- ?>
<div class="grid grid--cards dash-widgets" data-dash-widgets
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
             <?= $widgetIsHidden ? 'data-widget-hidden="1"' : '' ?>>
            <?= $widgetBody ?>
        </div>
    <?php endforeach; ?>
</div>

<!-- Pie del inicio: cuántas tarjetas hay ocultas y el modo edición (lo
     enciende inicio.js; sin JavaScript el botón no aparece). -->
<div class="dash-foot">
    <?php if ($widgetsOcultos !== []) : ?>
        <p class="card__note dash-foot__text">
            <?= e(plural(count($widgetsOcultos), 'tarjeta más', 'tarjetas más')) ?> sin mostrar:
            <?= e(implode(', ', array_map(static fn (string $k): string => mb_strtolower(DashboardWidgets::label($k)), $widgetsOcultos))) ?>.
        </p>
    <?php endif; ?>
    <button type="button" class="btn btn--secondary btn--sm" data-dash-customize hidden>
        <?= icon('sliders') ?> Personalizar inicio
    </button>
</div>

<script src="<?= e(asset('js/agua.js')) ?>" defer></script>
<script src="<?= e(asset('js/inicio.js')) ?>" defer></script>
<script src="<?= e(asset('js/instalar.js')) ?>" defer></script>

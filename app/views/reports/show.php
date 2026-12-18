<?php
/**
 * /informes/{aaaa-mm} - Informe mensual, para leer en pantalla, imprimir
 * o guardar como PDF desde el navegador (Ctrl/Cmd+P). Se sirve SIN el
 * layout ni el menú de la aplicación: es una página aparte, pensada para
 * poder imprimirse limpia.
 *
 * @var array<string, mixed> $report      lo que devuelve ReportService::buildFor()
 * @var array<int, array<string, mixed>> $coaches
 * @var bool $isCoachView
 * @var array<string, mixed>|null $client solo si $isCoachView
 */

$goalsActive = $report['goals']['active'];
$goalsAchieved = $report['goals']['achieved'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex">
    <title>Informe de <?= e($report['label']) ?> · Fuerzalia</title>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio-cuerpo.css')) ?>">
    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
</head>
<body class="report-page">
<div class="container report">

    <div class="report__toolbar no-print">
        <?= back_link($isCoachView ? '/entrenador/clientes/' . $client['client_id'] : '/informes?mes=' . $report['month'], $isCoachView ? 'Ficha del cliente' : 'Informes') ?>
        <div class="report__toolbar-actions">
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/informes/' . $report['month'] . '/pdf')) ?>">
                <?= icon('download') ?> Descargar PDF
            </a>
            <button type="button" class="btn btn--ghost btn--sm" data-print-page>
                <?= icon('printer') ?> Imprimir
            </button>
            <?php if (!$isCoachView && $coaches !== []) : ?>
                <form method="post" action="<?= e(url('/informes/' . $report['month'] . '/entrenador')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--ghost btn--sm">
                        <?= icon('share') ?> Enviar a mi entrenador
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <header class="report__header">
        <span class="brand">
            <span class="brand__mark"><?= icon('dumbbell') ?></span>
            <span class="brand__text">Fuerza<span class="brand__accent">lia</span></span>
        </span>
        <div>
            <h1 class="report__title">Informe de <?= e($report['label']) ?></h1>
            <?php if ($isCoachView) : ?>
                <p class="report__subtitle">Cliente: <?= e($client['name']) ?></p>
            <?php endif; ?>
        </div>
    </header>

    <!-- Resumen del mes -->
    <section class="report__section">
        <h2 class="report__section-title">Resumen del mes</h2>
        <div class="stats">
            <div class="stat">
                <span class="stat__label">Entrenos</span>
                <span class="stat__value"><?= e((string) $report['summary']['sessions']) ?></span>
            </div>
            <div class="stat">
                <span class="stat__label">Días entrenados</span>
                <span class="stat__value"><?= e((string) $report['summary']['days']) ?></span>
            </div>
            <div class="stat">
                <span class="stat__label">Series</span>
                <span class="stat__value"><?= e((string) $report['summary']['sets']) ?></span>
            </div>
            <div class="stat">
                <span class="stat__label">Volumen</span>
                <span class="stat__value"><?= e(format_number($report['summary']['volume'], 0)) ?> <small>kg</small></span>
            </div>
            <div class="stat">
                <span class="stat__label">Minutos</span>
                <span class="stat__value"><?= e((string) $report['summary']['minutes']) ?></span>
            </div>
            <?php if ($report['summary']['adherence'] !== null) : ?>
                <div class="stat">
                    <span class="stat__label">Adherencia a la rutina</span>
                    <span class="stat__value"><?= e((string) $report['summary']['adherence']) ?>%</span>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Récords del mes -->
    <section class="report__section">
        <h2 class="report__section-title">Récords del mes</h2>
        <?php if ($report['records'] === []) : ?>
            <p class="report__empty">Sin récords nuevos este mes.</p>
        <?php else : ?>
            <ul class="list list--compact">
                <?php foreach ($report['records'] as $record) : ?>
                    <li class="list__item">
                        <span><?= e($record['exercise_name']) ?> · <?= e(PersonalRecord::kindLabel($record['kind'])) ?></span>
                        <span class="list__meta"><?= e(format_number((float) $record['value'], 1)) ?> kg · <?= e(format_date($record['achieved_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <!-- Peso y medidas -->
    <section class="report__section">
        <h2 class="report__section-title">Peso y medidas</h2>

        <?php if ($report['weight']['first'] === null) : ?>
            <p class="report__empty">No anotaste tu peso este mes.</p>
        <?php else : ?>
            <p class="report__line">
                Peso: de <strong><?= e(format_number($report['weight']['first'], 1)) ?> kg</strong>
                a <strong><?= e(format_number($report['weight']['last'], 1)) ?> kg</strong>
                (<?= $report['weight']['change'] > 0 ? '+' : '' ?><?= e(format_number($report['weight']['change'], 2)) ?> kg)
            </p>
        <?php endif; ?>

        <?php if ($report['measurements'] !== []) : ?>
            <ul class="list list--compact">
                <?php foreach ($report['measurements'] as $field => $data) : ?>
                    <li class="list__item">
                        <span><?= e(BodyMeasurement::label($field)) ?></span>
                        <span class="list__meta">
                            <?= e(format_number($data['first'], 1)) ?> → <?= e(format_number($data['last'], 1)) ?> cm
                            (<?= $data['change'] > 0 ? '+' : '' ?><?= e(format_number($data['change'], 1)) ?>)
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ($report['weight']['first'] === null) : ?>
            <p class="report__empty">Tampoco anotaste medidas este mes.</p>
        <?php endif; ?>
    </section>

    <!-- Nutrición -->
    <section class="report__section">
        <h2 class="report__section-title">Nutrición</h2>
        <?php if ($report['nutrition']['days_logged'] === 0) : ?>
            <p class="report__empty">No registraste comidas este mes.</p>
        <?php else : ?>
            <p class="report__line">
                Media de <strong><?= e(format_number($report['nutrition']['avg_kcal'], 0)) ?> kcal/día</strong>,
                con <?= e(format_number($report['nutrition']['avg_protein'], 0)) ?> g de proteína,
                <?= e(format_number($report['nutrition']['avg_carbs'], 0)) ?> g de hidratos y
                <?= e(format_number($report['nutrition']['avg_fat'], 0)) ?> g de grasa de media.
            </p>
            <p class="report__line">
                Días con comidas registradas: <?= e((string) $report['nutrition']['days_logged']) ?> de <?= e((string) $report['nutrition']['total_days']) ?>.
            </p>
        <?php endif; ?>

        <?php if ($report['water'] !== null) : ?>
            <p class="report__line">
                Agua: media de <?= e((string) $report['water']['avg_ml']) ?> ml/día, registrada <?= e((string) $report['water']['days_logged']) ?> días.
            </p>
        <?php endif; ?>

        <?php if ($report['sleep'] !== null) : ?>
            <p class="report__line">
                Sueño: media de <?= e(format_number($report['sleep']['avg_hours'], 1)) ?> h/noche, registrado <?= e((string) $report['sleep']['days_logged']) ?> días.
            </p>
        <?php endif; ?>
    </section>

    <!-- Logros -->
    <section class="report__section">
        <h2 class="report__section-title">Logros conseguidos</h2>
        <?php if ($report['achievements'] === []) : ?>
            <p class="report__empty">Ningún logro nuevo este mes.</p>
        <?php else : ?>
            <ul class="list list--compact">
                <?php foreach ($report['achievements'] as $achievement) :
                    $def = AchievementService::DEFINITIONS[$achievement['code']] ?? null;
                    if ($def === null) continue;
                ?>
                    <li class="list__item">
                        <span><?= icon($def['icon']) ?> <?= e($def['title']) ?></span>
                        <span class="list__meta"><?= e(format_date($achievement['earned_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <!-- Metas -->
    <section class="report__section report__section--last">
        <h2 class="report__section-title">Metas</h2>

        <?php if ($goalsAchieved !== []) : ?>
            <p class="report__line"><strong>Cumplidas este mes:</strong></p>
            <ul class="list list--compact">
                <?php foreach ($goalsAchieved as $goal) : ?>
                    <li class="list__item">
                        <span><?= icon(GoalService::kindIcon($goal['kind'])) ?> <?= e(GoalService::goalTitle($goal)) ?></span>
                        <span class="list__meta">el <?= e(format_date($goal['achieved_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($goalsActive === []) : ?>
            <p class="report__empty">Sin metas activas ahora mismo.</p>
        <?php else : ?>
            <ul class="list list--compact">
                <?php foreach ($goalsActive as $row) :
                    $goal = $row['goal'];
                    $progress = $row['progress'];
                ?>
                    <li class="list__item">
                        <span><?= icon(GoalService::kindIcon($goal['kind'])) ?> <?= e(GoalService::goalTitle($goal)) ?></span>
                        <span class="list__meta">
                            <?= $progress['current'] === null ? '—' : e(format_number($progress['current'], 1)) ?> / <?= e(format_number((float) $goal['target_value'], 1)) ?> <?= e($goal['unit']) ?>
                            <?= $progress['percent'] !== null ? ' · ' . e((string) round(min(100, $progress['percent']))) . '%' : '' ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <footer class="report__footer">
        Generado por Fuerzalia el <?= e(format_date(today())) ?>.
    </footer>
</div>

<script src="<?= e(asset('js/informe.js')) ?>" defer></script>
</body>
</html>

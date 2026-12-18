<?php
/**
 * Perfil público de solo lectura (/u/{slug}). Página propia, sin el
 * layout de la aplicación: nada de barra de navegación ni menú de
 * usuario, la vea quien la vea (incluso si es el propio dueño, con
 * sesión iniciada).
 *
 * @var array<string, mixed>            $publicUser
 * @var string                          $slug
 * @var bool                            $indexable
 * @var bool                            $showStreak
 * @var bool                            $showPrs
 * @var bool                            $showRoutine
 * @var int                             $streak
 * @var int                             $workouts30
 * @var array<int, array<string, mixed>> $records
 * @var array<string, mixed>|null       $routine
 * @var string|null                     $cardUrl
 */

$publicUrl = url('/u/' . $slug);
$initial   = mb_strtoupper(mb_substr((string) $publicUser['name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title><?= e((string) $publicUser['name']) ?> · Fuerzalia</title>
    <meta name="description" content="Perfil de entrenamiento de <?= e((string) $publicUser['name']) ?> en Fuerzalia.">
    <?= $indexable ? '' : '<meta name="robots" content="noindex, nofollow">' ?>

    <!-- Open Graph: para que se vea bien al compartir el enlace -->
    <meta property="og:type" content="profile">
    <meta property="og:title" content="<?= e((string) $publicUser['name']) ?> · Fuerzalia">
    <meta property="og:description" content="Sigue el progreso de entrenamiento de <?= e((string) $publicUser['name']) ?>.">
    <meta property="og:url" content="<?= e($publicUrl) ?>">
    <?php if ($cardUrl !== null) : ?>
        <meta property="og:image" content="<?= e($cardUrl) ?>">
        <meta name="twitter:card" content="summary_large_image">
    <?php endif; ?>

    <link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/patio-social.css')) ?>">
</head>
<body class="soc-public-page">
<header class="soc-public-top">
    <a class="brand" href="<?= e(url('/')) ?>">
        <span class="brand__mark" aria-hidden="true"><?= icon('dumbbell') ?></span>
        <span class="brand__text">Fuerzalia</span>
    </a>
    <a class="btn btn--secondary btn--sm" href="<?= e(url('/login')) ?>">Entrar</a>
</header>

<main class="soc soc-public">
    <section class="soc-public-hero">
        <span class="soc-avatar" aria-hidden="true"><?= e($initial) ?></span>
        <h1><?= e((string) $publicUser['name']) ?></h1>
        <span class="soc-muted">@<?= e($slug) ?> · perfil de entrenamiento en Fuerzalia</span>
    </section>

    <?php if ($showStreak) : ?>
        <div class="soc-stats">
            <div class="soc-stat soc-stat--center">
                <span class="soc-stat__value"><?= e((string) $workouts30) ?></span>
                <span class="soc-stat__label"><?= e($workouts30 === 1 ? 'entreno' : 'entrenos') ?> en 30 días</span>
            </div>
            <div class="soc-stat soc-stat--center">
                <span class="soc-stat__value"><?= e(plural($streak, 'día', 'días')) ?></span>
                <span class="soc-stat__label">de racha</span>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($showPrs) : ?>
        <section class="soc-section" aria-labelledby="h-marcas">
            <h2 class="soc-h2" id="h-marcas">Mejores marcas</h2>
            <?php if ($records === []) : ?>
                <p class="soc-muted soc-pad">Todavía no hay marcas que enseñar.</p>
            <?php else : ?>
                <ul class="soc-list soc-list--pad">
                    <?php foreach ($records as $record) : ?>
                        <li class="soc-row soc-row--compact">
                            <span class="soc-row__main">
                                <span class="soc-row__title soc-row__title--normal"><?= e($record['exercise_name']) ?></span>
                                <span class="soc-row__sub">1RM estimado: <?= e(format_number((float) $record['best_1rm'], 1)) ?> kg</span>
                            </span>
                            <span class="soc-row__end"><?= e(format_number((float) $record['top_weight'], 1)) ?> kg</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($showRoutine) : ?>
        <section class="soc-section" aria-labelledby="h-rutina">
            <h2 class="soc-h2" id="h-rutina">Su rutina<?= $routine !== null ? ': ' . e($routine['name']) : '' ?></h2>
            <?php if ($routine === null) : ?>
                <p class="soc-muted soc-pad">No tiene ninguna rutina activa ahora mismo.</p>
            <?php else : ?>
                <div class="soc-card">
                    <?php foreach ($routine['days'] as $day) : ?>
                        <div class="soc-routine-day">
                            <p><?= e($day['name']) ?></p>
                            <?php if ($day['exercises'] === []) : ?>
                                <span class="soc-muted">Sin ejercicios.</span>
                            <?php else : ?>
                                <ul>
                                    <?php foreach ($day['exercises'] as $exercise) : ?>
                                        <li>
                                            <?= e($exercise['name']) ?>
                                            <?php if ((int) ($exercise['target_sets'] ?? 0) > 0) : ?>
                                                · <?= e((string) $exercise['target_sets']) ?> × <?= e((string) ($exercise['target_reps_min'] ?? '?')) ?>-<?= e((string) ($exercise['target_reps_max'] ?? '?')) ?>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (!$showStreak && !$showPrs && !$showRoutine) : ?>
        <p class="soc-muted soc-pad">Esta persona no ha decidido enseñar nada todavía.</p>
    <?php endif; ?>

    <section class="soc-tint soc-public-cta">
        <strong>¿Quieres apuntar tus entrenos así?</strong>
        <a class="btn btn--primary" href="<?= e(url('/registro')) ?>">Probar Fuerzalia gratis</a>
    </section>
</main>
</body>
</html>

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
</head>
<body>
<main class="public-profile">
    <div class="public-profile__header">
        <a class="brand" href="<?= e(url('/')) ?>">
            <span class="brand__mark" aria-hidden="true"><?= icon('dumbbell') ?></span>
            <span class="brand__text">Fuerza<span class="brand__accent">lia</span></span>
        </a>
        <a class="btn btn--primary btn--sm" href="<?= e(url('/registro')) ?>">Crear mi cuenta</a>
    </div>

    <div class="public-profile__hero">
        <div class="public-profile__avatar" aria-hidden="true"><?= e($initial) ?></div>
        <h1 class="public-profile__name"><?= e((string) $publicUser['name']) ?></h1>
        <p class="page-lead">Perfil de entrenamiento en Fuerzalia.</p>
    </div>

    <?php if ($showStreak) : ?>
        <section class="card">
            <div class="stats">
                <div class="stat stat--highlight">
                    <span class="stat__label">Racha</span>
                    <span class="stat__value"><?= e((string) $streak) ?></span>
                    <span class="stat__unit"><?= e(plural($streak, 'día seguido', 'días seguidos')) ?></span>
                </div>
                <div class="stat">
                    <span class="stat__label">Últimos 30 días</span>
                    <span class="stat__value"><?= e((string) $workouts30) ?></span>
                    <span class="stat__unit"><?= e(plural($workouts30, 'entreno', 'entrenos')) ?></span>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($showPrs) : ?>
        <section class="card">
            <h2 class="card__title">Récords personales</h2>

            <?php if ($records === []) : ?>
                <p class="empty-state empty-state--sm">Todavía no hay récords que enseñar.</p>
            <?php else : ?>
                <ul class="list list--compact">
                    <?php foreach ($records as $record) : ?>
                        <li class="list__item">
                            <span><?= e($record['exercise_name']) ?></span>
                            <span class="list__meta">
                                <strong><?= e(format_number((float) $record['best_1rm'], 1)) ?> kg</strong> 1RM ·
                                <?= e(format_number((float) $record['top_weight'], 1)) ?> kg máx.
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($showRoutine) : ?>
        <section class="card">
            <h2 class="card__title">Rutina activa</h2>

            <?php if ($routine === null) : ?>
                <p class="empty-state empty-state--sm">No tiene ninguna rutina activa ahora mismo.</p>
            <?php else : ?>
                <p class="card__note mb-md"><?= e($routine['name']) ?></p>

                <?php foreach ($routine['days'] as $day) : ?>
                    <div class="public-routine-day">
                        <p class="public-routine-day__name"><?= e($day['name']) ?></p>
                        <?php if ($day['exercises'] === []) : ?>
                            <p class="empty-state empty-state--sm">Sin ejercicios.</p>
                        <?php else : ?>
                            <ul class="public-routine-day__exercises">
                                <?php foreach ($day['exercises'] as $exercise) : ?>
                                    <li>
                                        <?= e($exercise['name']) ?>
                                        <?php if ((int) ($exercise['target_sets'] ?? 0) > 0) : ?>
                                            — <?= e((string) $exercise['target_sets']) ?>×<?= e((string) ($exercise['target_reps_min'] ?? '?')) ?>-<?= e((string) ($exercise['target_reps_max'] ?? '?')) ?>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (!$showStreak && !$showPrs && !$showRoutine) : ?>
        <p class="empty-state">Esta persona no ha decidido enseñar nada todavía.</p>
    <?php endif; ?>

    <div class="public-profile__footer">
        <p>Hecho con Fuerzalia. <a href="<?= e(url('/registro')) ?>">Crea tu cuenta gratis</a> para seguir tus entrenos y tu nutrición.</p>
    </div>
</main>
</body>
</html>

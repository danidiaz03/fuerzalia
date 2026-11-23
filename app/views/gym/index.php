<?php
/**
 * Portada del módulo de gimnasio.
 *
 * @var array<int, array<string, mixed>> $routines
 * @var array<string, mixed>|null        $openSession
 * @var array<int, array<string, mixed>> $lastSessions
 * @var array<int, array<string, mixed>> $recentRecords
 * @var int                              $weekSessions
 * @var int                              $totalSessions
 * @var array<string, mixed>|null        $latestWeight
 * @var array<string, mixed>             $deload        DeloadService::status()
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <h1 class="page-title">Gimnasio</h1>
    </div>
</div>

<?php require VIEWS_PATH . '/partials/hoy.php'; ?>

<?php require VIEWS_PATH . '/partials/descarga.php'; ?>

<?php
// Herramientas en dos grupos, como iconos de aplicación con una línea que
// dice para qué sirven. Antes eran diez botones iguales seguidos.
$gymTools = [
    'Entrenar' => [
        ['/gym/rutinas',    'list',     'Mis rutinas',  'Tus días de entreno'],
        ['/gym/biblioteca', 'book',     'Rutinas listas', 'Elige una y empieza'],
        ['/gym/ejercicios', 'video',    'Ejercicios',   'Cómo se hace cada uno'],
        ['/gym/movilidad',  'timer',    'Movilidad',    'Calentar y estirar'],
        ['/gym/cardio',     'flame',    'Cardio',       'Correr, bici, nadar…'],
    ],
    'Tu progreso' => [
        ['/gym/progreso',   'chart',    'Progreso',     'Gráficas y récords'],
        ['/gym/historial',  'calendar', 'Historial',    'Todos tus entrenos'],
        ['/gym/maximos',    'target',   'Mis máximos',  'Cuánto levantas'],
        ['/cuerpo',         'user',     'Cuerpo',       'Medidas y fotos'],
        ['/gym/peso',       'scale',    'Peso',         'Anota y mira la tendencia'],
    ],
];
?>
<?php $toolIndex = 0; ?>
<?php foreach ($gymTools as $toolGroup => $toolList) : ?>
    <?php $toolIndex++; ?>
    <section class="tool-group" aria-labelledby="tg-<?= e((string) $toolIndex) ?>">
        <h2 class="tool-group__title" id="tg-<?= e((string) $toolIndex) ?>"><?= e($toolGroup) ?></h2>
        <div class="tool-tiles">
            <?php foreach ($toolList as [$toolHref, $toolIcon, $toolLabel, $toolHint]) : ?>
                <a class="tool-tile" href="<?= e(url($toolHref)) ?>">
                    <span class="tool-tile__icon"><?= icon($toolIcon) ?></span>
                    <span class="tool-tile__text">
                        <strong><?= e($toolLabel) ?></strong>
                        <small><?= e($toolHint) ?></small>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>

<!-- Rutinas -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Mis rutinas</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/rutinas')) ?>">Gestionar</a>
    </div>

    <?php if ($routines === []) : ?>
        <p class="empty-state">
            Todavía no tienes rutinas.
            <a href="<?= e(url('/gym/rutinas')) ?>">Crea la primera</a> para organizar tus entrenos por días.
        </p>
    <?php else : ?>
        <ul class="list">
            <?php foreach (array_slice($routines, 0, 5) as $routine) : ?>
                <li class="list__item">
                    <a href="<?= e(url('/gym/rutinas/' . $routine['id'])) ?>"><?= e($routine['name']) ?></a>
                    <span class="list__meta">
                        <?= e((string) $routine['days_count']) ?> día<?= (int) $routine['days_count'] === 1 ? '' : 's' ?>
                        <?php if ((int) $routine['is_active'] !== 1) : ?>
                            · <span class="tag tag--muted">inactiva</span>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Últimos entrenos -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Últimos entrenos</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/historial')) ?>">Ver historial</a>
    </div>

    <?php if ($lastSessions === []) : ?>
        <div class="empty-state">
            <p>Aún no has registrado ningún entreno.</p>
            <a class="btn btn--primary btn--sm" href="<?= e(url('/gym/entrenar')) ?>"><?= icon('dumbbell') ?> Registrar el primero</a>
        </div>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($lastSessions as $session) : ?>
                <li class="list__item">
                    <a href="<?= e(url('/gym/entrenos/' . $session['id'])) ?>">
                        <?= e($session['title'] ?: ($session['day_name'] ?? 'Entreno')) ?>
                    </a>
                    <span class="list__meta">
                        <?= e(format_date($session['session_date'])) ?>
                        <?php if (($session['kind'] ?? 'strength') === 'mobility') : ?>
                            · <span class="tag tag--muted">movilidad</span>
                            <?php $min = WorkoutSession::durationMinutes($session); ?>
                            <?php if ($min !== null) : ?> · <?= e((string) $min) ?> min<?php endif; ?>
                        <?php else : ?>
                        · <?= e(plural((int) $session['sets_count'], 'serie', 'series')) ?>
                        · <?= e(format_number((float) $session['volume'], 0)) ?> kg
                        <?php endif; ?>
                        <?php if ($session['finished_at'] === null) : ?>
                            · <span class="tag tag--warning">sin cerrar</span>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- Récords recientes -->
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Récords recientes</h2>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/progreso')) ?>">Ver progreso</a>
    </div>

    <?php if ($recentRecords === []) : ?>
        <p class="empty-state">Registra algunos entrenos y aquí verás tus mejores marcas.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($recentRecords as $record) : ?>
                <li class="list__item">
                    <span><?= e($record['exercise_name']) ?></span>
                    <span class="list__meta">
                        <strong><?= e(format_number((float) $record['estimated_1rm'], 1)) ?> kg</strong> de fuerza estimada
                        · <?= e(format_number((float) $record['weight_kg'], 1)) ?> kg × <?= e((string) $record['reps']) ?>
                        · <?= e(format_date($record['session_date'])) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>



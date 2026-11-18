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
        <p class="page-lead">Rutinas por días, registro de series con lo que hiciste la última vez, y tu progreso.</p>
    </div>
</div>

<?php if ($openSession !== null) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>
            Tienes un entreno de hoy sin cerrar.
            <a href="<?= e(url('/gym/entrenos/' . $openSession['id'])) ?>">Continuar</a>
        </span>
    </div>
<?php endif; ?>

<?php require VIEWS_PATH . '/partials/descarga.php'; ?>

<div class="actions-row actions-row--grid">
    <a class="btn btn--primary" href="<?= e(url('/gym/entrenar')) ?>"><?= icon('dumbbell') ?> Registrar entreno</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/rutinas')) ?>"><?= icon('list') ?> Mis rutinas</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/biblioteca')) ?>"><?= icon('book') ?> Biblioteca</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/peso')) ?>"><?= icon('scale') ?> Anotar peso</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/ejercicios')) ?>"><?= icon('search') ?> Ejercicios</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/progreso')) ?>"><?= icon('chart') ?> Progreso</a>
    <!-- entrenar-mejor -->
    <a class="btn btn--secondary" href="<?= e(url('/gym/movilidad')) ?>"><?= icon('timer') ?> Movilidad</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/maximos')) ?>"><?= icon('target') ?> Mis máximos</a>
    <a class="btn btn--secondary" href="<?= e(url('/cuerpo')) ?>"><?= icon('user') ?> Cuerpo</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/cardio')) ?>"><?= icon('flame') ?> Cardio</a>
</div>

<div class="grid grid--cards">
    <section class="card card--compact">
        <h2 class="card__title">Esta semana</h2>
        <p class="big-number"><?= e((string) $weekSessions) ?><span class="big-number__unit">entrenos</span></p>
        <p class="card__note"><?= e(plural((int) $totalSessions, 'sesión registrada', 'sesiones registradas')) ?> en total</p>
    </section>

    <section class="card card--compact">
        <h2 class="card__title">Peso corporal</h2>
        <p class="big-number">
            <?= $latestWeight === null ? '—' : e(format_number((float) $latestWeight['weight_kg'], 1)) ?>
            <span class="big-number__unit">kg</span>
        </p>
        <p class="card__note">
            <?= $latestWeight === null
                ? 'Aún no has anotado ningún peso.'
                : 'Medido el ' . e(format_date($latestWeight['measured_on'])) ?>
        </p>
    </section>
</div>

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
                        <strong><?= e(format_number((float) $record['estimated_1rm'], 1)) ?> kg</strong> 1RM est.
                        · <?= e(format_number((float) $record['weight_kg'], 1)) ?> kg × <?= e((string) $record['reps']) ?>
                        · <?= e(format_date($record['session_date'])) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>



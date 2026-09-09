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
 */
?>
<h1 class="page-title">Gimnasio</h1>

<?php if ($openSession !== null) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>
            Tienes un entreno de hoy sin cerrar.
            <a href="<?= e(url('/gym/entrenos/' . $openSession['id'])) ?>">Continuar</a>
        </span>
    </div>
<?php endif; ?>

<div class="actions-row">
    <a class="btn btn--primary" href="<?= e(url('/gym/entrenar')) ?>">Registrar entreno</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/rutinas')) ?>">Mis rutinas</a>
    <a class="btn btn--secondary" href="<?= e(url('/gym/peso')) ?>">Anotar peso</a>
</div>

<div class="grid grid--cards">
    <section class="card card--compact">
        <h2 class="card__title">Esta semana</h2>
        <p class="big-number"><?= e((string) $weekSessions) ?><span class="big-number__unit">entrenos</span></p>
        <p class="card__note"><?= e((string) $totalSessions) ?> sesiones registradas en total</p>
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
        <p class="empty-state">Aún no has registrado ningún entreno.</p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($lastSessions as $session) : ?>
                <li class="list__item">
                    <a href="<?= e(url('/gym/entrenos/' . $session['id'])) ?>">
                        <?= e($session['title'] ?: ($session['day_name'] ?? 'Entreno')) ?>
                    </a>
                    <span class="list__meta">
                        <?= e(format_date($session['session_date'])) ?>
                        · <?= e((string) $session['sets_count']) ?> series
                        · <?= e(format_number((float) $session['volume'], 0)) ?> kg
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

<p class="card__note">
    Accesos rápidos:
    <a href="<?= e(url('/gym/ejercicios')) ?>">catálogo de ejercicios</a> ·
    <a href="<?= e(url('/gym/progreso')) ?>">gráficas de progreso</a> ·
    <a href="<?= e(url('/gym/peso')) ?>">peso corporal</a>
</p>

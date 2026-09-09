<?php
/**
 * Historial de entrenamientos, paginado.
 *
 * @var array<int, array<string, mixed>> $sessions
 * @var int $page
 * @var int $total
 * @var int $totalPages
 */
?>
<h1 class="page-title">Historial de entrenos</h1>

<p class="card__note"><?= e((string) $total) ?> sesiones registradas.</p>

<section class="card">
    <?php if ($sessions === []) : ?>
        <p class="empty-state">
            Aún no has registrado ningún entreno.
            <a href="<?= e(url('/gym/entrenar')) ?>">Empieza el primero</a>.
        </p>
    <?php else : ?>
        <ul class="list">
            <?php foreach ($sessions as $session) : ?>
                <li class="list__item list__item--stacked">
                    <div>
                        <a class="list__title" href="<?= e(url('/gym/entrenos/' . $session['id'])) ?>">
                            <?= e($session['title'] ?: ($session['day_name'] ?? 'Entreno')) ?>
                        </a>
                        <?php if ($session['finished_at'] === null) : ?>
                            <span class="tag tag--warning">sin cerrar</span>
                        <?php endif; ?>

                        <p class="list__meta">
                            <?= e(format_date($session['session_date'])) ?>
                            <?php if (!empty($session['routine_name'])) : ?>
                                · <?= e($session['routine_name']) ?>
                            <?php endif; ?>
                            · <?= e((string) $session['sets_count']) ?> series
                            · <?= e(format_number((float) $session['volume'], 0)) ?> kg de volumen
                            <?php $duration = WorkoutSession::durationMinutes($session); ?>
                            <?php if ($duration !== null) : ?>
                                · <?= e((string) $duration) ?> min
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="list__actions">
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('/gym/entrenos/' . $session['id'])) ?>">Ver</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if ($totalPages > 1) : ?>
    <nav class="pagination" aria-label="Paginación del historial">
        <?php if ($page > 1) : ?>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/gym/historial') . '?pagina=' . ($page - 1)) ?>">
                &larr; Anteriores
            </a>
        <?php endif; ?>

        <span class="pagination__info">Página <?= e((string) $page) ?> de <?= e((string) $totalPages) ?></span>

        <?php if ($page < $totalPages) : ?>
            <a class="btn btn--secondary btn--sm" href="<?= e(url('/gym/historial') . '?pagina=' . ($page + 1)) ?>">
                Siguientes &rarr;
            </a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

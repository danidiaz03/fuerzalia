<?php
/**
 * Rutina que te ha compartido un amigo, en solo lectura.
 *
 * No hay ningún formulario de edición a propósito: la rutina es de otra
 * persona. Lo único que se puede hacer es copiarla a las tuyas.
 *
 * @var array<string, mixed> $shared
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/rutinas-compartidas', 'Rutinas compartidas') ?>
        <h1 class="page-title"><?= e($shared['name']) ?></h1>
        <p class="page-lead">
            Rutina de <strong><?= e($shared['owner_name']) ?></strong>.
            La ves tal y como la tenga en cada momento; no puedes cambiarla.
        </p>
    </div>
</div>

<?php if (!empty($shared['message'])) : ?>
    <div class="alert alert--info">
        <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
        <span>«<?= e($shared['message']) ?>»</span>
    </div>
<?php endif; ?>

<section class="card">
    <div class="card__header">
        <h2 class="card__title">Copiarla a las mías</h2>
        <?php if (!empty($shared['copied_at'])) : ?>
            <span class="tag tag--muted">ya la copiaste</span>
        <?php endif; ?>
    </div>

    <p class="card__note">
        Se creará una rutina tuya con los mismos días y ejercicios. A partir de ahí es
        tuya: cambiarla no afecta a la de <?= e($shared['owner_name']) ?>. Si usa ejercicios
        suyos que tú no tienes, se añaden también a tu catálogo.
    </p>

    <form method="post" action="<?= e(url('/rutinas-compartidas/' . $shared['share_id'] . '/copiar')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--primary"><?= icon('copy') ?> Copiar a mis rutinas</button>
    </form>
</section>

<?php if (!empty($shared['description'])) : ?>
    <section class="card">
        <h2 class="card__title">Descripción</h2>
        <p><?= nl2br(e($shared['description'])) ?></p>
    </section>
<?php endif; ?>

<?php if ($shared['days'] === []) : ?>
    <section class="card">
        <p class="empty-state">Esta rutina todavía no tiene días.</p>
    </section>
<?php else : ?>
    <?php foreach ($shared['days'] as $day) : ?>
        <section class="card">
            <div class="card__header">
                <h2 class="card__title"><?= e($day['name']) ?></h2>
                <span class="quota"><?= e(plural(count($day['exercises']), 'ejercicio', 'ejercicios')) ?></span>
            </div>

            <?php if (!empty($day['notes'])) : ?>
                <p class="card__note"><?= e($day['notes']) ?></p>
            <?php endif; ?>

            <?php if ($day['exercises'] === []) : ?>
                <p class="empty-state">Sin ejercicios en este día.</p>
            <?php else : ?>
                <ul class="list">
                    <?php foreach (RoutineExercise::withSupersetInfo($day['exercises']) as $exercise) : ?>
                        <?php
                        $enSuperserie = (int) ($exercise['superset_size'] ?? 0) > 1;
                        ?>
                        <li class="list__item list__item--media<?= $enSuperserie ? ' superset-item'
                            . ($exercise['superset_first'] ? ' superset-item--first' : '')
                            . ($exercise['superset_last'] ? ' superset-item--last' : '') : '' ?>">
                            <?php
                            $mediaSize = 'sm';
                            require VIEWS_PATH . '/partials/exercise-media.php';
                            ?>

                            <div class="list__body">
                                <?php if ($enSuperserie) : ?>
                                    <span class="superset-tag">
                                        <?= icon('repeat') ?>
                                        Superserie <?= e((string) $exercise['superset_group']) ?>
                                        · <?= e((string) $exercise['superset_index']) ?> de <?= e((string) $exercise['superset_size']) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="list__title"><?= e($exercise['name']) ?></span>
                                <p class="list__meta">
                                    <?= e(Exercise::groupLabel((string) $exercise['muscle_group'])) ?>
                                    · <?= e(Exercise::equipmentLabel((string) $exercise['equipment'])) ?>
                                </p>
                                <p class="list__meta">
                                    <?= e((string) $exercise['target_sets']) ?> ×
                                    <?= e((string) $exercise['target_reps_min']) ?>-<?= e((string) $exercise['target_reps_max']) ?> reps
                                    · <?= e((string) $exercise['target_rest_sec']) ?> s de descanso
                                </p>
                                <?php if (!empty($exercise['notes'])) : ?>
                                    <p class="list__meta"><?= e($exercise['notes']) ?></p>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

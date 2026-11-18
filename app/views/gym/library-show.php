<?php
/**
 * Una rutina de la biblioteca pública, en solo lectura, con el botón de
 * copiarla. Ver RoutineLibraryService::find().
 *
 * @var array<string, mixed> $routine incluye 'days', 'author', 'author_slug', 'is_mine', 'copied'
 * @var bool                 $isAdmin
 */

$totalEjercicios = array_sum(array_map(static fn (array $day): int => count($day['exercises']), $routine['days']));
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/gym/biblioteca', 'Biblioteca') ?>
        <h1 class="page-title"><?= e($routine['name']) ?></h1>
        <p class="page-lead">
            De
            <?php if (!empty($routine['author_slug'])) : ?>
                <a href="<?= e(url('/u/' . $routine['author_slug'])) ?>"><strong><?= e($routine['author']) ?></strong></a>
            <?php else : ?>
                <strong><?= e($routine['author']) ?></strong>
            <?php endif; ?>
            · <?= e(plural(count($routine['days']), 'día', 'días')) ?>
            · <?= e(plural($totalEjercicios, 'ejercicio', 'ejercicios')) ?>
            <?php if (!empty($routine['library_level'])) : ?>
                · <span class="tag tag--muted"><?= e(RoutineLibraryService::levelLabel((string) $routine['library_level'])) ?></span>
            <?php endif; ?>
        </p>
    </div>
</div>

<section class="card">
    <?php if ($routine['is_mine']) : ?>
        <div class="card__header">
            <h2 class="card__title">Es tu rutina</h2>
            <span class="quota"><?= e(plural((int) $routine['library_copies'], 'copia', 'copias')) ?></span>
        </div>
        <p class="card__note">Así la ve el resto. Los cambios que le hagas se ven aquí al momento.</p>
        <a class="btn btn--secondary" href="<?= e(url('/gym/rutinas/' . $routine['id'] . '#biblioteca')) ?>"><?= icon('edit') ?> Editarla</a>
    <?php else : ?>
        <div class="card__header">
            <h2 class="card__title">Copiarla a las mías</h2>
            <?php if (!empty($routine['copied'])) : ?>
                <span class="tag tag--success">ya la copiaste</span>
            <?php endif; ?>
        </div>
        <p class="card__note">
            Se creará una rutina tuya con los mismos días y ejercicios. A partir de ahí es tuya:
            cambiarla no afecta a la de <?= e($routine['author']) ?>. Si usa ejercicios suyos que tú
            no tienes, se añaden también a tu catálogo.
        </p>

        <div class="actions-row">
            <form method="post" action="<?= e(url('/gym/biblioteca/' . $routine['id'] . '/copiar')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--primary"><?= icon('copy') ?> <?= empty($routine['copied']) ? 'Copiar a mis rutinas' : 'Copiarla otra vez' ?></button>
            </form>
            <?php if (!empty($routine['copied']['copy_id'])) : ?>
                <a class="btn btn--secondary" href="<?= e(url('/gym/rutinas/' . $routine['copied']['copy_id'])) ?>"><?= icon('list') ?> Ver mi copia</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php if (!empty($routine['description'])) : ?>
    <section class="card">
        <h2 class="card__title">Descripción</h2>
        <p><?= nl2br(e($routine['description'])) ?></p>
    </section>
<?php endif; ?>

<?php if ($routine['days'] === []) : ?>
    <section class="card">
        <p class="empty-state">Esta rutina todavía no tiene días.</p>
    </section>
<?php else : ?>
    <?php foreach ($routine['days'] as $day) : ?>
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

<?php if ($isAdmin && !$routine['is_mine']) : ?>
    <section class="card card--compact">
        <h2 class="card__title">Administración</h2>
        <p class="card__note">Si no es apropiada, retírala: sale de la biblioteca y se queda en la cuenta de su autor.</p>
        <form method="post" action="<?= e(url('/gym/biblioteca/' . $routine['id'] . '/retirar')) ?>"
              data-confirm="«<?= e($routine['name']) ?>» dejará de estar en la biblioteca. ¿Continuar?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--danger btn--sm"><?= icon('eye-off') ?> Retirar de la biblioteca</button>
        </form>
    </section>
<?php endif; ?>

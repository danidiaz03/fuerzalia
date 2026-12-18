<?php
/**
 * Una rutina de la biblioteca pública, en solo lectura, con el botón de
 * copiarla (rediseño «Patio»). Ver RoutineLibraryService::find().
 *
 * @var array<string, mixed> $routine incluye 'days', 'author', 'author_slug', 'is_mine', 'copied'
 * @var bool                 $isAdmin
 */

require_once __DIR__ . '/_helpers.php';

$totalEjercicios = array_sum(array_map(static fn (array $day): int => count($day['exercises']), $routine['days']));
$nivel = !empty($routine['library_level']) ? mb_strtolower(RoutineLibraryService::levelLabel((string) $routine['library_level'])) : '';
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/gym/biblioteca', 'Rutinas listas') ?>
        <div class="gy-titleblock">
            <span class="gy-sheet__kicker">
                De
                <?php if (!empty($routine['author_slug'])) : ?>
                    <a href="<?= e(url('/u/' . $routine['author_slug'])) ?>"><?= e($routine['author']) ?></a>
                <?php else : ?>
                    <?= e($routine['author']) ?>
                <?php endif; ?>
                <?= $nivel !== '' ? ' · ' . e($nivel) : '' ?>
            </span>
            <h1 class="page-title"><?= e($routine['name']) ?></h1>
        </div>
    </div>
</div>

<div class="gy-page gy-routine-view">
    <section class="gy-card" aria-labelledby="gy-about">
        <h2 class="gy-card__title" id="gy-about">Cómo es</h2>
        <?php if (!empty($routine['description'])) : ?>
            <p class="gy-body"><?= nl2br(e($routine['description'])) ?></p>
        <?php endif; ?>
        <p class="gy-note">
            <?= e(plural(count($routine['days']), 'día', 'días')) ?> · <?= e(plural($totalEjercicios, 'ejercicio', 'ejercicios')) ?>
            <?php if ((int) $routine['library_copies'] > 0) : ?> · <?= e(plural((int) $routine['library_copies'], 'copia', 'copias')) ?><?php endif; ?>
        </p>
        <?= gy_week_strip(count($routine['days'])) ?>
    </section>

    <?php $gyDays = $routine['days']; require __DIR__ . '/_routine-days.php'; ?>

    <?php if ($routine['is_mine']) : ?>
        <div class="gy-cta">
            <a class="btn btn--primary btn--block" href="<?= e(url('/gym/rutinas/' . $routine['id'])) ?>"><?= icon('edit') ?> Editarla</a>
            <p class="gy-note">Es tuya: así la ven los demás. Lo que cambies se ve aquí al momento.</p>
        </div>
    <?php else : ?>
        <div class="gy-cta">
            <form method="post" action="<?= e(url('/gym/biblioteca/' . $routine['id'] . '/copiar')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--primary btn--block"><?= icon('copy') ?> <?= empty($routine['copied']) ? 'Copiar a mis rutinas' : 'Copiarla otra vez' ?></button>
            </form>
            <?php if (!empty($routine['copied']['copy_id'])) : ?>
                <a class="btn btn--secondary btn--block" href="<?= e(url('/gym/rutinas/' . $routine['copied']['copy_id'])) ?>"><?= icon('list') ?> Ver mi copia</a>
            <?php endif; ?>
            <p class="gy-note">
                Después puedes cambiar lo que quieras de tu copia; la de <?= e($routine['author']) ?> no cambia.
                Si usa ejercicios suyos que tú no tienes, se añaden a tu catálogo.
            </p>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin && !$routine['is_mine']) : ?>
        <section class="gy-card">
            <h2 class="gy-card__title">Administración</h2>
            <p class="gy-note">Si no es apropiada, retírala: sale de la biblioteca y se queda en la cuenta de su autor.</p>
            <form method="post" action="<?= e(url('/gym/biblioteca/' . $routine['id'] . '/retirar')) ?>"
                  data-confirm="«<?= e($routine['name']) ?>» dejará de estar en la biblioteca. ¿Continuar?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger btn--sm"><?= icon('eye-off') ?> Retirar de la biblioteca</button>
            </form>
        </section>
    <?php endif; ?>
</div>

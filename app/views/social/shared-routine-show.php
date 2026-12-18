<?php
/**
 * Rutina que te ha compartido un amigo, en solo lectura (rediseño
 * «Patio»). No hay ningún formulario de edición a propósito: la rutina
 * es de otra persona. Lo único que se puede hacer es copiarla.
 *
 * @var array<string, mixed> $shared
 */

require_once VIEWS_PATH . '/gym/_helpers.php';
?>
<div class="page-head gy-ph">
    <div class="page-head__main">
        <?= back_link('/rutinas-compartidas', 'Rutinas compartidas') ?>
        <div class="gy-titleblock">
            <span class="gy-sheet__kicker">Rutina de <?= e($shared['owner_name']) ?></span>
            <h1 class="page-title"><?= e($shared['name']) ?></h1>
        </div>
    </div>
</div>

<div class="gy-page gy-routine-view">
    <?php if (!empty($shared['message'])) : ?>
        <div class="gy-quote">
            <span class="gy-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $shared['owner_name'], 0, 1))) ?></span>
            <p>«<?= e($shared['message']) ?>»</p>
        </div>
    <?php endif; ?>

    <section class="gy-card" aria-labelledby="gy-about">
        <h2 class="gy-card__title" id="gy-about">Cómo es</h2>
        <?php if (!empty($shared['description'])) : ?>
            <p class="gy-body"><?= nl2br(e($shared['description'])) ?></p>
        <?php endif; ?>
        <p class="gy-note"><?= e(plural(count($shared['days']), 'día', 'días')) ?>. La ves tal y como la tenga en cada momento; no puedes cambiarla.</p>
        <?= gy_week_strip(count($shared['days'])) ?>
    </section>

    <?php $gyDays = $shared['days']; require VIEWS_PATH . '/gym/_routine-days.php'; ?>

    <form method="post" action="<?= e(url('/rutinas-compartidas/' . $shared['share_id'] . '/copiar')) ?>" class="gy-cta">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--primary btn--block"><?= icon('copy') ?> <?= empty($shared['copied_at']) ? 'Copiar a mis rutinas' : 'Copiarla otra vez' ?></button>
        <p class="gy-note">
            Será tuya: cambiarla no afecta a la de <?= e($shared['owner_name']) ?>. Si usa ejercicios
            suyos que tú no tienes, se añaden a tu catálogo.
        </p>
    </form>
</div>
